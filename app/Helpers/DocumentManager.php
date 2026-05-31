<?php
/**
 * DocumentManager — Gestion des catégories, périodes et demandes de documents.
 *
 * Responsabilités :
 *   - Créer automatiquement les périodes (TVA, Bilan) pour un dossier
 *   - Générer les demandes de documents selon la config du dossier
 *   - Suivre l'état (complet / incomplet) d'une période
 *   - Fournir les catégories applicables à un dossier
 */
class DocumentManager
{
    /**
     * Retourne la configuration d'un dossier (création si inexistante).
     */
    public static function getConfig(int $dossierId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM dossier_document_config WHERE dossier_id = ?");
        $stmt->execute([$dossierId]);
        $cfg = $stmt->fetch();

        if (!$cfg) {
            // Créer une config par défaut
            $dossierStmt = $db->prepare("SELECT cabinet_id FROM dossiers WHERE id = ?");
            $dossierStmt->execute([$dossierId]);
            $dossier = $dossierStmt->fetch();
            if (!$dossier) return [];

            $db->prepare("INSERT INTO dossier_document_config (cabinet_id, dossier_id, tva_frequency, has_bilan, has_social) VALUES (?, ?, 'monthly', 1, 0)")
                ->execute([$dossier['cabinet_id'], $dossierId]);

            $stmt->execute([$dossierId]);
            $cfg = $stmt->fetch();
        }
        return $cfg ?: [];
    }

    /**
     * Met à jour la configuration d'un dossier.
     */
    public static function updateConfig(int $dossierId, array $data): bool
    {
        $db = Database::getInstance();

        // S'assurer que la ligne existe
        self::getConfig($dossierId);

        $allowed = ['tva_frequency', 'tva_first_month', 'has_bilan', 'has_social', 'has_stocks', 'sector', 'deadline_day_after', 'auto_create_periods'];
        $sets = [];
        $vals = [];
        foreach ($data as $k => $v) {
            if (in_array($k, $allowed)) {
                $sets[] = "`$k` = ?";
                $vals[] = $v;
            }
        }
        if (empty($sets)) return false;
        $vals[] = $dossierId;

        $db->prepare("UPDATE dossier_document_config SET " . implode(',', $sets) . " WHERE dossier_id = ?")
            ->execute($vals);
        return true;
    }

    /**
     * Retourne les catégories applicables à un dossier donné, groupées par section.
     * Inclut les catégories génériques (client_id=NULL) + celles spécifiques (client_id=dossier.client_id).
     */
    public static function getCategoriesForDossier(int $dossierId, ?string $volet = null): array
    {
        $db = Database::getInstance();

        // Récupérer le client_id du dossier
        $dStmt = $db->prepare("SELECT cabinet_id, client_id FROM dossiers WHERE id = ?");
        $dStmt->execute([$dossierId]);
        $dossier = $dStmt->fetch();
        if (!$dossier) return [];

        $cabinetId = (int)$dossier['cabinet_id'];
        $clientId = (int)($dossier['client_id'] ?? 0);

        $sql = "SELECT * FROM document_categories
                WHERE cabinet_id = ?
                  AND is_active = 1
                  AND deleted_at IS NULL
                  AND (client_id IS NULL OR client_id = ?)";
        $params = [$cabinetId, $clientId];

        if ($volet) {
            $sql .= " AND volet = ?";
            $params[] = $volet;
        }

        $sql .= " ORDER BY volet, sort_order, label";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Crée/met à jour une période TVA + ses demandes de documents.
     * Retourne l'ID de la période.
     */
    public static function ensurePeriodTva(int $dossierId, int $year, int $month): int
    {
        $db = Database::getInstance();
        $config = self::getConfig($dossierId);
        if (empty($config)) {
            throw new RuntimeException("Dossier introuvable : {$dossierId}");
        }

        $cabinetId = (int)$config['cabinet_id'];
        $frequency = $config['tva_frequency'] ?? 'monthly';

        if ($frequency === 'none') {
            throw new RuntimeException("Ce dossier n'est pas assujetti à la TVA");
        }

        // Déterminer le quarter pour mode trimestriel
        $quarter = null;
        $effectiveMonth = $month;
        if ($frequency === 'quarterly') {
            $quarter = (int)ceil($month / 3);
            $effectiveMonth = null;
        }

        // Deadline : 20 du mois suivant la fin de période par défaut
        $deadline = self::computeDeadline($frequency, $year, $month, $quarter, (int)($config['deadline_day_after'] ?? 15));

        // Chercher une période existante
        $stmt = $db->prepare("SELECT id FROM document_periods
                              WHERE dossier_id = ? AND volet = 'tva' AND year = ?
                                AND (month <=> ?) AND (quarter <=> ?)");
        $stmt->execute([$dossierId, $year, $effectiveMonth, $quarter]);
        $existing = $stmt->fetch();

        if ($existing) {
            return (int)$existing['id'];
        }

        // Créer la période
        $db->prepare("INSERT INTO document_periods
                      (cabinet_id, dossier_id, volet, frequency, year, month, quarter, deadline, status)
                      VALUES (?, ?, 'tva', ?, ?, ?, ?, ?, 'open')")
            ->execute([$cabinetId, $dossierId, $frequency, $year, $effectiveMonth, $quarter, $deadline]);
        $periodId = (int)$db->lastInsertId();

        // Générer les demandes pour toutes les catégories TVA applicables
        self::generateRequestsForPeriod($periodId, $cabinetId, $dossierId, 'tva');

        return $periodId;
    }

    /**
     * Crée/met à jour une période Bilan annuel.
     */
    public static function ensurePeriodBilan(int $dossierId, int $year): int
    {
        $db = Database::getInstance();
        $config = self::getConfig($dossierId);
        if (empty($config) || !$config['has_bilan']) {
            throw new RuntimeException("Ce dossier n'a pas de bilan configuré");
        }

        $cabinetId = (int)$config['cabinet_id'];

        // Deadline : 31 mars de l'année suivante par défaut
        $deadline = date('Y-m-d', strtotime(($year + 1) . '-03-31'));

        $stmt = $db->prepare("SELECT id FROM document_periods
                              WHERE dossier_id = ? AND volet = 'bilan' AND year = ?
                                AND month IS NULL AND quarter IS NULL");
        $stmt->execute([$dossierId, $year]);
        $existing = $stmt->fetch();

        if ($existing) {
            return (int)$existing['id'];
        }

        $db->prepare("INSERT INTO document_periods
                      (cabinet_id, dossier_id, volet, frequency, year, deadline, status)
                      VALUES (?, ?, 'bilan', 'annual', ?, ?, 'open')")
            ->execute([$cabinetId, $dossierId, $year, $deadline]);
        $periodId = (int)$db->lastInsertId();

        self::generateRequestsForPeriod($periodId, $cabinetId, $dossierId, 'bilan');

        return $periodId;
    }

    /**
     * Génère les demandes de documents pour une période donnée.
     */
    private static function generateRequestsForPeriod(int $periodId, int $cabinetId, int $dossierId, string $volet): void
    {
        $db = Database::getInstance();
        $categories = self::getCategoriesForDossier($dossierId, $volet);

        $config = self::getConfig($dossierId);
        $hasSocial = !empty($config['has_social']);
        $hasStocks = !empty($config['has_stocks']);

        foreach ($categories as $cat) {
            // Skip social si pas de salariés, stocks si pas applicable
            if ($cat['volet'] === 'social' && !$hasSocial) continue;
            if (strpos($cat['code'], 'stocks') !== false && !$hasStocks) continue;

            $db->prepare("INSERT IGNORE INTO document_requests
                          (cabinet_id, period_id, category_id, dossier_id, status, requested_at)
                          VALUES (?, ?, ?, ?, 'pending', NOW())")
                ->execute([$cabinetId, $periodId, $cat['id'], $dossierId]);
        }
    }

    /**
     * Calcule la deadline d'une période TVA.
     */
    private static function computeDeadline(string $frequency, int $year, int $month, ?int $quarter, int $daysAfter): string
    {
        if ($frequency === 'monthly') {
            // Fin du mois + daysAfter jours
            $endOfMonth = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $month)));
            return date('Y-m-d', strtotime($endOfMonth . ' +' . $daysAfter . ' days'));
        }
        if ($frequency === 'quarterly') {
            $lastMonth = $quarter * 3;
            $endOfQuarter = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $lastMonth)));
            return date('Y-m-d', strtotime($endOfQuarter . ' +' . $daysAfter . ' days'));
        }
        return date('Y-m-d', strtotime($year . '-12-31 +' . $daysAfter . ' days'));
    }

    /**
     * Retourne l'état d'avancement d'une période (X/Y docs reçus).
     */
    public static function getPeriodProgress(int $periodId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status IN ('received','validated') THEN 1 ELSE 0 END) AS received,
                SUM(CASE WHEN status = 'validated' THEN 1 ELSE 0 END) AS validated,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
            FROM document_requests
            WHERE period_id = ?
        ");
        $stmt->execute([$periodId]);
        $row = $stmt->fetch();

        $total = (int)($row['total'] ?? 0);
        $received = (int)($row['received'] ?? 0);
        $validated = (int)($row['validated'] ?? 0);

        return [
            'total'      => $total,
            'received'   => $received,
            'validated'  => $validated,
            'rejected'   => (int)($row['rejected'] ?? 0),
            'missing'    => $total - $received,
            'percentage' => $total > 0 ? round(($received / $total) * 100) : 0,
        ];
    }

    /**
     * Libellé lisible d'une période (ex: "TVA Mars 2026", "Bilan 2025")
     */
    public static function periodLabel(array $period): string
    {
        if ($period['volet'] === 'bilan') {
            return 'Bilan ' . $period['year'];
        }
        if ($period['volet'] === 'social') {
            return 'Social ' . self::monthLabel($period['month']) . ' ' . $period['year'];
        }
        // TVA
        if ($period['frequency'] === 'monthly') {
            return 'TVA ' . self::monthLabel($period['month']) . ' ' . $period['year'];
        }
        if ($period['frequency'] === 'quarterly') {
            return 'TVA T' . $period['quarter'] . ' ' . $period['year'];
        }
        return 'TVA ' . $period['year'];
    }

    /**
     * Libellé mois en français.
     */
    public static function monthLabel(?int $month): string
    {
        $labels = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
        ];
        return $labels[$month] ?? '';
    }

    /**
     * Auto-ouverture des périodes manquantes pour un dossier.
     * Ouvre les périodes du début de l'exercice jusqu'au mois en cours.
     */
    public static function autoOpenPeriods(int $dossierId): int
    {
        $config = self::getConfig($dossierId);
        if (empty($config) || !$config['auto_create_periods']) return 0;

        $count = 0;
        $thisYear = (int)date('Y');
        $thisMonth = (int)date('n');

        // TVA
        if ($config['tva_frequency'] === 'monthly') {
            // Ouvrir toutes les périodes depuis début d'année jusqu'à ce mois
            for ($m = 1; $m <= $thisMonth; $m++) {
                try {
                    self::ensurePeriodTva($dossierId, $thisYear, $m);
                    $count++;
                } catch (Throwable $e) { /* skip */ }
            }
        } elseif ($config['tva_frequency'] === 'quarterly') {
            $currentQuarter = (int)ceil($thisMonth / 3);
            for ($q = 1; $q <= $currentQuarter; $q++) {
                try {
                    self::ensurePeriodTva($dossierId, $thisYear, $q * 3);
                    $count++;
                } catch (Throwable $e) { /* skip */ }
            }
        }

        // Bilan année précédente (ouvert en janvier)
        if ($config['has_bilan']) {
            try {
                self::ensurePeriodBilan($dossierId, $thisYear - 1);
                $count++;
            } catch (Throwable $e) { /* skip */ }
        }

        return $count;
    }
}
