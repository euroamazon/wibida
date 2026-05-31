<?php

class AutomatisationController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("SELECT * FROM automation_templates WHERE cabinet_id = ? ORDER BY name");
        $stmt->execute([$cabinetId]);
        $templates = $stmt->fetchAll();

        $pageTitle = 'Automatisation';
        ob_start();
        include APP_PATH . '/Views/automatisation/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $name = trim(input('name', ''));
        $triggerEvent = trim(input('trigger_event', ''));
        $actionType = trim(input('action_type', ''));
        $actionData = trim(input('action_data', ''));
        $conditions = trim(input('conditions', ''));

        if (empty($name) || empty($triggerEvent) || empty($actionType)) {
            flash('error', 'Nom, déclencheur et action obligatoires.');
            redirect('/automatisation');
        }

        $db->prepare("INSERT INTO automation_templates (cabinet_id, name, trigger_event, action_type, action_data, conditions, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)")
            ->execute([$cabinetId, $name, $triggerEvent, $actionType, $actionData ?: null, $conditions ?: null]);

        Audit::log('automation_created', 'automation_template', $db->lastInsertId());
        flash('success', 'Automatisation créée.');
        redirect('/automatisation');
    }

    public function toggle(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('automation_templates', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/automatisation');
        }

        // Toggle is_active
        $db->prepare("UPDATE automation_templates SET is_active = NOT is_active WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('automation_toggled', 'automation_template', $id);
        flash('success', 'Statut mis à jour.');
        redirect('/automatisation');
    }
}
