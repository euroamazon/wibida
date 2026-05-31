<?php
/**
 * CabExpert — Gestion quota + logs des extractions IA par cabinet.
 *
 * Workflow :
 *   1. Avant l'appel API : checkAndReserve($cabinetId, $userId)
 *   2. Si OK → appel à AiExtractor::extract(...)
 *   3. Après l'appel : logExtraction($context, $result)
 *
 * Usage :
 *   $check = AiQuotaManager::checkAndReserve($cabinetId, $userId);
 *   if (!$check['allowed']) return ['error' => $check['reason']];
 *   $result = AiExtractor::extract($file, $section);
 *   AiQuotaManager::logExtraction([
 *       'cabinet_id' => $cabinetId, 'user_id' => $userId,
 *       'source' => 'cabinet', 'section' => $section,
 *       'file_name' => basename($file), 'file_size_kb' => filesize($file)/1024,
 *       'started_at' => $startTs,
 *   ], $result);
 */
class AiQuotaManager
{
    /** Seuil d'alerte (% du quota) pour notifications */
    const ALERT_THRESHOLD_PCT = 80;

    /**
     * Vérifie si le cabinet peut faire une extraction supplémentaire.
     *
     * @return array  ['allowed' => bool, 'reason' => ?string, 'used' => int, 'quota' => int, 'remaining' => int]
     */
    public static function checkAndReserve(int $cabinetId, ?int $userId = null): array
    {
        if ($cabinetId <= 0) {
            return ['allowed' => false, 'reason' => 'Cabinet invalide', 'used' => 0, 'quota' => 0, 'remaining' => 0];
        }

        $db = Database::getInstance();

        // 1. Charger le quota du cabinet
        $stmt = $db->prepare("SELECT ai_quota_monthly, plan, status FROM cabinets WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $cab = $stmt->fetch();
        if (!$cab) {
            return ['allowed' => false, 'reason' => 'Cabinet introuvable', 'used' => 0, 'quota' => 0, 'remaining' => 0];
        }
        if (($cab['status'] ?? 'active') !== 'active') {
            return ['allowed' => false, 'reason' => 'Cabinet inactif', 'used' => 0, 'quota' => 0, 'remaining' => 0];
        }

        $quota = (int)$cab['ai_quota_monthly'];

        // Quota = 0 → illimité (plan enterprise)
        if ($quota === 0) {
            $used = self::countMonthUsage($cabinetId);
            return [
                'allowed'   => true,
                'reason'    => null,
                'used'      => $used,
                'quota'     => 0,
                'remaining' => -1, // -1 = illimité
                'unlimited' => true,
            ];
        }

        // 2. Compter les extractions du mois courant
        $used = self::countMonthUsage($cabinetId);
        $remaining = max(0, $quota - $used);

        if ($used >= $quota) {
            return [
                'allowed'   => false,
                'reason'    => "Quota mensuel d'extractions IA atteint ($used / $quota). Contactez votre administrateur.",
                'used'      => $used,
                'quota'     => $quota,
                'remaining' => 0,
            ];
        }

        return [
            'allowed'    => true,
            'reason'     => null,
            'used'       => $used,
            'quota'      => $quota,
            'remaining'  => $remaining,
            'pct_used'   => round(($used / $quota) * 100, 1),
            'unlimited'  => false,
        ];
    }

    /**
     * Log une extraction (succès ou échec) dans ai_extraction_logs.
     *
     * @param array $context  ['cabinet_id', 'user_id', 'source', 'section', 'file_name', 'file_size_kb', 'file_hash', 'started_at']
     * @param array $result   Résultat de AiExtractor::extract (avec success, cost_eur, etc.)
     * @return int|null  ID du log inséré
     */
    public static function logExtraction(array $context, array $result): ?int
    {
        $db = Database::getInstance();

        try {
            $startedAt = (float)($context['started_at'] ?? microtime(true));
            $responseMs = (int)round((microtime(true) - $startedAt) * 1000);

            $entriesCount = 0;
            if (!empty($result['entries']) && is_array($result['entries'])) {
                $entriesCount = count($result['entries']);
            }

            $stmt = $db->prepare("
                INSERT INTO ai_extraction_logs (
                    cabinet_id, user_id, source, section,
                    file_name, file_size_kb, file_hash, model,
                    tokens_in, tokens_out, cost_eur,
                    success, error_message, raw_response,
                    confidence, entries_count, response_time_ms,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                (int)($context['cabinet_id'] ?? 0),
                isset($context['user_id']) ? (int)$context['user_id'] : null,
                (string)($context['source'] ?? 'cabinet'),
                isset($context['section']) ? mb_substr((string)$context['section'], 0, 20) : null,
                isset($context['file_name']) ? mb_substr((string)$context['file_name'], 0, 255) : null,
                isset($context['file_size_kb']) ? (int)$context['file_size_kb'] : null,
                isset($context['file_hash']) ? mb_substr((string)$context['file_hash'], 0, 64) : null,
                isset($result['model']) ? mb_substr((string)$result['model'], 0, 100) : null,
                isset($result['tokens_in']) ? (int)$result['tokens_in'] : null,
                isset($result['tokens_out']) ? (int)$result['tokens_out'] : null,
                isset($result['cost_eur']) ? (float)$result['cost_eur'] : null,
                !empty($result['success']) ? 1 : 0,
                isset($result['error']) ? mb_substr((string)$result['error'], 0, 500) : null,
                // Stocker raw response (max 50KB pour ne pas exploser la BDD)
                isset($result['raw']) ? mb_substr((string)$result['raw'], 0, 50000) : null,
                isset($result['confidence']) ? (int)$result['confidence'] : null,
                $entriesCount,
                $responseMs,
            ]);
            return (int)$db->lastInsertId();
        } catch (Throwable $e) {
            // Logging défensif : si échec, on log dans error_log mais on ne casse pas l'app
            error_log('[CabExpert] AiQuotaManager::logExtraction failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Compte les extractions RÉUSSIES du mois courant pour un cabinet.
     * (Les échecs ne sont pas comptés dans le quota — fair-play)
     */
    public static function countMonthUsage(int $cabinetId): int
    {
        $db = Database::getInstance();
        $monthStart = date('Y-m-01 00:00:00');
        $monthEnd = date('Y-m-t 23:59:59');

        try {
            $stmt = $db->prepare("
                SELECT COUNT(*)
                FROM ai_extraction_logs
                WHERE cabinet_id = ?
                  AND success = 1
                  AND created_at BETWEEN ? AND ?
            ");
            $stmt->execute([$cabinetId, $monthStart, $monthEnd]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Récupère les stats détaillées d'usage IA pour un cabinet.
     *
     * @return array  ['used_month', 'quota_month', 'pct', 'cost_month_eur', 'avg_confidence',
     *                 'success_rate', 'top_users', 'last_extractions', 'monthly_trend']
     */
    public static function getCabinetStats(int $cabinetId): array
    {
        $db = Database::getInstance();
        $monthStart = date('Y-m-01 00:00:00');

        // 1. Quota
        $stmt = $db->prepare("SELECT ai_quota_monthly FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $quota = (int)$stmt->fetchColumn();

        // 2. Stats du mois
        try {
            $stmt = $db->prepare("
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) AS nb_success,
                    SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) AS nb_failed,
                    COALESCE(SUM(cost_eur), 0) AS cost_month,
                    COALESCE(AVG(CASE WHEN success = 1 THEN confidence END), 0) AS avg_confidence,
                    COALESCE(AVG(response_time_ms), 0) AS avg_time_ms
                FROM ai_extraction_logs
                WHERE cabinet_id = ? AND created_at >= ?
            ");
            $stmt->execute([$cabinetId, $monthStart]);
            $stats = $stmt->fetch() ?: [];
        } catch (Throwable $e) {
            $stats = [];
        }

        $total = (int)($stats['total'] ?? 0);
        $nbSuccess = (int)($stats['nb_success'] ?? 0);
        $nbFailed = (int)($stats['nb_failed'] ?? 0);
        $successRate = $total > 0 ? round(($nbSuccess / $total) * 100, 1) : 0;

        // 3. Top utilisateurs
        try {
            $stmt = $db->prepare("
                SELECT u.id, u.first_name, u.last_name, COUNT(l.id) AS nb_extractions,
                       COALESCE(AVG(l.confidence), 0) AS avg_conf
                FROM ai_extraction_logs l
                JOIN users u ON u.id = l.user_id
                WHERE l.cabinet_id = ? AND l.created_at >= ? AND l.success = 1
                GROUP BY u.id
                ORDER BY nb_extractions DESC
                LIMIT 5
            ");
            $stmt->execute([$cabinetId, $monthStart]);
            $topUsers = $stmt->fetchAll();
        } catch (Throwable $e) {
            $topUsers = [];
        }

        // 4. Dernières extractions (10)
        try {
            $stmt = $db->prepare("
                SELECT l.*, CONCAT(u.first_name, ' ', u.last_name) AS user_name
                FROM ai_extraction_logs l
                LEFT JOIN users u ON u.id = l.user_id
                WHERE l.cabinet_id = ?
                ORDER BY l.id DESC
                LIMIT 10
            ");
            $stmt->execute([$cabinetId]);
            $lastExtractions = $stmt->fetchAll();
        } catch (Throwable $e) {
            $lastExtractions = [];
        }

        // 5. Tendance 6 mois
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $mStart = date('Y-m-01', strtotime("-$i months"));
            $mEnd = date('Y-m-t 23:59:59', strtotime("-$i months"));
            try {
                $stmt = $db->prepare("SELECT COUNT(*) FROM ai_extraction_logs WHERE cabinet_id = ? AND success = 1 AND created_at BETWEEN ? AND ?");
                $stmt->execute([$cabinetId, $mStart, $mEnd]);
                $count = (int)$stmt->fetchColumn();
            } catch (Throwable $e) {
                $count = 0;
            }
            $moisFr = ['', 'Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
            $monthly[] = [
                'short' => $moisFr[(int)date('n', strtotime($mStart))] ?? '',
                'count' => $count,
            ];
        }

        return [
            'used_month'      => $nbSuccess,
            'quota_month'     => $quota,
            'unlimited'       => $quota === 0,
            'pct'             => $quota > 0 ? round(($nbSuccess / $quota) * 100, 1) : 0,
            'remaining'       => $quota > 0 ? max(0, $quota - $nbSuccess) : -1,
            'total_calls'     => $total,
            'nb_success'      => $nbSuccess,
            'nb_failed'       => $nbFailed,
            'success_rate'    => $successRate,
            'cost_month_eur'  => round((float)($stats['cost_month'] ?? 0), 4),
            'avg_confidence'  => round((float)($stats['avg_confidence'] ?? 0), 1),
            'avg_time_ms'     => (int)round((float)($stats['avg_time_ms'] ?? 0)),
            'top_users'       => $topUsers,
            'last_extractions'=> $lastExtractions,
            'monthly_trend'   => $monthly,
        ];
    }

    /**
     * Stats globales plateforme (super admin).
     */
    public static function getPlatformStats(): array
    {
        $db = Database::getInstance();
        $monthStart = date('Y-m-01 00:00:00');

        try {
            // Total mois
            $stmt = $db->prepare("
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) AS nb_success,
                    COALESCE(SUM(cost_eur), 0) AS cost_month,
                    COUNT(DISTINCT cabinet_id) AS cabinets_actifs
                FROM ai_extraction_logs
                WHERE created_at >= ?
            ");
            $stmt->execute([$monthStart]);
            $globalStats = $stmt->fetch() ?: [];

            // Top 10 cabinets consommateurs
            $stmt = $db->prepare("
                SELECT c.id, c.name, c.plan, c.ai_quota_monthly,
                       COUNT(l.id) AS nb_calls,
                       SUM(CASE WHEN l.success = 1 THEN 1 ELSE 0 END) AS nb_success,
                       COALESCE(SUM(l.cost_eur), 0) AS cost
                FROM cabinets c
                LEFT JOIN ai_extraction_logs l ON l.cabinet_id = c.id AND l.created_at >= ?
                WHERE c.deleted_at IS NULL
                GROUP BY c.id
                HAVING nb_calls > 0
                ORDER BY nb_calls DESC
                LIMIT 10
            ");
            $stmt->execute([$monthStart]);
            $topCabinets = $stmt->fetchAll();
        } catch (Throwable $e) {
            $globalStats = [];
            $topCabinets = [];
        }

        return [
            'month_total'      => (int)($globalStats['total'] ?? 0),
            'month_success'    => (int)($globalStats['nb_success'] ?? 0),
            'month_cost_eur'   => round((float)($globalStats['cost_month'] ?? 0), 4),
            'cabinets_actifs'  => (int)($globalStats['cabinets_actifs'] ?? 0),
            'top_cabinets'     => $topCabinets,
        ];
    }

    /**
     * Hash SHA256 d'un fichier (pour cache éventuel Lot 3).
     */
    public static function hashFile(string $filePath): ?string
    {
        if (!is_file($filePath)) return null;
        try {
            return hash_file('sha256', $filePath) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Vérifie si un cabinet a atteint son seuil d'alerte (par défaut 80%).
     */
    public static function isNearLimit(int $cabinetId): bool
    {
        $check = self::checkAndReserve($cabinetId);
        if (!empty($check['unlimited'])) return false;
        $pct = $check['pct_used'] ?? 0;
        return $pct >= self::ALERT_THRESHOLD_PCT;
    }
}
