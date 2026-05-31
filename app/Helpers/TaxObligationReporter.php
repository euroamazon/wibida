<?php
/**
 * CabExpert — Reporting obligations fiscales (Lot 4).
 *
 * Calcule les KPIs et agrégations pour la page /fiscal/reports :
 *  - Taux de respect des échéances par client / catégorie / mois
 *  - Top 10 clients les plus en retard
 *  - Charge à venir par mois (heatmap 12 mois)
 *  - Performance par collaborateur
 */

class TaxObligationReporter
{
    /**
     * Rapport global cabinet pour une année.
     */
    public static function cabinetReport(int $cabinetId, int $year): array
    {
        return [
            'year'              => $year,
            'global'            => self::globalKpis($cabinetId, $year),
            'by_category'       => self::byCategory($cabinetId, $year),
            'by_month'          => self::byMonth($cabinetId, $year),
            'top_late_clients'  => self::topLateClients($cabinetId, $year),
            'collaborator_perf' => self::collaboratorPerformance($cabinetId, $year),
            'compliance_rate'   => self::complianceRate($cabinetId, $year),
        ];
    }

    /**
     * KPIs globaux pour l'année.
     */
    private static function globalKpis(int $cabinetId, int $year): array
    {
        $db = Database::getInstance();
        $kpis = [
            'total'        => 0,
            'done'         => 0,
            'late'         => 0,
            'pending'      => 0,
            'in_progress'  => 0,
            'on_time'      => 0, // faites avant la deadline
        ];
        try {
            $stmt = $db->prepare("
                SELECT
                    COUNT(*) AS total,
                    SUM(status = 'done') AS done,
                    SUM(status = 'late') AS late,
                    SUM(status = 'pending') AS pending,
                    SUM(status = 'in_progress') AS in_progress,
                    SUM(status = 'done' AND done_at <= due_date + INTERVAL 1 DAY) AS on_time
                  FROM tax_obligation_instances
                 WHERE cabinet_id = ? AND period_year = ?
            ");
            $stmt->execute([$cabinetId, $year]);
            $r = $stmt->fetch();
            if ($r) {
                foreach ($kpis as $k => $_) {
                    $kpis[$k] = (int)($r[$k] ?? 0);
                }
            }
        } catch (\Throwable $e) {}
        return $kpis;
    }

    /**
     * Stats par catégorie d'obligation.
     */
    private static function byCategory(int $cabinetId, int $year): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT c.category,
                       COUNT(*) AS total,
                       SUM(i.status = 'done') AS done,
                       SUM(i.status = 'late') AS late,
                       SUM(i.status IN ('pending','in_progress')) AS pending
                  FROM tax_obligation_instances i
                  INNER JOIN tax_obligations_catalog c ON c.id = i.obligation_id
                 WHERE i.cabinet_id = ? AND i.period_year = ?
                 GROUP BY c.category
                 ORDER BY total DESC
            ");
            $stmt->execute([$cabinetId, $year]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Charge mensuelle (échéances par mois).
     */
    private static function byMonth(int $cabinetId, int $year): array
    {
        $db = Database::getInstance();
        // Initialiser à zéro pour 12 mois
        $byMonth = [];
        for ($m = 1; $m <= 12; $m++) {
            $byMonth[$m] = ['total' => 0, 'done' => 0, 'late' => 0, 'pending' => 0];
        }
        try {
            $stmt = $db->prepare("
                SELECT MONTH(due_date) AS m,
                       COUNT(*) AS total,
                       SUM(status = 'done') AS done,
                       SUM(status = 'late') AS late,
                       SUM(status IN ('pending','in_progress')) AS pending
                  FROM tax_obligation_instances
                 WHERE cabinet_id = ? AND YEAR(due_date) = ?
                 GROUP BY MONTH(due_date)
            ");
            $stmt->execute([$cabinetId, $year]);
            foreach ($stmt->fetchAll() as $r) {
                $m = (int)$r['m'];
                if (isset($byMonth[$m])) {
                    $byMonth[$m]['total']   = (int)$r['total'];
                    $byMonth[$m]['done']    = (int)$r['done'];
                    $byMonth[$m]['late']    = (int)$r['late'];
                    $byMonth[$m]['pending'] = (int)$r['pending'];
                }
            }
        } catch (\Throwable $e) {}
        return $byMonth;
    }

    /**
     * Top 10 clients avec le plus de retards.
     */
    private static function topLateClients(int $cabinetId, int $year, int $limit = 10): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT cl.id, cl.name,
                       COUNT(*) AS total_late,
                       MAX(DATEDIFF(CURDATE(), i.due_date)) AS max_days_late
                  FROM tax_obligation_instances i
                  INNER JOIN clients cl ON cl.id = i.client_id
                 WHERE i.cabinet_id = ?
                   AND i.period_year = ?
                   AND i.status = 'late'
                 GROUP BY cl.id, cl.name
                 ORDER BY total_late DESC, max_days_late DESC
                 LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $year, PDO::PARAM_INT);
            $stmt->bindValue(3, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Performance par collaborateur.
     */
    private static function collaboratorPerformance(int $cabinetId, int $year): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT u.id, u.first_name, u.last_name,
                       COUNT(*) AS total_assigned,
                       SUM(i.status = 'done') AS done,
                       SUM(i.status = 'late') AS late,
                       SUM(i.status = 'done' AND i.done_at <= i.due_date + INTERVAL 1 DAY) AS on_time
                  FROM tax_obligation_instances i
                  INNER JOIN users u ON u.id = i.assigned_to
                 WHERE i.cabinet_id = ? AND i.period_year = ?
                 GROUP BY u.id, u.first_name, u.last_name
                 ORDER BY done DESC, total_assigned DESC
            ");
            $stmt->execute([$cabinetId, $year]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Calcule le taux de respect global.
     */
    private static function complianceRate(int $cabinetId, int $year): float
    {
        $kpis = self::globalKpis($cabinetId, $year);
        $closedCount = $kpis['done'] + $kpis['late']; // échéances dont le sort est connu
        if ($closedCount === 0) return 0.0;
        return round(($kpis['on_time'] / $closedCount) * 100, 1);
    }
}
