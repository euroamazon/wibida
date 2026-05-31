<?php

class TimesheetController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $filterUser = input('user_id', '');
        $filterDossier = input('dossier_id', '');
        $dateFrom = input('date_from', date('Y-m-01'));
        $dateTo = input('date_to', date('Y-m-t'));

        $sql = "SELECT ts.*, u.first_name, u.last_name, d.label as dossier_label, d.ref as dossier_ref,
                m.label as mission_label
                FROM timesheets ts
                LEFT JOIN users u ON ts.user_id = u.id
                LEFT JOIN dossiers d ON ts.dossier_id = d.id
                LEFT JOIN missions m ON ts.mission_id = m.id
                WHERE ts.cabinet_id = ? AND ts.deleted_at IS NULL";
        $params = [$cabinetId];

        if ($dateFrom) {
            $sql .= " AND ts.date >= ?";
            $params[] = $dateFrom;
        }
        if ($dateTo) {
            $sql .= " AND ts.date <= ?";
            $params[] = $dateTo;
        }
        if ($filterUser) {
            $sql .= " AND ts.user_id = ?";
            $params[] = $filterUser;
        }
        if ($filterDossier) {
            $sql .= " AND ts.dossier_id = ?";
            $params[] = $filterDossier;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY ts.date DESC, ts.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $timesheets = $stmt->fetchAll();

        // Stats: today hours
        $stmt = $db->prepare("SELECT COALESCE(SUM(hours), 0) FROM timesheets WHERE cabinet_id = ? AND user_id = ? AND date = CURDATE() AND deleted_at IS NULL");
        $stmt->execute([$cabinetId, $userId]);
        $todayHours = round((float)$stmt->fetchColumn(), 2);

        // Stats: week hours
        $stmt = $db->prepare("SELECT COALESCE(SUM(hours), 0) FROM timesheets WHERE cabinet_id = ? AND user_id = ? AND YEARWEEK(date, 1) = YEARWEEK(CURDATE(), 1) AND deleted_at IS NULL");
        $stmt->execute([$cabinetId, $userId]);
        $weekHours = round((float)$stmt->fetchColumn(), 2);

        // Stats: month hours
        $stmt = $db->prepare("SELECT COALESCE(SUM(hours), 0) FROM timesheets WHERE cabinet_id = ? AND user_id = ? AND YEAR(date) = YEAR(CURDATE()) AND MONTH(date) = MONTH(CURDATE()) AND deleted_at IS NULL");
        $stmt->execute([$cabinetId, $userId]);
        $monthHours = round((float)$stmt->fetchColumn(), 2);

        // Users for filter
        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        // Dossiers for filter
        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        // Missions for form
        $stmt = $db->prepare("SELECT m.id, m.label, d.label as dossier_label FROM missions m JOIN dossiers d ON m.dossier_id = d.id WHERE m.cabinet_id = ? AND m.deleted_at IS NULL ORDER BY d.label, m.label");
        $stmt->execute([$cabinetId]);
        $missions = $stmt->fetchAll();

        // Active timer
        $timerActive = isset($_SESSION['timer_start']);
        $timerStart = $_SESSION['timer_start'] ?? null;
        $timerDossierId = $_SESSION['timer_dossier_id'] ?? null;
        $timerMissionId = $_SESSION['timer_mission_id'] ?? null;

        $pageTitle = 'Gestion des temps';
        ob_start();
        include APP_PATH . '/Views/timesheet/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $date = trim(input('date', date('Y-m-d')));
        $dossierId = inputInt('dossier_id') ?: null;
        $missionId = inputInt('mission_id') ?: null;
        $userId = inputInt('user_id') ?: Auth::id();
        $hours = inputFloat('hours');
        $description = trim(input('description', ''));

        if ($hours <= 0) {
            flash('error', 'Le nombre d\'heures doit être supérieur à 0.');
            redirect('/timesheet');
        }

        $db->prepare("INSERT INTO timesheets (cabinet_id, user_id, dossier_id, mission_id, date, hours, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())")
            ->execute([$cabinetId, $userId, $dossierId, $missionId, $date, $hours, $description]);

        Audit::log('timesheet_created', 'timesheet', (int)$db->lastInsertId());
        flash('success', 'Temps enregistré avec succès.');
        redirect('/timesheet');
    }

    public function update(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('timesheets', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/timesheet');
        }

        $date = trim(input('date', ''));
        $dossierId = inputInt('dossier_id') ?: null;
        $missionId = inputInt('mission_id') ?: null;
        $hours = inputFloat('hours');
        $description = trim(input('description', ''));

        $db->prepare("UPDATE timesheets SET dossier_id = ?, mission_id = ?, date = ?, hours = ?, description = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$dossierId, $missionId, $date, $hours, $description, $id, $cabinetId]);

        Audit::log('timesheet_updated', 'timesheet', $id);
        flash('success', 'Temps mis à jour.');
        redirect('/timesheet');
    }

    public function delete(): void
    {
        $db = Database::getInstance();
        $id = inputInt('id');
        $cabinetId = currentCabinetId();

        if (!Tenant::owns('timesheets', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/timesheet');
        }

        $db->prepare("UPDATE timesheets SET deleted_at = NOW() WHERE id = ? AND cabinet_id = ?")->execute([$id, $cabinetId]);
        Audit::log('timesheet_deleted', 'timesheet', $id);
        flash('success', 'Entrée supprimée.');
        redirect('/timesheet');
    }

    public function timerStart(): void
    {
        $_SESSION['timer_start'] = time();
        $_SESSION['timer_dossier_id'] = inputInt('dossier_id') ?: null;
        $_SESSION['timer_mission_id'] = inputInt('mission_id') ?: null;

        flash('success', 'Chronomètre démarré.');
        redirect('/timesheet');
    }

    public function timerStop(): void
    {
        if (!isset($_SESSION['timer_start'])) {
            flash('error', 'Aucun chronomètre actif.');
            redirect('/timesheet');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $start = (int)$_SESSION['timer_start'];
        $elapsed = time() - $start;
        $hours = round($elapsed / 3600, 2);

        if ($hours < 0.01) {
            $hours = 0.01;
        }

        $dossierId = $_SESSION['timer_dossier_id'] ?? (inputInt('dossier_id') ?: null);
        $missionId = $_SESSION['timer_mission_id'] ?? (inputInt('mission_id') ?: null);
        $description = trim(input('description', 'Temps chronomètré'));

        $db->prepare("INSERT INTO timesheets (cabinet_id, user_id, dossier_id, mission_id, date, hours, description, created_at) VALUES (?, ?, ?, ?, CURDATE(), ?, ?, NOW())")
            ->execute([$cabinetId, $userId, $dossierId, $missionId, $hours, $description]);

        Audit::log('timesheet_timer_stop', 'timesheet', (int)$db->lastInsertId());

        unset($_SESSION['timer_start'], $_SESSION['timer_dossier_id'], $_SESSION['timer_mission_id']);

        flash('success', 'Chronomètre arrêté. ' . $hours . 'h enregistrées.');
        redirect('/timesheet');
    }

    public function export(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $dateFrom = input('date_from', date('Y-m-01'));
        $dateTo = input('date_to', date('Y-m-t'));

        $sql = "SELECT ts.date, u.first_name, u.last_name, d.ref as dossier_ref, d.label as dossier_label,
                m.label as mission_label, ts.hours, ts.description
                FROM timesheets ts
                LEFT JOIN users u ON ts.user_id = u.id
                LEFT JOIN dossiers d ON ts.dossier_id = d.id
                LEFT JOIN missions m ON ts.mission_id = m.id
                WHERE ts.cabinet_id = ? AND ts.deleted_at IS NULL AND ts.date >= ? AND ts.date <= ?
                ORDER BY ts.date DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$cabinetId, $dateFrom, $dateTo]);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="timesheet_' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['Date', 'Prénom', 'Nom', 'Réf. Dossier', 'Dossier', 'Mission', 'Heures', 'Description'], ';');
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
        fclose($out);
        exit;
    }
}
