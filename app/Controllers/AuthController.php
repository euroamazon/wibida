<?php

class AuthController
{
    public function loginPage(): void
    {
        if (Auth::check()) {
            redirect('/dashboard');
        }

        // Détection automatique du cabinet via le sous-domaine
        $currentCabinet = Tenant::resolveCabinet();

        // Si on est sur le domaine principal (pas de sous-domaine),
        // on redirige vers /platform/login (super admin uniquement, pas de cabinet sur le domaine racine)
        if (!$currentCabinet) {
            redirect('/platform/login');
        }

        // Vérifier que le cabinet est utilisable
        if (!in_array($currentCabinet['status'], ['active', 'trial'])) {
            $pageTitle = 'Cabinet inaccessible';
            $statusMsg = match($currentCabinet['status']) {
                'suspended' => 'Ce cabinet a été suspendu. Merci de contacter votre administrateur.',
                'expired'   => 'L\'abonnement de ce cabinet a expiré.',
                default     => 'Ce cabinet n\'est pas accessible pour le moment.',
            };
            include APP_PATH . '/Views/auth/cabinet-inaccessible.php';
            return;
        }

        $pageTitle = 'Connexion';
        $cabinet = $currentCabinet;
        include APP_PATH . '/Views/auth/login.php';
    }

    public function login(): void
    {
        $email = trim(input('email', ''));
        $password = input('password', '');

        if (empty($email) || empty($password)) {
            flash('error', 'Veuillez remplir tous les champs.');
            redirect('/login');
        }

        // Le cabinet est imposé par le sous-domaine
        $currentCabinet = Tenant::resolveCabinet();
        if (!$currentCabinet) {
            flash('error', 'Aucun cabinet détecté sur ce domaine.');
            redirect('/login');
        }

        // ---- RATE LIMITING (anti brute-force) ----
        // Bloque après N échecs sur les 15 dernières minutes (email + IP).
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $maxAttempts = class_exists('PlatformSettings')
            ? PlatformSettings::getInt('max_login_attempts', 5)
            : 5;
        $maxAttempts = max(3, min(20, $maxAttempts));

        if (self::recentFailedAttempts($email, $ip) >= $maxAttempts) {
            self::logLoginAttempt($email, $ip, false, (int)$currentCabinet['id']);
            flash('error', "Trop de tentatives échouées. Réessayez dans 15 minutes.");
            redirect('/login');
        }

        // On ne permet PAS la connexion croisée : l'user doit appartenir à CE cabinet
        if (Auth::attempt($email, $password, (int)$currentCabinet['id'])) {
            self::logLoginAttempt($email, $ip, true, (int)$currentCabinet['id']);
            $user = Auth::user();
            if ($user['role_name'] === 'client') {
                redirect('/portail');
            }
            redirect('/dashboard');
        }

        self::logLoginAttempt($email, $ip, false, (int)$currentCabinet['id']);
        flash('error', 'Identifiants incorrects.');
        redirect('/login');
    }

    /**
     * Compte les tentatives de connexion échouées récentes (15 dernières minutes)
     * pour un couple email + IP donné.
     */
    private static function recentFailedAttempts(string $email, string $ip): int
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM login_attempts
                 WHERE email = ? AND ip_address = ? AND success = 0
                   AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
            );
            $stmt->execute([$email, $ip]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            // En cas d'erreur SQL (ex: table absente), ne pas bloquer la connexion légitime
            error_log('[AuthController] recentFailedAttempts: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Journalise une tentative de connexion (réussie ou non).
     */
    private static function logLoginAttempt(string $email, string $ip, bool $success, ?int $cabinetId = null): void
    {
        try {
            $db = Database::getInstance();
            $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
            $db->prepare(
                "INSERT INTO login_attempts (email, ip_address, user_agent, success, cabinet_id, attempted_at)
                 VALUES (?, ?, ?, ?, ?, NOW())"
            )->execute([$email, $ip, $ua, $success ? 1 : 0, $cabinetId]);
        } catch (Throwable $e) {
            error_log('[AuthController] logLoginAttempt: ' . $e->getMessage());
        }
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/login');
    }

    public function resetPasswordPage(): void
    {
        // Détection du cabinet pour afficher son nom si présent
        $currentCabinet = Tenant::resolveCabinet();
        include APP_PATH . '/Views/auth/reset-password.php';
    }

    public function resetPassword(): void
    {
        $email = trim(input('email', ''));
        if (empty($email)) {
            flash('error', 'Veuillez saisir votre email.');
            redirect('/password/reset');
        }

        $db = Database::getInstance();

        // Limiter la recherche au cabinet détecté par le sous-domaine (sécurité)
        $currentCabinet = Tenant::resolveCabinet();
        if ($currentCabinet) {
            $stmt = $db->prepare("SELECT id, first_name, last_name, email FROM users WHERE email = ? AND cabinet_id = ? AND status = 'active' AND deleted_at IS NULL");
            $stmt->execute([$email, $currentCabinet['id']]);
        } else {
            $stmt = $db->prepare("SELECT id, first_name, last_name, email, cabinet_id FROM users WHERE email = ? AND status = 'active' AND deleted_at IS NULL");
            $stmt->execute([$email]);
        }
        $user = $stmt->fetch();

        if ($user) {
            $token = generateToken();
            $db->prepare("UPDATE users SET password_reset_token = ?, password_reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?")
                ->execute([$token, $user['id']]);

            // Construire l'URL de reset (avec le bon sous-domaine du cabinet si présent)
            $scheme = (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['SERVER_PORT'] ?? '') == 443) ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'app.wibida.com';
            $resetUrl = $scheme . '://' . $host . '/password/new?token=' . urlencode($token);

            // Envoyer l'email
            try {
                if (class_exists('Mailer')) {
                    // Construire le nom complet (first_name + last_name)
                    $userName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                    if (empty($userName)) $userName = 'Utilisateur';

                    $cabinetName = $currentCabinet['name'] ?? 'CabExpert';
                    $appName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';

                    $subject = "🔐 Réinitialisation de votre mot de passe - " . $appName;
                    $htmlBody = self::buildResetPasswordEmail($userName, $cabinetName, $resetUrl, $appName);

                    $sendResult = Mailer::send($user['email'], $subject, $htmlBody, [
                        'reply_to' => null,
                    ]);

                    if (!$sendResult['success']) {
                        // Logger l'erreur côté serveur mais ne pas la dévoiler à l'utilisateur
                        error_log('[AuthController] Reset email failed for ' . $email . ' : ' . ($sendResult['error'] ?? 'unknown'));
                    } else {
                        // Log de succès dans Audit
                        if (class_exists('Audit')) {
                            Audit::log('password_reset_email_sent', 'users', $user['id']);
                        }
                    }
                } else {
                    error_log('[AuthController] Mailer class not found — reset email NOT sent');
                }
            } catch (Throwable $e) {
                error_log('[AuthController] Reset email exception : ' . $e->getMessage());
            }
        }

        // Toujours afficher le même message, qu'un compte existe ou non (sécurité — ne pas révéler les emails enregistrés)
        flash('success', '✉️ Si un compte existe avec cet email, un lien de réinitialisation a été envoyé. Vérifiez votre boîte mail (et les spams).');
        redirect('/password/reset');
    }

    /**
     * Construit le contenu HTML de l'email de réinitialisation de mot de passe.
     */
    private static function buildResetPasswordEmail(string $userName, string $cabinetName, string $resetUrl, string $appName): string
    {
        $escapedUser = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
        $escapedCabinet = htmlspecialchars($cabinetName, ENT_QUOTES, 'UTF-8');
        $escapedApp = htmlspecialchars($appName, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Réinitialisation de mot de passe</title>
</head>
<body style="margin:0;padding:0;font-family:Arial,sans-serif;background:#f5f5f7;">
<table cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#f5f5f7;padding:30px 0;">
<tr><td align="center">
<table cellpadding="0" cellspacing="0" border="0" width="600" style="max-width:600px;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.08);">
    <!-- Header -->
    <tr><td style="background:linear-gradient(135deg,#1a2d4a,#2c4267);color:#fff;padding:30px 40px;text-align:center;">
        <h1 style="margin:0;font-size:24px;font-weight:600;">🔐 Réinitialisation de mot de passe</h1>
        <p style="margin:8px 0 0 0;font-size:14px;opacity:.85;">{$escapedApp}</p>
    </td></tr>

    <!-- Body -->
    <tr><td style="padding:35px 40px;color:#333;line-height:1.6;font-size:15px;">
        <p style="margin:0 0 16px 0;">Bonjour <strong>{$escapedUser}</strong>,</p>

        <p style="margin:0 0 16px 0;">
            Vous avez demandé la réinitialisation de votre mot de passe pour votre compte sur
            <strong>{$escapedCabinet}</strong>.
        </p>

        <p style="margin:0 0 24px 0;">
            Cliquez sur le bouton ci-dessous pour choisir un nouveau mot de passe :
        </p>

        <!-- Bouton -->
        <table cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 28px auto;">
            <tr><td style="background:#d4af37;border-radius:8px;text-align:center;">
                <a href="{$resetUrl}" style="display:inline-block;padding:14px 32px;color:#1a2d4a;text-decoration:none;font-weight:700;font-size:15px;">
                    🔑 Réinitialiser mon mot de passe
                </a>
            </td></tr>
        </table>

        <!-- Lien manuel -->
        <p style="margin:0 0 16px 0;font-size:13px;color:#666;">
            Ou copiez-collez ce lien dans votre navigateur :
        </p>
        <p style="margin:0 0 24px 0;padding:12px 14px;background:#f5f5f7;border-radius:6px;font-size:12px;font-family:monospace;word-break:break-all;color:#444;">
            {$resetUrl}
        </p>

        <!-- Avertissement -->
        <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#fff3e0;border-left:3px solid #e65100;border-radius:6px;margin:0 0 16px 0;">
            <tr><td style="padding:12px 16px;font-size:13px;color:#5d4037;">
                ⏱ <strong>Ce lien expire dans 1 heure.</strong><br>
                🔒 Si vous n'avez pas demandé cette réinitialisation, ignorez cet email — votre mot de passe ne sera pas modifié.
            </td></tr>
        </table>
    </td></tr>

    <!-- Footer -->
    <tr><td style="background:#fafafa;padding:20px 40px;text-align:center;font-size:12px;color:#888;border-top:1px solid #eee;">
        <p style="margin:0;">{$escapedApp} — Plateforme de gestion comptable</p>
        <p style="margin:6px 0 0 0;">Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
HTML;
    }

    public function newPasswordPage(): void
    {
        $token = input('token', '');
        if (empty($token)) redirect('/login');
        include APP_PATH . '/Views/auth/new-password.php';
    }

    public function newPassword(): void
    {
        $token = input('token', '');
        $password = input('password', '');
        $confirm = input('password_confirm', '');

        if (empty($token) || empty($password) || $password !== $confirm) {
            flash('error', 'Données invalides ou mots de passe non identiques.');
            redirect('/password/new?token=' . urlencode($token));
        }

        if (strlen($password) < 8) {
            flash('error', 'Le mot de passe doit contenir au moins 8 caractères.');
            redirect('/password/new?token=' . urlencode($token));
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM users WHERE password_reset_token = ? AND password_reset_expires > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            flash('error', 'Lien invalide ou expiré.');
            redirect('/login');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare("UPDATE users SET password = ?, password_reset_token = NULL, password_reset_expires = NULL WHERE id = ?")
            ->execute([$hash, $user['id']]);

        flash('success', 'Mot de passe modifié avec succès.');
        redirect('/login');
    }
}
