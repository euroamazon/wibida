<?php

class TacheController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $search = input('search', '');
        $status = input('status', '');
        $missionId = inputInt('mission_id');
        $assignedTo = inputInt('assigned_to');

        $sql = "SELECT t.*, m.label as mission_label, m.ref as mission_ref,
                d.label as dossier_label, d.ref as dossier_ref,
                u.first_name as assigned_first, u.last_name as assigned_last
                FROM taches t
                LEFT JOIN missions m ON t.mission_id = m.id
                LEFT JOIN dossiers d ON m.dossier_id = d.id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE t.cabinet_id = ? AND t.deleted_at IS NULL";
        $params = [$cabinetId];

        if ($search) {
            $sql .= " AND (t.ref LIKE ? OR t.label LIKE ? OR m.label LIKE ?)";
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        }
        if ($status) {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }
        if ($missionId) {
            $sql .= " AND t.mission_id = ?";
            $params[] = $missionId;
        }
        if ($assignedTo) {
            $sql .= " AND t.assigned_to = ?";
            $params[] = $assignedTo;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY t.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $taches = $stmt->fetchAll();

        // Data for form
        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT m.id, m.ref, m.label, d.label as dossier_label FROM missions m LEFT JOIN dossiers d ON m.dossier_id = d.id WHERE m.cabinet_id = ? AND m.status != 'termine' AND m.deleted_at IS NULL ORDER BY m.label");
        $stmt->execute([$cabinetId]);
        $missions = $stmt->fetchAll();

        $pageTitle = 'Taches';
        ob_start();
        include APP_PATH . '/Views/taches/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function show(): void
    {
        $db = Database::getInstance();
        $id = inputInt('id');
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("SELECT t.*, m.label as mission_label, m.ref as mission_ref, m.id as mission_id,
                d.label as dossier_label, d.ref as dossier_ref,
                u.first_name as assigned_first, u.last_name as assigned_last
                FROM taches t
                LEFT JOIN missions m ON t.mission_id = m.id
                LEFT JOIN dossiers d ON m.dossier_id = d.id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE t.id = ? AND t.cabinet_id = ? AND t.deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $tache = $stmt->fetch();

        if (!$tache) { flash('error', 'Tache introuvable.'); redirect('/taches'); }

        // Updates history
        $stmt = $db->prepare("SELECT tu.*, u.first_name, u.last_name
                FROM tache_updates tu
                LEFT JOIN users u ON tu.user_id = u.id
                WHERE tu.tache_id = ? AND tu.cabinet_id = ?
                ORDER BY tu.created_at DESC");
        $stmt->execute([$id, $cabinetId]);
        $updates = $stmt->fetchAll();

        // Expenses
        $stmt = $db->prepare("SELECT te.*
                FROM task_expenses te
                WHERE te.tache_id = ? AND te.cabinet_id = ?
                ORDER BY te.created_at DESC");
        $stmt->execute([$id, $cabinetId]);
        $expenses = $stmt->fetchAll();

        $totalExpenses = 0;
        foreach ($expenses as $exp) {
            $totalExpenses += (float)$exp['amount'];
        }

        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $pageTitle = 'Tache: ' . $tache['label'];
        ob_start();
        include APP_PATH . '/Views/taches/show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $label = trim(input('label', ''));
        $missionId = inputInt('mission_id');
        $assignedTo = inputInt('assigned_to') ?: null;
        $status = input('status', 'a_faire');
        $priority = input('priority', 'normale');
        $dueDate = trim(input('due_date', '')) ?: null;
        $description = trim(input('description', ''));
        $estimatedHours = inputFloat('estimated_hours') ?: null;

        if (empty($label) || !$missionId) {
            flash('error', 'Intitule et mission obligatoires.');
            redirect('/taches');
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM taches WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $count = $stmt->fetchColumn() + 1;
        $ref = 'TAC-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $db->prepare("INSERT INTO taches (cabinet_id, mission_id, ref, label, description, assigned_to, status, priority, progress, due_date, estimated_hours, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, NOW())")
            ->execute([$cabinetId, $missionId, $ref, $label, $description, $assignedTo, $status, $priority, $dueDate, $estimatedHours]);

        Audit::log('tache_created', 'tache', $db->lastInsertId());
        flash('success', 'Tache creee avec succes.');
        redirect('/taches');
    }

    public function update(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('taches', $id)) {
            flash('error', 'Acces refuse.'); redirect('/taches');
        }

        $label = trim(input('label', ''));
        $missionId = inputInt('mission_id');
        $assignedTo = inputInt('assigned_to') ?: null;
        $status = input('status', 'a_faire');
        $priority = input('priority', 'normale');
        $progress = inputInt('progress');
        $dueDate = trim(input('due_date', '')) ?: null;
        $description = trim(input('description', ''));
        $estimatedHours = inputFloat('estimated_hours') ?: null;

        $db->prepare("UPDATE taches SET label = ?, mission_id = ?, assigned_to = ?, status = ?, priority = ?, progress = ?, due_date = ?, description = ?, estimated_hours = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$label, $missionId, $assignedTo, $status, $priority, $progress, $dueDate, $description, $estimatedHours, $id, $cabinetId]);

        Audit::log('tache_updated', 'tache', $id);
        flash('success', 'Tache mise a jour.');
        redirect('/taches/show?id=' . $id);
    }

    public function delete(): void
    {
        $db = Database::getInstance();
        $id = inputInt('id');
        $cabinetId = currentCabinetId();

        if (!Tenant::owns('taches', $id)) {
            flash('error', 'Acces refuse.'); redirect('/taches');
        }

        $db->prepare("UPDATE taches SET deleted_at = NOW() WHERE id = ? AND cabinet_id = ?")->execute([$id, $cabinetId]);
        Audit::log('tache_deleted', 'tache', $id);
        flash('success', 'Tache supprimee.');
        redirect('/taches');
    }

    public function updateStatus(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('taches', $id)) {
            flash('error', 'Acces refuse.'); redirect('/taches');
        }

        $status = input('status', '');
        $progress = inputInt('progress');
        $comment = trim(input('comment', ''));

        // Update the task
        $db->prepare("UPDATE taches SET status = ?, progress = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$status, $progress, $id, $cabinetId]);

        // Create tache_updates record
        $db->prepare("INSERT INTO tache_updates (cabinet_id, tache_id, user_id, new_status, progress, comment)
            VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$cabinetId, $id, Auth::id(), $status, $progress, $comment]);

        Audit::log('tache_status_updated', 'tache', $id);
        flash('success', 'Statut mis a jour.');
        redirect('/taches/show?id=' . $id);
    }

    public function addExpense(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $tacheId = inputInt('tache_id');

        if (!Tenant::owns('taches', $tacheId)) {
            flash('error', 'Acces refuse.'); redirect('/taches');
        }

        $label = trim(input('label', ''));
        $amount = inputFloat('amount');
        $date = trim(input('date', '')) ?: date('Y-m-d');
        $notes = trim(input('notes', ''));

        if (empty($label) || $amount <= 0) {
            flash('error', 'Libelle et montant obligatoires.');
            redirect('/taches/show?id=' . $tacheId);
        }

        $db->prepare("INSERT INTO task_expenses (cabinet_id, tache_id, label, amount, date, notes)
            VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$cabinetId, $tacheId, $label, $amount, $date, $notes]);

        Audit::log('task_expense_added', 'tache', $tacheId);
        flash('success', 'Depense ajoutee.');
        redirect('/taches/show?id=' . $tacheId);
    }
}
