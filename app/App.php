<?php
/**
 * CabExpert Platform v4 - Application Router & Core
 */

class App
{
    private static ?App $instance = null;
    private array $config;
    private array $routes = [];

    public static function getInstance(): App
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->config = require CONFIG_PATH . '/app.php';
        $this->registerRoutes();
    }

    public function config(string $key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    private function registerRoutes(): void
    {
        // ---- AUTH ----
        $this->routes['GET']['/login'] = ['AuthController', 'loginPage'];
        $this->routes['POST']['/login'] = ['AuthController', 'login'];
        $this->routes['GET']['/logout'] = ['AuthController', 'logout'];
        $this->routes['GET']['/password/reset'] = ['AuthController', 'resetPasswordPage'];
        $this->routes['POST']['/password/reset'] = ['AuthController', 'resetPassword'];
        $this->routes['GET']['/password/new'] = ['AuthController', 'newPasswordPage'];
        $this->routes['POST']['/password/new'] = ['AuthController', 'newPassword'];

        // ---- PLATFORM / SUPER ADMIN ----
        $this->routes['GET']['/platform'] = ['PlatformController', 'index'];
        $this->routes['GET']['/platform/login'] = ['PlatformController', 'loginPage'];
        $this->routes['POST']['/platform/login'] = ['PlatformController', 'login'];
        $this->routes['GET']['/platform/logout'] = ['PlatformController', 'logout'];
        $this->routes['GET']['/platform/cabinets'] = ['PlatformController', 'cabinets'];
        $this->routes['POST']['/platform/cabinets/create'] = ['PlatformController', 'createCabinet'];
        $this->routes['POST']['/platform/cabinets/update'] = ['PlatformController', 'updateCabinet'];
        $this->routes['POST']['/platform/cabinets/suspend'] = ['PlatformController', 'suspendCabinet'];
        $this->routes['POST']['/platform/cabinets/activate'] = ['PlatformController', 'activateCabinet'];
        $this->routes['GET']['/platform/cabinets/access'] = ['PlatformController', 'accessCabinet'];
        $this->routes['GET']['/platform/cabinets/access-as'] = ['PlatformController', 'accessCabinetAs'];
        $this->routes['GET']['/platform/cabinets/utilisateurs']         = ['PlatformCabinetController', 'utilisateurs'];
        $this->routes['GET']['/platform/cabinets/exit-shadow'] = ['PlatformController', 'exitShadowMode'];
        // Alias accessible depuis n'importe quel sous-domaine cabinet
        $this->routes['GET']['/exit-shadow'] = ['PlatformController', 'exitShadowMode'];
        $this->routes['GET']['/platform/activity'] = ['PlatformController', 'activity'];
        $this->routes['GET']['/platform/plans'] = ['PlatformController', 'plans'];
        $this->routes['POST']['/platform/plans/store'] = ['PlatformController', 'storePlan'];
        $this->routes['POST']['/platform/plans/update'] = ['PlatformController', 'updatePlan'];
        $this->routes['POST']['/platform/plans/delete'] = ['PlatformController', 'deletePlan'];
        $this->routes['POST']['/platform/plans/duplicate'] = ['PlatformController', 'duplicatePlan'];
        $this->routes['POST']['/platform/plans/toggle-active'] = ['PlatformController', 'togglePlanActive'];
        $this->routes['POST']['/platform/plans/reorder'] = ['PlatformController', 'reorderPlans'];
        $this->routes['GET']['/platform/plans/export-pdf'] = ['PlatformController', 'exportComparisonPDF'];
        $this->routes['POST']['/platform/plans/assign'] = ['PlatformController', 'assignPlan'];
        // ---- Configuration IA (super-admin) ----
        $this->routes['GET']['/platform/ai-settings']       = ['PlatformController', 'aiSettings'];
        $this->routes['POST']['/platform/ai-settings/save'] = ['PlatformController', 'saveAiSettings'];
        $this->routes['POST']['/platform/ai-settings/test'] = ['PlatformController', 'testAiKey'];
        $this->routes['GET']['/platform/ai-usage']          = ['PlatformController', 'aiUsage'];
        $this->routes['GET']['/platform/ai-debug']          = ['PlatformController', 'aiDebug'];

        // ---- PARAMÈTRES PLATEFORME CENTRALISÉS (7 onglets) ----
        $this->routes['GET']['/platform/settings']                        = ['PlatformController', 'settings'];
        $this->routes['POST']['/platform/settings/branding']              = ['PlatformController', 'saveBranding'];
        $this->routes['POST']['/platform/settings/smtp']                  = ['PlatformController', 'saveSmtp'];
        $this->routes['POST']['/platform/settings/smtp-test']             = ['PlatformController', 'testSmtp'];
        $this->routes['POST']['/platform/settings/smtp-preset-infomaniak']= ['PlatformController', 'presetSmtpInfomaniak'];
        $this->routes['POST']['/platform/settings/notifications']         = ['PlatformController', 'saveNotifications'];
        $this->routes['POST']['/platform/settings/quotas']                = ['PlatformController', 'saveQuotas'];
        $this->routes['POST']['/platform/settings/pagination']            = ['PlatformController', 'savePagination'];
        $this->routes['POST']['/platform/settings/backups']               = ['PlatformController', 'saveBackups'];
        $this->routes['POST']['/platform/settings/run-backup']            = ['PlatformController', 'runBackup'];
        $this->routes['POST']['/platform/settings/run-global-backup']     = ['PlatformController', 'runGlobalBackup'];
        $this->routes['GET']['/platform/settings/download-global-backup'] = ['PlatformController', 'downloadGlobalBackup'];
        $this->routes['POST']['/platform/settings/verify-global-backup']  = ['PlatformController', 'verifyGlobalBackup'];
        $this->routes['POST']['/platform/settings/delete-global-backup']  = ['PlatformController', 'deleteGlobalBackup'];
        $this->routes['POST']['/platform/settings/restore-global']        = ['PlatformController', 'restoreGlobal'];
        $this->routes['POST']['/platform/settings/restore-cabinet']       = ['PlatformController', 'restoreCabinet'];
        $this->routes['GET']['/platform/settings/list-backups']           = ['PlatformController', 'listBackupsForRestore'];
        $this->routes['POST']['/platform/settings/run-full-backup']       = ['PlatformController', 'runFullBackup'];
        $this->routes['GET']['/platform/settings/download-full-backup']   = ['PlatformController', 'downloadFullBackup'];
        $this->routes['POST']['/platform/settings/restore-full']          = ['PlatformController', 'restoreFullBackup'];
        $this->routes['POST']['/platform/settings/cloud']                 = ['PlatformController', 'saveCloud'];
        $this->routes['POST']['/platform/settings/cloud-test']            = ['PlatformController', 'testCloud'];
        $this->routes['POST']['/platform/settings/cloud-upload-backup']   = ['PlatformController', 'uploadBackupToCloud'];
        $this->routes['GET']['/platform/settings/cloud-list']             = ['PlatformController', 'listCloudFiles'];
        $this->routes['POST']['/platform/settings/maintenance']           = ['PlatformController', 'saveMaintenance'];
        $this->routes['POST']['/platform/settings/security']              = ['PlatformController', 'saveSecurity'];
        $this->routes['GET']['/platform/settings/test']                   = ['PlatformController', 'settingsTest'];
        $this->routes['POST']['/platform/settings/test-action']           = ['PlatformController', 'settingsTestAction'];
        $this->routes['POST']['/platform/cabinets/extend-trial'] = ['PlatformController', 'extendTrial'];

        // ---- Espace super admin : fiche cabinet à onglets (Lot 1+) ----
        $this->routes['GET']['/platform/cabinets/show']                 = ['PlatformCabinetController', 'show'];
        $this->routes['GET']['/platform/cabinets/profile']              = ['PlatformCabinetController', 'profile'];
        $this->routes['POST']['/platform/cabinets/save-profile']        = ['PlatformCabinetController', 'saveProfile'];
        $this->routes['GET']['/platform/cabinets/modules']              = ['PlatformCabinetController', 'modules'];
        $this->routes['POST']['/platform/cabinets/modules/toggle']      = ['PlatformCabinetController', 'toggleModule'];
        $this->routes['POST']['/platform/cabinets/modules/reset-all']   = ['PlatformCabinetController', 'resetAllModules'];
        $this->routes['POST']['/platform/cabinets/modules/bulk']        = ['PlatformCabinetController', 'bulkToggleModules'];
        $this->routes['GET']['/platform/cabinets/modules/compare']      = ['PlatformCabinetController', 'compareModules'];
        $this->routes['GET']['/platform/cabinets/quotas']               = ['PlatformCabinetController', 'quotas'];
        $this->routes['POST']['/platform/cabinets/quotas/save']         = ['PlatformCabinetController', 'saveQuota'];
        $this->routes['POST']['/platform/cabinets/quotas/reset-all']    = ['PlatformCabinetController', 'resetAllQuotas'];
        $this->routes['POST']['/platform/cabinets/quotas/snapshot']     = ['PlatformCabinetController', 'takeSnapshot'];
        $this->routes['GET']['/platform/cabinets/abonnement']           = ['PlatformCabinetController', 'abonnement'];
        $this->routes['POST']['/platform/cabinets/abonnement/change-plan']  = ['PlatformCabinetController', 'changePlan'];
        $this->routes['POST']['/platform/cabinets/abonnement/extend']       = ['PlatformCabinetController', 'extendSubscription'];
        $this->routes['POST']['/platform/cabinets/abonnement/suspend']      = ['PlatformCabinetController', 'suspendSubscription'];
        $this->routes['POST']['/platform/cabinets/abonnement/reactivate']   = ['PlatformCabinetController', 'reactivateSubscription'];
        $this->routes['POST']['/platform/cabinets/abonnement/cancel']       = ['PlatformCabinetController', 'cancelSubscription'];
        $this->routes['POST']['/platform/cabinets/abonnement/mark-billed']  = ['PlatformCabinetController', 'markBilled'];
        $this->routes['GET']['/platform/cabinets/notifications']        = ['PlatformCabinetController', 'notifications'];
        $this->routes['POST']['/platform/cabinets/notifications/save']  = ['PlatformCabinetController', 'saveNotificationConfig'];
        $this->routes['POST']['/platform/cabinets/notifications/test']  = ['PlatformCabinetController', 'testNotification'];
        $this->routes['GET']['/platform/cabinets/activite']             = ['PlatformCabinetController', 'activite'];
        $this->routes['GET']['/platform/cabinets/sante']                = ['PlatformCabinetController', 'sante'];
        $this->routes['POST']['/platform/cabinets/sante/clear-cache']   = ['PlatformCabinetController', 'clearCache'];
        $this->routes['GET']['/platform/cabinets/debug']                = ['PlatformCabinetController', 'debug'];
        $this->routes['POST']['/platform/cabinets/renew'] = ['PlatformController', 'renewSubscription'];

        // ---- ERROR LOGGER (super-admin) ----
        $this->routes['GET']['/platform/errors']            = ['ErrorsController', 'index'];
        $this->routes['GET']['/platform/errors/show']       = ['ErrorsController', 'show'];
        $this->routes['POST']['/platform/errors/resolve']   = ['ErrorsController', 'resolve'];
        $this->routes['POST']['/platform/errors/bulk-seen'] = ['ErrorsController', 'bulkSeen'];
        $this->routes['POST']['/platform/errors/purge']     = ['ErrorsController', 'purge'];
        $this->routes['POST']['/platform/errors/settings']  = ['ErrorsController', 'saveSettings'];
        $this->routes['POST']['/platform/errors/test']      = ['ErrorsController', 'testError'];

        // ---- SMOKE TESTS (super-admin) ----
        $this->routes['GET']['/platform/smoke-tests']         = ['SmokeTestController', 'index'];
        $this->routes['POST']['/platform/smoke-tests/run']    = ['SmokeTestController', 'run'];
        $this->routes['GET']['/platform/smoke-tests/history'] = ['SmokeTestController', 'history'];
        // ---- SCÉNARIOS MÉTIER (super-admin) ----
        $this->routes['GET']['/platform/scenarios']          = ['BusinessScenarioController', 'index'];
        $this->routes['POST']['/platform/scenarios/run']     = ['BusinessScenarioController', 'run'];
        $this->routes['GET']['/platform/scenarios/history']  = ['BusinessScenarioController', 'history'];
        // Super admin — Tâches planifiées (cron jobs)
        $this->routes['GET']['/platform/cron']                = ['PlatformController', 'cron'];
        $this->routes['GET']['/platform/smoke-tests/export']  = ['SmokeTestController', 'export'];

        // ---- DASHBOARD ----
        $this->routes['GET']['/'] = ['DashboardController', 'index'];
        $this->routes['GET']['/dashboard'] = ['DashboardController', 'index'];
        // Dashboard Santé Cabinet (cabinet_admin uniquement)
        $this->routes['GET']['/dashboard-sante'] = ['DashboardSanteController', 'index'];
        $this->routes['GET']['/dashboard-sante/refresh'] = ['DashboardSanteController', 'refresh'];
        $this->routes['GET']['/mes-taches'] = ['DashboardController', 'mesTaches'];

        // ---- CLIENTS ----
        $this->routes['GET']['/clients']              = ['ClientController', 'index'];
        $this->routes['GET']['/clients/form']         = ['ClientController', 'form'];
        $this->routes['POST']['/clients/save']        = ['ClientController', 'save'];
        $this->routes['GET']['/clients/show']         = ['ClientController', 'show'];
        // Chantier 3 — Timeline client unifiée
        $this->routes['GET']['/clients/timeline-load-more']  = ['ClientController', 'timelineLoadMore'];
        $this->routes['GET']['/clients/timeline-export-pdf'] = ['ClientController', 'timelineExportPdf'];
        $this->routes['POST']['/clients/create-portal'] = ['ClientController', 'createPortalAccount'];
        $this->routes['POST']['/clients/delete']      = ['ClientController', 'delete'];

        // ---- DOSSIERS ----
        $this->routes['GET']['/dossiers'] = ['DossierController', 'index'];
        $this->routes['GET']['/dossiers/show'] = ['DossierController', 'show'];
        $this->routes['GET']['/dossiers/edit'] = ['DossierController', 'edit'];
        $this->routes['POST']['/dossiers/store'] = ['DossierController', 'store'];
        $this->routes['POST']['/dossiers/update'] = ['DossierController', 'update'];
        // Chantier 2 — Configuration fiscale par dossier
        $this->routes['POST']['/dossiers/update-config'] = ['DossierController', 'updateConfig'];
        $this->routes['POST']['/dossiers/delete'] = ['DossierController', 'delete'];
        $this->routes['GET']['/dossiers/export'] = ['DossierController', 'export'];

        // ---- MISSIONS ----
        $this->routes['GET']['/missions'] = ['MissionController', 'index'];
        $this->routes['GET']['/missions/show'] = ['MissionController', 'show'];
        $this->routes['POST']['/missions/store'] = ['MissionController', 'store'];
        $this->routes['POST']['/missions/update'] = ['MissionController', 'update'];
        $this->routes['POST']['/missions/delete'] = ['MissionController', 'delete'];

        // ---- TACHES ----
        $this->routes['GET']['/taches'] = ['TacheController', 'index'];
        $this->routes['GET']['/taches/show'] = ['TacheController', 'show'];
        $this->routes['POST']['/taches/store'] = ['TacheController', 'store'];
        $this->routes['POST']['/taches/update'] = ['TacheController', 'update'];
        $this->routes['POST']['/taches/delete'] = ['TacheController', 'delete'];
        $this->routes['POST']['/taches/update-status'] = ['TacheController', 'updateStatus'];
        $this->routes['POST']['/taches/add-expense'] = ['TacheController', 'addExpense'];

        // ---- SUIVI DES TRAVAUX ----
        $this->routes['GET']['/suivi'] = ['SuiviController', 'index'];
        $this->routes['POST']['/suivi/update'] = ['SuiviController', 'update'];

        // ---- AFFECTATION ----
        $this->routes['GET']['/affectation'] = ['AffectationController', 'index'];
        $this->routes['POST']['/affectation/store'] = ['AffectationController', 'store'];
        $this->routes['POST']['/affectation/delete'] = ['AffectationController', 'delete'];

        // ---- TIMESHEET ----
        $this->routes['GET']['/timesheet'] = ['TimesheetController', 'index'];
        $this->routes['POST']['/timesheet/store'] = ['TimesheetController', 'store'];
        $this->routes['POST']['/timesheet/update'] = ['TimesheetController', 'update'];
        $this->routes['POST']['/timesheet/delete'] = ['TimesheetController', 'delete'];
        $this->routes['POST']['/timesheet/timer-start'] = ['TimesheetController', 'timerStart'];
        $this->routes['POST']['/timesheet/timer-stop'] = ['TimesheetController', 'timerStop'];
        $this->routes['GET']['/timesheet/export'] = ['TimesheetController', 'export'];

        // ---- FACTURATION ----
        $this->routes['GET']['/facturation'] = ['FacturationController', 'index'];
        $this->routes['GET']['/facturation/factures'] = ['FacturationController', 'factures'];
        $this->routes['POST']['/facturation/factures/store'] = ['FacturationController', 'storeFacture'];
        $this->routes['POST']['/facturation/factures/update'] = ['FacturationController', 'updateFacture'];
        $this->routes['GET']['/facturation/factures/pdf'] = ['FacturationController', 'facturePdf'];
        $this->routes['GET']['/facturation/devis'] = ['FacturationController', 'devis'];
        $this->routes['POST']['/facturation/devis/store'] = ['FacturationController', 'storeDevis'];
        $this->routes['GET']['/facturation/devis/pdf'] = ['FacturationController', 'devisPdf'];
        $this->routes['GET']['/facturation/paiements'] = ['FacturationController', 'paiements'];
        $this->routes['POST']['/facturation/paiements/store'] = ['FacturationController', 'storePaiement'];
        $this->routes['GET']['/facturation/relances'] = ['FacturationController', 'relances'];
        $this->routes['POST']['/facturation/relances/store'] = ['FacturationController', 'storeRelance'];
        // Chantier 4 — Auto-relances factures
        $this->routes['GET']['/parametrage/auto-relances']                  = ['AutoReminderController', 'index'];
        $this->routes['POST']['/parametrage/auto-relances/save']            = ['AutoReminderController', 'save'];
        $this->routes['GET']['/parametrage/auto-relances/preview']          = ['AutoReminderController', 'preview'];
        // Chantier 8 — Rentabilité (Lot 1 : taux horaires)
        $this->routes['GET']['/parametrage/taux-horaires']                  = ['TauxHorairesController', 'index'];
        $this->routes['POST']['/parametrage/taux-horaires/save']            = ['TauxHorairesController', 'save'];
        // Chantier 8 — Rentabilité (Lot 2 : vue cabinet)
        $this->routes['GET']['/clients/rentabilite']                        = ['RentabiliteController', 'index'];
        $this->routes['GET']['/clients/rentabilite/export']                 = ['RentabiliteController', 'export'];
        // Chantier 9 — Rentabilité par collaborateur
        $this->routes['GET']['/collaborateurs/rentabilite']                 = ['CollabRentabiliteController', 'index'];
        $this->routes['GET']['/collaborateurs/rentabilite/export']          = ['CollabRentabiliteController', 'export'];
        // Chantier 9 — Lot 2 : objectifs commerciaux
        $this->routes['GET']['/clients/objectifs']                          = ['ObjectifsController', 'index'];
        $this->routes['POST']['/clients/objectifs/save']                    = ['ObjectifsController', 'save'];
        // Chantier 9 — Lot 3 : notifications rentabilité
        $this->routes['GET']['/parametrage/notifs-rentabilite']             = ['NotifsRentabiliteController', 'index'];
        $this->routes['POST']['/parametrage/notifs-rentabilite/save']       = ['NotifsRentabiliteController', 'save'];
        $this->routes['POST']['/parametrage/notifs-rentabilite/test']       = ['CronRentabiliteAlertsController', 'testNow'];
        // Chantier 9 — Lot 4 : rapports PDF rentabilité
        $this->routes['GET']['/rapports-rentabilite']                       = ['RapportRentabiliteController', 'index'];
        $this->routes['POST']['/rapports-rentabilite/generate']             = ['RapportRentabiliteController', 'generate'];
        $this->routes['GET']['/rapports-rentabilite/download']              = ['RapportRentabiliteController', 'download'];
        $this->routes['POST']['/rapports-rentabilite/send']                 = ['RapportRentabiliteController', 'send'];
        $this->routes['POST']['/rapports-rentabilite/delete']               = ['RapportRentabiliteController', 'delete'];
        $this->routes['GET']['/facturation/auto-relances-queue']            = ['AutoReminderController', 'queue'];
        $this->routes['POST']['/facturation/auto-relances-queue/send']      = ['AutoReminderController', 'sendOne'];
        $this->routes['POST']['/facturation/auto-relances-queue/send-all']  = ['AutoReminderController', 'sendAll'];
        // Lot 3 : stats + toggle client
        $this->routes['GET']['/facturation/auto-relances-stats']            = ['AutoReminderController', 'stats'];
        $this->routes['POST']['/clients/toggle-relances-disabled']          = ['AutoReminderController', 'toggleClientRelances'];
        $this->routes['GET']['/facturation/export'] = ['FacturationController', 'export'];

        // ---- VAGUE 1 : routes show / convert (réparation hotfix_tabs) ----
        $this->routes['GET']['/facturation/show']          = ['FacturationController', 'showFacture'];
        $this->routes['GET']['/facturation/show-quote']    = ['FacturationController', 'showQuote'];
        $this->routes['POST']['/facturation/convert-quote']= ['FacturationController', 'convertQuoteToInvoice'];

        // ---- HOTFIX : Routes Email (envoi facture/devis par email + preview AJAX) ----
        $this->routes['GET']['/email/preview']             = ['EmailController', 'preview'];
        $this->routes['POST']['/email/send-invoice']       = ['EmailController', 'sendInvoice'];
        $this->routes['POST']['/email/send-quote']         = ['EmailController', 'sendQuote'];
        $this->routes['POST']['/email/test-smtp']          = ['EmailController', 'testSmtp'];
        $this->routes['GET']['/track/open']                = ['EmailController', 'trackOpen'];
        $this->routes['GET']['/track/click']               = ['EmailController', 'trackClick'];

        // ---- HOTFIX : Routes Facturation orphelines (méthodes existantes mais pas routées) ----
        // Actions sur factures
        $this->routes['POST']['/facturation/factures/cancel']    = ['FacturationController', 'cancelFacture'];
        $this->routes['POST']['/facturation/factures/lock']      = ['FacturationController', 'lockFacture'];
        $this->routes['POST']['/facturation/factures/credit']    = ['FacturationController', 'createCredit'];
        // Conversion devis (alias de /facturation/convert-quote pour compat)
        $this->routes['POST']['/facturation/devis/convert']      = ['FacturationController', 'convertQuoteToInvoice'];
        // Récurrences (alias de /generate)
        $this->routes['POST']['/facturation/recurring/generate-now'] = ['RecurringInvoicesController', 'generateNow'];
        // Exports Sage (alias modernes)
        $this->routes['GET']['/facturation/export/sage']         = ['ExportSageController', 'downloadSage'];
        $this->routes['GET']['/facturation/export/livre-journal']= ['ExportSageController', 'downloadLivreJournal'];
        $this->routes['GET']['/facturation/export/tva']          = ['ExportSageController', 'tvaStats'];

        // ---- VAGUE 4 : Récurrences ----
        $this->routes['GET']['/facturation/recurring']             = ['RecurringInvoicesController', 'index'];
        $this->routes['GET']['/facturation/recurring/create']      = ['RecurringInvoicesController', 'create'];
        $this->routes['GET']['/facturation/recurring/edit']        = ['RecurringInvoicesController', 'edit'];
        $this->routes['POST']['/facturation/recurring/store']      = ['RecurringInvoicesController', 'store'];
        $this->routes['POST']['/facturation/recurring/toggle']     = ['RecurringInvoicesController', 'toggle'];
        $this->routes['POST']['/facturation/recurring/delete']     = ['RecurringInvoicesController', 'delete'];
        $this->routes['POST']['/facturation/recurring/generate']   = ['RecurringInvoicesController', 'generateNow'];
        $this->routes['GET']['/cron/recurring']                    = ['CronRecurringController', 'cron'];
        // Chantier 2 — Cron auto-génération des périodes mensuelles
        $this->routes['GET']['/cron/auto-periods']                 = ['CronAutoPeriodsController', 'cron'];
        $this->routes['GET']['/cron/auto-reminders']               = ['CronAutoRemindersController', 'cron'];
        $this->routes['GET']['/cron/ai-jobs']                      = ['CronAiJobsController', 'cron'];
        $this->routes['GET']['/cron/rentabilite-alerts']           = ['CronRentabiliteAlertsController', 'cron'];
        $this->routes['GET']['/cron/usage-snapshots']              = ['CronUsageSnapshotsController', 'run'];
        // Fiscal Lots 2 + 4 (1x par jour)
        $this->routes['GET']['/cron/tax-obligations-generate']     = ['CronTaxObligationsController', 'generate'];
        $this->routes['GET']['/cron/tax-obligations-mark-late']    = ['CronTaxObligationsController', 'markLate'];
        $this->routes['GET']['/cron/tax-notifications']            = ['CronTaxNotificationsController', 'dispatch'];

        // ---- VAGUE 4 : KPI & Pipeline ----
        $this->routes['GET']['/facturation/kpi']      = ['KpiController', 'index'];
        $this->routes['GET']['/facturation/pipeline'] = ['PipelineController', 'index'];

        // ---- API CASCADE ----
        $this->routes['GET']['/api/cascade']           = ['CascadeController', 'get'];
        $this->routes['GET']['/api/cascade/relations'] = ['CascadeController', 'relations'];

        // ---- EXPORT SAGE ----
        $this->routes['GET']['/facturation/export-sage']                = ['ExportSageController', 'index'];
        $this->routes['GET']['/facturation/export-sage/download']       = ['ExportSageController', 'downloadSage'];
        $this->routes['GET']['/facturation/export-sage/livre-journal']  = ['ExportSageController', 'downloadLivreJournal'];
        $this->routes['GET']['/facturation/export-sage/tva-stats']      = ['ExportSageController', 'tvaStats'];

        // ---- CALENDRIER FISCAL ----
        $this->routes['GET']['/calendrier'] = ['CalendrierController', 'index'];
        $this->routes['POST']['/calendrier/store'] = ['CalendrierController', 'store'];
        $this->routes['POST']['/calendrier/update'] = ['CalendrierController', 'update'];
        $this->routes['POST']['/calendrier/delete'] = ['CalendrierController', 'delete'];
        $this->routes['GET']['/calendrier/ical']        = ['CalendrierController', 'ical'];
        $this->routes['GET']['/calendrier/ical-url']    = ['CalendrierController', 'icalUrl'];

        // ---- GED ----
        $this->routes['GET']['/ged'] = ['GedController', 'index'];
        $this->routes['POST']['/ged/upload'] = ['GedController', 'upload'];
        $this->routes['GET']['/ged/download'] = ['GedController', 'download'];
        $this->routes['POST']['/ged/delete'] = ['GedController', 'delete'];
        $this->routes['GET']['/ged/preview'] = ['GedController', 'preview'];
        $this->routes['POST']['/ged/classify/confirm'] = ['GedController', 'confirmClassification'];
        $this->routes['POST']['/ged/classify/reclassify'] = ['GedController', 'reclassify'];
        $this->routes['POST']['/ged/batch'] = ['GedController', 'batchUpload'];
        $this->routes['GET']['/ged/batch/status'] = ['GedController', 'batchStatus'];
        $this->routes['POST']['/ged/extract'] = ['GedController', 'extractEntries'];
        $this->routes['POST']['/ged/create-piece'] = ['GedController', 'createPiece'];
        $this->routes['POST']['/ged/reconcile'] = ['GedController', 'reconcileView'];
        $this->routes['POST']['/ged/reconcile/confirm'] = ['GedController', 'reconcileConfirm'];
        $this->routes['GET']['/ged/armoires'] = ['GedController', 'armoires'];
        $this->routes['POST']['/ged/match-requests'] = ['GedController', 'matchRequests'];

        // ---- SIGNATURES ----
        $this->routes['GET']['/signatures'] = ['SignatureController', 'index'];
        $this->routes['POST']['/signatures/store'] = ['SignatureController', 'store'];
        $this->routes['POST']['/signatures/update'] = ['SignatureController', 'update'];

        // ---- NOTIFICATIONS ----
        $this->routes['GET']['/notifications'] = ['NotificationController', 'index'];
        $this->routes['POST']['/notifications/read'] = ['NotificationController', 'markRead'];
        $this->routes['POST']['/notifications/read-all'] = ['NotificationController', 'markAllRead'];
        $this->routes['GET']['/notifications/latest'] = ['NotificationController', 'latest'];
        $this->routes['GET']['/cron/notification-triggers'] = ['CronNotificationTriggersController', 'run'];
        $this->routes['GET']['/notifications/count'] = ['NotificationController', 'unreadCount'];

        // ---- PORTAIL CLIENT ----
        $this->routes['GET']['/portail'] = ['PortailController', 'index'];
        $this->routes['GET']['/portail/missions'] = ['PortailController', 'missions'];
        $this->routes['GET']['/portail/documents'] = ['PortailController', 'documents'];
        $this->routes['POST']['/portail/documents/upload'] = ['PortailController', 'upload'];
        $this->routes['GET']['/portail/messages'] = ['PortailController', 'messages'];
        $this->routes['GET']['/portail/messages/show']       = ['PortailController', 'messageShow'];
        $this->routes['GET']['/portail/messages/compose']    = ['PortailController', 'messageCompose'];
        $this->routes['POST']['/portail/messages/send'] = ['PortailController', 'sendMessage'];
        $this->routes['POST']['/portail/messages/archive']   = ['PortailController', 'messageArchive'];
        $this->routes['POST']['/portail/messages/unarchive'] = ['PortailController', 'messageUnarchive'];

        // ---- MESSAGES (côté cabinet) ----
        $this->routes['GET']['/messages']           = ['MessageController', 'inbox'];
        $this->routes['GET']['/messages/show']      = ['MessageController', 'show'];
        $this->routes['POST']['/messages/reply']    = ['MessageController', 'reply'];
        $this->routes['GET']['/messages/compose']   = ['MessageController', 'compose'];
        $this->routes['POST']['/messages/send']     = ['MessageController', 'send'];
        // ---- PORTAIL v2 : dépôt structuré par période ----
        $this->routes['GET']['/portail/depot']          = ['PortailController', 'depot'];
        $this->routes['POST']['/portail/request-upload']= ['PortailController', 'uploadForRequest'];
        $this->routes['GET']['/portail/historique']     = ['PortailController', 'historique'];
        // ---- PORTAIL v2 : GED client (voir, télécharger, supprimer ses fichiers) ----
        $this->routes['GET']['/portail/document/view']     = ['PortailController', 'documentView'];
        $this->routes['GET']['/portail/document/download'] = ['PortailController', 'documentDownload'];
        $this->routes['POST']['/portail/document/delete']  = ['PortailController', 'documentDelete'];
        $this->routes['GET']['/portail/request-files']     = ['PortailController', 'requestFiles'];
        // ---- PORTAIL v2 : saisie comptable avec IA ----
        $this->routes['GET']['/portail/saisie']            = ['SaisieController', 'index'];
        $this->routes['POST']['/portail/saisie/save']      = ['SaisieController', 'save'];
        $this->routes['POST']['/portail/saisie/extract']   = ['SaisieController', 'aiExtract'];
        // Chantier 7 — IA côté cabinet (Lot 2)
        $this->routes['GET']['/cabinet/ai']                  = ['CabinetAiController', 'index'];
        $this->routes['POST']['/cabinet/ai/extract']         = ['CabinetAiController', 'extract'];
        $this->routes['POST']['/cabinet/ai/extract-upload']  = ['CabinetAiController', 'extractUpload'];
        $this->routes['GET']['/cabinet/ai/quota-status']     = ['CabinetAiController', 'quotaStatus'];
        // Lot Async — queue de jobs
        $this->routes['GET']['/cabinet/ai/job-status']       = ['CabinetAiController', 'jobStatus'];
        $this->routes['GET']['/cabinet/ai/jobs']             = ['CabinetAiController', 'jobs'];
        $this->routes['POST']['/cabinet/ai/job-cancel']      = ['CabinetAiController', 'jobCancel'];
        $this->routes['GET']['/parametrage/ai-usage']        = ['CabinetAiController', 'usage'];
        $this->routes['POST']['/portail/saisie/submit']    = ['SaisieController', 'submit'];
        $this->routes['POST']['/portail/saisie/delete']    = ['SaisieController', 'deleteEntry'];

        // ---- CABINET : validation des saisies clients reçues ----
        $this->routes['GET']['/saisies-clients']                = ['SaisieCabinetController', 'index'];
        $this->routes['GET']['/saisies-clients/show']           = ['SaisieCabinetController', 'show'];
        $this->routes['POST']['/saisies-clients/validate']      = ['SaisieCabinetController', 'validate'];
        $this->routes['POST']['/saisies-clients/reject']        = ['SaisieCabinetController', 'reject'];
        $this->routes['POST']['/saisies-clients/update-line']   = ['SaisieCabinetController', 'updateLine'];
        $this->routes['POST']['/saisies-clients/delete-line']   = ['SaisieCabinetController', 'deleteLine'];
        $this->routes['POST']['/saisies-clients/merge']         = ['SaisieCabinetController', 'mergeToProduction'];

        // ---- PORTAIL ADMIN (côté cabinet) — NOUVEAU ----
        $this->routes['GET']['/portail-admin']             = ['PortailAdminController', 'index'];
        $this->routes['GET']['/portail-admin/config']      = ['PortailAdminController', 'config'];
        $this->routes['POST']['/portail-admin/config/save']= ['PortailAdminController', 'saveConfig'];
        $this->routes['GET']['/portail-admin/categories']  = ['PortailAdminController', 'categories'];
        $this->routes['POST']['/portail-admin/categories/add']    = ['PortailAdminController', 'addCategory'];
        $this->routes['POST']['/portail-admin/categories/toggle'] = ['PortailAdminController', 'toggleCategory'];

        // ---- CRM ----
        $this->routes['GET']['/crm'] = ['CrmController', 'index'];
        $this->routes['POST']['/crm/store'] = ['CrmController', 'store'];
        $this->routes['POST']['/crm/update'] = ['CrmController', 'update'];
        $this->routes['POST']['/crm/delete'] = ['CrmController', 'delete'];
        $this->routes['GET']['/crm/show']               = ['CrmController', 'show'];
        $this->routes['POST']['/crm/status']            = ['CrmController', 'changeStatus'];
        $this->routes['POST']['/crm/interaction/add']   = ['CrmController', 'addInteraction'];
        $this->routes['POST']['/crm/convert']           = ['CrmController', 'convert'];
        $this->routes['GET']['/crm/timeline']           = ['CrmController', 'timelineApi'];

        // ---- RH ----
        $this->routes['GET']['/rh'] = ['RhController', 'index'];
        $this->routes['POST']['/rh/store'] = ['RhController', 'store'];
        $this->routes['POST']['/rh/update'] = ['RhController', 'update'];
        $this->routes['GET']['/rh/conges'] = ['RhController', 'conges'];
        $this->routes['POST']['/rh/conges/store'] = ['RhController', 'storeConge'];
        $this->routes['POST']['/rh/conges/update'] = ['RhController', 'updateConge'];

        // ---- ACCUEIL ----
        // ---- 2FA Lot B : Email OTP fallback ----
        $this->routes['POST']['/2fa/enable-email']         = ['TwoFactorController', 'enableEmail'];
        $this->routes['POST']['/2fa/disable-email']        = ['TwoFactorController', 'disableEmail'];
        $this->routes['POST']['/2fa/request-email']        = ['TwoFactorController', 'requestEmail'];
        $this->routes['GET']['/2fa/email-verify']          = ['TwoFactorController', 'emailVerify'];
        $this->routes['POST']['/2fa/verify-email']         = ['TwoFactorController', 'verifyEmail'];

        // ---- 2FA Lot B : Politique cabinet ----
        $this->routes['GET']['/parametrage/security']         = ['ParametrageSecurityController', 'index'];
        $this->routes['POST']['/parametrage/security/policy'] = ['ParametrageSecurityController', 'savePolicy'];

        // ---- RBAC : Rôles & Permissions ----
        $this->routes['GET']['/parametrage/roles']                    = ['RolesController', 'index'];
        $this->routes['GET']['/parametrage/roles/edit']               = ['RolesController', 'edit'];
        $this->routes['POST']['/parametrage/roles/save-permissions'] = ['RolesController', 'savePermissions'];
        $this->routes['POST']['/parametrage/roles/store']             = ['RolesController', 'store'];
        $this->routes['POST']['/parametrage/roles/delete']            = ['RolesController', 'delete'];

        // ---- Audit Log Viewer ----
        $this->routes['GET']['/parametrage/audit']      = ['AuditViewerController', 'index'];
        $this->routes['GET']['/parametrage/audit/show'] = ['AuditViewerController', 'show'];

        // ---- 2FA Lot B : Reset super-admin ----
        $this->routes['POST']['/platform/2fa/admin-reset']    = ['TwoFactorController', 'adminReset'];

        // ---- 2FA (double authentification) ----
        $this->routes['GET']['/2fa/setup']                = ['TwoFactorController', 'setup'];
        $this->routes['POST']['/2fa/enable']              = ['TwoFactorController', 'enable'];
        $this->routes['POST']['/2fa/disable']             = ['TwoFactorController', 'disable'];
        $this->routes['GET']['/2fa/challenge']            = ['TwoFactorController', 'challenge'];
        $this->routes['POST']['/2fa/verify']              = ['TwoFactorController', 'verify'];
        $this->routes['GET']['/2fa/backup-codes']         = ['TwoFactorController', 'showBackupCodes'];
        $this->routes['POST']['/2fa/regenerate-codes']    = ['TwoFactorController', 'regenerateBackupCodes'];

        // ---- PROFILE (page utilisateur) ----
        $this->routes['GET']['/profile']                 = ['ProfileController', 'show'];
        $this->routes['POST']['/profile/save']           = ['ProfileController', 'save'];
        $this->routes['POST']['/profile/password']       = ['ProfileController', 'password'];
        $this->routes['POST']['/profile/avatar']         = ['ProfileController', 'avatar'];
        $this->routes['POST']['/profile/avatar-delete']  = ['ProfileController', 'avatarDelete'];
        $this->routes['POST']['/profile/preferences']    = ['ProfileController', 'preferences'];

        $this->routes['GET']['/accueil'] = ['AccueilController', 'index'];
        $this->routes['POST']['/accueil/visitors/store'] = ['AccueilController', 'storeVisitor'];
        $this->routes['POST']['/accueil/appointments/store'] = ['AccueilController', 'storeAppointment'];
        $this->routes['POST']['/accueil/calls/store'] = ['AccueilController', 'storeCall'];
        $this->routes['POST']['/accueil/mail/store'] = ['AccueilController', 'storeMail'];

        // ---- SECRETAIRE ----
        $this->routes['GET']['/secretaire'] = ['SecretaireController', 'index'];

        // ---- PIECES COMPTABLES ----
        $this->routes['GET']['/pieces'] = ['PiecesController', 'index'];
        $this->routes['POST']['/pieces/store'] = ['PiecesController', 'store'];
        $this->routes['POST']['/pieces/update'] = ['PiecesController', 'update'];

        // ---- DEMANDE PIECES ----
        $this->routes['GET']['/demande-pieces']           = ['DemandePiecesController', 'index'];
        $this->routes['POST']['/demande-pieces/validate'] = ['DemandePiecesController', 'validate'];
        $this->routes['POST']['/demande-pieces/reject']   = ['DemandePiecesController', 'reject'];
        $this->routes['POST']['/demande-pieces/skip']     = ['DemandePiecesController', 'skip'];

        // ---- PRODUCTION (saisie collaborateur) ----
        $this->routes['GET']['/production']              = ['ProductionController', 'index'];
        $this->routes['GET']['/production/show']         = ['ProductionController', 'show'];
        $this->routes['POST']['/production/start']       = ['ProductionController', 'startSession'];
        $this->routes['POST']['/production/start-session'] = ['ProductionController', 'startSession'];
        // Lot 2 — Facturation depuis production
        $this->routes['GET']['/production/invoice-form']  = ['ProductionController', 'invoicePeriodForm'];
        $this->routes['POST']['/production/invoice-create'] = ['ProductionController', 'invoicePeriodCreate'];
        // Chantier 2 — Auto-génération des périodes mensuelles
        $this->routes['GET']['/production/auto-generate']         = ['ProductionController', 'autoGeneratePreview'];
        $this->routes['POST']['/production/auto-generate-execute']= ['ProductionController', 'autoGenerateExecute'];
        $this->routes['POST']['/production/status']      = ['ProductionController', 'updateStatus'];
        $this->routes['POST']['/production/api/save']    = ['ProductionController', 'apiSave'];
        $this->routes['GET']['/production/api/summary']  = ['ProductionController', 'apiSummary'];
        // Exports
        $this->routes['GET']['/production/export/xlsx'] = ['ProductionController', 'exportXlsx'];
        $this->routes['GET']['/production/export/csv']  = ['ProductionController', 'exportCsv'];
        $this->routes['GET']['/production/export/pdf']  = ['ProductionController', 'exportPdf'];

        // ---- PARAMETRES TAUX TVA ----
        $this->routes['GET']['/parametres/taux-tva']           = ['TaxRateController', 'index'];
        $this->routes['POST']['/parametres/taux-tva/store']    = ['TaxRateController', 'store'];
        $this->routes['POST']['/parametres/taux-tva/update']   = ['TaxRateController', 'update'];
        $this->routes['POST']['/parametres/taux-tva/delete']   = ['TaxRateController', 'delete'];

        // ---- WORKFLOW ----
        $this->routes['GET']['/workflow'] = ['WorkflowController', 'index'];
        $this->routes['POST']['/workflow/store'] = ['WorkflowController', 'store'];
        $this->routes['POST']['/workflow/approve'] = ['WorkflowController', 'approve'];
        $this->routes['POST']['/workflow/reject'] = ['WorkflowController', 'reject'];

        // ---- RENTABILITE (legacy /rentabilite supprimé au profit de /clients/rentabilite, /collaborateurs/rentabilite, /clients/objectifs, /rapports-rentabilite) ----

        // ---- PARAMETRAGE ----
        $this->routes['GET']['/parametrage'] = ['ParametrageController', 'index'];
        $this->routes['GET']['/parametrage/users'] = ['ParametrageController', 'users'];
        $this->routes['POST']['/parametrage/users/store'] = ['ParametrageController', 'storeUser'];
        $this->routes['POST']['/parametrage/users/update'] = ['ParametrageController', 'updateUser'];
        $this->routes['POST']['/parametrage/users/delete'] = ['ParametrageController', 'deleteUser'];
        $this->routes['GET']['/parametrage/natures'] = ['ParametrageController', 'natures'];
        $this->routes['POST']['/parametrage/natures/store'] = ['ParametrageController', 'storeNature'];
        $this->routes['POST']['/parametrage/natures/update'] = ['ParametrageController', 'updateNature'];
        $this->routes['GET']['/parametrage/task-types'] = ['ParametrageController', 'taskTypes'];
        $this->routes['POST']['/parametrage/task-types/store'] = ['ParametrageController', 'storeTaskType'];
        $this->routes['POST']['/parametrage/task-types/update'] = ['ParametrageController', 'updateTaskType'];
        $this->routes['GET']['/parametrage/email-templates']        = ['ParametrageController', 'emailTemplates'];
        $this->routes['POST']['/parametrage/email-templates/save']  = ['ParametrageController', 'saveEmailTemplate'];
        $this->routes['GET']['/parametrage/templates']                = ['PdfTemplatesController', 'index'];
        $this->routes['POST']['/parametrage/templates/choose']         = ['PdfTemplatesController', 'choose'];
        $this->routes['GET']['/parametrage/templates/preview']         = ['PdfTemplatesController', 'preview'];
        $this->routes['POST']['/parametrage/templates/clone']          = ['PdfTemplatesController', 'clone_'];
        $this->routes['GET']['/parametrage/templates/edit']            = ['PdfTemplatesController', 'edit'];
        $this->routes['POST']['/parametrage/templates/update']         = ['PdfTemplatesController', 'update'];
        $this->routes['POST']['/parametrage/templates/delete']         = ['PdfTemplatesController', 'delete'];
        $this->routes['POST']['/parametrage/templates/upload-logo']    = ['PdfTemplatesController', 'uploadLogo'];
        $this->routes['POST']['/parametrage/templates/remove-logo']    = ['PdfTemplatesController', 'removeLogo'];

        // ---- Email Templates ----
        $this->routes['POST']['/parametrage/email-templates/reset'] = ['ParametrageController', 'resetEmailTemplate'];
        // Templates Facture / Devis (Lot 1 — galerie + sélection)

        $this->routes['GET']['/parametrage/settings'] = ['ParametrageController', 'settings'];
        $this->routes['POST']['/parametrage/settings/save'] = ['ParametrageController', 'saveSettings'];

        // ---- PERMISSIONS DASHBOARD ----
        $this->routes['GET']['/parametrage/dashboard-permissions'] = ['DashboardPermissionsController', 'index'];
        $this->routes['POST']['/parametrage/dashboard-permissions/save'] = ['DashboardPermissionsController', 'save'];
        $this->routes['POST']['/parametrage/dashboard-permissions/reset'] = ['DashboardPermissionsController', 'reset'];

        // ---- WORKFLOW OBLIGATIONS FISCALES (Lot 1) ----
        $this->routes['GET']['/fiscal']                       = ['FiscalController', 'dashboard'];
        $this->routes['GET']['/fiscal/catalog']               = ['FiscalController', 'catalog'];
        $this->routes['GET']['/fiscal/clients']               = ['FiscalController', 'clients'];
        $this->routes['GET']['/fiscal/client']                = ['FiscalController', 'clientDetail'];
        $this->routes['POST']['/fiscal/client/assign']        = ['FiscalController', 'assignObligation'];
        $this->routes['POST']['/fiscal/client/unassign']      = ['FiscalController', 'unassignObligation'];
        $this->routes['POST']['/fiscal/client/bulk-assign']   = ['FiscalController', 'bulkAssign'];

        // ---- WORKFLOW OBLIGATIONS FISCALES (Lot 3 — Vues opérationnelles) ----
        $this->routes['GET']['/fiscal/calendar']              = ['FiscalController', 'calendar'];
        $this->routes['GET']['/fiscal/list']                  = ['FiscalController', 'listInstances'];
        $this->routes['POST']['/fiscal/instance/done']        = ['FiscalController', 'markDone'];
        $this->routes['POST']['/fiscal/instance/status']      = ['FiscalController', 'changeStatus'];
        $this->routes['POST']['/fiscal/instance/postpone']    = ['FiscalController', 'postpone'];
        $this->routes['POST']['/fiscal/instance/bulk-status'] = ['FiscalController', 'bulkChangeStatus'];
        $this->routes['POST']['/fiscal/instance/bulk-assign'] = ['FiscalController', 'bulkAssignCollaborator'];

        // ---- WORKFLOW OBLIGATIONS FISCALES (Lot 4 — Reporting) ----
        $this->routes['GET']['/fiscal/reports']               = ['FiscalController', 'reports'];
        $this->routes['GET']['/fiscal/reports/export']        = ['FiscalController', 'exportExcel'];

        // ---- ANNEES ----
        $this->routes['GET']['/annees'] = ['AnneeController', 'index'];
        $this->routes['POST']['/annees/store'] = ['AnneeController', 'store'];
        $this->routes['POST']['/annees/activate'] = ['AnneeController', 'activate'];
        $this->routes['POST']['/annees/close'] = ['AnneeController', 'close'];

        // ---- AGENCES ----
        $this->routes['GET']['/agences'] = ['AgenceController', 'index'];
        $this->routes['POST']['/agences/store'] = ['AgenceController', 'store'];
        $this->routes['POST']['/agences/update'] = ['AgenceController', 'update'];

        // ---- EXPORTS AVANCÉS (PDF moderne, relevé, XLSX multi-feuilles, TVA, bilan) ----
        $this->routes['GET']['/exports/invoice-modern']     = ['ExportController', 'invoiceModern'];
        $this->routes['GET']['/exports/client-statement']   = ['ExportController', 'clientStatement'];
        $this->routes['GET']['/exports/xlsx-full']          = ['ExportController', 'xlsxFull'];
        $this->routes['GET']['/exports/tva-declaration']    = ['ExportController', 'tvaDeclaration'];
        $this->routes['GET']['/exports/rapport-annuel']     = ['ExportController', 'rapportAnnuel'];
        // Rétrocompat : /exports/advanced → /exports?tab=avance
        $this->routes['GET']['/exports/advanced']           = ['ExportController', 'redirectToAdvanced'];

        // ---- STATISTIQUES ----
        $this->routes['GET']['/statistiques']                  = ['StatistiquesController', 'index'];
        $this->routes['POST']['/statistiques/objectifs/save'] = ['StatistiquesController', 'saveObjectifs'];
        $this->routes['GET']['/statistiques/export-pdf']      = ['StatistiquesController', 'exportPdf'];

        // ---- EXPORTS ----
        $this->routes['GET']['/exports'] = ['ExportController', 'index'];
        $this->routes['GET']['/exports/download'] = ['ExportController', 'download'];
        $this->routes['POST']['/exports/download'] = ['ExportController', 'download'];

        // ---- SAUVEGARDES ----
        $this->routes['GET']['/sauvegardes'] = ['SauvegardeController', 'index'];
        $this->routes['POST']['/sauvegardes/create'] = ['SauvegardeController', 'create'];
        $this->routes['GET']['/sauvegardes/download'] = ['SauvegardeController', 'download'];
        $this->routes['POST']['/sauvegardes/delete'] = ['SauvegardeController', 'delete'];
        $this->routes['POST']['/sauvegardes/settings'] = ['SauvegardeController', 'settings'];

        // ---- AUTOMATISATION ----
        // ---- ANCIENNES ROUTES AUTOMATISATION (désactivées, redirection vers /rappels) ----
        // Les 3 anciennes routes sont gardées mais redirigent toutes vers le nouveau module
        $this->routes['GET']['/automatisation'] = ['RappelsController', 'redirectFromOld'];
        $this->routes['POST']['/automatisation/store'] = ['RappelsController', 'redirectFromOld'];
        $this->routes['POST']['/automatisation/toggle'] = ['RappelsController', 'redirectFromOld'];

        // ---- RAPPELS AUTOMATIQUES (remplace Automatisation) ----
        $this->routes['GET']['/rappels'] = ['RappelsController', 'index'];
        $this->routes['POST']['/rappels/save'] = ['RappelsController', 'save'];
        $this->routes['POST']['/rappels/run-now'] = ['RappelsController', 'runNow'];
        // ---- CRON (accès public avec clé) ----
        $this->routes['GET']['/cron/rappels'] = ['RappelsController', 'cron'];
        $this->routes['GET']['/cron/sauvegardes'] = ['SauvegardeController', 'cron'];

        // ---- API MANAGEMENT ----
        $this->routes['GET']['/api-management'] = ['ApiManagementController', 'index'];
        $this->routes['POST']['/api-management/keys/store'] = ['ApiManagementController', 'storeKey'];
        $this->routes['POST']['/api-management/keys/revoke'] = ['ApiManagementController', 'revokeKey'];
        $this->routes['GET']['/api-management/logs'] = ['ApiManagementController', 'logs'];

        // ---- REST API ----
        $this->routes['GET']['/api/v1/dossiers'] = ['ApiController', 'getDossiers'];
        $this->routes['GET']['/api/v1/missions'] = ['ApiController', 'getMissions'];
        $this->routes['GET']['/api/v1/taches'] = ['ApiController', 'getTaches'];
        $this->routes['GET']['/api/v1/factures'] = ['ApiController', 'getFactures'];
        $this->routes['GET']['/api/v1/documents'] = ['ApiController', 'getDocuments'];
        $this->routes['GET']['/api/v1/timesheet'] = ['ApiController', 'getTimesheet'];
        $this->routes['GET']['/api/v1/notifications'] = ['ApiController', 'getNotifications'];
        $this->routes['POST']['/api/v1/dossiers'] = ['ApiController', 'createDossier'];
        $this->routes['POST']['/api/v1/missions'] = ['ApiController', 'createMission'];
        $this->routes['POST']['/api/v1/taches'] = ['ApiController', 'createTache'];

        // ---- SEARCH ----
        $this->routes['GET']['/search'] = ['SearchController', 'index'];
        $this->routes['GET']['/search/autocomplete'] = ['SearchController', 'autocomplete'];
    }

    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = $_GET['route'] ?? trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
        $uri = '/' . $uri;
        if ($uri === '//') $uri = '/';

        // Détecter le cabinet via le sous-domaine
        $detectedSlug = Tenant::detectSlug();
        $onCabinetSubdomain = ($detectedSlug !== null);

        // ---- 2FA MANDATORY CHECK (Lot B - politique cabinet) ----
        // Si la politique du cabinet impose la 2FA, forcer le user à l'activer.
        $is2faPath_b = str_starts_with($uri, '/2fa/');
        $isLogoutPath_b = in_array($uri, ['/logout', '/platform/logout'], true);
        $isAssetPath_b = preg_match('#\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf)$#i', $uri);
        $inShadowMode_b = !empty($_SESSION['shadow_mode']);
        if (!empty($_SESSION['user']) && !$is2faPath_b && !$isLogoutPath_b && !$isAssetPath_b && !$inShadowMode_b) {
            if (class_exists('TwoFactorPolicy') && TwoFactorPolicy::isMandatory($_SESSION['user'])) {
                $_SESSION['2fa_must_setup'] = true;
                if ($uri !== '/2fa/setup' && $uri !== '/2fa/enable') {
                    header('Location: /2fa/setup');
                    exit;
                }
            }
        }

        // ---- 2FA GLOBAL CHECK ----
        // Si l'utilisateur a la 2FA active mais n'a pas validé son challenge,
        // le rediriger vers /2fa/challenge AVANT tout dispatch.
        $is2faPath = str_starts_with($uri, '/2fa/');
        $isLoginPath = in_array($uri, ['/login', '/logout', '/platform/login', '/platform/logout', '/reset-password'], true)
                      || str_starts_with($uri, '/reset-password/')
                      || str_starts_with($uri, '/cron/');
        $isAssetPath = preg_match('#\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf)$#i', $uri);
        $userHas2fa = !empty($_SESSION['user']['two_factor_enabled'])
                   && !empty($_SESSION['user']['two_factor_secret']);
        $is2faVerified = !empty($_SESSION['2fa_verified']);
        $inShadowMode = !empty($_SESSION['shadow_mode']);
        if (!empty($_SESSION['user']) && $userHas2fa && !$is2faVerified && !$is2faPath && !$isLoginPath && !$isAssetPath && !$inShadowMode) {
            $_SESSION['2fa_redirect_after'] = $uri;
            header('Location: /2fa/challenge');
            exit;
        }

                // API routes use token auth
        if (str_starts_with($uri, '/api/v1/')) {
            $this->handleApiRoute($method, $uri);
            return;
        }

        // ====================================================================
        // MODE MAINTENANCE (configuré dans /platform/settings tab Maintenance)
        // Bloque l'accès à tous SAUF :
        //   - super_admins (qui peuvent désactiver le mode)
        //   - routes /platform/login* (pour pouvoir se connecter en super_admin)
        //   - routes /cron/* (jobs serveur)
        //   - assets statiques (CSS, JS, images)
        // ====================================================================
        if (class_exists('PlatformSettings') && PlatformSettings::isMaintenanceMode()) {
            $allowedDuringMaintenance = false;

            // Toujours autoriser les routes platform/login (sinon plus moyen de désactiver)
            if (str_starts_with($uri, '/platform/login') || str_starts_with($uri, '/platform/logout')) {
                $allowedDuringMaintenance = true;
            }
            // Cron toujours autorisé
            elseif (str_starts_with($uri, '/cron/')) {
                $allowedDuringMaintenance = true;
            }
            // Vérifier si l'utilisateur connecté est super admin
            else {
                $sessionUser = $_SESSION['user'] ?? null;
                if (!empty($sessionUser['is_super_admin'])) {
                    $allowedDuringMaintenance = true;
                }
            }

            if (!$allowedDuringMaintenance) {
                http_response_code(503);
                $msg = PlatformSettings::get('maintenance_message', 'Maintenance en cours. Merci de revenir dans quelques minutes.');
                $appName = PlatformSettings::appName();
                echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Maintenance - ' . htmlspecialchars($appName) . '</title>';
                echo '<style>body{font-family:Arial,sans-serif;background:linear-gradient(135deg,#1a2d4a,#2c4a72);color:#fff;margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}.box{background:rgba(255,255,255,.1);backdrop-filter:blur(10px);border-radius:14px;padding:50px 40px;max-width:600px;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,.3)}.box h1{margin:0 0 20px 0;font-size:2.5rem;color:#fff}.box p{font-size:1.1rem;line-height:1.6;color:rgba(255,255,255,.92)}.box .icon{font-size:4rem;margin-bottom:20px}.box a{color:#d4af37;text-decoration:none}</style>';
                echo '</head><body><div class="box"><div class="icon">🚧</div><h1>Maintenance</h1><p>' . htmlspecialchars($msg) . '</p><p style="font-size:.9rem;margin-top:30px;color:rgba(255,255,255,.7);">— ' . htmlspecialchars($appName) . '</p></div></body></html>';
                return;
            }
        }

        // Platform routes (super admin) : UNIQUEMENT accessibles depuis le domaine principal,
        // jamais depuis un sous-domaine cabinet (sécurité)
        if (str_starts_with($uri, '/platform')) {
            if ($onCabinetSubdomain) {
                // Rediriger vers le domaine principal pour l'accès super admin
                header('Location: ' . Tenant::mainUrl() . $uri);
                exit;
            }
            $this->handleRoute($method, $uri, 'platform');
            return;
        }

        // Sur le domaine principal SANS sous-domaine :
        //  - si URL = /login ou / → rediriger vers /platform/login
        //  - les routes /cron/* sont autorisées (exécution serveur)
        //  - le reste est inaccessible
        if (!$onCabinetSubdomain) {
            if (in_array($uri, ['/login', '/'])) {
                header('Location: /platform/login');
                exit;
            }
            // Autoriser les routes cron sur le domaine principal
            if (str_starts_with($uri, '/cron/')) {
                $this->handleRoute($method, $uri, 'cron');
                return;
            }
            // Le domaine principal n'expose que les routes /platform/*
            $this->notFound();
            return;
        }

        // ---- À partir d'ici, on est sur un sous-domaine cabinet ----

        // Vérifier que le cabinet existe réellement en base
        $cabinet = Tenant::resolveCabinet();
        if (!$cabinet) {
            $this->renderUnknownCabinet($detectedSlug);
            return;
        }

        // Public routes (no auth required)
        $publicRoutes = ['/login', '/password/reset', '/password/new'];
        if (in_array($uri, $publicRoutes)) {
            $this->handleRoute($method, $uri, 'public');
            return;
        }

        // All other routes require tenant auth
        $this->handleRoute($method, $uri, 'tenant');
    }

    private function renderUnknownCabinet(?string $slug): void
    {
        http_response_code(404);
        $pageTitle = 'Cabinet inconnu';
        ob_start();
        ?>
        <!DOCTYPE html>
        <html lang="fr"><head><meta charset="UTF-8"><title>Cabinet inconnu</title>
        <link rel="stylesheet" href="/css/style.css"></head>
        <body>
        <div class="platform-login-wrap">
            <div class="platform-lcard" style="max-width:500px;text-align:center;">
                <div style="font-size:4rem;">❓</div>
                <h2>Cabinet introuvable</h2>
                <p class="text-muted">Aucun cabinet n'est associé au sous-domaine <strong><?= htmlspecialchars((string)$slug) ?></strong>.</p>
                <p style="margin-top:20px;font-size:.9rem;">
                    <a href="<?= htmlspecialchars(Tenant::mainUrl()) ?>">Retour au site principal</a>
                </p>
            </div>
        </div>
        </body></html>
        <?php
        echo ob_get_clean();
    }

    private function handleRoute(string $method, string $uri, string $context): void
    {
        if (!isset($this->routes[$method][$uri])) {
            $this->notFound();
            return;
        }

        [$controllerName, $action] = $this->routes[$method][$uri];

        // Auth checks
        if ($context === 'tenant') {
            if (!Auth::check()) {
                header('Location: /login');
                exit;
            }
            // Tenant isolation
            Tenant::enforce();

            // Vérifier automatiquement l'expiration de l'abonnement / période d'essai
            CabinetPlan::autoExpireCheck();

            // Bloquer l'accès si abonnement expiré (sauf super admin et pages autorisées)
            $user = currentUser();
            if (empty($user['is_super_admin']) && CabinetPlan::isExpired()) {
                $allowedWhenExpired = ['/logout', '/notifications', '/notifications/count', '/notifications/latest'];
                if (!in_array($uri, $allowedWhenExpired)) {
                    $this->renderExpiredPage();
                    return;
                }
            }

            // Bloquer l'accès si la feature n'est pas activée dans le plan
            if (empty($user['is_super_admin']) && !CabinetPlan::isUrlAllowed($uri)) {
                $this->renderFeatureDisabledPage($uri);
                return;
            }
        } elseif ($context === 'platform' && !in_array($uri, ['/platform/login'])) {
            if (!Auth::isSuperAdmin()) {
                header('Location: /platform/login');
                exit;
            }
        }

        // CSRF check for POST
        if ($method === 'POST' && $context !== 'public') {
            Csrf::validate();
        }

        $controller = new $controllerName();
        $controller->$action();
    }

    private function renderExpiredPage(): void
    {
        http_response_code(402); // Payment Required
        $pageTitle = 'Abonnement expiré';
        $currentUri = $_SERVER['REQUEST_URI'] ?? '/';
        ob_start();
        include APP_PATH . '/Views/errors/expired.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    private function renderFeatureDisabledPage(string $uri): void
    {
        http_response_code(403);
        $pageTitle = 'Module non disponible';
        $currentUri = $uri;
        ob_start();
        include APP_PATH . '/Views/errors/feature_disabled.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    private function handleApiRoute(string $method, string $uri): void
    {
        if (!isset($this->routes[$method][$uri])) {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
            return;
        }

        // API token authentication
        $token = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['HTTP_X_API_KEY'] ?? '';
        $token = str_replace('Bearer ', '', $token);

        if (empty($token)) {
            http_response_code(401);
            echo json_encode(['error' => 'API key required']);
            return;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT ak.*, c.status as cabinet_status FROM api_keys ak JOIN cabinets c ON ak.cabinet_id = c.id WHERE ak.api_key = ? AND ak.is_active = 1 AND (ak.expires_at IS NULL OR ak.expires_at > NOW())");
        $stmt->execute([$token]);
        $apiKey = $stmt->fetch();

        if (!$apiKey || $apiKey['cabinet_status'] !== 'active') {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid or expired API key']);
            return;
        }

        // Set tenant context for API
        $_SESSION['api_cabinet_id'] = $apiKey['cabinet_id'];
        $_SESSION['api_key_id'] = $apiKey['id'];

        // Vérifier que la feature 'api' est activée dans le plan du cabinet
        if (!CabinetPlan::hasFeature('api')) {
            http_response_code(403);
            echo json_encode(['error' => 'API module is not included in your current plan']);
            return;
        }

        // Update last used
        $db->prepare("UPDATE api_keys SET last_used_at = NOW() WHERE id = ?")->execute([$apiKey['id']]);

        $startTime = microtime(true);

        [$controllerName, $action] = $this->routes[$method][$uri];
        $controller = new $controllerName();

        ob_start();
        $controller->$action();
        $output = ob_get_clean();

        // Log API call
        $duration = (int)((microtime(true) - $startTime) * 1000);
        $db->prepare("INSERT INTO api_logs (cabinet_id, api_key_id, method, endpoint, status_code, ip_address, duration_ms, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())")
            ->execute([$apiKey['cabinet_id'], $apiKey['id'], $method, $uri, http_response_code(), $_SERVER['REMOTE_ADDR'] ?? '', $duration]);

        echo $output;
    }

    private function notFound(): void
    {
        http_response_code(404);
        include APP_PATH . '/Views/errors/404.php';
    }
}
