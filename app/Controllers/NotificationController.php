<?php

class NotificationController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        // Filtres
        $search = trim(input('search', ''));
        $filter = input('filter', 'all'); // all | unread | read

        // Construire la requête
        $where = ['cabinet_id = ?', 'user_id = ?'];
        $params = [$cabinetId, $userId];

        if ($filter === 'unread') {
            $where[] = 'is_read = 0';
        } elseif ($filter === 'read') {
            $where[] = 'is_read = 1';
        }

        if ($search !== '') {
            $where[] = '(title LIKE ? OR message LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM notifications WHERE $whereSql";
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);

        $sql = "SELECT * FROM notifications WHERE $whereSql ORDER BY created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $notifications = $stmt->fetchAll();

        // Unread count (toujours global, indépendant des filtres)
        $stmtUnread = $db->prepare("SELECT COUNT(*) FROM notifications WHERE cabinet_id = ? AND user_id = ? AND is_read = 0");
        $stmtUnread->execute([$cabinetId, $userId]);
        $unreadCount = $stmtUnread->fetchColumn();

        $pageTitle = 'Notifications';
        ob_start();
        include APP_PATH . '/Views/notifications/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function markRead(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $id = inputInt('id');

        $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND cabinet_id = ? AND user_id = ?")
            ->execute([$id, $cabinetId, $userId]);

        if (isAjax()) {
            jsonResponse(['success' => true]);
        }

        flash('success', 'Notification marquée comme lue.');
        redirect('/notifications');
    }

    public function markAllRead(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $db->prepare("UPDATE notifications SET is_read = 1 WHERE cabinet_id = ? AND user_id = ? AND is_read = 0")
            ->execute([$cabinetId, $userId]);

        if (isAjax()) {
            jsonResponse(['success' => true]);
        }

        flash('success', 'Toutes les notifications marquées comme lues.');
        redirect('/notifications');
    }

    public function unreadCount(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE cabinet_id = ? AND user_id = ? AND is_read = 0");
        $stmt->execute([$cabinetId, $userId]);
        $count = $stmt->fetchColumn();

        jsonResponse(['count' => (int)$count]);
    }

    /**
     * Endpoint AJAX : retourne les 10 dernières notifications pour le dropdown.
     * GET /notifications/latest
     */
    public function latest(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $stmt = $db->prepare("
            SELECT id, type, title, message, link, is_read, created_at,
                   TIMESTAMPDIFF(MINUTE, created_at, NOW()) AS minutes_ago
              FROM notifications
             WHERE cabinet_id = ? AND user_id = ?
          ORDER BY is_read ASC, created_at DESC
             LIMIT 10
        ");
        $stmt->execute([$cabinetId, $userId]);
        $notifs = $stmt->fetchAll();

        // Compter les non lues
        $stmtUnread = $db->prepare("SELECT COUNT(*) FROM notifications WHERE cabinet_id = ? AND user_id = ? AND is_read = 0");
        $stmtUnread->execute([$cabinetId, $userId]);
        $unreadCount = (int)$stmtUnread->fetchColumn();

        // Formater le "il y a X" selon les minutes
        foreach ($notifs as &$n) {
            $mins = (int)$n['minutes_ago'];
            if ($mins < 1)        $n['ago'] = 'À l\'instant';
            elseif ($mins < 60)   $n['ago'] = "il y a {$mins} min";
            elseif ($mins < 1440) $n['ago'] = 'il y a ' . round($mins / 60) . ' h';
            elseif ($mins < 10080) $n['ago'] = 'il y a ' . round($mins / 1440) . ' j';
            else                  $n['ago'] = date('d/m/Y', strtotime($n['created_at']));
        }
        unset($n);

        jsonResponse([
            'notifications' => $notifs,
            'unread_count' => $unreadCount,
        ]);
    }
}
