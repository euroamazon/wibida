<?php
/**
 * CabExpert — Cron alertes rentabilité.
 *
 * URL : /cron/rentabilite-alerts?key=XXX
 *
 * Logique :
 *   - Quotidien : pour chaque cabinet, check des nouveaux passages en zone critique
 *   - Hebdo (lundi) : envoie le récap hebdomadaire
 *
 * À configurer : 1× par jour à 8h
 *   https://app.wibida.com/cron/rentabilite-alerts?key=...
 */
class CronRentabiliteAlertsController
{
    public function cron(): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        // Sécurité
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
        $isMonday = (int)date('N') === 1;
        $forceWeekly = inputInt('weekly', 0) === 1;

        echo "═══════════════════════════════════════════════════════════\n";
        echo "  CABEXPERT — Cron Rentabilité Alerts\n";
        echo "  Démarré : $startedAt\n";
        echo "  Jour : " . date('l') . " " . ($isMonday ? '(récap hebdo activé)' : '') . "\n";
        echo "═══════════════════════════════════════════════════════════\n\n";

        $db = Database::getInstance();
        $runId = null;
        try {
            $db->prepare("INSERT INTO cron_runs (job_name, started_at, status, triggered_by, created_at)
                          VALUES ('rentabilite-alerts', ?, 'running', 'cron', NOW())")
               ->execute([$startedAt]);
            $runId = (int)$db->lastInsertId();
        } catch (Throwable $e) {
            // Table absente : continue sans tracking
        }

        // Liste cabinets actifs
        $stmt = $db->query("SELECT id, name, slug FROM cabinets WHERE deleted_at IS NULL ORDER BY id");
        $cabinets = $stmt->fetchAll();

        echo "🏢 " . count($cabinets) . " cabinet(s) à traiter\n\n";

        $totals = [
            'cabinets_checked' => 0,
            'cabinets_skipped' => 0,
            'critical_sent'    => 0,
            'warning_sent'     => 0,
            'objectif_sent'    => 0,
            'weekly_sent'      => 0,
            'errors'           => 0,
        ];

        foreach ($cabinets as $cab) {
            $cabId = (int)$cab['id'];
            $cabName = $cab['name'];

            echo "── Cabinet #$cabId : $cabName\n";

            try {
                $settings = RentabiliteAlerts::getSettings($cabId);

                if (empty($settings['enabled'])) {
                    echo "   ⏭️  Notifications désactivées\n";
                    $totals['cabinets_skipped']++;
                    continue;
                }

                // 1. Check quotidien
                if (!empty($settings['frequency_daily'])) {
                    $report = RentabiliteAlerts::checkAndNotifyDaily($cabId);
                    if ($report['critical_sent'] > 0) {
                        echo "   🔴 {$report['critical_sent']} alerte(s) critique(s)\n";
                    }
                    if ($report['warning_sent'] > 0) {
                        echo "   🟡 {$report['warning_sent']} alerte(s) warning\n";
                    }
                    if ($report['objectif_sent'] > 0) {
                        echo "   🎯 {$report['objectif_sent']} alerte(s) objectif\n";
                    }
                    if ($report['skipped_dedup'] > 0) {
                        echo "   ⏭️  {$report['skipped_dedup']} skipped (anti-spam)\n";
                    }
                    $totals['critical_sent'] += $report['critical_sent'];
                    $totals['warning_sent'] += $report['warning_sent'];
                    $totals['objectif_sent'] += $report['objectif_sent'];
                }

                // 2. Récap hebdo (lundi seulement)
                if (($isMonday || $forceWeekly) && !empty($settings['frequency_weekly'])) {
                    $weeklyReport = RentabiliteAlerts::checkAndNotifyWeekly($cabId);
                    if ($weeklyReport['weekly_sent'] > 0) {
                        echo "   📊 Récap hebdo envoyé à {$weeklyReport['weekly_sent']} destinataire(s)\n";
                        $totals['weekly_sent']++;
                    }
                }

                $totals['cabinets_checked']++;
            } catch (Throwable $e) {
                echo "   ❌ Erreur : " . $e->getMessage() . "\n";
                $totals['errors']++;
            }
            echo "\n";
        }

        // Synthèse
        echo "───────────────────────────────────────────────────────────\n";
        echo "📊 SYNTHÈSE\n";
        echo "  Cabinets traités : " . $totals['cabinets_checked'] . "\n";
        echo "  Cabinets skip    : " . $totals['cabinets_skipped'] . "\n";
        echo "  🔴 Critiques     : " . $totals['critical_sent'] . "\n";
        echo "  🟡 Warnings      : " . $totals['warning_sent'] . "\n";
        echo "  🎯 Objectifs     : " . $totals['objectif_sent'] . "\n";
        echo "  📊 Récaps hebdo  : " . $totals['weekly_sent'] . "\n";
        echo "  ❌ Erreurs       : " . $totals['errors'] . "\n";

        $duration = (int)((microtime(true) - $startTs) * 1000);
        echo "\n";
        echo "✓ Terminé en {$duration}ms\n";
        echo "═══════════════════════════════════════════════════════════\n";

        // Update cron_runs
        if ($runId) {
            $totalSent = $totals['critical_sent'] + $totals['warning_sent']
                       + $totals['objectif_sent'] + $totals['weekly_sent'];
            $finalStatus = $totals['errors'] > 0 ? 'partial' : 'success';
            try {
                $db->prepare("UPDATE cron_runs
                              SET status = ?, finished_at = NOW(),
                                  duration_ms = ?, items_processed = ?, items_failed = ?
                              WHERE id = ?")
                   ->execute([$finalStatus, $duration, $totalSent, $totals['errors'], $runId]);
            } catch (Throwable $e) {
                // Ignore
            }
        }

        exit;
    }

    /**
     * GET /cabinet/rentabilite-alerts/test
     * Lance un check manuel pour le cabinet courant (utilisateur cabinet_admin).
     */
    public function testNow(): void
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        if (($user['role_name'] ?? '') !== 'cabinet_admin' && empty($user['is_super_admin'])) {
            flash('error', '🔒 Réservé aux administrateurs.');
            redirect('/dashboard');
        }
        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');

        Csrf::validate();

        $settings = RentabiliteAlerts::getSettings($cabinetId);
        if (empty($settings['enabled'])) {
            flash('warning', '⚠️ Les notifications ne sont pas activées. Activez-les puis testez à nouveau.');
            redirect('/parametrage/notifs-rentabilite');
        }

        $report = RentabiliteAlerts::checkAndNotifyDaily($cabinetId);
        $isMonday = (int)date('N') === 1;
        if (!empty($settings['frequency_weekly']) && $isMonday) {
            $weeklyReport = RentabiliteAlerts::checkAndNotifyWeekly($cabinetId);
            $report['weekly_sent'] = $weeklyReport['weekly_sent'] ?? 0;
        }

        $totalSent = ($report['critical_sent'] ?? 0)
                   + ($report['warning_sent'] ?? 0)
                   + ($report['objectif_sent'] ?? 0)
                   + ($report['weekly_sent'] ?? 0);

        if ($totalSent === 0) {
            $skipped = $report['skipped_dedup'] ?? 0;
            if ($skipped > 0) {
                flash('info', "ℹ️ $skipped alerte(s) déjà envoyée(s) récemment (anti-spam 7 jours).");
            } else {
                flash('success', '✅ Aucune alerte à envoyer. Tous vos clients sont OK.');
            }
        } else {
            $msg = "✅ $totalSent notification(s) envoyée(s) :";
            if ($report['critical_sent'] > 0) $msg .= " {$report['critical_sent']} critique(s),";
            if ($report['warning_sent'] > 0)  $msg .= " {$report['warning_sent']} warning(s),";
            if ($report['objectif_sent'] > 0) $msg .= " {$report['objectif_sent']} objectif(s),";
            $msg = rtrim($msg, ',') . '.';
            flash('success', $msg);
        }

        redirect('/parametrage/notifs-rentabilite');
    }
}
