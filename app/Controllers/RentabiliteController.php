<?php
/**
 * CabExpert — Vue cabinet : rentabilité de tous les clients.
 *
 * Routes :
 *   GET /clients/rentabilite       → tableau classement complet
 *   GET /clients/rentabilite/export → export CSV
 */
class RentabiliteController
{
    private function checkAccess(): array
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        // Accessible cabinet_admin ET expert (besoin de voir la rentabilité)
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
     * GET /clients/rentabilite
     */
    public function index(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];

        // Filtres
        $months = max(1, min(36, inputInt('months', 12)));
        $source = input('source', 'facturation'); // facturation OU paiements
        if (!in_array($source, ['facturation', 'paiements'], true)) {
            $source = 'facturation';
        }

        $dateTo = date('Y-m-d');
        $dateFrom = date('Y-m-d', strtotime("-$months months"));

        // Valeurs par défaut sécurisées (en cas d'échec calcul)
        $totals = [
            'period_from' => $dateFrom, 'period_to' => $dateTo, 'source' => $source,
            'total_revenue' => 0.0, 'total_cost' => 0.0, 'total_margin' => 0.0,
            'margin_pct' => 0.0, 'total_hours' => 0.0, 'total_clients' => 0,
            'profitable_clients' => 0, 'deficit_clients' => 0,
        ];
        $ranking = [];
        $usersWithoutRate = 0;
        $errorMsg = null;

        // Calculs avec try/catch — si la colonne taux_horaire_cout manque, on retourne 0 plutôt qu'un 500
        try {
            if (!class_exists('ClientProfitability')) {
                throw new RuntimeException('Helper ClientProfitability non disponible. Vérifiez le déploiement.');
            }
            $totals = ClientProfitability::getCabinetTotals($cabinetId, $dateFrom, $dateTo, $source);
            $ranking = ClientProfitability::getCabinetRanking($cabinetId, $dateFrom, $dateTo, $source);
        } catch (Throwable $e) {
            error_log('[CabExpert] /clients/rentabilite calcul failed: ' . $e->getMessage());
            $errorMsg = 'Erreur calcul rentabilité : ' . $e->getMessage();
        }

        // Top 5 rentables / Top 5 déficitaires
        $topProfitable = array_slice($ranking, 0, 5);
        $topDeficit = array_filter($ranking, fn($r) => ($r['margin'] ?? 0) < 0);
        usort($topDeficit, fn($a, $b) => ($a['margin'] ?? 0) <=> ($b['margin'] ?? 0)); // plus déficitaires en premier
        $topDeficit = array_slice($topDeficit, 0, 5);

        // Compter combien d'utilisateurs sans taux (pour avertissement)
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM users
                WHERE cabinet_id = ? AND deleted_at IS NULL
                  AND COALESCE(is_super_admin, 0) = 0
                  AND COALESCE(taux_horaire_cout, 0) = 0
                  AND status = 'active'
            ");
            $stmt->execute([$cabinetId]);
            $usersWithoutRate = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            // Colonne taux_horaire_cout absente : on signale tous les users
            error_log('[CabExpert] usersWithoutRate query failed: ' . $e->getMessage());
            $usersWithoutRate = -1; // signal "colonne manquante"
        }

        if ($errorMsg) {
            flash('error', '⚠️ ' . $errorMsg . ' Vérifiez que la migration SQL Lot 1 (rentabilite_lot1.sql) a bien été exécutée.');
        }

        $pageTitle = '📊 Rentabilité par client';
        ob_start();
        include APP_PATH . '/Views/clients/rentabilite.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * GET /clients/rentabilite/export
     * Export CSV du classement.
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

        $ranking = ClientProfitability::getCabinetRanking($cabinetId, $dateFrom, $dateTo, $source);

        // Audit
        Audit::log('rentabilite_export', 'cabinet', $cabinetId, null, [
            'period_months' => $months,
            'source'        => $source,
            'nb_clients'    => count($ranking),
        ]);

        // Génération CSV
        $filename = 'rentabilite_' . date('Y-m-d') . '_' . $months . 'mois.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        // BOM UTF-8 pour Excel
        fwrite($out, "\xEF\xBB\xBF");

        // En-têtes
        fputcsv($out, [
            'Rang', 'Client', 'Heures', 'Coût (MAD)', 'Revenus (MAD)',
            'Marge (MAD)', 'Marge %', 'Nb factures', 'Taux manquants',
        ], ';');

        foreach ($ranking as $idx => $r) {
            fputcsv($out, [
                $idx + 1,
                $r['client_name'],
                number_format($r['hours'], 2, ',', ' '),
                number_format($r['cost'], 2, ',', ' '),
                number_format($r['revenue'], 2, ',', ' '),
                number_format($r['margin'], 2, ',', ' '),
                number_format($r['margin_pct'], 1, ',', ' ') . '%',
                $r['nb_invoices'],
                $r['has_missing_rates'] ? 'OUI' : 'non',
            ], ';');
        }

        fclose($out);
        exit;
    }
}
