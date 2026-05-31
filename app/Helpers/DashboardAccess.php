<?php
/**
 * DashboardAccess — Contrôle d'accès aux widgets du dashboard et à la Rentabilité.
 *
 * Utilise la table `dashboard_permissions` pour déterminer si un utilisateur
 * (via son rôle) peut voir un widget donné.
 *
 * Les 7 widgets paramétrables sont :
 *   - kpi_cards, revenue_chart, invoice_status, tasks_trend,
 *     top_collaborateurs, workload, rentabilite_page
 *
 * Les rôles sont regroupés en 5 catégories pour la UI :
 *   - cabinet_admin : Administrateur Cabinet
 *   - expert        : Expert-Comptable
 *   - senior        : Collaborateur Senior
 *   - collaborateur : Collaborateur (junior)
 *   - accueil_group : Accueil + RH + Secrétaire (regroupés)
 */
class DashboardAccess
{
    /** Cache statique pour éviter les requêtes répétées dans la même page. */
    private static array $cache = [];

    /** Catalogue des widgets paramétrables. */
    public static function widgetCatalog(): array
    {
        return [
            'kpi_cards' => [
                'icon'  => '📊',
                'label' => 'Cartes KPI (dossiers, missions, tâches)',
                'desc'  => 'Les 4 cartes chiffrées en haut du dashboard.',
            ],
            'revenue_chart' => [
                'icon'  => '📈',
                'label' => 'Évolution du chiffre d\'affaires',
                'desc'  => 'Graphique du CA mensuel avec comparaison année précédente (INFO SENSIBLE).',
            ],
            'invoice_status' => [
                'icon'  => '🍩',
                'label' => 'Statuts des factures',
                'desc'  => 'Répartition payées/envoyées/impayées (INFO SENSIBLE).',
            ],
            'tasks_trend' => [
                'icon'  => '✅',
                'label' => 'Activité hebdomadaire des tâches',
                'desc'  => 'Graphique des tâches complétées vs en retard par semaine.',
            ],
            'top_collaborateurs' => [
                'icon'  => '👥',
                'label' => 'Top collaborateurs (heures)',
                'desc'  => 'Classement des heures travaillées par collaborateur ce mois.',
            ],
            'workload' => [
                'icon'  => '⚖️',
                'label' => 'Charge des collaborateurs',
                'desc'  => 'Nombre de tâches actives par collaborateur.',
            ],
            'recent_activity' => [
                'icon'  => '🔔',
                'label' => 'Activité récente (journal)',
                'desc'  => 'Historique des actions (connexions, modifications). Filtrage automatique : Admin/Expert voient tout le cabinet, Senior voit son équipe, Collaborateur voit ses propres actions.',
            ],
            'fiscal_events' => [
                'icon'  => '📆',
                'label' => 'Prochaines échéances fiscales',
                'desc'  => 'Tableau des échéances des 7 prochains jours (TVA, IS, IR, etc.).',
            ],
            'rentabilite_page' => [
                'icon'  => '💰',
                'label' => 'Accès aux pages Rentabilité',
                'desc'  => 'Autorise l\'accès complet aux pages Rentabilité (clients/collabs/objectifs/rapports - INFO SENSIBLE).',
            ],
        ];
    }

    /** Catalogue des rôles affichés dans la matrice. */
    public static function roleCatalog(): array
    {
        return [
            'cabinet_admin' => [
                'label'    => 'Administrateur Cabinet',
                'desc'     => 'Accès total par défaut',
                'locked'   => true,  // ⚠️ les admins ont toujours tout, switch non modifiable
            ],
            'expert' => [
                'label'  => 'Expert-Comptable',
                'desc'   => 'Direction du cabinet',
                'locked' => false,
            ],
            'senior' => [
                'label'  => 'Collaborateur Senior',
                'desc'   => 'Responsable d\'équipe',
                'locked' => false,
            ],
            'collaborateur' => [
                'label'  => 'Collaborateur',
                'desc'   => 'Collaborateur junior',
                'locked' => false,
            ],
            'accueil_group' => [
                'label'  => 'Accueil / RH / Secrétaire',
                'desc'   => 'Personnel administratif',
                'locked' => false,
            ],
        ];
    }

    /**
     * Mapping role DB → catégorie de permission.
     * Plusieurs rôles peuvent tomber dans la même catégorie.
     */
    public static function mapRoleToCategory(string $dbRoleName): string
    {
        return match ($dbRoleName) {
            'super_admin', 'cabinet_admin', 'admin_cabinet', 'administrateur' => 'cabinet_admin',
            'expert', 'expert_comptable'                                     => 'expert',
            'senior'                                                          => 'senior',
            'collaborateur'                                                   => 'collaborateur',
            'accueil', 'rh', 'secretaire'                                    => 'accueil_group',
            default                                                          => 'collaborateur',  // défaut conservateur
        };
    }

    /**
     * Vérifie si l'utilisateur courant peut voir un widget.
     * Toujours true pour super_admin et cabinet_admin (locked).
     */
    public static function can(string $widgetCode, ?array $user = null): bool
    {
        $user = $user ?? currentUser();
        if (!$user) return false;

        // Super admin : toujours tout
        if (!empty($user['is_super_admin'])) return true;

        $roleName = $user['role_name'] ?? 'collaborateur';
        $category = self::mapRoleToCategory($roleName);

        // Admin cabinet : toujours tout (locked)
        if ($category === 'cabinet_admin') return true;

        // Cache local pour ne pas re-requêter
        $cabinetId = (int)($user['cabinet_id'] ?? 0);
        if ($cabinetId <= 0) return false;

        $cacheKey = "{$cabinetId}:{$category}";
        if (!isset(self::$cache[$cacheKey])) {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT widget_code, is_enabled FROM dashboard_permissions WHERE cabinet_id = ? AND role_name = ?");
            $stmt->execute([$cabinetId, $category]);
            $perms = [];
            foreach ($stmt->fetchAll() as $row) {
                $perms[$row['widget_code']] = (int)$row['is_enabled'] === 1;
            }
            self::$cache[$cacheKey] = $perms;
        }

        return self::$cache[$cacheKey][$widgetCode] ?? false;
    }

    /**
     * Déterminer si l'utilisateur doit voir des données FILTRÉES (ses propres données)
     * plutôt que les données de tout le cabinet.
     * Règle simple : si le widget est ON mais l'utilisateur est collaborateur/junior
     *               → on filtre sur ses propres données.
     */
    public static function shouldFilter(array $user): bool
    {
        if (!empty($user['is_super_admin'])) return false;
        $roleName = $user['role_name'] ?? 'collaborateur';
        $category = self::mapRoleToCategory($roleName);
        return in_array($category, ['collaborateur', 'accueil_group']);
    }

    /**
     * Détermine le périmètre des activités visibles pour l'utilisateur courant.
     *
     * Retourne :
     *   - ['scope' => 'all']           → voit tout le cabinet (admin, expert)
     *   - ['scope' => 'team', 'ids'=>[...]] → voit son équipe + lui (senior)
     *   - ['scope' => 'self', 'ids'=>[n]]  → uniquement lui (collaborateur, accueil)
     *   - ['scope' => 'none']          → ne voit rien (widget désactivé)
     *
     * Les "team_ids" du senior sont déterminés ainsi :
     *   - Tous les utilisateurs qui ont été assignés à des tâches
     *     appartenant à des missions dont le senior est responsable.
     *   - Plus les propres actions du senior.
     */
    public static function activityScope(?array $user = null): array
    {
        $user = $user ?? currentUser();
        if (!$user) return ['scope' => 'none'];

        // Super admin : tout
        if (!empty($user['is_super_admin'])) return ['scope' => 'all'];

        $roleName = $user['role_name'] ?? 'collaborateur';
        $category = self::mapRoleToCategory($roleName);
        $userId = (int)($user['id'] ?? 0);
        $cabinetId = (int)($user['cabinet_id'] ?? 0);

        // Widget désactivé pour ce rôle ?
        if (!self::can('recent_activity', $user)) {
            return ['scope' => 'none'];
        }

        // Admin cabinet / Expert : tout
        if (in_array($category, ['cabinet_admin', 'expert'])) {
            return ['scope' => 'all'];
        }

        // Senior : son équipe
        if ($category === 'senior') {
            $teamIds = self::getSeniorTeam($cabinetId, $userId);
            $teamIds[] = $userId; // inclure lui-même
            $teamIds = array_unique(array_filter($teamIds));
            return ['scope' => 'team', 'ids' => $teamIds];
        }

        // Collaborateur / Accueil / autres : uniquement lui
        return ['scope' => 'self', 'ids' => [$userId]];
    }

    /**
     * Retourne les IDs des utilisateurs de l'équipe d'un senior.
     * = users qui ont des tâches sur des missions dont ce senior est responsable
     */
    private static function getSeniorTeam(int $cabinetId, int $seniorUserId): array
    {
        if ($cabinetId <= 0 || $seniorUserId <= 0) return [];

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT DISTINCT t.assigned_to
            FROM missions m
            JOIN taches t ON t.mission_id = m.id
            WHERE m.cabinet_id = ?
              AND m.responsable_id = ?
              AND t.assigned_to IS NOT NULL
              AND t.deleted_at IS NULL
        ");
        $stmt->execute([$cabinetId, $seniorUserId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Initialise les permissions par défaut pour un cabinet (si elles n'existent pas).
     * Utilisé par le Controller pour les cabinets créés APRÈS l'installation du module.
     */
    public static function ensureDefaults(?int $cabinetId): void
    {
        if (!$cabinetId || $cabinetId <= 0) return;
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM dashboard_permissions WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        if ((int)$stmt->fetchColumn() > 0) return;

        // Matrice de défauts codée en dur (miroir du SQL)
        $defaults = [
            'kpi_cards'          => ['cabinet_admin' => 1, 'expert' => 1, 'senior' => 1, 'collaborateur' => 1, 'accueil_group' => 1],
            'revenue_chart'      => ['cabinet_admin' => 1, 'expert' => 1, 'senior' => 0, 'collaborateur' => 0, 'accueil_group' => 0],
            'invoice_status'     => ['cabinet_admin' => 1, 'expert' => 1, 'senior' => 0, 'collaborateur' => 0, 'accueil_group' => 0],
            'tasks_trend'        => ['cabinet_admin' => 1, 'expert' => 1, 'senior' => 1, 'collaborateur' => 0, 'accueil_group' => 0],
            'top_collaborateurs' => ['cabinet_admin' => 1, 'expert' => 1, 'senior' => 0, 'collaborateur' => 0, 'accueil_group' => 0],
            'workload'           => ['cabinet_admin' => 1, 'expert' => 1, 'senior' => 1, 'collaborateur' => 0, 'accueil_group' => 0],
            'recent_activity'    => ['cabinet_admin' => 1, 'expert' => 1, 'senior' => 1, 'collaborateur' => 1, 'accueil_group' => 0],
            'fiscal_events'      => ['cabinet_admin' => 1, 'expert' => 1, 'senior' => 1, 'collaborateur' => 1, 'accueil_group' => 0],
            'rentabilite_page'   => ['cabinet_admin' => 1, 'expert' => 1, 'senior' => 0, 'collaborateur' => 0, 'accueil_group' => 0],
        ];

        foreach ($defaults as $widget => $roles) {
            foreach ($roles as $role => $enabled) {
                $db->prepare("INSERT IGNORE INTO dashboard_permissions (cabinet_id, widget_code, role_name, is_enabled) VALUES (?, ?, ?, ?)")
                    ->execute([$cabinetId, $widget, $role, $enabled]);
            }
        }
    }
}
