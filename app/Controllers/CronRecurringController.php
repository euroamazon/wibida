<?php
/**
 * CabExpert — Cron de génération des factures récurrentes (Vague 4).
 *
 * URL : /cron/recurring-invoices?key=XXX
 * À configurer en cron quotidien (avant le cron de relances).
 */
class CronRecurringController
{
    public function cron(): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        $appConfig = require CONFIG_PATH . '/app.php';
        $expectedKey = $appConfig['cron_key'] ?? '';
        $providedKey = input('key', '');

        if (empty($expectedKey) || !hash_equals($expectedKey, (string)$providedKey)) {
            http_response_code(403);
            echo "Accès refusé\n";
            exit;
        }

        echo "Runner factures récurrentes — " . date('Y-m-d H:i:s') . "\n";
        echo "==========================================\n\n";

        $models = RecurringEngine::getDueModels();

        if (empty($models)) {
            echo "Aucun modèle dû à exécuter aujourd'hui.\n";
            exit;
        }

        $totalGenerated = 0;
        $totalFailed = 0;

        $currentCabinet = null;
        foreach ($models as $model) {
            if ($currentCabinet !== $model['cabinet_id']) {
                echo "\n--- Cabinet : {$model['cabinet_name']} (#{$model['cabinet_id']}) ---\n";
                $currentCabinet = $model['cabinet_id'];
            }

            $modelName = $model['name'];
            $clientName = $model['client_name'] ?? '?';

            $result = RecurringEngine::generateInvoice((int)$model['id']);

            if ($result['success']) {
                echo "  [OK] '{$modelName}' (client: {$clientName}) → facture #{$result['invoice_id']}\n";
                $totalGenerated++;
            } else {
                echo "  [FAIL] '{$modelName}' (client: {$clientName}) : {$result['error']}\n";
                $totalFailed++;
            }
        }

        echo "\n==========================================\n";
        echo "TOTAL : {$totalGenerated} facture(s) générée(s), {$totalFailed} échec(s)\n";
        exit;
    }
}
