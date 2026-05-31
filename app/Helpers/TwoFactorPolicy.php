<?php
/**
 * CabExpert — TwoFactorPolicy Helper
 *
 * Vérifie si la 2FA est obligatoire pour un utilisateur selon la politique
 * du cabinet auquel il appartient.
 *
 * Politiques supportées (cabinets.two_factor_policy) :
 *   - 'optional'      : chacun choisit (défaut)
 *   - 'admins_only'   : forcé pour cabinet_admin et expert
 *   - 'all_users'     : forcé pour tous (sauf clients/portail)
 */
class TwoFactorPolicy
{
    /**
     * Détermine si l'utilisateur DOIT activer la 2FA selon la politique cabinet.
     *
     * @param array $user User session-like (avec cabinet_id, role_name, two_factor_enabled).
     * @return bool true si la 2FA est obligatoire et pas encore activée.
     */
    public static function isMandatory(array $user): bool
    {
        // Si déjà activée, c'est bon
        if (!empty($user['two_factor_enabled'])) {
            return false;
        }

        // Super-admin n'est pas concerné par les policies cabinet
        if (!empty($user['is_super_admin'])) {
            return false;
        }

        // User-clients (portail) ne sont jamais forcés
        if (($user['role_name'] ?? '') === 'client') {
            return false;
        }

        // Récupérer la politique du cabinet
        $cabinetId = (int)($user['cabinet_id'] ?? 0);
        if ($cabinetId <= 0) return false;

        $policy = self::getPolicy($cabinetId);

        switch ($policy) {
            case 'all_users':
                return true;

            case 'admins_only':
                $role = $user['role_name'] ?? '';
                return in_array($role, ['cabinet_admin', 'expert'], true);

            case 'optional':
            default:
                return false;
        }
    }

    /**
     * Récupère la politique 2FA du cabinet.
     */
    public static function getPolicy(int $cabinetId): string
    {
        static $cache = [];
        if (isset($cache[$cabinetId])) return $cache[$cabinetId];

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT two_factor_policy FROM cabinets WHERE id = ?");
            $stmt->execute([$cabinetId]);
            $policy = $stmt->fetchColumn();
            $cache[$cabinetId] = $policy ?: 'optional';
            return $cache[$cabinetId];
        } catch (Exception $e) {
            return 'optional';
        }
    }

    /**
     * Définit la politique du cabinet (cabinet_admin ou super_admin).
     */
    public static function setPolicy(int $cabinetId, string $policy): bool
    {
        if (!in_array($policy, ['optional', 'admins_only', 'all_users'], true)) {
            return false;
        }
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE cabinets SET two_factor_policy = ?, updated_at = NOW() WHERE id = ?");
        return $stmt->execute([$policy, $cabinetId]);
    }

    /**
     * Liste les rôles cibles pour une politique donnée (utile pour UI).
     */
    public static function targetRoles(string $policy): array
    {
        switch ($policy) {
            case 'all_users':
                return ['cabinet_admin', 'expert', 'senior', 'collaborateur', 'secretaire', 'accueil', 'rh'];
            case 'admins_only':
                return ['cabinet_admin', 'expert'];
            default:
                return [];
        }
    }

    /**
     * Liste les users du cabinet avec leur statut 2FA.
     */
    public static function listUsersWithStatus(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name, u.email, u.status,
                   u.two_factor_enabled, u.email_2fa_enabled,
                   r.name AS role_name, r.label AS role_label
              FROM users u
              JOIN roles r ON r.id = u.role_id
             WHERE u.cabinet_id = ? AND u.deleted_at IS NULL AND r.name != 'client'
             ORDER BY r.id ASC, u.first_name ASC
        ");
        $stmt->execute([$cabinetId]);
        return $stmt->fetchAll();
    }
}
