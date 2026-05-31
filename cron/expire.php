<?php
/**
 * Script CRON - Expiration automatique des cabinets
 *
 * À exécuter quotidiennement via une tâche planifiée cPanel / cron :
 *   0 2 * * * /usr/bin/php /home/cabexpert/public_html/cron/expire.php
 *
 * Ce script :
 *  - passe en 'expired' les cabinets dont le trial_ends_at est dépassé
 *  - passe en 'expired' les cabinets dont le subscription_ends_at est dépassé
 *  - NOTE : l'expiration est aussi vérifiée à chaque requête (CabinetPlan::autoExpireCheck)
 *    mais ce cron permet d'agir sur les cabinets inactifs qui ne visitent pas le site.
 */

// Bootstrap minimal (ajuster le chemin selon l'emplacement réel)
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');

if (!file_exists(CONFIG_PATH . '/installed.php')) {
    die("Application non installée.\n");
}

require_once APP_PATH . '/Helpers/functions.php';
require_once APP_PATH . '/Database.php';

$db = Database::getInstance();

echo "[" . date('Y-m-d H:i:s') . "] Démarrage du script d'expiration\n";

// 1. Expirer les trials dépassés
$stmt = $db->prepare("
    UPDATE cabinets
    SET status = 'expired', updated_at = NOW()
    WHERE status = 'trial'
      AND trial_ends_at IS NOT NULL
      AND trial_ends_at < CURDATE()
      AND deleted_at IS NULL
");
$stmt->execute();
$nbTrial = $stmt->rowCount();
echo "  - $nbTrial cabinet(s) en essai expiré(s)\n";

// 2. Expirer les abonnements payants dépassés
$stmt = $db->prepare("
    UPDATE cabinets
    SET status = 'expired', updated_at = NOW()
    WHERE status = 'active'
      AND subscription_ends_at IS NOT NULL
      AND subscription_ends_at < CURDATE()
      AND deleted_at IS NULL
");
$stmt->execute();
$nbSub = $stmt->rowCount();
echo "  - $nbSub cabinet(s) avec abonnement expiré\n";

// 3. Expirer les subscriptions correspondantes
$stmt = $db->prepare("
    UPDATE subscriptions s
    JOIN cabinets c ON c.id = s.cabinet_id
    SET s.status = 'expired', s.updated_at = NOW()
    WHERE s.status = 'active'
      AND c.status = 'expired'
");
$stmt->execute();
echo "  - " . $stmt->rowCount() . " ligne(s) de subscription expirée(s)\n";

// 4. Journal
if ($nbTrial + $nbSub > 0) {
    $db->prepare("
        INSERT INTO audit_logs (cabinet_id, user_id, action, entity_type, entity_id, details, created_at)
        VALUES (NULL, NULL, 'cron_auto_expire', 'system', NULL, ?, NOW())
    ")->execute([json_encode(['trial_expired' => $nbTrial, 'subscription_expired' => $nbSub])]);
}

echo "[" . date('Y-m-d H:i:s') . "] Terminé\n";
