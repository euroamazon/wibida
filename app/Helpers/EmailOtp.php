<?php
/**
 * CabExpert — EmailOtp Helper
 *
 * Gère les codes OTP envoyés par email (fallback 2FA).
 * Codes à 6 chiffres, valides 10 minutes, à usage unique.
 *
 * Anti-spam : 1 demande par 60 secondes par user, max 3 par heure.
 */
class EmailOtp
{
    /** Durée de validité du code (en secondes) */
    private const VALIDITY_SECONDS = 600; // 10 minutes

    /** Délai minimum entre deux envois (anti-spam) */
    private const RESEND_COOLDOWN = 60; // 1 minute

    /** Nombre max d'envois par fenêtre de comptage */
    private const MAX_SENDS_PER_HOUR = 3;

    /**
     * Génère un code à 6 chiffres et l'envoie par email à l'utilisateur.
     *
     * @param int $userId
     * @return array ['ok' => bool, 'message' => string, 'cooldown_left' => int seconds]
     */
    public static function sendOtp(int $userId): array
    {
        $db = Database::getInstance();

        // Récupérer infos user
        $stmt = $db->prepare("SELECT id, email, first_name, last_name, email_2fa_last_sent_at FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return ['ok' => false, 'message' => 'Utilisateur introuvable.'];
        }

        // Anti-spam : check cooldown
        if (!empty($user['email_2fa_last_sent_at'])) {
            $lastSentTs = strtotime($user['email_2fa_last_sent_at']);
            $elapsed = time() - $lastSentTs;
            if ($elapsed < self::RESEND_COOLDOWN) {
                return [
                    'ok' => false,
                    'message' => 'Veuillez patienter avant de redemander un code.',
                    'cooldown_left' => self::RESEND_COOLDOWN - $elapsed,
                ];
            }
        }

        // Anti-spam : max N envois par heure
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM two_factor_email_codes
             WHERE user_id = ? AND sent_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->execute([$userId]);
        if ((int)$stmt->fetchColumn() >= self::MAX_SENDS_PER_HOUR) {
            return ['ok' => false, 'message' => 'Trop d\'envois. Réessayez dans une heure.'];
        }

        // Générer un code à 6 chiffres
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = password_hash($code, PASSWORD_BCRYPT);

        // Enregistrer en BDD
        $stmt = $db->prepare("
            INSERT INTO two_factor_email_codes (user_id, code_hash, expires_at, ip_address, sent_at)
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), ?, NOW())
        ");
        $stmt->execute([
            $userId,
            $hash,
            self::VALIDITY_SECONDS,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        // Mettre à jour le timestamp anti-spam
        $stmt = $db->prepare("UPDATE users SET email_2fa_last_sent_at = NOW() WHERE id = ?");
        $stmt->execute([$userId]);

        // Envoyer l'email
        $emailSent = self::sendEmail($user, $code);
        if (!$emailSent) {
            return ['ok' => false, 'message' => 'Erreur lors de l\'envoi de l\'email. Vérifiez la config SMTP.'];
        }

        return [
            'ok' => true,
            'message' => 'Code envoyé à ' . self::maskEmail($user['email']),
            'cooldown_left' => self::RESEND_COOLDOWN,
        ];
    }

    /**
     * Vérifie un code OTP saisi par l'utilisateur.
     * Si valide : marque le code comme utilisé et retourne true.
     *
     * @param int $userId
     * @param string $userInput Code saisi (6 chiffres).
     * @return bool
     */
    public static function verifyCode(int $userId, string $userInput): bool
    {
        $userInput = preg_replace('/\D/', '', $userInput);
        if (strlen($userInput) !== 6) {
            return false;
        }

        $db = Database::getInstance();

        // Récupérer les codes encore valides et non utilisés
        $stmt = $db->prepare("
            SELECT id, code_hash FROM two_factor_email_codes
             WHERE user_id = ? AND used_at IS NULL AND expires_at > NOW()
             ORDER BY sent_at DESC
             LIMIT 5
        ");
        $stmt->execute([$userId]);
        $candidates = $stmt->fetchAll();

        foreach ($candidates as $row) {
            if (password_verify($userInput, $row['code_hash'])) {
                // Marquer comme utilisé
                $upd = $db->prepare("UPDATE two_factor_email_codes SET used_at = NOW() WHERE id = ?");
                $upd->execute([$row['id']]);
                // Invalider les autres codes en attente du même user (sécurité)
                $upd = $db->prepare("UPDATE two_factor_email_codes SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL");
                $upd->execute([$userId]);
                return true;
            }
        }
        return false;
    }

    /**
     * Construit + envoie l'email avec le code OTP.
     */
    private static function sendEmail(array $user, string $code): bool
    {
        $appName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
        $firstName = $user['first_name'] ?? '';

        // Construire le HTML (template inline pour ne pas dépendre d'un fichier)
        $html = self::buildEmailHtml($firstName, $code, $appName);
        $subject = "🔐 Votre code de vérification — $appName";

        // Utiliser le helper Mailer existant
        if (!class_exists('Mailer')) {
            error_log('[EmailOtp] Mailer class not found');
            return false;
        }

        try {
            $result = Mailer::send($user['email'], $subject, $html, [
                'category' => '2fa_otp',
                'tag'      => 'security',
            ]);
            return !empty($result['success']);
        } catch (Exception $e) {
            error_log('[EmailOtp] Send failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Template HTML de l'email OTP.
     */
    private static function buildEmailHtml(string $firstName, string $code, string $appName): string
    {
        $codeFormatted = substr($code, 0, 3) . ' ' . substr($code, 3, 3);
        $year = date('Y');
        $appNameEsc = htmlspecialchars($appName, ENT_QUOTES, 'UTF-8');
        $firstNameEsc = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Code de vérification</title></head>
<body style="margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;background:#f3f4f6;">
    <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#f3f4f6;padding:40px 20px;">
        <tr><td align="center">
            <table cellpadding="0" cellspacing="0" border="0" width="540" style="background:#fff;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);overflow:hidden;">

                <!-- Header -->
                <tr><td style="background:linear-gradient(135deg,#1c4a8a 0%,#2c5cb0 100%);padding:32px 40px;text-align:center;">
                    <div style="font-size:48px;line-height:1;margin-bottom:8px;">🔐</div>
                    <h1 style="color:#fff;margin:0;font-size:24px;font-weight:600;">Code de vérification</h1>
                    <p style="color:rgba(255,255,255,0.85);margin:8px 0 0 0;font-size:14px;">{$appNameEsc}</p>
                </td></tr>

                <!-- Body -->
                <tr><td style="padding:32px 40px;color:#1f2937;">
                    <p style="font-size:16px;margin:0 0 16px 0;">Bonjour {$firstNameEsc},</p>
                    <p style="font-size:14px;color:#4b5563;line-height:1.6;margin:0 0 24px 0;">
                        Vous avez demandé un code de vérification pour vous connecter à votre compte. Saisissez le code ci-dessous dans la page de vérification :
                    </p>

                    <!-- Code box -->
                    <div style="background:#f9fafb;border:2px dashed #d1d5db;border-radius:12px;padding:24px;text-align:center;margin:24px 0;">
                        <div style="font-family:'Courier New',monospace;font-size:36px;letter-spacing:8px;color:#1c4a8a;font-weight:700;">{$codeFormatted}</div>
                        <div style="font-size:12px;color:#6b7280;margin-top:8px;">Valide 10 minutes</div>
                    </div>

                    <!-- Warning -->
                    <div style="background:#fff4dd;border-left:4px solid #f59e0b;padding:14px 16px;border-radius:6px;margin:24px 0;">
                        <p style="margin:0;font-size:13px;color:#8a5a00;">
                            <strong>⚠️ Important :</strong> Si vous n'avez pas demandé ce code, ignorez ce message et changez immédiatement votre mot de passe.
                        </p>
                    </div>

                    <p style="font-size:13px;color:#6b7280;margin:24px 0 0 0;line-height:1.5;">
                        Ne partagez jamais ce code, même avec un membre de notre équipe. Le {$appNameEsc} ne vous demandera jamais votre code de vérification.
                    </p>
                </td></tr>

                <!-- Footer -->
                <tr><td style="background:#f9fafb;padding:20px 40px;text-align:center;border-top:1px solid #e6e8ec;">
                    <p style="font-size:12px;color:#9ca3af;margin:0;">
                        © {$year} {$appNameEsc} — Cet email a été envoyé automatiquement, merci de ne pas y répondre.
                    </p>
                </td></tr>

            </table>
        </td></tr>
    </table>
</body></html>
HTML;
    }

    /**
     * Masque un email pour l'affichage : k****@example.ma
     */
    public static function maskEmail(string $email): string
    {
        if (!str_contains($email, '@')) return '***';
        [$local, $domain] = explode('@', $email, 2);
        $maskedLocal = strlen($local) <= 2
            ? str_repeat('*', strlen($local))
            : substr($local, 0, 1) . str_repeat('*', strlen($local) - 1);
        return $maskedLocal . '@' . $domain;
    }

    /**
     * Combien de secondes avant que l'user puisse redemander ?
     */
    public static function cooldownLeft(int $userId): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT email_2fa_last_sent_at FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $last = $stmt->fetchColumn();
        if (!$last) return 0;
        $elapsed = time() - strtotime($last);
        return max(0, self::RESEND_COOLDOWN - $elapsed);
    }

    /**
     * Cleanup automatique des codes expirés (à appeler depuis un cron).
     */
    public static function cleanup(): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("DELETE FROM two_factor_email_codes WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $stmt->execute();
        return $stmt->rowCount();
    }
}
