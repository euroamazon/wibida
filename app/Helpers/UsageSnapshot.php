<?php
/**
 * CabExpert — Snapshots d'usage (Lot 3 cabinet admin).
 *
 * Lit/écrit dans cabinet_usage_snapshots.
 * Utilisé par :
 *  - le cron cron-usage-snapshots (1×/jour) pour stocker l'état
 *  - l'onglet Quotas du super admin pour tracer les courbes
 */

class UsageSnapshot
{
    /**
     * Crée ou met à jour le snapshot du jour pour un cabinet.
     */
    public static function record(int $cabinetId): bool
    {
        try {
            $usage = CabinetOverrideService::currentUsage($cabinetId);
            $quotas = CabinetOverrideService::effectiveQuotas($cabinetId);

            $db = Database::getInstance();
            $db->prepare("
                INSERT INTO cabinet_usage_snapshots
                    (cabinet_id, snapshot_date, users_count, clients_count, storage_mb,
                     invoices_count, emails_count, ai_extractions, quotas_json)
                VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    users_count    = VALUES(users_count),
                    clients_count  = VALUES(clients_count),
                    storage_mb     = VALUES(storage_mb),
                    invoices_count = VALUES(invoices_count),
                    emails_count   = VALUES(emails_count),
                    ai_extractions = VALUES(ai_extractions),
                    quotas_json    = VALUES(quotas_json)
            ")->execute([
                $cabinetId,
                $usage['users']          ?? 0,
                $usage['clients']        ?? 0,
                $usage['storage_mb']     ?? 0,
                $usage['invoices_month'] ?? 0,
                $usage['emails_month']   ?? 0,
                $usage['ai_extractions'] ?? 0,
                json_encode($quotas, JSON_UNESCAPED_UNICODE),
            ]);
            return true;
        } catch (\Throwable $e) {
            error_log('[UsageSnapshot] record failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Snapshots des N derniers jours pour un cabinet.
     * Renvoie un tableau de lignes ordonnées par date croissante.
     */
    public static function trend(int $cabinetId, int $days = 90): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT snapshot_date, users_count, clients_count, storage_mb,
                       invoices_count, emails_count, ai_extractions
                FROM cabinet_usage_snapshots
                WHERE cabinet_id = ?
                  AND snapshot_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                ORDER BY snapshot_date ASC
            ");
            $stmt->execute([$cabinetId, $days]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            error_log('[UsageSnapshot] trend failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Snapshots agrégés par mois (12 derniers mois).
     * Pour chaque mois : valeurs du dernier snapshot du mois.
     */
    public static function monthlyTrend(int $cabinetId, int $months = 12): array
    {
        try {
            $db = Database::getInstance();
            // Pour chaque mois, on prend la dernière entrée du mois
            $stmt = $db->prepare("
                SELECT s.*
                FROM cabinet_usage_snapshots s
                INNER JOIN (
                    SELECT DATE_FORMAT(snapshot_date, '%Y-%m') AS ym, MAX(snapshot_date) AS mx
                    FROM cabinet_usage_snapshots
                    WHERE cabinet_id = ?
                      AND snapshot_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
                    GROUP BY ym
                ) m ON s.snapshot_date = m.mx
                WHERE s.cabinet_id = ?
                ORDER BY s.snapshot_date ASC
            ");
            $stmt->execute([$cabinetId, $months, $cabinetId]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            error_log('[UsageSnapshot] monthlyTrend failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Snapshots agrégés sur tous les cabinets : somme par jour.
     * Pour le futur tableau de bord global super admin.
     */
    public static function globalTrend(int $days = 30): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT snapshot_date,
                       SUM(users_count)    AS total_users,
                       SUM(clients_count)  AS total_clients,
                       SUM(storage_mb)     AS total_storage_mb,
                       SUM(invoices_count) AS total_invoices,
                       COUNT(DISTINCT cabinet_id) AS active_cabinets
                FROM cabinet_usage_snapshots
                WHERE snapshot_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                GROUP BY snapshot_date
                ORDER BY snapshot_date ASC
            ");
            $stmt->execute([$days]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            error_log('[UsageSnapshot] globalTrend failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Vérifie les seuils 80% et 100% et déclenche une notif super admin si pas déjà fait
     * dans les 7 derniers jours pour ce quota.
     */
    public static function checkAlerts(int $cabinetId): array
    {
        $alerts = [];
        try {
            $usage  = CabinetOverrideService::currentUsage($cabinetId);
            $quotas = CabinetOverrideService::effectiveQuotas($cabinetId);

            $map = [
                'max_users'          => 'users',
                'max_storage_mb'     => 'storage_mb',
                'max_clients'        => 'clients',
                'max_invoices_month' => 'invoices_month',
                'max_emails_month'   => 'emails_month',
                'max_ai_extractions' => 'ai_extractions',
            ];

            $db = Database::getInstance();

            foreach ($map as $quotaKey => $usageKey) {
                $q = (int)($quotas[$quotaKey] ?? 0);
                $u = (int)($usage[$usageKey] ?? 0);
                if ($q <= 0) continue;
                $pct = $u * 100 / $q;

                $threshold = null;
                if ($pct >= 100) $threshold = 100;
                elseif ($pct >= 80) $threshold = 80;
                else continue;

                // Vérifier qu'on n'a pas déjà alerté dans les 7 derniers jours pour ce seuil
                $stmt = $db->prepare("
                    SELECT id FROM cabinet_quota_alerts
                    WHERE cabinet_id = ? AND quota_key = ? AND threshold = ?
                      AND notified_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    LIMIT 1
                ");
                $stmt->execute([$cabinetId, $quotaKey, $threshold]);
                if ($stmt->fetch()) continue; // déjà notifié récemment

                // Logger l'alerte
                $db->prepare("INSERT INTO cabinet_quota_alerts (cabinet_id, quota_key, threshold, usage_value, quota_value) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$cabinetId, $quotaKey, $threshold, $u, $q]);

                $alerts[] = [
                    'quota_key' => $quotaKey,
                    'threshold' => $threshold,
                    'usage'     => $u,
                    'quota'     => $q,
                    'pct'       => round($pct, 1),
                ];
            }
        } catch (\Throwable $e) {
            error_log('[UsageSnapshot] checkAlerts failed: ' . $e->getMessage());
        }
        return $alerts;
    }
}
