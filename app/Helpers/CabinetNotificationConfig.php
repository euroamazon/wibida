<?php
/**
 * CabExpert — Configuration notifications super admin par cabinet (Lot 5).
 *
 * Stockage : cabinets.notification_settings (JSON, créé au Lot 1).
 * Format :
 * {
 *   "channels": {
 *     "email":         "admin@aco.ma,billing@aco.ma",
 *     "slack_webhook": "https://hooks.slack.com/services/...",
 *     "in_app":        true
 *   },
 *   "triggers": {
 *     "quota_80":         true,
 *     "quota_100":        true,
 *     "trial_ending_7":   true,
 *     "subscription_ending_7": true,
 *     "payment_failed":   true,
 *     "errors_fatal":     true,
 *     "user_created":     false,
 *     "first_login_new_user": false
 *   }
 * }
 */

class CabinetNotificationConfig
{
    public static function defaults(): array
    {
        return [
            'channels' => [
                'email'         => '',
                'slack_webhook' => '',
                'in_app'        => true,
            ],
            'triggers' => [
                'quota_80'              => true,
                'quota_100'             => true,
                'trial_ending_7'        => true,
                'subscription_ending_7' => true,
                'payment_failed'        => true,
                'errors_fatal'          => true,
                'user_created'          => false,
                'first_login_new_user'  => false,
            ],
        ];
    }

    public static function triggerLabels(): array
    {
        return [
            'quota_80'              => ['label' => 'Quota dépassé à 80%',                'icon' => '🟡', 'desc' => 'Alerte préventive sur n\'importe quel quota (users, stockage, etc.)'],
            'quota_100'             => ['label' => 'Quota dépassé à 100%',               'icon' => '🔴', 'desc' => 'Quota effectivement atteint ou dépassé'],
            'trial_ending_7'        => ['label' => 'Période d\'essai expire dans 7j',    'icon' => '⏳', 'desc' => 'Pour relancer commercialement avant expiration'],
            'subscription_ending_7' => ['label' => 'Abonnement expire dans 7j',          'icon' => '⏳', 'desc' => 'Renouvellement à anticiper'],
            'payment_failed'        => ['label' => 'Paiement échoué',                    'icon' => '💳', 'desc' => 'Trigger manuel via /platform/cabinets/abonnement/mark-billed'],
            'errors_fatal'          => ['label' => 'Erreur fatale PHP détectée',         'icon' => '🚨', 'desc' => 'Notif immédiate dès que ErrorLogger capte un fatal'],
            'user_created'          => ['label' => 'Nouvel utilisateur créé',            'icon' => '👤', 'desc' => 'À chaque création de user dans le cabinet'],
            'first_login_new_user'  => ['label' => 'Premier login d\'un user',           'icon' => '🎉', 'desc' => 'Quand un user invité se connecte la 1ère fois'],
        ];
    }

    public static function load(int $cabinetId): array
    {
        $defaults = self::defaults();
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT notification_settings FROM cabinets WHERE id = ?");
            $stmt->execute([$cabinetId]);
            $json = $stmt->fetchColumn();
            if (!is_string($json) || $json === '') return $defaults;
            $arr = json_decode($json, true);
            if (!is_array($arr)) return $defaults;
            // Merge en profondeur avec défauts (si on ajoute des triggers plus tard, ils auront leur valeur par défaut)
            return [
                'channels' => array_merge($defaults['channels'], $arr['channels'] ?? []),
                'triggers' => array_merge($defaults['triggers'], $arr['triggers'] ?? []),
            ];
        } catch (\Throwable $e) {
            return $defaults;
        }
    }

    public static function save(int $cabinetId, array $config): bool
    {
        try {
            // Valider la structure
            $defaults = self::defaults();
            $clean = [
                'channels' => [
                    'email'         => (string)($config['channels']['email'] ?? ''),
                    'slack_webhook' => (string)($config['channels']['slack_webhook'] ?? ''),
                    'in_app'        => !empty($config['channels']['in_app']),
                ],
                'triggers' => [],
            ];
            foreach (array_keys($defaults['triggers']) as $key) {
                $clean['triggers'][$key] = !empty($config['triggers'][$key]);
            }

            // Filtrer les emails (split par virgule + trim + valider)
            $emails = array_map('trim', explode(',', $clean['channels']['email']));
            $emails = array_filter($emails, fn($e) => $e === '' || filter_var($e, FILTER_VALIDATE_EMAIL));
            $clean['channels']['email'] = implode(',', array_filter($emails));

            $db = Database::getInstance();
            $db->prepare("UPDATE cabinets SET notification_settings = ?, updated_at = NOW() WHERE id = ?")
                ->execute([json_encode($clean, JSON_UNESCAPED_UNICODE), $cabinetId]);
            return true;
        } catch (\Throwable $e) {
            error_log('[CabinetNotificationConfig] save failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Vérifie si un trigger est actif pour ce cabinet.
     */
    public static function isEnabled(int $cabinetId, string $trigger): bool
    {
        $config = self::load($cabinetId);
        return !empty($config['triggers'][$trigger]);
    }

    /**
     * Envoie une notification via tous les canaux configurés.
     * Utilisable depuis n'importe où dans le code (cron, controllers, etc.).
     */
    public static function dispatch(int $cabinetId, string $trigger, string $title, string $body, ?string $link = null): void
    {
        if (!self::isEnabled($cabinetId, $trigger)) return;

        $config = self::load($cabinetId);

        // 1. In-app : notif super admins
        if (!empty($config['channels']['in_app']) && class_exists('Notification')) {
            try {
                $db = Database::getInstance();
                $admins = $db->query("SELECT id FROM users WHERE is_super_admin = 1 AND status = 'active' AND deleted_at IS NULL")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($admins as $aid) {
                    Notification::create([
                        'user_id'    => (int)$aid,
                        'cabinet_id' => null,
                        'type'       => 'info',
                        'title'      => $title,
                        'message'    => $body,
                        'link'       => $link,
                    ]);
                }
            } catch (\Throwable $e) {}
        }

        // 2. Email
        $emailList = trim((string)($config['channels']['email'] ?? ''));
        if ($emailList !== '' && class_exists('Mailer')) {
            $emails = array_filter(array_map('trim', explode(',', $emailList)));
            foreach ($emails as $email) {
                try {
                    Mailer::send($email, $title, "<p>{$body}</p>" . ($link ? "<p><a href=\"https://app.wibida.com{$link}\">Ouvrir dans CabExpert</a></p>" : ''));
                } catch (\Throwable $e) {}
            }
        }

        // 3. Slack webhook
        $webhook = trim((string)($config['channels']['slack_webhook'] ?? ''));
        if ($webhook !== '' && filter_var($webhook, FILTER_VALIDATE_URL)) {
            self::postToSlack($webhook, $title, $body, $link);
        }
    }

    private static function postToSlack(string $webhook, string $title, string $body, ?string $link): void
    {
        $payload = [
            'text' => "*{$title}*\n{$body}" . ($link ? "\n<https://app.wibida.com{$link}|Ouvrir>" : ''),
        ];
        $ch = curl_init($webhook);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
}
