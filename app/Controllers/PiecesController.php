<?php

class PiecesController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $statusFilter = input('status', '');
        $search = input('search', '');
        $tab = input('tab', 'facture_achat');

        $validTabs = ['facture_achat', 'facture_vente', 'releve_bancaire', 'justificatif'];
        if (!in_array($tab, $validTabs)) {
            $tab = 'facture_achat';
        }

        $sql = "SELECT p.*, d.label as dossier_label, d.ref as dossier_ref, c.name as client_name,
                u.first_name as uploaded_first, u.last_name as uploaded_last
                FROM pieces p
                LEFT JOIN dossiers d ON p.dossier_id = d.id
                LEFT JOIN clients c ON d.client_id = c.id
                LEFT JOIN users u ON p.uploaded_by = u.id
                WHERE p.cabinet_id = ? AND p.deleted_at IS NULL AND p.type = ?";
        $params = [$cabinetId, $tab];

        if ($statusFilter) {
            $sql .= " AND p.status = ?";
            $params[] = $statusFilter;
        }
        if ($search) {
            $sql .= " AND (p.label LIKE ? OR p.ref LIKE ? OR d.label LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY p.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $pieces = $stmt->fetchAll();

        // Stats by type
        $stmt = $db->prepare("SELECT type, COUNT(*) as cnt FROM pieces WHERE cabinet_id = ? AND deleted_at IS NULL GROUP BY type");
        $stmt->execute([$cabinetId]);
        $stats = [];
        foreach ($stmt->fetchAll() as $row) {
            $stats[$row['type']] = $row['cnt'];
        }

        // Dossiers for form
        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND status = 'actif' AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        $pageTitle = 'Pièces comptables';
        ob_start();
        include APP_PATH . '/Views/pieces/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $label = trim(input('label', ''));
        $dossierId = inputInt('dossier_id');
        $type = trim(input('type', ''));
        $pieceDate = trim(input('piece_date', ''));
        $amount = inputFloat('amount', 0);
        $notes = trim(input('notes', ''));

        if (empty($label) || !$dossierId) {
            flash('error', 'Libellé et dossier obligatoires.');
            redirect('/pieces');
        }

        // Generate ref
        $stmt = $db->prepare("SELECT COUNT(*) FROM pieces WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $count = $stmt->fetchColumn() + 1;
        $ref = 'PCS-' . str_pad($count, 5, '0', STR_PAD_LEFT);

        $db->prepare("INSERT INTO pieces (cabinet_id, dossier_id, ref, label, type, piece_date, amount, notes, status, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'a_traiter', ?)")
            ->execute([$cabinetId, $dossierId, $ref, $label, $type, $pieceDate ?: null, $amount, $notes, Auth::id()]);

        Audit::log('piece_created', 'piece', $db->lastInsertId());
        flash('success', 'Pièce créée avec succès.');
        redirect('/pieces');
    }

    public function update(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('pieces', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/pieces');
        }

        $status = input('status', '');
        $notes = trim(input('notes', ''));

        $db->prepare("UPDATE pieces SET status = ?, notes = ?, updated_at = NOW() WHERE id = ? AND cabinet_id = ?")
            ->execute([$status, $notes, $id, $cabinetId]);

        Audit::log('piece_updated', 'piece', $id);
        flash('success', 'Pièce mise à jour.');
        redirect('/pieces');
    }
}
