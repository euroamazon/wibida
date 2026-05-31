<?php
/**
 * CabExpert — Dashboard KPI Facturation (Vague 4).
 *
 * Affiche les indicateurs clés sur la période demandée (par défaut 12 derniers mois).
 */
class KpiController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Période : par défaut 12 derniers mois
        $period = input('period', '12months');
        [$dateFrom, $dateTo, $periodLabel] = $this->resolvePeriod($period);

        // ===== KPI CARDS =====
        $kpis = $this->computeKpis($cabinetId, $dateFrom, $dateTo);

        // ===== Évolution mensuelle =====
        $monthly = $this->getMonthlyEvolution($cabinetId, $dateFrom, $dateTo);

        // ===== Top clients (paginé) =====
        // On retire la limite SQL pour récupérer toute la liste, puis on pagine en PHP
        $allTopClients = $this->getTopClients($cabinetId, $dateFrom, $dateTo, 9999);
        $totalTopClients = count($allTopClients);
        $paginationTopClients = new Pagination($totalTopClients, null, null, 'topclients');
        $topClients = array_slice($allTopClients, $paginationTopClients->offset(), $paginationTopClients->perPage);

        // ===== Répartition par statut =====
        $byStatus = $this->getByStatus($cabinetId, $dateFrom, $dateTo);

        // ===== Répartition par TVA (paginé) =====
        $allByTva = $this->getByTva($cabinetId, $dateFrom, $dateTo);
        $totalByTva = count($allByTva);
        $paginationByTva = new Pagination($totalByTva, null, null, 'tva');
        $byTva = array_slice($allByTva, $paginationByTva->offset(), $paginationByTva->perPage);

        // ===== Top dossiers (paginé) =====
        $allTopDossiers = $this->getTopDossiers($cabinetId, $dateFrom, $dateTo, 9999);
        $totalTopDossiers = count($allTopDossiers);
        $paginationTopDossiers = new Pagination($totalTopDossiers, null, null, 'topdossiers');
        $topDossiers = array_slice($allTopDossiers, $paginationTopDossiers->offset(), $paginationTopDossiers->perPage);

        // ===== Délai moyen de paiement =====
        $avgDelay = $this->getAveragePaymentDelay($cabinetId, $dateFrom, $dateTo);

        // ===== Taux de recouvrement =====
        $recoveryRate = $this->getRecoveryRate($cabinetId, $dateFrom, $dateTo);

        $pageTitle = 'KPI Facturation';
        ob_start();
        include APP_PATH . '/Views/facturation/kpi.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Résout la période demandée → [dateFrom, dateTo, label]
     */
    private function resolvePeriod(string $period): array
    {
        switch ($period) {
            case 'month':
                $from = date('Y-m-01');
                $to = date('Y-m-t');
                $label = 'Mois en cours (' . date('M Y') . ')';
                break;
            case 'quarter':
                $month = (int)date('n');
                $quarterStart = (int)(($month - 1) / 3) * 3 + 1;
                $from = date('Y-' . str_pad($quarterStart, 2, '0', STR_PAD_LEFT) . '-01');
                $to = date('Y-m-d', strtotime($from . ' +3 months -1 day'));
                $label = 'Trimestre en cours';
                break;
            case 'year':
                $from = date('Y-01-01');
                $to = date('Y-12-31');
                $label = 'Année ' . date('Y');
                break;
            case '12months':
            default:
                $to = date('Y-m-d');
                $from = date('Y-m-d', strtotime('-12 months +1 day'));
                $label = '12 derniers mois';
                break;
        }
        return [$from, $to, $label];
    }

    /**
     * KPI principaux (cards en haut).
     */
    private function computeKpis(int $cabinetId, string $from, string $to): array
    {
        $db = Database::getInstance();

        // CA total + payé + en attente + en retard
        $stmt = $db->prepare("SELECT
            COUNT(*) AS count_total,
            COALESCE(SUM(CASE WHEN type='facture' THEN total_ttc ELSE -total_ttc END), 0) AS ca_total,
            COALESCE(SUM(CASE WHEN type='facture' THEN amount_paid ELSE -amount_paid END), 0) AS ca_paid,
            COALESCE(SUM(CASE WHEN type='facture' AND status IN ('envoyee','impayee','partielle') THEN COALESCE(total_net, total_ttc) - amount_paid ELSE 0 END), 0) AS ca_pending,
            COALESCE(SUM(CASE WHEN type='facture' AND (status = 'impayee' OR (status IN ('envoyee','partielle') AND date_echeance < CURDATE())) THEN COALESCE(total_net, total_ttc) - amount_paid ELSE 0 END), 0) AS ca_overdue,
            COUNT(DISTINCT CASE WHEN type='facture' THEN client_id END) AS clients_count,
            COUNT(CASE WHEN type='facture' THEN 1 END) AS invoices_count,
            COUNT(CASE WHEN type='avoir' THEN 1 END) AS credits_count
            FROM invoices
            WHERE cabinet_id = ? AND deleted_at IS NULL
              AND date_emission BETWEEN ? AND ?");
        $stmt->execute([$cabinetId, $from, $to]);
        $current = $stmt->fetch() ?: [];

        // Période précédente pour comparaison
        $diff = strtotime($to) - strtotime($from);
        $prevTo = date('Y-m-d', strtotime($from) - 86400);
        $prevFrom = date('Y-m-d', strtotime($prevTo) - $diff);

        $stmt->execute([$cabinetId, $prevFrom, $prevTo]);
        $previous = $stmt->fetch() ?: [];

        // Calcul variations en %
        $variation = function($curr, $prev) {
            $curr = (float)$curr;
            $prev = (float)$prev;
            if ($prev == 0) return $curr > 0 ? 100 : 0;
            return round((($curr - $prev) / $prev) * 100, 1);
        };

        return [
            'ca_total'        => (float)$current['ca_total'],
            'ca_paid'         => (float)$current['ca_paid'],
            'ca_pending'      => (float)$current['ca_pending'],
            'ca_overdue'      => (float)$current['ca_overdue'],
            'invoices_count'  => (int)$current['invoices_count'],
            'credits_count'   => (int)$current['credits_count'],
            'clients_count'   => (int)$current['clients_count'],
            'var_total'       => $variation($current['ca_total'] ?? 0, $previous['ca_total'] ?? 0),
            'var_paid'        => $variation($current['ca_paid'] ?? 0, $previous['ca_paid'] ?? 0),
            'var_invoices'    => $variation($current['invoices_count'] ?? 0, $previous['invoices_count'] ?? 0),
        ];
    }

    /**
     * Évolution mensuelle (12 mois max).
     */
    private function getMonthlyEvolution(int $cabinetId, string $from, string $to): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT
            DATE_FORMAT(date_emission, '%Y-%m') AS month,
            DATE_FORMAT(date_emission, '%b %Y') AS month_label,
            COALESCE(SUM(CASE WHEN type='facture' THEN total_ttc ELSE -total_ttc END), 0) AS ca,
            COALESCE(SUM(CASE WHEN type='facture' THEN amount_paid ELSE -amount_paid END), 0) AS paid,
            COUNT(CASE WHEN type='facture' THEN 1 END) AS count_invoices
            FROM invoices
            WHERE cabinet_id = ? AND deleted_at IS NULL
              AND date_emission BETWEEN ? AND ?
            GROUP BY DATE_FORMAT(date_emission, '%Y-%m')
            ORDER BY month");
        $stmt->execute([$cabinetId, $from, $to]);
        return $stmt->fetchAll();
    }

    /**
     * Top N clients par CA.
     */
    private function getTopClients(int $cabinetId, string $from, string $to, int $limit = 10): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT
            c.id, c.name,
            COALESCE(SUM(CASE WHEN i.type='facture' THEN i.total_ttc ELSE -i.total_ttc END), 0) AS ca,
            COALESCE(SUM(i.amount_paid), 0) AS paid,
            COUNT(CASE WHEN i.type='facture' THEN 1 END) AS invoices_count
            FROM clients c
            JOIN invoices i ON i.client_id = c.id
            WHERE i.cabinet_id = ? AND i.deleted_at IS NULL
              AND i.date_emission BETWEEN ? AND ?
            GROUP BY c.id, c.name
            HAVING ca > 0
            ORDER BY ca DESC
            LIMIT $limit");
        $stmt->execute([$cabinetId, $from, $to]);
        return $stmt->fetchAll();
    }

    /**
     * Répartition par statut.
     */
    private function getByStatus(int $cabinetId, string $from, string $to): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT
            status,
            COUNT(*) AS count,
            COALESCE(SUM(total_ttc), 0) AS ca
            FROM invoices
            WHERE cabinet_id = ? AND deleted_at IS NULL AND type = 'facture'
              AND date_emission BETWEEN ? AND ?
            GROUP BY status
            ORDER BY ca DESC");
        $stmt->execute([$cabinetId, $from, $to]);
        return $stmt->fetchAll();
    }

    /**
     * Répartition par taux de TVA.
     */
    private function getByTva(int $cabinetId, string $from, string $to): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT
            ii.tva_rate,
            COALESCE(SUM(CASE WHEN i.type='facture' THEN ii.total_ht_after_discount ELSE -ii.total_ht_after_discount END), 0) AS base_ht,
            COALESCE(SUM(CASE WHEN i.type='facture' THEN ii.tva_amount ELSE -ii.tva_amount END), 0) AS tva
            FROM invoices i
            JOIN invoice_items ii ON ii.invoice_id = i.id
            WHERE i.cabinet_id = ? AND i.deleted_at IS NULL
              AND i.date_emission BETWEEN ? AND ?
            GROUP BY ii.tva_rate
            HAVING base_ht > 0
            ORDER BY ii.tva_rate DESC");
        $stmt->execute([$cabinetId, $from, $to]);
        return $stmt->fetchAll();
    }

    /**
     * Top N dossiers par CA.
     */
    private function getTopDossiers(int $cabinetId, string $from, string $to, int $limit = 10): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT
            d.id, d.ref, d.label,
            COALESCE(SUM(CASE WHEN i.type='facture' THEN i.total_ttc ELSE -i.total_ttc END), 0) AS ca,
            COUNT(CASE WHEN i.type='facture' THEN 1 END) AS invoices_count
            FROM dossiers d
            JOIN invoices i ON i.dossier_id = d.id
            WHERE i.cabinet_id = ? AND i.deleted_at IS NULL
              AND i.date_emission BETWEEN ? AND ?
            GROUP BY d.id, d.ref, d.label
            HAVING ca > 0
            ORDER BY ca DESC
            LIMIT $limit");
        $stmt->execute([$cabinetId, $from, $to]);
        return $stmt->fetchAll();
    }

    /**
     * Délai moyen de paiement (en jours).
     */
    private function getAveragePaymentDelay(int $cabinetId, string $from, string $to): float
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT
            AVG(DATEDIFF(p.date, i.date_emission)) AS avg_days
            FROM invoices i
            JOIN payments p ON p.invoice_id = i.id
            WHERE i.cabinet_id = ? AND i.deleted_at IS NULL
              AND i.type = 'facture'
              AND i.status = 'payee'
              AND i.date_emission BETWEEN ? AND ?");
        $stmt->execute([$cabinetId, $from, $to]);
        return round((float)$stmt->fetchColumn(), 1);
    }

    /**
     * Taux de recouvrement (% factures payées dans les 30j de l'échéance).
     */
    private function getRecoveryRate(int $cabinetId, string $from, string $to): float
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'payee' THEN 1 ELSE 0 END) AS paid_count,
            SUM(CASE WHEN status = 'payee' AND date_echeance >= (
                SELECT MAX(p.date) FROM payments p WHERE p.invoice_id = invoices.id
            ) THEN 1 ELSE 0 END) AS paid_on_time
            FROM invoices
            WHERE cabinet_id = ? AND deleted_at IS NULL
              AND type = 'facture'
              AND status NOT IN ('brouillon', 'annulee')
              AND date_emission BETWEEN ? AND ?");
        $stmt->execute([$cabinetId, $from, $to]);
        $r = $stmt->fetch() ?: [];

        $total = (int)($r['total'] ?? 0);
        if ($total === 0) return 0;
        return round(((int)($r['paid_count'] ?? 0) / $total) * 100, 1);
    }
}
