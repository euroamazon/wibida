<?php
/**
 * ScenarioRunner — Moteur d'exécution de scénarios métier.
 *
 * Un scénario est une suite d'étapes ordonnées. Chaque étape :
 *  - Effectue une action (insert SQL, query, helper call...)
 *  - Vérifie un résultat (assertion)
 *  - Stocke des données pour les étapes suivantes (context)
 *
 * Si une étape échoue, le scénario s'arrête et un cleanup automatique
 * est tenté (suppression des entités créées par les étapes précédentes).
 *
 * USAGE :
 *   $runner = new ScenarioRunner($cabinetId, $userId);
 *   $report = $runner->run('client_invoice');  // nom du scénario
 *   echo $report['status'];  // 'pass' | 'fail'
 *   echo $report['steps'];    // détail de chaque étape
 */

if (!class_exists('ScenarioRunner', false)) {
class ScenarioRunner
{
    private int $cabinetId;
    private int $userId;
    private array $context = [];        // Variables partagées entre étapes
    private array $cleanup = [];        // Stack de fonctions cleanup à exécuter à la fin
    private array $report = [];

    public function __construct(int $cabinetId, int $userId)
    {
        $this->cabinetId = $cabinetId;
        $this->userId = $userId;
    }

    /**
     * Lance un scénario par son nom.
     *
     * @return array Rapport complet
     */
    public function run(string $scenarioName): array
    {
        $startTime = microtime(true);

        // Récupérer le scénario depuis le catalog
        $scenario = BusinessScenarios::find($scenarioName);
        if (!$scenario) {
            return [
                'scenario'   => $scenarioName,
                'status'     => 'fail',
                'message'    => 'Scénario inconnu : ' . $scenarioName,
                'duration_ms'=> 0,
                'steps'      => [],
            ];
        }

        $this->report = [
            'scenario'    => $scenarioName,
            'label'       => $scenario['label'] ?? $scenarioName,
            'description' => $scenario['description'] ?? '',
            'status'      => 'pass',
            'message'     => '',
            'cabinet_id'  => $this->cabinetId,
            'user_id'     => $this->userId,
            'started_at'  => date('Y-m-d H:i:s'),
            'duration_ms' => 0,
            'steps'       => [],
            'context'     => [],
        ];

        // Exécuter chaque étape
        foreach ($scenario['steps'] as $i => $step) {
            $stepResult = $this->runStep($i + 1, $step);
            $this->report['steps'][] = $stepResult;

            if (!$stepResult['ok']) {
                $this->report['status']  = 'fail';
                $this->report['message'] = 'Échec à l\'étape ' . ($i + 1) . ' : ' . $stepResult['name'];
                break;  // STOP au premier échec
            }
        }

        // Cleanup (même si scénario échoué)
        $cleanupStart = microtime(true);
        $cleanupResults = $this->runCleanup();
        $this->report['cleanup'] = [
            'count'       => count($cleanupResults),
            'duration_ms' => (int)((microtime(true) - $cleanupStart) * 1000),
            'results'     => $cleanupResults,
        ];

        $this->report['duration_ms'] = (int)((microtime(true) - $startTime) * 1000);
        $this->report['context'] = $this->context;
        $this->report['ended_at'] = date('Y-m-d H:i:s');

        // Statistiques
        $stats = ['total' => count($this->report['steps']), 'pass' => 0, 'fail' => 0];
        foreach ($this->report['steps'] as $s) {
            if ($s['ok']) $stats['pass']++;
            else $stats['fail']++;
        }
        $this->report['stats'] = $stats;

        return $this->report;
    }

    /**
     * Exécute une étape unique.
     *
     * @return array Résultat avec 'ok', 'name', 'message', 'duration_ms', 'data'
     */
    private function runStep(int $num, array $step): array
    {
        $name = $step['name'] ?? "Étape $num";
        $start = microtime(true);

        $result = [
            'num'         => $num,
            'name'        => $name,
            'ok'          => false,
            'message'     => 'Non exécutée',
            'duration_ms' => 0,
            'data'        => [],
        ];

        try {
            // Appel de la fonction de l'étape avec le contexte courant
            $callable = $step['action'];
            if (!is_callable($callable)) {
                $result['message'] = 'Action non callable';
                return $result;
            }

            // L'action reçoit : ($cabinetId, $userId, &$context, &$cleanup)
            $stepOutput = $callable(
                $this->cabinetId,
                $this->userId,
                $this->context,
                $this->cleanup
            );

            // Format attendu : ['ok' => bool, 'message' => string, 'data' => array (optionnel)]
            if (!is_array($stepOutput) || !array_key_exists('ok', $stepOutput)) {
                $result['message'] = 'Format de retour invalide (attendu array avec clé ok)';
                return $result;
            }

            $result['ok']      = (bool)$stepOutput['ok'];
            $result['message'] = (string)($stepOutput['message'] ?? ($result['ok'] ? 'OK' : 'Échec'));
            $result['data']    = (array)($stepOutput['data'] ?? []);

        } catch (\Throwable $e) {
            $result['ok'] = false;
            $result['message'] = 'Exception: ' . $e->getMessage();
            $result['data'] = [
                'exception' => get_class($e),
                'file'      => basename($e->getFile()) . ':' . $e->getLine(),
            ];
        }

        $result['duration_ms'] = (int)((microtime(true) - $start) * 1000);
        return $result;
    }

    /**
     * Exécute les fonctions de cleanup en ordre inverse (LIFO).
     */
    private function runCleanup(): array
    {
        $results = [];
        // LIFO : on supprime en ordre inverse de création (FK safe)
        for ($i = count($this->cleanup) - 1; $i >= 0; $i--) {
            $cleanup = $this->cleanup[$i];
            $start = microtime(true);
            $entry = [
                'description' => $cleanup['description'] ?? '?',
                'ok'          => false,
                'message'     => '',
                'duration_ms' => 0,
            ];
            try {
                $cb = $cleanup['callable'];
                if (is_callable($cb)) {
                    $cb();
                    $entry['ok'] = true;
                    $entry['message'] = 'Supprimé';
                } else {
                    $entry['message'] = 'Callable invalide';
                }
            } catch (\Throwable $e) {
                $entry['message'] = 'Erreur: ' . $e->getMessage();
            }
            $entry['duration_ms'] = (int)((microtime(true) - $start) * 1000);
            $results[] = $entry;
        }
        return $results;
    }
}
}
