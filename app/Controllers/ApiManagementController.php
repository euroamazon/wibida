<?php

class ApiManagementController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("SELECT * FROM api_keys WHERE cabinet_id = ? ORDER BY created_at DESC");
        $stmt->execute([$cabinetId]);
        $apiKeys = $stmt->fetchAll();

        $pageTitle = 'API & Intégrations';
        ob_start();
        include APP_PATH . '/Views/api/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storeKey(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $name = trim(input('name', ''));
        $permissions = trim(input('permissions', 'read'));
        $expiresAt = trim(input('expires_at', ''));

        if (empty($name)) {
            flash('error', 'Le nom est obligatoire.');
            redirect('/api-management');
        }

        $key = 'cab_' . generateToken(48);

        $db->prepare("INSERT INTO api_keys (cabinet_id, name, api_key, permissions, expires_at, is_active) VALUES (?, ?, ?, ?, ?, 1)")
            ->execute([$cabinetId, $name, $key, $permissions, $expiresAt ?: null]);

        Audit::log('api_key_created', 'api_key', $db->lastInsertId());
        flash('success', 'Clé API générée : ' . $key . ' (copiez-la maintenant, elle ne sera plus affichée)');
        redirect('/api-management');
    }

    public function revokeKey(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('api_keys', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/api-management');
        }

        $db->prepare("UPDATE api_keys SET is_active = 0 WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('api_key_revoked', 'api_key', $id);
        flash('success', 'Clé API révoquée.');
        redirect('/api-management');
    }

    public function logs(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $sql = "SELECT al.*, ak.name as key_name FROM api_logs al LEFT JOIN api_keys ak ON al.api_key_id = ak.id WHERE al.cabinet_id = ?";
        $params = [$cabinetId];

        $countSql = "SELECT COUNT(*) FROM api_logs al WHERE al.cabinet_id = ?";
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY al.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();

        $pageTitle = 'Logs API';
        ob_start();
        include APP_PATH . '/Views/api/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }
}
