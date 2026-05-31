<?php
/**
 * CabExpert — Génération automatique des périodes de production.
 *
 * Lit la table dossier_document_config pour chaque dossier et crée les périodes
 * appropriées dans document_periods (TVA / Bilan / Social) selon la fréquence
 * configurée et la date demandée.
 *
 * Usage typique :
 *   $stats = PeriodGenerator::generateForCabinet($cabinetId, 2026, 4);
 *   // ['tva_created' => 145, 'bilan_created' => 0, 'social_created' => 12, 'skipped' => 3]
 *
 *   $preview = PeriodGenerator::previewForCabinet($cabinetId, 2026, 4);
 *   // simulation sans créer
 *
 * Idempotent : exécuter plusieurs fois avec les mêmes paramètres ne crée pas de doublons
 * (vérification WHERE NOT EXISTS sur (dossier, volet, frequency, year, month, quarter)).
 */
class PeriodGenerator
{
    /** Volets gérés par l'auto-génération (PAS 'autre' — réservé aux missions ponctuelles) */
    private const AUTO_VOLETS = ['tva', 'bilan', 'social'];

    /**
     * Génère les périodes pour tous les dossiers d'un cabinet pour le mois cible.
     *
     * @param int $cabinetId
     * @param int $year       Année cible (ex: 2026)
     * @param int $month      Mois cible 1-12 (la période créée correspondra à mois-1 typiquement)
     * @param bool $dryRun    true = simulation (pas d'INSERT), false = création réelle
     * @return array Stats détaillées
     */
    public static function generateForCabinet(int $cabinetId, int $year, int $month, bool $dryRun = false): array
    {
        $db = Database::getInstance();

        $stats = [
            'cabinet_id'    => $cabinetId,
            'target_year'   => $year,
            'target_month'  => $month,
            'dry_run'       => $dryRun,
            'tva_created'   => 0,
            'tva_skipped'   => 0,
            'bilan_created' => 0,
            'bilan_skipped' => 0,
            'social_created'=> 0,
            'social_skipped'=> 0,
            'dossiers_processed' => 0,
            'errors'        => [],
            'details'       => [], // log détaillé pour debug
        ];

        // Charger tous les dossiers actifs avec leur config
        $stmt = $db->prepare("
            SELECT
                d.id AS dossier_id, d.ref, d.label,
                cfg.tva_frequency, cfg.tva_first_month,
                cfg.has_bilan, cfg.has_social,
                cfg.deadline_day_after, cfg.auto_create_periods
            FROM dossiers d
            LEFT JOIN dossier_document_config cfg ON cfg.dossier_id = d.id
            WHERE d.cabinet_id = ?
              AND d.deleted_at IS NULL
              AND d.status IN ('actif', 'en_cours')
              AND (cfg.auto_create_periods = 1 OR cfg.auto_create_periods IS NULL)
            ORDER BY d.ref
        ");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        if ($dryRun === false && !empty($dossiers)) {
            $db->beginTransaction();
        }

        try {
            foreach ($dossiers as $d) {
                $stats['dossiers_processed']++;
                $deadlineDay = (int)($d['deadline_day_after'] ?? 15);
                if ($deadlineDay < 1 || $deadlineDay > 31) $deadlineDay = 15;

                // ===== 1. TVA =====
                $tvaFreq = (string)($d['tva_frequency'] ?? 'monthly');
                if (in_array($tvaFreq, ['monthly', 'quarterly'], true)) {
                    $tvaResult = self::handleTva($db, $cabinetId, (int)$d['dossier_id'], $tvaFreq,
                                                  (int)($d['tva_first_month'] ?? 1), $year, $month, $deadlineDay, $dryRun);
                    if ($tvaResult === 'created') $stats['tva_created']++;
                    elseif ($tvaResult === 'exists') $stats['tva_skipped']++;
                    if ($tvaResult) {
                        $stats['details'][] = "TVA {$tvaFreq} dossier #{$d['dossier_id']} ({$d['ref']}): $tvaResult";
                    }
                }

                // ===== 2. Bilan (annuel) =====
                // Le bilan est créé en début d'année pour l'exercice précédent (mois cible = 1, 2 ou 3)
                if (!empty($d['has_bilan']) && $month <= 3) {
                    $bilanResult = self::handleBilan($db, $cabinetId, (int)$d['dossier_id'], $year - 1, $deadlineDay, $dryRun);
                    if ($bilanResult === 'created') $stats['bilan_created']++;
                    elseif ($bilanResult === 'exists') $stats['bilan_skipped']++;
                    if ($bilanResult) {
                        $stats['details'][] = "BILAN dossier #{$d['dossier_id']} ({$d['ref']}): $bilanResult";
                    }
                }

                // ===== 3. Social (mensuel) =====
                if (!empty($d['has_social'])) {
                    $socialResult = self::handleSocial($db, $cabinetId, (int)$d['dossier_id'], $year, $month, $deadlineDay, $dryRun);
                    if ($socialResult === 'created') $stats['social_created']++;
                    elseif ($socialResult === 'exists') $stats['social_skipped']++;
                    if ($socialResult) {
                        $stats['details'][] = "SOCIAL dossier #{$d['dossier_id']} ({$d['ref']}): $socialResult";
                    }
                }
            }

            if ($dryRun === false && !empty($dossiers)) {
                $db->commit();
            }
        } catch (Throwable $e) {
            if ($dryRun === false && $db->inTransaction()) $db->rollBack();
            $stats['errors'][] = $e->getMessage();
        }

        // Audit (uniquement si pas dry-run et que des choses ont été créées)
        $totalCreated = $stats['tva_created'] + $stats['bilan_created'] + $stats['social_created'];
        if (!$dryRun && $totalCreated > 0) {
            Audit::log('auto_periods_generated', 'system', 0, null, [
                'cabinet_id'    => $cabinetId,
                'year'          => $year,
                'month'         => $month,
                'tva_created'   => $stats['tva_created'],
                'bilan_created' => $stats['bilan_created'],
                'social_created'=> $stats['social_created'],
            ], $cabinetId);
        }

        return $stats;
    }

    /**
     * Aperçu (dry-run) de ce qui serait créé.
     */
    public static function previewForCabinet(int $cabinetId, int $year, int $month): array
    {
        return self::generateForCabinet($cabinetId, $year, $month, true);
    }

    /**
     * Génération ciblée pour un seul dossier (utile si l'utilisateur ajoute un dossier en cours d'année).
     */
    public static function generateForDossier(int $cabinetId, int $dossierId, int $year, int $month, bool $dryRun = false): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT d.id AS dossier_id, d.ref, d.label,
                   cfg.tva_frequency, cfg.tva_first_month, cfg.has_bilan, cfg.has_social,
                   cfg.deadline_day_after
            FROM dossiers d
            LEFT JOIN dossier_document_config cfg ON cfg.dossier_id = d.id
            WHERE d.id = ? AND d.cabinet_id = ? AND d.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$dossierId, $cabinetId]);
        $d = $stmt->fetch();
        if (!$d) {
            return ['errors' => ['Dossier introuvable.']];
        }

        $stats = ['tva_created' => 0, 'bilan_created' => 0, 'social_created' => 0, 'errors' => []];
        $deadlineDay = (int)($d['deadline_day_after'] ?? 15);

        if (!$dryRun) $db->beginTransaction();
        try {
            $tvaFreq = (string)($d['tva_frequency'] ?? 'monthly');
            if (in_array($tvaFreq, ['monthly', 'quarterly'], true)) {
                if (self::handleTva($db, $cabinetId, $dossierId, $tvaFreq, (int)($d['tva_first_month'] ?? 1), $year, $month, $deadlineDay, $dryRun) === 'created') {
                    $stats['tva_created']++;
                }
            }
            if (!empty($d['has_bilan']) && $month <= 3) {
                if (self::handleBilan($db, $cabinetId, $dossierId, $year - 1, $deadlineDay, $dryRun) === 'created') {
                    $stats['bilan_created']++;
                }
            }
            if (!empty($d['has_social'])) {
                if (self::handleSocial($db, $cabinetId, $dossierId, $year, $month, $deadlineDay, $dryRun) === 'created') {
                    $stats['social_created']++;
                }
            }
            if (!$dryRun) $db->commit();
        } catch (Throwable $e) {
            if (!$dryRun && $db->inTransaction()) $db->rollBack();
            $stats['errors'][] = $e->getMessage();
        }

        return $stats;
    }

    // ============================================================
    // HANDLERS PRIVÉS PAR VOLET
    // ============================================================

    /**
     * Gère la création d'une période TVA (mensuelle ou trimestrielle).
     * Retourne 'created' / 'exists' / null (selon résultat).
     */
    private static function handleTva(\PDO $db, int $cabinetId, int $dossierId, string $frequency,
                                       int $firstMonth, int $year, int $month, int $deadlineDay, bool $dryRun): ?string
    {
        // En mensuel : on génère pour le mois précédent (TVA Mars créée le 1er Avril)
        // En trimestriel : on génère pour le trimestre précédent
        if ($frequency === 'monthly') {
            $periodMonth = $month - 1;
            $periodYear  = $year;
            if ($periodMonth < 1) { $periodMonth = 12; $periodYear--; }

            // Vérifie existence
            $stmt = $db->prepare("SELECT 1 FROM document_periods
                WHERE cabinet_id = ? AND dossier_id = ? AND volet = 'tva'
                  AND year = ? AND month = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$cabinetId, $dossierId, $periodYear, $periodMonth]);
            if ($stmt->fetchColumn()) return 'exists';

            // Calcul deadline : 1er du mois suivant la période + deadline_day_after - 1 jour
            // Ex: TVA Mars 2026 (mois=3, an=2026) → deadline = 1 Avril 2026 + 19 jours = 20 Avril
            $deadlineMonth = $periodMonth + 1;
            $deadlineYear  = $periodYear;
            if ($deadlineMonth > 12) { $deadlineMonth = 1; $deadlineYear++; }
            $deadlineTs = mktime(0, 0, 0, $deadlineMonth, $deadlineDay, $deadlineYear);
            $deadline = date('Y-m-d', $deadlineTs);

            if ($dryRun) return 'created';

            $db->prepare("INSERT INTO document_periods
                (cabinet_id, dossier_id, volet, frequency, year, month, status, deadline, opened_at, created_at, updated_at)
                VALUES (?, ?, 'tva', 'monthly', ?, ?, 'open', ?, NOW(), NOW(), NOW())")
                ->execute([$cabinetId, $dossierId, $periodYear, $periodMonth, $deadline]);

            return 'created';
        }

        if ($frequency === 'quarterly') {
            // En trimestriel : créer la période quand on est au début du trimestre suivant
            // T1 (jan-mar) → créé en avril (mois 4)
            // T2 (avr-juin) → créé en juillet (mois 7)
            // T3 (juil-sep) → créé en octobre (mois 10)
            // T4 (oct-dec) → créé en janvier de l'année suivante (mois 1)
            $createMonths = [4 => 1, 7 => 2, 10 => 3, 1 => 4]; // mois de création => trimestre couvert
            if (!isset($createMonths[$month])) return null; // pas le bon mois pour créer

            $quarter = $createMonths[$month];
            $periodYear = ($month === 1) ? $year - 1 : $year;

            $stmt = $db->prepare("SELECT 1 FROM document_periods
                WHERE cabinet_id = ? AND dossier_id = ? AND volet = 'tva'
                  AND year = ? AND quarter = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$cabinetId, $dossierId, $periodYear, $quarter]);
            if ($stmt->fetchColumn()) return 'exists';

            // Deadline : 1er du mois suivant le trimestre + deadline_day_after
            // Ex: T1 2026 → deadline = 1 Avril 2026 + 19 jours = 20 Avril
            $deadlineTs = mktime(0, 0, 0, $month, $deadlineDay, $year);
            $deadline = date('Y-m-d', $deadlineTs);

            if ($dryRun) return 'created';

            $db->prepare("INSERT INTO document_periods
                (cabinet_id, dossier_id, volet, frequency, year, quarter, status, deadline, opened_at, created_at, updated_at)
                VALUES (?, ?, 'tva', 'quarterly', ?, ?, 'open', ?, NOW(), NOW(), NOW())")
                ->execute([$cabinetId, $dossierId, $periodYear, $quarter, $deadline]);

            return 'created';
        }

        return null;
    }

    /**
     * Gère la création d'une période Bilan (annuelle).
     * @param int $exerciceYear  Année de l'exercice clôturé (ex: 2025 pour bilan généré début 2026)
     */
    private static function handleBilan(\PDO $db, int $cabinetId, int $dossierId, int $exerciceYear, int $deadlineDay, bool $dryRun): ?string
    {
        // Vérifie existence
        $stmt = $db->prepare("SELECT 1 FROM document_periods
            WHERE cabinet_id = ? AND dossier_id = ? AND volet = 'bilan'
              AND year = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$cabinetId, $dossierId, $exerciceYear]);
        if ($stmt->fetchColumn()) return 'exists';

        // Deadline bilan Maroc : 31 mars de l'année suivant l'exercice
        // (CGI Article 232 : déclaration des résultats dans les 3 mois après clôture exercice)
        $deadline = sprintf('%04d-03-31', $exerciceYear + 1);

        if ($dryRun) return 'created';

        $db->prepare("INSERT INTO document_periods
            (cabinet_id, dossier_id, volet, frequency, year, status, deadline, opened_at, created_at, updated_at)
            VALUES (?, ?, 'bilan', 'annual', ?, 'open', ?, NOW(), NOW(), NOW())")
            ->execute([$cabinetId, $dossierId, $exerciceYear, $deadline]);

        return 'created';
    }

    /**
     * Gère la création d'une période Sociale (mensuelle CNSS).
     */
    private static function handleSocial(\PDO $db, int $cabinetId, int $dossierId, int $year, int $month, int $deadlineDay, bool $dryRun): ?string
    {
        // Comme la TVA mensuelle : on génère pour le mois précédent
        $periodMonth = $month - 1;
        $periodYear  = $year;
        if ($periodMonth < 1) { $periodMonth = 12; $periodYear--; }

        $stmt = $db->prepare("SELECT 1 FROM document_periods
            WHERE cabinet_id = ? AND dossier_id = ? AND volet = 'social'
              AND year = ? AND month = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$cabinetId, $dossierId, $periodYear, $periodMonth]);
        if ($stmt->fetchColumn()) return 'exists';

        // Deadline : CNSS due le 10 du mois suivant (mais on utilise deadline_day_after pour cohérence)
        // Si l'utilisateur veut le standard CNSS : configurer deadline_day_after = 10
        $deadlineMonth = $periodMonth + 1;
        $deadlineYear  = $periodYear;
        if ($deadlineMonth > 12) { $deadlineMonth = 1; $deadlineYear++; }
        $deadlineTs = mktime(0, 0, 0, $deadlineMonth, $deadlineDay, $deadlineYear);
        $deadline = date('Y-m-d', $deadlineTs);

        if ($dryRun) return 'created';

        $db->prepare("INSERT INTO document_periods
            (cabinet_id, dossier_id, volet, frequency, year, month, status, deadline, opened_at, created_at, updated_at)
            VALUES (?, ?, 'social', 'monthly', ?, ?, 'open', ?, NOW(), NOW(), NOW())")
            ->execute([$cabinetId, $dossierId, $periodYear, $periodMonth, $deadline]);

        return 'created';
    }

    /**
     * Formatage humain des stats pour affichage UI.
     */
    public static function formatStats(array $stats): string
    {
        $bits = [];
        if ($stats['tva_created']    > 0) $bits[] = "{$stats['tva_created']} TVA";
        if ($stats['bilan_created']  > 0) $bits[] = "{$stats['bilan_created']} Bilan";
        if ($stats['social_created'] > 0) $bits[] = "{$stats['social_created']} Social";
        $created = !empty($bits) ? implode(' + ', $bits) : '0';

        $skipped = ($stats['tva_skipped'] ?? 0) + ($stats['bilan_skipped'] ?? 0) + ($stats['social_skipped'] ?? 0);
        $msg = "$created créées";
        if ($skipped > 0) $msg .= " · $skipped déjà existantes (ignorées)";
        if (!empty($stats['errors'])) $msg .= " · " . count($stats['errors']) . " erreurs";
        return $msg;
    }
}
