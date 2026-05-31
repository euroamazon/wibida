<?php
/**
 * CabExpert — Calcul de la rentabilité par client.
 *
 * Sources de revenus :
 *   - 'facturation' : factures émises (date_emission) sur la période
 *   - 'paiements'   : paiements reçus (table payments) sur la période
 *
 * Calcul du coût :
 *   - Somme des heures × taux_horaire_cout du collaborateur
 *   - Inclut les heures non-billables (vrai coût complet)
 *   - Les users sans taux défini (=0) sont exclus du coût mais comptés en heures
 *
 * Marge :
 *   - Marge brute = Revenus - Coûts
 *   - Marge % = (Marge / Revenus) × 100
 *   - Si Revenus = 0, la marge % n'a pas de sens (return 0)
 */
class ClientProfitability
{
    /**
     * Calcule la rentabilité d'un client sur une période donnée.
     *
     * @param int    $clientId
     * @param string $dateFrom    Format Y-m-d
     * @param string $dateTo      Format Y-m-d
     * @param string $source      'facturation' ou 'paiements'
     * @return array
     */
    public static function compute(int $clientId, string $dateFrom, string $dateTo, string $source = 'facturation'): array
    {
        $cabinetId = currentCabinetId();
        if ($cabinetId === null) {
            return self::emptyResult($source);
        }
        if ($clientId <= 0) {
            return self::emptyResult($source);
        }

        // Vérification que le client appartient bien au cabinet
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM clients WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$clientId, $cabinetId]);
        if (!$stmt->fetch()) {
            return self::emptyResult($source);
        }

        $costData = self::computeCost($clientId, $cabinetId, $dateFrom, $dateTo);
        $revenueData = self::computeRevenue($clientId, $cabinetId, $dateFrom, $dateTo, $source);

        $cost = (float)$costData['total_cost'];
        $revenue = (float)$revenueData['total_revenue'];
        $margin = $revenue - $cost;
        $marginPct = $revenue > 0 ? round(($margin / $revenue) * 100, 1) : 0;

        // Suggestion tarifaire : si marge < 25%, calculer le tarif horaire recommandé
        $hours = (float)$costData['total_hours'];
        $suggestedHourly = null;
        if ($hours > 0 && $marginPct < 25 && $cost > 0) {
            // Pour atteindre 25% de marge : revenue_target = cost / 0.75
            $revenueTarget = $cost / 0.75;
            $suggestedHourly = round($revenueTarget / $hours, 0);
        }

        return [
            'client_id'        => $clientId,
            'period_from'      => $dateFrom,
            'period_to'        => $dateTo,
            'source'           => $source,
            'total_revenue'    => $revenue,
            'total_cost'       => $cost,
            'margin'           => $margin,
            'margin_pct'       => $marginPct,
            'total_hours'      => $hours,
            'billable_hours'   => (float)$costData['billable_hours'],
            'non_billable_hours' => (float)$costData['non_billable_hours'],
            'billable_pct'     => $hours > 0 ? round(($costData['billable_hours'] / $hours) * 100, 1) : 0,
            'avg_hourly_cost'  => $hours > 0 ? round($cost / $hours, 2) : 0,
            'suggested_hourly' => $suggestedHourly,
            'nb_invoices'      => (int)$revenueData['nb_invoices'],
            'nb_collaborators' => (int)$costData['nb_collaborators'],
            'has_missing_rates'=> (bool)$costData['has_missing_rates'],
        ];
    }

    /**
     * Calcule le coût (somme heures × taux) sur la période.
     */
    private static function computeCost(int $clientId, int $cabinetId, string $dateFrom, string $dateTo): array
    {
        $db = Database::getInstance();

        // Vérifier que la colonne taux_horaire_cout existe (migration Lot 1)
        // Sinon on retourne un coût=0 plutôt que de planter avec une erreur SQL
        if (!self::hasTauxHoraireColumn()) {
            try {
                $stmt = $db->prepare("
                    SELECT
                        COALESCE(SUM(t.hours), 0) AS total_hours,
                        COALESCE(SUM(CASE WHEN t.is_billable = 1 THEN t.hours ELSE 0 END), 0) AS billable_hours,
                        COALESCE(SUM(CASE WHEN t.is_billable = 0 THEN t.hours ELSE 0 END), 0) AS non_billable_hours,
                        COUNT(DISTINCT t.user_id) AS nb_collaborators
                    FROM timesheets t
                    JOIN dossiers d ON d.id = t.dossier_id
                    WHERE d.client_id = ?
                      AND t.cabinet_id = ?
                      AND t.date BETWEEN ? AND ?
                      AND t.deleted_at IS NULL
                ");
                $stmt->execute([$clientId, $cabinetId, $dateFrom, $dateTo]);
                $row = $stmt->fetch() ?: [];
                return [
                    'total_hours'         => (float)($row['total_hours'] ?? 0),
                    'billable_hours'      => (float)($row['billable_hours'] ?? 0),
                    'non_billable_hours'  => (float)($row['non_billable_hours'] ?? 0),
                    'total_cost'          => 0.0,  // colonne manquante → pas de coût calculable
                    'nb_collaborators'    => (int)($row['nb_collaborators'] ?? 0),
                    'has_missing_rates'   => true,
                ];
            } catch (Throwable $e) {
                error_log('[CabExpert] computeCost (no taux col) failed: ' . $e->getMessage());
                return ['total_hours'=>0,'billable_hours'=>0,'non_billable_hours'=>0,'total_cost'=>0,'nb_collaborators'=>0,'has_missing_rates'=>true];
            }
        }

        try {
            // Heures via timesheets : timesheets → tache → mission → dossier → client
            // OU directement timesheets → dossier → client (si timesheet a dossier_id direct)
            $stmt = $db->prepare("
                SELECT
                    COALESCE(SUM(t.hours), 0) AS total_hours,
                    COALESCE(SUM(CASE WHEN t.is_billable = 1 THEN t.hours ELSE 0 END), 0) AS billable_hours,
                    COALESCE(SUM(CASE WHEN t.is_billable = 0 THEN t.hours ELSE 0 END), 0) AS non_billable_hours,
                    COALESCE(SUM(t.hours * COALESCE(u.taux_horaire_cout, 0)), 0) AS total_cost,
                    COUNT(DISTINCT t.user_id) AS nb_collaborators,
                    SUM(CASE WHEN COALESCE(u.taux_horaire_cout, 0) = 0 THEN 1 ELSE 0 END) AS users_without_rate
                FROM timesheets t
                JOIN users u ON u.id = t.user_id
                JOIN dossiers d ON d.id = t.dossier_id
                WHERE d.client_id = ?
                  AND t.cabinet_id = ?
                  AND t.date BETWEEN ? AND ?
                  AND t.deleted_at IS NULL
            ");
            $stmt->execute([$clientId, $cabinetId, $dateFrom, $dateTo]);
            $row = $stmt->fetch() ?: [];

            return [
                'total_hours'         => (float)($row['total_hours'] ?? 0),
                'billable_hours'      => (float)($row['billable_hours'] ?? 0),
                'non_billable_hours'  => (float)($row['non_billable_hours'] ?? 0),
                'total_cost'          => (float)($row['total_cost'] ?? 0),
                'nb_collaborators'    => (int)($row['nb_collaborators'] ?? 0),
                'has_missing_rates'   => ((int)($row['users_without_rate'] ?? 0)) > 0,
            ];
        } catch (Throwable $e) {
            error_log('[CabExpert] computeCost failed: ' . $e->getMessage());
            return ['total_hours'=>0,'billable_hours'=>0,'non_billable_hours'=>0,'total_cost'=>0,'nb_collaborators'=>0,'has_missing_rates'=>true];
        }
    }

    /**
     * Vérifie (avec cache statique) si la colonne taux_horaire_cout existe sur users.
     */
    private static function hasTauxHoraireColumn(): bool
    {
        static $cache = null;
        if ($cache !== null) return $cache;
        try {
            $db = Database::getInstance();
            $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'taux_horaire_cout'");
            $cache = (bool)$stmt->fetch();
        } catch (Throwable $e) {
            $cache = false;
        }
        return $cache;
    }

    /**
     * Calcule les revenus selon la source choisie.
     */
    private static function computeRevenue(int $clientId, int $cabinetId, string $dateFrom, string $dateTo, string $source): array
    {
        $db = Database::getInstance();

        if ($source === 'paiements') {
            // Revenus = paiements reçus sur la période
            $stmt = $db->prepare("
                SELECT
                    COALESCE(SUM(p.amount), 0) AS total_revenue,
                    COUNT(DISTINCT p.invoice_id) AS nb_invoices
                FROM payments p
                JOIN invoices i ON i.id = p.invoice_id
                WHERE i.client_id = ?
                  AND i.cabinet_id = ?
                  AND p.date BETWEEN ? AND ?
                  AND i.deleted_at IS NULL
            ");
        } else {
            // Revenus = factures émises (par défaut)
            $stmt = $db->prepare("
                SELECT
                    COALESCE(SUM(i.total_ttc), 0) AS total_revenue,
                    COUNT(*) AS nb_invoices
                FROM invoices i
                WHERE i.client_id = ?
                  AND i.cabinet_id = ?
                  AND i.type = 'facture'
                  AND i.status NOT IN ('brouillon','annulee')
                  AND i.date_emission BETWEEN ? AND ?
                  AND i.deleted_at IS NULL
            ");
        }

        $stmt->execute([$clientId, $cabinetId, $dateFrom, $dateTo]);
        $row = $stmt->fetch() ?: [];

        return [
            'total_revenue' => (float)($row['total_revenue'] ?? 0),
            'nb_invoices'   => (int)($row['nb_invoices'] ?? 0),
        ];
    }

    /**
     * Classement de tous les clients d'un cabinet par marge brute.
     *
     * @return array  Liste de clients avec leurs métriques, triés par marge DESC
     */
    public static function getCabinetRanking(int $cabinetId, string $dateFrom, string $dateTo, string $source = 'facturation'): array
    {
        if ($cabinetId <= 0) return [];
        $db = Database::getInstance();

        // Récupérer tous les clients actifs du cabinet
        $stmt = $db->prepare("
            SELECT id, name FROM clients
            WHERE cabinet_id = ? AND deleted_at IS NULL
            ORDER BY name ASC
        ");
        $stmt->execute([$cabinetId]);
        $clients = $stmt->fetchAll();

        if (empty($clients)) return [];

        $ranking = [];
        foreach ($clients as $c) {
            $clientId = (int)$c['id'];
            $stats = self::compute($clientId, $dateFrom, $dateTo, $source);

            // Inclure seulement les clients qui ont au moins une activité
            if ($stats['total_revenue'] == 0 && $stats['total_hours'] == 0) {
                continue;
            }

            $ranking[] = [
                'client_id'   => $clientId,
                'client_name' => (string)$c['name'],
                'revenue'     => (float)$stats['total_revenue'],
                'cost'        => (float)$stats['total_cost'],
                'margin'      => (float)$stats['margin'],
                'margin_pct'  => (float)$stats['margin_pct'],
                'hours'       => (float)$stats['total_hours'],
                'nb_invoices' => (int)$stats['nb_invoices'],
                'has_missing_rates' => (bool)$stats['has_missing_rates'],
            ];
        }

        // Trier par marge DESC (plus rentable en premier)
        usort($ranking, fn($a, $b) => $b['margin'] <=> $a['margin']);

        return $ranking;
    }

    /**
     * Stats globales du cabinet sur la période (pour les KPIs en haut de page).
     */
    public static function getCabinetTotals(int $cabinetId, string $dateFrom, string $dateTo, string $source = 'facturation'): array
    {
        $ranking = self::getCabinetRanking($cabinetId, $dateFrom, $dateTo, $source);
        $totalRevenue = 0;
        $totalCost = 0;
        $totalHours = 0;
        $totalClients = count($ranking);
        $profitableClients = 0;
        $deficitClients = 0;

        foreach ($ranking as $r) {
            $totalRevenue += $r['revenue'];
            $totalCost += $r['cost'];
            $totalHours += $r['hours'];
            if ($r['margin'] > 0) $profitableClients++;
            if ($r['margin'] < 0) $deficitClients++;
        }

        $totalMargin = $totalRevenue - $totalCost;
        $marginPct = $totalRevenue > 0 ? round(($totalMargin / $totalRevenue) * 100, 1) : 0;

        return [
            'period_from'        => $dateFrom,
            'period_to'          => $dateTo,
            'source'             => $source,
            'total_revenue'      => $totalRevenue,
            'total_cost'         => $totalCost,
            'total_margin'       => $totalMargin,
            'margin_pct'         => $marginPct,
            'total_hours'        => $totalHours,
            'total_clients'      => $totalClients,
            'profitable_clients' => $profitableClients,
            'deficit_clients'    => $deficitClients,
        ];
    }

    /**
     * Évolution mensuelle pour un client (graphique fiche client).
     */
    public static function getMonthlyTrend(int $clientId, int $months = 12, string $source = 'facturation'): array
    {
        $cabinetId = currentCabinetId();
        if ($cabinetId === null || $clientId <= 0) return [];

        $trend = [];
        $moisFr = ['', 'Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];

        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-$i months"));
            $monthEnd = date('Y-m-t', strtotime("-$i months"));
            $stats = self::compute($clientId, $monthStart, $monthEnd, $source);
            $trend[] = [
                'short'   => $moisFr[(int)date('n', strtotime($monthStart))] ?? '',
                'month'   => date('Y-m', strtotime($monthStart)),
                'revenue' => (float)$stats['total_revenue'],
                'cost'    => (float)$stats['total_cost'],
                'margin'  => (float)$stats['margin'],
                'hours'   => (float)$stats['total_hours'],
            ];
        }

        return $trend;
    }

    /**
     * Top collaborateurs (par heures) sur un client donné.
     */
    public static function getTopCollaboratorsForClient(int $clientId, string $dateFrom, string $dateTo, int $limit = 5): array
    {
        $cabinetId = currentCabinetId();
        if ($cabinetId === null || $clientId <= 0) return [];

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name, u.taux_horaire_cout,
                   COALESCE(r.label, r.name) AS role_label,
                   SUM(t.hours) AS total_hours,
                   SUM(t.hours * COALESCE(u.taux_horaire_cout, 0)) AS total_cost
            FROM timesheets t
            JOIN users u ON u.id = t.user_id
            LEFT JOIN roles r ON r.id = u.role_id
            JOIN dossiers d ON d.id = t.dossier_id
            WHERE d.client_id = ?
              AND t.cabinet_id = ?
              AND t.date BETWEEN ? AND ?
              AND t.deleted_at IS NULL
            GROUP BY u.id
            ORDER BY total_hours DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $clientId, PDO::PARAM_INT);
        $stmt->bindValue(2, $cabinetId, PDO::PARAM_INT);
        $stmt->bindValue(3, $dateFrom, PDO::PARAM_STR);
        $stmt->bindValue(4, $dateTo, PDO::PARAM_STR);
        $stmt->bindValue(5, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    // ============================================================
    // HELPERS PRIVÉS
    // ============================================================

    private static function emptyResult(string $source): array
    {
        return [
            'client_id'          => 0,
            'period_from'        => '',
            'period_to'          => '',
            'source'             => $source,
            'total_revenue'      => 0,
            'total_cost'         => 0,
            'margin'             => 0,
            'margin_pct'         => 0,
            'total_hours'        => 0,
            'billable_hours'     => 0,
            'non_billable_hours' => 0,
            'billable_pct'       => 0,
            'avg_hourly_cost'    => 0,
            'suggested_hourly'   => null,
            'nb_invoices'        => 0,
            'nb_collaborators'   => 0,
            'has_missing_rates'  => false,
        ];
    }
}
