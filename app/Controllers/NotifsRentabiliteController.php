<?php
/**
 * CabExpert — Paramétrage des notifications de rentabilité.
 *
 * Routes :
 *   GET  /parametrage/notifs-rentabilite       → page settings
 *   POST /parametrage/notifs-rentabilite/save  → sauvegarde
 */
class NotifsRentabiliteController
{
    private function checkAccess(): array
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        if (($user['role_name'] ?? '') !== 'cabinet_admin' && empty($user['is_super_admin'])) {
            flash('error', '🔒 Cette page est réservée aux administrateurs du cabinet.');
            redirect('/dashboard');
        }
        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');
        return ['user' => $user, 'cabinet_id' => $cabinetId];
    }

    /**
     * GET /parametrage/notifs-rentabilite
     */
    public function index(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];

        $settings = RentabiliteAlerts::getSettings($cabinetId);

        // Liste des destinataires possibles : cabinet_admin + expert + expert_comptable
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name, u.email, r.name AS role_name, COALESCE(r.label, r.name) AS role_label
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.cabinet_id = ?
              AND r.name IN ('cabinet_admin', 'expert', 'expert_comptable')
              AND u.deleted_at IS NULL
              AND u.status = 'active'
            ORDER BY r.name, u.last_name, u.first_name
        ");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        // Récupérer les 10 dernières notifs envoyées (historique)
        $stmt = $db->prepare("
            SELECT l.*, c.name AS client_name
            FROM rentabilite_notifications_log l
            LEFT JOIN clients c ON c.id = l.client_id
            WHERE l.cabinet_id = ?
            ORDER BY l.id DESC
            LIMIT 10
        ");
        $stmt->execute([$cabinetId]);
        $recentNotifs = $stmt->fetchAll();

        // Preview des alertes actuelles (pour voir ce qui serait envoyé)
        $criticalClients = RentabiliteAlerts::getCriticalClients($cabinetId, $settings);
        $objAlerts = class_exists('ClientObjectives')
            ? RentabiliteAlerts::getObjectifRetardClients($cabinetId, $settings)
            : [];

        $pageTitle = '🔔 Notifications de rentabilité';
        ob_start();
        include APP_PATH . '/Views/parametrage/notifs-rentabilite.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /parametrage/notifs-rentabilite/save
     */
    public function save(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];
        Csrf::validate();

        $enabled = !empty($_POST['enabled']);
        $channel = (string)($_POST['channel'] ?? 'inapp');
        if (!in_array($channel, ['inapp', 'email', 'both', 'none'], true)) {
            $channel = 'inapp';
        }

        $thresholdWarning = (float)($_POST['threshold_warning'] ?? 10);
        $thresholdCritical = (float)($_POST['threshold_critical'] ?? 0);
        $thresholdObjectif = (float)($_POST['threshold_objectif'] ?? 70);

        // Validation
        if ($thresholdWarning < -100 || $thresholdWarning > 100) $thresholdWarning = 10;
        if ($thresholdCritical < -100 || $thresholdCritical > 100) $thresholdCritical = 0;
        if ($thresholdObjectif < 0 || $thresholdObjectif > 100) $thresholdObjectif = 70;

        // Critical doit être < warning (sinon ça n'a pas de sens logique)
        if ($thresholdCritical >= $thresholdWarning) {
            flash('error', '❌ Le seuil critique doit être inférieur au seuil d\'alerte.');
            redirect('/parametrage/notifs-rentabilite');
        }

        $frequencyDaily = !empty($_POST['frequency_daily']);
        $frequencyWeekly = !empty($_POST['frequency_weekly']);

        $recipients = $_POST['recipients'] ?? [];
        if (!is_array($recipients)) $recipients = [];
        $recipients = array_values(array_filter(array_map('intval', $recipients)));

        // Whitelist : valider que les recipients sont bien des users du cabinet
        if (!empty($recipients)) {
            $db = Database::getInstance();
            $placeholders = implode(',', array_fill(0, count($recipients), '?'));
            $params = array_merge([$cabinetId], $recipients);
            $stmt = $db->prepare("
                SELECT id FROM users
                WHERE cabinet_id = ? AND id IN ($placeholders)
                  AND deleted_at IS NULL AND status = 'active'
            ");
            $stmt->execute($params);
            $recipients = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        }

        $newSettings = [
            'enabled'             => $enabled,
            'channel'             => $channel,
            'threshold_warning'   => round($thresholdWarning, 1),
            'threshold_critical'  => round($thresholdCritical, 1),
            'threshold_objectif'  => round($thresholdObjectif, 1),
            'frequency_daily'     => $frequencyDaily,
            'frequency_weekly'    => $frequencyWeekly,
            'recipients'          => $recipients,
        ];

        $ok = RentabiliteAlerts::saveSettings($cabinetId, $newSettings);

        if ($ok) {
            Audit::log('rentabilite_notifs_settings_saved', 'cabinet', $cabinetId, null, $newSettings);
            flash('success', '✅ Paramètres de notification sauvegardés.');
        } else {
            flash('error', '❌ Erreur lors de la sauvegarde.');
        }

        redirect('/parametrage/notifs-rentabilite');
    }
}
