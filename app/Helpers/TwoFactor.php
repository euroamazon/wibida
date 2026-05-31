<?php
/**
 * CabExpert — TwoFactor Helper
 *
 * Implémentation TOTP (Time-based One-Time Password) selon la RFC 6238.
 * Compatible avec Google Authenticator, Authy, 1Password, Microsoft Authenticator, etc.
 *
 * Aucune dépendance externe (pure PHP).
 *
 * Usage typique :
 *
 *   // Génération du secret pour un nouvel utilisateur
 *   $secret = TwoFactor::generateSecret();
 *   $qrUrl  = TwoFactor::buildOtpAuthUrl($secret, $userEmail, 'CabExpert');
 *
 *   // Affichage du QR (via service externe ou JS)
 *   echo '<img src="https://api.qrserver.com/v1/create-qr-code/?data=' . urlencode($qrUrl) . '">';
 *
 *   // Vérification d'un code saisi par l'utilisateur
 *   if (TwoFactor::verifyCode($secret, $userInput)) { ... }
 */
class TwoFactor
{
    /** @var int Nombre de digits du code (standard : 6) */
    private const DIGITS = 6;

    /** @var int Période en secondes (standard : 30) */
    private const PERIOD = 30;

    /** @var int Tolérance window : on accepte le code des N périodes avant et après (clock drift) */
    private const WINDOW = 1; // ±30 secondes

    /** @var string Algorithme de hash (Google Authenticator utilise SHA1) */
    private const ALGO = 'sha1';

    /** @var string Alphabet base32 pour les secrets */
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Génère un secret TOTP base32 cryptographiquement sûr.
     *
     * @param int $length Nombre de caractères (16 = 80 bits, 32 = 160 bits recommandé par RFC).
     * @return string Secret en base32 (lettres A-Z et chiffres 2-7).
     */
    public static function generateSecret(int $length = 32): string
    {
        $secret = '';
        $alphabet = self::BASE32_ALPHABET;
        $alphaLen = strlen($alphabet);

        // Utilise un PRNG cryptographique
        $randomBytes = random_bytes($length);
        for ($i = 0; $i < $length; $i++) {
            $secret .= $alphabet[ord($randomBytes[$i]) % $alphaLen];
        }
        return $secret;
    }

    /**
     * Construit l'URL otpauth:// utilisée pour générer le QR code.
     * Format : otpauth://totp/{label}?secret={secret}&issuer={issuer}
     *
     * @param string $secret Secret base32.
     * @param string $accountName Identifiant utilisateur (souvent email).
     * @param string $issuer Nom de l'application (ex: "CabExpert").
     * @return string URL otpauth.
     */
    public static function buildOtpAuthUrl(string $secret, string $accountName, string $issuer = 'CabExpert'): string
    {
        $issuerEnc      = rawurlencode($issuer);
        $accountNameEnc = rawurlencode($accountName);
        $label          = "{$issuerEnc}:{$accountNameEnc}";

        $params = http_build_query([
            'secret'    => $secret,
            'issuer'    => $issuer,
            'algorithm' => 'SHA1',
            'digits'    => self::DIGITS,
            'period'    => self::PERIOD,
        ]);

        return "otpauth://totp/{$label}?{$params}";
    }

    /**
     * Construit l'URL d'un service public de génération de QR code (Google Charts ou alternatives).
     * Utile pour afficher le QR sans embarquer une lib JS dans la vue.
     *
     * @param string $otpAuthUrl URL otpauth (depuis buildOtpAuthUrl).
     * @param int $size Taille en pixels.
     * @return string URL du QR code (image PNG).
     */
    public static function buildQrCodeUrl(string $otpAuthUrl, int $size = 220): string
    {
        // api.qrserver.com est gratuit, sans API key, fiable
        return 'https://api.qrserver.com/v1/create-qr-code/?'
            . http_build_query([
                'size'   => "{$size}x{$size}",
                'data'   => $otpAuthUrl,
                'margin' => 0,
            ]);
    }

    /**
     * Vérifie qu'un code TOTP saisi par l'utilisateur correspond au secret.
     * Tolère un drift d'horloge (±1 période = ±30s par défaut).
     *
     * @param string $secret Secret base32 stocké en BDD.
     * @param string $userCode Code saisi (string, chiffres uniquement).
     * @return bool true si le code est valide.
     */
    public static function verifyCode(string $secret, string $userCode): bool
    {
        $userCode = preg_replace('/\D/', '', $userCode);
        if (strlen($userCode) !== self::DIGITS) {
            return false;
        }

        $currentTimestep = (int) floor(time() / self::PERIOD);

        // Vérifie le timestep courant et ±WINDOW
        for ($i = -self::WINDOW; $i <= self::WINDOW; $i++) {
            $expected = self::generateCode($secret, $currentTimestep + $i);
            if (hash_equals($expected, $userCode)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Génère le code TOTP attendu pour un timestep donné.
     * Implémentation directe de la RFC 6238 + RFC 4226 (HOTP).
     *
     * @param string $secret Secret base32.
     * @param int $timestep Timestep (= floor(time() / 30) habituellement).
     * @return string Code à 6 chiffres avec leading zeros.
     */
    public static function generateCode(string $secret, int $timestep): string
    {
        // 1. Décoder le secret base32 en binaire
        $key = self::base32Decode($secret);

        // 2. Le timestep doit être encodé sur 8 octets big-endian
        // pack('N*', high, low) — pour PHP < 7.x on devait splitter en 2 mots de 32 bits ;
        // depuis PHP 5.6.3+ on peut utiliser pack('J', ...) pour un quadword 64 bits big-endian.
        $time = pack('J', $timestep);

        // 3. HMAC-SHA1
        $hash = hash_hmac(self::ALGO, $time, $key, true);

        // 4. Truncate dynamique (RFC 4226 §5.3)
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $binary = (
              ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            |  (ord($hash[$offset + 3]) & 0xFF)
        );

        // 5. Modulo 10^digits + padding
        $code = $binary % (10 ** self::DIGITS);
        return str_pad((string)$code, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Décode une chaîne base32 (RFC 4648) en binaire.
     * Tolérant : ignore espaces et `=` de padding.
     *
     * @param string $base32 Chaîne base32 (A-Z, 2-7, padding =).
     * @return string Binaire (raw bytes).
     */
    private static function base32Decode(string $base32): string
    {
        // Nettoyer
        $base32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $base32));

        $alphabet = self::BASE32_ALPHABET;
        $bits   = '';
        $output = '';

        // Convertir chaque char en 5 bits
        $len = strlen($base32);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos($alphabet, $base32[$i]);
            if ($pos === false) continue;
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        // Regrouper par octets (8 bits)
        $byteCount = intdiv(strlen($bits), 8);
        for ($i = 0; $i < $byteCount; $i++) {
            $byte = substr($bits, $i * 8, 8);
            $output .= chr(bindec($byte));
        }
        return $output;
    }

    // =========================================================================
    //  Anti-brute-force
    // =========================================================================

    /**
     * Vérifie qu'un user n'a pas dépassé la limite de tentatives.
     *
     * @param int $userId
     * @param int $maxAttempts Nombre max de tentatives échouées sur la window.
     * @param int $windowSeconds Window de comptage (secondes).
     * @return bool true si l'user peut tenter, false si bloqué.
     */
    public static function canAttempt(int $userId, int $maxAttempts = 5, int $windowSeconds = 900): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM two_factor_attempts
             WHERE user_id = ? AND success = 0
               AND attempted_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        $stmt->execute([$userId, $windowSeconds]);
        $failures = (int)$stmt->fetchColumn();
        return $failures < $maxAttempts;
    }

    /**
     * Enregistre une tentative (succès ou échec).
     */
    public static function recordAttempt(int $userId, bool $success): void
    {
        $db = Database::getInstance();
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = $db->prepare("
            INSERT INTO two_factor_attempts (user_id, success, ip_address, attempted_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $success ? 1 : 0, $ip]);
    }

    /**
     * Combien de secondes avant que l'user puisse retenter (si bloqué) ?
     */
    public static function blockedFor(int $userId, int $maxAttempts = 5, int $windowSeconds = 900): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT attempted_at FROM two_factor_attempts
             WHERE user_id = ? AND success = 0
               AND attempted_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
             ORDER BY attempted_at ASC
             LIMIT 1
        ");
        $stmt->execute([$userId, $windowSeconds]);
        $oldest = $stmt->fetchColumn();
        if (!$oldest) return 0;
        $oldestTs = strtotime($oldest);
        $blockedUntil = $oldestTs + $windowSeconds;
        return max(0, $blockedUntil - time());
    }
}
