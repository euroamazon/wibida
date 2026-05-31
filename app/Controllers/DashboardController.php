<?php

class DashboardController
{
    public function index(): void
    {
        // Si pas connecté, rediriger vers login
        if (!Auth::check()) {
            redirect('/login');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $user = currentUser();

        // Garde : si pas de cabinet actif (ex: super-admin sur domaine plateforme),
        // rediriger proprement au lieu de planter
        if (!$cabinetId || $cabinetId <= 0) {
            if (Auth::isSuperAdmin()) {
                // Super-admin : aller sur la plateforme
                redirect('/platform');
            }
            // Utilisateur normal sans cabinet : déconnexion forcée
            flash('error', 'Aucun cabinet actif. Reconnecte-toi via le sous-domaine de ton cabinet.');
            Auth::logout();
            redirect('/login');
        }

        // S'assurer que les permissions par défaut existent pour ce cabinet
        DashboardAccess::ensureDefaults($cabinetId);

        // Déterminer quels widgets l'utilisateur peut voir
        $canKpiCards         = DashboardAccess::can('kpi_cards', $user);
        $canRevenueChart     = DashboardAccess::can('revenue_chart', $user);
        $canInvoiceStatus    = DashboardAccess::can('invoice_status', $user);
        $canTasksTrend       = DashboardAccess::can('tasks_trend', $user);
        $canTopCollaborateurs= DashboardAccess::can('top_collaborateurs', $user);
        $canWorkload         = DashboardAccess::can('workload', $user);
        $canRecentActivity   = DashboardAccess::can('recent_activity', $user);
        $canFiscalEvents     = DashboardAccess::can('fiscal_events', $user);

        // Portée de l'activité récente (all / team / self / none)
        $activityScope       = DashboardAccess::activityScope($user);

        // Si l'utilisateur est un collaborateur junior, on filtre les données sur lui
        $shouldFilter = DashboardAccess::shouldFilter($user);

        // ---- KPIs ----
        if ($canKpiCards) {
            if ($shouldFilter) {
                // Collaborateur : seulement SES missions/tâches
                $stmt = $db->prepare("SELECT COUNT(DISTINCT d.id) FROM dossiers d JOIN missions m ON m.dossier_id = d.id WHERE d.cabinet_id = ? AND d.deleted_at IS NULL AND m.responsable_id = ?");
                $stmt->execute([$cabinetId, $userId]);
                $totalDossiers = $stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM missions WHERE cabinet_id = ? AND deleted_at IS NULL AND responsable_id = ?");
                $stmt->execute([$cabinetId, $userId]);
                $totalMissions = $stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM taches WHERE cabinet_id = ? AND assigned_to = ? AND status IN ('a_faire','en_cours') AND deleted_at IS NULL");
                $stmt->execute([$cabinetId, $userId]);
                $tachesActives = $stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM taches WHERE cabinet_id = ? AND assigned_to = ? AND due_date < CURDATE() AND status NOT IN ('termine') AND deleted_at IS NULL");
                $stmt->execute([$cabinetId, $userId]);
                $tachesRetard = $stmt->fetchColumn();
            } else {
                // Vue globale cabinet
                $dossiersStmt = $db->prepare("SELECT COUNT(*) FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL");
                $dossiersStmt->execute([$cabinetId]);
                $totalDossiers = $dossiersStmt->fetchColumn();

                $missionsStmt = $db->prepare("SELECT COUNT(*) FROM missions WHERE cabinet_id = ? AND deleted_at IS NULL");
                $missionsStmt->execute([$cabinetId]);
                $totalMissions = $missionsStmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM taches WHERE cabinet_id = ? AND status IN ('a_faire','en_cours') AND deleted_at IS NULL");
                $stmt->execute([$cabinetId]);
                $tachesActives = $stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COUNT(*) FROM taches WHERE cabinet_id = ? AND due_date < CURDATE() AND status NOT IN ('termine') AND deleted_at IS NULL");
                $stmt->execute([$cabinetId]);
                $tachesRetard = $stmt->fetchColumn();
            }
        } else {
            $totalDossiers = $totalMissions = $tachesActives = $tachesRetard = 0;
        }

        // ---- Upcoming deadlines (selon permission) ----
        $upcomingEvents = [];
        if ($canFiscalEvents) {
            $stmt = $db->prepare("SELECT * FROM fiscal_events WHERE cabinet_id = ? AND date >= CURDATE() AND date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY date LIMIT 5");
            $stmt->execute([$cabinetId]);
            $upcomingEvents = $stmt->fetchAll();
        }

        // ---- Activité récente (filtrage hybride selon scope) ----
        $recentActivity = [];
        if ($canRecentActivity && $activityScope['scope'] !== 'none') {
            if ($activityScope['scope'] === 'all') {
                // Admin / Expert : tout le cabinet
                $stmt = $db->prepare("SELECT al.*, u.first_name, u.last_name FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id WHERE al.cabinet_id = ? ORDER BY al.created_at DESC LIMIT 8");
                $stmt->execute([$cabinetId]);
                $recentActivity = $stmt->fetchAll();
            } elseif (!empty($activityScope['ids'])) {
                // Senior (équipe) / Collaborateur (soi) : filtrage sur user_id IN (...)
                $ids = $activityScope['ids'];
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $sql = "SELECT al.*, u.first_name, u.last_name
                        FROM audit_logs al
                        LEFT JOIN users u ON al.user_id = u.id
                        WHERE al.cabinet_id = ?
                          AND al.user_id IN ({$placeholders})
                        ORDER BY al.created_at DESC
                        LIMIT 8";
                $stmt = $db->prepare($sql);
                $stmt->execute(array_merge([$cabinetId], $ids));
                $recentActivity = $stmt->fetchAll();
            }
        }

        // ---- Invoice stats (visibles seulement si canInvoiceStatus) ----
        $invoiceStats = [];
        if ($canInvoiceStatus) {
            $stmt = $db->prepare("SELECT status, COUNT(*) as cnt, SUM(total_ttc) as total FROM invoices WHERE cabinet_id = ? AND deleted_at IS NULL GROUP BY status");
            $stmt->execute([$cabinetId]);
            $invoiceStats = $stmt->fetchAll(PDO::FETCH_UNIQUE);
        }

        // ---- Collaborator workload (visible selon permission) ----
        $workload = [];
        if ($canWorkload) {
            $stmt = $db->prepare("SELECT u.first_name, u.last_name, COUNT(t.id) as task_count FROM users u LEFT JOIN taches t ON t.assigned_to = u.id AND t.status IN ('a_faire','en_cours') AND t.deleted_at IS NULL WHERE u.cabinet_id = ? AND u.status = 'active' AND u.deleted_at IS NULL GROUP BY u.id ORDER BY task_count DESC LIMIT 6");
            $stmt->execute([$cabinetId]);
            $workload = $stmt->fetchAll();
        }

        // ========================================================
        // 📊 GRAPHIQUES : calculés uniquement si permissions OK
        // ========================================================

        $chartRevenue = $canRevenueChart
            ? $this->computeMonthlyRevenue($db, $cabinetId)
            : null;

        $chartInvoiceStatus = $canInvoiceStatus
            ? $this->computeInvoiceStatusBreakdown($db, $cabinetId)
            : null;

        $chartTasksTrend = $canTasksTrend
            ? $this->computeTasksTrend($db, $cabinetId, $shouldFilter ? $userId : null)
            : null;

        $chartTopCollaborateurs = $canTopCollaborateurs
            ? $this->computeTopCollaborateurs($db, $cabinetId)
            : null;

        // KPI trends seulement si revenue visible
        $kpiTrends = $canRevenueChart
            ? $this->computeKpiTrends($db, $cabinetId)
            : [];

        $pageTitle = 'Tableau de bord';
        ob_start();
        include APP_PATH . '/Views/dashboard/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function mesTaches(): void
    {
        // Inchangé — copié depuis l'original
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $stmt = $db->prepare("SELECT t.*, m.label as mission_label, d.label as dossier_label FROM taches t JOIN missions m ON t.mission_id = m.id JOIN dossiers d ON m.dossier_id = d.id WHERE t.cabinet_id = ? AND t.assigned_to = ? AND t.due_date < CURDATE() AND t.status NOT IN ('termine') AND t.deleted_at IS NULL ORDER BY t.due_date");
        $stmt->execute([$cabinetId, $userId]);
        $lateTasks = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT t.*, m.label as mission_label, d.label as dossier_label FROM taches t JOIN missions m ON t.mission_id = m.id JOIN dossiers d ON m.dossier_id = d.id WHERE t.cabinet_id = ? AND t.assigned_to = ? AND t.due_date = CURDATE() AND t.deleted_at IS NULL ORDER BY t.priority DESC");
        $stmt->execute([$cabinetId, $userId]);
        $todayTasks = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT t.*, m.label as mission_label, d.label as dossier_label FROM taches t JOIN missions m ON t.mission_id = m.id JOIN dossiers d ON m.dossier_id = d.id WHERE t.cabinet_id = ? AND t.assigned_to = ? AND t.due_date > CURDATE() AND t.due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND t.status NOT IN ('termine') AND t.deleted_at IS NULL ORDER BY t.due_date");
        $stmt->execute([$cabinetId, $userId]);
        $upcomingTasks = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT DISTINCT m.*, d.label as dossier_label FROM missions m JOIN dossiers d ON m.dossier_id = d.id WHERE m.cabinet_id = ? AND m.responsable_id = ? AND m.status IN ('en_cours','non_demarre') AND m.deleted_at IS NULL ORDER BY m.due_date LIMIT 10");
        $stmt->execute([$cabinetId, $userId]);
        $activeMissions = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT al.*, u.first_name, u.last_name FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id WHERE al.cabinet_id = ? ORDER BY al.created_at DESC LIMIT 8");
        $stmt->execute([$cabinetId]);
        $recentActivity = $stmt->fetchAll();

        $pageTitle = 'Mes tâches à faire';
        ob_start();
        include APP_PATH . '/Views/dashboard/mes-taches.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    // ========================================================
    // HELPERS PRIVÉS : calculs pour graphiques Chart.js
    // ========================================================

    /**
     * Évolution CA mensuel sur 12 mois + comparaison N-1.
     * Retourne : [labels, revenue_current, revenue_previous]
     */
    private function computeMonthlyRevenue(PDO $db, ?int $cabinetId): array
    {
        if (!$cabinetId || $cabinetId <= 0) return [];
        // 12 derniers mois de l'année courante
        $stmt = $db->prepare("
            SELECT DATE_FORMAT(date_emission, '%Y-%m') AS mois, SUM(total_ttc) AS total
            FROM invoices
            WHERE cabinet_id = ?
              AND deleted_at IS NULL
              AND status IN ('payee','envoyee','partielle')
              AND date_emission >= DATE_SUB(CURDATE(), INTERVAL 24 MONTH)
            GROUP BY DATE_FORMAT(date_emission, '%Y-%m')
            ORDER BY mois
        ");
        $stmt->execute([$cabinetId]);
        $rows = $stmt->fetchAll();

        // Transformer en dictionnaire pour lookup rapide
        $byMonth = [];
        foreach ($rows as $r) {
            $byMonth[$r['mois']] = (float)$r['total'];
        }

        // Construire 12 labels (année courante) et 12 valeurs par année
        $labels = [];
        $currentData = [];
        $previousData = [];

        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-{$i} months"));
            $labels[] = date('M Y', strtotime($month . '-01'));
            $currentData[] = $byMonth[$month] ?? 0;

            // Même mois, année précédente
            $prevMonth = date('Y-m', strtotime($month . '-01 -1 year'));
            $previousData[] = $byMonth[$prevMonth] ?? 0;
        }

        return [
            'labels' => $labels,
            'current' => $currentData,
            'previous' => $previousData,
        ];
    }

    /**
     * Répartition des factures par statut (pour doughnut).
     */
    private function computeInvoiceStatusBreakdown(PDO $db, int $cabinetId): array
    {
        $stmt = $db->prepare("
            SELECT status, COUNT(*) AS cnt, COALESCE(SUM(total_ttc),0) AS total
            FROM invoices
            WHERE cabinet_id = ? AND deleted_at IS NULL
            GROUP BY status
        ");
        $stmt->execute([$cabinetId]);
        $rows = $stmt->fetchAll();

        // Mapper les statuts avec labels FR + couleurs
        $map = [
            'payee'     => ['label' => 'Payées',     'color' => '#2eb872'],
            'envoyee'   => ['label' => 'Envoyées',   'color' => '#4b93eb'],
            'partielle' => ['label' => 'Partielles', 'color' => '#c9a74b'],
            'impayee'   => ['label' => 'Impayées',   'color' => '#c0392b'],
            'brouillon' => ['label' => 'Brouillons', 'color' => '#95a5a6'],
            'annulee'   => ['label' => 'Annulées',   'color' => '#555'],
        ];

        $labels = [];
        $data = [];
        $colors = [];
        foreach ($rows as $r) {
            $meta = $map[$r['status']] ?? ['label' => $r['status'], 'color' => '#888'];
            $labels[] = $meta['label'];
            $data[] = (int)$r['cnt'];
            $colors[] = $meta['color'];
        }

        return ['labels' => $labels, 'data' => $data, 'colors' => $colors];
    }

    /**
     * Tâches complétées vs en retard, par semaine (12 dernières semaines).
     * Si $filterUserId est fourni, ne compte que les tâches assignées à cet user.
     */
    private function computeTasksTrend(PDO $db, int $cabinetId, ?int $filterUserId = null): array
    {
        // Tâches complétées par semaine
        $sql1 = "SELECT YEARWEEK(updated_at, 1) AS yw, COUNT(*) AS cnt FROM taches WHERE cabinet_id = ? AND status = 'termine' AND updated_at >= DATE_SUB(CURDATE(), INTERVAL 12 WEEK)";
        $params1 = [$cabinetId];
        if ($filterUserId) {
            $sql1 .= " AND assigned_to = ?";
            $params1[] = $filterUserId;
        }
        $sql1 .= " GROUP BY YEARWEEK(updated_at, 1)";

        $stmt = $db->prepare($sql1);
        $stmt->execute($params1);
        $completedByWeek = [];
        foreach ($stmt->fetchAll() as $r) {
            $completedByWeek[$r['yw']] = (int)$r['cnt'];
        }

        // Tâches en retard par semaine
        $sql2 = "SELECT YEARWEEK(created_at, 1) AS yw, COUNT(*) AS cnt FROM taches WHERE cabinet_id = ? AND due_date < CURDATE() AND status NOT IN ('termine') AND deleted_at IS NULL AND created_at >= DATE_SUB(CURDATE(), INTERVAL 12 WEEK)";
        $params2 = [$cabinetId];
        if ($filterUserId) {
            $sql2 .= " AND assigned_to = ?";
            $params2[] = $filterUserId;
        }
        $sql2 .= " GROUP BY YEARWEEK(created_at, 1)";

        $stmt = $db->prepare($sql2);
        $stmt->execute($params2);
        $overdueByWeek = [];
        foreach ($stmt->fetchAll() as $r) {
            $overdueByWeek[$r['yw']] = (int)$r['cnt'];
        }

        // Construire les 12 dernières semaines
        $labels = [];
        $completedData = [];
        $overdueData = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = strtotime("-{$i} weeks");
            $yw = (int)date('oW', $date);
            $labels[] = 'S' . date('W', $date);
            $completedData[] = $completedByWeek[$yw] ?? 0;
            $overdueData[] = $overdueByWeek[$yw] ?? 0;
        }

        return [
            'labels' => $labels,
            'completed' => $completedData,
            'overdue' => $overdueData,
        ];
    }

    /**
     * Top 6 collaborateurs par heures travaillées ce mois.
     */
    private function computeTopCollaborateurs(PDO $db, int $cabinetId): array
    {
        $stmt = $db->prepare("
            SELECT u.first_name, u.last_name, COALESCE(SUM(ts.hours),0) AS hours
            FROM users u
            LEFT JOIN timesheets ts ON ts.user_id = u.id
                AND ts.date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                AND ts.date <= LAST_DAY(CURDATE())
            WHERE u.cabinet_id = ?
              AND u.status = 'active'
              AND u.deleted_at IS NULL
            GROUP BY u.id
            HAVING hours > 0
            ORDER BY hours DESC
            LIMIT 6
        ");
        $stmt->execute([$cabinetId]);
        $rows = $stmt->fetchAll();

        $labels = [];
        $data = [];
        foreach ($rows as $r) {
            $labels[] = $r['first_name'] . ' ' . $r['last_name'];
            $data[] = round((float)$r['hours'], 1);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * Variation % sur les KPIs principaux (mois courant vs mois-1).
     */
    private function computeKpiTrends(PDO $db, int $cabinetId): array
    {
        // CA du mois courant vs mois précédent
        $stmt = $db->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN date_emission >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN total_ttc ELSE 0 END), 0) AS current_month,
                COALESCE(SUM(CASE WHEN date_emission >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01')
                              AND date_emission <  DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN total_ttc ELSE 0 END), 0) AS previous_month
            FROM invoices
            WHERE cabinet_id = ?
              AND deleted_at IS NULL
              AND status IN ('payee','envoyee','partielle')
        ");
        $stmt->execute([$cabinetId]);
        $r = $stmt->fetch();

        $revenueCurrentMonth = (float)$r['current_month'];
        $revenuePreviousMonth = (float)$r['previous_month'];
        $revenueTrend = $revenuePreviousMonth > 0
            ? round((($revenueCurrentMonth - $revenuePreviousMonth) / $revenuePreviousMonth) * 100, 1)
            : ($revenueCurrentMonth > 0 ? 100 : 0);

        // Dossiers créés : ce mois vs mois précédent
        $stmt = $db->prepare("
            SELECT COUNT(*)
            FROM dossiers
            WHERE cabinet_id = ?
              AND deleted_at IS NULL
              AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        ");
        $stmt->execute([$cabinetId]);
        $dossiersCurrentMonth = (int)$stmt->fetchColumn();

        return [
            'revenue_current_month'  => $revenueCurrentMonth,
            'revenue_trend'          => $revenueTrend,
            'dossiers_current_month' => $dossiersCurrentMonth,
        ];
    }
}
