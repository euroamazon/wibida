<?php
/**
 * CabExpert — TwoFactorController
 *
 * Gère le cycle de vie de la 2FA :
 *
 *   GET  /2fa/setup           → page setup (QR + champ code)
 *   POST /2fa/enable          → confirme avec un code → active la 2FA
 *   POST /2fa/disable         → désactive (avec mot de passe ou code)
 *   POST /2fa/regenerate      → régénère les codes de secours
 *   GET  /2fa/challenge       → page challenge à la connexion
 *   POST /2fa/verify          → vérifie le code à la connexion
 */
class TwoFactorController
{
    /**
     * Page de setup 2FA (depuis le profil).
     * Génère un secret temporaire en session (pas en BDD tant que non confirmé).
     */
    public function setup(): void
    {
        Auth::requireLogin();
        $user = Auth::user();

        // Si déjà activée, rediriger vers le profil
        if (!empty($user['two_factor_enabled'])) {
            flash('info', 'La 2FA est déjà activée sur votre compte.');
            redirect('/profile?tab=security');
        }

        // Générer un secret en session (réutilisé tant que pas confirmé)
        if (empty($_SESSION['2fa_setup_secret'])) {
            $_SESSION['2fa_setup_secret'] = TwoFactor::generateSecret();
        }
        $secret = $_SESSION['2fa_setup_secret'];

        // Construire l'URL otpauth + QR
        $otpAuthUrl = TwoFactor::buildOtpAuthUrl($secret, $user['email'], 'CabExpert');
        $qrUrl      = TwoFactor::buildQrCodeUrl($otpAuthUrl, 220);

        // Formater le secret en groupes de 4 (lisibilité)
        $secretFormatted = trim(chunk_split($secret, 4, ' '));

        $pageTitle  = 'Activer la 2FA';
        $currentUri = '/2fa/setup';
        ob_start();
        include APP_PATH . '/Views/auth/2fa-setup.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Active la 2FA après vérification du premier code.
     */
    public function enable(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();

        if (!empty($user['two_factor_enabled'])) {
            flash('info', 'La 2FA est déjà activée.');
            redirect('/profile?tab=security');
        }

        $secret = $_SESSION['2fa_setup_secret'] ?? null;
        if (!$secret) {
            flash('error', 'Session expirée. Recommencez le setup.');
            redirect('/2fa/setup');
        }

        $code = trim(input('code', ''));
        if (!TwoFactor::verifyCode($secret, $code)) {
            flash('error', 'Code invalide. Vérifiez l\'heure de votre téléphone et réessayez.');
            redirect('/2fa/setup');
        }

        // Persister le secret + activer
        $db = Database::getInstance();
        $stmt = $db->prepare("
            UPDATE users
               SET two_factor_secret = ?, two_factor_enabled = 1, two_factor_method = 'totp',
                   two_factor_confirmed_at = NOW(), updated_at = NOW()
             WHERE id = ?
        ");
        $stmt->execute([$secret, $user['id']]);

        // Générer les backup codes
        $codes = BackupCodes::regenerate($user['id']);
        $_SESSION['2fa_backup_codes_show'] = $codes;

        // Refresh session
        $_SESSION['user']['two_factor_enabled'] = 1;
        $_SESSION['user']['two_factor_secret']  = $secret;
        $_SESSION['user']['two_factor_method']  = 'totp';
        $_SESSION['2fa_verified'] = true;  // session déjà vérifiée

        // Cleanup setup secret
        unset($_SESSION['2fa_setup_secret']);

        flash('success', '2FA activée avec succès ! Imprimez vos codes de secours.');
        redirect('/2fa/backup-codes');
    }

    /**
     * Affiche les codes de secours (UNE SEULE FOIS, après activation ou régénération).
     */
    public function showBackupCodes(): void
    {
        Auth::requireLogin();
        $user = Auth::user();

        $codes = $_SESSION['2fa_backup_codes_show'] ?? null;
        if (!$codes || !is_array($codes)) {
            flash('error', 'Codes de secours non disponibles. Régénérez-les depuis votre profil.');
            redirect('/profile?tab=security');
        }

        // Une fois affichés, supprimer de la session (sécurité)
        unset($_SESSION['2fa_backup_codes_show']);

        $pageTitle  = 'Codes de secours 2FA';
        $currentUri = '/2fa/backup-codes';
        ob_start();
        include APP_PATH . '/Views/auth/2fa-backup-codes.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Régénère les codes de secours (efface les anciens).
     */
    public function regenerateBackupCodes(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();
        if (empty($user['two_factor_enabled'])) {
            flash('error', 'La 2FA n\'est pas activée.');
            redirect('/profile?tab=security');
        }

        // Vérifier le mot de passe en sécurité
        $password = input('password', '');
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($password, $hash)) {
            flash('error', 'Mot de passe incorrect.');
            redirect('/profile?tab=security');
        }

        $codes = BackupCodes::regenerate($user['id']);
        $_SESSION['2fa_backup_codes_show'] = $codes;
        flash('success', 'Nouveaux codes générés. Les anciens sont invalidés.');
        redirect('/2fa/backup-codes');
    }

    /**
     * Désactive la 2FA (avec mot de passe).
     */
    public function disable(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();
        $password = input('password', '');

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($password, $hash)) {
            flash('error', 'Mot de passe incorrect.');
            redirect('/profile?tab=security');
        }

        $stmt = $db->prepare("
            UPDATE users
               SET two_factor_enabled = 0, two_factor_secret = NULL,
                   two_factor_method = NULL, two_factor_confirmed_at = NULL,
                   updated_at = NOW()
             WHERE id = ?
        ");
        $stmt->execute([$user['id']]);

        BackupCodes::deleteAll($user['id']);

        $_SESSION['user']['two_factor_enabled'] = 0;
        $_SESSION['user']['two_factor_secret']  = null;
        $_SESSION['user']['two_factor_method']  = null;
        unset($_SESSION['2fa_verified']);

        flash('success', '2FA désactivée. Votre compte est moins protégé : pensez à utiliser un mot de passe fort.');
        redirect('/profile?tab=security');
    }

    /**
     * Page challenge : affichée juste après login si 2FA active mais pas encore vérifiée.
     */
    public function challenge(): void
    {
        // Cas spécial : on ne fait PAS Auth::requireLogin() ici car la session
        // utilisateur est déjà chargée mais pas "complète" (2fa_verified=false).
        if (empty($_SESSION['user'])) {
            redirect('/login');
        }
        $user = $_SESSION['user'];

        if (empty($user['two_factor_enabled'])) {
            $_SESSION['2fa_verified'] = true; // 2FA pas active = considéré comme vérifié
            redirect('/dashboard');
        }
        if (!empty($_SESSION['2fa_verified'])) {
            redirect('/dashboard');
        }

        // Préparer la page (layout minimal sans sidebar pour le challenge)
        $pageTitle = 'Vérification 2FA';
        $blocked   = !TwoFactor::canAttempt((int)$user['id']);
        $blockedFor = TwoFactor::blockedFor((int)$user['id']);
        $remainingBackupCodes = BackupCodes::countRemaining((int)$user['id']);

        include APP_PATH . '/Views/auth/2fa-challenge.php';
    }

    /**
     * Vérifie le code 2FA à la connexion (TOTP ou backup code).
     */
    public function verify(): void
    {
        if (empty($_SESSION['user'])) {
            redirect('/login');
        }
        if (class_exists('Csrf')) Csrf::validate();

        $user = $_SESSION['user'];
        $userId = (int)$user['id'];

        // Anti-brute-force
        if (!TwoFactor::canAttempt($userId)) {
            flash('error', 'Trop de tentatives. Réessayez dans quelques minutes.');
            redirect('/2fa/challenge');
        }

        $code = trim(input('code', ''));
        $useBackup = !empty(input('use_backup', ''));

        $valid = false;

        if ($useBackup) {
            // Vérifier comme backup code
            $valid = BackupCodes::verifyAndConsume($userId, $code);
        } else {
            // Vérifier comme TOTP
            $secret = $user['two_factor_secret'] ?? '';
            if ($secret) {
                $valid = TwoFactor::verifyCode($secret, $code);
            }
        }

        TwoFactor::recordAttempt($userId, $valid);

        if (!$valid) {
            flash('error', $useBackup ? 'Code de secours invalide ou déjà utilisé.' : 'Code 2FA invalide.');
            redirect('/2fa/challenge');
        }

        // OK : marquer la session comme 2FA-verified
        $_SESSION['2fa_verified'] = true;

        // Si c'était un backup code, alerter sur le compteur restant
        if ($useBackup) {
            $remaining = BackupCodes::countRemaining($userId);
            if ($remaining <= 2) {
                flash('warn', "⚠️ Il vous reste seulement $remaining code(s) de secours. Pensez à les régénérer.");
            } else {
                flash('info', "Code de secours utilisé. Il vous en reste $remaining.");
            }
        }

        // Redirect : si le user a une URL d'origine, y aller, sinon dashboard
        $redirect = $_SESSION['2fa_redirect_after'] ?? '/dashboard';
        unset($_SESSION['2fa_redirect_after']);
        redirect($redirect);
    }

    // =========================================================================
    //  LOT B : Email OTP fallback
    // =========================================================================

    /**
     * Activer l'Email OTP comme fallback (depuis le profil).
     * Pré-requis : 2FA TOTP déjà activée.
     */
    public function enableEmail(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();
        if (empty($user['two_factor_enabled'])) {
            flash('error', 'Activez d\'abord la 2FA TOTP avant d\'ajouter l\'Email comme fallback.');
            redirect('/profile?tab=security');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE users SET email_2fa_enabled = 1, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);

        $_SESSION['user']['email_2fa_enabled'] = 1;

        flash('success', 'Email OTP activé comme méthode de secours. Vous pourrez recevoir un code par email si vous n\'avez plus accès à votre application.');
        redirect('/profile?tab=security');
    }

    /**
     * Désactiver l'Email OTP fallback.
     */
    public function disableEmail(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE users SET email_2fa_enabled = 0, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);

        $_SESSION['user']['email_2fa_enabled'] = 0;

        flash('success', 'Email OTP désactivé.');
        redirect('/profile?tab=security');
    }

    /**
     * Demande l'envoi d'un code par email (depuis la page challenge).
     */
    public function requestEmail(): void
    {
        if (empty($_SESSION['user'])) {
            redirect('/login');
        }
        if (class_exists('Csrf')) Csrf::validate();

        $user = $_SESSION['user'];
        $userId = (int)$user['id'];

        // Vérifier que email_2fa est bien activé pour ce user
        if (empty($user['email_2fa_enabled'])) {
            flash('error', 'L\'option email n\'est pas activée pour votre compte.');
            redirect('/2fa/challenge');
        }

        $result = EmailOtp::sendOtp($userId);
        if (!$result['ok']) {
            flash('error', $result['message']);
            redirect('/2fa/challenge');
        }

        $_SESSION['2fa_email_pending'] = true;
        flash('success', $result['message']);
        redirect('/2fa/email-verify');
    }

    /**
     * Page de saisie du code email.
     */
    public function emailVerify(): void
    {
        if (empty($_SESSION['user'])) {
            redirect('/login');
        }
        if (empty($_SESSION['2fa_email_pending'])) {
            redirect('/2fa/challenge');
        }

        $user = $_SESSION['user'];
        $maskedEmail = EmailOtp::maskEmail($user['email'] ?? '');
        $cooldown = EmailOtp::cooldownLeft((int)$user['id']);

        $pageTitle = 'Vérification par email';
        include APP_PATH . '/Views/auth/2fa-email-verify.php';
    }

    /**
     * Vérifie un code email saisi (page email-verify).
     */
    public function verifyEmail(): void
    {
        if (empty($_SESSION['user'])) {
            redirect('/login');
        }
        if (class_exists('Csrf')) Csrf::validate();

        $user = $_SESSION['user'];
        $userId = (int)$user['id'];

        // Anti-brute-force (réutilise celui du TOTP)
        if (!TwoFactor::canAttempt($userId)) {
            flash('error', 'Trop de tentatives. Réessayez dans quelques minutes.');
            redirect('/2fa/email-verify');
        }

        $code = trim(input('code', ''));
        $valid = EmailOtp::verifyCode($userId, $code);

        TwoFactor::recordAttempt($userId, $valid);

        if (!$valid) {
            flash('error', 'Code email invalide ou expiré.');
            redirect('/2fa/email-verify');
        }

        // OK : marquer la session vérifiée
        $_SESSION['2fa_verified'] = true;
        unset($_SESSION['2fa_email_pending']);

        flash('success', '✅ Connexion réussie via code email.');

        $redirect = $_SESSION['2fa_redirect_after'] ?? '/dashboard';
        unset($_SESSION['2fa_redirect_after']);
        redirect($redirect);
    }

    // =========================================================================
    //  LOT B : Reset super-admin (déblocage 2FA d'un user)
    // =========================================================================

    /**
     * Désactive la 2FA d'un user (action super-admin uniquement).
     * Loggé dans two_factor_admin_resets pour audit.
     */
    public function adminReset(): void
    {
        Auth::requireLogin();
        if (!Auth::isSuperAdmin()) {
            flash('error', 'Action réservée aux super-administrateurs.');
            redirect('/platform');
        }
        if (class_exists('Csrf')) Csrf::validate();

        $targetId = (int)input('user_id', 0);
        $reason = trim(input('reason', ''));
        if ($targetId <= 0) {
            flash('error', 'User ID invalide.');
            redirect('/platform/cabinets');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, cabinet_id, email, two_factor_enabled FROM users WHERE id = ?");
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();
        if (!$target) {
            flash('error', 'Utilisateur introuvable.');
            redirect('/platform/cabinets');
        }
        if (empty($target['two_factor_enabled'])) {
            flash('info', 'La 2FA n\'était pas active pour cet utilisateur.');
            redirect('/platform/cabinets/' . (int)$target['cabinet_id']);
        }

        // Reset complet
        $stmt = $db->prepare("
            UPDATE users
               SET two_factor_enabled = 0, two_factor_secret = NULL,
                   two_factor_method = NULL, two_factor_confirmed_at = NULL,
                   email_2fa_enabled = 0, updated_at = NOW()
             WHERE id = ?
        ");
        $stmt->execute([$targetId]);

        // Supprimer les codes de secours et tentatives
        $db->prepare("DELETE FROM two_factor_backup_codes WHERE user_id = ?")->execute([$targetId]);
        $db->prepare("DELETE FROM two_factor_attempts WHERE user_id = ?")->execute([$targetId]);
        $db->prepare("DELETE FROM two_factor_email_codes WHERE user_id = ?")->execute([$targetId]);

        // Audit log
        $superAdmin = Auth::user();
        $stmt = $db->prepare("
            INSERT INTO two_factor_admin_resets (target_user_id, super_admin_id, reason, ip_address, reset_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $targetId,
            (int)$superAdmin['id'],
            $reason ?: null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        flash('success', "✅ 2FA désactivée pour {$target['email']}. L'utilisateur peut se reconnecter et activer sa 2FA à nouveau.");
        redirect('/platform/cabinets/' . (int)$target['cabinet_id']);
    }
}
