<?php
/**
 * DashboardPermissionsController — Page de paramétrage des permissions dashboard.
 * Accessible uniquement à cabinet_admin + expert.
 */
class DashboardPermissionsController
{
    /** Vérifie que l'utilisateur peut modifier les permissions. */
    private function checkAccess(): void
    {
        $user = currentUser();
        if (empty($user)) {
            redirect('/login');
        }

        if (!empty($user['is_super_admin'])) return;

        $category = DashboardAccess::mapRoleToCategory($user['role_name'] ?? '');
        if (!in_array($category, ['cabinet_admin', 'expert'])) {
            flash('error', 'Accès réservé aux administrateurs et experts-comptables.');
            redirect('/dashboard');
        }
    }

    public function index(): void
    {
        $this->checkAccess();

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        DashboardAccess::ensureDefaults($cabinetId);

        // Charger les permissions actuelles
        $stmt = $db->prepare("SELECT widget_code, role_name, is_enabled FROM dashboard_permissions WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $perms = [];
        foreach ($stmt->fetchAll() as $row) {
            $perms[$row['widget_code']][$row['role_name']] = (int)$row['is_enabled'] === 1;
        }

        $widgets = DashboardAccess::widgetCatalog();
        $roles = DashboardAccess::roleCatalog();

        $pageTitle = 'Permissions du tableau de bord';
        ob_start();
        include APP_PATH . '/Views/parametrage/dashboard-permissions/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Sauvegarder toutes les permissions d'un coup (formulaire complet).
     */
    public function save(): void
    {
        $this->checkAccess();

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $widgets = DashboardAccess::widgetCatalog();
        $roles = DashboardAccess::roleCatalog();

        $posted = input('perms', []);  // tableau [widget][role] => '1'

        foreach ($widgets as $widgetCode => $wMeta) {
            foreach ($roles as $roleName => $rMeta) {
                // cabinet_admin est locked : toujours activé
                if (!empty($rMeta['locked'])) {
                    $enabled = 1;
                } else {
                    $enabled = !empty($posted[$widgetCode][$roleName]) ? 1 : 0;
                }

                // Upsert
                $stmt = $db->prepare("SELECT id FROM dashboard_permissions WHERE cabinet_id = ? AND widget_code = ? AND role_name = ?");
                $stmt->execute([$cabinetId, $widgetCode, $roleName]);
                $existing = $stmt->fetch();

                if ($existing) {
                    $db->prepare("UPDATE dashboard_permissions SET is_enabled = ?, updated_at = NOW() WHERE id = ?")
                        ->execute([$enabled, $existing['id']]);
                } else {
                    $db->prepare("INSERT INTO dashboard_permissions (cabinet_id, widget_code, role_name, is_enabled) VALUES (?, ?, ?, ?)")
                        ->execute([$cabinetId, $widgetCode, $roleName, $enabled]);
                }
            }
        }

        Audit::log('dashboard_permissions_saved', 'dashboard_permissions', null, null, ['cabinet_id' => $cabinetId]);
        flash('success', '✅ Permissions du tableau de bord mises à jour.');
        redirect('/parametrage/dashboard-permissions');
    }

    /**
     * Remettre les défauts.
     */
    public function reset(): void
    {
        $this->checkAccess();

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Supprimer toutes les permissions actuelles pour ce cabinet
        $db->prepare("DELETE FROM dashboard_permissions WHERE cabinet_id = ?")->execute([$cabinetId]);

        // Réinsérer les défauts
        DashboardAccess::ensureDefaults($cabinetId);

        Audit::log('dashboard_permissions_reset', 'dashboard_permissions', null, null, ['cabinet_id' => $cabinetId]);
        flash('success', '✅ Permissions réinitialisées aux valeurs par défaut.');
        redirect('/parametrage/dashboard-permissions');
    }
}
