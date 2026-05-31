<?php
/**
 * BusinessScenarioController — Interface admin pour lancer les scénarios métier.
 *
 * Routes :
 *   GET  /platform/scenarios          → Page d'accueil (sélection scénario + lancement)
 *   POST /platform/scenarios/run      → Lance un scénario (AJAX → JSON)
 *   GET  /platform/scenarios/history  → Historique des runs
 */
class BusinessScenarioController
{
    private function cleanJsonResponse(array $data, int $code = 200): void
    {
        while (ob_get_level() > 0) {
            $stray = ob_get_clean();
            if ($stray !== '' && class_exists('ErrorLogger')) {
                try {
                    ErrorLogger::warning('Scenario stray output before JSON', [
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

    /**
     * GET /platform/scenarios — Page d'accueil
     */
    public function index(): void
    {
        $this->requireSuperAdmin();

        $db = Database::getInstance();
        $cabinets = $db->query("SELECT id, name FROM cabinets WHERE deleted_at IS NULL ORDER BY name")->fetchAll();

        // Vérifier que la classe BusinessScenarios est chargée
        if (!class_exists('BusinessScenarios')) {
            echo '<div style="padding:40px;background:#fdf0f0;color:#721c24;border-radius:8px;margin:20px;">';
            echo '<h2>❌ BusinessScenarios introuvable</h2>';
            echo '<p>Le fichier <code>app/Helpers/BusinessScenarios.php</code> n\'a pas été uploadé sur le serveur.</p>';
            echo '<p>Vérifie via SFTP que ce fichier existe.</p>';
            echo '</div>';
            return;
        }

        $scenarios = BusinessScenarios::listForUi();

        $pageTitle = 'Scénarios métier';
        $tab = 'scenarios';
        $currentUri = '/platform/scenarios';

        // Vérifier que la vue existe avant d'inclure
        $viewPath = APP_PATH . '/Views/platform/scenarios/index.php';
        if (!is_file($viewPath)) {
            echo '<div style="padding:40px;background:#fdf0f0;color:#721c24;border-radius:8px;margin:20px;">';
            echo '<h2>❌ Vue introuvable</h2>';
            echo '<p>Le fichier <code>app/Views/platform/scenarios/index.php</code> n\'a pas été uploadé.</p>';
            echo '<p>Cherché à : <code>' . htmlspecialchars($viewPath) . '</code></p>';
            echo '</div>';
            return;
        }

        ob_start();
        include $viewPath;
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * POST /platform/scenarios/run — Lance un scénario
     */
    public function run(): void
    {
        Csrf::validate();
        $this->requireSuperAdmin();

        // Capture output buffer pour empêcher les warnings PHP de casser le JSON
        ob_start();

        try {
            $this->doRun();
        } catch (Throwable $e) {
            $this->cleanJsonResponse([
                'error' => $e->getMessage(),
                'type'  => get_class($e),
                'file'  => basename($e->getFile()) . ':' . $e->getLine(),
            ], 500);
        }
    }

    private function doRun(): void
    {
        $cabinetId = inputInt('cabinet_id', 0);
        $scenarioKey = trim(input('scenario', ''));

        if ($cabinetId <= 0) {
            $this->cleanJsonResponse(['error' => 'cabinet_id manquant'], 400);
        }
        if ($scenarioKey === '') {
            $this->cleanJsonResponse(['error' => 'scenario manquant'], 400);
        }

        // Vérifier que le scénario existe
        $scenario = BusinessScenarios::find($scenarioKey);
        if (!$scenario) {
            $this->cleanJsonResponse(['error' => 'Scénario inconnu : ' . $scenarioKey], 400);
        }

        // Vérifier que le cabinet existe
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, name FROM cabinets WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $cab = $stmt->fetch();
        if (!$cab) {
            $this->cleanJsonResponse(['error' => 'Cabinet introuvable'], 400);
        }

        // Lancer le scénario
        $userId = Auth::id();
        $runner = new ScenarioRunner($cabinetId, $userId);
        $report = $runner->run($scenarioKey);
        $report['cabinet_name'] = $cab['name'];

        // Sauvegarder en BDD
        try {
            $stmt = $db->prepare("
                INSERT INTO business_scenario_runs
                  (cabinet_id, scenario, status, total_steps, pass_steps, fail_steps, duration_ms, payload, run_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $cabinetId,
                $scenarioKey,
                $report['status'],
                $report['stats']['total'] ?? 0,
                $report['stats']['pass']  ?? 0,
                $report['stats']['fail']  ?? 0,
                $report['duration_ms']    ?? 0,
                json_encode($report, JSON_UNESCAPED_UNICODE),
                $userId,
            ]);
        } catch (Throwable $e) {
            // Table peut ne pas exister, on continue
        }

        // Nettoyer toute sortie HTML accidentelle avant le JSON final
        while (ob_get_level() > 0) {
            $stray = ob_get_clean();
            if ($stray !== '' && class_exists('ErrorLogger')) {
                try {
                    ErrorLogger::warning('Scenario stray output captured', ['output' => substr($stray, 0, 500)]);
                } catch (Throwable $e) {}
            }
        }

        jsonResponse($report);
    }

    /**
     * GET /platform/scenarios/history — Historique
     */
    public function history(): void
    {
        $this->requireSuperAdmin();

        $db = Database::getInstance();
        $runs = [];
        try {
            $runs = $db->query("
                SELECT bsr.*, u.first_name, u.last_name, c.name AS cabinet_name
                  FROM business_scenario_runs bsr
                  LEFT JOIN users u ON bsr.run_by = u.id
                  LEFT JOIN cabinets c ON bsr.cabinet_id = c.id
                 ORDER BY bsr.created_at DESC
                 LIMIT 50
            ")->fetchAll();
        } catch (Throwable $e) {
            // Table inexistante : runs vide
        }

        $pageTitle = 'Historique des scénarios';
        $tab = 'scenarios';
        $currentUri = '/platform/scenarios/history';
        ob_start();
        include APP_PATH . '/Views/platform/scenarios/history.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }
}
