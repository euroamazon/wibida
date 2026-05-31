<?php
/**
 * CabExpert — RolesController
 *
 * Gestion des rôles et permissions du cabinet.
 * Accessible aux super-admin et cabinet_admin uniquement.
 */
class RolesController
{
    /**
     * Liste des rôles + matrice permissions.
     * GET /parametrage/roles
     */
    public function index(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!Auth::isCabinetAdmin() && !Auth::isSuperAdmin()) {
            flash('error', 'Accès réservé aux administrateurs.');
            redirect('/dashboard');
        }

        $db = Database::getInstance();

        // Tous les rôles
        $roles = $db->query("SELECT * FROM roles ORDER BY is_system DESC, id ASC")->fetchAll();

        // Toutes les permissions, groupées par module
        $perms = $db->query("SELECT * FROM permissions ORDER BY module, id")->fetchAll();
        $permsByModule = [];
        foreach ($perms as $p) {
            $permsByModule[$p['module']][] = $p;
        }

        // Matrice rôle → permissions
        $matrix = [];
        $stmt = $db->query("SELECT role_id, permission_id FROM role_permissions");
        foreach ($stmt->fetchAll() as $rp) {
            $matrix[(int)$rp['role_id']][(int)$rp['permission_id']] = true;
        }

        // Compte d'users par rôle
        $userCounts = [];
        $cabinetId = currentCabinetId();
        if ($cabinetId) {
            $stmt = $db->prepare("
                SELECT role_id, COUNT(*) AS nb
                  FROM users
                 WHERE cabinet_id = ? AND deleted_at IS NULL
              GROUP BY role_id
            ");
            $stmt->execute([$cabinetId]);
            foreach ($stmt->fetchAll() as $r) {
                $userCounts[(int)$r['role_id']] = (int)$r['nb'];
            }
        }

        $pageTitle = 'Rôles & Permissions';
        ob_start();
        include APP_PATH . '/Views/parametrage/roles/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Page d'édition matrice d'un rôle.
     * GET /parametrage/roles/edit?id=X
     */
    public function edit(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!Auth::isCabinetAdmin() && !Auth::isSuperAdmin()) {
            flash('error', 'Accès refusé.');
            redirect('/dashboard');
        }

        $db = Database::getInstance();
        $id = inputInt('id');

        $stmt = $db->prepare("SELECT * FROM roles WHERE id = ?");
        $stmt->execute([$id]);
        $role = $stmt->fetch();
        if (!$role) {
            flash('error', 'Rôle introuvable.');
            redirect('/parametrage/roles');
        }

        $perms = $db->query("SELECT * FROM permissions ORDER BY module, id")->fetchAll();
        $permsByModule = [];
        foreach ($perms as $p) {
            $permsByModule[$p['module']][] = $p;
        }

        $stmt = $db->prepare("SELECT permission_id FROM role_permissions WHERE role_id = ?");
        $stmt->execute([$id]);
        $rolePerms = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $rolePermsSet = array_flip($rolePerms);

        $pageTitle = 'Permissions : ' . ($role['label'] ?? $role['name']);
        ob_start();
        include APP_PATH . '/Views/parametrage/roles/edit.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Sauvegarder les permissions d'un rôle.
     * POST /parametrage/roles/save-permissions
     */
    public function savePermissions(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!Auth::isCabinetAdmin() && !Auth::isSuperAdmin()) {
            flash('error', 'Accès refusé.');
            redirect('/dashboard');
        }

        Csrf::validate();

        $db = Database::getInstance();
        $roleId = inputInt('role_id');
        $permIds = $_POST['permissions'] ?? [];
        if (!is_array($permIds)) $permIds = [];

        // Vérifier que le rôle existe
        $stmt = $db->prepare("SELECT * FROM roles WHERE id = ?");
        $stmt->execute([$roleId]);
        $role = $stmt->fetch();
        if (!$role) {
            flash('error', 'Rôle introuvable.');
            redirect('/parametrage/roles');
        }

        // Empêcher modification du super_admin sauf par super_admin
        if ($role['name'] === 'super_admin' && !Auth::isSuperAdmin()) {
            flash('error', 'Modification du super-admin réservée aux super-admins.');
            redirect('/parametrage/roles');
        }

        try {
            $db->beginTransaction();
            $db->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleId]);
            $stmt = $db->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
            foreach ($permIds as $pid) {
                $stmt->execute([$roleId, (int)$pid]);
            }
            $db->commit();

            Audit::log('role_permissions_updated', 'role', $roleId, null, ['count' => count($permIds)]);
            flash('success', 'Permissions mises à jour : ' . count($permIds) . ' droit(s) actif(s).');
        } catch (Exception $e) {
            $db->rollBack();
            flash('error', 'Erreur : ' . $e->getMessage());
        }

        redirect('/parametrage/roles/edit?id=' . $roleId);
    }

    /**
     * Créer un rôle personnalisé (non-system).
     * POST /parametrage/roles/store
     */
    public function store(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!Auth::isCabinetAdmin() && !Auth::isSuperAdmin()) {
            flash('error', 'Accès refusé.');
            redirect('/dashboard');
        }

        Csrf::validate();

        $db = Database::getInstance();
        $name = trim(input('name', ''));
        $label = trim(input('label', ''));
        $description = trim(input('description', ''));

        if (empty($name) || empty($label)) {
            flash('error', 'Nom et libellé obligatoires.');
            redirect('/parametrage/roles');
        }

        // Normaliser le name (snake_case)
        $name = strtolower(preg_replace('/[^a-z0-9_]/i', '_', $name));

        // Vérifier unicité
        $stmt = $db->prepare("SELECT id FROM roles WHERE name = ?");
        $stmt->execute([$name]);
        if ($stmt->fetch()) {
            flash('error', 'Un rôle avec ce nom existe déjà.');
            redirect('/parametrage/roles');
        }

        $stmt = $db->prepare("INSERT INTO roles (name, label, description, is_system, created_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt->execute([$name, $label, $description]);
        $roleId = (int)$db->lastInsertId();

        Audit::log('role_created', 'role', $roleId, null, ['name' => $name]);
        flash('success', 'Rôle "' . $label . '" créé. Configurez ses permissions ci-dessous.');
        redirect('/parametrage/roles/edit?id=' . $roleId);
    }

    /**
     * Supprimer un rôle personnalisé.
     * POST /parametrage/roles/delete
     */
    public function delete(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!Auth::isCabinetAdmin() && !Auth::isSuperAdmin()) {
            flash('error', 'Accès refusé.');
            redirect('/dashboard');
        }

        Csrf::validate();

        $db = Database::getInstance();
        $id = inputInt('id');

        $stmt = $db->prepare("SELECT * FROM roles WHERE id = ?");
        $stmt->execute([$id]);
        $role = $stmt->fetch();
        if (!$role) {
            flash('error', 'Rôle introuvable.');
            redirect('/parametrage/roles');
        }

        if ($role['is_system']) {
            flash('error', 'Impossible de supprimer un rôle système.');
            redirect('/parametrage/roles');
        }

        // Vérifier qu'aucun utilisateur n'est sur ce rôle
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE role_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            flash('error', 'Des utilisateurs ont encore ce rôle. Réassignez-les d\'abord.');
            redirect('/parametrage/roles');
        }

        $db->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM roles WHERE id = ? AND is_system = 0")->execute([$id]);

        Audit::log('role_deleted', 'role', $id);
        flash('success', 'Rôle supprimé.');
        redirect('/parametrage/roles');
    }
}
