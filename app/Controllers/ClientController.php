<?php
/**
 * ClientController — Gestion complète des clients du cabinet.
 *
 * Permet de :
 *   - Lister tous les clients avec recherche/filtre
 *   - Créer, modifier, archiver (soft delete) des clients
 *   - Voir le détail d'un client (dossiers liés, factures, documents)
 *   - Créer un compte portail pour un client (user + rôle client)
 *   - Envoyer une invitation par email (future)
 */
class ClientController
{
    private function checkAccess(): void
    {
        $user = currentUser();
        if (empty($user)) redirect('/login');
    }

    /**
     * Liste des clients.
     */
    public function index(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $search = trim(input('search', ''));
        $status = input('status', 'active');

        // Build WHERE
        $where = ["c.cabinet_id = ?", "c.deleted_at IS NULL"];
        $params = [$cabinetId];

        if ($status === 'active') {
            $where[] = "c.status = 'active'";
        } elseif ($status === 'inactive') {
            $where[] = "c.status = 'inactive'";
        }

        if (!empty($search)) {
            $where[] = "(c.name LIKE ? OR c.ice LIKE ? OR c.rc LIKE ? OR c.email LIKE ? OR c.ref LIKE ?)";
            $s = '%' . $search . '%';
            array_push($params, $s, $s, $s, $s, $s);
        }

        $whereClause = implode(' AND ', $where);

        // Count total
        $countStmt = $db->prepare("SELECT COUNT(*) FROM clients c WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Pagination unifiée via classe Pagination
        $pagination = new Pagination($total, 20);

        // Fetch paginated
        $sql = "
            SELECT c.*,
                (SELECT COUNT(*) FROM dossiers d WHERE d.client_id = c.id AND d.deleted_at IS NULL) AS dossier_count,
                (SELECT COUNT(*) FROM users u WHERE u.cabinet_id = c.cabinet_id AND u.email = c.email AND u.deleted_at IS NULL) AS has_portal_user
            FROM clients c
            WHERE {$whereClause}
            ORDER BY c.name
            LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $clients = $stmt->fetchAll();

        // Stats
        $stats = [
            'total'    => $total,
            'active'   => $this->countByStatus($db, $cabinetId, 'active'),
            'inactive' => $this->countByStatus($db, $cabinetId, 'inactive'),
        ];

        $pageTitle = 'Clients';
        ob_start();
        include APP_PATH . '/Views/clients/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    private function countByStatus(PDO $db, int $cabinetId, string $status): int
    {
        $stmt = $db->prepare("SELECT COUNT(*) FROM clients WHERE cabinet_id = ? AND status = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId, $status]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Formulaire de création / édition.
     */
    public function form(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $client = null;
        if ($id > 0) {
            if (!Tenant::owns('clients', $id)) {
                flash('error', 'Client introuvable.');
                redirect('/clients');
            }
            $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
            $stmt->execute([$id, $cabinetId]);
            $client = $stmt->fetch();
            if (!$client) {
                flash('error', 'Client introuvable.');
                redirect('/clients');
            }
        }

        $pageTitle = $client ? 'Modifier — ' . ($client['name'] ?? 'Client') : 'Nouveau client';
        ob_start();
        include APP_PATH . '/Views/clients/form.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Enregistre (create ou update).
     */
    public function save(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        // Collecte des champs
        $data = [
            'name'         => trim(input('name', '')),
            'type'         => input('type', 'personne_morale'),
            'email'        => trim(input('email', '')),
            'phone'        => trim(input('phone', '')),
            'address'      => trim(input('address', '')),
            'city'         => trim(input('city', '')),
            'ice'          => trim(input('ice', '')),
            'rc'           => trim(input('rc', '')),
            'sector'       => trim(input('sector', '')),
            'contact_name' => trim(input('contact_name', '')),
            'notes'        => trim(input('notes', '')),
            'status'       => input('status', 'active'),
        ];

        // Validation minimale
        if (empty($data['name'])) {
            flash('error', 'Le nom du client est obligatoire.');
            redirect('/clients/form' . ($id ? '?id=' . $id : ''));
        }

        // Validation email basique (si fourni)
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Email invalide.');
            redirect('/clients/form' . ($id ? '?id=' . $id : ''));
        }

        if ($id > 0) {
            // UPDATE
            if (!Tenant::owns('clients', $id)) {
                flash('error', 'Accès refusé.');
                redirect('/clients');
            }
            $sets = [];
            $vals = [];
            foreach ($data as $k => $v) {
                $sets[] = "`$k` = ?";
                $vals[] = $v;
            }
            $vals[] = $id;
            $vals[] = $cabinetId;
            $db->prepare("UPDATE clients SET " . implode(',', $sets) . " WHERE id = ? AND cabinet_id = ?")->execute($vals);

            Audit::log('client_updated', 'client', $id, null, ['name' => $data['name']]);
            flash('success', '✅ Client « ' . $data['name'] . ' » mis à jour.');
            redirect('/clients/show?id=' . $id);
        } else {
            // CREATE : générer un ref auto-incrémental (CLI-2026-0001)
            $year = date('Y');
            $countStmt = $db->prepare("SELECT COUNT(*) FROM clients WHERE cabinet_id = ? AND YEAR(created_at) = ?");
            $countStmt->execute([$cabinetId, $year]);
            $count = (int)$countStmt->fetchColumn() + 1;
            $ref = 'CLI-' . $year . '-' . str_pad((string)$count, 4, '0', STR_PAD_LEFT);

            $cols = array_merge(['cabinet_id', 'ref'], array_keys($data));
            $placeholders = implode(',', array_fill(0, count($cols), '?'));
            $colsStr = '`' . implode('`,`', $cols) . '`';

            $vals = array_merge([$cabinetId, $ref], array_values($data));
            $db->prepare("INSERT INTO clients ({$colsStr}) VALUES ({$placeholders})")->execute($vals);
            $newId = (int)$db->lastInsertId();

            Audit::log('client_created', 'client', $newId, null, ['name' => $data['name'], 'ref' => $ref]);
            flash('success', '✅ Client « ' . $data['name'] . ' » créé avec la référence ' . $ref . '.');
            redirect('/clients/show?id=' . $newId);
        }
    }

    /**
     * Fiche détaillée d'un client.
     */
    public function show(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('clients', $id)) {
            flash('error', 'Client introuvable.');
            redirect('/clients');
        }

        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        $client = $stmt->fetch();
        if (!$client) {
            flash('error', 'Client introuvable.');
            redirect('/clients');
        }

        // Dossiers du client
        $dStmt = $db->prepare("SELECT * FROM dossiers WHERE client_id = ? AND cabinet_id = ? AND deleted_at IS NULL ORDER BY ref");
        $dStmt->execute([$id, $cabinetId]);
        $dossiers = $dStmt->fetchAll();

        // Factures du client (via dossiers)
        $factures = [];
        if (!empty($dossiers)) {
            $dossierIds = array_column($dossiers, 'id');
            $placeholders = implode(',', array_fill(0, count($dossierIds), '?'));
            $fStmt = $db->prepare("SELECT i.*, d.ref AS dossier_ref FROM invoices i LEFT JOIN dossiers d ON i.dossier_id = d.id WHERE i.client_id = ? AND i.cabinet_id = ? AND i.deleted_at IS NULL ORDER BY i.date_emission DESC LIMIT 10");
            $fStmt->execute([$id, $cabinetId]);
            $factures = $fStmt->fetchAll();
        }

        // Compte portail existant ?
        $portalUser = null;
        if (!empty($client['email'])) {
            $uStmt = $db->prepare("SELECT u.*, r.label AS role_label FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.cabinet_id = ? AND u.email = ? AND u.deleted_at IS NULL LIMIT 1");
            $uStmt->execute([$cabinetId, $client['email']]);
            $portalUser = $uStmt->fetch();
        }

        // ============================================================
        // RENTABILITÉ (Lot 3) — affichée pour cabinet_admin / expert / senior
        // ============================================================
        $rentabilite = null;
        $user = currentUser();
        $allowedRoles = ['cabinet_admin', 'expert', 'expert_comptable', 'senior'];
        $canSeeRentabilite = in_array($user['role_name'] ?? '', $allowedRoles, true)
                              || !empty($user['is_super_admin']);

        if ($canSeeRentabilite && class_exists('ClientProfitability')) {
            $months = max(1, min(36, inputInt('rent_months', 12)));
            $source = input('rent_source', 'facturation');
            if (!in_array($source, ['facturation', 'paiements'], true)) {
                $source = 'facturation';
            }

            $dateTo = date('Y-m-d');
            $dateFrom = date('Y-m-d', strtotime("-$months months"));

            $stats = ClientProfitability::compute($id, $dateFrom, $dateTo, $source);
            $monthlyTrend = ClientProfitability::getMonthlyTrend($id, min(12, $months), $source);
            $topCollabs = ClientProfitability::getTopCollaboratorsForClient($id, $dateFrom, $dateTo, 3);

            // Comparaison vs moyenne cabinet
            $cabinetTotals = ClientProfitability::getCabinetTotals($cabinetId, $dateFrom, $dateTo, $source);
            $avgCabinetMarginPct = (float)($cabinetTotals['margin_pct'] ?? 0);

            $rentabilite = [
                'stats'                  => $stats,
                'trend'                  => $monthlyTrend,
                'top_collabs'            => $topCollabs,
                'avg_cabinet_margin_pct' => $avgCabinetMarginPct,
                'months'                 => $months,
                'source'                 => $source,
                'period_label'           => $months . ' mois',
                'has_data'               => $stats['total_revenue'] > 0 || $stats['total_hours'] > 0,
            ];
        }

        // ============================================================
        // OBJECTIF (Lot 2 chantier 9) — affiché aux mêmes rôles que rentabilité
        // ============================================================
        $objectiveProgress = null;
        if ($canSeeRentabilite && class_exists('ClientObjectives')) {
            $objYear = max(2020, min(2099, inputInt('obj_year', (int)date('Y'))));
            $objectiveProgress = ClientObjectives::computeProgress($id, $objYear, 'facturation');
        }

        $pageTitle = e($client['name'] ?? 'Client');
        ob_start();
        include APP_PATH . '/Views/clients/show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Crée (ou active) un compte utilisateur "client" lié au client pour accéder au portail.
     */
    public function createPortalAccount(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = inputInt('id');

        if (!Tenant::owns('clients', $clientId)) {
            flash('error', 'Client introuvable.');
            redirect('/clients');
        }

        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$clientId, $cabinetId]);
        $client = $stmt->fetch();
        if (!$client) {
            flash('error', 'Client introuvable.');
            redirect('/clients');
        }

        if (empty($client['email'])) {
            flash('error', '❌ Le client doit avoir un email pour créer un compte portail.');
            redirect('/clients/show?id=' . $clientId);
        }

        // Vérifier si un user existe déjà avec cet email
        $uStmt = $db->prepare("SELECT id FROM users WHERE cabinet_id = ? AND email = ? AND deleted_at IS NULL LIMIT 1");
        $uStmt->execute([$cabinetId, $client['email']]);
        $existing = $uStmt->fetch();

        if ($existing) {
            flash('success', '✅ Un compte utilisateur existe déjà pour cet email.');
            redirect('/clients/show?id=' . $clientId);
        }

        // Récupérer le role_id "client"
        $roleStmt = $db->prepare("SELECT id FROM roles WHERE name = 'client' LIMIT 1");
        $roleStmt->execute();
        $clientRoleId = $roleStmt->fetchColumn();
        if (!$clientRoleId) {
            flash('error', 'Le rôle "client" n\'existe pas dans le système.');
            redirect('/clients/show?id=' . $clientId);
        }

        // Créer le user avec un mot de passe temporaire
        $tempPassword = 'Portail@' . substr(bin2hex(random_bytes(4)), 0, 6);
        $hash = password_hash($tempPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        // Prénom = contact_name ou premier mot du nom client
        $firstName = $client['contact_name'] ?? explode(' ', $client['name'])[0];
        $lastName = $client['name'];

        $db->prepare("INSERT INTO users (cabinet_id, email, password, first_name, last_name, role_id, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())")
            ->execute([$cabinetId, $client['email'], $hash, $firstName, $lastName, $clientRoleId]);
        $newUserId = (int)$db->lastInsertId();

        Audit::log('client_portal_account_created', 'user', $newUserId, null, ['client_id' => $clientId, 'email' => $client['email']]);

        flash('success', '✅ Compte portail créé pour ' . $client['email'] . '. Mot de passe temporaire : <strong>' . $tempPassword . '</strong>. Communiquez-le au client (à changer à la 1ère connexion).');
        redirect('/clients/show?id=' . $clientId);
    }

    /**
     * Archiver un client (soft delete).
     */
    public function delete(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('clients', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/clients');
        }

        // Vérifier s'il a des dossiers actifs
        $checkStmt = $db->prepare("SELECT COUNT(*) FROM dossiers WHERE client_id = ? AND deleted_at IS NULL");
        $checkStmt->execute([$id]);
        $dossierCount = (int)$checkStmt->fetchColumn();

        if ($dossierCount > 0) {
            flash('error', "❌ Impossible d'archiver : ce client a encore {$dossierCount} dossier(s) actif(s).");
            redirect('/clients/show?id=' . $id);
        }

        $db->prepare("UPDATE clients SET deleted_at = NOW(), status = 'inactive' WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('client_archived', 'client', $id);
        flash('success', '✅ Client archivé.');
        redirect('/clients');
    }

    /**
     * GET /clients/timeline-load-more
     * Charge plus d'événements de timeline en AJAX (pagination infinie).
     */
    public function timelineLoadMore(): void
    {
        $this->checkAccess();
        $clientId = inputInt('client_id', 0);
        $offset = inputInt('offset', 0);
        $limit = 20;

        if ($clientId <= 0 || !Tenant::owns('clients', $clientId)) {
            jsonResponse(['error' => 'Client invalide'], 403);
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $events = [];

        try {
            // Activité audit_logs sur ce client
            $stmt = $db->prepare("
                SELECT al.action, al.entity_type, al.entity_id, al.created_at,
                       u.first_name, u.last_name, u.email
                  FROM audit_logs al
                  LEFT JOIN users u ON u.id = al.user_id
                 WHERE al.cabinet_id = ?
                   AND ((al.entity_type = 'client' AND al.entity_id = ?)
                     OR (al.entity_type = 'dossier' AND al.entity_id IN (SELECT id FROM dossiers WHERE client_id = ?)))
                 ORDER BY al.created_at DESC
                 LIMIT ? OFFSET ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $clientId, PDO::PARAM_INT);
            $stmt->bindValue(3, $clientId, PDO::PARAM_INT);
            $stmt->bindValue(4, $limit, PDO::PARAM_INT);
            $stmt->bindValue(5, $offset, PDO::PARAM_INT);
            $stmt->execute();
            $events = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            jsonResponse(['error' => 'Erreur serveur', 'detail' => $e->getMessage()], 500);
        }

        jsonResponse([
            'events'   => $events,
            'has_more' => count($events) === $limit,
            'offset'   => $offset + count($events),
        ]);
    }

    /**
     * GET /clients/timeline-export-pdf
     * Exporte la timeline d'un client en PDF.
     */
    public function timelineExportPdf(): void
    {
        $this->checkAccess();
        $clientId = inputInt('id', 0);

        if ($clientId <= 0 || !Tenant::owns('clients', $clientId)) {
            flash('error', 'Client invalide.');
            redirect('/clients');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Charger client
        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$clientId, $cabinetId]);
        $client = $stmt->fetch();
        if (!$client) {
            flash('error', 'Client introuvable.');
            redirect('/clients');
        }

        // Charger timeline (200 derniers événements)
        $stmt = $db->prepare("
            SELECT al.action, al.entity_type, al.entity_id, al.created_at,
                   CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS user_name,
                   u.email AS user_email
              FROM audit_logs al
              LEFT JOIN users u ON u.id = al.user_id
             WHERE al.cabinet_id = ?
               AND ((al.entity_type = 'client' AND al.entity_id = ?)
                 OR (al.entity_type = 'dossier' AND al.entity_id IN (SELECT id FROM dossiers WHERE client_id = ?)))
             ORDER BY al.created_at DESC LIMIT 200
        ");
        $stmt->execute([$cabinetId, $clientId, $clientId]);
        $events = $stmt->fetchAll() ?: [];

        // Génération PDF via mPDF si dispo
        if (!class_exists('\\Mpdf\\Mpdf')) {
            flash('error', 'Module PDF non installé.');
            redirect('/clients/show?id=' . $clientId);
        }

        $html = '<h1 style="color:#1e3a8a;">Timeline — ' . htmlspecialchars($client['name']) . '</h1>';
        $html .= '<p style="color:#64748b;">Édité le ' . date('d/m/Y H:i') . ' · ' . count($events) . ' événements</p>';
        $html .= '<table style="width:100%;border-collapse:collapse;font-size:11px;margin-top:14px;">';
        $html .= '<tr style="background:#1e3a8a;color:#fff;"><th style="padding:6px;text-align:left;">Date</th><th style="padding:6px;text-align:left;">Action</th><th style="padding:6px;text-align:left;">Cible</th><th style="padding:6px;text-align:left;">Utilisateur</th></tr>';
        foreach ($events as $e) {
            $html .= '<tr style="border-bottom:1px solid #e2e8f0;">';
            $html .= '<td style="padding:5px;">' . date('d/m/Y H:i', strtotime($e['created_at'])) . '</td>';
            $html .= '<td style="padding:5px;">' . htmlspecialchars($e['action']) . '</td>';
            $html .= '<td style="padding:5px;">' . htmlspecialchars(($e['entity_type'] ?? '') . ' #' . ($e['entity_id'] ?? '')) . '</td>';
            $html .= '<td style="padding:5px;">' . htmlspecialchars(trim($e['user_name'] ?: $e['user_email'] ?: 'système')) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</table>';

        try {
            $mpdf = new \Mpdf\Mpdf(['default_font' => 'dejavusans', 'tempDir' => sys_get_temp_dir()]);
            $mpdf->WriteHTML($html);
            $filename = 'timeline_' . preg_replace('/[^a-z0-9]/i', '_', $client['name']) . '_' . date('Ymd') . '.pdf';
            $mpdf->Output($filename, 'D');
            exit;
        } catch (\Throwable $e) {
            flash('error', 'Erreur PDF : ' . $e->getMessage());
            redirect('/clients/show?id=' . $clientId);
        }
    }
}
