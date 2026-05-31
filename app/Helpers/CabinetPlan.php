<?php
/**
 * CabExpert Platform - Cabinet Plan Helper
 *
 * Gère la lecture du plan d'abonnement du cabinet connecté :
 *  - features (modules activés)
 *  - statut d'abonnement (trial, expired, suspended)
 *  - jours restants avant expiration
 *
 * Utilise un cache statique en session pour éviter les requêtes répétées.
 */

class CabinetPlan
{
    private static ?array $cachedPlan = null;
    private static ?int $cachedForCabinetId = null;

    /**
     * Liste de référence des features disponibles (source unique de vérité).
     * Doit être alignée avec PlatformController::availableFeatures().
     */
    public static function availableFeatures(): array
    {
        return [
            'dossiers'       => 'Dossiers clients',
            'missions'       => 'Missions',
            'taches'         => 'Tâches',
            'timesheet'      => 'Timesheet',
            'facturation'    => 'Facturation',
            'ged'            => 'GED',
            'calendrier'     => 'Calendrier fiscal',
            'crm'            => 'CRM',
            'rh'             => 'RH & Congés',
            'portail'        => 'Portail client',
            'signatures'     => 'Signatures électroniques',
            'workflow'       => 'Workflow',
            'rentabilite'    => 'Rentabilité',
            'automatisation' => 'Automatisation',
            'api'            => 'API REST',
            'exports'        => 'Exports',
            'sauvegardes'    => 'Sauvegardes',
        ];
    }

    /**
     * Mapping URL prefix -> feature slug
     * Utilisé pour bloquer l'accès direct à une URL si la feature n'est pas active.
     */
    public static function urlToFeatureMap(): array
    {
        return [
            '/dossiers'        => 'dossiers',
            '/missions'        => 'missions',
            '/taches'          => 'taches',
            '/suivi'           => 'taches',
            '/affectation'     => 'taches',
            '/timesheet'       => 'timesheet',
            '/facturation'     => 'facturation',
            '/ged'             => 'ged',
            '/calendrier'      => 'calendrier',
            '/crm'             => 'crm',
            '/rh'              => 'rh',
            '/portail'         => 'portail',
            '/signatures'      => 'signatures',
            '/workflow'        => 'workflow',
            '/clients/rentabilite'        => 'rentabilite',
            '/collaborateurs/rentabilite' => 'rentabilite',
            '/clients/objectifs'          => 'rentabilite',
            '/rapports-rentabilite'       => 'rentabilite',
            '/automatisation'  => 'automatisation',
            '/api-management'  => 'api',
            '/api/v1'          => 'api',
            '/exports'         => 'exports',
            '/sauvegardes'     => 'sauvegardes',
            '/pieces'          => 'dossiers',
            '/demande-pieces'  => 'dossiers',
        ];
    }

    /**
     * Retourne le plan actif du cabinet courant (avec features décodées).
     * Retourne null si aucun cabinet / aucun plan trouvé.
     */
    public static function current(): ?array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return null;

        // Cache pour éviter plusieurs requêtes sur la même page
        if (self::$cachedForCabinetId === $cabinetId && self::$cachedPlan !== null) {
            return self::$cachedPlan;
        }

        $db = Database::getInstance();

        // On joint cabinets -> subscription_plans via le slug
        // (fallback : si aucun plan trouvé, retourne un plan "virtuel" avec toutes features activées
        //  pour ne pas bloquer en cas de données manquantes)
        $stmt = $db->prepare("
            SELECT sp.*, c.status AS cabinet_status, c.trial_ends_at, c.subscription_ends_at, c.plan AS cabinet_plan
            FROM cabinets c
            LEFT JOIN subscription_plans sp ON sp.slug = c.plan
            WHERE c.id = ? AND c.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$cabinetId]);
        $row = $stmt->fetch();

        if (!$row) {
            self::$cachedPlan = null;
            self::$cachedForCabinetId = $cabinetId;
            return null;
        }

        // Décoder les features JSON
        $featuresJson = $row['features'] ?? null;
        $features = [];

        if (is_string($featuresJson) && $featuresJson !== '') {
            $features = json_decode($featuresJson, true) ?: [];
        } elseif (is_array($featuresJson)) {
            $features = $featuresJson;
        }

        // Si aucun plan lié ou features vides, activer tout par défaut (pour ne pas casser l'app)
        if (empty($features)) {
            foreach (self::availableFeatures() as $slug => $label) {
                $features[$slug] = true;
            }
        }

        $row['features_array'] = $features;

        self::$cachedPlan = $row;
        self::$cachedForCabinetId = $cabinetId;

        return $row;
    }

    /**
     * Vérifie si une feature est activée pour le cabinet courant.
     * Le super admin a toujours accès à tout.
     *
     * Hiérarchie :
     *   1. Super admin → toujours true
     *   2. Override cabinet (cabinets.features_override) → prioritaire si défini
     *   3. Plan (subscription_plans.features) → fallback
     *   4. Aucun plan → fail-open (true) pour ne rien casser
     */
    public static function hasFeature(string $slug): bool
    {
        // Super admin bypass
        $user = currentUser();
        if ($user && !empty($user['is_super_admin'])) {
            return true;
        }

        $cabinetId = currentCabinetId();
        if (!$cabinetId) return true;

        // 1. Override cabinet prioritaire
        if (class_exists('CabinetOverrides')) {
            $override = CabinetOverrides::getFeatureOverride($cabinetId, $slug);
            if ($override !== null) {
                return $override;
            }
        }

        // 2. Plan
        $plan = self::current();
        if (!$plan) return true; // fail-open si aucun plan (évite de tout casser)

        return !empty($plan['features_array'][$slug]);
    }

    /**
     * Vérifie si un sous-module est activé.
     * Si le module parent est désactivé, le sous-module l'est aussi.
     *
     * @param string $key Format "module.subfeature" — ex: "facturation.devis"
     */
    public static function hasSubFeature(string $key): bool
    {
        // Super admin bypass
        $user = currentUser();
        if ($user && !empty($user['is_super_admin'])) {
            return true;
        }

        $parts = explode('.', $key, 2);
        if (count($parts) !== 2) return true;

        // Module parent doit être actif
        if (!self::hasFeature($parts[0])) return false;

        $cabinetId = currentCabinetId();
        if (!$cabinetId) return true;

        // Override sous-module prioritaire
        if (class_exists('CabinetOverrides')) {
            $override = CabinetOverrides::getSubfeatureOverride($cabinetId, $key);
            if ($override !== null) {
                return $override;
            }
        }

        // Default depuis le catalogue
        if (class_exists('CabinetModuleCatalog')) {
            $catalog = CabinetModuleCatalog::all();
            $sub = $parts[1];
            $default = $catalog[$parts[0]]['subfeatures'][$sub]['default'] ?? true;
            return (bool)$default;
        }

        // Fallback : si le module parent est OK et qu'on n'a pas de catalogue,
        // on considère le sous-module activé
        return true;
    }

    /**
     * Vérifie si une URL est accessible (selon les features du plan).
     */
    public static function isUrlAllowed(string $uri): bool
    {
        $user = currentUser();
        if ($user && !empty($user['is_super_admin'])) return true;

        $map = self::urlToFeatureMap();

        foreach ($map as $prefix => $feature) {
            if ($uri === $prefix || str_starts_with($uri, $prefix . '/')) {
                return self::hasFeature($feature);
            }
        }

        // Par défaut, URL non mappée = autorisée
        return true;
    }

    // ================================================================
    //  GESTION DE LA PÉRIODE D'ESSAI
    // ================================================================

    /**
     * Vérifie si le cabinet est en période d'essai.
     */
    public static function isOnTrial(): bool
    {
        $plan = self::current();
        return $plan && ($plan['cabinet_status'] ?? '') === 'trial';
    }

    /**
     * Vérifie si l'abonnement / l'essai est expiré.
     */
    public static function isExpired(): bool
    {
        $plan = self::current();
        if (!$plan) return false;

        $status = $plan['cabinet_status'] ?? '';

        if ($status === 'expired' || $status === 'suspended') return true;

        // Trial dépassé
        if ($status === 'trial' && !empty($plan['trial_ends_at'])) {
            return strtotime($plan['trial_ends_at']) < strtotime('today');
        }

        // Abonnement payant dépassé
        if ($status === 'active' && !empty($plan['subscription_ends_at'])) {
            return strtotime($plan['subscription_ends_at']) < strtotime('today');
        }

        return false;
    }

    /**
     * Nombre de jours restants (positif si encore valide, 0 ou négatif si expiré).
     * Retourne null si pas de date de fin.
     */
    public static function daysRemaining(): ?int
    {
        $plan = self::current();
        if (!$plan) return null;

        $status = $plan['cabinet_status'] ?? '';
        $endDate = null;

        if ($status === 'trial' && !empty($plan['trial_ends_at'])) {
            $endDate = $plan['trial_ends_at'];
        } elseif ($status === 'active' && !empty($plan['subscription_ends_at'])) {
            $endDate = $plan['subscription_ends_at'];
        }

        if (!$endDate) return null;

        $diff = (strtotime($endDate) - strtotime('today')) / 86400;
        return (int)floor($diff);
    }

    /**
     * Auto-expire : passe le cabinet en 'expired' si la date est dépassée.
     * À appeler à chaque requête (dans App::run()).
     */
    public static function autoExpireCheck(): void
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return;

        $user = currentUser();
        if ($user && !empty($user['is_super_admin'])) return;

        $plan = self::current();
        if (!$plan) return;

        $status = $plan['cabinet_status'] ?? '';

        // Si le trial est dépassé, passer en 'expired'
        if ($status === 'trial' && !empty($plan['trial_ends_at'])
            && strtotime($plan['trial_ends_at']) < strtotime('today')) {

            $db = Database::getInstance();
            $db->prepare("UPDATE cabinets SET status = 'expired', updated_at = NOW() WHERE id = ?")
                ->execute([$cabinetId]);

            // Invalider le cache
            self::$cachedPlan = null;

            // Mettre à jour la session cabinet
            if (isset($_SESSION['cabinet'])) {
                $_SESSION['cabinet']['status'] = 'expired';
            }
        }

        // Abonnement payant dépassé
        if ($status === 'active' && !empty($plan['subscription_ends_at'])
            && strtotime($plan['subscription_ends_at']) < strtotime('today')) {

            $db = Database::getInstance();
            $db->prepare("UPDATE cabinets SET status = 'expired', updated_at = NOW() WHERE id = ?")
                ->execute([$cabinetId]);

            self::$cachedPlan = null;

            if (isset($_SESSION['cabinet'])) {
                $_SESSION['cabinet']['status'] = 'expired';
            }
        }
    }

    /**
     * Réinitialise le cache (utile après un rattachement de plan).
     */
    public static function clearCache(): void
    {
        self::$cachedPlan = null;
        self::$cachedForCabinetId = null;
    }
}
