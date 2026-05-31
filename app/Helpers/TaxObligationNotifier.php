<?php
/**
 * CabExpert — Notifications obligations fiscales (Lot 4).
 *
 * Trigger 3 types de notifications :
 *  - J-7 : alerte 7 jours avant l'échéance
 *  - J-1 : rappel la veille
 *  - LATE : alerte le lendemain de l'échéance dépassée
 *
 * Marque les flags `notification_sent_7d/1d/late` pour éviter les doublons.
 */

class TaxObligationNotifier
{
    /**
     * Envoie toutes les notifications dues.
     */
    public static function dispatchAll(): array
    {
        $stats = ['sent_7d' => 0, 'sent_1d' => 0, 'sent_late' => 0, 'errors' => 0];

        $stats['sent_7d']   += self::dispatchByWindow('7d');
        $stats['sent_1d']   += self::dispatchByWindow('1d');
        $stats['sent_late'] += self::dispatchByWindow('late');

        return $stats;
    }

    /**
     * Dispatch les notifs pour un type donné.
     */
    private static function dispatchByWindow(string $window): int
    {
        $db = Database::getInstance();

        // Cibles selon la fenêtre
        if ($window === '7d') {
            $sql = "
                SELECT i.*, c.name AS obligation_name, c.code AS obligation_code, c.icon, c.default_lead_days,
                       cto.lead_days AS custom_lead_days,
                       cl.name AS client_name,
                       cab.name AS cabinet_name, cab.id AS cab_id
                  FROM tax_obligation_instances i
                  INNER JOIN tax_obligations_catalog c ON c.id = i.obligation_id
                  INNER JOIN clients cl ON cl.id = i.client_id
                  INNER JOIN cabinets cab ON cab.id = i.cabinet_id
                  LEFT JOIN client_tax_obligations cto ON cto.id = i.client_obligation_id
                 WHERE i.notification_sent_7d = 0
                   AND i.status IN ('pending','in_progress')
                   AND i.due_date = DATE_ADD(CURDATE(), INTERVAL COALESCE(cto.lead_days, c.default_lead_days, 7) DAY)
                 LIMIT 500
            ";
            $flag = 'notification_sent_7d';
            $type = '7d';
        }
        elseif ($window === '1d') {
            $sql = "
                SELECT i.*, c.name AS obligation_name, c.code AS obligation_code, c.icon,
                       cl.name AS client_name,
                       cab.name AS cabinet_name, cab.id AS cab_id
                  FROM tax_obligation_instances i
                  INNER JOIN tax_obligations_catalog c ON c.id = i.obligation_id
                  INNER JOIN clients cl ON cl.id = i.client_id
                  INNER JOIN cabinets cab ON cab.id = i.cabinet_id
                 WHERE i.notification_sent_1d = 0
                   AND i.status IN ('pending','in_progress')
                   AND i.due_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                 LIMIT 500
            ";
            $flag = 'notification_sent_1d';
            $type = '1d';
        }
        else { // late
            $sql = "
                SELECT i.*, c.name AS obligation_name, c.code AS obligation_code, c.icon,
                       cl.name AS client_name,
                       cab.name AS cabinet_name, cab.id AS cab_id
                  FROM tax_obligation_instances i
                  INNER JOIN tax_obligations_catalog c ON c.id = i.obligation_id
                  INNER JOIN clients cl ON cl.id = i.client_id
                  INNER JOIN cabinets cab ON cab.id = i.cabinet_id
                 WHERE i.notification_sent_late = 0
                   AND i.status = 'late'
                   AND i.due_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
                 LIMIT 500
            ";
            $flag = 'notification_sent_late';
            $type = 'late';
        }

        try {
            $instances = $db->query($sql)->fetchAll() ?: [];
        } catch (\Throwable $e) { return 0; }

        $count = 0;
        foreach ($instances as $i) {
            if (self::sendForInstance($i, $type)) {
                // Marquer le flag
                try {
                    $stmt = $db->prepare("UPDATE tax_obligation_instances SET $flag = 1 WHERE id = ?");
                    $stmt->execute([(int)$i['id']]);
                    $count++;
                } catch (\Throwable $e) {}
            }
        }
        return $count;
    }

    /**
     * Envoie les notifications pour une instance (in-app + email).
     */
    private static function sendForInstance(array $instance, string $type): bool
    {
        $cabinetId = (int)$instance['cabinet_id'];
        $clientName = (string)$instance['client_name'];
        $oblName = (string)$instance['obligation_name'];
        $period = (string)$instance['period_label'];
        $dueDate = (string)$instance['due_date'];
        $icon = (string)($instance['icon'] ?? '📋');

        // Composer messages selon type
        if ($type === '7d') {
            $title = "🔔 Échéance dans 7 jours : {$oblName}";
            $msg = "Le client {$clientName} a une échéance {$oblName} ({$period}) le " . date('d/m/Y', strtotime($dueDate)) . ".";
            $level = 'info';
        } elseif ($type === '1d') {
            $title = "⏰ Échéance demain : {$oblName}";
            $msg = "RAPPEL : Échéance {$oblName} pour {$clientName} demain (" . date('d/m/Y', strtotime($dueDate)) . ").";
            $level = 'warning';
        } else {
            $title = "🚨 EN RETARD : {$oblName}";
            $msg = "L'échéance {$oblName} ({$period}) pour {$clientName} était hier (" . date('d/m/Y', strtotime($dueDate)) . "). Action immédiate requise.";
            $level = 'error';
        }

        // Destinataires : assigné en priorité, sinon les admins du cabinet
        $recipients = self::getRecipients($cabinetId, $instance['assigned_to'] ?? null);

        $link = "/fiscal/list?status[]=pending&status[]=in_progress&status[]=late&client_id=" . (int)$instance['client_id'];

        // In-app notifications
        foreach ($recipients as $userId) {
            self::createInAppNotification($cabinetId, (int)$userId, $title, $msg, $level, $link);
        }

        // Email aux destinataires (best effort, ignoré si Mailer pas dispo)
        if (class_exists('Mailer') && function_exists('emailEnabled') ? emailEnabled() : true) {
            self::sendEmails($recipients, $title, $msg, $instance, $type);
        }

        return true;
    }

    /**
     * Liste des user_id à notifier pour un cabinet.
     */
    private static function getRecipients(int $cabinetId, $assignedTo = null): array
    {
        $db = Database::getInstance();
        $ids = [];

        // 1) Assigné en priorité
        if ($assignedTo) {
            $ids[] = (int)$assignedTo;
        }

        // 2) Admins cabinet
        try {
            $stmt = $db->prepare("
                SELECT u.id
                  FROM users u
                  INNER JOIN roles r ON r.id = u.role_id
                 WHERE u.cabinet_id = ?
                   AND u.status = 'active'
                   AND u.deleted_at IS NULL
                   AND r.name = 'cabinet_admin'
            ");
            $stmt->execute([$cabinetId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $uid) {
                $ids[] = (int)$uid;
            }
        } catch (\Throwable $e) {}

        return array_values(array_unique($ids));
    }

    /**
     * Crée une notification in-app dans la table notifications.
     */
    private static function createInAppNotification(int $cabinetId, int $userId, string $title, string $msg, string $type, string $link): void
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                INSERT INTO notifications
                    (cabinet_id, user_id, type, title, message, link, is_read, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 0, NOW())
            ");
            $stmt->execute([$cabinetId, $userId, $type, $title, $msg, $link]);
        } catch (\Throwable $e) {
            error_log('Notification create error: ' . $e->getMessage());
        }
    }

    /**
     * Envoi email aux destinataires.
     */
    private static function sendEmails(array $userIds, string $subject, string $message, array $instance, string $type): void
    {
        if (empty($userIds)) return;
        if (!class_exists('Mailer')) return;

        $db = Database::getInstance();
        try {
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            $stmt = $db->prepare("SELECT id, email, first_name, last_name FROM users WHERE id IN ($placeholders) AND email IS NOT NULL");
            $stmt->execute($userIds);
            $users = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return; }

        $color = $type === 'late' ? '#dc2626' : ($type === '1d' ? '#f59e0b' : '#1e3a8a');

        foreach ($users as $u) {
            $body = self::buildEmailBody($u, $message, $instance, $type, $color);
            try {
                Mailer::send([
                    'to'      => $u['email'],
                    'subject' => $subject,
                    'html'    => $body,
                ]);
            } catch (\Throwable $e) {
                error_log('Mailer error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Compose le corps HTML de l'email.
     */
    private static function buildEmailBody(array $user, string $message, array $instance, string $type, string $color): string
    {
        $firstName = htmlspecialchars((string)($user['first_name'] ?? ''));
        $clientName = htmlspecialchars((string)$instance['client_name']);
        $oblName = htmlspecialchars((string)$instance['obligation_name']);
        $period = htmlspecialchars((string)$instance['period_label']);
        $dueDate = date('d/m/Y', strtotime($instance['due_date']));
        $cabinetSlug = '';

        // Récupérer slug pour lien
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT slug FROM cabinets WHERE id = ?");
            $stmt->execute([(int)$instance['cabinet_id']]);
            $cabinetSlug = (string)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        $domain = class_exists('Tenant') ? Tenant::mainDomain() : 'app.wibida.com';
        $link = "https://{$cabinetSlug}.{$domain}/fiscal/list?client_id=" . (int)$instance['client_id'];

        $typeLabel = $type === 'late' ? 'EN RETARD' : ($type === '1d' ? 'Échéance demain' : 'Échéance dans 7 jours');

        return <<<HTML
<!DOCTYPE html>
<html><body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f8fafc; padding: 24px;">
<div style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 14px rgba(0,0,0,.08);">
    <div style="background: linear-gradient(135deg, {$color} 0%, {$color}dd 100%); color: #fff; padding: 22px 28px;">
        <h1 style="margin: 0; font-size: 1.4rem;">🗓️ Obligations fiscales</h1>
        <div style="font-size: .9rem; opacity: .9; margin-top: 4px;">{$typeLabel}</div>
    </div>
    <div style="padding: 22px 28px;">
        <p style="margin: 0 0 16px;">Bonjour {$firstName},</p>
        <p style="margin: 0 0 18px;">{$message}</p>
        <div style="background: #f8fafc; border-left: 4px solid {$color}; padding: 14px 16px; border-radius: 6px; margin-bottom: 18px;">
            <div style="font-weight: 700; color: #0f1c4f; margin-bottom: 4px;">{$oblName}</div>
            <div style="font-size: .9rem; color: #475569;">Client : <strong>{$clientName}</strong></div>
            <div style="font-size: .9rem; color: #475569;">Période : {$period}</div>
            <div style="font-size: .9rem; color: #475569;">Échéance : <strong style="color: {$color};">{$dueDate}</strong></div>
        </div>
        <p style="text-align: center; margin: 24px 0;">
            <a href="{$link}" style="display: inline-block; background: {$color}; color: #fff; padding: 11px 22px; text-decoration: none; border-radius: 7px; font-weight: 600;">📋 Voir dans CabExpert</a>
        </p>
        <p style="font-size: .82rem; color: #94a3b8; margin-top: 22px; padding-top: 14px; border-top: 1px solid #e2e8f0;">
            Cet email est envoyé automatiquement par CabExpert. Pour gérer tes préférences, va dans tes paramètres.
        </p>
    </div>
</div>
</body></html>
HTML;
    }
}
