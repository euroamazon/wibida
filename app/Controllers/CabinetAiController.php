<?php
/**
 * CabExpert — Controller IA côté Cabinet (collaborateurs).
 *
 * Routes :
 *   POST /cabinet/ai/extract        → Extraire IA depuis un document existant (document_id)
 *   POST /cabinet/ai/extract-upload → Upload + extraction directe (file)
 *   GET  /cabinet/ai/quota-status   → JSON statut quota du cabinet
 *
 * Différence avec /portail/saisie/extract :
 *   - Côté cabinet (utilisateur connecté à un cabinet, pas portail client)
 *   - Vérification quota AVANT appel API
 *   - Logging dans ai_extraction_logs
 */
class CabinetAiController
{
    /** Taille max upload direct : 20 MB (limite AiExtractor) */
    const MAX_UPLOAD_SIZE = 20 * 1024 * 1024;

    private function checkAccess(): array
    {
        $user = currentUser();
        if (!$user) {
            jsonResponse(['success' => false, 'error' => 'Session expirée'], 401);
            exit;
        }
        $cabinetId = currentCabinetId();
        if (!$cabinetId) {
            jsonResponse(['success' => false, 'error' => 'Cabinet introuvable'], 403);
            exit;
        }
        return ['user' => $user, 'cabinet_id' => $cabinetId];
    }

    /**
     * POST /cabinet/ai/extract
     * Extraction IA depuis un document existant en GED.
     */
    public function extract(): void
    {
        header('Content-Type: application/json');

        // Validation CSRF manuelle (AJAX)
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            jsonResponse(['success' => false, 'error' => 'Session expirée'], 403);
            return;
        }

        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];
        $userId = (int)$ctx['user']['id'];

        // 1. Vérification quota AVANT tout
        $quotaCheck = AiQuotaManager::checkAndReserve($cabinetId, $userId);
        if (empty($quotaCheck['allowed'])) {
            jsonResponse([
                'success' => false,
                'error'   => $quotaCheck['reason'] ?? 'Quota IA dépassé',
                'quota'   => $quotaCheck,
            ], 429);
            return;
        }

        // 2. Vérifier IA activée
        if (!AiExtractor::isEnabled()) {
            jsonResponse([
                'success' => false,
                'error'   => "L'extraction IA n'est pas activée par l'administrateur de la plateforme.",
            ], 503);
            return;
        }

        // 3. Récupérer le document
        $documentId = inputInt('document_id', 0);
        $section = input('section', 'achats'); // par défaut 'achats' côté cabinet (factures fournisseurs)

        if ($documentId <= 0) {
            jsonResponse(['success' => false, 'error' => 'Document ID manquant'], 400);
            return;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT * FROM documents
            WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$documentId, $cabinetId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            jsonResponse(['success' => false, 'error' => 'Document introuvable'], 404);
            return;
        }

        $fullPath = UPLOAD_PATH . '/' . $doc['file_path'];
        if (!file_exists($fullPath)) {
            jsonResponse(['success' => false, 'error' => 'Fichier physique introuvable'], 404);
            return;
        }

        // 4. Extraction IA (avec cache)
        $startTs = microtime(true);
        $fileHash = AiQuotaManager::hashFile($fullPath);
        $result = $this->doExtractWithCache($fullPath, $section, $fileHash, $cabinetId);

        // 5. Logging (succès OU échec)
        AiQuotaManager::logExtraction([
            'cabinet_id'   => $cabinetId,
            'user_id'      => $userId,
            'source'       => 'cabinet',
            'section'      => $section,
            'file_name'    => $doc['original_name'] ?? basename($fullPath),
            'file_size_kb' => (int)round(filesize($fullPath) / 1024),
            'file_hash'    => $fileHash,
            'started_at'   => $startTs,
            'from_cache'   => !empty($result['from_cache']),
        ], $result);

        // 6. Audit
        Audit::log('cabinet_ai_extract', 'document', $documentId, null, [
            'section'    => $section,
            'success'    => $result['success'] ?? false,
            'confidence' => $result['confidence'] ?? null,
            'cost_eur'   => $result['cost_eur'] ?? null,
        ]);

        // 7. Enrichir le résultat avec validation ICE marocaine
        if (!empty($result['success']) && !empty($result['entries'])) {
            foreach ($result['entries'] as &$entry) {
                if (!empty($entry['tiers_ice'])) {
                    $entry['ice_valid'] = self::validateMoroccanIce((string)$entry['tiers_ice']);
                }
            }
            unset($entry);
        }

        // 8. Ajout contexte quota au retour (pour mise à jour UI)
        $newQuota = AiQuotaManager::checkAndReserve($cabinetId, $userId);
        $result['quota'] = [
            'used'      => $newQuota['used'] ?? 0,
            'quota'     => $newQuota['quota'] ?? 0,
            'remaining' => $newQuota['remaining'] ?? 0,
            'unlimited' => !empty($newQuota['unlimited']),
        ];

        // 9. Alerte si quota franchit 80%
        if (!empty($result['success']) && empty($result['from_cache'])) {
            $this->maybeTriggerQuotaAlert(
                $cabinetId,
                (int)($quotaCheck['used'] ?? 0),
                (int)($newQuota['used'] ?? 0),
                (int)($newQuota['quota'] ?? 0)
            );
        }

        jsonResponse($result);
    }

    /**
     * POST /cabinet/ai/extract-upload
     * Upload + création d'un job ASYNC (retour immédiat avec job_id).
     * Le traitement réel est fait par le cron /cron/ai-jobs.
     */
    public function extractUpload(): void
    {
        header('Content-Type: application/json');

        // Validation CSRF
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            jsonResponse(['success' => false, 'error' => 'Session expirée'], 403);
            return;
        }

        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];
        $userId = (int)$ctx['user']['id'];

        // Quota check (avant même de créer le job, pour éviter d'engorger la queue)
        $quotaCheck = AiQuotaManager::checkAndReserve($cabinetId, $userId);
        if (empty($quotaCheck['allowed'])) {
            jsonResponse([
                'success' => false,
                'error'   => $quotaCheck['reason'] ?? 'Quota IA dépassé',
                'quota'   => $quotaCheck,
            ], 429);
            return;
        }

        if (!AiExtractor::isEnabled()) {
            jsonResponse([
                'success' => false,
                'error'   => "L'extraction IA n'est pas activée.",
            ], 503);
            return;
        }

        // Vérification fichier uploadé
        if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            jsonResponse(['success' => false, 'error' => 'Aucun fichier reçu'], 400);
            return;
        }
        if ($_FILES['file']['size'] > self::MAX_UPLOAD_SIZE) {
            jsonResponse(['success' => false, 'error' => 'Fichier trop volumineux (max 20 MB)'], 413);
            return;
        }

        $section = input('section', 'achats');

        // Créer le job async
        $result = AiJobQueue::createJob($cabinetId, $userId, $_FILES['file'], $section);

        if (empty($result['success'])) {
            jsonResponse(['success' => false, 'error' => $result['error'] ?? 'Erreur création job'], 500);
            return;
        }

        Audit::log('cabinet_ai_job_created', null, $result['job_id'] ?? null, null, [
            'section'   => $section,
            'file_name' => $_FILES['file']['name'],
        ]);

        // 🚀 Déclenchement immédiat du cron en background
        // (non-bloquant, ignore résultat — l'utilisateur a déjà sa réponse)
        self::triggerCronAsync();

        // Retour immédiat avec le job_id (l'UI fera polling sur /cabinet/ai/job-status)
        jsonResponse([
            'success' => true,
            'job_id'  => $result['job_id'],
            'message' => 'Extraction lancée en arrière-plan. Le résultat apparaîtra dans quelques secondes à minutes selon la taille.',
        ]);
    }

    /**
     * GET /cabinet/ai/job-status?job_id=X
     * Retourne le statut d'un job (pour polling JS).
     */
    public function jobStatus(): void
    {
        header('Content-Type: application/json');

        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];

        $jobId = inputInt('job_id', 0);
        if ($jobId <= 0) {
            jsonResponse(['success' => false, 'error' => 'Job ID manquant'], 400);
            return;
        }

        $status = AiJobQueue::getJobStatus($jobId, $cabinetId);
        if (!$status) {
            jsonResponse(['success' => false, 'error' => 'Job introuvable'], 404);
            return;
        }

        jsonResponse(['success' => true, 'job' => $status]);
    }

    /**
     * GET /cabinet/ai/jobs
     * Page historique des jobs IA du cabinet.
     */
    public function jobs(): void
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');

        $jobs = AiJobQueue::listRecentJobs($cabinetId, 50);
        $countPending = AiJobQueue::countPending($cabinetId);

        $pageTitle = '📜 Historique extractions IA';
        ob_start();
        include APP_PATH . '/Views/cabinet-ai/jobs.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /cabinet/ai/job-cancel
     * Annule un job pending.
     */
    public function jobCancel(): void
    {
        header('Content-Type: application/json');

        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            jsonResponse(['success' => false, 'error' => 'Session expirée'], 403);
            return;
        }

        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];

        $jobId = inputInt('job_id', 0);
        if ($jobId <= 0) {
            jsonResponse(['success' => false, 'error' => 'Job ID manquant'], 400);
            return;
        }

        $ok = AiJobQueue::cancelJob($jobId, $cabinetId);
        if (!$ok) {
            jsonResponse(['success' => false, 'error' => 'Job non annulable (déjà traité ou inexistant)']);
            return;
        }

        Audit::log('cabinet_ai_job_cancelled', null, $jobId);
        jsonResponse(['success' => true]);
    }

    /**
     * GET /cabinet/ai/quota-status
     * Retourne le statut du quota IA du cabinet (pour UI dynamique).
     */
    public function quotaStatus(): void
    {
        header('Content-Type: application/json');
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];
        $userId = (int)$ctx['user']['id'];

        $check = AiQuotaManager::checkAndReserve($cabinetId, $userId);

        jsonResponse([
            'enabled'    => AiExtractor::isEnabled(),
            'allowed'    => !empty($check['allowed']),
            'used'       => $check['used'] ?? 0,
            'quota'      => $check['quota'] ?? 0,
            'remaining'  => $check['remaining'] ?? 0,
            'unlimited'  => !empty($check['unlimited']),
            'pct_used'   => $check['pct_used'] ?? 0,
            'near_limit' => AiQuotaManager::isNearLimit($cabinetId),
        ]);
    }

    /**
     * GET /cabinet/ai
     * Page principale IA cabinet : drag & drop + extraction.
     */
    public function index(): void
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');

        $quotaCheck = AiQuotaManager::checkAndReserve($cabinetId, (int)$user['id']);
        $aiEnabled = AiExtractor::isEnabled();
        $aiModel = AiExtractor::getModel();

        $pageTitle = '🤖 Assistant IA - Extraction';
        ob_start();
        include APP_PATH . '/Views/cabinet-ai/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * GET /parametrage/ai-usage
     * Stats détaillées IA pour ce cabinet (cabinet_admin uniquement).
     */
    public function usage(): void
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        if (($user['role_name'] ?? '') !== 'cabinet_admin' && empty($user['is_super_admin'])) {
            flash('error', '🔒 Cette page est réservée aux administrateurs du cabinet.');
            redirect('/cabinet/ai');
        }
        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');

        $stats = AiQuotaManager::getCabinetStats($cabinetId);
        $cacheStats = AiExtractionCache::getCabinetCacheStats($cabinetId);
        $aiEnabled = AiExtractor::isEnabled();
        $aiModel = AiExtractor::getModel();

        $pageTitle = '📊 Statistiques IA';
        ob_start();
        include APP_PATH . '/Views/parametrage/ai-usage.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    // ============================================================
    // CACHE
    // ============================================================

    /**
     * Effectue l'extraction avec lookup cache d'abord.
     * Si hit cache → résultat instantané (gratuit).
     * Sinon → appel API + stockage en cache si succès.
     */
    private function doExtractWithCache(string $filePath, string $section, ?string $fileHash, int $cabinetId): array
    {
        // 1. Cache lookup
        if (!empty($fileHash)) {
            $cached = AiExtractionCache::lookup($cabinetId, $fileHash, $section);
            if ($cached !== null) {
                // Marquer comme cache hit explicitement
                $cached['from_cache'] = true;
                $cached['success'] = true; // au cas où le hint disparaisse
                return $cached;
            }
        }

        // 2. Cache miss → appel API
        $result = AiExtractor::extract($filePath, $section);

        // 3. Si succès, stocker en cache
        if (!empty($result['success']) && !empty($fileHash)) {
            AiExtractionCache::store($cabinetId, $fileHash, $section, $result);
        }

        $result['from_cache'] = false;
        return $result;
    }

    /**
     * Notifie le cabinet_admin si on franchit le seuil d'alerte 80%.
     * Appelé après chaque extraction réussie.
     */
    private function maybeTriggerQuotaAlert(int $cabinetId, int $previousUsed, int $newUsed, int $quota): void
    {
        if ($quota <= 0) return;

        $previousPct = $previousUsed > 0 ? ($previousUsed / $quota) * 100 : 0;
        $newPct = ($newUsed / $quota) * 100;
        $threshold = AiQuotaManager::ALERT_THRESHOLD_PCT; // 80

        // Franchissement du seuil 80% (juste maintenant)
        if ($previousPct < $threshold && $newPct >= $threshold) {
            self::sendQuotaAlert($cabinetId, $newUsed, $quota, $newPct);
        }
        // Franchissement de 100% (quota atteint)
        if ($previousPct < 100 && $newPct >= 100) {
            self::sendQuotaAlert($cabinetId, $newUsed, $quota, $newPct, true);
        }
    }

    private static function sendQuotaAlert(int $cabinetId, int $used, int $quota, float $pct, bool $isMax = false): void
    {
        try {
            $db = Database::getInstance();

            // Trouver les cabinet_admin actifs du cabinet
            $stmt = $db->prepare("
                SELECT u.id, u.email, u.first_name
                FROM users u
                JOIN roles r ON r.id = u.role_id
                WHERE u.cabinet_id = ? AND r.name = 'cabinet_admin'
                  AND u.deleted_at IS NULL AND u.status = 'active'
            ");
            $stmt->execute([$cabinetId]);
            $admins = $stmt->fetchAll();
            if (empty($admins)) return;

            // Tenter d'utiliser la table notifications si elle existe
            try {
                foreach ($admins as $admin) {
                    $title = $isMax
                        ? '🚫 Quota IA atteint'
                        : '⚠️ Quota IA bientôt atteint';
                    $message = $isMax
                        ? "Votre cabinet a atteint le quota mensuel d'extractions IA ($used / $quota). Les nouvelles extractions seront refusées jusqu'au mois prochain."
                        : "Votre cabinet a utilisé " . round($pct) . "% du quota IA ($used / $quota). Pensez à anticiper.";

                    $db->prepare("
                        INSERT INTO notifications (user_id, cabinet_id, type, title, message, url, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, NOW())
                    ")->execute([
                        $admin['id'],
                        $cabinetId,
                        $isMax ? 'ai_quota_exceeded' : 'ai_quota_warning',
                        $title,
                        $message,
                        '/parametrage/ai-usage',
                    ]);
                }
            } catch (Throwable $e) {
                // Table notifications absente : on tente l'audit log
                Audit::log(
                    $isMax ? 'ai_quota_exceeded' : 'ai_quota_warning',
                    'cabinet',
                    $cabinetId,
                    null,
                    ['used' => $used, 'quota' => $quota, 'pct' => round($pct, 1)]
                );
            }
        } catch (Throwable $e) {
            error_log('[CabExpert] sendQuotaAlert failed: ' . $e->getMessage());
        }
    }

    // ============================================================
    // CRON TRIGGER ASYNC — déclenche le cron immédiatement à l'upload
    // ============================================================

    /**
     * Déclenche /cron/ai-jobs en background sans bloquer la réponse utilisateur.
     *
     * Stratégie :
     *   - Appel curl avec timeout 1s
     *   - On ne lit PAS la réponse (CURLOPT_TIMEOUT_MS = 1000)
     *   - Si ça échoue, le cron-job.org ou cron Infomaniak prendra le relais
     *
     * Note : sur certaines configs PHP/cURL, le timeout 1s peut quand même
     * laisser le cron démarrer côté serveur (le serveur web continue
     * d'exécuter la requête même si le client lâche la connexion).
     */
    private static function triggerCronAsync(): void
    {
        try {
            $appConfig = require CONFIG_PATH . '/app.php';
            $key = (string)($appConfig['cron_key'] ?? '');
            if (empty($key)) return;

            $baseUrl = rtrim((string)($appConfig['url'] ?? 'https://app.wibida.com'), '/');
            $url = $baseUrl . '/cron/ai-jobs?key=' . urlencode($key) . '&trigger=immediate';

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT_MS     => 1500,         // 1.5 sec max — on s'en fiche du résultat
                CURLOPT_CONNECTTIMEOUT => 1,
                CURLOPT_NOSIGNAL       => 1,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => false,         // permettre self-signed pour fallback dev
                CURLOPT_HEADER         => false,
                CURLOPT_USERAGENT      => 'CabExpert/CronTrigger',
            ]);
            @curl_exec($ch);
            // On ignore le résultat : le cron lancé continue côté serveur
            @curl_close($ch);
        } catch (Throwable $e) {
            // Toute erreur ici est silencieuse : le cron de backup prendra le relais
            error_log('[CabExpert] triggerCronAsync failed (non-bloquant): ' . $e->getMessage());
        }
    }

    // ============================================================
    // VALIDATION ICE MAROCAINE
    // ============================================================

    /**
     * Vérifie qu'un ICE marocain est valide (15 chiffres + checksum).
     *
     * Format ICE marocain : NNNNNNNNNNNNCCC (12 chiffres + 3 de contrôle ou similaire)
     * Cette fonction fait une validation basique : 15 chiffres exactement, pas tous identiques.
     *
     * Note : il n'existe pas d'algorithme de checksum officiel public pour l'ICE marocain.
     * On valide donc juste la forme + plausibilité.
     */
    public static function validateMoroccanIce(string $ice): bool
    {
        $clean = preg_replace('/\D/', '', $ice); // garder uniquement les chiffres
        if ($clean === null || strlen($clean) !== 15) {
            return false;
        }
        // Refuser les ICE tous identiques (000...0, 111...1, etc.)
        if (count(array_unique(str_split($clean))) === 1) {
            return false;
        }
        return true;
    }
}
