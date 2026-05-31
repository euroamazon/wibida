<?php

class DossierController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $search = input('search', '');
        $status = input('status', '');
        $sector = input('sector', '');

        $sql = "SELECT d.*, c.name as client_name, u.first_name as resp_first, u.last_name as resp_last,
                (SELECT COUNT(*) FROM missions m WHERE m.dossier_id = d.id AND m.deleted_at IS NULL) as mission_count
                FROM dossiers d
                LEFT JOIN clients c ON d.client_id = c.id
                LEFT JOIN users u ON d.responsable_id = u.id
                WHERE d.cabinet_id = ? AND d.deleted_at IS NULL";
        $params = [$cabinetId];

        if ($search) {
            $sql .= " AND (d.ref LIKE ? OR d.label LIKE ? OR c.name LIKE ?)";
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        }
        if ($status) {
            $sql .= " AND d.status = ?";
            $params[] = $status;
        }
        if ($sector) {
            $sql .= " AND d.sector = ?";
            $params[] = $sector;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total, 25);
        $sql .= " ORDER BY d.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $dossiers = $stmt->fetchAll();

        // Liste de tous les secteurs distincts (pour le filtre, indépendant de la page courante)
        $sectorsStmt = $db->prepare("SELECT DISTINCT sector FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL AND sector IS NOT NULL AND sector != '' ORDER BY sector");
        $sectorsStmt->execute([$cabinetId]);
        $allSectors = $sectorsStmt->fetchAll(PDO::FETCH_COLUMN);

        // Data for form
        $clients = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND status = 'active' ORDER BY name");
        $clients->execute([$cabinetId]);
        $clients = $clients->fetchAll();

        $users = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $users->execute([$cabinetId]);
        $users = $users->fetchAll();

        $pageTitle = 'Dossiers clients';
        ob_start();
        include APP_PATH . '/Views/dossiers/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function show(): void
    {
        $db = Database::getInstance();
        $id = inputInt('id');
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("SELECT d.*, c.name as client_name, c.email as client_email, u.first_name as resp_first, u.last_name as resp_last FROM dossiers d LEFT JOIN clients c ON d.client_id = c.id LEFT JOIN users u ON d.responsable_id = u.id WHERE d.id = ? AND d.cabinet_id = ? AND d.deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $dossier = $stmt->fetch();

        if (!$dossier) { flash('error', 'Dossier introuvable.'); redirect('/dossiers'); }

        $stmt = $db->prepare("SELECT m.*, n.name as nature_name, u.first_name as resp_first, u.last_name as resp_last FROM missions m LEFT JOIN natures n ON m.nature_id = n.id LEFT JOIN users u ON m.responsable_id = u.id WHERE m.dossier_id = ? AND m.cabinet_id = ? AND m.deleted_at IS NULL ORDER BY m.created_at DESC");
        $stmt->execute([$id, $cabinetId]);
        $missions = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT * FROM documents WHERE dossier_id = ? AND cabinet_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$id, $cabinetId]);
        $documents = $stmt->fetchAll();

        $pageTitle = 'Dossier: ' . $dossier['label'];
        ob_start();
        include APP_PATH . '/Views/dossiers/show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $label = trim(input('label', ''));
        $clientId = inputInt('client_id');
        $responsableId = inputInt('responsable_id') ?: null;
        $sector = trim(input('sector', ''));
        $notes = trim(input('notes', ''));

        if (empty($label) || !$clientId) {
            flash('error', 'Nom et client obligatoires.');
            redirect('/dossiers');
        }

        // Generate ref
        $stmt = $db->prepare("SELECT COUNT(*) FROM dossiers WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $count = $stmt->fetchColumn() + 1;
        $ref = 'DOS-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $yearId = null;
        $ay = activeYear();
        if ($ay) $yearId = $ay['id'];

        $db->prepare("INSERT INTO dossiers (cabinet_id, year_id, client_id, ref, label, sector, responsable_id, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'actif')")
            ->execute([$cabinetId, $yearId, $clientId, $ref, $label, $sector, $responsableId, $notes]);

        Audit::log('dossier_created', 'dossier', $db->lastInsertId());
        flash('success', 'Dossier créé avec succès.');
        redirect('/dossiers');
    }

    public function update(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('dossiers', $id)) {
            flash('error', 'Accès refusé.'); redirect('/dossiers');
        }

        $label = trim(input('label', ''));
        $clientId = inputInt('client_id');
        $responsableId = inputInt('responsable_id') ?: null;
        $sector = trim(input('sector', ''));
        $status = input('status', 'actif');
        $notes = trim(input('notes', ''));

        // Forfaits de facturation (tous optionnels, default 0)
        $forfaitTva    = max(0, (float)inputFloat('forfait_tva', 0));
        $forfaitBilan  = max(0, (float)inputFloat('forfait_bilan', 0));
        $forfaitSocial = max(0, (float)inputFloat('forfait_social', 0));
        $forfaitAutre  = max(0, (float)inputFloat('forfait_autre', 0));
        $forfaitTvaRate = (float)inputFloat('forfait_tva_rate', 20);
        // Sécurité : taux TVA entre 0 et 100
        if ($forfaitTvaRate < 0 || $forfaitTvaRate > 100) $forfaitTvaRate = 20;

        $db->prepare("UPDATE dossiers SET
                label = ?, client_id = ?, responsable_id = ?, sector = ?, status = ?, notes = ?,
                forfait_tva = ?, forfait_bilan = ?, forfait_social = ?, forfait_autre = ?, forfait_tva_rate = ?
            WHERE id = ? AND cabinet_id = ?")
            ->execute([
                $label, $clientId, $responsableId, $sector, $status, $notes,
                $forfaitTva, $forfaitBilan, $forfaitSocial, $forfaitAutre, $forfaitTvaRate,
                $id, $cabinetId,
            ]);

        Audit::log('dossier_updated', 'dossier', $id, null, [
            'label'           => $label,
            'forfait_tva'     => $forfaitTva,
            'forfait_bilan'   => $forfaitBilan,
            'forfait_social'  => $forfaitSocial,
            'forfait_autre'   => $forfaitAutre,
        ]);
        flash('success', 'Dossier mis à jour.');
        redirect('/dossiers/show?id=' . $id);
    }

    /**
     * Formulaire d'édition d'un dossier.
     */
    public function edit(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('dossiers', $id)) {
            flash('error', 'Dossier introuvable.');
            redirect('/dossiers');
        }

        $stmt = $db->prepare("SELECT * FROM dossiers WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $dossier = $stmt->fetch();

        if (!$dossier) {
            flash('error', 'Dossier introuvable.');
            redirect('/dossiers');
        }

        // Charger clients + users pour les sélecteurs
        $clientsStmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY name");
        $clientsStmt->execute([$cabinetId]);
        $clients = $clientsStmt->fetchAll();

        $usersStmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $usersStmt->execute([$cabinetId]);
        $users = $usersStmt->fetchAll();

        // Chantier 2 : Charger la config fiscale (créée par défaut si absente)
        $cfgStmt = $db->prepare("SELECT * FROM dossier_document_config WHERE dossier_id = ? LIMIT 1");
        $cfgStmt->execute([$id]);
        $config = $cfgStmt->fetch() ?: [
            'tva_frequency'     => 'monthly',
            'tva_first_month'   => 1,
            'has_bilan'         => 1,
            'has_social'        => 0,
            'has_stocks'        => 0,
            'deadline_day_after'=> 15,
            'auto_create_periods'=> 1,
        ];

        $pageTitle = 'Modifier — ' . ($dossier['label'] ?? 'Dossier');
        ob_start();
        include APP_PATH . '/Views/dossiers/edit.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function delete(): void
    {
        $db = Database::getInstance();
        $id = inputInt('id');
        $cabinetId = currentCabinetId();

        if (!Tenant::owns('dossiers', $id)) {
            flash('error', 'Accès refusé.'); redirect('/dossiers');
        }

        $db->prepare("UPDATE dossiers SET deleted_at = NOW() WHERE id = ? AND cabinet_id = ?")->execute([$id, $cabinetId]);
        Audit::log('dossier_deleted', 'dossier', $id);
        flash('success', 'Dossier supprimé.');
        redirect('/dossiers');
    }

    public function export(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("SELECT d.ref, d.label, c.name as client, d.sector, d.status, d.created_at FROM dossiers d LEFT JOIN clients c ON d.client_id = c.id WHERE d.cabinet_id = ? AND d.deleted_at IS NULL ORDER BY d.ref");
        $stmt->execute([$cabinetId]);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="dossiers_' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM
        fputcsv($out, ['Référence', 'Intitulé', 'Client', 'Secteur', 'Statut', 'Créé le'], ';');
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
        fclose($out);
        exit;
    }

    /**
     * Met à jour la configuration fiscale d'un dossier (fréquences, volets actifs).
     * POST /dossiers/update-config
     */
    public function updateConfig(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('dossiers', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/dossiers');
        }

        Csrf::validate();

        // Récup valeurs
        $tvaFreq      = input('tva_frequency', 'monthly');
        if (!in_array($tvaFreq, ['monthly', 'quarterly', 'none'], true)) $tvaFreq = 'monthly';
        $tvaFirstMonth = max(1, min(12, (int)inputInt('tva_first_month', 1)));
        $hasBilan     = inputInt('has_bilan')  ? 1 : 0;
        $hasSocial    = inputInt('has_social') ? 1 : 0;
        $hasStocks    = inputInt('has_stocks') ? 1 : 0;
        $deadlineDay  = max(1, min(31, (int)inputInt('deadline_day_after', 15)));
        $autoCreate   = inputInt('auto_create_periods') ? 1 : 0;

        // Upsert : vérifie si une config existe déjà
        $stmt = $db->prepare("SELECT id FROM dossier_document_config WHERE dossier_id = ? LIMIT 1");
        $stmt->execute([$id]);
        $existingConfigId = $stmt->fetchColumn();

        if ($existingConfigId) {
            $db->prepare("UPDATE dossier_document_config SET
                    tva_frequency = ?, tva_first_month = ?,
                    has_bilan = ?, has_social = ?, has_stocks = ?,
                    deadline_day_after = ?, auto_create_periods = ?
                WHERE id = ?")
                ->execute([
                    $tvaFreq, $tvaFirstMonth,
                    $hasBilan, $hasSocial, $hasStocks,
                    $deadlineDay, $autoCreate,
                    (int)$existingConfigId,
                ]);
        } else {
            $db->prepare("INSERT INTO dossier_document_config
                (cabinet_id, dossier_id, tva_frequency, tva_first_month,
                 has_bilan, has_social, has_stocks, deadline_day_after, auto_create_periods,
                 created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())")
                ->execute([
                    $cabinetId, $id, $tvaFreq, $tvaFirstMonth,
                    $hasBilan, $hasSocial, $hasStocks, $deadlineDay, $autoCreate,
                ]);
        }

        Audit::log('dossier_config_updated', 'dossier', $id, null, [
            'tva_frequency'     => $tvaFreq,
            'has_bilan'         => $hasBilan,
            'has_social'        => $hasSocial,
            'auto_create'       => $autoCreate,
        ]);

        flash('success', '✅ Configuration fiscale mise à jour.');
        redirect('/dossiers/edit?id=' . $id);
    }
}
