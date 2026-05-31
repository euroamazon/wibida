<?php
/**
 * CabExpert — CronNotificationTriggersController
 *
 * Endpoint cron qui scanne les données et crée les notifications appropriées.
 *
 * Routes :
 *   GET /cron/notification-triggers — exécution (token-protégé ou super-admin)
 */
class CronNotificationTriggersController
{
    public function run(): void
    {
        // Auth : soit super-admin, soit token cron correct
        $allowed = false;

        if (class_exists('Auth') && Auth::check() && Auth::isSuperAdmin()) {
            $allowed = true;
        } else {
            // Token cron via env / header
            $providedToken = $_GET['token'] ?? ($_SERVER['HTTP_X_CRON_TOKEN'] ?? '');
            $expectedToken = getenv('CRON_TOKEN') ?: 'cabexpert-cron-secret';
            if ($providedToken && hash_equals($expectedToken, $providedToken)) {
                $allowed = true;
            }
        }

        if (!$allowed) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo "⛔ Accès refusé. Super-admin ou token cron requis.\n";
            return;
        }

        require_once APP_PATH . '/Helpers/NotificationTriggers.php';

        header('Content-Type: text/plain; charset=utf-8');

        $start = microtime(true);
        $stats = NotificationTriggers::runAll();
        $elapsed = round(microtime(true) - $start, 2);

        echo "✅ Cron notifications terminé en {$elapsed}s\n";
        echo "   Notifications créées : {$stats['created']}\n";
        echo "   Doublons évités     : " . ($stats['skipped'] ?? 0) . "\n\n";
        echo "Date : " . date('Y-m-d H:i:s') . "\n";
    }
}
