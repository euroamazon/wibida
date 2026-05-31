<?php
/**
 * Cron — Runner des rappels automatiques
 *
 * À exécuter toutes les heures via une tâche planifiée (cron Infomaniak).
 * URL à appeler : https://app.wibida.com/cron/rappels-runner?key=XXXX
 *
 * Ou en CLI : php cron/rappels_runner.php
 *
 * Sécurité : une clé d'authentification est requise (définie dans config/app.php
 * via la clé 'cron_key', ou passée via la variable d'environnement CRON_KEY).
 */

// Détection chemin racine (script dans /public/cron/ ou autre)
$root = dirname(__DIR__);  // Si fichier dans /public/, root = /public/../
if (!file_exists($root . '/config/installed.php')) {
    // Fallback : essayer un niveau plus haut
    $root = dirname($root);
    if (!file_exists($root . '/config/installed.php')) {
        die("Application non trouvée.\n");
    }
}

define('ROOT_PATH',   $root);
define('APP_PATH',    ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');

// Charger le minimum nécessaire
require_once APP_PATH . '/Helpers/functions.php';
require_once APP_PATH . '/Database.php';
require_once APP_PATH . '/Middleware/Audit.php';
require_once APP_PATH . '/Helpers/ReminderEngine.php';

$isCli = (php_sapi_name() === 'cli');

// ---- Authentification simple par clé ----
$appConfig = require CONFIG_PATH . '/app.php';
$expectedKey = $appConfig['cron_key'] ?? getenv('CRON_KEY') ?? '';

if (!$isCli) {
    $providedKey = $_GET['key'] ?? '';
    if (empty($expectedKey)) {
        http_response_code(500);
        die("Erreur : cron_key non défini dans config/app.php\n");
    }
    if ($providedKey !== $expectedKey) {
        http_response_code(403);
        die("Accès refusé : clé invalide\n");
    }
    header('Content-Type: text/plain; charset=utf-8');
}

// ---- Lancer ----
echo "========================================\n";
echo "Runner de rappels — " . date('Y-m-d H:i:s') . "\n";
echo "========================================\n\n";

$start = microtime(true);
$engine = new ReminderEngine();
$summary = $engine->runForAll();

$totalSent = 0;
foreach ($summary as $cabinetName => $rules) {
    $subtotal = array_sum($rules);
    $totalSent += $subtotal;
    echo "[" . ($subtotal > 0 ? '✓' : '-') . "] {$cabinetName} : {$subtotal} rappel(s)\n";
    foreach ($rules as $code => $count) {
        if ($count > 0) {
            echo "     → {$code} : {$count}\n";
        }
    }
}

$duration = round(microtime(true) - $start, 2);
echo "\n========================================\n";
echo "Total : {$totalSent} rappel(s) envoyé(s) en {$duration}s\n";
echo "========================================\n";
