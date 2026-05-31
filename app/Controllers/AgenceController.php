<?php

class AgenceController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $search = trim(input('search', ''));

        $sql = "SELECT a.*, u.first_name as manager_first, u.last_name as manager_last
                FROM agences a
                LEFT JOIN users u ON a.manager_id = u.id
                WHERE a.cabinet_id = ?";
        $params = [$cabinetId];

        if ($search !== '') {
            $sql .= " AND (a.name LIKE ? OR a.address LIKE ? OR a.email LIKE ? OR a.phone LIKE ?)";
            $s = '%' . $search . '%';
            array_push($params, $s, $s, $s, $s);
        }

        $sql .= " ORDER BY a.name";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $agences = $stmt->fetchAll();

        $pageTitle = 'Multi-agences';
        ob_start();
        include APP_PATH . '/Views/agences/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $name = trim(input('name', ''));
        $address = trim(input('address', ''));
        $phone = trim(input('phone', ''));
        $email = trim(input('email', ''));
        $managerId = inputInt('manager_id') ?: null;

        if (empty($name)) {
            flash('error', 'Le nom de l\'agence est obligatoire.');
            redirect('/agences');
        }

        $db->prepare("INSERT INTO agences (cabinet_id, name, address, phone, email, manager_id, status) VALUES (?, ?, ?, ?, ?, ?, 'active')")
            ->execute([$cabinetId, $name, $address, $phone, $email, $managerId]);

        Audit::log('agence_created', 'agence', $db->lastInsertId());
        flash('success', 'Agence créée avec succès.');
        redirect('/agences');
    }

    public function update(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('agences', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/agences');
        }

        $name = trim(input('name', ''));
        $address = trim(input('address', ''));
        $phone = trim(input('phone', ''));
        $email = trim(input('email', ''));
        $managerId = inputInt('manager_id') ?: null;
        $status = input('status', 'active');

        $db->prepare("UPDATE agences SET name = ?, address = ?, phone = ?, email = ?, manager_id = ?, status = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$name, $address, $phone, $email, $managerId, $status, $id, $cabinetId]);

        Audit::log('agence_updated', 'agence', $id);
        flash('success', 'Agence mise à jour.');
        redirect('/agences');
    }
}
