<?php
/**
 * CabExpert — BackupCodes Helper
 *
 * Gestion des codes de secours 2FA.
 * Codes au format XXXX-XXXX (8 caractères + tiret) pour faciliter la lecture/saisie.
 *
 * Stockés en BDD sous forme bcrypt-hashée (jamais en clair).
 * Chaque code = usage unique.
 */
class BackupCodes
{
    /** Nombre de codes générés en une fois */
    public const COUNT = 10;

    /** Format du code : 8 caractères, alphanumeric uppercase */
    private const ALPHABET = 'ABCDEFGHIJKLMNPQRSTUVWXYZ23456789'; // sans O/0/1/I (ambigus)
    private const CODE_LENGTH = 8;

    /**
     * Génère N codes pour un user (les anciens sont supprimés).
     * Retourne les codes en clair (à afficher UNE SEULE fois à l'utilisateur).
     *
     * @param int $userId
     * @return array Liste des codes en clair (format XXXX-XXXX).
     */
    public static function regenerate(int $userId): array
    {
        $db = Database::getInstance();

        // Supprimer les anciens codes
        $stmt = $db->prepare("DELETE FROM two_factor_backup_codes WHERE user_id = ?");
        $stmt->execute([$userId]);

        // Générer N nouveaux codes
        $codes = [];
        $stmt = $db->prepare("
            INSERT INTO two_factor_backup_codes (user_id, code_hash, created_at)
            VALUES (?, ?, NOW())
        ");
        for ($i = 0; $i < self::COUNT; $i++) {
            $code = self::generateCode();
            $hash = password_hash($code, PASSWORD_BCRYPT);
            $stmt->execute([$userId, $hash]);
            $codes[] = $code;
        }
        return $codes;
    }

    /**
     * Génère un code random au format XXXX-XXXX.
     */
    private static function generateCode(): string
    {
        $alphabet = self::ALPHABET;
        $alphaLen = strlen($alphabet);
        $half1 = '';
        $half2 = '';
        $bytes = random_bytes(self::CODE_LENGTH);
        for ($i = 0; $i < self::CODE_LENGTH / 2; $i++) {
            $half1 .= $alphabet[ord($bytes[$i]) % $alphaLen];
        }
        for ($i = self::CODE_LENGTH / 2; $i < self::CODE_LENGTH; $i++) {
            $half2 .= $alphabet[ord($bytes[$i]) % $alphaLen];
        }
        return $half1 . '-' . $half2;
    }

    /**
     * Vérifie qu'un code saisi correspond à un code de secours actif (non utilisé).
     * Si oui, marque le code comme utilisé.
     *
     * @param int $userId
     * @param string $userInput Code saisi (avec ou sans tiret, casse insensible).
     * @return bool true si le code était valide ET non utilisé.
     */
    public static function verifyAndConsume(int $userId, string $userInput): bool
    {
        // Normaliser : majuscules, supprimer espaces et tirets
        $normalized = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $userInput));
        if (strlen($normalized) !== self::CODE_LENGTH) {
            return false;
        }
        // Reformater au format XXXX-XXXX
        $formatted = substr($normalized, 0, 4) . '-' . substr($normalized, 4);

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT id, code_hash FROM two_factor_backup_codes
             WHERE user_id = ? AND used_at IS NULL
        ");
        $stmt->execute([$userId]);
        $unused = $stmt->fetchAll();

        foreach ($unused as $row) {
            if (password_verify($formatted, $row['code_hash'])) {
                // Marquer comme utilisé
                $upd = $db->prepare("UPDATE two_factor_backup_codes SET used_at = NOW() WHERE id = ?");
                $upd->execute([$row['id']]);
                return true;
            }
        }
        return false;
    }

    /**
     * Combien de codes restent disponibles ?
     */
    public static function countRemaining(int $userId): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM two_factor_backup_codes
             WHERE user_id = ? AND used_at IS NULL
        ");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Supprime tous les codes pour un user (utile à la désactivation 2FA).
     */
    public static function deleteAll(int $userId): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("DELETE FROM two_factor_backup_codes WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
}
