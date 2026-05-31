<?php
/**
 * CabExpert — Helper d'agrégation pour la page profil cabinet (super admin).
 *
 * Pré-calcule toutes les données nécessaires aux 7 onglets :
 *  - KPIs (4 cartes par onglet)
 *  - Sparklines (mini-graphiques 30 jours)
 *  - Top utilisateurs
 *  - Top clients
 *  - Score santé décomposé
 *  - Stats abonnement (revenus, jours restants…)
 *  - Activité filtrable
 *  - Documents récents
 */

class CabinetProfileService
{
    /**
     * Calcule les 4 KPIs de l'onglet Identité.
     */
    public static function kpisIdentity(int $cabinetId, array $cabinet): array
    {
        $db = Database::getInstance();

        $totalUsers = (int)($cabinet['user_count'] ?? 0);
        $activeUsers = (int)($cabinet['active_user_count'] ?? 0);
        $totalClients = (int)($cabinet['client_count'] ?? 0);

        // Connexions 7 derniers jours
        $logins7d = 0;
        try {
            $stmt = $db->prepare("
                SELECT COUNT(DISTINCT user_id)
                FROM audit_logs
                WHERE cabinet_id = ?
                  AND action LIKE '%login%'
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $stmt->execute([$cabinetId]);
            $logins7d = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        // Documents totaux
        $totalDocs = 0;
        try {
            $totalDocs = (int)$db->query("SELECT COUNT(*) FROM documents WHERE cabinet_id = $cabinetId AND deleted_at IS NULL")->fetchColumn();
        } catch (\Throwable $e) {}

        return [
            ['icon' => '👥', 'label' => 'Utilisateurs',         'value' => $totalUsers, 'sub' => $activeUsers . ' actifs', 'color' => '#1e3a8a'],
            ['icon' => '🏢', 'label' => 'Clients gérés',        'value' => $totalClients, 'sub' => '', 'color' => '#a855f7'],
            ['icon' => '🔐', 'label' => 'Connexions (7j)',      'value' => $logins7d, 'sub' => 'utilisateurs uniques', 'color' => '#16a34a'],
            ['icon' => '📄', 'label' => 'Documents stockés',    'value' => $totalDocs, 'sub' => '', 'color' => '#d4af37'],
        ];
    }

    /**
     * Calcule les KPIs de l'onglet Abonnement.
     */
    public static function kpisSubscription(int $cabinetId, array $cabinet, ?array $plan): array
    {
        $mrr = $plan ? (float)($plan['price_monthly'] ?? 0) : 0;
        $arr = $mrr * 12;

        // Jours restants
        $daysRemaining = null;
        $endDate = null;
        if ((string)$cabinet['status'] === 'trial' && !empty($cabinet['trial_ends_at'])) {
            $endDate = $cabinet['trial_ends_at'];
        } elseif (!empty($cabinet['subscription_ends_at'])) {
            $endDate = $cabinet['subscription_ends_at'];
        }
        if ($endDate) {
            $daysRemaining = max(0, (int)((strtotime((string)$endDate) - time()) / 86400));
        }

        // Revenus générés total (mois écoulés depuis la création)
        $monthsActive = 0;
        if (!empty($cabinet['created_at'])) {
            $monthsActive = max(0, (int)((time() - strtotime((string)$cabinet['created_at'])) / (86400 * 30)));
        }
        $totalRevenue = $mrr * $monthsActive;

        return [
            ['icon' => '💰', 'label' => 'MRR',                 'value' => formatMoney($mrr), 'sub' => 'mensuel', 'color' => '#16a34a'],
            ['icon' => '💎', 'label' => 'ARR',                 'value' => formatMoney($arr), 'sub' => 'annualisé', 'color' => '#d4af37'],
            ['icon' => '📅', 'label' => 'Jours restants',     'value' => $daysRemaining !== null ? (string)$daysRemaining : '∞', 'sub' => $daysRemaining !== null ? 'avant échéance' : 'sans limite', 'color' => $daysRemaining !== null && $daysRemaining < 15 ? '#dc2626' : '#1e3a8a'],
            ['icon' => '💵', 'label' => 'Revenus cumulés',    'value' => formatMoney($totalRevenue), 'sub' => '~' . $monthsActive . ' mois', 'color' => '#a855f7'],
        ];
    }

    /**
     * KPIs de l'onglet Activité.
     */
    public static function kpisActivity(int $cabinetId): array
    {
        $db = Database::getInstance();
        $today = $week = $month = $unique = 0;
        try {
            $today  = (int)$db->query("SELECT COUNT(*) FROM audit_logs WHERE cabinet_id = $cabinetId AND DATE(created_at) = CURDATE()")->fetchColumn();
            $week   = (int)$db->query("SELECT COUNT(*) FROM audit_logs WHERE cabinet_id = $cabinetId AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
            $month  = (int)$db->query("SELECT COUNT(*) FROM audit_logs WHERE cabinet_id = $cabinetId AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
            $unique = (int)$db->query("SELECT COUNT(DISTINCT user_id) FROM audit_logs WHERE cabinet_id = $cabinetId AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
        } catch (\Throwable $e) {}

        return [
            ['icon' => '📅', 'label' => "Aujourd'hui", 'value' => $today,  'sub' => 'événements',          'color' => '#1e3a8a'],
            ['icon' => '📊', 'label' => '7 jours',     'value' => $week,   'sub' => 'événements',          'color' => '#16a34a'],
            ['icon' => '📈', 'label' => '30 jours',    'value' => $month,  'sub' => 'événements',          'color' => '#a855f7'],
            ['icon' => '👥', 'label' => 'Acteurs',     'value' => $unique, 'sub' => 'utilisateurs (30j)',  'color' => '#d4af37'],
        ];
    }

    /**
     * Sparkline d'activité sur 30 jours.
     */
    public static function activitySparkline(int $cabinetId): array
    {
        $db = Database::getInstance();
        $points = [];
        for ($i = 29; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $points[$day] = 0;
        }
        try {
            $stmt = $db->prepare("
                SELECT DATE(created_at) AS d, COUNT(*) AS n
                FROM audit_logs
                WHERE cabinet_id = ?
                  AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY DATE(created_at)
            ");
            $stmt->execute([$cabinetId]);
            foreach ($stmt->fetchAll() as $r) {
                $d = (string)$r['d'];
                if (isset($points[$d])) $points[$d] = (int)$r['n'];
            }
        } catch (\Throwable $e) {}
        return $points;
    }

    /**
     * Top utilisateurs du cabinet par dernière activité.
     */
    public static function topUsers(int $cabinetId, int $limit = 5): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT u.id, u.first_name, u.last_name, u.email, u.last_login_at, u.status,
                       r.label AS role_label, r.name AS role_name,
                       (SELECT COUNT(*) FROM audit_logs al WHERE al.user_id = u.id AND al.cabinet_id = u.cabinet_id AND al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS actions_30d
                FROM users u
                LEFT JOIN roles r ON r.id = u.role_id
                WHERE u.cabinet_id = ? AND u.deleted_at IS NULL
                ORDER BY u.last_login_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Top clients du cabinet par chiffre de facturation.
     */
    public static function topClients(int $cabinetId, int $limit = 5): array
    {
        $db = Database::getInstance();
        try {
            // Tenter avec table invoices si elle existe
            $stmt = $db->prepare("
                SELECT cl.id, cl.name, cl.email,
                       COALESCE(SUM(i.total_ttc), 0) AS total_ca,
                       COUNT(DISTINCT i.id) AS nb_invoices
                FROM clients cl
                LEFT JOIN invoices i ON i.client_id = cl.id AND i.deleted_at IS NULL
                WHERE cl.cabinet_id = ? AND cl.deleted_at IS NULL
                GROUP BY cl.id, cl.name, cl.email
                ORDER BY total_ca DESC, cl.created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            // Fallback : juste les clients sans CA
            try {
                $stmt = $db->prepare("
                    SELECT id, name, email, 0 AS total_ca, 0 AS nb_invoices
                    FROM clients
                    WHERE cabinet_id = ? AND deleted_at IS NULL
                    ORDER BY created_at DESC LIMIT ?
                ");
                $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
                $stmt->bindValue(2, $limit, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll() ?: [];
            } catch (\Throwable $e2) { return []; }
        }
    }

    /**
     * Documents récemment uploadés.
     */
    public static function recentDocuments(int $cabinetId, int $limit = 5): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT d.id, d.name, d.file_size, d.mime_type, d.created_at,
                       u.first_name, u.last_name, u.email
                FROM documents d
                LEFT JOIN users u ON u.id = d.uploaded_by
                WHERE d.cabinet_id = ? AND d.deleted_at IS NULL
                ORDER BY d.created_at DESC LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Score santé décomposé en sous-scores.
     */
    public static function healthBreakdown(array $cabinet, ?array $plan, ?array $quotas): array
    {
        // Sous-score : Abonnement (échéances)
        $subScore = 100;
        $subIssues = [];
        if (!empty($cabinet['trial_ends_at']) && (string)$cabinet['status'] === 'trial') {
            $daysLeft = (int)((strtotime((string)$cabinet['trial_ends_at']) - time()) / 86400);
            if ($daysLeft < 0) { $subScore = 0; $subIssues[] = 'Essai expiré depuis ' . abs($daysLeft) . ' j'; }
            elseif ($daysLeft < 3)  { $subScore = 30; $subIssues[] = "Essai expire dans $daysLeft j"; }
            elseif ($daysLeft < 7)  { $subScore = 60; $subIssues[] = "Essai expire dans $daysLeft j"; }
        }
        if (!empty($cabinet['subscription_ends_at']) && (string)$cabinet['status'] === 'active') {
            $daysLeft = (int)((strtotime((string)$cabinet['subscription_ends_at']) - time()) / 86400);
            if ($daysLeft < 0) { $subScore = 0; $subIssues[] = 'Abonnement expiré'; }
            elseif ($daysLeft < 7)  { $subScore = 50; $subIssues[] = "Renouvellement dans $daysLeft j"; }
            elseif ($daysLeft < 30) { $subScore = 80; $subIssues[] = "Renouvellement dans $daysLeft j"; }
        }
        if ((string)$cabinet['status'] === 'suspended') { $subScore = 0; $subIssues[] = 'Cabinet suspendu'; }

        // Sous-score : Quotas
        $quotaScore = 100;
        $quotaIssues = [];
        if ($quotas && is_array($quotas)) {
            foreach (['users', 'storage'] as $k) {
                $pct = $quotas[$k]['percent'] ?? null;
                if ($pct === null) continue;
                if ($pct >= 100) { $quotaScore = min($quotaScore, 0); $quotaIssues[] = ucfirst($k) . ' : dépassé (' . round($pct) . '%)'; }
                elseif ($pct >= 90) { $quotaScore = min($quotaScore, 40); $quotaIssues[] = ucfirst($k) . ' : ' . round($pct) . '%'; }
                elseif ($pct >= 75) { $quotaScore = min($quotaScore, 70); $quotaIssues[] = ucfirst($k) . ' : ' . round($pct) . '%'; }
            }
        }

        // Sous-score : Activité (basé sur connexions et activité 30j)
        $activityScore = 50;
        $activityIssues = [];
        $db = Database::getInstance();
        try {
            $logins30 = (int)$db->query("SELECT COUNT(DISTINCT user_id) FROM audit_logs WHERE cabinet_id = " . (int)$cabinet['id'] . " AND action LIKE '%login%' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
            $events30 = (int)$db->query("SELECT COUNT(*) FROM audit_logs WHERE cabinet_id = " . (int)$cabinet['id'] . " AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
            if ($logins30 === 0) { $activityScore = 20; $activityIssues[] = 'Aucune connexion sur 30j'; }
            elseif ($events30 < 10) { $activityScore = 50; $activityIssues[] = 'Activité faible (' . $events30 . ' évts)'; }
            elseif ($events30 < 50) { $activityScore = 80; }
            else { $activityScore = 100; }
        } catch (\Throwable $e) {}

        // Score global = moyenne pondérée
        $globalScore = (int)round(($subScore * 0.5) + ($quotaScore * 0.3) + ($activityScore * 0.2));
        $globalLevel = $globalScore >= 75 ? 'good' : ($globalScore >= 50 ? 'warning' : 'bad');

        return [
            'global' => [
                'score' => $globalScore,
                'level' => $globalLevel,
            ],
            'breakdown' => [
                'subscription' => ['score' => $subScore,      'issues' => $subIssues,      'label' => 'Abonnement', 'icon' => '💳', 'weight' => 50],
                'quotas'       => ['score' => $quotaScore,    'issues' => $quotaIssues,    'label' => 'Quotas',     'icon' => '📊', 'weight' => 30],
                'activity'     => ['score' => $activityScore, 'issues' => $activityIssues, 'label' => 'Activité',   'icon' => '⚡', 'weight' => 20],
            ],
        ];
    }

    /**
     * Activité filtrée pour l'onglet activité.
     */
    public static function activityFiltered(int $cabinetId, array $filter): array
    {
        $db = Database::getInstance();
        $where = ["al.cabinet_id = ?"];
        $params = [$cabinetId];
        if (!empty($filter['type'])) {
            $where[] = "al.action LIKE ?";
            $params[] = '%' . $filter['type'] . '%';
        }
        if (!empty($filter['user_id'])) {
            $where[] = "al.user_id = ?";
            $params[] = (int)$filter['user_id'];
        }
        $days = max(1, (int)($filter['days'] ?? 30));
        $where[] = "al.created_at >= DATE_SUB(NOW(), INTERVAL " . $days . " DAY)";

        try {
            $sql = "SELECT al.*, u.first_name, u.last_name, u.email
                    FROM audit_logs al
                    LEFT JOIN users u ON u.id = al.user_id
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY al.created_at DESC LIMIT 200";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }
}
