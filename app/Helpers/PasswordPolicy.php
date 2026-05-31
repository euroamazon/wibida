<?php
/**
 * PasswordPolicy — Validation des mots de passe selon la politique configurée.
 *
 * Usage :
 *   $errors = PasswordPolicy::validate($password);
 *   if (!empty($errors)) { /* afficher erreurs *\/ }
 */
class PasswordPolicy
{
    /**
     * Valide un mot de passe contre la politique actuelle.
     *
     * @return array Liste de messages d'erreur (vide si OK).
     */
    public static function validate(string $password): array
    {
        $errors = [];
        if (!class_exists('PlatformSettings')) {
            // Politique par défaut si helper non disponible
            if (strlen($password) < 8) $errors[] = 'Au moins 8 caractères.';
            return $errors;
        }

        $policy = PlatformSettings::passwordPolicy();

        if (strlen($password) < $policy['min_length']) {
            $errors[] = 'Au moins ' . $policy['min_length'] . ' caractères.';
        }
        if ($policy['uppercase'] && !preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Au moins une lettre majuscule (A-Z).';
        }
        if ($policy['number'] && !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Au moins un chiffre (0-9).';
        }
        if ($policy['special'] && !preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Au moins un caractère spécial (!@#$%...).';
        }

        return $errors;
    }

    /**
     * Vérifie si valide. Pratique pour conditions courtes.
     */
    public static function isValid(string $password): bool
    {
        return empty(self::validate($password));
    }

    /**
     * Renvoie un descriptif lisible de la politique pour l'afficher au user.
     */
    public static function describe(): string
    {
        if (!class_exists('PlatformSettings')) {
            return 'Au moins 8 caractères.';
        }
        $policy = PlatformSettings::passwordPolicy();
        $parts = ['Au moins ' . $policy['min_length'] . ' caractères'];
        if ($policy['uppercase']) $parts[] = 'une majuscule';
        if ($policy['number'])    $parts[] = 'un chiffre';
        if ($policy['special'])   $parts[] = 'un caractère spécial';
        return implode(', ', $parts) . '.';
    }
}
