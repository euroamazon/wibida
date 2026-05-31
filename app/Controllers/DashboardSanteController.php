<?php
/**
 * DashboardSanteController — Dashboard Santé du Cabinet
 *
 * Réservé aux cabinet_admin.
 * Affiche les KPIs critiques calculés par CabinetHealth.
 *
 * Lot 3 : utilise le cache 5 min via CabinetHealth::getAllKpis().
 */
class DashboardSanteController
{
    private function checkAccess(): void
    {
        $user = currentUser();
        if (!$user) {
            redirect('/login');
        }
        if (($user['role_name'] ?? '') !== 'cabinet_admin' && empty($user['is_super_admin'])) {
            flash('error', '🔒 Cette page est réservée aux administrateurs du cabinet.');
            redirect('/dashboard');
        }
    }

    /**
     * GET /dashboard-sante
     * GET /dashboard-sante?refresh=1   pour forcer le recalcul
     */
    public function index(): void
    {
        $this->checkAccess();

        $forceRefresh = (bool)inputInt('refresh', 0);

        // Récupération via le cache (ou recalcul si forceRefresh)
        $kpis = CabinetHealth::getAllKpis($forceRefresh);

        // Décompose en variables individuelles pour la vue (rétrocompatibilité Lot 1/2)
        $cashflow      = $kpis['cashflow'];
        $outstanding   = $kpis['outstanding'];
        $overdue       = $kpis['overdue'];
        $pending       = $kpis['pending'];
        $health        = $kpis['health'];
        $teamWorkload  = $kpis['team_workload'];
        $topClients    = $kpis['top_clients'];
        $cashflowTrend = $kpis['cashflow_trend'];

        // Métadonnées cache pour affichage
        $cacheInfo = [
            'cached'          => $kpis['cached'] ?? false,
            'age_seconds'     => $kpis['age_seconds'] ?? 0,
            'computed_at'     => $kpis['computed_at'] ?? '',
            'compute_time_ms' => $kpis['compute_time_ms'] ?? 0,
        ];

        $pageTitle = '🩺 Santé du cabinet';
        ob_start();
        include APP_PATH . '/Views/dashboard/sante.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * GET /dashboard-sante/refresh — vide le cache et redirige vers le dashboard.
     * (Endpoint séparé pour pouvoir être appelé depuis n'importe où, par ex. après modification importante)
     */
    public function refresh(): void
    {
        $this->checkAccess();
        CabinetHealth::clearCache();
        flash('success', '✅ Indicateurs rafraîchis.');
        redirect('/dashboard-sante');
    }
}
