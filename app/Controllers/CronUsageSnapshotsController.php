<?php
/**
 * CabExpert — Cron quotidien snapshot d'usage par cabinet (Lot 3 cabinet admin).
 *
 * Route : GET /cron/usage-snapshots?key=...
 *
 * À configurer sur cron-job.org : 1× par jour à 02h00.
 * Pour chaque cabinet actif, prend un snapshot dans cabinet_usage_snapshots
 * et déclenche les alertes seuils 80% / 100% si dépassés.
 */

class CronUsageSnapshotsController
{
    public function run(): void
    {
        // Vérification clé
        $appConfig = require CONFIG_PATH . '/app.php';
        $expectedKey = $appConfig['cron_key'] ?? '';
        $providedKey = $_GET['key'] ?? '';
        if (empty($expectedKey) || !hash_equals($expectedKey, $providedKey)) {
            http_response_code(403);
            echo '403 — Forbidden';
            return;
        }

        $startedAt = microtime(true);

        $db = Database::getInstance();
        $stmt = $db->query("SELECT id, name FROM cabinets WHERE deleted_at IS NULL AND status IN ('active','trial')");
        $cabinets = $stmt->fetchAll();

        $stats = [
            'total'    => count($cabinets),
            'snapshot' => 0,
            'alerts'   => 0,
            'errors'   => 0,
        ];
        $alertDetails = [];

        foreach ($cabinets as $cab) {
            $cabId = (int)$cab['id'];

            // 1. Enregistrer le snapshot
            if (class_exists('UsageSnapshot')) {
                $ok = UsageSnapshot::record($cabId);
                if ($ok) {
                    $stats['snapshot']++;
                } else {
                    $stats['errors']++;
                    continue;
                }

                // 2. Vérifier les alertes seuils
                $alerts = UsageSnapshot::checkAlerts($cabId);
                foreach ($alerts as $a) {
                    $stats['alerts']++;
                    $alertDetails[] = [
                        'cabinet_id'   => $cabId,
                        'cabinet_name' => $cab['name'],
                        'quota_key'    => $a['quota_key'],
                        'threshold'    => $a['threshold'],
                        'pct'          => $a['pct'],
                        'usage'        => $a['usage'],
                        'quota'        => $a['quota'],
                    ];

                    // Notifier les super admins
                    $this->notifySuperAdmins($cabId, (string)$cab['name'], $a);
                }
            }
        }

        // Logger dans cron_runs (table existante)
        try {
            $db->prepare("INSERT INTO cron_runs (cron_name, started_at, finished_at, summary, success) VALUES (?, FROM_UNIXTIME(?), NOW(), ?, 1)")
                ->execute([
                    'usage-snapshots',
                    (int)$startedAt,
                    json_encode($stats, JSON_UNESCAPED_UNICODE),
                ]);
        } catch (\Throwable $e) {}

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'       => true,
            'duration' => round(microtime(true) - $startedAt, 2),
            'stats'    => $stats,
            'alerts'   => $alertDetails,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Crée une notification pour tous les super admins quand un cabinet dépasse un seuil.
     */
    private function notifySuperAdmins(int $cabinetId, string $cabinetName, array $alert): void
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->query("SELECT id FROM users WHERE is_super_admin = 1 AND status = 'active' AND deleted_at IS NULL");
            $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $threshold = (int)$alert['threshold'];
            $emoji  = $threshold >= 100 ? '🔴' : '🟡';
            $level  = $threshold >= 100 ? 'danger' : 'warning';
            $title  = "$emoji Cabinet $cabinetName : quota " . $alert['quota_key'] . " à {$alert['pct']}%";
            $msg    = "{$alert['usage']} / {$alert['quota']} — seuil {$threshold}% atteint.";
            $link   = "/platform/cabinets/quotas?id={$cabinetId}";

            foreach ($admins as $adminId) {
                if (class_exists('Notification')) {
                    Notification::create([
                        'user_id'    => (int)$adminId,
                        'cabinet_id' => null, // notification super admin (pas attachée au cabinet du user)
                        'type'       => $level,
                        'title'      => $title,
                        'message'    => $msg,
                        'link'       => $link,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            error_log('[CronUsageSnapshots] notify failed: ' . $e->getMessage());
        }
    }
}
