<?php
/**
 * CabExpert Platform v4 - Notification Helper
 *
 * NB : la classe est désormais "Notification" (renommée depuis NotificationHelper).
 * Un alias backward-compat est défini en bas du fichier pour que d'éventuels
 * appels résiduels NotificationHelper::xxx() continuent à fonctionner.
 *
 * La méthode create() accepte deux signatures (rétrocompat) :
 *   1. Notification::create([                       — style array associatif
 *          'user_id'    => 12,
 *          'title'      => '...',
 *          'type'       => 'info',
 *          'message'    => '...',
 *          'link'       => '/...',
 *          'cabinet_id' => 4,                       (optionnel)
 *      ]);
 *   2. Notification::create(12, 'Titre', 'info', 'Message', '/lien', $cabinetId);
 */

class Notification
{
    /**
     * Crée une notification.
     *
     * @param int|array  $userIdOrPayload  user_id (style positionnel) OU array associatif
     * @param string|null $title
     * @param string     $type             info|success|warning|danger
     * @param string|null $message
     * @param string|null $link
     * @param int|null   $cabinetId
     */
    public static function create(
        $userIdOrPayload,
        ?string $title = null,
        string $type = 'info',
        ?string $message = null,
        ?string $link = null,
        ?int $cabinetId = null
    ): void {
        // ---- Style 1 : array associatif ----
        if (is_array($userIdOrPayload)) {
            $p          = $userIdOrPayload;
            $userId     = (int)($p['user_id']    ?? 0);
            $title      = (string)($p['title']   ?? '');
            $type       = (string)($p['type']    ?? 'info');
            $message    = $p['message']          ?? null;
            $link       = $p['link']             ?? null;
            $cabinetId  = isset($p['cabinet_id']) ? (int)$p['cabinet_id'] : null;
        } else {
            // ---- Style 2 : positionnel (rétrocompat) ----
            $userId = (int)$userIdOrPayload;
            $title  = (string)($title ?? '');
        }

        if ($userId <= 0 || $title === '') {
            error_log('[Notification] paramètres invalides : user_id=' . (int)$userId . ', title="' . $title . '"');
            return;
        }

        // Normaliser le type sur l'enum DB
        $allowedTypes = ['info', 'success', 'warning', 'danger'];
        $dbType = in_array($type, $allowedTypes, true) ? $type : 'info';
        // Garder le type "métier" original dans data si différent
        $dataJson = null;
        if ($dbType !== $type) {
            $dataJson = json_encode(['original_type' => $type], JSON_UNESCAPED_UNICODE);
        }

        try {
            $db = Database::getInstance();
            $finalCabinetId = $cabinetId ?? currentCabinetId();

            // Détection colonne 'data' (peut ne pas exister sur très vieilles installations)
            static $hasDataCol = null;
            if ($hasDataCol === null) {
                try {
                    $cols = $db->query("SHOW COLUMNS FROM notifications")->fetchAll(PDO::FETCH_COLUMN);
                    $hasDataCol = in_array('data', $cols, true);
                } catch (Throwable $e) {
                    $hasDataCol = false;
                }
            }

            if ($hasDataCol) {
                $stmt = $db->prepare("INSERT INTO notifications (cabinet_id, user_id, type, title, message, link, data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$finalCabinetId, $userId, $dbType, $title, $message, $link, $dataJson]);
            } else {
                $stmt = $db->prepare("INSERT INTO notifications (cabinet_id, user_id, type, title, message, link, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$finalCabinetId, $userId, $dbType, $title, $message, $link]);
            }
        } catch (\Throwable $e) {
            error_log('[Notification] insert error: ' . $e->getMessage());
        }
    }

    /**
     * Notifier tous les utilisateurs d'un rôle dans le cabinet courant.
     */
    public static function notifyRole(string $roleName, string $title, string $type = 'info', ?string $message = null, ?string $link = null): void
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return;

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT u.id FROM users u JOIN roles r ON u.role_id = r.id WHERE u.cabinet_id = ? AND r.name = ? AND u.status = 'active' AND u.deleted_at IS NULL");
            $stmt->execute([$cabinetId, $roleName]);
            $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (\Throwable $e) {
            error_log('[Notification] notifyRole query failed: ' . $e->getMessage());
            return;
        }

        foreach ($users as $userId) {
            self::create((int)$userId, $title, $type, $message, $link, $cabinetId);
        }
    }

    /**
     * Compteur des notifications non lues pour l'utilisateur courant (ou un user_id donné).
     */
    public static function unreadCount(?int $userId = null): int
    {
        $userId = $userId ?? Auth::id();
        if (!$userId) return 0;

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$userId]);
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            error_log('[Notification] unreadCount failed: ' . $e->getMessage());
            return 0;
        }
    }
}

// Backward-compat : ancien nom NotificationHelper utilisé dans des codes plus anciens.
if (!class_exists('NotificationHelper', false)) {
    class_alias('Notification', 'NotificationHelper');
}
