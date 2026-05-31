<?php
/**
 * CabExpert — Générateur d'instances d'échéances fiscales (Lot 2).
 *
 * Génère automatiquement les `tax_obligation_instances` pour les 12 mois à venir
 * en se basant sur :
 *  - Les obligations affectées à chaque client (`client_tax_obligations`)
 *  - Le catalogue (fréquence, due_day, due_offset_months, due_specific)
 *  - Les jours fériés marocains (décalage automatique)
 *
 * Idempotent : la clé unique (client_id, obligation_id, period_label)
 * empêche les doublons si on relance.
 *
 * Méthode publique principale : generateForCabinet($cabinetId, $monthsAhead)
 */

class TaxObligationGenerator
{
    /**
     * Génère les instances pour TOUS les cabinets, sur N mois à venir.
     * Appelé par le cron quotidien.
     */
    public static function generateAll(int $monthsAhead = 12): array
    {
        $db = Database::getInstance();
        $totals = ['cabinets' => 0, 'created' => 0, 'skipped' => 0, 'errors' => 0];

        try {
            $cabinets = $db->query("SELECT id FROM cabinets WHERE deleted_at IS NULL AND status IN ('active','trial')")->fetchAll(PDO::FETCH_COLUMN);
        } catch (\Throwable $e) { return $totals; }

        foreach ($cabinets as $cabId) {
            $totals['cabinets']++;
            $r = self::generateForCabinet((int)$cabId, $monthsAhead);
            $totals['created'] += $r['created'];
            $totals['skipped'] += $r['skipped'];
            $totals['errors']  += $r['errors'];
        }
        return $totals;
    }

    /**
     * Génère les instances pour un cabinet donné.
     */
    public static function generateForCabinet(int $cabinetId, int $monthsAhead = 12): array
    {
        $db = Database::getInstance();
        $stats = ['created' => 0, 'skipped' => 0, 'errors' => 0];

        try {
            $stmt = $db->prepare("
                SELECT cto.*,
                       c.code, c.name AS obligation_name, c.frequency,
                       c.due_day, c.due_offset_months, c.due_specific,
                       c.default_lead_days
                  FROM client_tax_obligations cto
                  INNER JOIN tax_obligations_catalog c ON c.id = cto.obligation_id
                 WHERE cto.cabinet_id = ?
                   AND cto.is_active = 1
                   AND c.is_active = 1
                   AND (cto.start_date IS NULL OR cto.start_date <= CURDATE())
                   AND (cto.end_date IS NULL OR cto.end_date >= CURDATE())
            ");
            $stmt->execute([$cabinetId]);
            $rows = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return $stats; }

        foreach ($rows as $row) {
            $r = self::generateForRow($row, $monthsAhead);
            $stats['created'] += $r['created'];
            $stats['skipped'] += $r['skipped'];
            $stats['errors']  += $r['errors'];
        }
        return $stats;
    }

    /**
     * Génère les instances pour une affectation (1 client × 1 obligation).
     */
    private static function generateForRow(array $row, int $monthsAhead): array
    {
        $stats = ['created' => 0, 'skipped' => 0, 'errors' => 0];

        $obligation = [
            'code'              => $row['code'],
            'frequency'         => $row['frequency'],
            'due_day'           => $row['due_day'],
            'due_offset_months' => $row['due_offset_months'],
            'due_specific'      => $row['due_specific'],
        ];

        // Construire la liste des périodes à générer selon la fréquence
        $periods = self::buildPeriodsList($row['frequency'], $monthsAhead);

        foreach ($periods as $p) {
            $year = $p['year'];
            $month = $p['month'] ?? null;
            $quarter = $p['quarter'] ?? null;
            $label = $p['label'];

            // Calcul date butoir
            $dueDateOriginal = TaxObligationService::computeDueDate($obligation, $year, $month, $quarter);
            if (!$dueDateOriginal) { $stats['skipped']++; continue; }

            // Décalage si week-end / jour férié
            $dueDate = TaxObligationService::shiftIfHoliday($dueDateOriginal);

            // Insertion idempotente
            $ok = self::insertInstance(
                (int)$row['cabinet_id'],
                (int)$row['client_id'],
                (int)$row['obligation_id'],
                (int)$row['id'], // client_obligation_id
                $year, $month, $quarter, $label,
                $dueDate, $dueDateOriginal,
                $row['assigned_to'] ? (int)$row['assigned_to'] : null
            );
            if ($ok === 'created')      $stats['created']++;
            elseif ($ok === 'skipped')  $stats['skipped']++;
            else                         $stats['errors']++;
        }
        return $stats;
    }

    /**
     * Construit la liste des périodes à couvrir selon la fréquence.
     */
    private static function buildPeriodsList(string $frequency, int $monthsAhead): array
    {
        $periods = [];
        $now = new \DateTimeImmutable('first day of this month');

        if ($frequency === 'monthly') {
            // Période = mois courant + N mois suivants
            for ($i = 0; $i < $monthsAhead; $i++) {
                $d = $now->modify("+{$i} month");
                $periods[] = [
                    'year'  => (int)$d->format('Y'),
                    'month' => (int)$d->format('n'),
                    'label' => $d->format('Y-m'),
                ];
            }
        }
        elseif ($frequency === 'quarterly') {
            // 4 trimestres glissants pour les 12 prochains mois
            $currentQuarter = (int)ceil((int)$now->format('n') / 3);
            $currentYear = (int)$now->format('Y');
            $count = (int)ceil($monthsAhead / 3);
            for ($i = 0; $i < $count; $i++) {
                $q = $currentQuarter + $i;
                $y = $currentYear;
                while ($q > 4) { $q -= 4; $y++; }
                $periods[] = [
                    'year'    => $y,
                    'quarter' => $q,
                    'label'   => sprintf('%04d-Q%d', $y, $q),
                ];
            }
        }
        elseif ($frequency === 'annual') {
            // Année courante + année prochaine
            $currentYear = (int)$now->format('Y');
            $periods[] = ['year' => $currentYear, 'label' => (string)$currentYear];
            if ($monthsAhead >= 6) {
                $periods[] = ['year' => $currentYear + 1, 'label' => (string)($currentYear + 1)];
            }
        }
        elseif ($frequency === 'semestrial') {
            // 2 semestres pour 12 mois
            $currentYear = (int)$now->format('Y');
            $currentSem = (int)$now->format('n') <= 6 ? 1 : 2;
            $count = (int)ceil($monthsAhead / 6);
            for ($i = 0; $i < $count; $i++) {
                $s = $currentSem + $i;
                $y = $currentYear;
                while ($s > 2) { $s -= 2; $y++; }
                $periods[] = [
                    'year'  => $y,
                    'month' => $s === 1 ? 6 : 12,
                    'label' => sprintf('%04d-S%d', $y, $s),
                ];
            }
        }
        // 'oneoff' : pas de génération automatique

        return $periods;
    }

    /**
     * Insertion idempotente d'une instance.
     * Retourne 'created' / 'skipped' / 'error'.
     */
    private static function insertInstance(
        int $cabinetId, int $clientId, int $obligationId, int $clientObligationId,
        int $year, ?int $month, ?int $quarter, string $periodLabel,
        string $dueDate, string $originalDueDate, ?int $assignedTo
    ): string {
        $db = Database::getInstance();
        try {
            // Vérifier existence
            $stmt = $db->prepare("
                SELECT id FROM tax_obligation_instances
                 WHERE client_id = ? AND obligation_id = ? AND period_label = ?
                 LIMIT 1
            ");
            $stmt->execute([$clientId, $obligationId, $periodLabel]);
            if ($stmt->fetchColumn()) return 'skipped';

            // Insertion
            $stmt = $db->prepare("
                INSERT INTO tax_obligation_instances
                    (cabinet_id, client_id, obligation_id, client_obligation_id,
                     period_year, period_month, period_quarter, period_label,
                     due_date, original_due_date, status, assigned_to)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
            ");
            $stmt->execute([
                $cabinetId, $clientId, $obligationId, $clientObligationId,
                $year, $month, $quarter, $periodLabel,
                $dueDate, $originalDueDate, $assignedTo,
            ]);
            return 'created';
        } catch (\Throwable $e) {
            error_log('TaxObligationGenerator insert error: ' . $e->getMessage());
            return 'error';
        }
    }

    /**
     * Marque les instances en retard (statut 'pending' ou 'in_progress' avec due_date < aujourd'hui).
     */
    public static function markLateInstances(): int
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                UPDATE tax_obligation_instances
                   SET status = 'late'
                 WHERE status IN ('pending','in_progress')
                   AND due_date < CURDATE()
            ");
            $stmt->execute();
            return $stmt->rowCount();
        } catch (\Throwable $e) { return 0; }
    }
}
