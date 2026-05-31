<?php
/**
 * CabExpert — Gestion des objectifs commerciaux annuels par client.
 *
 * Modèle de données :
 *   - 1 objectif par (cabinet, client, année)
 *   - revenue_target_annual : objectif revenus en MAD
 *   - margin_pct_target : marge % cible (défaut 25%)
 *
 * Calcul du suivi :
 *   - YTD (Year-To-Date) = revenus réalisés depuis le 1er janvier de l'année
 *   - Projection = YTD × (12 / mois_écoulés)
 *   - % atteint = (YTD / target) × 100
 *   - Statut basé sur la projection :
 *       🟢 Sur cible : projection ≥ 95%
 *       🟡 Alerte    : projection 70-95%
 *       🔴 Retard    : projection < 70%
 */
class ClientObjectives
{
    /**
     * Récupère l'objectif d'un client pour une année donnée.
     */
    public static function getCurrent(int $clientId, int $year): ?array
    {
        $cabinetId = currentCabinetId();
        if ($cabinetId === null || $clientId <= 0) return null;

        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT id, cabinet_id, client_id, year, revenue_target_annual,
                       margin_pct_target, notes, created_at, updated_at
                FROM client_objectives
                WHERE cabinet_id = ? AND client_id = ? AND year = ?
                LIMIT 1
            ");
            $stmt->execute([$cabinetId, $clientId, $year]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Crée ou met à jour un objectif (upsert).
     */
    public static function setObjective(int $clientId, int $year, float $revenue, float $marginPct, ?string $notes = null): bool
    {
        $cabinetId = currentCabinetId();
        if ($cabinetId === null || $clientId <= 0 || $year < 2020 || $year > 2099) {
            return false;
        }

        // Validation
        if ($revenue < 0 || $revenue > 999999999) return false;
        if ($marginPct < -100 || $marginPct > 100) return false;

        $userId = Auth::id();
        $db = Database::getInstance();

        try {
            $db->prepare("
                INSERT INTO client_objectives
                  (cabinet_id, client_id, year, revenue_target_annual, margin_pct_target, notes, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                  revenue_target_annual = VALUES(revenue_target_annual),
                  margin_pct_target     = VALUES(margin_pct_target),
                  notes                 = VALUES(notes)
            ")->execute([$cabinetId, $clientId, $year, $revenue, $marginPct, $notes, $userId]);
            return true;
        } catch (Throwable $e) {
            error_log('[CabExpert] ClientObjectives::setObjective failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Calcule le suivi (progress) d'un objectif.
     *
     * @return array  ['has_objective' => bool, 'ytd_revenue', 'pct_achieved',
     *                 'projection_annual', 'projection_pct', 'status', 'status_color',
     *                 'months_elapsed', 'monthly_target', 'monthly_avg_realized',
     *                 'recommendation', ...]
     */
    public static function computeProgress(int $clientId, int $year, string $source = 'facturation'): array
    {
        $obj = self::getCurrent($clientId, $year);
        $cabinetId = currentCabinetId();

        $result = [
            'has_objective'         => !empty($obj),
            'year'                  => $year,
            'revenue_target'        => $obj ? (float)$obj['revenue_target_annual'] : 0,
            'margin_pct_target'     => $obj ? (float)$obj['margin_pct_target'] : 0,
            'notes'                 => $obj['notes'] ?? null,
            'ytd_revenue'           => 0.0,
            'ytd_cost'              => 0.0,
            'ytd_margin'            => 0.0,
            'ytd_margin_pct'        => 0.0,
            'pct_achieved'          => 0.0,
            'projection_annual'     => 0.0,
            'projection_pct'        => 0.0,
            'months_elapsed'        => 0,
            'monthly_target'        => 0.0,
            'monthly_avg_realized'  => 0.0,
            'remaining_target'      => 0.0,
            'remaining_per_month'   => 0.0,
            'status'                => 'no_objective',
            'status_label'          => 'Pas d\'objectif',
            'status_icon'           => '⚠️',
            'status_color'          => '#94a3b8',
            'margin_status'         => 'unknown',
            'recommendation'        => null,
        ];

        if (!$cabinetId) return $result;

        // Période YTD : 1er janvier de l'année jusqu'à aujourd'hui (ou fin année si année passée)
        $today = date('Y-m-d');
        $currentYear = (int)date('Y');
        $isCurrentYear = ($year === $currentYear);
        $isFutureYear = ($year > $currentYear);

        if ($isFutureYear) {
            // Année future : pas de YTD possible
            return $result;
        }

        $dateFrom = "$year-01-01";
        $dateTo = $isCurrentYear ? $today : "$year-12-31";

        // Calculer revenus + coûts via ClientProfitability
        if (!class_exists('ClientProfitability')) return $result;

        $stats = ClientProfitability::compute($clientId, $dateFrom, $dateTo, $source);
        $ytdRevenue = (float)$stats['total_revenue'];
        $ytdCost = (float)$stats['total_cost'];
        $ytdMargin = (float)$stats['margin'];
        $ytdMarginPct = (float)$stats['margin_pct'];

        $result['ytd_revenue']    = $ytdRevenue;
        $result['ytd_cost']       = $ytdCost;
        $result['ytd_margin']     = $ytdMargin;
        $result['ytd_margin_pct'] = $ytdMarginPct;

        // Mois écoulés
        if ($isCurrentYear) {
            // Décompte du mois en cours pour projection plus précise
            $monthsElapsed = (int)date('n');
            // Si on est en début de mois, on peut considérer un fractionnement
            $dayOfMonth = (int)date('j');
            $daysInMonth = (int)date('t');
            $monthFraction = $dayOfMonth / $daysInMonth;
            $monthsElapsedFloat = ($monthsElapsed - 1) + $monthFraction;
        } else {
            $monthsElapsed = 12;
            $monthsElapsedFloat = 12.0;
        }
        $result['months_elapsed'] = $monthsElapsed;

        if (!$result['has_objective']) {
            return $result;
        }

        $target = (float)$result['revenue_target'];
        if ($target <= 0) return $result;

        // % atteint
        $result['pct_achieved'] = round(($ytdRevenue / $target) * 100, 1);

        // Objectif mensuel
        $monthlyTarget = $target / 12;
        $result['monthly_target'] = $monthlyTarget;

        // Moyenne mensuelle réalisée
        if ($monthsElapsedFloat > 0) {
            $result['monthly_avg_realized'] = round($ytdRevenue / $monthsElapsedFloat, 2);
        }

        // Projection annuelle
        if ($monthsElapsedFloat > 0 && $isCurrentYear) {
            $projection = round(($ytdRevenue / $monthsElapsedFloat) * 12, 2);
        } else {
            $projection = $ytdRevenue; // année écoulée = la valeur réelle
        }
        $result['projection_annual'] = $projection;
        $result['projection_pct'] = round(($projection / $target) * 100, 1);

        // Reste à faire
        $remaining = max(0, $target - $ytdRevenue);
        $monthsRemaining = max(0, 12 - $monthsElapsedFloat);
        $result['remaining_target'] = $remaining;
        $result['remaining_per_month'] = $monthsRemaining > 0 ? round($remaining / $monthsRemaining, 2) : 0;

        // Statut basé sur la projection
        if ($result['projection_pct'] >= 95) {
            $result['status'] = 'on_track';
            $result['status_label'] = 'Sur cible';
            $result['status_icon'] = '🟢';
            $result['status_color'] = '#16a34a';
        } elseif ($result['projection_pct'] >= 70) {
            $result['status'] = 'warning';
            $result['status_label'] = 'Alerte';
            $result['status_icon'] = '🟡';
            $result['status_color'] = '#eab308';
        } else {
            $result['status'] = 'critical';
            $result['status_label'] = 'Retard critique';
            $result['status_icon'] = '🔴';
            $result['status_color'] = '#dc2626';
        }

        // Statut marge
        $marginTarget = (float)$result['margin_pct_target'];
        if ($ytdMarginPct >= $marginTarget) {
            $result['margin_status'] = 'on_track';
        } elseif ($ytdMarginPct >= $marginTarget - 5) {
            $result['margin_status'] = 'warning';
        } else {
            $result['margin_status'] = 'critical';
        }

        // Recommandation textuelle
        if ($result['status'] === 'on_track') {
            if ($result['projection_pct'] >= 110) {
                $result['recommendation'] = "🚀 Excellent ! Vous dépasserez l'objectif de " . number_format($result['projection_pct'] - 100, 0, ',', ' ') . "%.";
            } else {
                $result['recommendation'] = "✅ Sur la bonne voie. À ce rythme, vous atteindrez " . number_format($result['projection_pct'], 0, ',', ' ') . "% de l'objectif.";
            }
        } elseif ($result['status'] === 'warning') {
            $result['recommendation'] = "⚠️ À ce rythme, vous atteindrez seulement " . number_format($result['projection_pct'], 0, ',', ' ') . "% de l'objectif. "
                . "Il manque <strong>" . number_format($remaining, 0, ',', ' ') . " MAD</strong> sur les "
                . number_format($monthsRemaining, 0, ',', ' ') . " mois restants ("
                . number_format($result['remaining_per_month'], 0, ',', ' ') . " MAD/mois).";
        } else {
            $result['recommendation'] = "🚨 Retard critique. Projection : " . number_format($result['projection_pct'], 0, ',', ' ') . "% de l'objectif. "
                . "Il faudrait <strong>" . number_format($result['remaining_per_month'], 0, ',', ' ') . " MAD/mois</strong> "
                . "(vs " . number_format($result['monthly_avg_realized'], 0, ',', ' ') . " actuellement) pour rattraper.";
        }

        return $result;
    }

    /**
     * Liste des objectifs + progress de tous les clients du cabinet pour une année.
     *
     * @return array  Liste enrichie avec progress
     */
    public static function getCabinetObjectives(int $cabinetId, int $year, string $source = 'facturation'): array
    {
        if ($cabinetId <= 0) return [];

        $db = Database::getInstance();

        // Tous les clients actifs du cabinet (avec ou sans objectif)
        $stmt = $db->prepare("
            SELECT c.id, c.name, c.ref, co.id AS objective_id,
                   co.revenue_target_annual, co.margin_pct_target, co.notes
            FROM clients c
            LEFT JOIN client_objectives co ON co.client_id = c.id AND co.year = ? AND co.cabinet_id = c.cabinet_id
            WHERE c.cabinet_id = ? AND c.deleted_at IS NULL
            ORDER BY c.name ASC
        ");
        $stmt->execute([$year, $cabinetId]);
        $clients = $stmt->fetchAll();

        $result = [];
        foreach ($clients as $c) {
            $progress = self::computeProgress((int)$c['id'], $year, $source);
            $result[] = [
                'client_id'         => (int)$c['id'],
                'client_name'       => $c['name'],
                'client_ref'        => $c['ref'] ?? '',
                'objective_id'      => $c['objective_id'] ? (int)$c['objective_id'] : null,
                'revenue_target'    => (float)($c['revenue_target_annual'] ?? 0),
                'margin_pct_target' => (float)($c['margin_pct_target'] ?? 0),
                'notes'             => $c['notes'] ?? null,
                'progress'          => $progress,
            ];
        }

        return $result;
    }

    /**
     * Synthèse globale du cabinet pour une année.
     */
    public static function getCabinetSummary(int $cabinetId, int $year, string $source = 'facturation'): array
    {
        $items = self::getCabinetObjectives($cabinetId, $year, $source);

        $totalTarget = 0;
        $totalYtd = 0;
        $totalProjection = 0;
        $nbWithObjective = 0;
        $nbOnTrack = 0;
        $nbWarning = 0;
        $nbCritical = 0;
        $nbWithoutObjective = 0;

        foreach ($items as $item) {
            $p = $item['progress'];
            if ($p['has_objective']) {
                $nbWithObjective++;
                $totalTarget += $p['revenue_target'];
                $totalYtd += $p['ytd_revenue'];
                $totalProjection += $p['projection_annual'];
                if ($p['status'] === 'on_track') $nbOnTrack++;
                elseif ($p['status'] === 'warning') $nbWarning++;
                elseif ($p['status'] === 'critical') $nbCritical++;
            } else {
                $nbWithoutObjective++;
                // Inclure le YTD même sans objectif pour la synthèse
                $totalYtd += $p['ytd_revenue'];
            }
        }

        $globalPctAchieved = $totalTarget > 0 ? round(($totalYtd / $totalTarget) * 100, 1) : 0;
        $globalPctProjection = $totalTarget > 0 ? round(($totalProjection / $totalTarget) * 100, 1) : 0;

        return [
            'year'                  => $year,
            'total_target'          => $totalTarget,
            'total_ytd'             => $totalYtd,
            'total_projection'      => $totalProjection,
            'global_pct_achieved'   => $globalPctAchieved,
            'global_pct_projection' => $globalPctProjection,
            'nb_with_objective'     => $nbWithObjective,
            'nb_without_objective'  => $nbWithoutObjective,
            'nb_on_track'           => $nbOnTrack,
            'nb_warning'            => $nbWarning,
            'nb_critical'           => $nbCritical,
            'total_clients'         => count($items),
        ];
    }
}
