<?php
/**
 * CabExpert — Calcul de la rentabilité par collaborateur.
 *
 * Approche pro-rata :
 *   Pour attribuer les revenus à un collaborateur, on calcule au pro-rata
 *   du temps qu'il a passé sur chaque client.
 *
 *   Pour un client X :
 *     revenu_collab_sur_X = revenu_client_X × (heures_collab_sur_X / heures_totales_sur_X)
 *
 *   revenus_collab = SUM(revenu_collab_sur_X) pour tous les clients
 *
 * Score d'efficacité (0-100) :
 *   score = (% billable × marge %) / 100
 *   Ex : 80% billable + 50% marge → score 40
 *   Ex : 90% billable + 60% marge → score 54 (excellent)
 */
class CollaboratorProfitability
{
    /**
     * Calcule la rentabilité d'un collaborateur sur une période.
     */
    public static function compute(int $userId, string $dateFrom, string $dateTo, string $source = 'facturation'): array
    {
        $cabinetId = currentCabinetId();
        if ($cabinetId === null || $userId <= 0) {
            return self::emptyResult();
        }

        $db = Database::getInstance();

        // Vérifier que le user appartient au cabinet
        $stmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name, u.taux_horaire_cout, u.email,
                   r.name AS role_name, COALESCE(r.label, r.name) AS role_label
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE u.id = ? AND u.cabinet_id = ? AND u.deleted_at IS NULL
        ");
        $stmt->execute([$userId, $cabinetId]);
        $user = $stmt->fetch();
        if (!$user) {
            return self::emptyResult();
        }

        // 1. Heures totales du collab sur la période
        $stmt = $db->prepare("
            SELECT
                COALESCE(SUM(t.hours), 0) AS total_hours,
                COALESCE(SUM(CASE WHEN t.is_billable = 1 THEN t.hours ELSE 0 END), 0) AS billable_hours,
                COALESCE(SUM(CASE WHEN t.is_billable = 0 THEN t.hours ELSE 0 END), 0) AS non_billable_hours,
                COUNT(DISTINCT d.client_id) AS nb_clients
            FROM timesheets t
            LEFT JOIN dossiers d ON d.id = t.dossier_id
            WHERE t.user_id = ?
              AND t.cabinet_id = ?
              AND t.date BETWEEN ? AND ?
              AND t.deleted_at IS NULL
        ");
        $stmt->execute([$userId, $cabinetId, $dateFrom, $dateTo]);
        $hoursData = $stmt->fetch() ?: [];

        $totalHours = (float)($hoursData['total_hours'] ?? 0);
        $billableHours = (float)($hoursData['billable_hours'] ?? 0);
        $nonBillableHours = (float)($hoursData['non_billable_hours'] ?? 0);
        $nbClients = (int)($hoursData['nb_clients'] ?? 0);

        // 2. Coût total = heures × taux
        $hourlyCost = (float)($user['taux_horaire_cout'] ?? 0);
        $totalCost = $totalHours * $hourlyCost;

        // 3. Revenus générés (au pro-rata par client)
        // Pour chaque client : (heures collab sur client) × (revenus client) / (heures totales sur client)
        $revenue = self::computeAttributedRevenue($userId, $cabinetId, $dateFrom, $dateTo, $source);

        // 4. Marge & score
        $margin = $revenue - $totalCost;
        $marginPct = $revenue > 0 ? round(($margin / $revenue) * 100, 1) : 0;
        $billablePct = $totalHours > 0 ? round(($billableHours / $totalHours) * 100, 1) : 0;

        // Score d'efficacité : combiner % billable et % marge
        // Formule : (% billable × % marge) / 100, clampé à 0-100
        $efficiencyScore = 0;
        if ($totalHours > 0 && $marginPct > 0) {
            $efficiencyScore = round(($billablePct * $marginPct) / 100, 0);
            $efficiencyScore = max(0, min(100, $efficiencyScore));
        }

        return [
            'user_id'             => $userId,
            'first_name'          => $user['first_name'] ?? '',
            'last_name'           => $user['last_name'] ?? '',
            'email'               => $user['email'] ?? '',
            'role_name'           => $user['role_name'] ?? '',
            'role_label'          => $user['role_label'] ?? '',
            'period_from'         => $dateFrom,
            'period_to'           => $dateTo,
            'source'              => $source,
            'hourly_cost'         => $hourlyCost,
            'total_hours'         => $totalHours,
            'billable_hours'      => $billableHours,
            'non_billable_hours'  => $nonBillableHours,
            'billable_pct'        => $billablePct,
            'total_cost'          => $totalCost,
            'revenue'             => $revenue,
            'margin'              => $margin,
            'margin_pct'          => $marginPct,
            'efficiency_score'    => $efficiencyScore,
            'nb_clients'          => $nbClients,
            'has_rate'            => $hourlyCost > 0,
        ];
    }

    /**
     * Calcule les revenus attribués au collab au pro-rata des heures.
     */
    private static function computeAttributedRevenue(int $userId, int $cabinetId, string $dateFrom, string $dateTo, string $source): float
    {
        $db = Database::getInstance();

        // Étape 1 : Liste des clients sur lesquels le collab a bossé + ses heures sur chacun
        $stmt = $db->prepare("
            SELECT d.client_id,
                   SUM(t.hours) AS user_hours_on_client
            FROM timesheets t
            JOIN dossiers d ON d.id = t.dossier_id
            WHERE t.user_id = ?
              AND t.cabinet_id = ?
              AND t.date BETWEEN ? AND ?
              AND t.deleted_at IS NULL
              AND d.client_id IS NOT NULL
            GROUP BY d.client_id
        ");
        $stmt->execute([$userId, $cabinetId, $dateFrom, $dateTo]);
        $clientHours = $stmt->fetchAll();

        if (empty($clientHours)) return 0.0;

        $totalRevenue = 0.0;

        foreach ($clientHours as $row) {
            $clientId = (int)$row['client_id'];
            $userHoursOnClient = (float)$row['user_hours_on_client'];

            if ($userHoursOnClient <= 0 || $clientId <= 0) continue;

            // Étape 2 : heures totales de tous les collabs sur ce client
            $stmt2 = $db->prepare("
                SELECT COALESCE(SUM(t.hours), 0) AS total
                FROM timesheets t
                JOIN dossiers d ON d.id = t.dossier_id
                WHERE d.client_id = ?
                  AND t.cabinet_id = ?
                  AND t.date BETWEEN ? AND ?
                  AND t.deleted_at IS NULL
            ");
            $stmt2->execute([$clientId, $cabinetId, $dateFrom, $dateTo]);
            $totalHoursOnClient = (float)$stmt2->fetchColumn();

            if ($totalHoursOnClient <= 0) continue;

            // Étape 3 : revenus du client sur la période
            if ($source === 'paiements') {
                $stmt3 = $db->prepare("
                    SELECT COALESCE(SUM(p.amount), 0) AS revenue
                    FROM payments p
                    JOIN invoices i ON i.id = p.invoice_id
                    WHERE i.client_id = ?
                      AND i.cabinet_id = ?
                      AND p.date BETWEEN ? AND ?
                      AND i.deleted_at IS NULL
                ");
            } else {
                $stmt3 = $db->prepare("
                    SELECT COALESCE(SUM(i.total_ttc), 0) AS revenue
                    FROM invoices i
                    WHERE i.client_id = ?
                      AND i.cabinet_id = ?
                      AND i.type = 'facture'
                      AND i.status NOT IN ('brouillon','annulee')
                      AND i.date_emission BETWEEN ? AND ?
                      AND i.deleted_at IS NULL
                ");
            }
            $stmt3->execute([$clientId, $cabinetId, $dateFrom, $dateTo]);
            $clientRevenue = (float)$stmt3->fetchColumn();

            if ($clientRevenue <= 0) continue;

            // Pro-rata
            $attribution = $userHoursOnClient / $totalHoursOnClient;
            $totalRevenue += $clientRevenue * $attribution;
        }

        return round($totalRevenue, 2);
    }

    /**
     * Classement de tous les collaborateurs du cabinet par score d'efficacité.
     */
    public static function getCabinetRanking(int $cabinetId, string $dateFrom, string $dateTo, string $source = 'facturation'): array
    {
        if ($cabinetId <= 0) return [];

        $db = Database::getInstance();
        // Tous les users actifs du cabinet (sauf super admin)
        $stmt = $db->prepare("
            SELECT u.id
            FROM users u
            WHERE u.cabinet_id = ?
              AND u.deleted_at IS NULL
              AND COALESCE(u.is_super_admin, 0) = 0
              AND u.status = 'active'
        ");
        $stmt->execute([$cabinetId]);
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($userIds)) return [];

        $ranking = [];
        foreach ($userIds as $userId) {
            $stats = self::compute((int)$userId, $dateFrom, $dateTo, $source);

            // Inclure seulement ceux qui ont une activité
            if ($stats['total_hours'] == 0 && $stats['revenue'] == 0) {
                continue;
            }
            $ranking[] = $stats;
        }

        // Tri par score d'efficacité DESC
        usort($ranking, fn($a, $b) => $b['efficiency_score'] <=> $a['efficiency_score']);

        return $ranking;
    }

    /**
     * Stats globales équipe (KPIs en haut de page).
     */
    public static function getCabinetTotals(int $cabinetId, string $dateFrom, string $dateTo, string $source = 'facturation'): array
    {
        $ranking = self::getCabinetRanking($cabinetId, $dateFrom, $dateTo, $source);

        $totalHours = 0;
        $totalBillable = 0;
        $totalCost = 0;
        $totalRevenue = 0;
        $nbCollabs = count($ranking);
        $nbWithoutRate = 0;
        $totalScore = 0;
        $countScored = 0;

        foreach ($ranking as $r) {
            $totalHours += $r['total_hours'];
            $totalBillable += $r['billable_hours'];
            $totalCost += $r['total_cost'];
            $totalRevenue += $r['revenue'];
            if (!$r['has_rate']) $nbWithoutRate++;
            if ($r['efficiency_score'] > 0) {
                $totalScore += $r['efficiency_score'];
                $countScored++;
            }
        }

        $totalMargin = $totalRevenue - $totalCost;
        $marginPct = $totalRevenue > 0 ? round(($totalMargin / $totalRevenue) * 100, 1) : 0;
        $billablePct = $totalHours > 0 ? round(($totalBillable / $totalHours) * 100, 1) : 0;
        $avgScore = $countScored > 0 ? round($totalScore / $countScored, 1) : 0;

        return [
            'period_from'      => $dateFrom,
            'period_to'        => $dateTo,
            'source'           => $source,
            'nb_collaborators' => $nbCollabs,
            'nb_without_rate'  => $nbWithoutRate,
            'total_hours'      => $totalHours,
            'total_billable'   => $totalBillable,
            'billable_pct'     => $billablePct,
            'total_cost'       => $totalCost,
            'total_revenue'    => $totalRevenue,
            'total_margin'     => $totalMargin,
            'margin_pct'       => $marginPct,
            'avg_score'        => $avgScore,
        ];
    }

    /**
     * Évolution mensuelle pour un collab (pour graphique fiche détaillée si besoin).
     */
    public static function getMonthlyTrendForUser(int $userId, int $months = 6, string $source = 'facturation'): array
    {
        $cabinetId = currentCabinetId();
        if ($cabinetId === null || $userId <= 0) return [];

        $trend = [];
        $moisFr = ['', 'Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];

        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-$i months"));
            $monthEnd = date('Y-m-t', strtotime("-$i months"));
            $stats = self::compute($userId, $monthStart, $monthEnd, $source);
            $trend[] = [
                'short'    => $moisFr[(int)date('n', strtotime($monthStart))] ?? '',
                'month'    => date('Y-m', strtotime($monthStart)),
                'hours'    => (float)$stats['total_hours'],
                'cost'     => (float)$stats['total_cost'],
                'revenue'  => (float)$stats['revenue'],
                'margin'   => (float)$stats['margin'],
                'score'    => (int)$stats['efficiency_score'],
            ];
        }

        return $trend;
    }

    // ============================================================
    // HELPERS
    // ============================================================

    private static function emptyResult(): array
    {
        return [
            'user_id'            => 0, 'first_name' => '', 'last_name' => '', 'email' => '',
            'role_name' => '', 'role_label' => '',
            'period_from' => '', 'period_to' => '', 'source' => 'facturation',
            'hourly_cost' => 0, 'total_hours' => 0, 'billable_hours' => 0,
            'non_billable_hours' => 0, 'billable_pct' => 0, 'total_cost' => 0,
            'revenue' => 0, 'margin' => 0, 'margin_pct' => 0,
            'efficiency_score' => 0, 'nb_clients' => 0, 'has_rate' => false,
        ];
    }
}
