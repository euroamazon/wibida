<?php
/**
 * CabExpert — Workflow Obligations Fiscales (Lot 1).
 *
 * Routes (cabinet) :
 *   GET  /fiscal                     → Tableau de bord obligations
 *   GET  /fiscal/catalog             → Catalogue référentiel
 *   GET  /fiscal/clients             → Vue par client (matrice)
 *   GET  /fiscal/client?id=X         → Fiche fiscale d'un client
 *   POST /fiscal/client/assign       → Affecter une obligation à un client
 *   POST /fiscal/client/unassign     → Retirer une obligation
 *   POST /fiscal/client/bulk-assign  → Affectation en masse
 *
 * Le Lot 1 fournit la coquille fonctionnelle complète : catalogue, affectation,
 * dashboard alertes. Lot 2 = génération automatique des échéances par cron.
 */

class FiscalController
{
    /**
     * Helper privé : vérifie qu'on est bien dans un contexte cabinet valide.
     * Si non, redirige vers la plateforme ou le login.
     * Retourne l'ID du cabinet courant (jamais null).
     */
    private function requireCabinet(): int
    {
        $cabId = currentCabinetId();
        if (!$cabId || $cabId <= 0) {
            // Pas de cabinet actif = on n'est probablement pas sur un sous-domaine cabinet
            flash('error', 'Le module fiscal n\'est accessible que depuis l\'espace cabinet (sous-domaine du cabinet).');
            // Si super-admin sur la plateforme, renvoyer là
            if (function_exists('Auth') || class_exists('Auth')) {
                if (Auth::check() && Auth::isSuperAdmin()) {
                    redirect('/platform/cabinets');
                }
            }
            redirect('/login');
        }
        return (int)$cabId;
    }

    /**
     * Tableau de bord cabinet : alertes échéances proches + retards.
     * GET /fiscal
     */
    public function dashboard(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();

        $cabinetId = $this->requireCabinet();
        $stats = TaxObligationService::cabinetStats($cabinetId);
        $upcoming = TaxObligationService::upcomingInstances($cabinetId, 30, 100);
        $late = TaxObligationService::lateInstances($cabinetId, 50);

        // Grouper upcoming par fenêtre temporelle
        $byWindow = ['7d' => [], '14d' => [], '30d' => []];
        foreach ($upcoming as $u) {
            $d = (int)$u['days_until_due'];
            if ($d <= 7) $byWindow['7d'][] = $u;
            elseif ($d <= 14) $byWindow['14d'][] = $u;
            else $byWindow['30d'][] = $u;
        }

        $pageTitle = 'Obligations fiscales — Tableau de bord';
        $currentUri = '/fiscal';

        ob_start();
        include APP_PATH . '/Views/fiscal/dashboard.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Catalogue de référence.
     * GET /fiscal/catalog
     */
    public function catalog(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();

        $catalog = TaxObligationService::catalogByCategory(false);

        $pageTitle = 'Obligations fiscales — Catalogue';
        $currentUri = '/fiscal/catalog';

        ob_start();
        include APP_PATH . '/Views/fiscal/catalog.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Vue matrice clients × obligations.
     * GET /fiscal/clients
     */
    public function clients(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();

        $cabinetId = $this->requireCabinet();
        $db = Database::getInstance();

        // Liste des clients du cabinet
        $clients = [];
        try {
            $stmt = $db->prepare("
                SELECT cl.id, cl.name, cl.email,
                       (SELECT COUNT(*) FROM client_tax_obligations cto
                         WHERE cto.client_id = cl.id AND cto.is_active = 1) AS nb_obligations
                FROM clients cl
                WHERE cl.cabinet_id = ? AND cl.deleted_at IS NULL
                ORDER BY cl.name
            ");
            $stmt->execute([$cabinetId]);
            $clients = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {}

        $catalog = TaxObligationService::catalog(true);

        // Matrice : pour chaque client, quelles obligations ?
        $matrix = [];
        if (!empty($clients)) {
            $clientIds = array_column($clients, 'id');
            $placeholders = implode(',', array_fill(0, count($clientIds), '?'));
            try {
                $stmt = $db->prepare("
                    SELECT client_id, obligation_id, is_active, assigned_to
                      FROM client_tax_obligations
                     WHERE client_id IN ($placeholders)
                ");
                $stmt->execute($clientIds);
                foreach ($stmt->fetchAll() as $row) {
                    $matrix[(int)$row['client_id']][(int)$row['obligation_id']] = $row;
                }
            } catch (\Throwable $e) {}
        }

        $pageTitle = 'Obligations fiscales — Vue par client';
        $currentUri = '/fiscal/clients';

        ob_start();
        include APP_PATH . '/Views/fiscal/clients.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Fiche fiscale d'un client.
     * GET /fiscal/client?id=X
     */
    public function clientDetail(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();

        $clientId = inputInt('id', 0);
        if ($clientId <= 0) {
            flash('error', 'Client introuvable.');
            redirect('/fiscal/clients');
        }

        $cabinetId = $this->requireCabinet();
        $db = Database::getInstance();

        // Charger client (avec contrôle cabinet)
        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$clientId, $cabinetId]);
        $client = $stmt->fetch();
        if (!$client) {
            flash('error', 'Client introuvable.');
            redirect('/fiscal/clients');
        }

        $clientObligations = TaxObligationService::clientObligations($clientId, false);
        $catalog = TaxObligationService::catalogByCategory(true);

        // Liste collaborateurs pour assignation
        $collaborators = [];
        try {
            $stmt = $db->prepare("
                SELECT u.id, u.first_name, u.last_name, u.email, r.name AS role_name
                  FROM users u
                  LEFT JOIN roles r ON r.id = u.role_id
                 WHERE u.cabinet_id = ? AND u.status = 'active' AND u.deleted_at IS NULL
                   AND r.name IN ('cabinet_admin','expert','senior','collaborateur')
                 ORDER BY u.first_name, u.last_name
            ");
            $stmt->execute([$cabinetId]);
            $collaborators = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {}

        // Échéances futures de ce client
        $instances = [];
        try {
            $stmt = $db->prepare("
                SELECT i.*, c.code AS obligation_code, c.name AS obligation_name, c.icon, c.color
                  FROM tax_obligation_instances i
                  INNER JOIN tax_obligations_catalog c ON c.id = i.obligation_id
                 WHERE i.client_id = ?
                 ORDER BY i.due_date DESC
                 LIMIT 50
            ");
            $stmt->execute([$clientId]);
            $instances = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {}

        $pageTitle = 'Fiscal : ' . ($client['name'] ?? '');
        $currentUri = '/fiscal/client';

        ob_start();
        include APP_PATH . '/Views/fiscal/client_detail.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /fiscal/client/assign
     */
    public function assignObligation(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();
        Csrf::validate();

        $clientId = inputInt('client_id', 0);
        $obligationId = inputInt('obligation_id', 0);
        $cabinetId = $this->requireCabinet();
        $userId = (int)(currentUser()['id'] ?? 0);

        if ($clientId <= 0 || $obligationId <= 0) {
            flash('error', 'Paramètres invalides.');
            redirect('/fiscal/clients');
        }

        // Vérifier ownership client
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$clientId, $cabinetId]);
        if (!$stmt->fetchColumn()) {
            flash('error', 'Client introuvable.');
            redirect('/fiscal/clients');
        }

        $assignedTo = inputInt('assigned_to', 0) ?: null;
        $startDate = trim((string)input('start_date', '')) ?: null;
        $endDate = trim((string)input('end_date', '')) ?: null;
        $leadDays = inputInt('lead_days', 0) ?: null;
        $notes = trim((string)input('notes', '')) ?: null;

        $id = TaxObligationService::assign($cabinetId, $clientId, $obligationId, [
            'is_active'   => 1,
            'start_date'  => $startDate,
            'end_date'    => $endDate,
            'assigned_to' => $assignedTo,
            'lead_days'   => $leadDays,
            'notes'       => $notes,
            'created_by'  => $userId,
        ]);

        if ($id !== null) {
            TaxObligationService::audit($cabinetId, null, 'obligation_assigned', null, null, "Client #{$clientId} → Obligation #{$obligationId}", $userId);
            flash('success', 'Obligation affectée au client.');
        } else {
            flash('error', 'Erreur lors de l\'affectation.');
        }
        redirect('/fiscal/client?id=' . $clientId);
    }

    /**
     * POST /fiscal/client/unassign
     */
    public function unassignObligation(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();
        Csrf::validate();

        $clientId = inputInt('client_id', 0);
        $obligationId = inputInt('obligation_id', 0);
        $cabinetId = $this->requireCabinet();
        $userId = (int)(currentUser()['id'] ?? 0);

        if ($clientId <= 0 || $obligationId <= 0) {
            flash('error', 'Paramètres invalides.');
            redirect('/fiscal/clients');
        }

        if (TaxObligationService::unassign($cabinetId, $clientId, $obligationId)) {
            TaxObligationService::audit($cabinetId, null, 'obligation_unassigned', null, null, "Client #{$clientId} → Obligation #{$obligationId}", $userId);
            flash('success', 'Obligation retirée.');
        } else {
            flash('error', 'Erreur lors du retrait.');
        }
        redirect('/fiscal/client?id=' . $clientId);
    }

    /**
     * POST /fiscal/client/bulk-assign
     * Affecte plusieurs obligations à plusieurs clients d'un coup.
     */
    public function bulkAssign(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();
        Csrf::validate();

        $cabinetId = $this->requireCabinet();
        $userId = (int)(currentUser()['id'] ?? 0);

        $clientIds = (array)($_POST['client_ids'] ?? []);
        $obligationIds = (array)($_POST['obligation_ids'] ?? []);

        $clientIds = array_filter(array_map('intval', $clientIds));
        $obligationIds = array_filter(array_map('intval', $obligationIds));

        if (empty($clientIds) || empty($obligationIds)) {
            flash('error', 'Sélectionne au moins 1 client et 1 obligation.');
            redirect('/fiscal/clients');
        }

        // Vérifier ownership des clients
        $db = Database::getInstance();
        $placeholders = implode(',', array_fill(0, count($clientIds), '?'));
        $stmt = $db->prepare("SELECT id FROM clients WHERE id IN ($placeholders) AND cabinet_id = ?");
        $stmt->execute(array_merge($clientIds, [$cabinetId]));
        $validClientIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $count = 0;
        foreach ($validClientIds as $cid) {
            foreach ($obligationIds as $oid) {
                $r = TaxObligationService::assign($cabinetId, (int)$cid, $oid, [
                    'is_active'  => 1,
                    'created_by' => $userId,
                ]);
                if ($r !== null) $count++;
            }
        }

        TaxObligationService::audit($cabinetId, null, 'bulk_assign', null, null, "$count affectations créées", $userId);
        flash('success', "{$count} affectation(s) effectuée(s) avec succès.");
        redirect('/fiscal/clients');
    }

    // =========================================================================
    //  LOT 3 — Vues opérationnelles (calendrier, liste, actions)
    // =========================================================================

    /**
     * GET /fiscal/calendar
     * Vue calendrier mensuel (échéances regroupées par jour).
     */
    public function calendar(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();

        $cabinetId = $this->requireCabinet();
        $year = inputInt('year', (int)date('Y'));
        $month = inputInt('month', (int)date('n'));

        // Bornes
        if ($month < 1) { $month = 12; $year--; }
        if ($month > 12) { $month = 1; $year++; }

        $filters = [];
        if (inputInt('assigned_to', 0) > 0)  $filters['assigned_to'] = inputInt('assigned_to', 0);
        if (inputInt('client_id', 0) > 0)    $filters['client_id'] = inputInt('client_id', 0);
        if (input('category', ''))           $filters['category'] = (string)input('category', '');

        $instances = TaxObligationOperator::instancesForMonth($cabinetId, $year, $month, $filters);

        // Indexer par jour
        $byDay = [];
        foreach ($instances as $i) {
            $d = (int)date('j', strtotime($i['due_date']));
            $byDay[$d][] = $i;
        }

        // Liste collaborateurs et clients pour filtres
        $collaborators = $this->getCollaborators($cabinetId);
        $clients = $this->getClientsList($cabinetId);

        $pageTitle = sprintf('Obligations fiscales — Calendrier %02d/%d', $month, $year);
        $currentUri = '/fiscal/calendar';

        ob_start();
        include APP_PATH . '/Views/fiscal/calendar.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * GET /fiscal/list
     * Liste à faire / fait avec filtres et bulk actions.
     */
    public function listInstances(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();

        $cabinetId = $this->requireCabinet();

        $filters = [];
        $statusFilter = (array)($_GET['status'] ?? []);
        if (empty($statusFilter)) $statusFilter = ['pending', 'in_progress', 'late'];
        $filters['status'] = $statusFilter;

        if (inputInt('assigned_to', 0) > 0)  $filters['assigned_to'] = inputInt('assigned_to', 0);
        if (inputInt('client_id', 0) > 0)    $filters['client_id'] = inputInt('client_id', 0);
        if (input('category', ''))           $filters['category'] = (string)input('category', '');
        if (input('code', ''))               $filters['code'] = (string)input('code', '');
        if (input('date_from', ''))          $filters['date_from'] = (string)input('date_from', '');
        if (input('date_to', ''))            $filters['date_to'] = (string)input('date_to', '');
        if (input('search', ''))             $filters['search'] = (string)input('search', '');

        $instances = TaxObligationOperator::listInstances($cabinetId, $filters, 200);
        $statusCounts = TaxObligationOperator::countByStatus($cabinetId, $filters);

        $collaborators = $this->getCollaborators($cabinetId);
        $clients = $this->getClientsList($cabinetId);
        $catalog = TaxObligationService::catalog(true);

        $pageTitle = 'Obligations fiscales — Liste';
        $currentUri = '/fiscal/list';

        ob_start();
        include APP_PATH . '/Views/fiscal/list.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /fiscal/instance/done
     * Marque une instance comme faite (avec montants/référence optionnels).
     */
    public function markDone(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();
        Csrf::validate();

        $instanceId = inputInt('instance_id', 0);
        $userId = (int)(currentUser()['id'] ?? 0);
        $extra = [
            'amount_declared' => input('amount_declared', '') !== '' ? (float)input('amount_declared') : null,
            'amount_paid'     => input('amount_paid', '') !== '' ? (float)input('amount_paid') : null,
            'reference'       => trim((string)input('reference', '')) ?: null,
            'notes'           => trim((string)input('notes', '')) ?: null,
        ];

        if (TaxObligationOperator::changeStatus($instanceId, 'done', $userId, $extra)) {
            flash('success', '✅ Échéance marquée comme faite.');
        } else {
            flash('error', 'Impossible de marquer comme faite.');
        }
        redirect($_SERVER['HTTP_REFERER'] ?? '/fiscal/list');
    }

    /**
     * POST /fiscal/instance/status
     * Changement de statut générique (depuis dropdown sur la liste).
     */
    public function changeStatus(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();
        Csrf::validate();

        $instanceId = inputInt('instance_id', 0);
        $newStatus = (string)input('status', 'pending');
        $userId = (int)(currentUser()['id'] ?? 0);

        if (TaxObligationOperator::changeStatus($instanceId, $newStatus, $userId)) {
            flash('success', 'Statut mis à jour.');
        } else {
            flash('error', 'Erreur lors du changement de statut.');
        }
        redirect($_SERVER['HTTP_REFERER'] ?? '/fiscal/list');
    }

    /**
     * POST /fiscal/instance/postpone
     * Reporte une échéance à une nouvelle date.
     */
    public function postpone(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();
        Csrf::validate();

        $instanceId = inputInt('instance_id', 0);
        $newDate = trim((string)input('new_due_date', ''));
        $reason = trim((string)input('reason', ''));
        $userId = (int)(currentUser()['id'] ?? 0);

        if (!$newDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
            flash('error', 'Date invalide.');
            redirect($_SERVER['HTTP_REFERER'] ?? '/fiscal/list');
        }

        if (TaxObligationOperator::postpone($instanceId, $newDate, $reason ?: null, $userId)) {
            flash('success', 'Échéance reportée au ' . date('d/m/Y', strtotime($newDate)) . '.');
        } else {
            flash('error', 'Erreur lors du report.');
        }
        redirect($_SERVER['HTTP_REFERER'] ?? '/fiscal/list');
    }

    /**
     * POST /fiscal/instance/bulk-status
     * Bulk : changer le statut de plusieurs instances.
     */
    public function bulkChangeStatus(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();
        Csrf::validate();

        $ids = (array)($_POST['instance_ids'] ?? []);
        $ids = array_filter(array_map('intval', $ids));
        $newStatus = (string)input('new_status', 'pending');
        $userId = (int)(currentUser()['id'] ?? 0);

        if (empty($ids)) {
            flash('error', 'Aucune échéance sélectionnée.');
            redirect('/fiscal/list');
        }

        $count = TaxObligationOperator::bulkChangeStatus($ids, $newStatus, $userId);
        flash('success', "{$count} échéance(s) mise(s) à jour.");
        redirect($_SERVER['HTTP_REFERER'] ?? '/fiscal/list');
    }

    /**
     * POST /fiscal/instance/bulk-assign
     * Bulk : assigner un collaborateur à plusieurs instances.
     */
    public function bulkAssignCollaborator(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();
        Csrf::validate();

        $ids = (array)($_POST['instance_ids'] ?? []);
        $ids = array_filter(array_map('intval', $ids));
        $assigneeId = inputInt('assignee_id', 0);
        $cabinetId = $this->requireCabinet();
        $userId = (int)(currentUser()['id'] ?? 0);

        if (empty($ids) || $assigneeId <= 0) {
            flash('error', 'Sélection invalide.');
            redirect('/fiscal/list');
        }

        $count = TaxObligationOperator::bulkAssign($ids, $assigneeId, $cabinetId, $userId);
        flash('success', "{$count} échéance(s) assignée(s).");
        redirect($_SERVER['HTTP_REFERER'] ?? '/fiscal/list');
    }

    // =========================================================================
    //  LOT 4 — Reporting & Analytics
    // =========================================================================

    /**
     * GET /fiscal/reports
     * Tableau de bord cabinet : taux de respect, retards par client, charge à venir.
     */
    public function reports(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();

        $cabinetId = $this->requireCabinet();
        $year = inputInt('year', (int)date('Y'));

        $report = TaxObligationReporter::cabinetReport($cabinetId, $year);

        $pageTitle = "Obligations fiscales — Reporting $year";
        $currentUri = '/fiscal/reports';

        ob_start();
        include APP_PATH . '/Views/fiscal/reports.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * GET /fiscal/reports/export
     * Export Excel des échéances.
     */
    public function exportExcel(): void
    {
        if (!Auth::check()) redirect("/login");
        Tenant::enforce();

        $cabinetId = $this->requireCabinet();
        $year = inputInt('year', (int)date('Y'));

        $filters = ['year' => $year];
        $instances = TaxObligationOperator::listInstances($cabinetId, $filters, 5000);

        // CSV simple (pas besoin de PhpSpreadsheet pour ce cas)
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="obligations_fiscales_' . $year . '_' . date('Ymd_His') . '.csv"');
        header('Cache-Control: no-cache');

        $out = fopen('php://output', 'w');
        // BOM UTF-8 pour Excel
        fwrite($out, "\xEF\xBB\xBF");

        // En-têtes
        fputcsv($out, [
            'Période', 'Échéance', 'Client', 'Catégorie', 'Code', 'Obligation',
            'Statut', 'Assigné à', 'Date réalisation', 'Montant déclaré', 'Montant payé', 'Référence', 'Notes'
        ], ';');

        foreach ($instances as $i) {
            $assignee = trim(($i['first_name'] ?? '') . ' ' . ($i['last_name'] ?? ''));
            $statusLabel = TaxObligationService::STATUSES[$i['status']]['label'] ?? $i['status'];
            fputcsv($out, [
                $i['period_label'],
                date('d/m/Y', strtotime($i['due_date'])),
                $i['client_name'],
                $i['category'],
                $i['obligation_code'],
                $i['obligation_name'],
                $statusLabel,
                $assignee,
                $i['done_at'] ? date('d/m/Y H:i', strtotime($i['done_at'])) : '',
                $i['amount_declared'] ?? '',
                $i['amount_paid'] ?? '',
                $i['reference'] ?? '',
                $i['notes'] ?? '',
            ], ';');
        }
        fclose($out);
        exit;
    }

    // =========================================================================
    //  Helpers privés
    // =========================================================================

    private function getCollaborators(int $cabinetId): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT u.id, u.first_name, u.last_name, u.email, r.name AS role_name
                  FROM users u
                  LEFT JOIN roles r ON r.id = u.role_id
                 WHERE u.cabinet_id = ? AND u.status = 'active' AND u.deleted_at IS NULL
                   AND r.name IN ('cabinet_admin','expert','senior','collaborateur')
                 ORDER BY u.first_name, u.last_name
            ");
            $stmt->execute([$cabinetId]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    private function getClientsList(int $cabinetId): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY name");
            $stmt->execute([$cabinetId]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }
}
