<?php
/**
 * CabExpert — Vue Pipeline (kanban) facturation (Vague 4).
 *
 * 4 colonnes :
 *   1. Devis brouillon
 *   2. Devis envoyés / acceptés (en attente de conversion)
 *   3. Factures à recouvrer (envoyées, impayées, partielles)
 *   4. Factures payées du mois en cours
 */
class PipelineController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');

        // Limite par colonne du Kanban — utilise la valeur défaut globale (configurable super admin)
        $colLimit = Pagination::FALLBACK_PER_PAGE; // 25 par défaut
        if (class_exists('PlatformSettings')) {
            try { $colLimit = max(5, min(200, PlatformSettings::getInt('default_per_page', 25))); }
            catch (Throwable $e) {}
        }

        // ===== Colonne 1 : Devis brouillons =====
        // Total réel pour afficher "X / N" et lien "voir tout"
        $cnt = $db->prepare("SELECT COUNT(*) FROM quotes WHERE cabinet_id = ? AND deleted_at IS NULL AND status = 'brouillon'");
        $cnt->execute([$cabinetId]);
        $draftTotalCount = (int)$cnt->fetchColumn();

        $stmt = $db->prepare("SELECT q.*, c.name AS client_name
            FROM quotes q
            LEFT JOIN clients c ON c.id = q.client_id
            WHERE q.cabinet_id = ? AND q.deleted_at IS NULL
              AND q.status = 'brouillon'
            ORDER BY q.created_at DESC
            LIMIT $colLimit");
        $stmt->execute([$cabinetId]);
        $quotesDraft = $stmt->fetchAll();

        // ===== Colonne 2 : Devis envoyés/acceptés non convertis =====
        $cnt = $db->prepare("SELECT COUNT(*) FROM quotes WHERE cabinet_id = ? AND deleted_at IS NULL AND status IN ('envoye','accepte') AND converted_to_invoice_id IS NULL");
        $cnt->execute([$cabinetId]);
        $sentTotalCount = (int)$cnt->fetchColumn();

        $stmt = $db->prepare("SELECT q.*, c.name AS client_name
            FROM quotes q
            LEFT JOIN clients c ON c.id = q.client_id
            WHERE q.cabinet_id = ? AND q.deleted_at IS NULL
              AND q.status IN ('envoye', 'accepte')
              AND q.converted_to_invoice_id IS NULL
            ORDER BY q.date_validite ASC
            LIMIT $colLimit");
        $stmt->execute([$cabinetId]);
        $quotesSent = $stmt->fetchAll();

        // ===== Colonne 3 : Factures à recouvrer =====
        $cnt = $db->prepare("SELECT COUNT(*) FROM invoices WHERE cabinet_id = ? AND deleted_at IS NULL AND type = 'facture' AND status IN ('envoyee','impayee','partielle')");
        $cnt->execute([$cabinetId]);
        $recoverTotalCount = (int)$cnt->fetchColumn();

        $stmt = $db->prepare("SELECT i.*, c.name AS client_name
            FROM invoices i
            LEFT JOIN clients c ON c.id = i.client_id
            WHERE i.cabinet_id = ? AND i.deleted_at IS NULL
              AND i.type = 'facture'
              AND i.status IN ('envoyee', 'impayee', 'partielle')
            ORDER BY i.date_echeance ASC
            LIMIT $colLimit");
        $stmt->execute([$cabinetId]);
        $invoicesToRecover = $stmt->fetchAll();

        // ===== Colonne 4 : Factures payées ce mois =====
        $cnt = $db->prepare("SELECT COUNT(*) FROM invoices WHERE cabinet_id = ? AND deleted_at IS NULL AND type = 'facture' AND status = 'payee' AND date_emission BETWEEN ? AND ?");
        $cnt->execute([$cabinetId, $monthStart, $monthEnd]);
        $paidTotalCount = (int)$cnt->fetchColumn();

        $stmt = $db->prepare("SELECT i.*, c.name AS client_name
            FROM invoices i
            LEFT JOIN clients c ON c.id = i.client_id
            WHERE i.cabinet_id = ? AND i.deleted_at IS NULL
              AND i.type = 'facture'
              AND i.status = 'payee'
              AND i.date_emission BETWEEN ? AND ?
            ORDER BY i.created_at DESC
            LIMIT $colLimit");
        $stmt->execute([$cabinetId, $monthStart, $monthEnd]);
        $invoicesPaid = $stmt->fetchAll();

        // Stats par colonne (utilise les VRAIS totaux, pas le count() de la slice)
        $stats = [
            'draft_count'       => $draftTotalCount,
            'draft_total'       => array_sum(array_column($quotesDraft, 'total_ttc')),
            'sent_count'        => $sentTotalCount,
            'sent_total'        => array_sum(array_column($quotesSent, 'total_ttc')),
            'recover_count'     => $recoverTotalCount,
            'recover_total'     => array_sum(array_map(fn($i) => (float)($i['total_net'] ?: $i['total_ttc']) - (float)$i['amount_paid'], $invoicesToRecover)),
            'paid_count'        => $paidTotalCount,
            'paid_total'        => array_sum(array_column($invoicesPaid, 'total_net')) ?: array_sum(array_column($invoicesPaid, 'total_ttc')),
        ];

        // Indique si la colonne a plus d'éléments que ce qui est affiché → bouton "Voir tout"
        $hasMore = [
            'draft'   => $draftTotalCount > count($quotesDraft),
            'sent'    => $sentTotalCount > count($quotesSent),
            'recover' => $recoverTotalCount > count($invoicesToRecover),
            'paid'    => $paidTotalCount > count($invoicesPaid),
        ];

        $pageTitle = 'Pipeline Facturation';
        ob_start();
        include APP_PATH . '/Views/facturation/pipeline.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }
}
