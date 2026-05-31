<?php
/**
 * CabExpert — AuditViewerController
 *
 * Page de consultation des audit_logs côté cabinet.
 * Accessible aux cabinet_admin uniquement.
 */
class AuditViewerController
{
    /**
     * GET /parametrage/audit
     */
    public function index(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!Auth::isCabinetAdmin() && !Auth::isSuperAdmin()) {
            flash('error', 'Accès réservé aux administrateurs.');
            redirect('/dashboard');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Filtres
        $filterAction = input('action', '');
        $filterUser = inputInt('user_id') ?: null;
        $filterEntity = input('entity_type', '');
        $filterDays = inputInt('days', 30);
        $filterDays = max(1, min(365, $filterDays));

        $where = "al.cabinet_id = ? AND al.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)";
        $params = [$cabinetId, $filterDays];

        if ($filterAction) {
            $where .= " AND al.action LIKE ?";
            $params[] = '%' . $filterAction . '%';
        }
        if ($filterUser) {
            $where .= " AND al.user_id = ?";
            $params[] = $filterUser;
        }
        if ($filterEntity) {
            $where .= " AND al.entity_type = ?";
            $params[] = $filterEntity;
        }

        // Total pour pagination
        $countStmt = $db->prepare("SELECT COUNT(*) FROM audit_logs al WHERE $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $pagination = new Pagination($total);

        $stmt = $db->prepare("
            SELECT al.*, u.first_name, u.last_name, u.avatar
              FROM audit_logs al
              LEFT JOIN users u ON u.id = al.user_id
             WHERE $where
          ORDER BY al.created_at DESC
             LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}
        ");
        $stmt->execute($params);
        $logs = $stmt->fetchAll();

        // Stats top actions
        $stmt = $db->prepare("
            SELECT action, COUNT(*) AS nb
              FROM audit_logs
             WHERE cabinet_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
          GROUP BY action
          ORDER BY nb DESC
             LIMIT 5
        ");
        $stmt->execute([$cabinetId, $filterDays]);
        $topActions = $stmt->fetchAll();

        // Users du cabinet pour filtre
        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $usersList = $stmt->fetchAll();

        // Entity types distincts
        $stmt = $db->prepare("SELECT DISTINCT entity_type FROM audit_logs WHERE cabinet_id = ? AND entity_type IS NOT NULL ORDER BY entity_type");
        $stmt->execute([$cabinetId]);
        $entityTypes = array_filter($stmt->fetchAll(PDO::FETCH_COLUMN));

        $pageTitle = 'Journal d\'audit';
        ob_start();
        include APP_PATH . '/Views/parametrage/audit/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Détails d'une entrée audit (modal AJAX).
     * GET /parametrage/audit/show?id=X
     */
    public function show(): void
    {
        if (!Auth::check()) jsonResponse(['success' => false], 401);
        if (!Auth::isCabinetAdmin() && !Auth::isSuperAdmin()) {
            jsonResponse(['success' => false, 'error' => 'Accès refusé'], 403);
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $stmt = $db->prepare("
            SELECT al.*, u.first_name, u.last_name
              FROM audit_logs al
              LEFT JOIN users u ON u.id = al.user_id
             WHERE al.id = ? AND al.cabinet_id = ?
        ");
        $stmt->execute([$id, $cabinetId]);
        $log = $stmt->fetch();

        if (!$log) {
            jsonResponse(['success' => false, 'error' => 'Introuvable'], 404);
        }

        // Décoder old_values / new_values si JSON
        $log['old_values_decoded'] = json_decode($log['old_values'] ?? 'null', true);
        $log['new_values_decoded'] = json_decode($log['new_values'] ?? 'null', true);
        $log['author_name'] = trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? ''));

        jsonResponse(['success' => true, 'log' => $log]);
    }
}
