<?php
/**
 * CabExpert Platform v4 - Authentication Middleware
 */

class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
    }

    public static function isSuperAdmin(): bool
    {
        return self::check() && !empty($_SESSION['user']['is_super_admin']);
    }

    public static function attempt(string $email, string $password, ?int $cabinetId = null): bool
    {
        $db = Database::getInstance();

        $sql = "SELECT u.*, r.name as role_name, r.label as role_label FROM users u JOIN roles r ON u.role_id = r.id WHERE u.email = ? AND u.status = 'active' AND u.deleted_at IS NULL";
        $params = [$email];

        if ($cabinetId) {
            $sql .= " AND u.cabinet_id = ?";
            $params[] = $cabinetId;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }

        // If cabinet specified, verify it's active
        if ($user['cabinet_id']) {
            $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ? AND status IN ('active','trial') AND deleted_at IS NULL");
            $stmt->execute([$user['cabinet_id']]);
            $cabinet = $stmt->fetch();
            if (!$cabinet) return false;
            $_SESSION['cabinet'] = $cabinet;
        }

        // Load permissions
        $stmt = $db->prepare("SELECT CONCAT(p.module, '.', p.action) as perm FROM role_permissions rp JOIN permissions p ON rp.permission_id = p.id WHERE rp.role_id = ?");
        $stmt->execute([$user['role_id']]);
        $_SESSION['permissions'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Remove sensitive data
        unset($user['password'], $user['password_reset_token']);
        $_SESSION['user'] = $user;

        // 2FA : si l'utilisateur a la 2FA active, on marque la session comme "à vérifier"
        // (le challenge sera affiché par requireLogin si /2fa_verified n'est pas true)
        if (!empty($user['two_factor_enabled']) && !empty($user['two_factor_secret'])) {
            $_SESSION['2fa_verified'] = false;
        } else {
            // Pas de 2FA : on considère la session comme directement vérifiée
            $_SESSION['2fa_verified'] = true;
        }

        // Update last login
        $db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?")->execute([$user['id']]);

        // Audit log
        Audit::log('login', 'user', $user['id'], null, null, $user['cabinet_id']);

        return true;
    }

    public static function logout(): void
    {
        $userId = $_SESSION['user']['id'] ?? null;
        $cabinetId = $_SESSION['user']['cabinet_id'] ?? null;
        if ($userId) {
            Audit::log('logout', 'user', $userId, null, null, $cabinetId);
        }
        session_destroy();
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
    }

    /**
     * Vérifie que l'utilisateur est connecté, redirige sinon.
     * Vérifie aussi que la 2FA a été passée si activée.
     * Alias compatible utilisé par plusieurs contrôleurs.
     */
    public static function requireLogin(?string $redirectTo = null): void
    {
        if (!self::check()) {
            $target = $redirectTo ?? '/login';
            // Sur la plateforme, rediriger vers /platform/login
            if (str_starts_with((string)($_SERVER['REQUEST_URI'] ?? ''), '/platform')) {
                $target = '/platform/login';
            }
            if (function_exists('redirect')) {
                redirect($target);
            } else {
                header('Location: ' . $target);
                exit;
            }
        }

        // 2FA : si activée mais pas encore vérifiée pour cette session, rediriger vers le challenge
        // Sauf si on est déjà sur /2fa/* (sinon boucle infinie)
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
        $isOn2faPage = str_starts_with($uri, '/2fa/');
        $userHas2fa = !empty($_SESSION['user']['two_factor_enabled'])
                   && !empty($_SESSION['user']['two_factor_secret']);
        $is2faVerified = !empty($_SESSION['2fa_verified']);

        if ($userHas2fa && !$is2faVerified && !$isOn2faPage) {
            // Mémoriser où on voulait aller pour redirection après vérification
            $path = parse_url($uri, PHP_URL_PATH);
            if ($path && $path !== '/login' && $path !== '/logout') {
                $_SESSION['2fa_redirect_after'] = $path;
            }
            if (function_exists('redirect')) {
                redirect('/2fa/challenge');
            } else {
                header('Location: /2fa/challenge');
                exit;
            }
        }
    }

    /**
     * Vérifie que l'utilisateur est super admin, refuse sinon.
     */
    public static function requireSuperAdmin(): void
    {
        self::requireLogin();
        if (!self::isSuperAdmin()) {
            http_response_code(403);
            if (function_exists('redirect')) {
                if (function_exists('flash')) flash('error', 'Accès refusé : super-admin requis.');
                redirect('/dashboard');
            } else {
                exit('403 Forbidden');
            }
        }
    }

    /**
     * Test si l'utilisateur connecté est cabinet_admin.
     * Inclut aussi les super-admins (qui ont tous les droits).
     */
    public static function isCabinetAdmin(): bool
    {
        if (!self::check()) return false;
        if (self::isSuperAdmin()) return true;
        $roleName = (string)($_SESSION['user']['role_name'] ?? '');
        return $roleName === 'cabinet_admin' || $roleName === 'admin';
    }

    /**
     * Vérifie un rôle précis ou un des rôles dans la liste.
     */
    public static function hasRole($roles): bool
    {
        if (!self::check()) return false;
        if (self::isSuperAdmin()) return true;
        $userRole = (string)($_SESSION['user']['role_name'] ?? '');
        $allowed = is_array($roles) ? $roles : [$roles];
        return in_array($userRole, $allowed, true);
    }

    /**
     * Vérifie une permission spécifique (ex: 'clients.create').
     */
    public static function can(string $permission): bool
    {
        if (!self::check()) return false;
        if (self::isSuperAdmin()) return true;
        $perms = $_SESSION['permissions'] ?? [];
        return in_array($permission, $perms, true);
    }

    /**
     * Retourne le rôle de l'utilisateur connecté.
     */
    public static function role(): ?string
    {
        return $_SESSION['user']['role_name'] ?? null;
    }
}
