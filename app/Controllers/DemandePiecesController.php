<?php

/**
 * DemandePiecesController — Gestion des demandes de pièces/documents (cabinet).
 *
 * Utilise la table `document_requests` (créée par le Portail v2).
 * Une demande = lien entre une période documentaire et une catégorie attendue pour un dossier.
 *
 * Statuts : pending / received / validated / rejected / skipped
 */
class DemandePiecesController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $statusFilter = input('status', '');
        $dossierFilter = inputInt('dossier_id');

        $sql = "SELECT dp.id, dp.status, dp.requested_at, dp.received_at, dp.validated_at, dp.notes,
                       dp.file_count, dp.rejected_reason,
                       d.id AS dossier_id, d.label AS dossier_label, d.ref AS dossier_ref,
                       c.name AS client_name,
                       cat.code AS cat_code, cat.label AS cat_label, cat.icon AS cat_icon,
                       p.volet AS period_volet, p.frequency AS period_frequency,
                       p.year AS period_year, p.month AS period_month, p.quarter AS period_quarter
                FROM document_requests dp
                LEFT JOIN dossiers d ON dp.dossier_id = d.id
                LEFT JOIN clients c ON d.client_id = c.id
                LEFT JOIN document_categories cat ON dp.category_id = cat.id
                LEFT JOIN document_periods p ON dp.period_id = p.id
                WHERE dp.cabinet_id = ?";
        $params = [$cabinetId];

        if ($statusFilter !== '') {
            $sql .= " AND dp.status = ?";
            $params[] = $statusFilter;
        }
        if ($dossierFilter > 0) {
            $sql .= " AND dp.dossier_id = ?";
            $params[] = $dossierFilter;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY dp.requested_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $requests = $stmt->fetchAll();

        // Stats par statut
        $statsStmt = $db->prepare("SELECT status, COUNT(*) as count FROM document_requests WHERE cabinet_id = ? GROUP BY status");
        $statsStmt->execute([$cabinetId]);
        $stats = ['pending' => 0, 'received' => 0, 'validated' => 0, 'rejected' => 0, 'skipped' => 0];
        foreach ($statsStmt->fetchAll() as $s) {
            $stats[$s['status']] = (int)$s['count'];
        }

        // Dossiers pour filtre
        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND status = 'actif' AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        $pageTitle = 'Demandes de pièces';
        ob_start();
        include APP_PATH . '/Views/demande-pieces/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Valider une demande.
     */
    public function validate(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!$id) redirect('/demande-pieces');

        $db->prepare("UPDATE document_requests SET status = 'validated', validated_at = NOW(), validated_by = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([Auth::id(), $id, $cabinetId]);

        Audit::log('document_request_validated', 'document_request', $id);
        flash('success', '✅ Demande validée.');
        redirect('/demande-pieces');
    }

    /**
     * Rejeter une demande.
     */
    public function reject(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');
        $reason = trim(input('reason', ''));

        if (!$id) redirect('/demande-pieces');
        if (empty($reason)) {
            flash('error', 'Motif de rejet obligatoire.');
            redirect('/demande-pieces');
        }

        $db->prepare("UPDATE document_requests SET status = 'rejected', rejected_reason = ?, updated_at = NOW() WHERE id = ? AND cabinet_id = ?")
            ->execute([$reason, $id, $cabinetId]);

        Audit::log('document_request_rejected', 'document_request', $id, null, ['reason' => $reason]);
        flash('success', 'Demande rejetée. Le client sera notifié.');
        redirect('/demande-pieces');
    }

    /**
     * Marquer comme non requis.
     */
    public function skip(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!$id) redirect('/demande-pieces');

        $db->prepare("UPDATE document_requests SET status = 'skipped', updated_at = NOW() WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('document_request_skipped', 'document_request', $id);
        flash('success', 'Demande marquée comme non requise.');
        redirect('/demande-pieces');
    }
}
