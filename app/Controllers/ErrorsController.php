<?php
/**
 * ErrorsController — Admin pour consulter et gérer les erreurs runtime.
 *
 * Routes :
 *   GET  /platform/errors              → Liste avec filtres
 *   GET  /platform/errors/show?id=X    → Détail d'une erreur
 *   POST /platform/errors/seen         → Marquer vue (un id)
 *   POST /platform/errors/resolve      → Marquer résolue (avec note)
 *   POST /platform/errors/bulk-seen    → Marquer tout vu
 *   POST /platform/errors/purge        → Supprimer les erreurs anciennes
 *   POST /platform/errors/settings     → Sauvegarder réglages
 */
class ErrorsController
{
    private function requireSuperAdmin(): void
    {
        if (!Auth::isSuperAdmin()) {
            redirect('/platform/login');
        }
    }

    public function index(): void
    {
        $this->requireSuperAdmin();

        $db = Database::getInstance();

        // Filtres
        $level     = trim(input('level', ''));
        $resolved  = trim(input('resolved', 'unresolved')); // unresolved | all | resolved
        $search    = trim(input('search', ''));
        $cabinetId = inputInt('cabinet_id', 0);

        // Requête
        $sql = "SELECT el.*,
                u.first_name, u.last_name, u.email AS user_email,
                c.name AS cabinet_name
            FROM error_logs el
            LEFT JOIN users u ON el.user_id = u.id
            LEFT JOIN cabinets c ON el.cabinet_id = c.id
            WHERE 1=1";
        $params = [];

        if ($level !== '') {
            $sql .= " AND el.level = ?";
            $params[] = $level;
        }
        if ($resolved === 'unresolved') {
            $sql .= " AND el.resolved_at IS NULL";
        } elseif ($resolved === 'resolved') {
            $sql .= " AND el.resolved_at IS NOT NULL";
        }
        if ($search !== '') {
            $sql .= " AND (el.message LIKE ? OR el.url LIKE ? OR el.file LIKE ?)";
            $like = "%$search%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($cabinetId > 0) {
            $sql .= " AND el.cabinet_id = ?";
            $params[] = $cabinetId;
        }

        // Construire la query de count avec la même clause WHERE
        $countSql = "SELECT COUNT(*) FROM error_logs el
            LEFT JOIN users u ON el.user_id = u.id
            LEFT JOIN cabinets c ON el.cabinet_id = c.id
            WHERE 1=1";
        if ($level !== '') {
            $countSql .= " AND el.level = ?";
        }
        if ($resolved === 'unresolved') {
            $countSql .= " AND el.resolved_at IS NULL";
        } elseif ($resolved === 'resolved') {
            $countSql .= " AND el.resolved_at IS NOT NULL";
        }
        if ($search !== '') {
            $countSql .= " AND (el.message LIKE ? OR el.url LIKE ? OR el.file LIKE ?)";
        }
        if ($cabinetId > 0) {
            $countSql .= " AND el.cabinet_id = ?";
        }
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $perPage = 50;
        $page = max(1, inputInt('page', 1));
        $offset = ($page - 1) * $perPage;

        $sql .= " ORDER BY el.created_at DESC LIMIT $perPage OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $errors = $stmt->fetchAll();

        // Statistiques rapides
        $statsSql = "SELECT
            COUNT(*) as total,
            SUM(CASE WHEN resolved_at IS NULL THEN 1 ELSE 0 END) as unresolved,
            SUM(CASE WHEN level IN ('error','fatal','exception','critical') AND resolved_at IS NULL THEN 1 ELSE 0 END) as critical_unresolved,
            SUM(CASE WHEN created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END) as last_24h,
            SUM(CASE WHEN created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN 1 ELSE 0 END) as last_1h
            FROM error_logs";
        $stats = $db->query($statsSql)->fetch() ?: [];

        // Distribution par niveau
        $byLevelSql = "SELECT level, COUNT(*) as cnt FROM error_logs
            WHERE resolved_at IS NULL GROUP BY level ORDER BY FIELD(level, 'critical','fatal','exception','error','warning','deprecated','notice')";
        $byLevel = $db->query($byLevelSql)->fetchAll();

        // Cabinets pour filtre
        $cabinets = $db->query("SELECT id, name FROM cabinets WHERE deleted_at IS NULL ORDER BY name")->fetchAll();

        $totalPages = (int)ceil($total / $perPage);

        $pageTitle = 'Journal d\'erreurs';
        $tab = 'errors';
        $currentUri = '/platform/errors';
        ob_start();
        include APP_PATH . '/Views/platform/errors/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    public function show(): void
    {
        $this->requireSuperAdmin();
        $id = inputInt('id', 0);
        if (!$id) {
            flash('error', 'ID invalide.');
            redirect('/platform/errors');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT el.*,
            u.first_name, u.last_name, u.email AS user_email,
            c.name AS cabinet_name,
            sb.first_name AS seen_first_name, sb.last_name AS seen_last_name,
            rb.first_name AS resolved_first_name, rb.last_name AS resolved_last_name
            FROM error_logs el
            LEFT JOIN users u ON el.user_id = u.id
            LEFT JOIN cabinets c ON el.cabinet_id = c.id
            LEFT JOIN users sb ON el.seen_by = sb.id
            LEFT JOIN users rb ON el.resolved_by = rb.id
            WHERE el.id = ?");
        $stmt->execute([$id]);
        $error = $stmt->fetch();
        if (!$error) {
            flash('error', 'Erreur introuvable.');
            redirect('/platform/errors');
        }

        // Marquer comme vue auto (premier accès)
        if (empty($error['seen_at'])) {
            $stmtSeen = $db->prepare("UPDATE error_logs SET seen_at = NOW(), seen_by = ? WHERE id = ?");
            $stmtSeen->execute([Auth::id(), $id]);
        }

        // Erreurs similaires (même message)
        $stmtSim = $db->prepare("SELECT id, level, created_at, url FROM error_logs
            WHERE message = ? AND id != ? ORDER BY created_at DESC LIMIT 20");
        $stmtSim->execute([$error['message'], $id]);
        $similar = $stmtSim->fetchAll();

        $pageTitle = 'Détail erreur #' . $id;
        $tab = 'errors';
        $currentUri = '/platform/errors';
        ob_start();
        include APP_PATH . '/Views/platform/errors/show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    public function resolve(): void
    {
        $this->requireSuperAdmin();
        Csrf::validate();
        $id = inputInt('id', 0);
        $note = trim(input('notes', ''));

        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE error_logs SET resolved_at = NOW(), resolved_by = ?, notes = ? WHERE id = ?");
        $stmt->execute([Auth::id(), $note, $id]);

        flash('success', '✅ Erreur marquée comme résolue.');
        redirect('/platform/errors');
    }

    public function bulkSeen(): void
    {
        $this->requireSuperAdmin();
        Csrf::validate();

        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE error_logs SET seen_at = NOW(), seen_by = ? WHERE seen_at IS NULL");
        $stmt->execute([Auth::id()]);

        flash('success', '✅ ' . $stmt->rowCount() . ' erreurs marquées comme vues.');
        redirect('/platform/errors');
    }

    public function purge(): void
    {
        $this->requireSuperAdmin();
        Csrf::validate();

        $days = inputInt('days', 30);
        if ($days < 1) $days = 30;

        $db = Database::getInstance();
        $stmt = $db->prepare("DELETE FROM error_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY) AND resolved_at IS NOT NULL");
        $stmt->execute([$days]);

        flash('success', '🗑️ ' . $stmt->rowCount() . ' erreurs anciennes purgées (résolues > ' . $days . ' jours).');
        redirect('/platform/errors');
    }

    public function saveSettings(): void
    {
        $this->requireSuperAdmin();
        Csrf::validate();

        $logLevel  = input('log_level', 'all');
        if (!in_array($logLevel, ['all', 'critical', 'off'], true)) $logLevel = 'all';

        $emailEnabled = input('email_alerts_enabled') === '1' ? '1' : '0';
        $emailRecipient = trim(input('email_alert_recipient', ''));
        $throttle = max(1, inputInt('email_alert_throttle_minutes', 15));
        $purgeDays = max(1, inputInt('auto_purge_days', 30));

        $db = Database::getInstance();
        $upsert = $db->prepare("INSERT INTO settings (cabinet_id, `group`, setting_key, setting_value, type)
            VALUES (0, 'errors', ?, ?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

        $upsert->execute(['log_level', $logLevel, 'string']);
        $upsert->execute(['email_alerts_enabled', $emailEnabled, 'bool']);
        $upsert->execute(['email_alert_recipient', $emailRecipient, 'string']);
        $upsert->execute(['email_alert_throttle_minutes', (string)$throttle, 'int']);
        $upsert->execute(['auto_purge_days', (string)$purgeDays, 'int']);

        flash('success', '✅ Paramètres enregistrés.');
        redirect('/platform/errors');
    }

    public function testError(): void
    {
        $this->requireSuperAdmin();
        Csrf::validate();

        // Déclencher une erreur volontaire pour tester la chaîne
        $type = input('type', 'warning');
        switch ($type) {
            case 'notice':
                $arr = [];
                $foo = $arr['undefined_key']; // E_NOTICE / E_WARNING selon PHP
                break;
            case 'warning':
                trigger_error('Test warning ErrorLogger', E_USER_WARNING);
                break;
            case 'deprecated':
                trigger_error('Test deprecated ErrorLogger', E_USER_DEPRECATED);
                break;
            case 'error':
                trigger_error('Test ERROR (critique - email envoyé)', E_USER_ERROR);
                break;
            case 'exception':
                throw new RuntimeException('Test exception non catch — ErrorLogger');
                break;
            case 'manual':
                ErrorLogger::critical('Test manuel critical', ['test_key' => 'test_value']);
                flash('success', 'Erreur "critical" manuelle loggée.');
                redirect('/platform/errors');
                break;
        }

        flash('success', 'Erreur test ' . $type . ' déclenchée. Vérifiez la liste.');
        redirect('/platform/errors');
    }
}
