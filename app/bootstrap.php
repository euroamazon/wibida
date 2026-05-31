<?php
/**
 * CabExpert Platform v4 - Bootstrap
 *
 * Charge automatiquement :
 *   - Classes core (Database, App, Middleware)
 *   - TOUS les fichiers de Helpers/ (auto-discovery)
 *   - TOUS les fichiers de Controllers/ (auto-discovery)
 */

// Error reporting
$appConfig = require CONFIG_PATH . '/app.php';
error_reporting(E_ALL);

// display_errors : ON en local, OFF en production (les erreurs sont loggées + affichées via ErrorLogger pour les super-admins)
$isProduction = ($appConfig['env'] ?? 'production') === 'production';
ini_set('display_errors', $isProduction ? '0' : '1');
ini_set('log_errors', 1);

// Timezone
date_default_timezone_set($appConfig['timezone'] ?? 'Africa/Casablanca');

// Session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
session_start();

// ============================================================================
// Core (ordre important)
// ============================================================================
require_once APP_PATH . '/Helpers/functions.php';   // EN PREMIER (fonctions utilitaires)
require_once APP_PATH . '/Database.php';
require_once APP_PATH . '/App.php';
require_once APP_PATH . '/Middleware/Auth.php';
require_once APP_PATH . '/Middleware/Tenant.php';
require_once APP_PATH . '/Middleware/Csrf.php';

// ============================================================================
// Auto-load de TOUS les Helpers (sauf functions.php déjà chargé)
// ============================================================================
// Cette approche défensive évite les erreurs "Class X not found" quand un
// helper est ajouté ultérieurement par un module.
$helperFiles = glob(APP_PATH . '/Helpers/*.php');
foreach ($helperFiles as $file) {
    $basename = basename($file);
    if ($basename === 'functions.php') continue;  // déjà chargé
    require_once $file;
}

// ============================================================================
// Auto-load de TOUS les Controllers
// ============================================================================
$controllerFiles = glob(APP_PATH . '/Controllers/*.php');
foreach ($controllerFiles as $file) {
    require_once $file;
}

// ============================================================================
// Composer / Vendor autoload (mPDF, etc.)
// ============================================================================
// Chargé après les classes maison pour ne pas court-circuiter les définitions
// internes. Si vendor/autoload.php n'existe pas (ex. environnement minimal),
// on continue sans erreur ; PDFGenerator levera une exception explicite à l'usage.
$vendorAutoload = dirname(APP_PATH) . '/vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
}
