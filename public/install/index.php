<?php
/**
 * CabExpert Platform v4 - Web Installer
 * Self-contained installer - no framework dependencies
 */

define('ROOT_PATH', dirname(__DIR__, 2));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');

// Already installed?
if (file_exists(CONFIG_PATH . '/installed.php')) {
    header('Location: /');
    exit;
}

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$errors = [];
$success = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'check_requirements') {
        $step = 2;
    }

    if ($action === 'save_database') {
        $host = trim($_POST['db_host'] ?? '127.0.0.1');
        $port = (int)($_POST['db_port'] ?? 3306);
        $database = trim($_POST['db_name'] ?? '');
        $username = trim($_POST['db_user'] ?? '');
        $password = $_POST['db_pass'] ?? '';

        if (empty($database) || empty($username)) {
            $errors[] = 'Le nom de la base et l\'utilisateur sont obligatoires.';
        } else {
            // Test connection
            try {
                $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
                $pdo = new PDO($dsn, $username, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]);

                // Create database if not exists
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `{$database}`");

                // Import schema
                $schemaFile = ROOT_PATH . '/database/schema.sql';
                if (!file_exists($schemaFile)) {
                    $errors[] = 'Le fichier database/schema.sql est introuvable.';
                } else {
                    $sql = file_get_contents($schemaFile);
                    $pdo->exec($sql);

                    // Save database config
                    $dbConfig = "<?php\nreturn [\n    'host' => " . var_export($host, true) . ",\n    'port' => {$port},\n    'database' => " . var_export($database, true) . ",\n    'username' => " . var_export($username, true) . ",\n    'password' => " . var_export($password, true) . ",\n    'charset' => 'utf8mb4',\n    'collation' => 'utf8mb4_unicode_ci',\n    'prefix' => '',\n];\n";
                    file_put_contents(CONFIG_PATH . '/database.php', $dbConfig);

                    $step = 3;
                }
            } catch (PDOException $e) {
                $errors[] = 'Erreur de connexion MySQL : ' . $e->getMessage();
            }
        }

        if (!empty($errors)) {
            $step = 2;
        }
    }

    if ($action === 'create_admin') {
        $cabinetName = trim($_POST['cabinet_name'] ?? '');
        $cabinetEmail = trim($_POST['cabinet_email'] ?? '');
        $adminFirst = trim($_POST['admin_first'] ?? '');
        $adminLast = trim($_POST['admin_last'] ?? '');
        $adminEmail = trim($_POST['admin_email'] ?? '');
        $adminPass = $_POST['admin_pass'] ?? '';
        $appUrl = trim($_POST['app_url'] ?? '');

        if (empty($cabinetName) || empty($adminEmail) || empty($adminPass) || empty($adminFirst)) {
            $errors[] = 'Tous les champs obligatoires doivent être remplis.';
        } elseif (strlen($adminPass) < 6) {
            $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
        } else {
            try {
                $dbConfig = require CONFIG_PATH . '/database.php';
                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $dbConfig['host'], $dbConfig['port'], $dbConfig['database']);
                $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]);

                // Create cabinet
                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $cabinetName));
                $slug = preg_replace('/-+/', '-', trim($slug, '-'));

                $stmt = $pdo->prepare("INSERT INTO cabinets (name, slug, email, status, plan, max_users, max_storage_mb, trial_ends_at) VALUES (?, ?, ?, 'active', 'enterprise', 999, 50000, DATE_ADD(NOW(), INTERVAL 30 DAY))");
                $stmt->execute([$cabinetName, $slug, $cabinetEmail ?: $adminEmail]);
                $cabinetId = (int)$pdo->lastInsertId();

                // Create admin role
                $stmt = $pdo->prepare("INSERT INTO roles (name, label, description, is_system) VALUES ('admin', 'Administrateur', 'Rôle administrateur avec tous les droits', 1)");
                $stmt->execute();
                $adminRoleId = (int)$pdo->lastInsertId();

                // Create collaborateur role
                $pdo->prepare("INSERT INTO roles (name, label, description, is_system) VALUES ('collaborateur', 'Collaborateur', 'Rôle collaborateur avec droits limités', 1)")
                    ->execute();

                // Create admin user
                $hash = password_hash($adminPass, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $pdo->prepare("INSERT INTO users (cabinet_id, role_id, first_name, last_name, email, password, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
                $stmt->execute([$cabinetId, $adminRoleId, $adminFirst, $adminLast, $adminEmail, $hash]);

                // Create default year
                $yearStart = date('Y') . '-01-01';
                $yearEnd = date('Y') . '-12-31';
                $pdo->prepare("INSERT INTO years (cabinet_id, label, start_date, end_date, is_active) VALUES (?, ?, ?, ?, 1)")
                    ->execute([$cabinetId, 'Exercice ' . date('Y'), $yearStart, $yearEnd]);

                // Save app config
                if (empty($appUrl)) {
                    $appUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                }
                $appConfig = "<?php\nreturn [\n    'name' => 'CabExpert Platform',\n    'version' => '4.0.0',\n    'url' => " . var_export($appUrl, true) . ",\n    'debug' => false,\n    'timezone' => 'Africa/Casablanca',\n    'locale' => 'fr',\n    'currency' => 'MAD',\n    'currency_symbol' => 'DH',\n    'email_from' => 'noreply@cabexpert.com',\n    'email_from_name' => 'CabExpert Platform',\n    'upload_max_size' => 10485760,\n    'allowed_extensions' => ['pdf','doc','docx','xls','xlsx','csv','jpg','jpeg','png','gif','zip','rar','txt'],\n    'session_lifetime' => 7200,\n    'csrf_token_lifetime' => 3600,\n    'items_per_page' => 20,\n    'date_format' => 'd/m/Y',\n    'datetime_format' => 'd/m/Y H:i',\n];\n";
                file_put_contents(CONFIG_PATH . '/app.php', $appConfig);

                // Create storage directories
                @mkdir(STORAGE_PATH . '/uploads', 0755, true);
                @mkdir(STORAGE_PATH . '/logs', 0755, true);
                @mkdir(STORAGE_PATH . '/backups', 0755, true);
                @mkdir(STORAGE_PATH . '/cache', 0755, true);
                @mkdir(ROOT_PATH . '/public/uploads', 0755, true);

                // Mark as installed
                file_put_contents(CONFIG_PATH . '/installed.php', "<?php\n// CabExpert installed on " . date('Y-m-d H:i:s') . "\nreturn true;\n");

                $step = 4;
                $success = 'Installation terminée avec succès !';
            } catch (Exception $e) {
                $errors[] = 'Erreur : ' . $e->getMessage();
            }
        }

        if (!empty($errors)) {
            $step = 3;
        }
    }
}

// Check requirements
function checkRequirements(): array {
    $checks = [];
    $checks['php_version'] = ['label' => 'PHP 8.0+', 'ok' => version_compare(PHP_VERSION, '8.0.0', '>='), 'value' => PHP_VERSION];
    $checks['pdo_mysql'] = ['label' => 'PDO MySQL', 'ok' => extension_loaded('pdo_mysql'), 'value' => extension_loaded('pdo_mysql') ? 'Installé' : 'Manquant'];
    $checks['mbstring'] = ['label' => 'mbstring', 'ok' => extension_loaded('mbstring'), 'value' => extension_loaded('mbstring') ? 'Installé' : 'Manquant'];
    $checks['json'] = ['label' => 'JSON', 'ok' => extension_loaded('json'), 'value' => extension_loaded('json') ? 'Installé' : 'Manquant'];
    $checks['session'] = ['label' => 'Session', 'ok' => extension_loaded('session'), 'value' => extension_loaded('session') ? 'Installé' : 'Manquant'];
    $checks['fileinfo'] = ['label' => 'Fileinfo', 'ok' => extension_loaded('fileinfo'), 'value' => extension_loaded('fileinfo') ? 'Installé' : 'Manquant'];
    $checks['config_writable'] = ['label' => 'config/ accessible en écriture', 'ok' => is_writable(CONFIG_PATH), 'value' => is_writable(CONFIG_PATH) ? 'OK' : 'Non accessible'];
    $checks['storage_writable'] = ['label' => 'storage/ accessible en écriture', 'ok' => is_dir(STORAGE_PATH) && is_writable(STORAGE_PATH), 'value' => (is_dir(STORAGE_PATH) && is_writable(STORAGE_PATH)) ? 'OK' : 'Non accessible'];
    return $checks;
}

$requirements = checkRequirements();
$allPassed = !in_array(false, array_column($requirements, 'ok'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CabExpert - Installation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f0e8; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .installer { background: #fff; border-radius: 12px; box-shadow: 0 4px 24px rgba(0,0,0,0.1); max-width: 600px; width: 100%; overflow: hidden; }
        .header { background: #1a2332; color: #fff; padding: 30px; text-align: center; }
        .header h1 { font-size: 1.8rem; margin-bottom: 5px; }
        .header .gold { color: #c8a951; }
        .header p { opacity: 0.7; font-size: 0.9rem; }
        .body { padding: 30px; }
        .steps { display: flex; justify-content: center; gap: 8px; margin-bottom: 25px; }
        .step-dot { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 600; background: #e9e4da; color: #999; }
        .step-dot.active { background: #c8a951; color: #fff; }
        .step-dot.done { background: #27ae60; color: #fff; }
        h2 { color: #1a2332; margin-bottom: 15px; font-size: 1.2rem; }
        .fg { margin-bottom: 12px; }
        .fg label { display: block; font-weight: 600; font-size: 0.85rem; color: #555; margin-bottom: 4px; }
        .fg input, .fg select { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem; }
        .fg input:focus { outline: none; border-color: #c8a951; }
        .form-row { display: flex; gap: 12px; }
        .form-row .fg { flex: 1; }
        .btn { display: inline-block; padding: 12px 24px; border: none; border-radius: 6px; font-size: 0.95rem; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-gold { background: #c8a951; color: #fff; }
        .btn-gold:hover { background: #b89840; }
        .btn-out { background: transparent; color: #1a2332; border: 1px solid #ddd; }
        .check-list { list-style: none; }
        .check-list li { padding: 8px 0; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center; }
        .check-ok { color: #27ae60; font-weight: 600; }
        .check-fail { color: #e74c3c; font-weight: 600; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 15px; font-size: 0.9rem; }
        .alert-error { background: #ffeaea; color: #c0392b; border: 1px solid #f5c6cb; }
        .alert-success { background: #eafaf1; color: #27ae60; border: 1px solid #a9dfbf; }
        .footer { padding: 20px 30px; text-align: right; border-top: 1px solid #f0f0f0; }
        .success-icon { font-size: 3rem; text-align: center; margin-bottom: 15px; }
    </style>
</head>
<body>
<div class="installer">
    <div class="header">
        <h1>Cab<span class="gold">Expert</span></h1>
        <p>Assistant d'installation - v4.0</p>
    </div>

    <div class="body">
        <div class="steps">
            <div class="step-dot <?= $step >= 1 ? ($step > 1 ? 'done' : 'active') : '' ?>">1</div>
            <div class="step-dot <?= $step >= 2 ? ($step > 2 ? 'done' : 'active') : '' ?>">2</div>
            <div class="step-dot <?= $step >= 3 ? ($step > 3 ? 'done' : 'active') : '' ?>">3</div>
            <div class="step-dot <?= $step >= 4 ? 'done' : '' ?>">4</div>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
            <div><?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
        <!-- Step 1: Welcome -->
        <h2>Bienvenue dans l'installation de CabExpert</h2>
        <p style="color:#666;margin-bottom:15px;">CabExpert est une plateforme SaaS de gestion pour cabinets d'expertise comptable au Maroc.</p>
        <p style="color:#666;margin-bottom:15px;">Cet assistant va configurer votre base de donn&eacute;es et cr&eacute;er votre premier compte administrateur.</p>
        <h3 style="margin:15px 0 10px;font-size:1rem;">Pr&eacute;-requis :</h3>
        <ul class="check-list">
            <?php foreach ($requirements as $check): ?>
            <li>
                <span><?= $check['label'] ?></span>
                <span class="<?= $check['ok'] ? 'check-ok' : 'check-fail' ?>"><?= htmlspecialchars($check['value']) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>

        <?php if (!$allPassed): ?>
        <div class="alert alert-error" style="margin-top:15px;">Certains pr&eacute;-requis ne sont pas remplis. Veuillez les corriger avant de continuer.</div>
        <?php endif; ?>

        <div class="footer" style="padding:20px 0 0;border:0;">
            <form method="POST">
                <input type="hidden" name="action" value="check_requirements">
                <button type="submit" class="btn btn-gold" <?= !$allPassed ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>Continuer &rarr;</button>
            </form>
        </div>

        <?php elseif ($step === 2): ?>
        <!-- Step 2: Database -->
        <h2>Configuration de la base de donn&eacute;es</h2>
        <p style="color:#666;margin-bottom:15px;">Entrez les informations de connexion MySQL.</p>
        <form method="POST">
            <input type="hidden" name="action" value="save_database">
            <div class="form-row">
                <div class="fg"><label>Serveur MySQL</label><input type="text" name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? '127.0.0.1') ?>" required></div>
                <div class="fg"><label>Port</label><input type="number" name="db_port" value="<?= htmlspecialchars($_POST['db_port'] ?? '3306') ?>" required></div>
            </div>
            <div class="fg"><label>Nom de la base de donn&eacute;es</label><input type="text" name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? 'cabexpert') ?>" required></div>
            <div class="form-row">
                <div class="fg"><label>Utilisateur</label><input type="text" name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" required></div>
                <div class="fg"><label>Mot de passe</label><input type="password" name="db_pass" value=""></div>
            </div>
            <div class="footer" style="padding:20px 0 0;border:0;">
                <button type="submit" class="btn btn-gold">Installer la base &rarr;</button>
            </div>
        </form>

        <?php elseif ($step === 3): ?>
        <!-- Step 3: Admin account -->
        <h2>Cr&eacute;ation du cabinet et de l'administrateur</h2>
        <form method="POST">
            <input type="hidden" name="action" value="create_admin">

            <h3 style="font-size:.95rem;color:#c8a951;margin-bottom:10px;">Cabinet</h3>
            <div class="fg"><label>Nom du cabinet *</label><input type="text" name="cabinet_name" value="<?= htmlspecialchars($_POST['cabinet_name'] ?? '') ?>" required></div>
            <div class="fg"><label>Email du cabinet</label><input type="email" name="cabinet_email" value="<?= htmlspecialchars($_POST['cabinet_email'] ?? '') ?>"></div>

            <h3 style="font-size:.95rem;color:#c8a951;margin:15px 0 10px;">Administrateur</h3>
            <div class="form-row">
                <div class="fg"><label>Pr&eacute;nom *</label><input type="text" name="admin_first" value="<?= htmlspecialchars($_POST['admin_first'] ?? '') ?>" required></div>
                <div class="fg"><label>Nom *</label><input type="text" name="admin_last" value="<?= htmlspecialchars($_POST['admin_last'] ?? '') ?>" required></div>
            </div>
            <div class="fg"><label>Email *</label><input type="email" name="admin_email" value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>" required></div>
            <div class="fg"><label>Mot de passe * (min 6 caract&egrave;res)</label><input type="password" name="admin_pass" required></div>

            <h3 style="font-size:.95rem;color:#c8a951;margin:15px 0 10px;">Application</h3>
            <div class="fg"><label>URL du site (laisser vide pour d&eacute;tecter automatiquement)</label><input type="text" name="app_url" placeholder="https://cabexpert.acoconsulting.ma" value="<?= htmlspecialchars($_POST['app_url'] ?? '') ?>"></div>

            <div class="footer" style="padding:20px 0 0;border:0;">
                <button type="submit" class="btn btn-gold">Terminer l'installation &rarr;</button>
            </div>
        </form>

        <?php elseif ($step === 4): ?>
        <!-- Step 4: Success -->
        <div class="success-icon">&#10003;</div>
        <div class="alert alert-success" style="text-align:center;font-size:1.1rem;">
            <strong>Installation termin&eacute;e avec succ&egrave;s !</strong>
        </div>
        <p style="color:#666;text-align:center;margin:15px 0;">Votre plateforme CabExpert est pr&ecirc;te. Vous pouvez maintenant vous connecter avec les identifiants que vous avez cr&eacute;&eacute;s.</p>
        <div style="text-align:center;margin-top:20px;">
            <a href="/login" class="btn btn-gold">Acc&eacute;der &agrave; CabExpert &rarr;</a>
        </div>
        <p style="color:#999;text-align:center;margin-top:15px;font-size:0.8rem;">Pour des raisons de s&eacute;curit&eacute;, supprimez le dossier <code>public/install/</code> apr&egrave;s l'installation.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
