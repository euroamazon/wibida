<?php
/**
 * CabExpert — Gestionnaire de queue async pour extractions IA.
 *
 * Workflow :
 *   1. createJob() — sauve le fichier + crée job 'pending'
 *   2. Cron processNextJobs() — traite les jobs un par un
 *   3. getJobStatus() — pour le polling JS côté UI
 */
class AiJobQueue
{
    /** Nombre max de tentatives avant marquer 'failed' */
    const MAX_ATTEMPTS = 3;

    /** Nombre max de jobs traités par run de cron */
    const MAX_JOBS_PER_RUN = 5;

    /** Sous-dossier dans UPLOAD_PATH où stocker les fichiers en queue */
    const STORAGE_SUBDIR = 'ai_jobs';

    /**
     * Crée un nouveau job depuis un fichier uploadé via $_FILES.
     *
     * @return array  ['success' => bool, 'job_id' => int|null, 'error' => ?string]
     */
    public static function createJob(int $cabinetId, int $userId, array $uploadedFile, string $section): array
    {
        if ($cabinetId <= 0 || $userId <= 0) {
            return ['success' => false, 'error' => 'Cabinet/utilisateur invalide'];
        }
        if (empty($uploadedFile) || ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Fichier invalide'];
        }

        // 1. Sauve le fichier dans un emplacement persistant
        $storage = self::getStoragePath($cabinetId);
        if (!is_dir($storage)) {
            if (!@mkdir($storage, 0755, true)) {
                return ['success' => false, 'error' => 'Impossible de créer le dossier de stockage'];
            }
        }

        $ext = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
        $allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowedExts, true)) {
            return ['success' => false, 'error' => 'Format non supporté'];
        }

        // Nom unique pour éviter collisions
        $uniqueName = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $fullPath = $storage . '/' . $uniqueName;

        if (!@move_uploaded_file($uploadedFile['tmp_name'], $fullPath)) {
            return ['success' => false, 'error' => 'Erreur sauvegarde fichier'];
        }
        @chmod($fullPath, 0644);

        // Calcul hash SHA256 (utile pour cache + dédoublonnage)
        $fileHash = hash_file('sha256', $fullPath) ?: null;

        // 2. Crée l'entrée job en BDD
        $relativePath = self::STORAGE_SUBDIR . '/' . $cabinetId . '/' . $uniqueName;
        $db = Database::getInstance();

        try {
            $stmt = $db->prepare("
                INSERT INTO ai_extraction_jobs
                  (cabinet_id, user_id, status, section, file_path, file_name, file_size_kb, file_hash, created_at)
                VALUES (?, ?, 'pending', ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $cabinetId,
                $userId,
                mb_substr($section, 0, 20),
                $relativePath,
                mb_substr($uploadedFile['name'], 0, 255),
                (int)round($uploadedFile['size'] / 1024),
                $fileHash,
            ]);
            $jobId = (int)$db->lastInsertId();

            return ['success' => true, 'job_id' => $jobId];
        } catch (Throwable $e) {
            // Cleanup fichier si insertion échoue
            @unlink($fullPath);
            return ['success' => false, 'error' => 'Erreur DB : ' . $e->getMessage()];
        }
    }

    /**
     * Récupère le statut d'un job (pour polling JS).
     *
     * @return array|null  null si non trouvé / accès refusé
     */
    public static function getJobStatus(int $jobId, int $cabinetId): ?array
    {
        if ($jobId <= 0 || $cabinetId <= 0) return null;

        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT id, cabinet_id, user_id, status, section, file_name, file_size_kb,
                       entries_count, confidence, cost_eur, error_message, attempts,
                       result_json, processing_started_at, processed_at, created_at
                FROM ai_extraction_jobs
                WHERE id = ? AND cabinet_id = ?
                LIMIT 1
            ");
            $stmt->execute([$jobId, $cabinetId]);
            $job = $stmt->fetch();
            if (!$job) return null;

            // Décoder result_json si présent
            $result = null;
            if (!empty($job['result_json'])) {
                $decoded = json_decode((string)$job['result_json'], true);
                if (is_array($decoded)) $result = $decoded;
            }

            // Position dans la queue (si pending)
            $queuePosition = null;
            if ($job['status'] === 'pending') {
                $stmt = $db->prepare("
                    SELECT COUNT(*) FROM ai_extraction_jobs
                    WHERE status = 'pending' AND id <= ?
                ");
                $stmt->execute([$jobId]);
                $queuePosition = (int)$stmt->fetchColumn();
            }

            // Calcul wait_seconds si processing
            $processingDuration = null;
            if ($job['status'] === 'processing' && !empty($job['processing_started_at'])) {
                $processingDuration = time() - strtotime($job['processing_started_at']);
            }

            return [
                'id'                  => (int)$job['id'],
                'status'              => $job['status'],
                'section'             => $job['section'],
                'file_name'           => $job['file_name'],
                'file_size_kb'        => (int)$job['file_size_kb'],
                'entries_count'       => $job['entries_count'] !== null ? (int)$job['entries_count'] : null,
                'confidence'          => $job['confidence'] !== null ? (int)$job['confidence'] : null,
                'cost_eur'            => $job['cost_eur'] !== null ? (float)$job['cost_eur'] : null,
                'error_message'       => $job['error_message'],
                'attempts'            => (int)$job['attempts'],
                'queue_position'      => $queuePosition,
                'processing_duration' => $processingDuration,
                'created_at'          => $job['created_at'],
                'processed_at'        => $job['processed_at'],
                'result'              => $result,
            ];
        } catch (Throwable $e) {
            error_log('[CabExpert] AiJobQueue::getJobStatus failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Liste les jobs récents d'un cabinet (pour page historique).
     */
    public static function listRecentJobs(int $cabinetId, int $limit = 20): array
    {
        if ($cabinetId <= 0) return [];
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT j.id, j.status, j.section, j.file_name, j.entries_count, j.confidence,
                       j.cost_eur, j.error_message, j.created_at, j.processed_at,
                       CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) AS user_name
                FROM ai_extraction_jobs j
                LEFT JOIN users u ON u.id = j.user_id
                WHERE j.cabinet_id = ?
                ORDER BY j.id DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Compte les jobs pending d'un cabinet (pour badge sidebar éventuel).
     */
    public static function countPending(int $cabinetId): int
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM ai_extraction_jobs
                WHERE cabinet_id = ? AND status IN ('pending','processing')
            ");
            $stmt->execute([$cabinetId]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Traite les N prochains jobs en attente (appelé par cron).
     *
     * @return array  Rapport ['processed' => int, 'success' => int, 'failed' => int, 'details' => [...]]
     */
    public static function processNextJobs(int $maxJobs = 0): array
    {
        if ($maxJobs <= 0) $maxJobs = self::MAX_JOBS_PER_RUN;

        $db = Database::getInstance();
        $report = ['processed' => 0, 'success' => 0, 'failed' => 0, 'details' => []];

        // Récupérer les jobs pending les plus anciens
        try {
            $stmt = $db->prepare("
                SELECT id FROM ai_extraction_jobs
                WHERE status = 'pending' AND attempts < ?
                ORDER BY id ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, self::MAX_ATTEMPTS, PDO::PARAM_INT);
            $stmt->bindValue(2, $maxJobs, PDO::PARAM_INT);
            $stmt->execute();
            $jobIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            return $report;
        }

        if (empty($jobIds)) return $report;

        foreach ($jobIds as $jobId) {
            $jobId = (int)$jobId;
            $result = self::processOneJob($jobId);
            $report['processed']++;
            if (!empty($result['success'])) {
                $report['success']++;
            } else {
                $report['failed']++;
            }
            $report['details'][] = [
                'job_id'  => $jobId,
                'status'  => $result['status'] ?? 'unknown',
                'error'   => $result['error'] ?? null,
                'entries' => $result['entries_count'] ?? 0,
            ];
        }

        return $report;
    }

    /**
     * Traite un job précis (extraction réelle via AiExtractor).
     */
    public static function processOneJob(int $jobId): array
    {
        $db = Database::getInstance();

        // 1. Charger job + lock optimiste : passer status à 'processing' uniquement si encore 'pending'
        $stmt = $db->prepare("
            UPDATE ai_extraction_jobs
            SET status = 'processing', processing_started_at = NOW(), attempts = attempts + 1
            WHERE id = ? AND status = 'pending'
        ");
        $stmt->execute([$jobId]);
        if ($stmt->rowCount() === 0) {
            // Quelqu'un l'a déjà pris ou job non pending
            return ['success' => false, 'status' => 'skipped', 'error' => 'Job non disponible (déjà traité ?)'];
        }

        // 2. Charger les détails
        $stmt = $db->prepare("SELECT * FROM ai_extraction_jobs WHERE id = ?");
        $stmt->execute([$jobId]);
        $job = $stmt->fetch();
        if (!$job) {
            return ['success' => false, 'status' => 'failed', 'error' => 'Job introuvable'];
        }

        // 3. Vérifier le fichier physique
        $fullPath = (defined('UPLOAD_PATH') ? UPLOAD_PATH : '') . '/' . $job['file_path'];
        if (!is_file($fullPath)) {
            self::markFailed($jobId, 'Fichier physique introuvable : ' . $job['file_path']);
            return ['success' => false, 'status' => 'failed', 'error' => 'Fichier introuvable'];
        }

        // 4. Tenter le cache
        $section = (string)$job['section'];
        $cabinetId = (int)$job['cabinet_id'];
        $fileHash = (string)$job['file_hash'];
        $fromCache = false;
        $result = null;

        if (class_exists('AiExtractionCache') && !empty($fileHash)) {
            $cached = AiExtractionCache::lookup($cabinetId, $fileHash, $section);
            if ($cached !== null) {
                $result = $cached;
                $fromCache = true;
            }
        }

        // 5. Si pas en cache : appel API
        if (!$fromCache) {
            // ---- BRANCHE GED : classement documentaire (au lieu d'extraction comptable) ----
            if ($section === 'ged_classify') {
                $gedResult = self::processGedClassification($jobId, $job, $fullPath, $cabinetId);
                return $gedResult;
            }

            try {
                $result = AiExtractor::extract($fullPath, $section);
            } catch (Throwable $e) {
                self::markFailed($jobId, 'Exception extraction : ' . $e->getMessage());
                return ['success' => false, 'status' => 'failed', 'error' => $e->getMessage()];
            }

            if (empty($result['success'])) {
                $errMsg = $result['error'] ?? 'Extraction échouée (raison inconnue)';
                // Si attempts < MAX, repasser en pending pour retry
                if ((int)$job['attempts'] < self::MAX_ATTEMPTS) {
                    $db->prepare("UPDATE ai_extraction_jobs SET status = 'pending', error_message = ? WHERE id = ?")
                       ->execute([mb_substr($errMsg, 0, 500), $jobId]);
                    return ['success' => false, 'status' => 'retry', 'error' => $errMsg];
                }
                self::markFailed($jobId, $errMsg);
                return ['success' => false, 'status' => 'failed', 'error' => $errMsg];
            }

            // Stocker en cache si succès
            if (class_exists('AiExtractionCache') && !empty($fileHash)) {
                AiExtractionCache::store($cabinetId, $fileHash, $section, $result);
            }
        }

        // 6. Validation ICE marocaine côté entries
        if (!empty($result['entries']) && is_array($result['entries'])) {
            foreach ($result['entries'] as &$entry) {
                if (!empty($entry['tiers_ice'])) {
                    $entry['ice_valid'] = self::validateMoroccanIce((string)$entry['tiers_ice']);
                }
            }
            unset($entry);
        }

        // 7. Marquer le job comme done + stocker le résultat
        $entriesCount = !empty($result['entries']) && is_array($result['entries']) ? count($result['entries']) : 0;
        $confidence = isset($result['confidence']) ? (int)$result['confidence'] : null;
        $costEur = isset($result['cost_eur']) ? (float)$result['cost_eur'] : null;

        $resultJson = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($resultJson === false) {
            $resultJson = json_encode([
                'success' => true,
                'entries' => [],
                'notes' => 'JSON encoding error',
            ]);
        }

        $db->prepare("
            UPDATE ai_extraction_jobs
            SET status = 'done',
                result_json = ?,
                entries_count = ?,
                confidence = ?,
                cost_eur = ?,
                processed_at = NOW(),
                error_message = NULL
            WHERE id = ?
        ")->execute([
            mb_substr($resultJson, 0, 5000000), // limite 5MB
            $entriesCount,
            $confidence,
            $costEur,
            $jobId,
        ]);

        // 8. Logger dans ai_extraction_logs (pour stats globales)
        if (class_exists('AiQuotaManager')) {
            AiQuotaManager::logExtraction([
                'cabinet_id'   => $cabinetId,
                'user_id'      => (int)$job['user_id'],
                'source'       => 'cabinet',
                'section'      => $section,
                'file_name'    => $job['file_name'],
                'file_size_kb' => (int)$job['file_size_kb'],
                'file_hash'    => $fileHash,
                'started_at'   => strtotime($job['processing_started_at'] ?? 'now'),
            ], array_merge($result, ['from_cache' => $fromCache]));
        }

        return [
            'success'       => true,
            'status'        => 'done',
            'entries_count' => $entriesCount,
            'confidence'    => $confidence,
            'from_cache'    => $fromCache,
        ];
    }

    /**
     * Traite un job de classement GED : classe le document via GedClassifier
     * puis crée l'entrée dans la table `documents`.
     */
    private static function processGedClassification(int $jobId, array $job, string $fullPath, int $cabinetId): array
    {
        $db = Database::getInstance();

        if (!class_exists('GedClassifier')) {
            self::markFailed($jobId, 'Module GedClassifier indisponible');
            return ['success' => false, 'status' => 'failed', 'error' => 'GedClassifier absent'];
        }

        try {
            $clf = GedClassifier::classify($fullPath, (string)$job['file_name'], $cabinetId, true);
        } catch (Throwable $e) {
            if ((int)$job['attempts'] < self::MAX_ATTEMPTS) {
                $db->prepare("UPDATE ai_extraction_jobs SET status = 'pending', error_message = ? WHERE id = ?")
                   ->execute([mb_substr($e->getMessage(), 0, 500), $jobId]);
                return ['success' => false, 'status' => 'retry', 'error' => $e->getMessage()];
            }
            self::markFailed($jobId, 'GED classify : ' . $e->getMessage());
            return ['success' => false, 'status' => 'failed', 'error' => $e->getMessage()];
        }

        // Créer le document dans la GED
        $userId = (int)($job['user_id'] ?? 0);
        $ext = strtolower(pathinfo($job['file_name'], PATHINFO_EXTENSION));
        $status = ($clf['confidence'] >= 80) ? 'confirmed' : 'ai_suggested';
        $mime = self::mimeForExt($ext);

        try {
            $stmt = $db->prepare("INSERT INTO documents
                (cabinet_id, dossier_id, client_id, category, detected_type, detected_volet,
                 ai_confidence, classification_status, detected_period_year, detected_period_month,
                 extracted_data, file_hash, is_duplicate_of, original_name, name, file_path, file_size,
                 mime_type, extension, year, uploaded_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $cabinetId, $clf['dossier_id'] ?: null, $clf['client_id'] ?: null,
                $clf['category_code'], $clf['detected_type'], $clf['detected_volet'],
                $clf['confidence'] ?: null, $status, $clf['period_year'], $clf['period_month'],
                !empty($clf['extracted']) ? json_encode($clf['extracted'], JSON_UNESCAPED_UNICODE) : null,
                $clf['file_hash'], $clf['duplicate_of'],
                $job['file_name'], basename($job['file_path']), $job['file_path'],
                (int)($job['file_size_kb'] ?? 0) * 1024, $mime, $ext,
                $clf['period_year'] ? (string)$clf['period_year'] : null, $userId ?: null,
            ]);
            $docId = (int)$db->lastInsertId();
        } catch (Throwable $e) {
            self::markFailed($jobId, 'Insertion document : ' . $e->getMessage());
            return ['success' => false, 'status' => 'failed', 'error' => $e->getMessage()];
        }

        // Auto-pointage sur une demande de pièce en attente
        if (class_exists('RequestMatcher') && !empty($clf['client_id'])) {
            try { RequestMatcher::tryMatch($docId, $cabinetId); } catch (\Throwable $e) { error_log('[GED batch] match: ' . $e->getMessage()); }
        }

        // Log du classement
        try {
            $db->prepare("INSERT INTO document_classifications
                (cabinet_id, document_id, method, detected_type, detected_volet, detected_client_id,
                 detected_dossier_id, confidence, suggestions, cost_eur, tokens_in, tokens_out, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())")
               ->execute([
                   $cabinetId, $docId, $clf['method'], $clf['detected_type'], $clf['detected_volet'],
                   $clf['client_id'], $clf['dossier_id'], $clf['confidence'],
                   json_encode($clf, JSON_UNESCAPED_UNICODE), $clf['cost_eur'], $clf['tokens_in'], $clf['tokens_out'],
               ]);
        } catch (Throwable $e) { error_log('[GED batch] log: ' . $e->getMessage()); }

        // Marquer le job done
        $resultJson = json_encode([
            'success' => true, 'ged' => true, 'document_id' => $docId,
            'detected_type' => $clf['detected_type'],
            'type_label' => GedClassifier::typeLabel($clf['detected_type']),
            'confidence' => $clf['confidence'], 'duplicate_of' => $clf['duplicate_of'],
        ], JSON_UNESCAPED_UNICODE);

        $db->prepare("UPDATE ai_extraction_jobs
            SET status = 'done', result_json = ?, entries_count = 1, confidence = ?, cost_eur = ?,
                processed_at = NOW(), error_message = NULL WHERE id = ?")
           ->execute([$resultJson, $clf['confidence'] ?: null, $clf['cost_eur'] ?? 0, $jobId]);

        return ['success' => true, 'status' => 'done', 'document_id' => $docId, 'confidence' => $clf['confidence']];
    }

    private static function mimeForExt(string $ext): string
    {
        return [
            'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
            'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ][$ext] ?? 'application/octet-stream';
    }

    /**
     * Marque un job comme failed.
     */
    private static function markFailed(int $jobId, string $errorMsg): void
    {
        $db = Database::getInstance();
        try {
            $db->prepare("
                UPDATE ai_extraction_jobs
                SET status = 'failed', error_message = ?, processed_at = NOW()
                WHERE id = ?
            ")->execute([mb_substr($errorMsg, 0, 500), $jobId]);
        } catch (Throwable $e) {
            // Ignore
        }
    }

    /**
     * Annule un job pending (action utilisateur).
     */
    public static function cancelJob(int $jobId, int $cabinetId): bool
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                UPDATE ai_extraction_jobs
                SET status = 'cancelled', processed_at = NOW()
                WHERE id = ? AND cabinet_id = ? AND status = 'pending'
            ");
            $stmt->execute([$jobId, $cabinetId]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Nettoie les fichiers physiques des jobs anciens (> 30 jours, status done/failed).
     * À appeler depuis un cron de maintenance.
     */
    public static function cleanupOldFiles(int $daysOld = 30): int
    {
        $db = Database::getInstance();
        $cleaned = 0;
        try {
            $stmt = $db->prepare("
                SELECT id, file_path FROM ai_extraction_jobs
                WHERE status IN ('done','failed','cancelled')
                  AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
                LIMIT 100
            ");
            $stmt->execute([$daysOld]);
            foreach ($stmt->fetchAll() as $job) {
                $fullPath = (defined('UPLOAD_PATH') ? UPLOAD_PATH : '') . '/' . $job['file_path'];
                if (is_file($fullPath)) {
                    if (@unlink($fullPath)) $cleaned++;
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        return $cleaned;
    }

    // ============================================================
    // HELPERS
    // ============================================================

    private static function getStoragePath(int $cabinetId): string
    {
        $base = defined('UPLOAD_PATH') ? UPLOAD_PATH : '';
        return $base . '/' . self::STORAGE_SUBDIR . '/' . $cabinetId;
    }

    private static function validateMoroccanIce(string $ice): bool
    {
        $clean = preg_replace('/\D/', '', $ice);
        if ($clean === null || strlen($clean) !== 15) return false;
        if (count(array_unique(str_split($clean))) === 1) return false;
        return true;
    }
}
