<?php

class StatistiquesController
{
    /**
     * Page principale avec onglets.
     * GET /statistiques?tab=performance|collaborateurs|missions|clients|objectifs
     */
    public function index(): void
    {
        if (!Auth::check()) redirect('/login');

        $cabinetId = currentCabinetId();
        if (!$cabinetId) {
            flash('error', 'Accessible depuis un cabinet uniquement.');
            redirect('/dashboard');
        }

        require_once APP_PATH . '/Helpers/StatsService.php';

        $year = (int)($_GET['year'] ?? date('Y'));
        $tab = input('tab', 'performance');
        if (!in_array($tab, ['performance', 'collaborateurs', 'missions', 'clients', 'objectifs'], true)) {
            $tab = 'performance';
        }

        // Données communes
        $perf = StatsService::performanceCabinet($cabinetId, $year);
        $caMensuel = StatsService::caMensuel($cabinetId, $year);

        // Données spécifiques onglet (pour éviter charger inutilement)
        $collaborateurs = [];
        $missions = ['top' => [], 'flop' => [], 'total' => 0];
        $topClients = [];
        $clientsEnPerte = [];
        $objectifs = [];
        $chargeRecent = [];

        if ($tab === 'collaborateurs') {
            $collaborateurs = StatsService::performanceCollaborateurs($cabinetId, $year);
            $chargeRecent = StatsService::chargeCollaborateursRecent($cabinetId);
        } elseif ($tab === 'missions') {
            $missions = StatsService::rentabiliteMissions($cabinetId, $year, 10);
        } elseif ($tab === 'clients') {
            $topClients = StatsService::topClients($cabinetId, $year, 10);
            $clientsEnPerte = StatsService::clientsEnPerte($cabinetId, 6, 10);
        } elseif ($tab === 'objectifs') {
            $objectifs = StatsService::objectifsAvecProgression($cabinetId, $year);
        }

        // Toujours charger les objectifs pour le top de page
        if (empty($objectifs)) {
            $objectifs = StatsService::objectifsAvecProgression($cabinetId, $year);
        }

        $pageTitle = 'Statistiques';
        $availableYears = range((int)date('Y'), (int)date('Y') - 4);

        ob_start();
        include APP_PATH . '/Views/statistiques/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Sauvegarder/modifier les objectifs (cabinet admin).
     * POST /statistiques/objectifs/save
     */
    public function saveObjectifs(): void
    {
        if (!Auth::check()) redirect('/login');

        if (!Auth::isCabinetAdmin() && !Auth::hasRole('admin')) {
            flash('error', 'Seul un administrateur de cabinet peut modifier les objectifs.');
            redirect('/statistiques?tab=objectifs');
        }

        Csrf::validate();

        $cabinetId = currentCabinetId();
        $year = (int)($_POST['year'] ?? date('Y'));
        $userId = Auth::id();

        $db = Database::getInstance();

        $types = ['ca_annuel', 'nouveaux_clients', 'missions', 'recouvrement', 'rentabilite_min'];
        $units = [
            'ca_annuel' => 'MAD', 'nouveaux_clients' => 'unite', 'missions' => 'unite',
            'recouvrement' => 'percent', 'rentabilite_min' => 'percent',
        ];

        foreach ($types as $type) {
            $value = (float)($_POST['target_' . $type] ?? 0);
            if ($value <= 0) continue;

            $description = trim($_POST['desc_' . $type] ?? '');

            // UPSERT
            $stmt = $db->prepare("
                INSERT INTO cabinet_objectives (cabinet_id, year, objective_type, target_value, unit, description, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    target_value = VALUES(target_value),
                    description = VALUES(description),
                    updated_at = NOW()
            ");
            $stmt->execute([$cabinetId, $year, $type, $value, $units[$type], $description, $userId]);
        }

        flash('success', 'Objectifs ' . $year . ' enregistrés.');
        redirect('/statistiques?tab=objectifs&year=' . $year);
    }

    /**
     * Export PDF complet du rapport stats.
     * GET /statistiques/export-pdf?year=2026
     */
    public function exportPdf(): void
    {
        if (!Auth::check()) redirect('/login');

        $cabinetId = currentCabinetId();
        $year = (int)($_GET['year'] ?? date('Y'));

        // Réutiliser le RapportAnnuelPdf existant
        require_once APP_PATH . '/Helpers/RapportAnnuelPdf.php';
        try {
            RapportAnnuelPdf::generate($cabinetId, $year, null, 'I');
        } catch (Exception $e) {
            flash('error', 'Erreur export : ' . $e->getMessage());
            redirect('/statistiques');
        }
    }
}
