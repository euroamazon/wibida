<?php
/**
 * CabExpert — CabinetOverrides
 *
 * Lecture / écriture des overrides JSON sur la table cabinets.
 * Logge automatiquement chaque changement dans cabinet_module_overrides.
 *
 * Colonnes lues/écrites :
 *   - cabinets.features_override      → JSON {slug: bool}
 *   - cabinets.subfeatures_override   → JSON {"module.sub": bool}
 *   - cabinets.quotas_override        → JSON {key: int|float}
 *
 * Sémantique override :
 *   - true / false        → force l'état (ajouté ou retiré par rapport au plan)
 *   - clé absente / null  → suit le plan (pas d'override)
 */

class CabinetOverrides
{
    // ============================================================
    // LECTURE
    // ============================================================

    /**
     * Lit l'objet d'override (features/subfeatures/quotas) pour un cabinet.
     */
    public static function read(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT features_override, subfeatures_override, quotas_override, notification_settings
            FROM cabinets
            WHERE id = ? AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$cabinetId]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['features' => [], 'subfeatures' => [], 'quotas' => [], 'notifications' => []];
        }

        return [
            'features'      => self::decodeJson($row['features_override']      ?? null),
            'subfeatures'   => self::decodeJson($row['subfeatures_override']   ?? null),
            'quotas'        => self::decodeJson($row['quotas_override']        ?? null),
            'notifications' => self::decodeJson($row['notification_settings'] ?? null),
        ];
    }

    /**
     * Lit la valeur d'override pour une feature (true/false/null si pas d'override).
     */
    public static function getFeatureOverride(int $cabinetId, string $slug): ?bool
    {
        $data = self::read($cabinetId);
        if (!array_key_exists($slug, $data['features'])) return null;
        return (bool)$data['features'][$slug];
    }

    /**
     * Lit la valeur d'override pour un sous-module (true/false/null).
     */
    public static function getSubfeatureOverride(int $cabinetId, string $key): ?bool
    {
        $data = self::read($cabinetId);
        if (!array_key_exists($key, $data['subfeatures'])) return null;
        return (bool)$data['subfeatures'][$key];
    }

    /**
     * Lit un quota overridé (null si pas d'override).
     */
    public static function getQuotaOverride(int $cabinetId, string $key): ?int
    {
        $data = self::read($cabinetId);
        if (!array_key_exists($key, $data['quotas'])) return null;
        return (int)$data['quotas'][$key];
    }

    // ============================================================
    // ÉCRITURE
    // ============================================================

    /**
     * Définit (ou retire) un override de feature.
     *
     * @param bool|null $value  true = forcer activée, false = forcer désactivée, null = suivre le plan
     * @param string    $reason Raison facultative (audit)
     */
    public static function setFeatureOverride(int $cabinetId, string $slug, ?bool $value, string $reason = ''): bool
    {
        if (!in_array($slug, CabinetModuleCatalog::moduleSlugs(), true)) {
            return false;
        }

        $data = self::read($cabinetId);
        $oldVal = $data['features'][$slug] ?? null;

        if ($value === null) {
            unset($data['features'][$slug]);
        } else {
            $data['features'][$slug] = (bool)$value;
        }

        $ok = self::writeColumn($cabinetId, 'features_override', $data['features']);

        if ($ok && $oldVal !== $value) {
            self::logChange($cabinetId, 'feature', $slug, $oldVal, $value, $reason);
            CabinetPlan::clearCache();
        }
        return $ok;
    }

    /**
     * Définit (ou retire) un override de sous-module.
     */
    public static function setSubfeatureOverride(int $cabinetId, string $key, ?bool $value, string $reason = ''): bool
    {
        if (!in_array($key, CabinetModuleCatalog::allSubfeatureKeys(), true)) {
            return false;
        }

        $data = self::read($cabinetId);
        $oldVal = $data['subfeatures'][$key] ?? null;

        if ($value === null) {
            unset($data['subfeatures'][$key]);
        } else {
            $data['subfeatures'][$key] = (bool)$value;
        }

        $ok = self::writeColumn($cabinetId, 'subfeatures_override', $data['subfeatures']);

        if ($ok && $oldVal !== $value) {
            self::logChange($cabinetId, 'subfeature', $key, $oldVal, $value, $reason);
            CabinetPlan::clearCache();
        }
        return $ok;
    }

    /**
     * Définit (ou retire) un quota override.
     *
     * @param int|null $value  null = suivre le plan
     */
    public static function setQuotaOverride(int $cabinetId, string $key, ?int $value, string $reason = ''): bool
    {
        $catalog = CabinetModuleCatalog::quotaCatalog();
        if (!isset($catalog[$key])) {
            return false;
        }

        $data = self::read($cabinetId);
        $oldVal = $data['quotas'][$key] ?? null;

        if ($value === null) {
            unset($data['quotas'][$key]);
        } else {
            $min = $catalog[$key]['min'] ?? 0;
            $value = max($min, (int)$value);
            $data['quotas'][$key] = $value;
        }

        $ok = self::writeColumn($cabinetId, 'quotas_override', $data['quotas']);

        if ($ok && $oldVal !== $value) {
            self::logChange($cabinetId, 'quota', $key, $oldVal, $value, $reason);
        }
        return $ok;
    }

    /**
     * Reset complet : supprime tous les overrides du cabinet.
     */
    public static function resetAll(int $cabinetId, string $reason = ''): bool
    {
        $db = Database::getInstance();
        $ok = $db->prepare("UPDATE cabinets SET features_override = NULL, subfeatures_override = NULL, quotas_override = NULL, updated_at = NOW() WHERE id = ?")
            ->execute([$cabinetId]);

        if ($ok) {
            self::logChange($cabinetId, 'reset', '*', null, null, $reason);
            CabinetPlan::clearCache();
        }
        return (bool)$ok;
    }

    /**
     * Met à jour les paramètres notifications (JSON libre).
     */
    public static function saveNotificationSettings(int $cabinetId, array $settings): bool
    {
        return self::writeColumn($cabinetId, 'notification_settings', $settings);
    }

    // ============================================================
    // RÉSOLUTION (plan + override → valeur effective)
    // ============================================================

    /**
     * Retourne l'état effectif d'un module pour un cabinet (override prioritaire sur plan).
     *
     * @return array ['enabled' => bool, 'source' => 'plan'|'override_on'|'override_off'|'default']
     */
    public static function effectiveFeature(int $cabinetId, string $slug): array
    {
        $override = self::getFeatureOverride($cabinetId, $slug);
        if ($override !== null) {
            return [
                'enabled' => $override,
                'source'  => $override ? 'override_on' : 'override_off',
            ];
        }

        // Sinon, lecture depuis le plan via CabinetPlan
        $planEnabled = self::featureEnabledInPlan($cabinetId, $slug);
        return [
            'enabled' => $planEnabled,
            'source'  => 'plan',
        ];
    }

    /**
     * Retourne l'état effectif d'un sous-module pour un cabinet.
     * Hiérarchie : si module parent désactivé → sous-module désactivé.
     */
    public static function effectiveSubfeature(int $cabinetId, string $key): array
    {
        // Vérifier d'abord le module parent
        $moduleSlug = explode('.', $key, 2)[0] ?? '';
        $parent = self::effectiveFeature($cabinetId, $moduleSlug);
        if (!$parent['enabled']) {
            return ['enabled' => false, 'source' => 'parent_disabled'];
        }

        $override = self::getSubfeatureOverride($cabinetId, $key);
        if ($override !== null) {
            return [
                'enabled' => $override,
                'source'  => $override ? 'override_on' : 'override_off',
            ];
        }

        // Default depuis le catalogue
        $catalog = CabinetModuleCatalog::all();
        [$mod, $sub] = explode('.', $key, 2);
        $default = $catalog[$mod]['subfeatures'][$sub]['default'] ?? true;
        return [
            'enabled' => (bool)$default,
            'source'  => 'default',
        ];
    }

    /**
     * Retourne le quota effectif (override ou plan, fallback hardcoded).
     *
     * @return array ['value' => int, 'source' => 'override'|'plan'|'default']
     */
    public static function effectiveQuota(int $cabinetId, string $key): array
    {
        $override = self::getQuotaOverride($cabinetId, $key);
        if ($override !== null) {
            return ['value' => $override, 'source' => 'override'];
        }

        // Lecture depuis cabinet (champ direct si existe : max_users, max_storage_mb)
        // ou plan associé
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT c.max_users, c.max_storage_mb, sp.max_users AS p_users, sp.max_storage_mb AS p_storage
            FROM cabinets c
            LEFT JOIN subscription_plans sp ON sp.slug = c.plan
            WHERE c.id = ? LIMIT 1
        ");
        $stmt->execute([$cabinetId]);
        $row = $stmt->fetch() ?: [];

        if ($key === 'max_users') {
            return ['value' => (int)($row['max_users'] ?? $row['p_users'] ?? 5), 'source' => 'plan'];
        }
        if ($key === 'max_storage_mb') {
            return ['value' => (int)($row['max_storage_mb'] ?? $row['p_storage'] ?? 1000), 'source' => 'plan'];
        }

        // Quotas qui n'ont pas de colonne dédiée : 0 = illimité par défaut
        return ['value' => 0, 'source' => 'default'];
    }

    // ============================================================
    // INTERNES
    // ============================================================

    private static function decodeJson($raw): array
    {
        if (is_array($raw)) return $raw;
        if (!is_string($raw) || $raw === '') return [];
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function writeColumn(int $cabinetId, string $column, $value): bool
    {
        $db = Database::getInstance();
        $json = empty($value) ? null : json_encode($value, JSON_UNESCAPED_UNICODE);
        $stmt = $db->prepare("UPDATE cabinets SET `{$column}` = ?, updated_at = NOW() WHERE id = ?");
        return (bool)$stmt->execute([$json, $cabinetId]);
    }

    private static function logChange(int $cabinetId, string $type, string $key, $old, $new, string $reason = ''): void
    {
        try {
            $adminId = (int)(currentUser()['id'] ?? 0);
            $db = Database::getInstance();
            $stmt = $db->prepare("
                INSERT INTO cabinet_module_overrides
                    (cabinet_id, super_admin_id, change_type, target_key, old_value, new_value, reason, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $cabinetId, $adminId, $type, $key,
                self::scalarToString($old), self::scalarToString($new),
                $reason !== '' ? mb_substr($reason, 0, 500) : null,
            ]);
        } catch (Throwable $e) {
            error_log('[CabinetOverrides] log failed: ' . $e->getMessage());
        }
    }

    private static function scalarToString($v): ?string
    {
        if ($v === null) return null;
        if (is_bool($v))  return $v ? '1' : '0';
        return (string)$v;
    }

    /**
     * Lit si une feature est activée dans le plan (sans considérer les overrides).
     */
    private static function featureEnabledInPlan(int $cabinetId, string $slug): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT sp.features
            FROM cabinets c
            LEFT JOIN subscription_plans sp ON sp.slug = c.plan
            WHERE c.id = ? LIMIT 1
        ");
        $stmt->execute([$cabinetId]);
        $featuresJson = $stmt->fetchColumn();

        if (!$featuresJson) return true; // pas de plan = tout activé (fail-open)

        $features = is_string($featuresJson) ? (json_decode($featuresJson, true) ?: []) : [];
        if (empty($features)) return true;

        return !empty($features[$slug]);
    }
}
