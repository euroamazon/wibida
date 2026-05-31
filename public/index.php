<?php
/**
 * CabExpert Platform v4 - Front Controller
 */

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('PUBLIC_PATH', __DIR__);
define('UPLOAD_PATH', __DIR__ . '/uploads');

// Check if installed
if (!file_exists(CONFIG_PATH . '/installed.php')) {
    // Avoid redirect loop - serve installer directly
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (str_starts_with($uri, '/install')) {
        return false; // Let the web server handle the install directory
    }
    header('Location: /install/');
    exit;
}

// ============================================================================
// ERROR LOGGER : capture toutes les erreurs runtime AVANT tout autre code.
// Doit être chargé en premier pour capturer même les erreurs précoces.
// ============================================================================
require_once APP_PATH . '/Helpers/ErrorLogger.php';
ErrorLogger::register();

// Autoload
require_once APP_PATH . '/bootstrap.php';

// Run application
$app = App::getInstance();
$app->run();
