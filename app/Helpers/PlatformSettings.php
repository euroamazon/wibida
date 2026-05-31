<?php
/**
 * PlatformSettings — Accès centralisé aux settings plateforme (cabinet_id = 0).
 *
 * Usage :
 *   $appName = PlatformSettings::get('app_name', 'CabExpert');
 *   PlatformSettings::set('app_name', 'Mon App');
 *   $group = PlatformSettings::getGroup('smtp'); // toutes les smtp_*
 *
 * Avantages :
 *   - Cache statique (une seule requête par clé)
 *   - Cast automatique (bool/int)
 *   - Upsert propre
 */
class PlatformSettings
{
    private static array $cache = [];
    private static bool $allLoaded = false;

    /**
     * Récupère une setting globale avec valeur par défaut.
     */
    public static function get(string $key, $default = null)
    {
        self::loadAll();
        return self::$cache[$key] ?? $default;
    }

    /**
     * Version cast en bool.
     */
    public static function getBool(string $key, bool $default = false): bool
    {
        $v = self::get($key);
        if ($v === null) return $default;
        return in_array(strtolower((string)$v), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Version cast en int.
     */
    public static function getInt(string $key, int $default = 0): int
    {
        $v = self::get($key);
        if ($v === null || $v === '') return $default;
        return (int)$v;
    }

    /**
     * Version cast depuis JSON.
     */
    public static function getJson(string $key, array $default = []): array
    {
        $v = self::get($key);
        if (empty($v)) return $default;
        $decoded = json_decode($v, true);
        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * Récupère toutes les settings d'un groupe (ex: 'smtp' => ['smtp_host', 'smtp_port', ...]).
     */
    public static function getGroup(string $group): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE cabinet_id = 0 AND `group` = ?");
        $stmt->execute([$group]);
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[$row['setting_key']] = $row['setting_value'];
        }
        return $result;
    }

    /**
     * Met à jour une setting (upsert).
     */
    public static function set(string $key, $value, string $type = 'string', string $group = 'general'): bool
    {
        $db = Database::getInstance();
        // Si valeur est un array → JSON
        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            $type = 'json';
        }
        // Si bool → "0" ou "1"
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
            $type = 'bool';
        }
        $value = (string)$value;

        // Upsert
        $check = $db->prepare("SELECT id FROM settings WHERE cabinet_id = 0 AND setting_key = ? LIMIT 1");
        $check->execute([$key]);
        $id = $check->fetchColumn();

        if ($id) {
            $up = $db->prepare("UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE id = ?");
            $ok = $up->execute([$value, $id]);
        } else {
            $ins = $db->prepare("INSERT INTO settings (cabinet_id, `group`, setting_key, setting_value, type, created_at, updated_at) VALUES (0, ?, ?, ?, ?, NOW(), NOW())");
            $ok = $ins->execute([$group, $key, $value, $type]);
        }

        // Invalider le cache
        self::$cache[$key] = $value;
        return $ok;
    }

    /**
     * Charge toutes les settings en une seule requête (appelé lazy).
     */
    private static function loadAll(): void
    {
        if (self::$allLoaded) return;
        try {
            $db = Database::getInstance();
            $stmt = $db->query("SELECT setting_key, setting_value FROM settings WHERE cabinet_id = 0");
            foreach ($stmt->fetchAll() as $row) {
                self::$cache[$row['setting_key']] = $row['setting_value'];
            }
            self::$allLoaded = true;
        } catch (Throwable $e) {
            // Silent fail si la table n'existe pas encore (install)
            self::$allLoaded = true;
        }
    }

    /**
     * Force le rechargement du cache (après update en masse).
     */
    public static function clearCache(): void
    {
        self::$cache = [];
        self::$allLoaded = false;
    }

    // ========================================================================
    // HELPERS MÉTIER
    // ========================================================================

    /**
     * Nom de l'application (branding).
     */
    public static function appName(): string
    {
        return self::get('app_name', 'CabExpert');
    }

    /**
     * URL logo.
     */
    public static function appLogo(): string
    {
        return self::get('app_logo_url', '/assets/img/logo.png');
    }

    // ========================================================================
    // BRANDING — COULEURS
    // ========================================================================

    /**
     * Couleurs par défaut (correspondent au CSS principal style.css).
     * Si l'utilisateur n'a rien personnalisé, ces valeurs s'appliquent.
     */
    public const DEFAULT_PRIMARY_COLOR = '#0f1e36';  // --navy
    public const DEFAULT_ACCENT_COLOR  = '#c9a84c';  // --gold

    /**
     * Couleur principale (sidebar, header). Retourne la valeur configurée OU le défaut.
     */
    public static function primaryColor(): string
    {
        $color = self::get('primary_color', '');
        return self::isValidHexColor($color) ? $color : self::DEFAULT_PRIMARY_COLOR;
    }

    /**
     * Couleur d'accent (boutons, éléments actifs). Retourne la valeur configurée OU le défaut.
     */
    public static function accentColor(): string
    {
        $color = self::get('accent_color', '');
        return self::isValidHexColor($color) ? $color : self::DEFAULT_ACCENT_COLOR;
    }

    /**
     * Vérifie si une chaîne est un code hexadécimal valide (#RRGGBB ou #RGB).
     */
    public static function isValidHexColor(string $color): bool
    {
        return (bool)preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color);
    }

    /**
     * Génère une variation plus claire d'une couleur hex (pour les hovers, gradients).
     * Augmente la luminosité de X% (entre 0 et 100).
     */
    public static function lightenColor(string $hex, int $percent = 15): string
    {
        if (!self::isValidHexColor($hex)) return $hex;

        // Normaliser le format #RGB en #RRGGBB
        if (strlen($hex) === 4) {
            $hex = '#' . str_repeat($hex[1], 2) . str_repeat($hex[2], 2) . str_repeat($hex[3], 2);
        }

        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));

        $r = min(255, (int)($r + (255 - $r) * $percent / 100));
        $g = min(255, (int)($g + (255 - $g) * $percent / 100));
        $b = min(255, (int)($b + (255 - $b) * $percent / 100));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Génère une variation plus sombre d'une couleur hex.
     */
    public static function darkenColor(string $hex, int $percent = 15): string
    {
        if (!self::isValidHexColor($hex)) return $hex;

        if (strlen($hex) === 4) {
            $hex = '#' . str_repeat($hex[1], 2) . str_repeat($hex[2], 2) . str_repeat($hex[3], 2);
        }

        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));

        $r = max(0, (int)($r * (100 - $percent) / 100));
        $g = max(0, (int)($g * (100 - $percent) / 100));
        $b = max(0, (int)($b * (100 - $percent) / 100));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Génère le bloc <style> à injecter dans le <head> pour appliquer les couleurs personnalisées.
     * Retourne une chaîne vide si aucune couleur personnalisée (pour économiser du HTML).
     */
    public static function brandingStyleBlock(): string
    {
        $primary = self::get('primary_color', '');
        $accent = self::get('accent_color', '');

        // Si aucune couleur personnalisée, retourner vide
        $hasPrimary = !empty($primary) && self::isValidHexColor($primary) && $primary !== self::DEFAULT_PRIMARY_COLOR;
        $hasAccent = !empty($accent) && self::isValidHexColor($accent) && $accent !== self::DEFAULT_ACCENT_COLOR;

        if (!$hasPrimary && !$hasAccent) {
            return '';
        }

        $css = "<style id=\"branding-overrides\">\n:root {\n";

        if ($hasPrimary) {
            $primaryLight = self::lightenColor($primary, 15);
            $css .= "  --navy: $primary !important;\n";
            $css .= "  --navy-light: $primaryLight !important;\n";
        }

        if ($hasAccent) {
            $accentLight = self::lightenColor($accent, 15);
            $css .= "  --gold: $accent !important;\n";
            $css .= "  --gold-light: $accentLight !important;\n";
        }

        $css .= "}\n</style>";
        return $css;
    }

    // ========================================================================

    /**
     * Email de support.
     */
    public static function supportEmail(): string
    {
        return self::get('support_email', 'support@cabexpert.com');
    }

    /**
     * Mode maintenance actif ?
     */
    public static function isMaintenanceMode(): bool
    {
        return self::getBool('maintenance_mode');
    }

    /**
     * Bandeau global configuré ?
     */
    public static function globalBanner(): ?array
    {
        if (!self::getBool('global_banner_enabled')) return null;
        $msg = self::get('global_banner_message', '');
        if (empty($msg)) return null;
        return [
            'message' => $msg,
            'type' => self::get('global_banner_type', 'info'),
        ];
    }

    /**
     * SMTP configuré ?
     */
    public static function smtpConfigured(): bool
    {
        return self::getBool('smtp_enabled')
            && !empty(self::get('smtp_host'))
            && !empty(self::get('smtp_username'));
    }

    /**
     * Politique mot de passe (tableau).
     */
    public static function passwordPolicy(): array
    {
        return [
            'min_length' => self::getInt('password_min_length', 8),
            'uppercase'  => self::getBool('password_require_uppercase', true),
            'number'     => self::getBool('password_require_number', true),
            'special'    => self::getBool('password_require_special', false),
        ];
    }
}
