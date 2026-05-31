<?php
/**
 * CabExpert Platform v4 - Tenant Isolation Middleware
 *
 * Détecte le cabinet via le SOUS-DOMAINE de l'URL :
 *   - cabexpert.ma              → domaine racine (super admin / landing)
 *   - aco.cabexpert.ma          → cabinet avec slug "aco"
 *   - mon-cabinet.cabexpert.ma  → cabinet avec slug "mon-cabinet"
 */

class Tenant
{
    private static ?string $detectedSlug = null;
    private static ?array $detectedCabinet = null;
    private static bool $slugDetected = false;

    /**
     * Nom du domaine principal (sans sous-domaine).
     * Peut être surchargé via config/app.php ou config/domain.php.
     */
    public static function mainDomain(): string
    {
        $config = require CONFIG_PATH . '/app.php';
        if (!empty($config['main_domain'])) {
            return $config['main_domain'];
        }
        // Fallback : déduction depuis l'URL en cours
        $host = $_SERVER['HTTP_HOST'] ?? 'cabexpert.ma';
        $parts = explode('.', $host);
        // Si 3 parties et que la première est le sous-domaine cabinet → on enlève
        if (count($parts) >= 3) {
            array_shift($parts);
        }
        return implode('.', $parts);
    }

    /**
     * Détecte le slug du cabinet depuis l'URL.
     * Retourne null si on est sur le domaine principal.
     */
    public static function detectSlug(): ?string
    {
        if (self::$slugDetected) return self::$detectedSlug;
        self::$slugDetected = true;

        $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
        // Enlever un éventuel port
        if (strpos($host, ':') !== false) {
            $host = substr($host, 0, strpos($host, ':'));
        }
        // Enlever www. si présent
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        $mainDomain = strtolower(self::mainDomain());

        // Si le host EST le domaine principal, pas de slug
        if ($host === $mainDomain) {
            self::$detectedSlug = null;
            return null;
        }

        // Si le host se termine par .<mainDomain>, extraire le sous-domaine
        $suffix = '.' . $mainDomain;
        if (str_ends_with($host, $suffix)) {
            $slug = substr($host, 0, -strlen($suffix));
            // Sanitiser : uniquement alphanumériques + tirets
            $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
            if ($slug !== '' && $slug !== 'www') {
                self::$detectedSlug = $slug;
                return $slug;
            }
        }

        return null;
    }

    /**
     * Charge le cabinet depuis la BDD via le slug détecté.
     */
    public static function resolveCabinet(): ?array
    {
        if (self::$detectedCabinet !== null) return self::$detectedCabinet;

        $slug = self::detectSlug();
        if (!$slug) return null;

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE slug = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$slug]);
        $cabinet = $stmt->fetch();

        if ($cabinet) {
            self::$detectedCabinet = $cabinet;
            $_SESSION['detected_cabinet'] = $cabinet;
        }

        return $cabinet ?: null;
    }

    public static function enforce(): void
    {
        $user = currentUser();
        if (!$user || $user['is_super_admin']) return;

        if (empty($user['cabinet_id'])) {
            session_destroy();
            redirect('/login');
        }
    }

    public static function id(): ?int
    {
        return currentCabinetId();
    }

    public static function cabinet(): ?array
    {
        // Priorité : cabinet en session (après login) > cabinet détecté par URL
        return $_SESSION['cabinet'] ?? self::resolveCabinet() ?? null;
    }

    /**
     * Add tenant filter to a query - MUST be used on all data queries
     */
    public static function addFilter(string $sql, array &$params, string $alias = ''): string
    {
        $cabinetId = self::id();
        if ($cabinetId) {
            $col = $alias ? $alias . '.cabinet_id' : 'cabinet_id';
            $sql .= " AND {$col} = ?";
            $params[] = $cabinetId;
        }
        return $sql;
    }

    /**
     * Verify an entity belongs to current tenant
     */
    public static function owns(string $table, int $id): bool
    {
        $cabinetId = self::id();
        if (!$cabinetId) return false;

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM {$table} WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        return (bool)$stmt->fetch();
    }

    /**
     * Construit l'URL de connexion d'un cabinet.
     * Ex: Tenant::loginUrlFor('aco') → https://aco.cabexpert.ma/login
     */
    public static function loginUrlFor(string $slug): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $protocol . '://' . $slug . '.' . self::mainDomain() . '/login';
    }

    /**
     * URL du domaine principal (pour rediriger les clients vers l'accueil/login global).
     */
    public static function mainUrl(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $protocol . '://' . self::mainDomain();
    }

    /**
     * Détecte si l'environnement est local (dev) ou pas.
     * Basé sur l'hôte (localhost, 127.0.0.1, *.local, *.test) ou config.
     */
    public static function isLocal(): bool
    {
        if (defined('APP_ENV') && APP_ENV === 'local') return true;
        $host = (string)($_SERVER['HTTP_HOST'] ?? '');
        $host = preg_replace('/:\d+$/', '', $host);
        if ($host === 'localhost' || $host === '127.0.0.1') return true;
        if (str_ends_with($host, '.local')) return true;
        if (str_ends_with($host, '.test')) return true;
        if (filter_var($host, FILTER_VALIDATE_IP)) return true;
        return false;
    }

    /**
     * True si on est sur le domaine plateforme principal (sans sous-domaine cabinet).
     */
    public static function isPlatform(): bool
    {
        return self::detectSlug() === null;
    }

    /**
     * True si on est sur un sous-domaine cabinet.
     */
    public static function isTenant(): bool
    {
        return self::detectSlug() !== null;
    }

    /**
     * Slug du cabinet courant (alias court de detectSlug).
     */
    public static function slug(): ?string
    {
        return self::detectSlug();
    }
}
