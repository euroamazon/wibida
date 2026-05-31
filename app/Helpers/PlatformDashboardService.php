<?php
/**
 * CabExpert — Service d'agrégation pour le dashboard global super admin.
 *
 * Centralise tous les calculs business :
 *  - KPIs : MRR / ARR / cabinets actifs / nouveaux ce mois (avec compare M-1)
 *  - Tendances : évolution MRR 12 mois, acquisitions, répartition plans
 *  - Top cabinets : MRR / trials expirant / plus engagés
 *  - Alertes inter-cabinets
 *  - Activité globale super admin
 */

class PlatformDashboardService
{
    /**
     * KPIs business avec comparaison M-1.
     */
    public static function kpis(): array
    {
        $db = Database::getInstance();

        $monthStart     = date('Y-m-01');
        $monthEnd       = date('Y-m-t');
        $prevMonthStart = date('Y-m-01', strtotime('first day of last month'));
        $prevMonthEnd   = date('Y-m-t',  strtotime('last day of last month'));

        // MRR actuel
        $mrr = 0.0;
        try {
            $stmt = $db->query("
                SELECT COALESCE(SUM(sp.price_monthly), 0)
                FROM cabinets c
                INNER JOIN subscription_plans sp ON sp.slug = c.plan
                WHERE c.deleted_at IS NULL AND c.status = 'active'
            ");
            $mrr = (float)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        // MRR mois dernier (approximation : actifs créés avant fin M-1)
        $mrrPrev = 0.0;
        try {
            $stmt = $db->prepare("
                SELECT COALESCE(SUM(sp.price_monthly), 0)
                FROM cabinets c
                INNER JOIN subscription_plans sp ON sp.slug = c.plan
                WHERE c.deleted_at IS NULL
                  AND c.status = 'active'
                  AND c.created_at <= ?
            ");
            $stmt->execute([$prevMonthEnd . ' 23:59:59']);
            $mrrPrev = (float)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        // Cabinets actifs payants
        $activeCabinets = 0;
        try {
            $activeCabinets = (int)$db->query("SELECT COUNT(*) FROM cabinets WHERE deleted_at IS NULL AND status = 'active'")->fetchColumn();
        } catch (\Throwable $e) {}

        $activeCabinetsPrev = 0;
        try {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM cabinets
                WHERE deleted_at IS NULL AND status = 'active' AND created_at <= ?
            ");
            $stmt->execute([$prevMonthEnd . ' 23:59:59']);
            $activeCabinetsPrev = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        // Nouveaux cabinets ce mois / mois dernier
        $newThisMonth = 0;
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM cabinets WHERE deleted_at IS NULL AND created_at BETWEEN ? AND ?");
            $stmt->execute([$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59']);
            $newThisMonth = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        $newPrevMonth = 0;
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM cabinets WHERE deleted_at IS NULL AND created_at BETWEEN ? AND ?");
            $stmt->execute([$prevMonthStart . ' 00:00:00', $prevMonthEnd . ' 23:59:59']);
            $newPrevMonth = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        // Statuts globaux
        $statusCounts = ['active' => 0, 'trial' => 0, 'suspended' => 0, 'expired' => 0];
        try {
            $stmt = $db->query("SELECT status, COUNT(*) AS nb FROM cabinets WHERE deleted_at IS NULL GROUP BY status");
            foreach ($stmt->fetchAll() as $r) {
                $statusCounts[$r['status']] = (int)$r['nb'];
            }
        } catch (\Throwable $e) {}

        $totalCabinets = array_sum($statusCounts);
        $totalUsers = 0;
        try {
            $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE is_super_admin = 0 AND deleted_at IS NULL")->fetchColumn();
        } catch (\Throwable $e) {}

        return [
            'mrr'                  => $mrr,
            'mrr_prev'             => $mrrPrev,
            'mrr_delta_pct'        => self::pct($mrr, $mrrPrev),
            'arr'                  => $mrr * 12,
            'active_cabinets'      => $activeCabinets,
            'active_cabinets_prev' => $activeCabinetsPrev,
            'active_delta'         => $activeCabinets - $activeCabinetsPrev,
            'new_this_month'       => $newThisMonth,
            'new_prev_month'       => $newPrevMonth,
            'new_delta_pct'        => self::pct($newThisMonth, $newPrevMonth),
            'status_counts'        => $statusCounts,
            'total_cabinets'       => $totalCabinets,
            'total_users'          => $totalUsers,
            'period_label'         => self::frenchMonth(date('n')) . ' ' . date('Y'),
            'period_label_prev'    => self::frenchMonth((int)date('n', strtotime('-1 month'))) . ' ' . date('Y', strtotime('-1 month')),
        ];
    }

    public static function mrrTrend12m(): array
    {
        $db = Database::getInstance();
        $points = [];

        for ($i = 11; $i >= 0; $i--) {
            $date = date('Y-m-t', strtotime("-{$i} months"));
            try {
                $stmt = $db->prepare("
                    SELECT COALESCE(SUM(sp.price_monthly), 0)
                    FROM cabinets c
                    INNER JOIN subscription_plans sp ON sp.slug = c.plan
                    WHERE c.deleted_at IS NULL
                      AND c.created_at <= ?
                      AND c.status = 'active'
                ");
                $stmt->execute([$date . ' 23:59:59']);
                $mrr = (float)$stmt->fetchColumn();
            } catch (\Throwable $e) { $mrr = 0.0; }
            $points[] = [
                'month'       => date('Y-m', strtotime($date)),
                'month_label' => self::frenchMonthShort((int)date('n', strtotime($date))),
                'mrr'         => $mrr,
            ];
        }
        return $points;
    }

    public static function acquisitionsTrend12m(): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->query("
                SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS nb
                FROM cabinets
                WHERE deleted_at IS NULL AND created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                GROUP BY ym ORDER BY ym ASC
            ");
            $rows = $stmt->fetchAll();
        } catch (\Throwable $e) { $rows = []; }

        $byMonth = [];
        foreach ($rows as $r) $byMonth[$r['ym']] = (int)$r['nb'];

        $points = [];
        for ($i = 11; $i >= 0; $i--) {
            $ts = strtotime("-{$i} months");
            $ym = date('Y-m', $ts);
            $points[] = [
                'month'       => $ym,
                'month_label' => self::frenchMonthShort((int)date('n', $ts)),
                'count'       => $byMonth[$ym] ?? 0,
            ];
        }
        return $points;
    }

    public static function planDistribution(): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->query("
                SELECT
                    c.plan AS slug,
                    COALESCE(sp.name, c.plan) AS plan_name,
                    COALESCE(sp.price_monthly, 0) AS price_monthly,
                    COUNT(*) AS nb,
                    COALESCE(SUM(CASE WHEN c.status = 'active' THEN sp.price_monthly ELSE 0 END), 0) AS mrr
                FROM cabinets c
                LEFT JOIN subscription_plans sp ON sp.slug = c.plan
                WHERE c.deleted_at IS NULL
                GROUP BY c.plan, sp.name, sp.price_monthly
                ORDER BY nb DESC
            ");
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    // =========================================================================
    //  TOP CABINETS
    // =========================================================================

    public static function topByMRR(int $limit = 5): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT c.id, c.name, c.slug, c.plan, c.status, sp.price_monthly,
                       (SELECT COUNT(*) FROM users u WHERE u.cabinet_id = c.id AND u.deleted_at IS NULL) AS user_count
                FROM cabinets c
                INNER JOIN subscription_plans sp ON sp.slug = c.plan
                WHERE c.deleted_at IS NULL AND c.status = 'active'
                ORDER BY sp.price_monthly DESC, c.created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    public static function trialExpiring(int $days = 7, int $limit = 10): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT id, name, slug, plan, trial_ends_at,
                       DATEDIFF(trial_ends_at, CURDATE()) AS days_left
                FROM cabinets
                WHERE deleted_at IS NULL AND status = 'trial'
                  AND trial_ends_at IS NOT NULL
                  AND trial_ends_at >= CURDATE()
                  AND trial_ends_at <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                ORDER BY trial_ends_at ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, $days, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    public static function mostEngaged7d(int $limit = 5): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT c.id, c.name, c.slug, c.plan,
                       COUNT(DISTINCT u.id) AS active_users,
                       MAX(u.last_login_at) AS last_login
                FROM cabinets c
                INNER JOIN users u ON u.cabinet_id = c.id
                WHERE c.deleted_at IS NULL AND u.deleted_at IS NULL
                  AND u.last_login_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                GROUP BY c.id, c.name, c.slug, c.plan
                ORDER BY active_users DESC, last_login DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    // =========================================================================
    //  ALERTES
    // =========================================================================

    public static function alerts(): array
    {
        $db = Database::getInstance();
        $out = [
            'fatal_errors_24h'   => [],
            'quota_exceeded'     => [],
            'inactive_30d'       => [],
            'trials_expiring_7d' => [],
        ];

        try {
            $stmt = $db->query("
                SELECT e.cabinet_id, c.name AS cabinet_name, c.slug,
                       COUNT(*) AS nb, MAX(e.created_at) AS last_at,
                       MAX(e.message) AS sample_message
                FROM error_logs e
                INNER JOIN cabinets c ON c.id = e.cabinet_id
                WHERE e.level IN ('fatal','critical')
                  AND e.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                  AND c.deleted_at IS NULL
                GROUP BY e.cabinet_id, c.name, c.slug
                ORDER BY nb DESC LIMIT 10
            ");
            $out['fatal_errors_24h'] = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {}

        try {
            $stmt = $db->query("
                SELECT a.cabinet_id, c.name AS cabinet_name, c.slug,
                       a.quota_key, a.threshold, a.usage_value, a.quota_value, a.notified_at
                FROM cabinet_quota_alerts a
                INNER JOIN cabinets c ON c.id = a.cabinet_id
                WHERE a.threshold = 100
                  AND a.notified_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                  AND c.deleted_at IS NULL
                ORDER BY a.notified_at DESC LIMIT 10
            ");
            $out['quota_exceeded'] = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {}

        try {
            $stmt = $db->query("
                SELECT c.id, c.name, c.slug, c.plan, c.status,
                       (SELECT MAX(u.last_login_at) FROM users u WHERE u.cabinet_id = c.id AND u.deleted_at IS NULL) AS last_login
                FROM cabinets c
                WHERE c.deleted_at IS NULL AND c.status IN ('active','trial')
                HAVING last_login IS NOT NULL AND last_login < DATE_SUB(NOW(), INTERVAL 30 DAY)
                ORDER BY last_login ASC LIMIT 10
            ");
            $out['inactive_30d'] = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {}

        $out['trials_expiring_7d'] = self::trialExpiring(7, 10);
        return $out;
    }

    // =========================================================================
    //  ACTIVITÉ GLOBALE SUPER ADMIN
    // =========================================================================

    public static function recentSubscriptionEvents(int $limit = 15): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT sh.*, c.name AS cabinet_name, c.slug AS cabinet_slug,
                       u.email AS triggered_by_email,
                       CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS triggered_by_name
                FROM subscription_history sh
                INNER JOIN cabinets c ON c.id = sh.cabinet_id
                LEFT JOIN users u ON u.id = sh.triggered_by
                WHERE c.deleted_at IS NULL
                ORDER BY sh.created_at DESC LIMIT ?
            ");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    // =========================================================================
    //  Helpers privés
    // =========================================================================

    private static function pct(float $current, float $previous): float
    {
        if ($previous <= 0) return $current > 0 ? 100.0 : 0.0;
        return round(($current - $previous) * 100 / $previous, 1);
    }

    private static function frenchMonth(int $m): string
    {
        $mois = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
        return $mois[$m] ?? '';
    }

    private static function frenchMonthShort(int $m): string
    {
        $mois = ['', 'Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
        return $mois[$m] ?? '';
    }
}
