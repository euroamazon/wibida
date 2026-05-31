<?php

class AnneeController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("SELECT y.*, (SELECT COUNT(*) FROM dossiers d WHERE d.year_id = y.id AND d.deleted_at IS NULL) as dossier_count FROM years y WHERE y.cabinet_id = ? ORDER BY y.start_date DESC");
        $stmt->execute([$cabinetId]);
        $years = $stmt->fetchAll();

        $pageTitle = 'Années / Exercices';
        ob_start();
        include APP_PATH . '/Views/annees/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $label = trim(input('label', ''));
        $startDate = trim(input('start_date', ''));
        $endDate = trim(input('end_date', ''));

        if (empty($label) || empty($startDate) || empty($endDate)) {
            flash('error', 'Tous les champs sont obligatoires.');
            redirect('/annees');
        }

        $db->prepare("INSERT INTO years (cabinet_id, label, start_date, end_date, is_active, is_closed) VALUES (?, ?, ?, ?, 0, 0)")
            ->execute([$cabinetId, $label, $startDate, $endDate]);

        Audit::log('year_created', 'year', $db->lastInsertId());
        flash('success', 'Année créée avec succès.');
        redirect('/annees');
    }

    public function activate(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('years', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/annees');
        }

        // Deactivate all years for this cabinet
        $db->prepare("UPDATE years SET is_active = 0 WHERE cabinet_id = ?")
            ->execute([$cabinetId]);

        // Activate selected year
        $db->prepare("UPDATE years SET is_active = 1 WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('year_activated', 'year', $id);
        flash('success', 'Année activée.');
        redirect('/annees');
    }

    public function close(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('years', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/annees');
        }

        $db->prepare("UPDATE years SET is_closed = 1, is_active = 0 WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('year_closed', 'year', $id);
        flash('success', 'Année clôturée.');
        redirect('/annees');
    }
}
