<?php
/**
 * CabExpert Platform v4 - Installation Wizard
 */

session_start();
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');

// Block if already installed
if (file_exists(CONFIG_PATH . '/installed.php')) {
    die('<div style="text-align:center;padding:50px;font-family:sans-serif;"><h1>CabExpert est déjà installé</h1><p><a href="/">Accéder à l\'application</a></p></div>');
}

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = '';
$success = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = (int)($_POST['step'] ?? 1);

    if ($step === 1) {
        // Check requirements - just proceed
        header('Location: ?step=2');
        exit;
    }

    if ($step === 2) {
        // Database config
        $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
        $dbPort = (int)($_POST['db_port'] ?? 3306);
        $dbName = trim($_POST['db_name'] ?? '');
        $dbUser = trim($_POST['db_user'] ?? '');
        $dbPass = $_POST['db_pass'] ?? '';
        $dbPrefix = trim($_POST['db_prefix'] ?? '');

        if (empty($dbName) || empty($dbUser)) {
            $error = 'Nom de base et utilisateur obligatoires.';
        } else {
            // Test connection
            try {
                $dsn = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
                $pdo = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

                // Create database if not exists
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `{$dbName}`");

                $_SESSION['install_db'] = [
                    'host' => $dbHost, 'port' => $dbPort, 'database' => $dbName,
                    'username' => $dbUser, 'password' => $dbPass, 'prefix' => $dbPrefix,
                ];
                header('Location: ?step=3');
                exit;
            } catch (PDOException $e) {
                $error = 'Erreur de connexion: ' . $e->getMessage();
            }
        }
    }

    if ($step === 3) {
        // App config
        $_SESSION['install_app'] = [
            'name' => trim($_POST['app_name'] ?? 'CabExpert Platform'),
            'url' => rtrim(trim($_POST['app_url'] ?? ''), '/'),
            'debug' => !empty($_POST['app_debug']),
            'timezone' => $_POST['timezone'] ?? 'Africa/Casablanca',
            'locale' => 'fr',
            'currency' => $_POST['currency'] ?? 'MAD',
            'email_from' => trim($_POST['email_from'] ?? ''),
        ];
        header('Location: ?step=4');
        exit;
    }

    if ($step === 4) {
        // Super admin
        $saFirstName = trim($_POST['sa_first_name'] ?? '');
        $saLastName = trim($_POST['sa_last_name'] ?? '');
        $saEmail = trim($_POST['sa_email'] ?? '');
        $saPassword = $_POST['sa_password'] ?? '';
        $saPasswordConfirm = $_POST['sa_password_confirm'] ?? '';

        if (empty($saEmail) || empty($saPassword) || empty($saFirstName)) {
            $error = 'Tous les champs sont obligatoires.';
        } elseif ($saPassword !== $saPasswordConfirm) {
            $error = 'Les mots de passe ne correspondent pas.';
        } elseif (strlen($saPassword) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } else {
            $_SESSION['install_admin'] = [
                'first_name' => $saFirstName,
                'last_name' => $saLastName,
                'email' => $saEmail,
                'password' => $saPassword,
            ];
            header('Location: ?step=5');
            exit;
        }
    }

    if ($step === 5) {
        // Execute installation
        $dbConf = $_SESSION['install_db'] ?? null;
        $appConf = $_SESSION['install_app'] ?? null;
        $adminConf = $_SESSION['install_admin'] ?? null;

        if (!$dbConf || !$appConf || !$adminConf) {
            $error = 'Données d\'installation incomplètes. Recommencez.';
            $step = 1;
        } else {
            try {
                // Connect
                $dsn = "mysql:host={$dbConf['host']};port={$dbConf['port']};dbname={$dbConf['database']};charset=utf8mb4";
                $pdo = new PDO($dsn, $dbConf['username'], $dbConf['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);

                // Run schema
                $schema = file_get_contents(ROOT_PATH . '/database/schema.sql');
                $pdo->exec($schema);

                // Run seed
                $seed = file_get_contents(ROOT_PATH . '/database/seed.sql');
                $pdo->exec($seed);

                // Create super admin
                $hash = password_hash($adminConf['password'], PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $pdo->prepare("INSERT INTO users (cabinet_id, role_id, first_name, last_name, email, password, is_super_admin, status) VALUES (NULL, 1, ?, ?, ?, ?, 1, 'active')");
                $stmt->execute([$adminConf['first_name'], $adminConf['last_name'], $adminConf['email'], $hash]);

                // Write database config
                $dbConfigContent = "<?php\nreturn [\n    'host' => " . var_export($dbConf['host'], true) . ",\n    'port' => " . $dbConf['port'] . ",\n    'database' => " . var_export($dbConf['database'], true) . ",\n    'username' => " . var_export($dbConf['username'], true) . ",\n    'password' => " . var_export($dbConf['password'], true) . ",\n    'charset' => 'utf8mb4',\n    'collation' => 'utf8mb4_unicode_ci',\n    'prefix' => " . var_export($dbConf['prefix'], true) . ",\n];\n";
                file_put_contents(CONFIG_PATH . '/database.php', $dbConfigContent);

                // Write app config
                $appConfigContent = "<?php\nreturn [\n    'name' => " . var_export($appConf['name'], true) . ",\n    'version' => '4.0.0',\n    'url' => " . var_export($appConf['url'], true) . ",\n    'debug' => " . ($appConf['debug'] ? 'true' : 'false') . ",\n    'timezone' => " . var_export($appConf['timezone'], true) . ",\n    'locale' => 'fr',\n    'currency' => " . var_export($appConf['currency'], true) . ",\n    'currency_symbol' => 'DH',\n    'email_from' => " . var_export($appConf['email_from'], true) . ",\n    'email_from_name' => " . var_export($appConf['name'], true) . ",\n    'upload_max_size' => 10485760,\n    'allowed_extensions' => ['pdf','doc','docx','xls','xlsx','csv','jpg','jpeg','png','gif','zip','rar','txt'],\n    'session_lifetime' => 7200,\n    'csrf_token_lifetime' => 3600,\n    'items_per_page' => 20,\n    'date_format' => 'd/m/Y',\n    'datetime_format' => 'd/m/Y H:i',\n];\n";
                file_put_contents(CONFIG_PATH . '/app.php', $appConfigContent);

                // Mark as installed
                file_put_contents(CONFIG_PATH . '/installed.php', "<?php\n// Installed on " . date('Y-m-d H:i:s') . "\nreturn true;\n");

                // Create upload directories
                $uploadDir = ROOT_PATH . '/public/uploads';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                $logDir = ROOT_PATH . '/storage/logs';
                if (!is_dir($logDir)) mkdir($logDir, 0755, true);

                // Clear session
                unset($_SESSION['install_db'], $_SESSION['install_app'], $_SESSION['install_admin']);

                $step = 6;
                $success = 'Installation terminée avec succès !';
            } catch (\Exception $e) {
                $error = 'Erreur d\'installation: ' . $e->getMessage();
            }
        }
    }
}

// Check PHP requirements
$requirements = [
    ['PHP >= 8.0', version_compare(PHP_VERSION, '8.0.0', '>=')],
    ['Extension PDO', extension_loaded('pdo')],
    ['Extension PDO MySQL', extension_loaded('pdo_mysql')],
    ['Extension mbstring', extension_loaded('mbstring')],
    ['Extension json', extension_loaded('json')],
    ['Extension fileinfo', extension_loaded('fileinfo')],
    ['Extension session', extension_loaded('session')],
    ['config/ accessible en écriture', is_writable(CONFIG_PATH)],
    ['storage/ accessible en écriture', is_writable(ROOT_PATH . '/storage')],
    ['public/uploads/ accessible en écriture', is_writable(ROOT_PATH . '/public/uploads') || @mkdir(ROOT_PATH . '/public/uploads', 0755, true)],
];
$allPassed = true;
foreach ($requirements as $req) {
    if (!$req[1]) $allPassed = false;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Installation — CabExpert Platform</title>
<link rel="stylesheet" href="/css/style.css">
</head>
<body>
<div class="install-wrap">
<div class="install-card">
    <div class="logo">CabExpert</div>
    <p class="text-center text-muted" style="margin-bottom:5px;">Installation de la plateforme v4.0</p>

    <div class="install-steps">
        <div class="install-step <?= $step === 1 ? 'active' : ($step > 1 ? 'done' : '') ?>">1. Prérequis</div>
        <div class="install-step <?= $step === 2 ? 'active' : ($step > 2 ? 'done' : '') ?>">2. Base de données</div>
        <div class="install-step <?= $step === 3 ? 'active' : ($step > 3 ? 'done' : '') ?>">3. Application</div>
        <div class="install-step <?= $step === 4 ? 'active' : ($step > 4 ? 'done' : '') ?>">4. Super Admin</div>
        <div class="install-step <?= $step === 5 ? 'active' : ($step > 5 ? 'done' : '') ?>">5. Installation</div>
        <div class="install-step <?= $step === 6 ? 'active' : '' ?>">6. Terminé</div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
    <!-- Step 1: Requirements -->
    <h3>Vérification des prérequis</h3>
    <div style="margin:15px 0;">
        <?php foreach ($requirements as $req): ?>
        <div class="check-item">
            <span class="<?= $req[1] ? 'check-ok' : 'check-fail' ?>"><?= $req[1] ? '✓' : '✕' ?></span>
            <?= htmlspecialchars($req[0]) ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if ($allPassed): ?>
    <form method="POST">
        <input type="hidden" name="step" value="1">
        <button type="submit" class="btn btn-gold btn-block">Continuer →</button>
    </form>
    <?php else: ?>
    <div class="alert alert-error">Certains prérequis ne sont pas satisfaits. Veuillez les corriger avant de continuer.</div>
    <?php endif; ?>

    <?php elseif ($step === 2): ?>
    <!-- Step 2: Database -->
    <h3>Configuration base de données</h3>
    <form method="POST">
        <input type="hidden" name="step" value="2">
        <div class="form-row">
            <div class="fg"><label>Hôte</label><input type="text" name="db_host" value="127.0.0.1" required></div>
            <div class="fg"><label>Port</label><input type="number" name="db_port" value="3306" required></div>
        </div>
        <div class="fg"><label>Nom de la base de données</label><input type="text" name="db_name" value="cabexpert" required></div>
        <div class="form-row">
            <div class="fg"><label>Utilisateur</label><input type="text" name="db_user" value="root" required></div>
            <div class="fg"><label>Mot de passe</label><input type="password" name="db_pass"></div>
        </div>
        <div class="fg"><label>Préfixe des tables (optionnel)</label><input type="text" name="db_prefix" placeholder="ex: ce_"></div>
        <button type="submit" class="btn btn-gold btn-block">Tester et continuer →</button>
    </form>

    <?php elseif ($step === 3): ?>
    <!-- Step 3: App Config -->
    <h3>Configuration de l'application</h3>
    <form method="POST">
        <input type="hidden" name="step" value="3">
        <div class="fg"><label>Nom de l'application</label><input type="text" name="app_name" value="CabExpert Platform" required></div>
        <div class="fg"><label>URL de l'application</label><input type="url" name="app_url" value="<?= 'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') ?>" required></div>
        <div class="form-row">
            <div class="fg"><label>Fuseau horaire</label>
                <select name="timezone">
                    <option value="Africa/Casablanca" selected>Africa/Casablanca (GMT+1)</option>
                    <option value="Europe/Paris">Europe/Paris (GMT+1/+2)</option>
                    <option value="UTC">UTC</option>
                </select>
            </div>
            <div class="fg"><label>Devise</label>
                <select name="currency">
                    <option value="MAD" selected>MAD (Dirham)</option>
                    <option value="EUR">EUR (Euro)</option>
                    <option value="USD">USD (Dollar)</option>
                    <option value="TND">TND (Dinar)</option>
                    <option value="XOF">XOF (CFA)</option>
                </select>
            </div>
        </div>
        <div class="fg"><label>Email système</label><input type="email" name="email_from" value="noreply@cabexpert.com"></div>
        <div class="fg">
            <label><input type="checkbox" name="app_debug" value="1"> Mode debug (développement uniquement)</label>
        </div>
        <button type="submit" class="btn btn-gold btn-block">Continuer →</button>
    </form>

    <?php elseif ($step === 4): ?>
    <!-- Step 4: Super Admin -->
    <h3>Compte Super Administrateur</h3>
    <form method="POST">
        <input type="hidden" name="step" value="4">
        <div class="form-row">
            <div class="fg"><label>Prénom *</label><input type="text" name="sa_first_name" required></div>
            <div class="fg"><label>Nom *</label><input type="text" name="sa_last_name" required></div>
        </div>
        <div class="fg"><label>Email *</label><input type="email" name="sa_email" required></div>
        <div class="form-row">
            <div class="fg"><label>Mot de passe *</label><input type="password" name="sa_password" required minlength="8"></div>
            <div class="fg"><label>Confirmer *</label><input type="password" name="sa_password_confirm" required></div>
        </div>
        <p class="text-muted fs-sm">Minimum 8 caractères.</p>
        <button type="submit" class="btn btn-gold btn-block">Continuer →</button>
    </form>

    <?php elseif ($step === 5): ?>
    <!-- Step 5: Install -->
    <h3>Lancer l'installation</h3>
    <div style="margin:15px 0;font-size:.9rem;">
        <div class="check-item"><span class="check-ok">✓</span> Prérequis vérifiés</div>
        <div class="check-item"><span class="check-ok">✓</span> Base de données configurée</div>
        <div class="check-item"><span class="check-ok">✓</span> Application configurée</div>
        <div class="check-item"><span class="check-ok">✓</span> Super admin défini</div>
    </div>
    <p style="font-size:.85rem;color:var(--text-light);margin-bottom:15px;">L'installation va créer les tables, insérer les données initiales et configurer l'application.</p>
    <form method="POST">
        <input type="hidden" name="step" value="5">
        <button type="submit" class="btn btn-gold btn-block btn-lg">Installer CabExpert →</button>
    </form>

    <?php elseif ($step === 6): ?>
    <!-- Step 6: Done -->
    <div class="text-center" style="padding:20px 0;">
        <div style="font-size:3rem;margin-bottom:10px;">✅</div>
        <h2 style="color:var(--success);">Installation réussie !</h2>
        <p style="margin:15px 0;color:var(--text-light);">CabExpert Platform v4 est installé et prêt à l'emploi.</p>
        <div style="background:var(--cream);border-radius:var(--r);padding:15px;text-align:left;margin:15px 0;font-size:.85rem;">
            <strong>Accès Super Admin :</strong><br>
            URL : <a href="/platform/login">/platform/login</a><br>
            <strong>Accès Cabinet :</strong><br>
            URL : <a href="/login">/login</a>
        </div>
        <a href="/platform/login" class="btn btn-gold btn-lg">Accéder à la plateforme →</a>
    </div>
    <?php endif; ?>

    <div class="text-center" style="margin-top:20px;">
        <span class="text-muted fs-sm">CabExpert Platform v4.0 — Installation</span>
    </div>
</div>
</div>
</body>
</html>
