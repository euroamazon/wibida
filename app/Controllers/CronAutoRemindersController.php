<?php
/**
 * CabExpert — Cron d'auto-relance des factures impayées.
 *
 * URL : /cron/auto-reminders?key=XXX
 *
 * À configurer dans Infomaniak (panel → Tâches planifiées) :
 *   - Période : tous les jours à 08:00
 *   - Type : URL HTTP
 *   - URL : https://app.wibida.com/cron/auto-reminders?key=<clé secrète>
 *
 * Boucle sur tous les cabinets actifs et exécute AutoReminderEngine::runForCabinet
 * en mode 'auto' (envoie uniquement les règles avec auto_send=1).
 *
 * Trace l'exécution dans la table cron_runs.
 */
class CronAutoRemindersController
{
    public function cron(): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        // === Sécurité : vérification du token ===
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
        echo "  CABEXPERT — Auto-relances factures impayées\n";
        echo "  Démarré : $startedAt\n";
        echo "═══════════════════════════════════════════════════════════\n\n";

        $forceCabinetId = inputInt('cabinet_id'); // 0 = tous (défaut)
        $dryRun = (bool)inputInt('dry_run', 0);   // 1 = simulation sans envoi

        if ($forceCabinetId > 0) {
            echo "🎯 Cabinet ciblé : #$forceCabinetId\n";
        }
        if ($dryRun) {
            echo "🧪 MODE DRY-RUN : aucun email ne sera envoyé\n";
        }
        echo "\n";

        // === Insertion de la trace de run ===
        $db = Database::getInstance();
        try {
            $db->prepare("INSERT INTO cron_runs (job_name, cabinet_id, started_at, status, triggered_by, created_at)
                          VALUES ('auto-reminders', ?, ?, 'running', 'cron', NOW())")
                ->execute([$forceCabinetId ?: null, $startedAt]);
            $runId = (int)$db->lastInsertId();
        } catch (Throwable $e) {
            // Table cron_runs absente → on continue sans trace
            $runId = null;
            echo "⚠️ Table cron_runs absente, exécution sans tracking\n\n";
        }

        // === Récup des cabinets à traiter ===
        if ($forceCabinetId > 0) {
            $stmt = $db->prepare("SELECT id, name FROM cabinets WHERE id = ? AND status = 'active' AND deleted_at IS NULL");
            $stmt->execute([$forceCabinetId]);
        } else {
            $stmt = $db->prepare("SELECT id, name FROM cabinets WHERE status = 'active' AND deleted_at IS NULL ORDER BY id");
            $stmt->execute();
        }
        $cabinets = $stmt->fetchAll();

        if (empty($cabinets)) {
            echo "ℹ️ Aucun cabinet actif à traiter.\n";
            self::finalizeRun($db, $runId, 'success', $startTs, 0, 0);
            exit;
        }

        echo "🏢 " . count($cabinets) . " cabinet(s) à traiter\n";
        echo "───────────────────────────────────────────────────────────\n\n";

        // === Boucle sur les cabinets ===
        $totalSent = 0;
        $totalErrors = 0;
        $totalCandidates = 0;
        $totalSkipped = 0;

        foreach ($cabinets as $cab) {
            $cabId = (int)$cab['id'];
            echo "▸ Cabinet #$cabId : " . $cab['name'] . "\n";

            // ⚠️ Important : il faut "simuler" être dans le contexte du cabinet
            // pour que les helpers comme currentCabinetId() retournent la bonne valeur.
            // On réutilise le pattern api_cabinet_id (déjà supporté par currentCabinetId).
            $_SESSION['api_cabinet_id'] = $cabId;

            try {
                if ($dryRun) {
                    $candidates = AutoReminderEngine::findCandidateInvoices($cabId, 'auto');
                    echo "  └─ DRY-RUN : " . count($candidates) . " candidat(s) (auto)\n";
                    foreach ($candidates as $c) {
                        echo "      • Niveau " . $c['level'] . " — Facture " . $c['invoice']['ref']
                            . " — " . $c['days_overdue'] . " j retard — Client : " . $c['invoice']['client_name'] . "\n";
                    }
                    $totalCandidates += count($candidates);
                } else {
                    $engine = new AutoReminderEngine();
                    $report = $engine->runForCabinet($cabId, 'auto');

                    echo "  ├─ Candidats : " . $report['candidates'] . "\n";
                    echo "  ├─ Envoyés   : " . $report['sent'] . " ✅\n";
                    if ($report['errors'] > 0) {
                        echo "  ├─ Erreurs   : " . $report['errors'] . " ❌\n";
                    }
                    if ($report['skipped'] > 0) {
                        echo "  ├─ Ignorés (semi-auto) : " . $report['skipped'] . "\n";
                    }
                    echo "  └─ ✓ Terminé\n";

                    $totalCandidates += $report['candidates'];
                    $totalSent += $report['sent'];
                    $totalErrors += $report['errors'];
                    $totalSkipped += $report['skipped'];
                }
            } catch (Throwable $e) {
                echo "  └─ ❌ EXCEPTION : " . $e->getMessage() . "\n";
                $totalErrors++;
            }

            unset($_SESSION['api_cabinet_id']);
            echo "\n";
        }

        // === Résumé final ===
        echo "───────────────────────────────────────────────────────────\n";
        echo "📊 RÉSUMÉ GLOBAL\n";
        echo "───────────────────────────────────────────────────────────\n";
        echo "  Candidats détectés : $totalCandidates\n";
        echo "  Relances envoyées  : $totalSent\n";
        echo "  Erreurs            : $totalErrors\n";
        echo "  Ignorés (semi)     : $totalSkipped\n";
        $duration = (int)((microtime(true) - $startTs) * 1000);
        echo "  Durée totale       : {$duration}ms\n";
        echo "═══════════════════════════════════════════════════════════\n";
        echo "✓ Cron auto-reminders terminé.\n";

        $finalStatus = ($totalErrors > 0 && $totalSent === 0) ? 'failed' : 'success';
        self::finalizeRun($db, $runId, $finalStatus, $startTs, $totalSent, $totalErrors);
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
            // Ignorer
        }
    }
}
