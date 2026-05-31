<?php
/**
 * CabExpert — StatsService
 *
 * Service centralisé pour tous les calculs analytiques du module Statistiques.
 * Toutes les requêtes filtrent par cabinet_id (multi-tenant safe).
 */
class StatsService
{
    /**
     * Performance globale du cabinet sur une année.
     * Retourne : CA, nb factures, taux recouvrement, marge, vs année précédente.
     */
    public static function performanceCabinet(int $cabinetId, int $year): array
    {
        $db = Database::getInstance();

        // CA et factures année courante
        $stmt = $db->prepare("
            SELECT
                COUNT(*) AS nb_factures,
                COALESCE(SUM(CASE WHEN type='avoir' THEN -total_ttc ELSE total_ttc END), 0) AS ca_ttc,
                COALESCE(SUM(CASE WHEN type='avoir' THEN -subtotal_ht_after_discount ELSE subtotal_ht_after_discount END), 0) AS ca_ht,
                COALESCE(SUM(amount_paid), 0) AS encaisse
              FROM invoices
             WHERE cabinet_id = ?
               AND deleted_at IS NULL
               AND status NOT IN ('brouillon', 'draft')
               AND YEAR(date_emission) = ?
        ");
        $stmt->execute([$cabinetId, $year]);
        $current = $stmt->fetch() ?: [];

        // Idem année précédente
        $stmt->execute([$cabinetId, $year - 1]);
        $prev = $stmt->fetch() ?: [];

        // Variations
        $caCurr = (float)($current['ca_ttc'] ?? 0);
        $caPrev = (float)($prev['ca_ttc'] ?? 0);
        $variationCA = $caPrev > 0 ? (($caCurr - $caPrev) / $caPrev) * 100 : 0;

        $tauxRecouvrement = $caCurr > 0 ? ((float)$current['encaisse'] / $caCurr) * 100 : 0;

        // Nouveaux clients année courante
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM clients
             WHERE cabinet_id = ? AND deleted_at IS NULL
               AND YEAR(created_at) = ?
        ");
        $stmt->execute([$cabinetId, $year]);
        $newClientsCurr = (int)$stmt->fetchColumn();

        $stmt->execute([$cabinetId, $year - 1]);
        $newClientsPrev = (int)$stmt->fetchColumn();

        // Total clients actifs
        $stmt = $db->prepare("SELECT COUNT(*) FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $totalClients = (int)$stmt->fetchColumn();

        // Missions
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM missions
             WHERE cabinet_id = ? AND deleted_at IS NULL
               AND YEAR(start_date) = ?
        ");
        $stmt->execute([$cabinetId, $year]);
        $nbMissionsCurr = (int)$stmt->fetchColumn();

        $stmt->execute([$cabinetId, $year - 1]);
        $nbMissionsPrev = (int)$stmt->fetchColumn();

        // Heures saisies sur l'année (timesheets)
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(hours), 0)
              FROM timesheets
             WHERE cabinet_id = ? AND deleted_at IS NULL
               AND YEAR(date) = ?
        ");
        $stmt->execute([$cabinetId, $year]);
        $totalHoursCurr = (float)$stmt->fetchColumn();

        $stmt = $db->prepare("
            SELECT COALESCE(SUM(hours), 0)
              FROM timesheets
             WHERE cabinet_id = ? AND deleted_at IS NULL
               AND is_billable = 1
               AND YEAR(date) = ?
        ");
        $stmt->execute([$cabinetId, $year]);
        $billableHoursCurr = (float)$stmt->fetchColumn();

        $tauxFacturable = $totalHoursCurr > 0 ? ($billableHoursCurr / $totalHoursCurr) * 100 : 0;

        return [
            'year' => $year,
            'ca_ttc' => $caCurr,
            'ca_ht' => (float)($current['ca_ht'] ?? 0),
            'ca_prev' => $caPrev,
            'variation_ca_pct' => $variationCA,
            'nb_factures' => (int)($current['nb_factures'] ?? 0),
            'nb_factures_prev' => (int)($prev['nb_factures'] ?? 0),
            'encaisse' => (float)($current['encaisse'] ?? 0),
            'restant_du' => $caCurr - (float)($current['encaisse'] ?? 0),
            'taux_recouvrement' => $tauxRecouvrement,
            'new_clients' => $newClientsCurr,
            'new_clients_prev' => $newClientsPrev,
            'total_clients' => $totalClients,
            'nb_missions' => $nbMissionsCurr,
            'nb_missions_prev' => $nbMissionsPrev,
            'total_hours' => $totalHoursCurr,
            'billable_hours' => $billableHoursCurr,
            'taux_facturable' => $tauxFacturable,
        ];
    }

    /**
     * CA mensuel sur 12 mois.
     */
    public static function caMensuel(int $cabinetId, int $year): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT MONTH(date_emission) AS mois,
                   COALESCE(SUM(CASE WHEN type='avoir' THEN -total_ttc ELSE total_ttc END), 0) AS ca
              FROM invoices
             WHERE cabinet_id = ?
               AND deleted_at IS NULL
               AND status NOT IN ('brouillon', 'draft')
               AND YEAR(date_emission) = ?
          GROUP BY MONTH(date_emission)
        ");
        $stmt->execute([$cabinetId, $year]);
        $rows = $stmt->fetchAll();

        $result = array_fill(1, 12, 0.0);
        foreach ($rows as $r) {
            $result[(int)$r['mois']] = (float)$r['ca'];
        }
        return $result;
    }

    /**
     * Performance par collaborateur.
     */
    public static function performanceCollaborateurs(int $cabinetId, int $year): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name, u.avatar, u.taux_horaire_cout,
                   COALESCE(SUM(ts.hours), 0) AS heures_total,
                   COALESCE(SUM(CASE WHEN ts.is_billable = 1 THEN ts.hours ELSE 0 END), 0) AS heures_facturables,
                   COUNT(DISTINCT ts.mission_id) AS nb_missions,
                   COUNT(DISTINCT ts.dossier_id) AS nb_dossiers
              FROM users u
              LEFT JOIN timesheets ts ON ts.user_id = u.id
                   AND ts.deleted_at IS NULL
                   AND YEAR(ts.date) = ?
             WHERE u.cabinet_id = ?
               AND u.deleted_at IS NULL
               AND u.status = 'active'
               AND u.is_super_admin = 0
          GROUP BY u.id, u.first_name, u.last_name, u.avatar, u.taux_horaire_cout
          ORDER BY heures_total DESC
        ");
        $stmt->execute([$year, $cabinetId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['taux_facturable_pct'] = $r['heures_total'] > 0
                ? round(($r['heures_facturables'] / $r['heures_total']) * 100, 1)
                : 0;
            $r['cout_total'] = (float)$r['heures_total'] * (float)$r['taux_horaire_cout'];
        }
        unset($r);

        return $rows;
    }

    /**
     * Top et flop missions (rentabilité).
     */
    public static function rentabiliteMissions(int $cabinetId, int $year, int $limit = 10): array
    {
        $db = Database::getInstance();
        // Note: MariaDB refuse les références d'alias d'agrégat dans HAVING/ORDER BY
        // → on répète les expressions complètes
        $stmt = $db->prepare("
            SELECT m.id, m.ref, m.label, m.status,
                   d.label AS dossier_label,
                   c.name AS client_name,
                   m.budget_hours,
                   COALESCE(SUM(ts.hours), 0) AS heures_passees,
                   COALESCE(SUM(ts.hours * u.taux_horaire_cout), 0) AS cout_total,
                   COALESCE(SUM(CASE WHEN i.type='avoir' THEN -i.total_ttc ELSE i.total_ttc END), 0) AS ca_genere
              FROM missions m
              LEFT JOIN dossiers d ON d.id = m.dossier_id
              LEFT JOIN clients c ON c.id = d.client_id
              LEFT JOIN timesheets ts ON ts.mission_id = m.id AND ts.deleted_at IS NULL
              LEFT JOIN users u ON u.id = ts.user_id
              LEFT JOIN invoices i ON i.mission_id = m.id
                   AND i.deleted_at IS NULL
                   AND i.status NOT IN ('brouillon','draft')
             WHERE m.cabinet_id = ?
               AND m.deleted_at IS NULL
               AND (YEAR(m.start_date) = ? OR YEAR(m.completed_date) = ?)
          GROUP BY m.id, m.ref, m.label, m.status, d.label, c.name, m.budget_hours
            HAVING COALESCE(SUM(ts.hours), 0) > 0
          ORDER BY (COALESCE(SUM(CASE WHEN i.type='avoir' THEN -i.total_ttc ELSE i.total_ttc END), 0) - COALESCE(SUM(ts.hours * u.taux_horaire_cout), 0)) DESC
        ");
        $stmt->execute([$cabinetId, $year, $year]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $marge = (float)$r['ca_genere'] - (float)$r['cout_total'];
            $r['marge'] = $marge;
            $r['rentabilite_pct'] = $r['ca_genere'] > 0 ? round(($marge / $r['ca_genere']) * 100, 1) : 0;
            $r['ratio_temps'] = $r['budget_hours'] > 0 ? round(((float)$r['heures_passees'] / (float)$r['budget_hours']) * 100, 1) : null;
        }
        unset($r);

        return [
            'top' => array_slice($rows, 0, $limit),
            'flop' => array_slice(array_reverse($rows), 0, $limit),
            'total' => count($rows),
        ];
    }

    /**
     * Top clients par CA.
     */
    public static function topClients(int $cabinetId, int $year, int $limit = 10): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT c.id, c.name, c.email, c.phone,
                   COUNT(DISTINCT i.id) AS nb_factures,
                   COALESCE(SUM(CASE WHEN i.type='avoir' THEN -i.total_ttc ELSE i.total_ttc END), 0) AS ca_ttc,
                   COALESCE(SUM(i.amount_paid), 0) AS encaisse,
                   COALESCE(SUM(CASE WHEN i.type='avoir' THEN -i.total_ttc ELSE i.total_ttc END), 0) - COALESCE(SUM(i.amount_paid), 0) AS restant_du
              FROM clients c
              LEFT JOIN invoices i ON i.client_id = c.id
                   AND i.deleted_at IS NULL
                   AND i.status NOT IN ('brouillon','draft')
                   AND YEAR(i.date_emission) = ?
             WHERE c.cabinet_id = ?
               AND c.deleted_at IS NULL
          GROUP BY c.id, c.name, c.email, c.phone
            HAVING ca_ttc > 0
          ORDER BY ca_ttc DESC
             LIMIT " . (int)$limit . "
        ");
        $stmt->execute([$year, $cabinetId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['taux_paiement'] = $r['ca_ttc'] > 0 ? round(((float)$r['encaisse'] / (float)$r['ca_ttc']) * 100, 1) : 0;
        }
        unset($r);

        return $rows;
    }

    /**
     * Clients en perte (qui n'ont pas commandé depuis X mois).
     */
    public static function clientsEnPerte(int $cabinetId, int $monthsSince = 6, int $limit = 10): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT c.id, c.name, c.email,
                   MAX(i.date_emission) AS last_invoice_date,
                   DATEDIFF(CURDATE(), MAX(i.date_emission)) AS days_since,
                   COUNT(i.id) AS total_factures,
                   COALESCE(SUM(i.total_ttc), 0) AS ca_total
              FROM clients c
              LEFT JOIN invoices i ON i.client_id = c.id
                   AND i.deleted_at IS NULL
                   AND i.status NOT IN ('brouillon','draft')
             WHERE c.cabinet_id = ?
               AND c.deleted_at IS NULL
          GROUP BY c.id, c.name, c.email
            HAVING (last_invoice_date IS NOT NULL AND last_invoice_date < DATE_SUB(CURDATE(), INTERVAL ? MONTH))
          ORDER BY last_invoice_date ASC
             LIMIT " . (int)$limit . "
        ");
        $stmt->execute([$cabinetId, $monthsSince]);
        return $stmt->fetchAll();
    }

    /**
     * Objectifs cabinet + progression.
     */
    public static function objectifsAvecProgression(int $cabinetId, int $year): array
    {
        $db = Database::getInstance();

        // Récupérer objectifs définis
        try {
            $stmt = $db->prepare("
                SELECT objective_type, target_value, unit, description
                  FROM cabinet_objectives
                 WHERE cabinet_id = ? AND year = ?
              ORDER BY id
            ");
            $stmt->execute([$cabinetId, $year]);
            $objectifs = $stmt->fetchAll();
        } catch (Exception $e) {
            // Table peut ne pas exister
            return [];
        }

        if (empty($objectifs)) return [];

        // Calculer réalisations
        $perf = self::performanceCabinet($cabinetId, $year);

        // Mapper chaque objectif à sa valeur courante
        $result = [];
        foreach ($objectifs as $obj) {
            $current = match($obj['objective_type']) {
                'ca_annuel'        => $perf['ca_ttc'],
                'nouveaux_clients' => $perf['new_clients'],
                'missions'         => $perf['nb_missions'],
                'recouvrement'     => $perf['taux_recouvrement'],
                'rentabilite_min'  => 0, // calculé après si pertinent
                default => 0,
            };

            $target = (float)$obj['target_value'];
            $progressPct = $target > 0 ? min(100, ($current / $target) * 100) : 0;

            // Pour rentabilité min, on calcule la moyenne actuelle
            if ($obj['objective_type'] === 'rentabilite_min') {
                $rentas = self::rentabiliteMissions($cabinetId, $year, 100);
                $allRentas = array_merge($rentas['top'], $rentas['flop']);
                if (!empty($allRentas)) {
                    $avgRenta = array_sum(array_column($allRentas, 'rentabilite_pct')) / count($allRentas);
                    $current = $avgRenta;
                    // Pour ce type, on est OK si >= target
                    $progressPct = $target > 0 ? min(100, ($current / $target) * 100) : 0;
                }
            }

            $result[] = [
                'type' => $obj['objective_type'],
                'description' => $obj['description'],
                'target' => $target,
                'current' => round($current, 2),
                'unit' => $obj['unit'],
                'progress_pct' => round($progressPct, 1),
                'status' => $progressPct >= 100 ? 'achieved' : ($progressPct >= 75 ? 'on_track' : ($progressPct >= 40 ? 'in_progress' : 'behind')),
            ];
        }

        return $result;
    }

    /**
     * Évolution mensuelle des heures par collaborateur (3 derniers mois).
     */
    public static function chargeCollaborateursRecent(int $cabinetId): array
    {
        $db = Database::getInstance();
        // Note: MariaDB refuse les alias d'agrégat dans HAVING/ORDER BY
        // → on utilise COALESCE(SUM(ts.hours), 0) directement
        $stmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name,
                   COALESCE(SUM(CASE WHEN MONTH(ts.date) = MONTH(CURDATE()) - 2 THEN ts.hours ELSE 0 END), 0) AS m1,
                   COALESCE(SUM(CASE WHEN MONTH(ts.date) = MONTH(CURDATE()) - 1 THEN ts.hours ELSE 0 END), 0) AS m2,
                   COALESCE(SUM(CASE WHEN MONTH(ts.date) = MONTH(CURDATE()) THEN ts.hours ELSE 0 END), 0) AS m3
              FROM users u
              LEFT JOIN timesheets ts ON ts.user_id = u.id
                   AND ts.deleted_at IS NULL
                   AND ts.date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
             WHERE u.cabinet_id = ?
               AND u.deleted_at IS NULL
               AND u.status = 'active'
               AND u.is_super_admin = 0
          GROUP BY u.id, u.first_name, u.last_name
            HAVING COALESCE(SUM(ts.hours), 0) > 0
          ORDER BY COALESCE(SUM(ts.hours), 0) DESC
        ");
        $stmt->execute([$cabinetId]);
        return $stmt->fetchAll();
    }
}
