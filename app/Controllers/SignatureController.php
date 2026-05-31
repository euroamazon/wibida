<?php

class SignatureController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $status = input('status', '');

        $sql = "SELECT s.*, doc.original_name as document_name, doc.extension as document_ext
                FROM signatures s
                LEFT JOIN documents doc ON s.document_id = doc.id
                WHERE s.cabinet_id = ?";
        $params = [$cabinetId];

        if ($status) {
            $sql .= " AND s.status = ?";
            $params[] = $status;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY s.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $signatures = $stmt->fetchAll();

        // Stats by status
        $stmt = $db->prepare("SELECT status, COUNT(*) as cnt FROM signatures WHERE cabinet_id = ? GROUP BY status");
        $stmt->execute([$cabinetId]);
        $stats = ['total' => 0, 'signe' => 0, 'en_attente' => 0, 'expire' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $stats[$row['status']] = (int)$row['cnt'];
            $stats['total'] += (int)$row['cnt'];
        }

        // Load documents for form
        $stmt = $db->prepare("SELECT id, original_name FROM documents WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY original_name");
        $stmt->execute([$cabinetId]);
        $documents = $stmt->fetchAll();

        // Load users for signer selection
        $stmt = $db->prepare("SELECT id, first_name, last_name, email FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $pageTitle = 'Signature électronique';
        ob_start();
        include APP_PATH . '/Views/signatures/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $documentId = inputInt('document_id');
        $signerName = trim(input('signer_name', ''));
        $signerEmail = trim(input('signer_email', ''));
        $notes = trim(input('notes', ''));
        $expiresAt = input('expires_at', '');

        if (!$documentId || (empty($signerName) && empty($signerEmail))) {
            flash('error', 'Document et signataire obligatoires.');
            redirect('/signatures');
        }

        // If signer_id provided (user from list), look up name/email
        $signerId = inputInt('signer_id');
        if ($signerId && empty($signerName)) {
            $stmt = $db->prepare("SELECT first_name, last_name, email FROM users WHERE id = ? AND cabinet_id = ?");
            $stmt->execute([$signerId, $cabinetId]);
            $signer = $stmt->fetch();
            if ($signer) {
                $signerName = $signer['first_name'] . ' ' . $signer['last_name'];
                $signerEmail = $signer['email'];
            }
        }

        // Verify document belongs to cabinet
        if (!Tenant::owns('documents', $documentId)) {
            flash('error', 'Document introuvable.');
            redirect('/signatures');
        }

        $stmt = $db->prepare("INSERT INTO signatures (cabinet_id, document_id, signer_name, signer_email, notes, expires_at, status, sent_at) VALUES (?, ?, ?, ?, ?, ?, 'en_attente', NOW())");
        $stmt->execute([
            $cabinetId,
            $documentId,
            $signerName,
            $signerEmail,
            $notes,
            $expiresAt ?: null,
        ]);

        $sigId = (int)$db->lastInsertId();
        Audit::log('signature_requested', 'signature', $sigId);

        // Create notification for signer if they are a user
        if ($signerId) {
            $db->prepare("INSERT INTO notifications (cabinet_id, user_id, type, title, message, link) VALUES (?, ?, 'signature', 'Demande de signature', ?, '/signatures')")
                ->execute([$cabinetId, $signerId, 'Vous avez une nouvelle demande de signature.']);
        }

        flash('success', 'Demande de signature envoyée.');
        redirect('/signatures');
    }

    public function update(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');
        $action = input('action', '');

        if (!Tenant::owns('signatures', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/signatures');
        }

        $stmt = $db->prepare("SELECT * FROM signatures WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        $signature = $stmt->fetch();

        if (!$signature) {
            flash('error', 'Signature introuvable.');
            redirect('/signatures');
        }

        $validActions = ['signe', 'refuse', 'expire'];
        if (!in_array($action, $validActions)) {
            flash('error', 'Action non valide.');
            redirect('/signatures');
        }

        $sql = "UPDATE signatures SET status = ?";
        $execParams = [$action];

        if ($action === 'signe') {
            $sql .= ", signed_at = NOW()";
        }

        $sql .= " WHERE id = ? AND cabinet_id = ?";
        $execParams[] = $id;
        $execParams[] = $cabinetId;

        $db->prepare($sql)->execute($execParams);

        Audit::log('signature_' . $action, 'signature', $id);

        flash('success', 'Signature mise à jour.');
        redirect('/signatures');
    }
}
