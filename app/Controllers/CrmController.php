<?php
/**
 * CabExpert — CrmController (v3 enriched)
 *
 * Méthodes :
 *   - index()              GET  /crm                    Liste OU Kanban (?view=kanban)
 *   - store()              POST /crm/store              Créer un prospect
 *   - update()             POST /crm/update             Modifier un prospect
 *   - delete()             POST /crm/delete             Supprimer un prospect
 *   - show()               GET  /crm/show?id=X          Fiche prospect avec timeline
 *   - changeStatus()       POST /crm/status             AJAX (kanban drag-and-drop)
 *   - addInteraction()     POST /crm/interaction/add    Ajouter une interaction
 *   - convert()            POST /crm/convert            Convertir en client
 *   - timelineApi()        GET  /crm/timeline?id=X      AJAX timeline pour fiche
 */
class CrmController
{
    public function index(): void
    {
        if (!Auth::check()) redirect('/login');

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $status = input('status', '');
        $search = input('search', '');
        $viewMode = input('view', 'list');

        require_once APP_PATH . '/Helpers/CrmService.php';

        // === Stats globales (toujours chargées) ===
        $stats = CrmService::stats($cabinetId);

        // Load users for assignment
        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        if ($viewMode === 'kanban') {
            // === Vue Kanban ===
            $columns = CrmService::prospectsByStatus($cabinetId, [
                'search' => $search,
                'assigned_to' => inputInt('assigned_to') ?: null,
            ]);

            $pageTitle = 'CRM - Pipeline';
            ob_start();
            include APP_PATH . '/Views/crm/kanban.php';
            $content = ob_get_clean();
            include APP_PATH . '/Views/layouts/app.php';
            return;
        }

        // === Vue liste (existante, conservée) ===
        $sql = "SELECT p.*, u.first_name as assigned_first, u.last_name as assigned_last
                FROM prospects p
                LEFT JOIN users u ON p.assigned_to = u.id
                WHERE p.cabinet_id = ? AND p.deleted_at IS NULL";
        $params = [$cabinetId];

        if ($search) {
            $sql .= " AND (p.company LIKE ? OR p.name LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($status) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }

        $countSql = "SELECT COUNT(*) FROM prospects p WHERE p.cabinet_id = ? AND p.deleted_at IS NULL";
        $countParams = [$cabinetId];
        if ($search) {
            $countSql .= " AND (p.company LIKE ? OR p.name LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)";
            $countParams[] = "%$search%";
            $countParams[] = "%$search%";
            $countParams[] = "%$search%";
            $countParams[] = "%$search%";
        }
        if ($status) {
            $countSql .= " AND p.status = ?";
            $countParams[] = $status;
        }
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($countParams);
        $total = (int)$stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY p.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $prospects = $stmt->fetchAll();

        $pageTitle = 'CRM - Prospects';
        ob_start();
        include APP_PATH . '/Views/crm/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!userCan('crm', 'create')) {
            flash('error', 'Permission refusée.');
            redirect('/crm');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $company = trim(input('company', ''));
        $contactName = trim(input('name', ''));
        $email = trim(input('email', ''));
        $phone = trim(input('phone', ''));
        $source = trim(input('source', ''));
        $assignedTo = inputInt('assigned_to') ?: null;
        $estimatedRevenue = inputFloat('estimated_value');
        $notes = trim(input('notes', ''));

        if (empty($company) && empty($contactName)) {
            flash('error', 'Société ou nom de contact obligatoire.');
            redirect('/crm');
        }

        $stmt = $db->prepare("INSERT INTO prospects (cabinet_id, company, name, email, phone, source, assigned_to, estimated_value, notes, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'nouveau', NOW())");
        $stmt->execute([
            $cabinetId, $company, $contactName, $email, $phone, $source,
            $assignedTo, $estimatedRevenue, $notes,
        ]);

        Audit::log('prospect_created', 'prospect', (int)$db->lastInsertId());
        flash('success', 'Prospect créé avec succès.');
        redirect('/crm');
    }

    public function update(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!userCan('crm', 'edit')) {
            flash('error', 'Permission refusée.');
            redirect('/crm');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('prospects', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/crm');
        }

        $company = trim(input('company', ''));
        $contactName = trim(input('name', ''));
        $email = trim(input('email', ''));
        $phone = trim(input('phone', ''));
        $source = trim(input('source', ''));
        $status = input('status', 'nouveau');
        $assignedTo = inputInt('assigned_to') ?: null;
        $estimatedRevenue = inputFloat('estimated_value');
        $notes = trim(input('notes', ''));

        $stmt = $db->prepare("UPDATE prospects SET company = ?, name = ?, email = ?, phone = ?, source = ?, status = ?, assigned_to = ?, estimated_value = ?, notes = ?, updated_at = NOW() WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([
            $company, $contactName, $email, $phone, $source, $status,
            $assignedTo, $estimatedRevenue, $notes, $id, $cabinetId,
        ]);

        Audit::log('prospect_updated', 'prospect', $id);
        flash('success', 'Prospect mis à jour.');
        redirect('/crm');
    }

    public function delete(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!userCan('crm', 'delete')) {
            flash('error', 'Permission refusée.');
            redirect('/crm');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('prospects', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/crm');
        }

        // Soft delete (cohérent avec deleted_at)
        $db->prepare("UPDATE prospects SET deleted_at = NOW() WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('prospect_deleted', 'prospect', $id);
        flash('success', 'Prospect supprimé.');
        redirect('/crm');
    }

    /**
     * Fiche prospect avec timeline.
     * GET /crm/show?id=X
     */
    public function show(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!userCan('crm', 'view')) {
            flash('error', 'Permission refusée.');
            redirect('/dashboard');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $stmt = $db->prepare("
            SELECT p.*, u.first_name AS assigned_first, u.last_name AS assigned_last
              FROM prospects p
              LEFT JOIN users u ON u.id = p.assigned_to
             WHERE p.id = ? AND p.cabinet_id = ? AND p.deleted_at IS NULL
        ");
        $stmt->execute([$id, $cabinetId]);
        $prospect = $stmt->fetch();
        if (!$prospect) {
            flash('error', 'Prospect introuvable.');
            redirect('/crm');
        }

        require_once APP_PATH . '/Helpers/CrmService.php';
        $timeline = CrmService::timeline($id, $cabinetId);
        $statuses = CrmService::STATUSES;

        // Users pour assignation
        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $pageTitle = 'Prospect : ' . ($prospect['company'] ?: $prospect['name']);
        ob_start();
        include APP_PATH . '/Views/crm/show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * AJAX : change status (drag-and-drop kanban).
     * POST /crm/status   (params: id, status)
     */
    public function changeStatus(): void
    {
        if (!Auth::check()) {
            jsonResponse(['success' => false, 'error' => 'Non authentifié'], 401);
        }
        if (!userCan('crm', 'edit')) {
            jsonResponse(['success' => false, 'error' => 'Permission refusée'], 403);
        }

        $cabinetId = currentCabinetId();
        $id = inputInt('id');
        $status = input('status', '');

        if (!Tenant::owns('prospects', $id)) {
            jsonResponse(['success' => false, 'error' => 'Accès refusé'], 403);
        }

        require_once APP_PATH . '/Helpers/CrmService.php';
        $ok = CrmService::changeStatus($id, $cabinetId, $status, Auth::id());
        if ($ok) {
            Audit::log('prospect_status_changed', 'prospect', $id);
            jsonResponse(['success' => true]);
        }
        jsonResponse(['success' => false, 'error' => 'Statut invalide'], 400);
    }

    /**
     * Ajoute une interaction (note, appel, email, RDV).
     * POST /crm/interaction/add
     */
    public function addInteraction(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!userCan('crm', 'edit')) {
            flash('error', 'Permission refusée.');
            redirect('/crm');
        }

        Csrf::validate();

        $cabinetId = currentCabinetId();
        $prospectId = inputInt('prospect_id');

        if (!Tenant::owns('prospects', $prospectId)) {
            flash('error', 'Accès refusé.');
            redirect('/crm');
        }

        require_once APP_PATH . '/Helpers/CrmService.php';
        CrmService::addInteraction([
            'cabinet_id' => $cabinetId,
            'prospect_id' => $prospectId,
            'user_id' => Auth::id(),
            'type' => input('type', 'note'),
            'direction' => input('direction', 'none'),
            'subject' => input('subject', ''),
            'content' => input('content', ''),
            'interaction_date' => input('interaction_date', '') ?: date('Y-m-d H:i:s'),
        ]);

        Audit::log('prospect_interaction_added', 'prospect', $prospectId);
        flash('success', 'Interaction enregistrée.');
        redirect('/crm/show?id=' . $prospectId);
    }

    /**
     * Conversion prospect → client.
     * POST /crm/convert
     */
    public function convert(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!userCan('crm', 'edit') || !userCan('clients', 'create')) {
            flash('error', 'Permission refusée.');
            redirect('/crm');
        }

        Csrf::validate();

        $cabinetId = currentCabinetId();
        $prospectId = inputInt('id');

        if (!Tenant::owns('prospects', $prospectId)) {
            flash('error', 'Accès refusé.');
            redirect('/crm');
        }

        require_once APP_PATH . '/Helpers/CrmService.php';
        $result = CrmService::convertToClient($prospectId, $cabinetId, ['user_id' => Auth::id()]);

        if ($result['success']) {
            Audit::log('prospect_converted', 'prospect', $prospectId, null, ['client_id' => $result['client_id']]);
            flash('success', '🎉 Prospect converti en client avec succès.');
            redirect('/clients/show?id=' . $result['client_id']);
        }

        flash('error', 'Erreur conversion : ' . ($result['error'] ?? 'inconnue'));
        redirect('/crm/show?id=' . $prospectId);
    }

    /**
     * AJAX : récupère la timeline d'un prospect (JSON).
     * GET /crm/timeline?id=X
     */
    public function timelineApi(): void
    {
        if (!Auth::check()) {
            jsonResponse(['success' => false], 401);
        }

        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('prospects', $id)) {
            jsonResponse(['success' => false], 403);
        }

        require_once APP_PATH . '/Helpers/CrmService.php';
        $timeline = CrmService::timeline($id, $cabinetId);
        jsonResponse(['success' => true, 'timeline' => $timeline]);
    }
}
