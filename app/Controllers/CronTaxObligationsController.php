<?php
/**
 * CabExpert — Cron quotidien des obligations fiscales (Lot 2).
 *
 * Routes cron à programmer côté Infomaniak :
 *   GET /cron/tax-obligations-generate  → 1x par jour à 04:00
 *   GET /cron/tax-obligations-mark-late → 1x par jour à 00:30
 *
 * Sécurité : les routes /cron/* sont sur le contexte 'cron' qui ne demande
 * pas d'auth utilisateur (idem CronRecurringController, etc.). Le contrôle
 * d'accès se fait par obscurité de l'URL + IP allowlist Infomaniak si besoin.
 */

class CronTaxObligationsController
{
    /**
     * Génération des instances pour 12 mois à venir.
     * GET /cron/tax-obligations-generate
     */
    public function generate(): void
    {
        $startedAt = microtime(true);
        $stats = TaxObligationGenerator::generateAll(12);
        $duration = round(microtime(true) - $startedAt, 2);

        $log = sprintf(
            "[%s] tax-obligations-generate : %d cabinets · %d créées · %d existantes · %d erreurs · %.2fs",
            date('Y-m-d H:i:s'),
            (int)$stats['cabinets'],
            (int)$stats['created'],
            (int)$stats['skipped'],
            (int)$stats['errors'],
            $duration
        );
        error_log($log);

        header('Content-Type: text/plain; charset=utf-8');
        echo $log . "\n";
    }

    /**
     * Marquage des instances en retard.
     * GET /cron/tax-obligations-mark-late
     */
    public function markLate(): void
    {
        $startedAt = microtime(true);
        $count = TaxObligationGenerator::markLateInstances();
        $duration = round(microtime(true) - $startedAt, 2);

        $log = sprintf(
            "[%s] tax-obligations-mark-late : %d instances marquées en retard · %.2fs",
            date('Y-m-d H:i:s'),
            $count,
            $duration
        );
        error_log($log);

        header('Content-Type: text/plain; charset=utf-8');
        echo $log . "\n";
    }
}
