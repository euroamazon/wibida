<?php
/**
 * CabExpert — Cron notifications obligations fiscales (Lot 4).
 *
 * À programmer côté Infomaniak :
 *   GET /cron/tax-notifications  → 1x par jour à 08:00
 */

class CronTaxNotificationsController
{
    public function dispatch(): void
    {
        $startedAt = microtime(true);
        $stats = TaxObligationNotifier::dispatchAll();
        $duration = round(microtime(true) - $startedAt, 2);

        $log = sprintf(
            "[%s] tax-notifications : J-7=%d · J-1=%d · LATE=%d · errors=%d · %.2fs",
            date('Y-m-d H:i:s'),
            (int)$stats['sent_7d'],
            (int)$stats['sent_1d'],
            (int)$stats['sent_late'],
            (int)$stats['errors'],
            $duration
        );
        error_log($log);

        header('Content-Type: text/plain; charset=utf-8');
        echo $log . "\n";
    }
}
