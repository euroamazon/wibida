<?php
/**
 * SmokeTestController — Interface admin pour lancer les smoke tests.
 *
 * Routes :
 *   GET  /platform/smoke-tests          → Page d'accueil (form de lancement)
 *   POST /platform/smoke-tests/run      → Lance les tests (AJAX SSE-like ou simple)
 */
class SmokeTestController
{
    /**
     * Nettoie tout buffer de sortie accumulé avant d'envoyer une réponse JSON.
     * Évite que des warnings PHP polluent le JSON et cassent le frontend avec
     * "Unexpected token '<'".
     */
    private function cleanJsonResponse(array $data, int $code = 200): void
    {
        while (ob_get_level() > 0) {
            $stray = ob_get_clean();
            if ($stray !== '' && class_exists('ErrorLogger')) {
                try {
                    ErrorLogger::warning('SmokeTest stray output before JSON', [
                        'output' => substr($stray, 0, 500),
                    ]);
                } catch (Throwable $e) {}
            }
        }
        jsonResponse($data, $code);
    }

    private function requireSuperAdmin(): void
    {
        if (!Auth::isSuperAdmin()) {
            redirect('/platform/login');
        }
    }

    public function index(): void
    {
        $this->requireSuperAdmin();

        $db = Database::getInstance();
        $cabinets = $db->query("SELECT id, name FROM cabinets WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
        $totalRoutes = count(RouteCatalog::all());

        $pageTitle = 'Smoke tests';
        $tab = 'smoke-tests';
        $currentUri = '/platform/smoke-tests';
        ob_start();
        include APP_PATH . '/Views/platform/smoke-tests/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * Endpoint AJAX qui exécute les tests et retourne les résultats en JSON.
     */
    public function run(): void
    {
        $this->requireSuperAdmin();
        Csrf::validate();

        // Augmenter le temps d'exécution PHP : 84 routes × 8s timeout max = ~11 min worst case
        @set_time_limit(600);
        @ini_set('max_execution_time', '600');

        // CRITIQUE : on force la sortie JSON même si une erreur PHP survient
        // Sinon le frontend reçoit du HTML (<br /> <b>...) et plante avec
        // "Unexpected token '<' is not valid JSON".
        @ini_set('display_errors', '0');
        @ini_set('html_errors', '0');

        // Capture toute sortie inattendue (warnings, notices) pour ne pas polluer le JSON
        ob_start();

        try {
            $this->doRun();
        } catch (Throwable $e) {
            // Nettoyer toute sortie HTML accumulée
            while (ob_get_level() > 0) ob_end_clean();

            // Logger l'erreur dans le système ErrorLogger si disponible
            if (class_exists('ErrorLogger')) {
                try {
                    ErrorLogger::error('SmokeTest run() failed: ' . $e->getMessage(), [
                        'error_type'  => get_class($e),
                        'file'        => $e->getFile(),
                        'line'        => $e->getLine(),
                        'stack_trace' => $e->getTraceAsString(),
                    ]);
                } catch (Throwable $eLog) {}
            }

            jsonResponse([
                'error'   => $e->getMessage(),
                'type'    => get_class($e),
                'file'    => basename($e->getFile()) . ':' . $e->getLine(),
                'hint'    => 'Une erreur PHP est survenue côté serveur. Vérifiez /platform/errors pour le stack trace complet.',
                'trace'   => array_slice(explode("\n", $e->getTraceAsString()), 0, 5),
            ], 500);
        }
    }

    /**
     * Logique réelle de run() — séparée pour pouvoir l'envelopper dans try-catch.
     */
    private function doRun(): void
    {
        $cabinetId = inputInt('cabinet_id', 0);
        $baseUrl = trim(input('base_url', ''));
        $authEmail = trim(input('auth_email', ''));
        $authPassword = (string)input('auth_password', '');

        // Profile additionnel "client" (pour tester le portail client)
        $clientEmail = trim(input('client_email', ''));
        $clientPassword = (string)input('client_password', '');

        // Récupération du cabinet pour construire l'URL et savoir si c'est multi-tenant
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, name, slug FROM cabinets WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $cab = $stmt->fetch();
        if (!$cab) {
            $this->cleanJsonResponse(['error' => 'Cabinet introuvable'], 400);
        }

        // Construction de l'URL via le helper Tenant (gère correctement app.wibida.com → cabinet-slug.app.wibida.com)
        if (empty($baseUrl)) {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $baseUrl = $protocol . '://' . $cab['slug'] . '.' . Tenant::mainDomain();
        }

        $runner = new SmokeTestRunner($baseUrl);

        // Authentification : si credentials fournis → login HTTP frais (recommandé en multi-tenant)
        // Sinon → réutilise la session courante (fonctionne uniquement si même domaine)
        if ($authEmail !== '' && $authPassword !== '') {
            $authOk = $runner->authenticate($authEmail, $authPassword);
            if (!$authOk) {
                $this->cleanJsonResponse([
                    'error' => 'Authentification échouée pour ' . $authEmail . ' sur ' . $baseUrl,
                    'hint'  => 'Vérifiez que cet utilisateur existe dans le cabinet sélectionné et que le mot de passe est correct.'
                ], 401);
            }
        } else {
            // Fallback : session actuelle (peut ne pas marcher si baseUrl est sur un autre domaine)
            $sessionCookieName = session_name();
            $sessionId = session_id();
            if ($sessionId) {
                $runner->setSessionCookie("$sessionCookieName=$sessionId");
            }
        }

        // Profile additionnel "client" pour tester le portail
        if ($clientEmail !== '' && $clientPassword !== '') {
            $clientAuthOk = $runner->authenticateAs('client', $clientEmail, $clientPassword);
            if (!$clientAuthOk) {
                // Pas d'erreur fatale : on continue, les routes 'client' seront simplement skippées
                $runner->markProfileSkipped('client', 'Login échoué pour ' . $clientEmail);
            }
        } else {
            $runner->markProfileSkipped('client', 'Aucun compte client fourni');
        }

        $start = microtime(true);
        $report = $runner->runAll($cabinetId);
        $report['duration_ms'] = (int)((microtime(true) - $start) * 1000);
        $report['base_url'] = $baseUrl;
        $report['cabinet_id'] = $cabinetId;
        $report['authenticated_as'] = $authEmail !== '' ? $authEmail : 'session-superadmin';

        // Sauvegarder en BDD pour historique
        try {
            $stmt = $db->prepare("INSERT INTO smoke_test_runs (cabinet_id, base_url, total, pass, fail, warn, skip, duration_ms, payload, run_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $cabinetId,
                $baseUrl,
                $report['stats']['total'],
                $report['stats']['pass'],
                $report['stats']['fail'],
                $report['stats']['warn'],
                $report['stats']['skip'],
                $report['duration_ms'],
                json_encode($report, JSON_UNESCAPED_UNICODE),
                Auth::id(),
            ]);
        } catch (Throwable $e) {
            // Table peut ne pas exister, on continue
        }

        // Nettoyer toute sortie HTML accidentelle (warnings notices) avant le JSON final
        while (ob_get_level() > 0) {
            $stray = ob_get_clean();
            if ($stray !== '' && class_exists('ErrorLogger')) {
                ErrorLogger::warning('SmokeTest stray output captured', ['output' => substr($stray, 0, 500)]);
            }
        }

        jsonResponse($report);
    }

    /**
     * Liste des derniers runs (historique).
     */
    public function history(): void
    {
        $this->requireSuperAdmin();

        $db = Database::getInstance();
        try {
            $runs = $db->query("SELECT str.*, u.first_name, u.last_name, c.name AS cabinet_name
                FROM smoke_test_runs str
                LEFT JOIN users u ON str.run_by = u.id
                LEFT JOIN cabinets c ON str.cabinet_id = c.id
                ORDER BY str.created_at DESC LIMIT 50")->fetchAll();
        } catch (Throwable $e) {
            $runs = [];
        }

        $pageTitle = 'Historique smoke tests';
        $tab = 'smoke-tests';
        $currentUri = '/platform/smoke-tests/history';
        ob_start();
        include APP_PATH . '/Views/platform/smoke-tests/history.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * Export Markdown du dernier run (ou d'un run spécifique via ?id=X).
     *
     * GET /platform/smoke-tests/export?id=X        → download .md
     * GET /platform/smoke-tests/export?id=X&mode=preview  → affiche en HTML pour copier
     * GET /platform/smoke-tests/export?id=X&fail_only=1   → uniquement les fails
     * GET /platform/smoke-tests/export?id=X&compact=1     → mode résumé court
     */
    public function export(): void
    {
        $this->requireSuperAdmin();

        $runId    = inputInt('id', 0);
        $mode     = input('mode', 'download'); // download | preview
        $compact  = (input('compact') === '1');
        $failOnly = (input('fail_only') === '1');

        $db = Database::getInstance();

        // Charger un run spécifique ou le dernier
        if ($runId > 0) {
            $stmt = $db->prepare("SELECT str.*, c.name AS cabinet_name, c.slug AS cabinet_slug
                FROM smoke_test_runs str
                LEFT JOIN cabinets c ON str.cabinet_id = c.id
                WHERE str.id = ?");
            $stmt->execute([$runId]);
        } else {
            $stmt = $db->query("SELECT str.*, c.name AS cabinet_name, c.slug AS cabinet_slug
                FROM smoke_test_runs str
                LEFT JOIN cabinets c ON str.cabinet_id = c.id
                ORDER BY str.created_at DESC LIMIT 1");
        }
        $run = $stmt->fetch();

        if (!$run) {
            flash('error', 'Aucun smoke test trouvé. Lancez-en un d\'abord.');
            redirect('/platform/smoke-tests');
        }

        $report = json_decode($run['payload'] ?? '{}', true) ?: [];

        // Surcharger / enrichir avec les infos du run en BDD si manquantes
        $report['base_url']    = $report['base_url']    ?? ($run['base_url'] ?? '?');
        $report['started_at']  = $report['started_at']  ?? ($run['created_at'] ?? date('Y-m-d H:i:s'));
        $report['duration_ms'] = $report['duration_ms'] ?? ($run['duration_ms'] ?? 0);

        $markdown = SmokeTestExporter::toMarkdown($report, [
            'cabinet_name' => $run['cabinet_name'] ?? null,
            'compact'      => $compact,
            'fail_only'    => $failOnly,
        ]);

        if ($mode === 'preview') {
            // Affichage HTML pour preview / copier dans le presse-papier
            $pageTitle  = 'Export Markdown';
            $tab        = 'smoke-tests';
            $currentUri = '/platform/smoke-tests';
            $previewMd  = $markdown;
            $previewMeta = [
                'cabinet'  => $run['cabinet_name'] ?? null,
                'date'     => $run['created_at'] ?? null,
                'run_id'   => (int)$run['id'],
                'fails'    => (int)$run['fail'],
                'warns'    => (int)$run['warn'],
                'compact'  => $compact,
                'fail_only'=> $failOnly,
            ];
            ob_start();
            include APP_PATH . '/Views/platform/smoke-tests/export-preview.php';
            $content = ob_get_clean();
            include APP_PATH . '/Views/layouts/platform.php';
            return;
        }

        // Mode download direct (.md)
        $filename = SmokeTestExporter::filename($run['cabinet_slug'] ?? null);

        // Headers de téléchargement
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: text/markdown; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($markdown));
        echo $markdown;
        exit;
    }
}

