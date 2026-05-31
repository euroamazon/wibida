<?php

class RhController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $search = input('search', '');

        // Stats
        $stmt = $db->prepare("SELECT COUNT(*) FROM employee_profiles WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $totalEmployees = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM employee_profiles ep JOIN users u ON ep.user_id = u.id WHERE ep.cabinet_id = ? AND u.status = 'active'");
        $stmt->execute([$cabinetId]);
        $activeEmployees = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM employee_profiles ep WHERE ep.cabinet_id = ? AND EXISTS (SELECT 1 FROM leaves l WHERE l.user_id = ep.user_id AND l.cabinet_id = ep.cabinet_id AND l.status = 'approuve' AND l.start_date <= CURDATE() AND l.end_date >= CURDATE())");
        $stmt->execute([$cabinetId]);
        $onLeave = $stmt->fetchColumn();

        // Employee list
        $sql = "SELECT ep.*, u.first_name, u.last_name, u.email, u.status as user_status
                FROM employee_profiles ep
                LEFT JOIN users u ON ep.user_id = u.id
                WHERE ep.cabinet_id = ?";
        $params = [$cabinetId];

        if ($search) {
            $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR ep.position LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY u.first_name ASC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $employees = $stmt->fetchAll();

        // Users for create form
        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $pageTitle = 'Ressources humaines';
        ob_start();
        include APP_PATH . '/Views/rh/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $userId = inputInt('user_id');
        $position = trim(input('position', ''));
        $department = trim(input('department', ''));
        $hireDate = trim(input('hire_date', ''));
        $contractType = input('contract_type', 'cdi');

        if (!$userId || empty($position)) {
            flash('error', 'Utilisateur et poste obligatoires.');
            redirect('/rh');
        }

        $db->prepare("INSERT INTO employee_profiles (cabinet_id, user_id, position, department, hire_date, contract_type) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$cabinetId, $userId, $position, $department, $hireDate ?: null, $contractType]);

        Audit::log('employee_created', 'employee_profile', $db->lastInsertId());
        flash('success', 'Profil employé créé avec succès.');
        redirect('/rh');
    }

    public function update(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('employee_profiles', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/rh');
        }

        $position = trim(input('position', ''));
        $department = trim(input('department', ''));
        $hireDate = trim(input('hire_date', ''));
        $contractType = input('contract_type', 'cdi');

        $db->prepare("UPDATE employee_profiles SET position = ?, department = ?, hire_date = ?, contract_type = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$position, $department, $hireDate ?: null, $contractType, $id, $cabinetId]);

        Audit::log('employee_updated', 'employee_profile', $id);
        flash('success', 'Profil employé mis à jour.');
        redirect('/rh');
    }

    public function conges(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $statusFilter = input('status', '');

        $sql = "SELECT l.*, ep.position, u.first_name, u.last_name
                FROM leaves l
                JOIN users u ON l.user_id = u.id
                LEFT JOIN employee_profiles ep ON ep.user_id = l.user_id AND ep.cabinet_id = l.cabinet_id
                WHERE l.cabinet_id = ?";
        $params = [$cabinetId];

        if ($statusFilter) {
            $sql .= " AND l.status = ?";
            $params[] = $statusFilter;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY l.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $conges = $stmt->fetchAll();

        // Employees for form
        $stmt = $db->prepare("SELECT u.id, u.first_name, u.last_name FROM users u JOIN employee_profiles ep ON ep.user_id = u.id WHERE ep.cabinet_id = ? AND u.status = 'active' ORDER BY u.first_name");
        $stmt->execute([$cabinetId]);
        $employees = $stmt->fetchAll();

        $pageTitle = 'Gestion des congés';
        ob_start();
        include APP_PATH . '/Views/rh/conges.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storeConge(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $userId = inputInt('user_id');
        $type = trim(input('type', 'conge_annuel'));
        $startDate = trim(input('start_date', ''));
        $endDate = trim(input('end_date', ''));
        $reason = trim(input('reason', ''));

        if (!$userId || empty($startDate) || empty($endDate)) {
            flash('error', 'Employé, date début et date fin obligatoires.');
            redirect('/rh/conges');
        }

        // Calculate days
        $days = max(1, (strtotime($endDate) - strtotime($startDate)) / 86400 + 1);

        $db->prepare("INSERT INTO leaves (cabinet_id, user_id, type, start_date, end_date, days, reason, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente')")
            ->execute([$cabinetId, $userId, $type, $startDate, $endDate, $days, $reason]);

        Audit::log('leave_request_created', 'leave', $db->lastInsertId());
        flash('success', 'Demande de congé créée.');
        redirect('/rh/conges');
    }

    public function updateConge(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');
        $action = input('action', '');

        if (!Tenant::owns('leaves', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/rh/conges');
        }

        $status = $action === 'approve' ? 'approuve' : 'refuse';

        $db->prepare("UPDATE leaves SET status = ?, approved_by = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$status, Auth::id(), $id, $cabinetId]);

        Audit::log('leave_request_' . $status, 'leave', $id);
        flash('success', 'Demande de congé ' . ($status === 'approuve' ? 'approuvée' : 'refusée') . '.');
        redirect('/rh/conges');
    }
}
