<?php

class WorkflowController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $statusFilter = input('status', '');

        $sql = "SELECT w.*, u.first_name as init_first, u.last_name as init_last,
                ua.first_name as approver_first, ua.last_name as approver_last
                FROM workflows w
                LEFT JOIN users u ON w.initiated_by = u.id
                LEFT JOIN users ua ON w.approved_by = ua.id
                WHERE w.cabinet_id = ?";
        $params = [$cabinetId];

        if ($statusFilter) {
            $sql .= " AND w.status = ?";
            $params[] = $statusFilter;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY w.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $workflows = $stmt->fetchAll();

        // Users for form
        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $pageTitle = 'Workflow de validation';
        ob_start();
        include APP_PATH . '/Views/workflow/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $title = trim(input('title', ''));
        $notes = trim(input('notes', ''));
        $entityType = trim(input('entity_type', ''));
        $entityId = inputInt('entity_id') ?: null;
        $approverId = inputInt('approver_id');

        if (empty($title) || !$approverId) {
            flash('error', 'Titre et approbateur obligatoires.');
            redirect('/workflow');
        }

        $db->prepare("INSERT INTO workflows (cabinet_id, title, notes, entity_type, entity_id, initiated_by, approved_by, current_step, status) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 'en_cours')")
            ->execute([$cabinetId, $title, $notes, $entityType, $entityId, Auth::id(), $approverId]);

        Audit::log('workflow_created', 'workflow', $db->lastInsertId());
        flash('success', 'Workflow créé.');
        redirect('/workflow');
    }

    public function approve(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('workflows', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/workflow');
        }

        // Update workflow status
        $db->prepare("UPDATE workflows SET status = 'approuve' WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('workflow_approved', 'workflow', $id);
        flash('success', 'Workflow approuvé.');
        redirect('/workflow');
    }

    public function reject(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('workflows', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/workflow');
        }

        $db->prepare("UPDATE workflows SET status = 'rejete' WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('workflow_rejected', 'workflow', $id);
        flash('success', 'Workflow refusé.');
        redirect('/workflow');
    }
}
