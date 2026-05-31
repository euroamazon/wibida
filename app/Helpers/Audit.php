<?php
/**
 * CabExpert Platform v4 - Audit Logger
 *
 * Mode shadow : quand le super-admin se connecte à un cabinet via
 * /platform/cabinets/access, la session est marquée 'shadow_mode'.
 * Pendant cette session, AUCUN log n'est écrit dans audit_logs côté
 * cabinet — l'intervention est invisible pour le cabinet.
 *
 * La trace de l'accès reste enregistrée côté plateforme avec
 * Audit::logPlatform() au moment du basculement.
 */

class Audit
{
    /**
     * Log une action côté cabinet (audit_logs).
     * Skip silencieusement si la session est en mode shadow.
     */
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, ?array $oldValues = null, ?array $newValues = null, ?int $cabinetId = null): void
    {
        // === Mode shadow : pas de trace côté cabinet ===
        if (!empty($_SESSION['shadow_mode'])) {
            return;
        }

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("INSERT INTO audit_logs (cabinet_id, user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $cabinetId ?? currentCabinetId(),
                Auth::id(),
                $action,
                $entityType,
                $entityId,
                $oldValues ? json_encode($oldValues) : null,
                $newValues ? json_encode($newValues) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]);
        } catch (\Exception $e) {
            error_log('Audit log error: ' . $e->getMessage());
        }
    }

    /**
     * Log une action côté plateforme (super-admin).
     * TOUJOURS écrit, même en mode shadow — c'est précisément la trace
     * que le super-admin doit conserver pour ses interventions.
     *
     * Marque cabinet_id = NULL pour que ces lignes soient invisibles
     * du journal d'activité côté cabinet (qui filtre sur cabinet_id = X).
     */
    public static function logPlatform(string $action, ?string $entityType = null, ?int $entityId = null, ?array $newValues = null): void
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("INSERT INTO audit_logs (cabinet_id, user_id, action, entity_type, entity_id, new_values, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                null, // cabinet_id NULL = action plateforme
                Auth::id(),
                $action,
                $entityType,
                $entityId,
                $newValues ? json_encode($newValues) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]);
        } catch (\Exception $e) {
            error_log('Audit platform log error: ' . $e->getMessage());
        }
    }
}
