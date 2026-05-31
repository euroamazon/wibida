<?php
/**
 * CabExpert — Détection et envoi des alertes de rentabilité.
 *
 * Workflow :
 *   1. checkAndNotifyDaily(cabinetId)  → check quotidien : nouveaux passages en zone critique
 *   2. checkAndNotifyWeekly(cabinetId) → récapitulatif hebdo (lundi)
 *   3. wasRecentlyNotified()           → anti-spam (7 jours par défaut pour quotidien)
 *
 * Types de notifications :
 *   - critical          : marge < seuil_critical (défaut 0%)
 *   - warning           : marge < seuil_warning (défaut 10%)
 *   - objectif_retard   : projection objectif < seuil_objectif (défaut 70%)
 *   - weekly_recap      : récap complet (envoyé une fois/semaine)
 */
class RentabiliteAlerts
{
    /** Anti-spam : ne pas re-notifier le même client/type avant N jours */
    const DEDUP_DAYS = 7;

    /** Période d'analyse pour le calcul des marges (en mois) */
    const ANALYSIS_MONTHS = 6;

    // ========================================================================
    // SETTINGS
    // ========================================================================

    /**
     * Récupère les settings du cabinet (avec defaults).
     */
    public static function getSettings(int $cabinetId): array
    {
        $defaults = [
            'enabled'             => false,
            'channel'             => 'inapp',     // inapp, email, both, none
            'threshold_warning'   => 10,
            'threshold_critical'  => 0,
            'threshold_objectif'  => 70,
            'frequency_daily'     => true,
            'frequency_weekly'    => true,
            'recipients'          => [],          // user_ids ; vide = tous cabinet_admin
        ];

        if ($cabinetId <= 0) return $defaults;

        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT settings FROM cabinets WHERE id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch();
            if (!$row || empty($row['settings'])) return $defaults;

            $settings = json_decode((string)$row['settings'], true);
            if (!is_array($settings)) return $defaults;

            $notif = $settings['rentabilite_notif'] ?? [];
            if (!is_array($notif)) $notif = [];

            return array_merge($defaults, $notif);
        } catch (Throwable $e) {
            return $defaults;
        }
    }

    /**
     * Sauvegarde les settings (merge JSON).
     */
    public static function saveSettings(int $cabinetId, array $newSettings): bool
    {
        if ($cabinetId <= 0) return false;
        $db = Database::getInstance();

        try {
            // Lire settings actuels (peuvent contenir d'autres clés)
            $stmt = $db->prepare("SELECT settings FROM cabinets WHERE id = ?");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch();
            $current = [];
            if ($row && !empty($row['settings'])) {
                $decoded = json_decode((string)$row['settings'], true);
                if (is_array($decoded)) $current = $decoded;
            }

            // Merge : remplace seulement la clé rentabilite_notif
            $current['rentabilite_notif'] = $newSettings;
            $json = json_encode($current, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $stmt = $db->prepare("UPDATE cabinets SET settings = ? WHERE id = ?");
            $stmt->execute([$json, $cabinetId]);
            return true;
        } catch (Throwable $e) {
            error_log('[CabExpert] RentabiliteAlerts::saveSettings: ' . $e->getMessage());
            return false;
        }
    }

    // ========================================================================
    // DÉTECTION DES CLIENTS EN ALERTE
    // ========================================================================

    /**
     * Liste les clients en zone critique/warning sur la période d'analyse.
     *
     * @return array  Liste enrichie avec niveau de criticité par client
     */
    public static function getCriticalClients(int $cabinetId, ?array $settings = null): array
    {
        if ($cabinetId <= 0) return [];
        if ($settings === null) $settings = self::getSettings($cabinetId);

        if (!class_exists('ClientProfitability')) return [];

        $months = self::ANALYSIS_MONTHS;
        $dateTo = date('Y-m-d');
        $dateFrom = date('Y-m-d', strtotime("-$months months"));

        $ranking = ClientProfitability::getCabinetRanking($cabinetId, $dateFrom, $dateTo, 'facturation');

        $thresholdWarning = (float)($settings['threshold_warning'] ?? 10);
        $thresholdCritical = (float)($settings['threshold_critical'] ?? 0);

        $alerts = [];
        foreach ($ranking as $r) {
            $marginPct = (float)$r['margin_pct'];
            $hasRevenue = $r['revenue'] > 0;

            // Ignorer les clients sans revenus (non concernés)
            if (!$hasRevenue) continue;

            $severity = null;
            if ($marginPct < $thresholdCritical) {
                $severity = 'critical';
            } elseif ($marginPct < $thresholdWarning) {
                $severity = 'warning';
            }

            if ($severity === null) continue;

            $alerts[] = [
                'client_id'   => (int)$r['client_id'],
                'client_name' => (string)$r['client_name'],
                'severity'    => $severity,
                'margin'      => (float)$r['margin'],
                'margin_pct'  => $marginPct,
                'revenue'     => (float)$r['revenue'],
                'cost'        => (float)$r['cost'],
                'hours'       => (float)$r['hours'],
            ];
        }

        return $alerts;
    }

    /**
     * Liste les clients dont la projection objectif est en retard (Lot 2 Objectifs).
     */
    public static function getObjectifRetardClients(int $cabinetId, ?array $settings = null): array
    {
        if ($cabinetId <= 0) return [];
        if ($settings === null) $settings = self::getSettings($cabinetId);

        if (!class_exists('ClientObjectives')) return [];

        $thresholdObj = (float)($settings['threshold_objectif'] ?? 70);
        $year = (int)date('Y');

        $items = ClientObjectives::getCabinetObjectives($cabinetId, $year, 'facturation');
        $alerts = [];
        foreach ($items as $item) {
            $p = $item['progress'];
            if (!$p['has_objective']) continue;
            // Considérer projection_pct seulement (pour année courante)
            if (!isset($p['projection_pct'])) continue;
            $projectionPct = (float)$p['projection_pct'];
            if ($projectionPct >= $thresholdObj) continue;

            $alerts[] = [
                'client_id'        => $item['client_id'],
                'client_name'      => $item['client_name'],
                'projection_pct'   => $projectionPct,
                'revenue_target'   => $p['revenue_target'],
                'ytd_revenue'      => $p['ytd_revenue'],
                'remaining'        => $p['remaining_target'],
                'remaining_per_month' => $p['remaining_per_month'],
            ];
        }

        return $alerts;
    }

    // ========================================================================
    // ANTI-SPAM
    // ========================================================================

    /**
     * Vérifie si une notif a été envoyée récemment (DEDUP_DAYS).
     */
    public static function wasRecentlyNotified(int $cabinetId, ?int $clientId, string $type, int $dedupDays = self::DEDUP_DAYS): bool
    {
        $db = Database::getInstance();
        try {
            $sql = "SELECT 1 FROM rentabilite_notifications_log
                    WHERE cabinet_id = ?
                      AND notification_type = ?
                      AND sent_at >= DATE_SUB(NOW(), INTERVAL ? DAY)";
            $params = [$cabinetId, $type, $dedupDays];

            if ($clientId === null) {
                $sql .= " AND client_id IS NULL";
            } else {
                $sql .= " AND client_id = ?";
                $params[] = $clientId;
            }
            $sql .= " LIMIT 1";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Logue une notif envoyée.
     */
    private static function logNotification(int $cabinetId, ?int $clientId, string $type, string $severity, string $channel, int $recipientsCount, ?string $subject = null, array $dataSnapshot = []): void
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                INSERT INTO rentabilite_notifications_log
                  (cabinet_id, client_id, notification_type, severity, channel, recipients_count, subject, data_snapshot)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $cabinetId, $clientId, mb_substr($type, 0, 40),
                $severity, mb_substr($channel, 0, 20), $recipientsCount,
                $subject ? mb_substr($subject, 0, 255) : null,
                !empty($dataSnapshot) ? json_encode($dataSnapshot, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (Throwable $e) {
            error_log('[CabExpert] logNotification: ' . $e->getMessage());
        }
    }

    // ========================================================================
    // DESTINATAIRES
    // ========================================================================

    /**
     * Liste des users à notifier pour un cabinet.
     */
    public static function getRecipients(int $cabinetId, ?array $settings = null): array
    {
        if ($settings === null) $settings = self::getSettings($cabinetId);

        $db = Database::getInstance();
        $configuredIds = $settings['recipients'] ?? [];
        if (!is_array($configuredIds)) $configuredIds = [];

        try {
            if (!empty($configuredIds)) {
                $configuredIds = array_map('intval', $configuredIds);
                $placeholders = implode(',', array_fill(0, count($configuredIds), '?'));
                $params = array_merge([$cabinetId], $configuredIds);
                $stmt = $db->prepare("
                    SELECT id, email, first_name, last_name
                    FROM users
                    WHERE cabinet_id = ?
                      AND id IN ($placeholders)
                      AND deleted_at IS NULL AND status = 'active'
                ");
                $stmt->execute($params);
            } else {
                // Par défaut : tous les cabinet_admin actifs
                $stmt = $db->prepare("
                    SELECT u.id, u.email, u.first_name, u.last_name
                    FROM users u
                    JOIN roles r ON r.id = u.role_id
                    WHERE u.cabinet_id = ? AND r.name = 'cabinet_admin'
                      AND u.deleted_at IS NULL AND u.status = 'active'
                ");
                $stmt->execute([$cabinetId]);
            }
            return $stmt->fetchAll() ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    // ========================================================================
    // CHECK QUOTIDIEN — nouveaux passages en zone critique
    // ========================================================================

    /**
     * Vérifie et notifie les nouveaux passages en zone critique/warning.
     *
     * @return array  Rapport ['critical_sent', 'warning_sent', 'objectif_sent', 'skipped_dedup']
     */
    public static function checkAndNotifyDaily(int $cabinetId): array
    {
        $report = ['critical_sent' => 0, 'warning_sent' => 0, 'objectif_sent' => 0, 'skipped_dedup' => 0];

        $settings = self::getSettings($cabinetId);
        if (empty($settings['enabled']) || empty($settings['frequency_daily'])) {
            return $report;
        }
        if (in_array($settings['channel'], ['none', ''], true)) return $report;

        $recipients = self::getRecipients($cabinetId, $settings);
        if (empty($recipients)) return $report;

        // 1. Marges critiques/warning
        $alerts = self::getCriticalClients($cabinetId, $settings);
        foreach ($alerts as $alert) {
            $type = 'margin_' . $alert['severity']; // margin_critical OR margin_warning

            if (self::wasRecentlyNotified($cabinetId, $alert['client_id'], $type)) {
                $report['skipped_dedup']++;
                continue;
            }

            self::sendClientAlert($cabinetId, $alert, $settings, $recipients);

            if ($alert['severity'] === 'critical') $report['critical_sent']++;
            else $report['warning_sent']++;
        }

        // 2. Objectifs en retard
        $objAlerts = self::getObjectifRetardClients($cabinetId, $settings);
        foreach ($objAlerts as $alert) {
            $type = 'objectif_retard';
            if (self::wasRecentlyNotified($cabinetId, $alert['client_id'], $type)) {
                $report['skipped_dedup']++;
                continue;
            }
            self::sendObjectifAlert($cabinetId, $alert, $settings, $recipients);
            $report['objectif_sent']++;
        }

        return $report;
    }

    // ========================================================================
    // RÉCAP HEBDOMADAIRE — chaque lundi
    // ========================================================================

    /**
     * Envoie le récapitulatif hebdomadaire (lundi).
     */
    public static function checkAndNotifyWeekly(int $cabinetId): array
    {
        $report = ['weekly_sent' => 0, 'skipped' => 0];

        $settings = self::getSettings($cabinetId);
        if (empty($settings['enabled']) || empty($settings['frequency_weekly'])) {
            return $report;
        }
        if (in_array($settings['channel'], ['none', ''], true)) return $report;

        // Anti-spam : pas plus d'1 récap par semaine
        if (self::wasRecentlyNotified($cabinetId, null, 'weekly_recap', 6)) {
            $report['skipped']++;
            return $report;
        }

        $recipients = self::getRecipients($cabinetId, $settings);
        if (empty($recipients)) return $report;

        $criticalClients = self::getCriticalClients($cabinetId, $settings);
        $objAlerts = self::getObjectifRetardClients($cabinetId, $settings);

        // N'envoyer que si au moins 1 alerte
        if (empty($criticalClients) && empty($objAlerts)) {
            // Logger quand même pour anti-spam (on a vérifié, rien à signaler)
            self::logNotification($cabinetId, null, 'weekly_recap', 'info', $settings['channel'] ?? 'inapp', 0, '(rien à signaler)', []);
            return $report;
        }

        self::sendWeeklyRecap($cabinetId, $criticalClients, $objAlerts, $settings, $recipients);
        $report['weekly_sent'] = count($recipients);
        return $report;
    }

    // ========================================================================
    // ENVOI — IN-APP + EMAIL
    // ========================================================================

    private static function sendClientAlert(int $cabinetId, array $alert, array $settings, array $recipients): void
    {
        $sev = $alert['severity'];
        $type = 'margin_' . $sev;
        $channel = $settings['channel'] ?? 'inapp';

        $icon = $sev === 'critical' ? '🔴' : '🟡';
        $sevLabel = $sev === 'critical' ? 'CRITIQUE' : 'Alerte';
        $title = "$icon $sevLabel rentabilité : " . $alert['client_name'];
        $message = sprintf(
            "Marge %s%% (%s MAD) sur les 6 derniers mois. Action recommandée : revoir le tarif ou réduire le temps non-facturable.",
            number_format($alert['margin_pct'], 1, ',', ' '),
            number_format($alert['margin'], 0, ',', ' ')
        );
        $link = "/clients/show?id=" . (int)$alert['client_id'];

        // 1. In-app
        $inappCount = 0;
        if (in_array($channel, ['inapp', 'both'], true)) {
            $inappCount = self::createInAppNotifications($cabinetId, $recipients, [
                'type'    => $sev === 'critical' ? 'danger' : 'warning',
                'title'   => $title,
                'message' => $message,
                'link'    => $link,
            ]);
        }

        // 2. Email
        $emailCount = 0;
        if (in_array($channel, ['email', 'both'], true)) {
            $subject = "[CabExpert] $title";
            $html = self::buildClientAlertEmail($alert, $cabinetId);
            $emailCount = self::sendEmails($recipients, $subject, $html);
        }

        // 3. Log
        self::logNotification(
            $cabinetId, (int)$alert['client_id'], $type, $sev, $channel,
            max($inappCount, $emailCount),
            $title,
            $alert
        );
    }

    private static function sendObjectifAlert(int $cabinetId, array $alert, array $settings, array $recipients): void
    {
        $type = 'objectif_retard';
        $channel = $settings['channel'] ?? 'inapp';

        $title = "🎯 Objectif en retard : " . $alert['client_name'];
        $message = sprintf(
            "Projection annuelle : %s%% de l'objectif (%s/%s MAD). Il manque %s MAD/mois pour rattraper.",
            number_format($alert['projection_pct'], 0, ',', ' '),
            number_format($alert['ytd_revenue'], 0, ',', ' '),
            number_format($alert['revenue_target'], 0, ',', ' '),
            number_format($alert['remaining_per_month'], 0, ',', ' ')
        );
        $link = "/clients/show?id=" . (int)$alert['client_id'];

        $inappCount = 0;
        if (in_array($channel, ['inapp', 'both'], true)) {
            $inappCount = self::createInAppNotifications($cabinetId, $recipients, [
                'type'    => 'warning',
                'title'   => $title,
                'message' => $message,
                'link'    => $link,
            ]);
        }

        $emailCount = 0;
        if (in_array($channel, ['email', 'both'], true)) {
            $subject = "[CabExpert] $title";
            $html = self::buildObjectifAlertEmail($alert, $cabinetId);
            $emailCount = self::sendEmails($recipients, $subject, $html);
        }

        self::logNotification(
            $cabinetId, (int)$alert['client_id'], $type, 'warning', $channel,
            max($inappCount, $emailCount),
            $title, $alert
        );
    }

    private static function sendWeeklyRecap(int $cabinetId, array $criticalClients, array $objAlerts, array $settings, array $recipients): void
    {
        $channel = $settings['channel'] ?? 'inapp';

        $nbCritical = count(array_filter($criticalClients, fn($a) => $a['severity'] === 'critical'));
        $nbWarning = count(array_filter($criticalClients, fn($a) => $a['severity'] === 'warning'));
        $nbObjectif = count($objAlerts);

        $title = "📊 Récap rentabilité semaine " . date('W');
        $messageParts = [];
        if ($nbCritical > 0) $messageParts[] = "🔴 $nbCritical client" . ($nbCritical > 1 ? 's' : '') . " critique" . ($nbCritical > 1 ? 's' : '');
        if ($nbWarning > 0)  $messageParts[] = "🟡 $nbWarning alerte" . ($nbWarning > 1 ? 's' : '');
        if ($nbObjectif > 0) $messageParts[] = "🎯 $nbObjectif objectif" . ($nbObjectif > 1 ? 's' : '') . " en retard";
        $message = implode(' · ', $messageParts);
        $link = "/clients/rentabilite";

        $inappCount = 0;
        if (in_array($channel, ['inapp', 'both'], true)) {
            $inappCount = self::createInAppNotifications($cabinetId, $recipients, [
                'type'    => 'info',
                'title'   => $title,
                'message' => $message,
                'link'    => $link,
            ]);
        }

        $emailCount = 0;
        if (in_array($channel, ['email', 'both'], true)) {
            $subject = "[CabExpert] $title";
            $html = self::buildWeeklyRecapEmail($criticalClients, $objAlerts, $cabinetId);
            $emailCount = self::sendEmails($recipients, $subject, $html);
        }

        self::logNotification(
            $cabinetId, null, 'weekly_recap', 'info', $channel,
            max($inappCount, $emailCount),
            $title,
            ['critical' => $nbCritical, 'warning' => $nbWarning, 'objectif' => $nbObjectif]
        );
    }

    // ========================================================================
    // ENVOI — UTILS
    // ========================================================================

    private static function createInAppNotifications(int $cabinetId, array $recipients, array $payload): int
    {
        $db = Database::getInstance();
        $count = 0;
        foreach ($recipients as $r) {
            try {
                $stmt = $db->prepare("
                    INSERT INTO notifications (cabinet_id, user_id, type, title, message, link, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $cabinetId,
                    (int)$r['id'],
                    $payload['type'] ?? 'info',
                    mb_substr($payload['title'] ?? '', 0, 255),
                    $payload['message'] ?? '',
                    mb_substr($payload['link'] ?? '', 0, 500),
                ]);
                $count++;
            } catch (Throwable $e) {
                error_log('[CabExpert] createInAppNotif: ' . $e->getMessage());
            }
        }
        return $count;
    }

    private static function sendEmails(array $recipients, string $subject, string $htmlBody): int
    {
        if (!class_exists('Mailer')) return 0;
        $count = 0;
        foreach ($recipients as $r) {
            $email = trim((string)($r['email'] ?? ''));
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
            try {
                $result = Mailer::send($email, $subject, $htmlBody);
                if (!empty($result['ok']) || !empty($result['success'])) {
                    $count++;
                }
            } catch (Throwable $e) {
                error_log('[CabExpert] sendEmail failed: ' . $e->getMessage());
            }
        }
        return $count;
    }

    // ========================================================================
    // EMAIL TEMPLATES
    // ========================================================================

    private static function getBaseUrl(): string
    {
        try {
            $appConfig = require CONFIG_PATH . '/app.php';
            return rtrim((string)($appConfig['url'] ?? 'https://app.wibida.com'), '/');
        } catch (Throwable $e) {
            return 'https://app.wibida.com';
        }
    }

    private static function buildClientAlertEmail(array $alert, int $cabinetId): string
    {
        $baseUrl = self::getBaseUrl();
        $sev = $alert['severity'];
        $color = $sev === 'critical' ? '#dc2626' : '#f97316';
        $icon = $sev === 'critical' ? '🔴' : '🟡';
        $sevLabel = $sev === 'critical' ? 'CRITIQUE' : 'Alerte';
        $clientName = htmlspecialchars($alert['client_name'], ENT_QUOTES, 'UTF-8');
        $marginPct = number_format($alert['margin_pct'], 1, ',', ' ');
        $margin = number_format($alert['margin'], 0, ',', ' ');
        $revenue = number_format($alert['revenue'], 0, ',', ' ');
        $cost = number_format($alert['cost'], 0, ',', ' ');

        return self::emailWrap("
            <h2 style='color:$color;margin:0 0 14px;font-size:22px;'>$icon $sevLabel : $clientName</h2>
            <p style='margin:0 0 16px;color:#333;font-size:15px;line-height:1.6;'>
                La rentabilité de ce client est passée en zone <strong>$sevLabel</strong> sur les 6 derniers mois.
            </p>
            <table style='width:100%;border-collapse:collapse;margin:18px 0;'>
                <tr>
                    <td style='padding:10px 14px;background:#f8fafc;border-left:3px solid $color;'>
                        <div style='font-size:12px;color:#666;text-transform:uppercase;font-weight:600;'>Marge</div>
                        <div style='font-size:24px;font-weight:800;color:$color;margin-top:3px;'>$marginPct%</div>
                        <div style='font-size:13px;color:#999;margin-top:2px;'>$margin MAD</div>
                    </td>
                    <td style='width:14px;'></td>
                    <td style='padding:10px 14px;background:#f8fafc;border-left:3px solid #0891b2;'>
                        <div style='font-size:12px;color:#666;text-transform:uppercase;font-weight:600;'>Revenus</div>
                        <div style='font-size:24px;font-weight:800;color:#0891b2;margin-top:3px;'>$revenue</div>
                        <div style='font-size:13px;color:#999;margin-top:2px;'>MAD</div>
                    </td>
                    <td style='width:14px;'></td>
                    <td style='padding:10px 14px;background:#f8fafc;border-left:3px solid #c9a961;'>
                        <div style='font-size:12px;color:#666;text-transform:uppercase;font-weight:600;'>Coûts</div>
                        <div style='font-size:24px;font-weight:800;color:#c9a961;margin-top:3px;'>$cost</div>
                        <div style='font-size:13px;color:#999;margin-top:2px;'>MAD</div>
                    </td>
                </tr>
            </table>
            <h3 style='color:#1a2d4a;margin:20px 0 10px;font-size:16px;'>💡 Actions recommandées</h3>
            <ul style='color:#333;font-size:14px;line-height:1.8;padding-left:20px;'>
                <li>Revoir le tarif facturé à ce client</li>
                <li>Réduire le temps non-facturable</li>
                <li>Optimiser l'allocation des collaborateurs</li>
                <li>Examiner la structure des missions</li>
            </ul>
            <div style='margin:24px 0 0;text-align:center;'>
                <a href='$baseUrl/clients/show?id={$alert['client_id']}' style='background:linear-gradient(135deg,#1a2d4a,#2c4870);color:#fff;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:600;display:inline-block;'>
                    📋 Voir la fiche client
                </a>
            </div>
        ", '🚨 Alerte rentabilité');
    }

    private static function buildObjectifAlertEmail(array $alert, int $cabinetId): string
    {
        $baseUrl = self::getBaseUrl();
        $clientName = htmlspecialchars($alert['client_name'], ENT_QUOTES, 'UTF-8');
        $projection = number_format($alert['projection_pct'], 0, ',', ' ');
        $target = number_format($alert['revenue_target'], 0, ',', ' ');
        $ytd = number_format($alert['ytd_revenue'], 0, ',', ' ');
        $perMonth = number_format($alert['remaining_per_month'], 0, ',', ' ');

        return self::emailWrap("
            <h2 style='color:#f97316;margin:0 0 14px;font-size:22px;'>🎯 Objectif en retard : $clientName</h2>
            <p style='margin:0 0 16px;color:#333;font-size:15px;line-height:1.6;'>
                À ce rythme, vous atteindrez seulement <strong>$projection%</strong> de l'objectif annuel.
            </p>
            <table style='width:100%;border-collapse:collapse;margin:18px 0;'>
                <tr>
                    <td style='padding:14px;background:#f8fafc;border-radius:6px;'>
                        <div style='font-size:12px;color:#666;text-transform:uppercase;'>Cible annuelle</div>
                        <div style='font-size:20px;font-weight:800;color:#1a2d4a;'>$target MAD</div>
                    </td>
                    <td style='width:14px;'></td>
                    <td style='padding:14px;background:#f8fafc;border-radius:6px;'>
                        <div style='font-size:12px;color:#666;text-transform:uppercase;'>Réalisé YTD</div>
                        <div style='font-size:20px;font-weight:800;color:#0891b2;'>$ytd MAD</div>
                    </td>
                </tr>
            </table>
            <p style='background:#fef3c7;color:#78350f;padding:12px 16px;border-radius:6px;font-size:14px;'>
                💡 Pour rattraper, il faudrait <strong>$perMonth MAD/mois</strong> sur les mois restants.
            </p>
            <div style='margin:24px 0 0;text-align:center;'>
                <a href='$baseUrl/clients/show?id={$alert['client_id']}' style='background:linear-gradient(135deg,#1a2d4a,#2c4870);color:#fff;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:600;display:inline-block;'>
                    📋 Voir la fiche client
                </a>
            </div>
        ", '🎯 Objectif client');
    }

    private static function buildWeeklyRecapEmail(array $criticalClients, array $objAlerts, int $cabinetId): string
    {
        $baseUrl = self::getBaseUrl();
        $week = date('W');
        $year = date('Y');

        $criticals = array_filter($criticalClients, fn($a) => $a['severity'] === 'critical');
        $warnings = array_filter($criticalClients, fn($a) => $a['severity'] === 'warning');

        $html = "<h2 style='color:#1a2d4a;margin:0 0 14px;'>📊 Récap rentabilité — Semaine $week / $year</h2>";
        $html .= "<p style='color:#666;margin:0 0 20px;'>Voici l'état de la rentabilité de vos clients cette semaine.</p>";

        if (!empty($criticals)) {
            $html .= "<h3 style='color:#dc2626;margin:18px 0 10px;'>🔴 Clients critiques (" . count($criticals) . ")</h3>";
            $html .= "<ul style='color:#333;font-size:14px;line-height:1.8;padding-left:20px;'>";
            foreach ($criticals as $c) {
                $clientName = htmlspecialchars($c['client_name'], ENT_QUOTES, 'UTF-8');
                $html .= "<li><strong>$clientName</strong> : "
                    . number_format($c['margin_pct'], 1, ',', ' ') . "% marge ("
                    . number_format($c['margin'], 0, ',', ' ') . " MAD)"
                    . " <a href='$baseUrl/clients/show?id={$c['client_id']}' style='color:#1a2d4a;'>Voir →</a></li>";
            }
            $html .= "</ul>";
        }

        if (!empty($warnings)) {
            $html .= "<h3 style='color:#f97316;margin:18px 0 10px;'>🟡 Alertes (" . count($warnings) . ")</h3>";
            $html .= "<ul style='color:#333;font-size:14px;line-height:1.8;padding-left:20px;'>";
            foreach ($warnings as $c) {
                $clientName = htmlspecialchars($c['client_name'], ENT_QUOTES, 'UTF-8');
                $html .= "<li><strong>$clientName</strong> : "
                    . number_format($c['margin_pct'], 1, ',', ' ') . "% marge"
                    . " <a href='$baseUrl/clients/show?id={$c['client_id']}' style='color:#1a2d4a;'>Voir →</a></li>";
            }
            $html .= "</ul>";
        }

        if (!empty($objAlerts)) {
            $html .= "<h3 style='color:#eab308;margin:18px 0 10px;'>🎯 Objectifs en retard (" . count($objAlerts) . ")</h3>";
            $html .= "<ul style='color:#333;font-size:14px;line-height:1.8;padding-left:20px;'>";
            foreach ($objAlerts as $c) {
                $clientName = htmlspecialchars($c['client_name'], ENT_QUOTES, 'UTF-8');
                $html .= "<li><strong>$clientName</strong> : projection "
                    . number_format($c['projection_pct'], 0, ',', ' ') . "%"
                    . " <a href='$baseUrl/clients/show?id={$c['client_id']}' style='color:#1a2d4a;'>Voir →</a></li>";
            }
            $html .= "</ul>";
        }

        if (empty($criticals) && empty($warnings) && empty($objAlerts)) {
            $html .= "<p style='background:#dcfce7;color:#15803d;padding:14px 16px;border-radius:6px;'>✅ Aucune alerte cette semaine. Tous vos clients sont rentables !</p>";
        }

        $html .= "<div style='margin:24px 0 0;text-align:center;'>
            <a href='$baseUrl/clients/rentabilite' style='background:linear-gradient(135deg,#1a2d4a,#2c4870);color:#fff;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:600;display:inline-block;'>
                📊 Voir le tableau de bord
            </a>
        </div>";

        return self::emailWrap($html, '📊 Récap hebdo rentabilité');
    }

    /**
     * Wrapper email avec header/footer.
     */
    private static function emailWrap(string $body, string $headerTitle = ''): string
    {
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>CabExpert</title>
        </head>
        <body style='margin:0;padding:0;font-family:-apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, sans-serif;background:#f5f5f5;'>
            <table style='width:100%;border-collapse:collapse;'>
                <tr><td>
                    <div style='max-width:640px;margin:0 auto;padding:30px 16px;'>
                        <div style='background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,.08);'>
                            <div style='background:linear-gradient(135deg,#1a2d4a 0%,#2c4870 100%);color:#fff;padding:18px 24px;'>
                                <div style='font-size:14px;opacity:.85;'>" . htmlspecialchars($headerTitle, ENT_QUOTES, 'UTF-8') . "</div>
                                <div style='font-size:20px;font-weight:700;margin-top:2px;'>CabExpert</div>
                            </div>
                            <div style='padding:26px 30px;'>$body</div>
                            <div style='background:#f8fafc;border-top:1px solid #e2e8f0;padding:14px 24px;font-size:12px;color:#94a3b8;text-align:center;'>
                                Notification automatique CabExpert · Pour modifier vos préférences, rendez-vous dans
                                <a href='" . self::getBaseUrl() . "/parametrage/notifs-rentabilite' style='color:#1a2d4a;'>Paramètres</a>.
                            </div>
                        </div>
                    </div>
                </td></tr>
            </table>
        </body>
        </html>";
    }
}
