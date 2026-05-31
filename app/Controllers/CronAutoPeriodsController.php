<?php
/**
 * CabExpert — Cron d'auto-génération des périodes mensuelles.
 *
 * URL : /cron/auto-periods?key=XXX
 * À configurer dans Infomaniak (panel → Tâches planifiées) :
 *   - Période : 1er du mois à 02:00
 *   - Type : URL HTTP
 *   - URL : https://app.wibida.com/cron/auto-periods?key=<clé secrète>
 *
 * Boucle sur tous les cabinets actifs et exécute PeriodGenerator pour chacun.
 * Trace l'exécution dans la table cron_runs.
 */
class CronAutoPeriodsController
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
        echo "  CABEXPERT — Auto-génération des périodes\n";
        echo "  Démarré : $startedAt\n";
        echo "═══════════════════════════════════════════════════════════\n\n";

        // === Paramètres de génération ===
        // Par défaut : mois courant (= génère pour le mois précédent dans la logique TVA mensuelle)
        // Override possible via ?year=&month= pour rattrapage manuel
        $year  = inputInt('year')  ?: (int)date('Y');
        $month = inputInt('month') ?: (int)date('n');
        $forceCabinetId = inputInt('cabinet_id'); // 0 = tous

        echo "📅 Mois cible : $year/" . str_pad((string)$month, 2, '0', STR_PAD_LEFT) . "\n";
        if ($forceCabinetId > 0) {
            echo "🎯 Cabinet ciblé : #$forceCabinetId\n";
        }
        echo "\n";

        // === Insertion de la trace de run ===
        $db = Database::getInstance();
        $db->prepare("INSERT INTO cron_runs (job_name, cabinet_id, started_at, status, triggered_by, created_at)
                      VALUES ('auto-periods', ?, ?, 'running', 'cron', NOW())")
            ->execute([$forceCabinetId ?: null, $startedAt]);
        $runId = (int)$db->lastInsertId();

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
            $db->prepare("UPDATE cron_runs SET status = 'success', finished_at = NOW(),
                          duration_ms = ?, items_processed = 0 WHERE id = ?")
               ->execute([(int)((microtime(true) - $startTs) * 1000), $runId]);
            exit;
        }

        echo "🏢 " . count($cabinets) . " cabinet(s) à traiter\n";
        echo "───────────────────────────────────────────────────────────\n\n";

        // === Boucle sur les cabinets ===
        $totalCreated = 0;
        $totalSkipped = 0;
        $totalErrors  = 0;
        $cabinetsProcessed = 0;
        $perCabinetStats = [];

        foreach ($cabinets as $cab) {
            $cabId = (int)$cab['id'];
            $cabName = (string)$cab['name'];
            $cabinetsProcessed++;

            echo "▶ Cabinet #$cabId — $cabName\n";

            try {
                $stats = PeriodGenerator::generateForCabinet($cabId, $year, $month, false);

                $created = ($stats['tva_created'] ?? 0) + ($stats['bilan_created'] ?? 0) + ($stats['social_created'] ?? 0);
                $skipped = ($stats['tva_skipped'] ?? 0) + ($stats['bilan_skipped'] ?? 0) + ($stats['social_skipped'] ?? 0);
                $errCount = count($stats['errors'] ?? []);

                $totalCreated += $created;
                $totalSkipped += $skipped;
                $totalErrors  += $errCount;

                $perCabinetStats[$cabId] = $stats;

                echo "  ✓ " . PeriodGenerator::formatStats($stats) . "\n";

                // Notifier les cabinet_admin si périodes créées
                if ($created > 0 && class_exists('Notification')) {
                    $this->notifyAdmins($db, $cabId, $stats, $year, $month);
                }
            } catch (Throwable $e) {
                $totalErrors++;
                echo "  ❌ Erreur : " . $e->getMessage() . "\n";
                if (class_exists('ErrorLogger')) {
                    ErrorLogger::log('cron_auto_periods_error', $e->getMessage(), [
                        'cabinet_id' => $cabId, 'year' => $year, 'month' => $month,
                    ]);
                }
            }

            echo "\n";
        }

        // === Bilan ===
        $duration = (int)((microtime(true) - $startTs) * 1000);
        $finalStatus = $totalErrors > 0 ? ($totalCreated > 0 ? 'partial' : 'error') : 'success';

        echo "═══════════════════════════════════════════════════════════\n";
        echo "  BILAN\n";
        echo "═══════════════════════════════════════════════════════════\n";
        echo "  Cabinets traités : $cabinetsProcessed\n";
        echo "  Périodes créées  : $totalCreated\n";
        echo "  Déjà existantes  : $totalSkipped\n";
        echo "  Erreurs          : $totalErrors\n";
        echo "  Durée            : " . round($duration / 1000, 2) . "s\n";
        echo "  Statut           : " . strtoupper($finalStatus) . "\n";
        echo "═══════════════════════════════════════════════════════════\n";

        // === Mise à jour du run ===
        $resultSummary = json_encode([
            'year' => $year, 'month' => $month,
            'cabinets_count' => count($cabinets),
            'total_created'  => $totalCreated,
            'total_skipped'  => $totalSkipped,
            'total_errors'   => $totalErrors,
        ], JSON_UNESCAPED_UNICODE);

        $db->prepare("UPDATE cron_runs SET
                      status = ?, finished_at = NOW(), duration_ms = ?,
                      items_processed = ?, items_created = ?, items_skipped = ?,
                      errors_count = ?, result_summary = ?
                      WHERE id = ?")
           ->execute([
               $finalStatus, $duration,
               $cabinetsProcessed, $totalCreated, $totalSkipped,
               $totalErrors, $resultSummary,
               $runId,
           ]);

        // Audit global
        if (class_exists('Audit')) {
            Audit::log('cron_auto_periods_completed', 'system', $runId, null, [
                'cabinets_count' => count($cabinets),
                'total_created'  => $totalCreated,
                'duration_ms'    => $duration,
                'status'         => $finalStatus,
            ]);
        }
    }

    /**
     * Envoie une notification aux cabinet_admin du cabinet avec le résumé.
     */
    private function notifyAdmins(\PDO $db, int $cabinetId, array $stats, int $year, int $month): void
    {
        try {
            $stmt = $db->prepare("SELECT u.id FROM users u
                                  JOIN roles r ON r.id = u.role_id
                                  WHERE u.cabinet_id = ?
                                    AND r.name = 'cabinet_admin'
                                    AND u.status = 'active'
                                    AND u.deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $admins = $stmt->fetchAll();

            $moisFr = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
            $monthLabel = ($moisFr[$month] ?? "Mois $month") . " $year";
            $summary = PeriodGenerator::formatStats($stats);

            foreach ($admins as $a) {
                Notification::create([
                    'cabinet_id' => $cabinetId,
                    'user_id'    => (int)$a['id'],
                    'type'       => 'auto_periods_generated',
                    'title'      => '🔄 Périodes auto-générées',
                    'message'    => "Génération automatique pour $monthLabel : $summary",
                    'link'       => '/production',
                ]);
            }
        } catch (Throwable $e) {
            // Notification optionnelle — ne fait pas échouer le cron
        }
    }
}
