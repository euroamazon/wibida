<?php
/**
 * CabExpert — Cache des extractions IA par hash de fichier.
 *
 * Si un cabinet ré-extrait un fichier identique (même SHA256) dans la même
 * section, on retourne le résultat précédent → gratuit + instantané.
 *
 * Usage typique :
 *   $cached = AiExtractionCache::lookup($cabinetId, $fileHash, $section);
 *   if ($cached) {
 *       return $cached;  // hit !
 *   }
 *   $result = AiExtractor::extract($file, $section);
 *   if ($result['success']) {
 *       AiExtractionCache::store($cabinetId, $fileHash, $section, $result);
 *   }
 */
class AiExtractionCache
{
    /**
     * Cherche un résultat en cache.
     * Si trouvé : incrémente hits_count + last_hit_at, retourne le résultat.
     *
     * @return array|null  Résultat enrichi ['success' => true, 'entries' => ..., 'from_cache' => true]
     */
    public static function lookup(int $cabinetId, string $fileHash, string $section): ?array
    {
        if ($cabinetId <= 0 || empty($fileHash)) return null;

        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT result_json, confidence, entries_count
                FROM ai_extraction_cache
                WHERE cabinet_id = ? AND file_hash = ? AND section = ?
                LIMIT 1
            ");
            $stmt->execute([$cabinetId, $fileHash, $section]);
            $row = $stmt->fetch();
            if (!$row) return null;

            // Décoder le JSON
            $result = json_decode((string)$row['result_json'], true);
            if (!is_array($result)) return null;

            // Marquer comme cache hit
            $result['from_cache'] = true;
            $result['cached_confidence'] = (int)($row['confidence'] ?? 0);

            // Incrémenter compteur
            try {
                $db->prepare("
                    UPDATE ai_extraction_cache
                    SET hits_count = hits_count + 1, last_hit_at = NOW()
                    WHERE cabinet_id = ? AND file_hash = ? AND section = ?
                ")->execute([$cabinetId, $fileHash, $section]);
            } catch (Throwable $e) {
                // Ignorer
            }

            return $result;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Stocke un résultat en cache (uniquement les succès).
     */
    public static function store(int $cabinetId, string $fileHash, string $section, array $result): bool
    {
        if ($cabinetId <= 0 || empty($fileHash)) return false;
        if (empty($result['success'])) return false; // ne pas cacher les échecs

        // Limiter la taille du JSON stocké (1 MB max — assez large)
        $json = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || strlen($json) > 1000000) {
            return false;
        }

        $db = Database::getInstance();
        try {
            // INSERT ON DUPLICATE pour idempotence
            $db->prepare("
                INSERT INTO ai_extraction_cache (cabinet_id, file_hash, section, result_json, confidence, entries_count)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    result_json = VALUES(result_json),
                    confidence = VALUES(confidence),
                    entries_count = VALUES(entries_count)
            ")->execute([
                $cabinetId,
                $fileHash,
                $section,
                $json,
                isset($result['confidence']) ? (int)$result['confidence'] : null,
                !empty($result['entries']) && is_array($result['entries']) ? count($result['entries']) : 0,
            ]);
            return true;
        } catch (Throwable $e) {
            error_log('[CabExpert] AiExtractionCache::store failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Stats du cache pour un cabinet : nb entrées, total hits, économies estimées.
     */
    public static function getCabinetCacheStats(int $cabinetId): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT
                    COUNT(*) AS nb_entries,
                    COALESCE(SUM(hits_count), 0) AS total_hits,
                    COALESCE(MAX(created_at), NULL) AS oldest,
                    COALESCE(MAX(last_hit_at), NULL) AS last_hit
                FROM ai_extraction_cache
                WHERE cabinet_id = ?
            ");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch() ?: [];
            return [
                'nb_entries'  => (int)($row['nb_entries'] ?? 0),
                'total_hits'  => (int)($row['total_hits'] ?? 0),
                'last_hit'    => $row['last_hit'] ?? null,
                'oldest'      => $row['oldest'] ?? null,
            ];
        } catch (Throwable $e) {
            return ['nb_entries' => 0, 'total_hits' => 0, 'last_hit' => null, 'oldest' => null];
        }
    }

    /**
     * Vide le cache d'un cabinet (action admin).
     */
    public static function clearForCabinet(int $cabinetId): int
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("DELETE FROM ai_extraction_cache WHERE cabinet_id = ?");
            $stmt->execute([$cabinetId]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            return 0;
        }
    }
}
