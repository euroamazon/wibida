<?php
/**
 * CabExpert — Vue cabinet : rentabilité par collaborateur.
 *
 * Routes :
 *   GET /collaborateurs/rentabilite        → tableau classement
 *   GET /collaborateurs/rentabilite/export → export CSV
 */
class CollabRentabiliteController
{
    private function checkAccess(): array
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        $roleName = $user['role_name'] ?? '';
        if (!in_array($roleName, ['cabinet_admin', 'expert', 'expert_comptable'], true)
            && empty($user['is_super_admin'])) {
            flash('error', '🔒 Cette page est réservée aux experts et administrateurs.');
            redirect('/dashboard');
        }
        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');
        return ['user' => $user, 'cabinet_id' => $cabinetId];
    }

    /**
     * GET /collaborateurs/rentabilite
     */
    public function index(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];

        // Filtres
        $months = max(1, min(36, inputInt('months', 12)));
        $source = input('source', 'facturation');
        if (!in_array($source, ['facturation', 'paiements'], true)) {
            $source = 'facturation';
        }

        $dateTo = date('Y-m-d');
        $dateFrom = date('Y-m-d', strtotime("-$months months"));

        // Calculs
        $totals = CollaboratorProfitability::getCabinetTotals($cabinetId, $dateFrom, $dateTo, $source);
        $ranking = CollaboratorProfitability::getCabinetRanking($cabinetId, $dateFrom, $dateTo, $source);

        // Top 3 efficaces (déjà triés)
        $topEffective = array_slice($ranking, 0, 3);

        // Bottom 3 (les moins efficaces, mais avec activité)
        $bottomEffective = array_filter($ranking, fn($r) => $r['total_hours'] > 0);
        usort($bottomEffective, fn($a, $b) => $a['efficiency_score'] <=> $b['efficiency_score']);
        $bottomEffective = array_slice($bottomEffective, 0, 3);

        $pageTitle = '👥 Rentabilité par collaborateur';
        ob_start();
        include APP_PATH . '/Views/collaborateurs/rentabilite.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * GET /collaborateurs/rentabilite/export
     */
    public function export(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];

        $months = max(1, min(36, inputInt('months', 12)));
        $source = input('source', 'facturation');
        if (!in_array($source, ['facturation', 'paiements'], true)) {
            $source = 'facturation';
        }

        $dateTo = date('Y-m-d');
        $dateFrom = date('Y-m-d', strtotime("-$months months"));

        $ranking = CollaboratorProfitability::getCabinetRanking($cabinetId, $dateFrom, $dateTo, $source);

        Audit::log('collab_rentabilite_export', 'cabinet', $cabinetId, null, [
            'period_months' => $months,
            'source'        => $source,
            'nb_collabs'    => count($ranking),
        ]);

        $filename = 'rentabilite_collabs_' . date('Y-m-d') . '_' . $months . 'mois.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8

        fputcsv($out, [
            'Rang', 'Collaborateur', 'Rôle', 'Heures totales', 'Heures facturables',
            '% Billable', 'Taux horaire', 'Coût (MAD)', 'Revenus (MAD)',
            'Marge (MAD)', 'Marge %', 'Score efficacité', 'Nb clients',
        ], ';');

        foreach ($ranking as $idx => $r) {
            fputcsv($out, [
                $idx + 1,
                trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')),
                $r['role_label'] ?? '',
                number_format($r['total_hours'], 2, ',', ' '),
                number_format($r['billable_hours'], 2, ',', ' '),
                number_format($r['billable_pct'], 1, ',', ' ') . '%',
                number_format($r['hourly_cost'], 2, ',', ' '),
                number_format($r['total_cost'], 2, ',', ' '),
                number_format($r['revenue'], 2, ',', ' '),
                number_format($r['margin'], 2, ',', ' '),
                number_format($r['margin_pct'], 1, ',', ' ') . '%',
                $r['efficiency_score'],
                $r['nb_clients'],
            ], ';');
        }

        fclose($out);
        exit;
    }
}
