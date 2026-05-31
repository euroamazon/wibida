<?php
/**
 * CabExpert Platform v4 - CSRF Protection
 */

class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_token_time']) || (time() - $_SESSION['csrf_token_time'] > 3600)) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . self::token() . '">';
    }

    public static function validate(): void
    {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(403);
            if (isAjax()) {
                jsonResponse(['error' => 'Token CSRF invalide'], 403);
            }
            flash('error', 'Session expirée, veuillez réessayer.');
            back();
        }
    }

    /**
     * Alias de validate() pour compatibilité.
     */
    public static function check(): void
    {
        self::validate();
    }

    /**
     * Validation silencieuse retournant un bool (sans redirect).
     */
    public static function isValid(): bool
    {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }
}
