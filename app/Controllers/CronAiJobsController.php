<?php
/**
 * CabExpert — Cron de traitement de la queue d'extractions IA.
 *
 * URL : /cron/ai-jobs?key=XXX
 *
 * À configurer dans Infomaniak : toutes les 5 minutes
 *   https://app.wibida.com/cron/ai-jobs?key=<clé secrète>
 *
 * Traite jusqu'à 5 jobs par exécution (configurable via &max=N).
 * Chaque job a sa propre limite ~30s donc 5 jobs ≈ 2-3 min total.
 */
class CronAiJobsController
{
    public function cron(): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        // === Sécurité : clé cron ===
        $appConfig = require CONFIG_PATH . '/app.php';
        $expectedKey = $appConfig['cron_key'] ?? '';
        $providedKey = input('key', '');

        if (empty($expectedKey) || !hash_equals($expectedKey, (string)$providedKey)) {
            http_response_code(403);
            echo "❌ Accès refusé : clé invalide\n";
            exit;
        }

        $startTs = microtime(true);
        $startedAt = date('Y-m-d H:i:s');

        echo "═══════════════════════════════════════════════════════════\n";
        echo "  CABEXPERT — Cron AI Jobs (queue async)\n";
        echo "  Démarré : $startedAt\n";
        echo "═══════════════════════════════════════════════════════════\n\n";

        $maxJobs = max(1, min(20, inputInt('max', AiJobQueue::MAX_JOBS_PER_RUN)));

        echo "🎯 Traitement de max $maxJobs jobs par run\n\n";

        // === Trace dans cron_runs si table existe ===
        $db = Database::getInstance();
        $runId = null;
        try {
            $db->prepare("INSERT INTO cron_runs (job_name, started_at, status, triggered_by, created_at)
                          VALUES ('ai-jobs', ?, 'running', 'cron', NOW())")
                ->execute([$startedAt]);
            $runId = (int)$db->lastInsertId();
        } catch (Throwable $e) {
            // Table absente : on continue sans tracking
        }

        // === Traiter la queue ===
        try {
            $report = AiJobQueue::processNextJobs($maxJobs);
        } catch (Throwable $e) {
            echo "❌ EXCEPTION GLOBALE : " . $e->getMessage() . "\n";
            self::finalizeRun($db, $runId, 'failed', $startTs, 0, 1);
            exit;
        }

        // === Affichage rapport ===
        if ($report['processed'] === 0) {
            echo "ℹ️ Aucun job en attente.\n";
        } else {
            echo "📋 Jobs traités : " . $report['processed'] . "\n";
            echo "  ✅ Succès : " . $report['success'] . "\n";
            echo "  ❌ Échecs : " . $report['failed'] . "\n\n";

            foreach ($report['details'] as $d) {
                $icon = $d['status'] === 'done' ? '✅' : ($d['status'] === 'retry' ? '🔄' : '❌');
                echo "  $icon Job #" . $d['job_id'] . " — Status: " . $d['status'];
                if (!empty($d['entries'])) echo " — " . $d['entries'] . " lignes";
                if (!empty($d['error'])) echo " — Erreur: " . mb_substr($d['error'], 0, 100);
                echo "\n";
            }
        }

        // === Stats queue restante ===
        echo "\n";
        try {
            $stmt = $db->query("SELECT status, COUNT(*) AS nb FROM ai_extraction_jobs GROUP BY status");
            $stats = [];
            foreach ($stmt->fetchAll() as $r) {
                $stats[$r['status']] = (int)$r['nb'];
            }
            echo "📊 État queue :\n";
            echo "  Pending    : " . ($stats['pending'] ?? 0) . "\n";
            echo "  Processing : " . ($stats['processing'] ?? 0) . "\n";
            echo "  Done       : " . ($stats['done'] ?? 0) . "\n";
            echo "  Failed     : " . ($stats['failed'] ?? 0) . "\n";
            echo "  Cancelled  : " . ($stats['cancelled'] ?? 0) . "\n";
        } catch (Throwable $e) {
            // Ignore
        }

        $duration = (int)((microtime(true) - $startTs) * 1000);
        echo "\n";
        echo "───────────────────────────────────────────────────────────\n";
        echo "✓ Cron terminé · Durée : {$duration}ms\n";
        echo "═══════════════════════════════════════════════════════════\n";

        $finalStatus = ($report['failed'] > 0 && $report['success'] === 0) ? 'failed' : 'success';
        self::finalizeRun($db, $runId, $finalStatus, $startTs, $report['success'], $report['failed']);
        exit;
    }

    /**
     * Met à jour la trace cron_runs (si table existe).
     */
    private static function finalizeRun($db, ?int $runId, string $status, float $startTs, int $sent, int $errors): void
    {
        if (!$runId) return;
        try {
            $duration = (int)((microtime(true) - $startTs) * 1000);
            $db->prepare("UPDATE cron_runs
                          SET status = ?, finished_at = NOW(),
                              duration_ms = ?, items_processed = ?, items_failed = ?
                          WHERE id = ?")
               ->execute([$status, $duration, $sent, $errors, $runId]);
        } catch (Throwable $e) {
            // Ignore
        }
    }
}
