<?php
/**
 * CabExpert — Service de résolution des modules effectifs d'un cabinet.
 *
 * Fusionne :
 *  1. Les features définies dans le plan d'abonnement du cabinet
 *  2. Les overrides individuels (cabinets.features_override)
 *
 * Règles :
 *  - Plan = défaut, override = surcharge
 *  - Override d'un module au niveau parent désactive aussi tous les sous-modules
 *  - Override sur un sous-module précis ne touche pas les autres sous-modules
 *  - Si aucun override + aucun plan trouvé → tout est activé (fail-open)
 *
 * Format JSON dans cabinets.features_override :
 *  { "facturation": false, "api": true, "facturation.devis": false }
 */

class CabinetOverrideService
{
    /**
     * Calcule l'état effectif (true/false) de tous les modules + sous-modules
     * pour un cabinet donné.
     *
     * @return array ['module_or_submodule_key' => bool, ...]
     */
    public static function effectiveFeatures(int $cabinetId): array
    {
        $planFeatures = self::loadPlanFeatures($cabinetId);
        $overrides    = self::loadOverrides($cabinetId);

        $result = [];

        foreach (CabinetModuleCatalog::all() as $modSlug => $mod) {
            // 1. Module niveau 1 : plan d'abord, override ensuite
            $modActive = $planFeatures[$modSlug] ?? false;
            if (array_key_exists($modSlug, $overrides)) {
                $modActive = (bool)$overrides[$modSlug];
            }
            $result[$modSlug] = $modActive;

            // 2. Sous-modules : par défaut suivent l'état du parent, sauf override explicite
            foreach ($mod['submodules'] ?? [] as $subKey => $sub) {
                $subActive = $modActive; // hérite du parent
                if (array_key_exists($subKey, $overrides)) {
                    $subActive = (bool)$overrides[$subKey];
                }
                // Garde-fou : si le module parent est OFF en override explicite (pas juste hérité du plan),
                // les sous-modules ne peuvent pas être ON sauf si l'override sub est explicite
                if (isset($overrides[$modSlug]) && $overrides[$modSlug] === false
                    && !array_key_exists($subKey, $overrides)) {
                    $subActive = false;
                }
                $result[$subKey] = $subActive;
            }
        }

        return $result;
    }

    /**
     * Vérifie si une feature/sous-module est active pour un cabinet.
     */
    public static function hasFeature(int $cabinetId, string $key): bool
    {
        $eff = self::effectiveFeatures($cabinetId);
        return !empty($eff[$key]);
    }

    /**
     * Récupère les overrides JSON décodés (sans plan).
     */
    public static function loadOverrides(int $cabinetId): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT features_override FROM cabinets WHERE id = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$cabinetId]);
            $json = $stmt->fetchColumn();
            if (!is_string($json) || $json === '') return [];
            $arr = json_decode($json, true);
            return is_array($arr) ? $arr : [];
        } catch (\Throwable $e) {
            error_log('[CabinetOverrideService] loadOverrides failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les features actives définies par le plan d'abonnement du cabinet.
     */
    public static function loadPlanFeatures(int $cabinetId): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT sp.features
                FROM cabinets c
                LEFT JOIN subscription_plans sp ON sp.slug = c.plan
                WHERE c.id = ? AND c.deleted_at IS NULL
                LIMIT 1
            ");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch();
            if (!$row || empty($row['features'])) {
                // Pas de plan trouvé → fail-open : tout activé
                $allOn = [];
                foreach (CabinetModuleCatalog::moduleSlugs() as $slug) {
                    $allOn[$slug] = true;
                }
                return $allOn;
            }
            $arr = json_decode($row['features'], true);
            if (!is_array($arr)) return [];

            // subscription_plans.features peut être au format
            //  - liste : ["dossiers","missions","facturation"]
            //  - dict  : {"dossiers":true, "facturation":false}
            $normalized = [];
            $isList = array_keys($arr) === range(0, count($arr) - 1);
            if ($isList) {
                foreach ($arr as $slug) {
                    $normalized[(string)$slug] = true;
                }
            } else {
                foreach ($arr as $slug => $val) {
                    $normalized[(string)$slug] = (bool)$val;
                }
            }
            return $normalized;
        } catch (\Throwable $e) {
            error_log('[CabinetOverrideService] loadPlanFeatures failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Définit (ou retire) un override pour un module/sous-module.
     *
     * @param int    $cabinetId
     * @param string $key      ex: 'facturation' ou 'facturation.devis'
     * @param bool|null $value true=force ON, false=force OFF, null=retour au défaut du plan
     * @param int|null $changedBy user_id super admin
     * @param string|null $reason
     */
    public static function setOverride(int $cabinetId, string $key, ?bool $value, ?int $changedBy = null, ?string $reason = null): bool
    {
        if (!in_array($key, CabinetModuleCatalog::allKeys(), true)) {
            error_log("[CabinetOverrideService] tentative override clé invalide: $key");
            return false;
        }

        $db = Database::getInstance();
        $current = self::loadOverrides($cabinetId);
        $previousValue = array_key_exists($key, $current) ? (bool)$current[$key] : null;

        // Pas de changement → no-op
        if ($previousValue === $value) return true;

        if ($value === null) {
            unset($current[$key]);
        } else {
            $current[$key] = $value;
        }

        $newJson = empty($current) ? null : json_encode($current, JSON_UNESCAPED_UNICODE);

        try {
            $stmt = $db->prepare("UPDATE cabinets SET features_override = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$newJson, $cabinetId]);

            // Audit
            $stmt = $db->prepare("INSERT INTO cabinet_module_overrides (cabinet_id, module_key, previous_value, new_value, changed_by, reason) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $cabinetId,
                $key,
                $previousValue === null ? null : ($previousValue ? 1 : 0),
                $value === null ? null : ($value ? 1 : 0),
                $changedBy,
                $reason,
            ]);

            // Invalider cache CabinetPlan
            if (class_exists('CabinetPlan')) {
                CabinetPlan::clearCache();
            }
            return true;
        } catch (\Throwable $e) {
            error_log('[CabinetOverrideService] setOverride failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Réinitialise tous les overrides d'un cabinet (retour 100% au plan).
     */
    public static function resetAllOverrides(int $cabinetId, ?int $changedBy = null): bool
    {
        try {
            $db = Database::getInstance();
            $previous = self::loadOverrides($cabinetId);

            $db->prepare("UPDATE cabinets SET features_override = NULL, updated_at = NOW() WHERE id = ?")
                ->execute([$cabinetId]);

            // Audit chaque override retiré
            foreach ($previous as $key => $val) {
                $db->prepare("INSERT INTO cabinet_module_overrides (cabinet_id, module_key, previous_value, new_value, changed_by, reason) VALUES (?, ?, ?, NULL, ?, 'reset_all')")
                    ->execute([$cabinetId, $key, $val ? 1 : 0, $changedBy]);
            }

            if (class_exists('CabinetPlan')) {
                CabinetPlan::clearCache();
            }
            return true;
        } catch (\Throwable $e) {
            error_log('[CabinetOverrideService] resetAllOverrides failed: ' . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    //  QUOTAS
    // =========================================================================

    /**
     * Quotas effectifs (plan + override) pour un cabinet.
     */
    public static function effectiveQuotas(int $cabinetId): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT
                    c.quotas_override,
                    c.max_users   AS cab_max_users,
                    c.max_storage_mb AS cab_max_storage,
                    sp.max_users  AS plan_max_users,
                    sp.max_storage_mb AS plan_max_storage
                FROM cabinets c
                LEFT JOIN subscription_plans sp ON sp.slug = c.plan
                WHERE c.id = ? AND c.deleted_at IS NULL
                LIMIT 1
            ");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch() ?: [];

            // Base : valeurs du plan ou de la fiche cabinet
            $defaults = [
                'max_users'          => (int)($row['plan_max_users']   ?? $row['cab_max_users']   ?? 5),
                'max_storage_mb'     => (int)($row['plan_max_storage'] ?? $row['cab_max_storage'] ?? 1000),
                'max_clients'        => 100,
                'max_invoices_month' => 200,
                'max_emails_month'   => 1000,
                'max_ai_extractions' => 50,
            ];

            // Override JSON
            $overrides = [];
            if (!empty($row['quotas_override']) && is_string($row['quotas_override'])) {
                $arr = json_decode($row['quotas_override'], true);
                if (is_array($arr)) $overrides = $arr;
            }

            $effective = [];
            foreach ($defaults as $k => $defaultVal) {
                $effective[$k] = isset($overrides[$k]) && is_numeric($overrides[$k])
                    ? (int)$overrides[$k]
                    : (int)$defaultVal;
            }
            return $effective;
        } catch (\Throwable $e) {
            error_log('[CabinetOverrideService] effectiveQuotas failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Définit un quota override.
     */
    public static function setQuotaOverride(int $cabinetId, string $key, ?int $value): bool
    {
        if (!array_key_exists($key, CabinetModuleCatalog::quotaDefaults())) {
            return false;
        }

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT quotas_override FROM cabinets WHERE id = ?");
            $stmt->execute([$cabinetId]);
            $current = [];
            $json = $stmt->fetchColumn();
            if (is_string($json) && $json !== '') {
                $arr = json_decode($json, true);
                if (is_array($arr)) $current = $arr;
            }

            if ($value === null) {
                unset($current[$key]);
            } else {
                $current[$key] = (int)$value;
            }

            $newJson = empty($current) ? null : json_encode($current, JSON_UNESCAPED_UNICODE);
            $db->prepare("UPDATE cabinets SET quotas_override = ?, updated_at = NOW() WHERE id = ?")
                ->execute([$newJson, $cabinetId]);

            // Aussi mettre à jour cabinets.max_users / cabinets.max_storage_mb pour rétrocompat
            // avec le code qui lit ces colonnes directement
            if ($key === 'max_users' && $value !== null) {
                $db->prepare("UPDATE cabinets SET max_users = ? WHERE id = ?")->execute([(int)$value, $cabinetId]);
            }
            if ($key === 'max_storage_mb' && $value !== null) {
                $db->prepare("UPDATE cabinets SET max_storage_mb = ? WHERE id = ?")->execute([(int)$value, $cabinetId]);
            }

            return true;
        } catch (\Throwable $e) {
            error_log('[CabinetOverrideService] setQuotaOverride failed: ' . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    //  USAGE — métriques actuelles d'un cabinet (pour comparer aux quotas)
    // =========================================================================

    public static function currentUsage(int $cabinetId): array
    {
        $db = Database::getInstance();
        $usage = [
            'users'             => 0,
            'storage_mb'        => 0,
            'clients'           => 0,
            'invoices_month'    => 0,
            'emails_month'      => 0,
            'ai_extractions'    => 0,
        ];

        try {
            // Users actifs
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $usage['users'] = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        try {
            // Storage : sum des file_size dans documents
            $stmt = $db->prepare("SELECT COALESCE(SUM(file_size), 0) / 1048576 FROM documents WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $usage['storage_mb'] = (int)round((float)$stmt->fetchColumn());
        } catch (\Throwable $e) {}

        try {
            // Clients actifs
            $stmt = $db->prepare("SELECT COUNT(*) FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $usage['clients'] = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        try {
            // Factures du mois courant
            $stmt = $db->prepare("SELECT COUNT(*) FROM invoices WHERE cabinet_id = ? AND type = 'facture' AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')");
            $stmt->execute([$cabinetId]);
            $usage['invoices_month'] = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        try {
            // Emails du mois courant
            $stmt = $db->prepare("SELECT COUNT(*) FROM email_logs WHERE cabinet_id = ? AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')");
            $stmt->execute([$cabinetId]);
            $usage['emails_month'] = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        try {
            // Extractions IA du mois courant
            $stmt = $db->prepare("SELECT COUNT(*) FROM ai_extraction_logs WHERE cabinet_id = ? AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')");
            $stmt->execute([$cabinetId]);
            $usage['ai_extractions'] = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        return $usage;
    }
}
