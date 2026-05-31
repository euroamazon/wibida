<?php
/**
 * CabExpert — Catalogue des modules et sous-modules.
 *
 * Source de vérité unique pour : noms affichés, icônes, sous-modules,
 * URLs associées et label "premium" (mis à dispo seulement dans certains plans).
 *
 * Niveau 1 : module (clé courte, ex: 'facturation')
 * Niveau 2 : sous-module (clé longue, ex: 'facturation.devis')
 *
 * Format des clés d'override stockées dans cabinets.features_override (JSON) :
 *   { "facturation": false }              → désactive tout le module
 *   { "facturation.devis": false }        → désactive seulement les devis
 *   { "api": true }                       → active l'API même si pas dans le plan
 */

class CabinetModuleCatalog
{
    /**
     * Catalogue complet. Modifie ici pour ajouter/retirer des sous-modules.
     */
    public static function all(): array
    {
        return [
            'dossiers' => [
                'label'    => 'Dossiers clients',
                'icon'     => '📁',
                'category' => 'Production',
                'description' => 'Gestion centralisée des dossiers clients, pièces et demandes.',
                'submodules' => [
                    'dossiers.fiches'     => ['label' => 'Fiches dossiers',          'description' => 'Création et suivi'],
                    'dossiers.pieces'     => ['label' => 'Gestion des pièces',       'description' => 'Téléversement, classement'],
                    'dossiers.demandes'   => ['label' => 'Demandes de pièces',       'description' => 'Workflow demandes client'],
                    'dossiers.export'     => ['label' => 'Export dossiers',          'description' => 'CSV, PDF, archive'],
                ],
            ],
            'missions' => [
                'label'    => 'Missions',
                'icon'     => '🎯',
                'category' => 'Production',
                'description' => 'Catalogue des missions du cabinet.',
                'submodules' => [
                    'missions.catalogue'    => ['label' => 'Catalogue missions',     'description' => ''],
                    'missions.recurrence'   => ['label' => 'Missions récurrentes',   'description' => 'Génération auto périodes'],
                    'missions.etats'        => ['label' => 'États & avancement',     'description' => ''],
                ],
            ],
            'taches' => [
                'label'    => 'Tâches & Suivi',
                'icon'     => '✅',
                'category' => 'Production',
                'description' => 'Tableau de bord tâches, affectation, suivi.',
                'submodules' => [
                    'taches.kanban'      => ['label' => 'Vue Kanban',                'description' => ''],
                    'taches.affectation' => ['label' => 'Affectation manuelle',     'description' => ''],
                    'taches.suivi'       => ['label' => 'Page suivi global',         'description' => ''],
                    'taches.types'       => ['label' => 'Types de tâches',           'description' => 'Paramétrage'],
                ],
            ],
            'timesheet' => [
                'label'    => 'Timesheet (temps passé)',
                'icon'     => '⏱️',
                'category' => 'Production',
                'description' => 'Saisie du temps par collaborateur.',
                'submodules' => [
                    'timesheet.saisie'  => ['label' => 'Saisie quotidienne',         'description' => ''],
                    'timesheet.timer'   => ['label' => 'Timer (chronomètre)',        'description' => ''],
                    'timesheet.rapport' => ['label' => 'Rapports & exports',         'description' => ''],
                    'timesheet.coûts'   => ['label' => 'Calcul des coûts',           'description' => 'Nécessite taux horaires'],
                ],
            ],
            'facturation' => [
                'label'    => 'Facturation',
                'icon'     => '💰',
                'category' => 'Commercial',
                'description' => 'Factures, devis, paiements et relances clients.',
                'submodules' => [
                    'facturation.factures'  => ['label' => 'Factures',               'description' => 'Émission, suivi'],
                    'facturation.devis'     => ['label' => 'Devis',                  'description' => 'Devis et conversion'],
                    'facturation.avoirs'    => ['label' => 'Avoirs',                 'description' => ''],
                    'facturation.paiements' => ['label' => 'Paiements',              'description' => 'Encaissements'],
                    'facturation.relances'  => ['label' => 'Relances auto',          'description' => 'Cron de rappel'],
                    'facturation.recurrent' => ['label' => 'Factures récurrentes',   'description' => 'Auto-génération mensuelle'],
                    'facturation.templates' => ['label' => 'Templates Facture/Devis','description' => 'Galerie + personnalisation'],
                ],
            ],
            'ged' => [
                'label'    => 'GED — Documents',
                'icon'     => '📄',
                'category' => 'Production',
                'description' => 'Gestion électronique de documents.',
                'submodules' => [
                    'ged.upload'    => ['label' => 'Téléversement',                  'description' => ''],
                    'ged.search'    => ['label' => 'Recherche full-text',            'description' => ''],
                    'ged.signature' => ['label' => 'Signature interne',              'description' => ''],
                    'ged.partage'   => ['label' => 'Partage client (portail)',       'description' => ''],
                ],
            ],
            'calendrier' => [
                'label'    => 'Calendrier fiscal',
                'icon'     => '📅',
                'category' => 'Production',
                'description' => 'Échéances IS, IR, TVA, CNSS marocaines.',
                'submodules' => [
                    'calendrier.echeances'    => ['label' => 'Échéances générales',  'description' => ''],
                    'calendrier.fiscal_maroc' => ['label' => 'Calendrier fiscal Maroc','description' => 'IS/IR/TVA/CNSS'],
                    'calendrier.rappels'      => ['label' => 'Rappels email',        'description' => ''],
                ],
            ],
            'crm' => [
                'label'    => 'CRM',
                'icon'     => '🎯',
                'category' => 'Commercial',
                'description' => 'Prospects, opportunités, suivi commercial.',
                'submodules' => [
                    'crm.prospects'     => ['label' => 'Prospects',                  'description' => ''],
                    'crm.opportunites'  => ['label' => 'Opportunités',               'description' => 'Pipeline commercial'],
                    'crm.notes_calls'   => ['label' => 'Notes & appels',             'description' => ''],
                ],
            ],
            'rh' => [
                'label'    => 'RH & Congés',
                'icon'     => '👥',
                'category' => 'Interne',
                'description' => 'Gestion des collaborateurs et des congés.',
                'submodules' => [
                    'rh.fiches'    => ['label' => 'Fiches collaborateurs',           'description' => ''],
                    'rh.conges'    => ['label' => 'Demandes de congés',              'description' => ''],
                    'rh.notes_frais' => ['label' => 'Notes de frais',                'description' => ''],
                ],
            ],
            'portail' => [
                'label'    => 'Portail client',
                'icon'     => '🌐',
                'category' => 'Commercial',
                'description' => 'Espace client externe (login, documents, demandes).',
                'submodules' => [
                    'portail.login'    => ['label' => 'Connexion client',            'description' => ''],
                    'portail.docs'     => ['label' => 'Téléchargement documents',   'description' => ''],
                    'portail.demandes' => ['label' => 'Soumission de pièces',        'description' => ''],
                    'portail.messages' => ['label' => 'Messagerie client',           'description' => ''],
                ],
            ],
            'signatures' => [
                'label'    => 'Signatures électroniques',
                'icon'     => '✍️',
                'category' => 'Production',
                'description' => 'Signature de documents en ligne.',
                'is_premium' => true,
                'submodules' => [
                    'signatures.simple'   => ['label' => 'Signature simple',         'description' => ''],
                    'signatures.workflow' => ['label' => 'Workflow multi-signataires', 'description' => ''],
                ],
            ],
            'workflow' => [
                'label'    => 'Workflow & Validation',
                'icon'     => '🔄',
                'category' => 'Production',
                'description' => 'Validation hiérarchique des documents et tâches.',
                'submodules' => [
                    'workflow.validation' => ['label' => 'Validation à 2 niveaux',   'description' => ''],
                    'workflow.audit'      => ['label' => 'Audit trail complet',      'description' => ''],
                ],
            ],
            'rentabilite' => [
                'label'    => 'Rentabilité',
                'icon'     => '📊',
                'category' => 'Pilotage',
                'description' => 'Marges par client, par collaborateur, objectifs.',
                'is_premium' => true,
                'submodules' => [
                    'rentabilite.clients'      => ['label' => 'Rentabilité par client',      'description' => ''],
                    'rentabilite.collabs'      => ['label' => 'Rentabilité par collaborateur', 'description' => ''],
                    'rentabilite.objectifs'    => ['label' => 'Objectifs commerciaux',       'description' => ''],
                    'rentabilite.alertes'      => ['label' => 'Notifications & alertes',     'description' => ''],
                    'rentabilite.rapport_pdf'  => ['label' => 'Rapport PDF mensuel',         'description' => ''],
                ],
            ],
            'automatisation' => [
                'label'    => 'Automatisation',
                'icon'     => '⚡',
                'category' => 'Pilotage',
                'description' => 'Triggers et actions automatiques.',
                'is_premium' => true,
                'submodules' => [
                    'automatisation.triggers' => ['label' => 'Triggers',             'description' => ''],
                    'automatisation.actions'  => ['label' => 'Actions',              'description' => ''],
                ],
            ],
            'api' => [
                'label'    => 'API REST',
                'icon'     => '🔌',
                'category' => 'Technique',
                'description' => 'API REST + clés d\'accès.',
                'is_premium' => true,
                'submodules' => [
                    'api.keys'      => ['label' => 'Clés API',                       'description' => ''],
                    'api.webhooks'  => ['label' => 'Webhooks',                       'description' => ''],
                ],
            ],
            'exports' => [
                'label'    => 'Exports avancés',
                'icon'     => '📤',
                'category' => 'Technique',
                'description' => 'Exports CSV, Excel, Sage.',
                'submodules' => [
                    'exports.csv'   => ['label' => 'Export CSV',                     'description' => ''],
                    'exports.excel' => ['label' => 'Export Excel',                   'description' => ''],
                    'exports.sage'  => ['label' => 'Export comptable Sage',          'description' => '', 'is_premium' => true],
                ],
            ],
            'sauvegardes' => [
                'label'    => 'Sauvegardes',
                'icon'     => '💾',
                'category' => 'Technique',
                'description' => 'Sauvegardes manuelles et automatiques.',
                'submodules' => [
                    'sauvegardes.manuelle'  => ['label' => 'Sauvegarde manuelle',    'description' => ''],
                    'sauvegardes.auto'      => ['label' => 'Sauvegarde automatique', 'description' => '', 'is_premium' => true],
                    'sauvegardes.cloud'     => ['label' => 'Sauvegarde cloud',       'description' => '', 'is_premium' => true],
                ],
            ],
        ];
    }

    /**
     * Liste plate des slugs de tous les modules niveau 1.
     */
    public static function moduleSlugs(): array
    {
        return array_keys(self::all());
    }

    /**
     * Retourne les infos d'un module (ou null).
     */
    public static function getModule(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /**
     * Retourne les infos d'un sous-module (ex: 'facturation.devis') ou null.
     */
    public static function getSubmodule(string $key): ?array
    {
        if (!str_contains($key, '.')) return null;
        [$module, $sub] = explode('.', $key, 2);
        $cat = self::all();
        return $cat[$module]['submodules'][$key] ?? null;
    }

    /**
     * Toutes les clés (modules + sous-modules) à plat.
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::all() as $slug => $mod) {
            $keys[] = $slug;
            foreach ($mod['submodules'] ?? [] as $subKey => $sub) {
                $keys[] = $subKey;
            }
        }
        return $keys;
    }

    /**
     * Modules groupés par catégorie (pour l'UI).
     */
    public static function byCategory(): array
    {
        $by = [];
        foreach (self::all() as $slug => $mod) {
            $cat = $mod['category'] ?? 'Autre';
            $by[$cat] = $by[$cat] ?? [];
            $by[$cat][$slug] = $mod;
        }
        return $by;
    }

    /**
     * Quotas définis par défaut. Surchargeables via cabinets.quotas_override.
     */
    public static function quotaDefaults(): array
    {
        return [
            'max_users'             => ['label' => 'Utilisateurs',        'unit' => 'users',  'icon' => '👤'],
            'max_storage_mb'        => ['label' => 'Stockage',            'unit' => 'Mo',     'icon' => '💾'],
            'max_clients'           => ['label' => 'Clients actifs',      'unit' => 'clients','icon' => '🏢'],
            'max_invoices_month'    => ['label' => 'Factures / mois',     'unit' => 'fact.',  'icon' => '💰'],
            'max_emails_month'      => ['label' => 'Emails / mois',       'unit' => 'mails',  'icon' => '📧'],
            'max_ai_extractions'    => ['label' => 'Extractions IA / mois','unit' => 'extr.',  'icon' => '🤖'],
        ];
    }
}
