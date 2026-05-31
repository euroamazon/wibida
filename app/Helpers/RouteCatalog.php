<?php
/**
 * RouteCatalog — catalogue des routes à tester par le SmokeTestRunner.
 *
 * Ne contient QUE des routes qui existent réellement dans App.php.
 * Pour ajouter une route : vérifier qu'elle est définie dans App.php d'abord.
 */
if (!class_exists("RouteCatalog", false)) { class RouteCatalog
{
    /**
     * Retourne la liste de toutes les routes à tester.
     * Format : ['name', 'path', 'group', 'resolve' (optionnel)]
     */
    public static function all(): array
    {
        return [
            // ============================================
            // PILOTAGE
            // ============================================
            ['name' => 'Mes tâches',                'path' => '/mes-taches',            'group' => 'Pilotage'],
            ['name' => 'Suivi des travaux',         'path' => '/suivi',                 'group' => 'Pilotage'],
            ['name' => 'Affectation',               'path' => '/affectation',           'group' => 'Pilotage'],
            ['name' => 'Tableau de bord',           'path' => '/dashboard',             'group' => 'Pilotage'],
            ['name' => 'Santé du cabinet',          'path' => '/dashboard-sante',       'group' => 'Pilotage'],
            ['name' => 'Timesheet',                 'path' => '/timesheet',             'group' => 'Pilotage'],
            // Rentabilité (Chantiers 8 + 9)
            ['name' => 'Rentabilité clients',       'path' => '/clients/rentabilite',   'group' => 'Pilotage'],
            ['name' => 'Rentabilité collabs',       'path' => '/collaborateurs/rentabilite','group' => 'Pilotage'],
            ['name' => 'Objectifs commerciaux',     'path' => '/clients/objectifs',     'group' => 'Pilotage'],
            ['name' => 'Rapports rentabilité',      'path' => '/rapports-rentabilite',  'group' => 'Pilotage'],
            ['name' => 'CRM',                       'path' => '/crm',                   'group' => 'Pilotage'],
            ['name' => 'Workflow',                  'path' => '/workflow',              'group' => 'Pilotage'],

            // ============================================
            // CONTACTS
            // ============================================
            ['name' => 'Liste clients',             'path' => '/clients',               'group' => 'Contacts'],
            ['name' => 'Nouveau client (form)',     'path' => '/clients/form',          'group' => 'Contacts'],
            ['name' => 'Détail client',             'path' => '/clients/show?id={id}',  'group' => 'Contacts', 'resolve' => 'clients.id'],
            ['name' => 'Liste messages',            'path' => '/messages',              'group' => 'Contacts'],
            ['name' => 'Composer message',          'path' => '/messages/compose',      'group' => 'Contacts'],
            ['name' => 'Notifications',             'path' => '/notifications',         'group' => 'Contacts'],
            ['name' => 'API notifications count',   'path' => '/notifications/count',   'group' => 'Contacts'],

            // ============================================
            // MÉTIER
            // ============================================
            ['name' => 'Liste dossiers',            'path' => '/dossiers',              'group' => 'Métier'],
            ['name' => 'Détail dossier',            'path' => '/dossiers/show?id={id}', 'group' => 'Métier', 'resolve' => 'dossiers.id'],
            ['name' => 'Édition dossier',           'path' => '/dossiers/edit?id={id}', 'group' => 'Métier', 'resolve' => 'dossiers.id'],
            ['name' => 'Liste missions',            'path' => '/missions',              'group' => 'Métier'],
            ['name' => 'Détail mission',            'path' => '/missions/show?id={id}', 'group' => 'Métier', 'resolve' => 'missions.id'],
            ['name' => 'Liste tâches',              'path' => '/taches',                'group' => 'Métier'],
            ['name' => 'Production',                'path' => '/production',            'group' => 'Métier'],
            ['name' => 'API production summary',    'path' => '/production/api/summary','group' => 'Métier'],
            ['name' => 'Saisies clients',           'path' => '/saisies-clients',       'group' => 'Métier'],

            // ============================================
            // FACTURATION
            // ============================================
            ['name' => 'Facturation - index',       'path' => '/facturation',                       'group' => 'Facturation'],
            ['name' => 'Facturation - factures',    'path' => '/facturation/factures',              'group' => 'Facturation'],
            ['name' => 'Facturation - devis',       'path' => '/facturation/devis',                 'group' => 'Facturation'],
            ['name' => 'Facturation - paiements',   'path' => '/facturation/paiements',             'group' => 'Facturation'],
            ['name' => 'Facturation - relances',    'path' => '/facturation/relances',              'group' => 'Facturation'],
            ['name' => 'Facturation - récurrences', 'path' => '/facturation/recurring',             'group' => 'Facturation'],
            ['name' => 'Facturation - KPI',         'path' => '/facturation/kpi',                   'group' => 'Facturation'],
            ['name' => 'Facturation - pipeline',    'path' => '/facturation/pipeline',              'group' => 'Facturation'],
            ['name' => 'Facturation - export',      'path' => '/facturation/export',                'group' => 'Facturation'],
            ['name' => 'Voir facture',              'path' => '/facturation/show?id={id}',          'group' => 'Facturation', 'resolve' => 'invoices.id WHERE type=\'facture\''],
            ['name' => 'Voir devis',                'path' => '/facturation/show-quote?id={id}',    'group' => 'Facturation', 'resolve' => 'invoices.id WHERE type=\'devis\''],
            ['name' => 'Export Sage',               'path' => '/facturation/export-sage',           'group' => 'Facturation'],

            // ============================================
            // AGENDA
            // ============================================
            ['name' => 'Calendrier',                'path' => '/calendrier',            'group' => 'Agenda'],
            ['name' => 'Rappels',                   'path' => '/rappels',               'group' => 'Agenda'],

            // ============================================
            // RH
            // ============================================
            ['name' => 'RH - dashboard',            'path' => '/rh',                    'group' => 'RH'],
            ['name' => 'RH - congés',               'path' => '/rh/conges',             'group' => 'RH'],

            // ============================================
            // GED
            // ============================================
            ['name' => 'GED',                       'path' => '/ged',                   'group' => 'GED'],
            ['name' => 'Pièces',                    'path' => '/pieces',                'group' => 'GED'],
            ['name' => 'Demande de pièces',         'path' => '/demande-pieces',        'group' => 'GED'],
            ['name' => 'Signatures',                'path' => '/signatures',            'group' => 'GED'],

            // ============================================
            // PARAMÉTRAGE
            // ============================================
            ['name' => 'Paramétrage',               'path' => '/parametrage',                       'group' => 'Paramétrage'],
            ['name' => 'Param. - utilisateurs',     'path' => '/parametrage/users',                 'group' => 'Paramétrage'],
            ['name' => 'Param. - natures',          'path' => '/parametrage/natures',               'group' => 'Paramétrage'],
            ['name' => 'Param. - types de tâches',  'path' => '/parametrage/task-types',            'group' => 'Paramétrage'],
            ['name' => 'Param. - settings',         'path' => '/parametrage/settings',              'group' => 'Paramétrage'],
            ['name' => 'Param. - permissions dash', 'path' => '/parametrage/dashboard-permissions', 'group' => 'Paramétrage'],
            ['name' => 'Param. - taux horaires',    'path' => '/parametrage/taux-horaires',         'group' => 'Paramétrage'],
            ['name' => 'Param. - taux de TVA',      'path' => '/parametres/taux-tva',               'group' => 'Paramétrage'],
            ['name' => 'Param. - templates email',  'path' => '/parametrage/templates',             'group' => 'Paramétrage'],
            ['name' => 'Param. - auto-relances',    'path' => '/parametrage/auto-relances',         'group' => 'Paramétrage'],
            ['name' => 'Param. - notifs rentab.',   'path' => '/parametrage/notifs-rentabilite',    'group' => 'Paramétrage'],
            ['name' => 'Param. - stats IA',         'path' => '/parametrage/ai-usage',              'group' => 'Paramétrage'],
            ['name' => 'Années',                    'path' => '/annees',                            'group' => 'Paramétrage'],
            ['name' => 'Agences',                   'path' => '/agences',                           'group' => 'Paramétrage'],

            // ============================================
            // EXPORTS / SAUVEGARDES
            // ============================================
            ['name' => 'Exports',                   'path' => '/exports',               'group' => 'Exports'],
            ['name' => 'Sauvegardes',               'path' => '/sauvegardes',           'group' => 'Exports'],

            // ============================================
            // PORTAIL ADMIN
            // ============================================
            ['name' => 'Portail - admin',           'path' => '/portail-admin',                     'group' => 'Portail'],
            ['name' => 'Portail - admin catégories','path' => '/portail-admin/categories',          'group' => 'Portail'],

            // ============================================
            // RECHERCHE
            // ============================================
            ['name' => 'Recherche',                 'path' => '/search',                            'group' => 'Recherche'],
            ['name' => 'API autocomplete',          'path' => '/search/autocomplete?q=test',        'group' => 'Recherche'],

            // ============================================
            // API CASCADE
            // ============================================
            ['name' => 'API cascade - relations',   'path' => '/api/cascade/relations',                                         'group' => 'API Cascade'],
            ['name' => 'API cascade - dossiers',    'path' => '/api/cascade?relation=clients_dossiers&parent_id={id}',          'group' => 'API Cascade', 'resolve' => 'clients.id'],
            ['name' => 'API cascade - missions',    'path' => '/api/cascade?relation=dossiers_missions&parent_id={id}',         'group' => 'API Cascade', 'resolve' => 'dossiers.id'],

            // ============================================
            // PLATEFORME (Super Admin) - 302 attendus en mode cabinet user
            // ============================================
            ['name' => '[Admin] Dashboard',         'path' => '/platform',                          'group' => 'Plateforme'],
            ['name' => '[Admin] Cabinets',          'path' => '/platform/cabinets',                 'group' => 'Plateforme'],
            ['name' => '[Admin] Activity',          'path' => '/platform/activity',                 'group' => 'Plateforme'],
            ['name' => '[Admin] Plans',             'path' => '/platform/plans',                    'group' => 'Plateforme'],
            ['name' => '[Admin] AI Settings',       'path' => '/platform/ai-settings',              'group' => 'Plateforme'],
            ['name' => '[Admin] Settings',          'path' => '/platform/settings',                 'group' => 'Plateforme'],
            ['name' => '[Admin] Errors',            'path' => '/platform/errors',                   'group' => 'Plateforme'],
            ['name' => '[Admin] Smoke tests',       'path' => '/platform/smoke-tests',              'group' => 'Plateforme'],

            // ============================================
            // API REST v1 (401 attendus sans Bearer token)
            // ============================================
            ['name' => 'API v1 - dossiers',         'path' => '/api/v1/dossiers',                   'group' => 'API REST'],
            ['name' => 'API v1 - missions',         'path' => '/api/v1/missions',                   'group' => 'API REST'],
            ['name' => 'API v1 - taches',           'path' => '/api/v1/taches',                     'group' => 'API REST'],
            ['name' => 'API v1 - factures',         'path' => '/api/v1/factures',                   'group' => 'API REST'],
            ['name' => 'API v1 - documents',        'path' => '/api/v1/documents',                  'group' => 'API REST'],
            ['name' => 'API v1 - timesheet',        'path' => '/api/v1/timesheet',                  'group' => 'API REST'],
            ['name' => 'API v1 - notifications',    'path' => '/api/v1/notifications',              'group' => 'API REST'],
            ['name' => 'API management',            'path' => '/api-management',                    'group' => 'API REST'],
            ['name' => 'API management logs',       'path' => '/api-management/logs',               'group' => 'API REST'],

            // ============================================
            // FISCAL (Lots 1-4)
            // ============================================
            ['name' => 'Fiscal - Dashboard',        'path' => '/fiscal',                'group' => 'Fiscal'],
            ['name' => 'Fiscal - Catalogue',        'path' => '/fiscal/catalog',        'group' => 'Fiscal'],
            ['name' => 'Fiscal - Clients',          'path' => '/fiscal/clients',        'group' => 'Fiscal'],
            ['name' => 'Fiscal - Détail client',    'path' => '/fiscal/client?client_id={id}', 'group' => 'Fiscal', 'resolve' => 'clients.id'],
            ['name' => 'Fiscal - Calendrier',       'path' => '/fiscal/calendar',       'group' => 'Fiscal'],
            ['name' => 'Fiscal - Échéances',        'path' => '/fiscal/list',           'group' => 'Fiscal'],
            ['name' => 'Fiscal - Rapports',         'path' => '/fiscal/reports',        'group' => 'Fiscal'],

            // ============================================
            // PORTAIL CLIENT
            // ============================================
            ['name' => 'Portail - Accueil',         'path' => '/portail',               'group' => 'Portail', 'profile' => 'client'],
            ['name' => 'Portail - Missions',        'path' => '/portail/missions',      'group' => 'Portail', 'profile' => 'client'],
            ['name' => 'Portail - Documents',       'path' => '/portail/documents',     'group' => 'Portail', 'profile' => 'client'],
            ['name' => 'Portail - Messages',        'path' => '/portail/messages',      'group' => 'Portail', 'profile' => 'client'],
            ['name' => 'Portail - Dépôt',           'path' => '/portail/depot',         'group' => 'Portail', 'profile' => 'client'],
            ['name' => 'Portail - Historique',      'path' => '/portail/historique',    'group' => 'Portail', 'profile' => 'client'],
            ['name' => 'Portail - Saisie',          'path' => '/portail/saisie',        'group' => 'Portail', 'profile' => 'client'],
            ['name' => 'Portail - Composer',        'path' => '/portail/messages/compose','group' => 'Portail', 'profile' => 'client'],

            // ============================================
            // SECRÉTAIRE / ACCUEIL
            // ============================================
            ['name' => 'Accueil',                   'path' => '/accueil',               'group' => 'Accueil'],
            ['name' => 'Secrétaire',                'path' => '/secretaire',            'group' => 'Accueil'],

            // ============================================
            // FACTURATION (compléments)
            // ============================================
            ['name' => 'Facturation - Auto-relances queue', 'path' => '/facturation/auto-relances-queue', 'group' => 'Facturation'],
            ['name' => 'Facturation - Auto-relances stats', 'path' => '/facturation/auto-relances-stats', 'group' => 'Facturation'],
            ['name' => 'Param. preview auto-relance',       'path' => '/parametrage/auto-relances/preview', 'group' => 'Paramétrage'],
            ['name' => 'Facturation - Récurrence créer',    'path' => '/facturation/recurring/create',    'group' => 'Facturation'],

            // ============================================
            // CABINET AI
            // ============================================
            ['name' => 'Cabinet AI - Index',        'path' => '/cabinet/ai',            'group' => 'IA'],
            ['name' => 'Cabinet AI - Jobs',         'path' => '/cabinet/ai/jobs',       'group' => 'IA'],
            ['name' => '[Admin] AI Usage',          'path' => '/platform/ai-usage',     'group' => 'Super-admin'],

            // ============================================
            // SUPER-ADMIN (compléments cabinet)
            // ============================================
            ['name' => '[Admin] Cabinet show',      'path' => '/platform/cabinets/show?id={id}',    'group' => 'Super-admin', 'resolve' => 'cabinets.id'],
            ['name' => '[Admin] Cabinet profile',   'path' => '/platform/cabinets/profile?id={id}', 'group' => 'Super-admin', 'resolve' => 'cabinets.id'],
            ['name' => '[Admin] Cabinet utilisateurs','path' => '/platform/cabinets/utilisateurs?id={id}','group' => 'Super-admin', 'resolve' => 'cabinets.id'],
            ['name' => '[Admin] Cabinet modules',   'path' => '/platform/cabinets/modules?id={id}', 'group' => 'Super-admin', 'resolve' => 'cabinets.id'],
            ['name' => '[Admin] Cabinet quotas',    'path' => '/platform/cabinets/quotas?id={id}',  'group' => 'Super-admin', 'resolve' => 'cabinets.id'],
            ['name' => '[Admin] Cabinet abonnement','path' => '/platform/cabinets/abonnement?id={id}','group' => 'Super-admin', 'resolve' => 'cabinets.id'],
            ['name' => '[Admin] Cabinet activité',  'path' => '/platform/cabinets/activite?id={id}','group' => 'Super-admin', 'resolve' => 'cabinets.id'],
            ['name' => '[Admin] Cabinet santé',     'path' => '/platform/cabinets/sante?id={id}',   'group' => 'Super-admin', 'resolve' => 'cabinets.id'],
            ['name' => '[Admin] Cabinet notifications','path' => '/platform/cabinets/notifications?id={id}','group' => 'Super-admin', 'resolve' => 'cabinets.id'],
            ['name' => '[Admin] Cron tasks',        'path' => '/platform/cron',         'group' => 'Super-admin'],

            // ============================================
            // PRODUCTION
            // ============================================
            ['name' => 'Production - Auto-generate',  'path' => '/production/auto-generate', 'group' => 'Métier'],

            // ============================================
            // TÂCHES (compléments)
            // ============================================
            ['name' => 'Tâche - Détail',            'path' => '/taches/show?id={id}', 'group' => 'Métier', 'resolve' => 'taches.id'],

            // ============================================
            // PORTAIL ADMIN
            // ============================================
            ['name' => 'Portail Admin - Config',    'path' => '/portail-admin/config',  'group' => 'Portail'],
        ];
    }

    /**
     * Retourne uniquement les routes d'un groupe donné.
     */
    public static function byGroup(string $group): array
    {
        return array_values(array_filter(self::all(), fn($r) => $r['group'] === $group));
    }

    /**
     * Liste des groupes disponibles.
     */
    public static function groups(): array
    {
        $groups = [];
        foreach (self::all() as $route) {
            $g = $route['group'] ?? 'Autre';
            if (!in_array($g, $groups, true)) $groups[] = $g;
        }
        return $groups;
    }

    /**
     * Résout un placeholder {id} en valeur réelle depuis la BDD.
     *
     * Formats supportés :
     *   "table.column"                                → 1er id du cabinet
     *   "table.column WHERE col=val"                  → 1er id matchant
     *   "table.column WHERE col='val'"                → idem avec quotes
     *
     * @return int|null  null si aucun enregistrement trouvé
     */
    public static function resolveId(string $resolveSpec, int $cabinetId): ?int
    {
        // Format: "table.column" ou "table.column WHERE conditions"
        $parts = explode(' WHERE ', $resolveSpec, 2);
        $tableCol = trim($parts[0]);
        $extraWhere = isset($parts[1]) ? trim($parts[1]) : '';

        if (!str_contains($tableCol, '.')) return null;
        [$table, $col] = explode('.', $tableCol, 2);

        // Sanitize identifiants
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        $col = preg_replace('/[^a-zA-Z0-9_]/', '', $col);
        if (empty($table) || empty($col)) return null;

        $sql = "SELECT `$col` FROM `$table` WHERE cabinet_id = ?";
        $params = [$cabinetId];

        // Ajouter extraWhere si format whitelist
        // Accepte : col=val, col='val', col = val, col = 'val'
        if ($extraWhere && preg_match("/^([a-zA-Z_][a-zA-Z0-9_]*)\s*=\s*'?([a-zA-Z0-9_-]+)'?\s*$/", $extraWhere, $m)) {
            $extraCol = $m[1];
            $extraVal = $m[2];
            $sql .= " AND `$extraCol` = ?";
            $params[] = $extraVal;
        }

        try {
            $db = Database::getInstance();

            // Tenter d'abord avec deleted_at (la plupart des tables l'ont)
            $sqlWithDeleted = $sql . " AND (deleted_at IS NULL OR deleted_at = '0000-00-00 00:00:00') LIMIT 1";
            try {
                $stmt = $db->prepare($sqlWithDeleted);
                $stmt->execute($params);
                $id = $stmt->fetchColumn();
                return $id !== false ? (int)$id : null;
            } catch (Throwable $e) {
                // Table sans deleted_at : retry sans
                $stmt = $db->prepare($sql . " LIMIT 1");
                $stmt->execute($params);
                $id = $stmt->fetchColumn();
                return $id !== false ? (int)$id : null;
            }
        } catch (Throwable $e) {
            return null;
        }
    }
}
}
