<?php

class MissionController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $search = input('search', '');
        $status = input('status', '');
        $dossierId = inputInt('dossier_id');

        $sql = "SELECT m.*, n.name as nature_name, d.label as dossier_label, d.ref as dossier_ref,
                u.first_name as resp_first, u.last_name as resp_last,
                (SELECT COUNT(*) FROM taches t WHERE t.mission_id = m.id AND t.deleted_at IS NULL) as tache_count
                FROM missions m
                LEFT JOIN natures n ON m.nature_id = n.id
                LEFT JOIN dossiers d ON m.dossier_id = d.id
                LEFT JOIN users u ON m.responsable_id = u.id
                WHERE m.cabinet_id = ? AND m.deleted_at IS NULL";
        $params = [$cabinetId];

        if ($search) {
            $sql .= " AND (m.ref LIKE ? OR m.label LIKE ? OR d.label LIKE ?)";
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        }
        if ($status) {
            $sql .= " AND m.status = ?";
            $params[] = $status;
        }
        if ($dossierId) {
            $sql .= " AND m.dossier_id = ?";
            $params[] = $dossierId;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY m.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $missions = $stmt->fetchAll();

        // Data for form
        $stmt = $db->prepare("SELECT id, name FROM natures WHERE cabinet_id = ? AND is_active = 1 ORDER BY name");
        $stmt->execute([$cabinetId]);
        $natures = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND status = 'actif' AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        $pageTitle = 'Missions';
        ob_start();
        include APP_PATH . '/Views/missions/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function show(): void
    {
        $db = Database::getInstance();
        $id = inputInt('id');
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("SELECT m.*, n.name as nature_name, d.label as dossier_label, d.ref as dossier_ref,
                d.id as dossier_id, u.first_name as resp_first, u.last_name as resp_last
                FROM missions m
                LEFT JOIN natures n ON m.nature_id = n.id
                LEFT JOIN dossiers d ON m.dossier_id = d.id
                LEFT JOIN users u ON m.responsable_id = u.id
                WHERE m.id = ? AND m.cabinet_id = ? AND m.deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $mission = $stmt->fetch();

        if (!$mission) { flash('error', 'Mission introuvable.'); redirect('/missions'); }

        $stmt = $db->prepare("SELECT t.*, u.first_name as assigned_first, u.last_name as assigned_last
                FROM taches t
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE t.mission_id = ? AND t.cabinet_id = ? AND t.deleted_at IS NULL
                ORDER BY t.created_at DESC");
        $stmt->execute([$id, $cabinetId]);
        $taches = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $pageTitle = 'Mission: ' . $mission['label'];
        ob_start();
        include APP_PATH . '/Views/missions/show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $label = trim(input('label', ''));
        $dossierId = inputInt('dossier_id');
        $natureId = inputInt('nature_id') ?: null;
        $responsableId = inputInt('responsable_id') ?: null;
        $status = input('status', 'non_demarre');
        $priority = input('priority', 'normale');
        $dueDate = trim(input('due_date', '')) ?: null;
        $description = trim(input('description', ''));

        if (empty($label) || !$dossierId) {
            flash('error', 'Intitule et dossier obligatoires.');
            redirect('/missions');
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM missions WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $count = $stmt->fetchColumn() + 1;
        $ref = 'MIS-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $db->prepare("INSERT INTO missions (cabinet_id, dossier_id, nature_id, ref, label, description, responsable_id, status, priority, progress, due_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)")
            ->execute([$cabinetId, $dossierId, $natureId, $ref, $label, $description, $responsableId, $status, $priority, $dueDate]);

        Audit::log('mission_created', 'mission', $db->lastInsertId());
        flash('success', 'Mission creee avec succes.');
        redirect('/missions');
    }

    public function update(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('missions', $id)) {
            flash('error', 'Acces refuse.'); redirect('/missions');
        }

        $label = trim(input('label', ''));
        $dossierId = inputInt('dossier_id');
        $natureId = inputInt('nature_id') ?: null;
        $responsableId = inputInt('responsable_id') ?: null;
        $status = input('status', 'non_demarre');
        $priority = input('priority', 'normale');
        $progress = inputInt('progress');
        $dueDate = trim(input('due_date', '')) ?: null;
        $description = trim(input('description', ''));

        $db->prepare("UPDATE missions SET label = ?, dossier_id = ?, nature_id = ?, responsable_id = ?, status = ?, priority = ?, progress = ?, due_date = ?, description = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$label, $dossierId, $natureId, $responsableId, $status, $priority, $progress, $dueDate, $description, $id, $cabinetId]);

        Audit::log('mission_updated', 'mission', $id);
        flash('success', 'Mission mise a jour.');
        redirect('/missions/show?id=' . $id);
    }

    public function delete(): void
    {
        $db = Database::getInstance();
        $id = inputInt('id');
        $cabinetId = currentCabinetId();

        if (!Tenant::owns('missions', $id)) {
            flash('error', 'Acces refuse.'); redirect('/missions');
        }

        $db->prepare("UPDATE missions SET deleted_at = NOW() WHERE id = ? AND cabinet_id = ?")->execute([$id, $cabinetId]);
        Audit::log('mission_deleted', 'mission', $id);
        flash('success', 'Mission supprimee.');
        redirect('/missions');
    }
}
