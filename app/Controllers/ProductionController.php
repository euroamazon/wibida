<?php

/**
 * ProductionController — Espace collaborateur "Production"
 *
 * Gère la saisie comptable des périodes documentaires par les collaborateurs du cabinet.
 *
 * Vues:
 *   - /production           : Kanban des périodes à traiter (par statut)
 *   - /production/show      : Détail d'une session + saisie (Partie 2)
 *   - /production/export    : Exports XLSX/CSV/PDF (Partie 3)
 *
 * Accès:
 *   - Tous les collaborateurs (cabinet_admin, expert, senior, collaborateur)
 *   - Pas les clients ni rh/accueil/secretaire
 */
class ProductionController
{
    /**
     * Vérifie que l'utilisateur courant peut accéder à la production.
     */
    private function checkAccess(): void
    {
        if (empty(currentUser())) redirect('/login');

        $user = currentUser();
        $role = $user['role_name'] ?? '';
        $allowed = ['cabinet_admin', 'expert', 'senior', 'collaborateur'];
        if (!in_array($role, $allowed, true)) {
            flash('error', 'Accès refusé à la production.');
            redirect('/');
        }
    }

    /**
     * Vue Kanban : toutes les périodes en cours, regroupées par statut session.
     */
    public function index(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $filterDossier   = inputInt('dossier_id');
        $filterAssigned  = input('assigned', '');  // 'me' / ID / vide
        $filterVolet     = input('volet', '');     // tva / bilan / social
        $filterInvoiced  = input('invoiced', '');  // '' / 'yes' / 'no' (Lot 3)

        // Vue liste paginée (déclenché par ?view=list, généralement depuis le bouton "Voir tout" du Kanban)
        $view = input('view', 'kanban');
        $filterStatus = input('status', '');

        if ($view === 'list') {
            $this->indexList($db, $cabinetId, $filterDossier, $filterAssigned, $filterVolet, $filterStatus, $filterInvoiced);
            return;
        }

        // Récupérer toutes les périodes avec leur session (ou sans session = not_started)
        $where = ["p.cabinet_id = ?"];
        $params = [$cabinetId];

        if ($filterDossier > 0) {
            $where[] = "p.dossier_id = ?";
            $params[] = $filterDossier;
        }
        if ($filterVolet !== '') {
            $where[] = "p.volet = ?";
            $params[] = $filterVolet;
        }

        $whereClause = implode(' AND ', $where);

        $sql = "
            SELECT p.id AS period_id, p.volet, p.frequency, p.year, p.month, p.quarter,
                   p.status AS period_status, p.deadline,
                   d.id AS dossier_id, d.ref AS dossier_ref, d.label AS dossier_label,
                   c.name AS client_name,
                   ps.id AS session_id, ps.status AS session_status, ps.progress,
                   ps.assigned_to, ps.started_at, ps.last_activity_at, ps.completed_at, ps.invoice_id,
                   u.first_name AS assigned_first, u.last_name AS assigned_last,
                   (SELECT COUNT(*) FROM document_requests dr WHERE dr.period_id = p.id) AS docs_total,
                   (SELECT COUNT(*) FROM document_requests dr WHERE dr.period_id = p.id AND dr.status IN ('received','validated')) AS docs_received,
                   (SELECT COUNT(*) FROM production_entries pe WHERE pe.period_id = p.id AND pe.deleted_at IS NULL) AS entries_count
            FROM document_periods p
            LEFT JOIN dossiers d ON d.id = p.dossier_id
            LEFT JOIN clients c ON c.id = d.client_id
            LEFT JOIN production_sessions ps ON ps.period_id = p.id
            LEFT JOIN users u ON u.id = ps.assigned_to
            WHERE {$whereClause}
            ORDER BY
                CASE COALESCE(ps.status, 'not_started')
                    WHEN 'in_progress' THEN 1
                    WHEN 'paused'      THEN 2
                    WHEN 'review'      THEN 3
                    WHEN 'not_started' THEN 4
                    WHEN 'validated'   THEN 5
                    WHEN 'closed'      THEN 6
                END,
                p.deadline ASC,
                p.created_at DESC
            LIMIT 500
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rawPeriods = $stmt->fetchAll();

        // Filtre "assigned"
        if ($filterAssigned === 'me') {
            $myId = Auth::id();
            $rawPeriods = array_filter($rawPeriods, fn($p) => (int)($p['assigned_to'] ?? 0) === $myId);
        } elseif (is_numeric($filterAssigned) && (int)$filterAssigned > 0) {
            $uid = (int)$filterAssigned;
            $rawPeriods = array_filter($rawPeriods, fn($p) => (int)($p['assigned_to'] ?? 0) === $uid);
        }

        // Grouper par statut session
        $columns = [
            'not_started' => ['label' => '🔓 À démarrer',   'color' => '#9e9e9e', 'periods' => []],
            'in_progress' => ['label' => '⚙️ En saisie',    'color' => '#2196f3', 'periods' => []],
            'paused'      => ['label' => '⏸ En pause',      'color' => '#ff9800', 'periods' => []],
            'review'      => ['label' => '👁 En revue',      'color' => '#9c27b0', 'periods' => []],
            'validated'   => ['label' => '✅ Validée',       'color' => '#4caf50', 'periods' => []],
            'closed'      => ['label' => '🔒 Clôturée',      'color' => '#607d8b', 'periods' => []],
        ];

        foreach ($rawPeriods as $p) {
            $status = $p['session_status'] ?? 'not_started';
            if (isset($columns[$status])) {
                $columns[$status]['periods'][] = $p;
            }
        }

        // Limite par colonne (réutilise le setting global défini par super admin)
        $colLimit = 25;
        if (class_exists('PlatformSettings')) {
            try { $colLimit = max(5, min(200, PlatformSettings::getInt('default_per_page', 25))); }
            catch (Throwable $e) {}
        }

        // Slice chaque colonne pour ne garder que $colLimit éléments + flag hasMore
        $columnTotals = [];
        $columnHasMore = [];
        foreach ($columns as $key => &$col) {
            $columnTotals[$key] = count($col['periods']);
            $columnHasMore[$key] = $columnTotals[$key] > $colLimit;
            if ($columnHasMore[$key]) {
                $col['periods'] = array_slice($col['periods'], 0, $colLimit);
            }
        }
        unset($col);

        // Dossiers (pour filtre)
        $dossiersStmt = $db->prepare("
            SELECT id, ref, label
            FROM dossiers
            WHERE cabinet_id = ? AND status = 'actif' AND deleted_at IS NULL
            ORDER BY label
        ");
        $dossiersStmt->execute([$cabinetId]);
        $dossiers = $dossiersStmt->fetchAll();

        // Collaborateurs (pour filtre)
        $collabStmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.cabinet_id = ? AND u.status = 'active' AND u.deleted_at IS NULL
              AND r.name IN ('cabinet_admin','expert','senior','collaborateur')
            ORDER BY u.first_name
        ");
        $collabStmt->execute([$cabinetId]);
        $collaborateurs = $collabStmt->fetchAll();

        // Stats globales (utilisent les vrais totaux avant slice)
        $stats = [
            'not_started' => $columnTotals['not_started'] ?? 0,
            'in_progress' => $columnTotals['in_progress'] ?? 0,
            'paused'      => $columnTotals['paused'] ?? 0,
            'review'      => $columnTotals['review'] ?? 0,
            'validated'   => $columnTotals['validated'] ?? 0,
            'closed'      => $columnTotals['closed'] ?? 0,
        ];

        $pageTitle = 'Production';
        ob_start();
        include APP_PATH . '/Views/production/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Vue LISTE paginée des périodes (filtrable par statut).
     * Déclenchée par ?view=list, généralement depuis le bouton "Voir tout" du Kanban.
     */
    private function indexList(\PDO $db, int $cabinetId, int $filterDossier, string $filterAssigned, string $filterVolet, string $filterStatus, string $filterInvoiced = ''): void
    {
        // Construction du WHERE
        $where = ["p.cabinet_id = ?"];
        $params = [$cabinetId];

        if ($filterDossier > 0) {
            $where[] = "p.dossier_id = ?";
            $params[] = $filterDossier;
        }
        if ($filterVolet !== '') {
            $where[] = "p.volet = ?";
            $params[] = $filterVolet;
        }
        // Filtre par statut session (le défaut 'not_started' couvre les périodes sans session)
        $allowedStatuses = ['not_started', 'in_progress', 'paused', 'review', 'validated', 'closed'];
        if (in_array($filterStatus, $allowedStatuses, true)) {
            if ($filterStatus === 'not_started') {
                // Sans session OU session.status = 'not_started'
                $where[] = "(ps.status IS NULL OR ps.status = 'not_started')";
            } else {
                $where[] = "ps.status = ?";
                $params[] = $filterStatus;
            }
        }
        // Filtre "assigned" (au niveau SQL pour pouvoir paginer correctement)
        if ($filterAssigned === 'me') {
            $where[] = "ps.assigned_to = ?";
            $params[] = Auth::id();
        } elseif (is_numeric($filterAssigned) && (int)$filterAssigned > 0) {
            $where[] = "ps.assigned_to = ?";
            $params[] = (int)$filterAssigned;
        }
        // Lot 3 : filtre par état facturation
        if ($filterInvoiced === 'yes') {
            $where[] = "ps.invoice_id IS NOT NULL";
        } elseif ($filterInvoiced === 'no') {
            // Périodes validées non encore facturées
            $where[] = "ps.invoice_id IS NULL AND ps.status = 'validated'";
        }
        $whereClause = implode(' AND ', $where);

        // Compter le total pour pagination
        $countSql = "SELECT COUNT(*)
                     FROM document_periods p
                     LEFT JOIN dossiers d ON d.id = p.dossier_id
                     LEFT JOIN production_sessions ps ON ps.period_id = p.id
                     WHERE {$whereClause}";
        $cntStmt = $db->prepare($countSql);
        $cntStmt->execute($params);
        $totalPeriods = (int)$cntStmt->fetchColumn();

        $pagination = new Pagination($totalPeriods);

        // Récupérer la page courante
        $sql = "
            SELECT p.id AS period_id, p.volet, p.frequency, p.year, p.month, p.quarter,
                   p.status AS period_status, p.deadline,
                   d.id AS dossier_id, d.ref AS dossier_ref, d.label AS dossier_label,
                   c.name AS client_name,
                   ps.id AS session_id, ps.status AS session_status, ps.progress,
                   ps.assigned_to, ps.started_at, ps.last_activity_at, ps.completed_at, ps.invoice_id,
                   u.first_name AS assigned_first, u.last_name AS assigned_last,
                   (SELECT COUNT(*) FROM document_requests dr WHERE dr.period_id = p.id) AS docs_total,
                   (SELECT COUNT(*) FROM document_requests dr WHERE dr.period_id = p.id AND dr.status IN ('received','validated')) AS docs_received,
                   (SELECT COUNT(*) FROM production_entries pe WHERE pe.period_id = p.id AND pe.deleted_at IS NULL) AS entries_count
            FROM document_periods p
            LEFT JOIN dossiers d ON d.id = p.dossier_id
            LEFT JOIN clients c ON c.id = d.client_id
            LEFT JOIN production_sessions ps ON ps.period_id = p.id
            LEFT JOIN users u ON u.id = ps.assigned_to
            WHERE {$whereClause}
            ORDER BY p.deadline ASC, p.created_at DESC
            LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $periods = $stmt->fetchAll();

        // Dossiers (filtre)
        $dossiersStmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND status = 'actif' AND deleted_at IS NULL ORDER BY label");
        $dossiersStmt->execute([$cabinetId]);
        $dossiers = $dossiersStmt->fetchAll();

        // Collaborateurs (filtre)
        $collabStmt = $db->prepare("SELECT u.id, u.first_name, u.last_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.cabinet_id = ? AND u.status = 'active' AND u.deleted_at IS NULL AND r.name IN ('cabinet_admin','expert','senior','collaborateur') ORDER BY u.first_name");
        $collabStmt->execute([$cabinetId]);
        $collaborateurs = $collabStmt->fetchAll();

        // Libellés statuts pour l'affichage
        $statusLabels = [
            'not_started' => '🔓 À démarrer',
            'in_progress' => '⚙️ En saisie',
            'paused'      => '⏸ En pause',
            'review'      => '👁 En revue',
            'validated'   => '✅ Validée',
            'closed'      => '🔒 Clôturée',
        ];
        $statusColors = [
            'not_started' => '#9e9e9e',
            'in_progress' => '#2196f3',
            'paused'      => '#ff9800',
            'review'      => '#9c27b0',
            'validated'   => '#4caf50',
            'closed'      => '#607d8b',
        ];

        $pageTitle = 'Production — Vue liste';
        ob_start();
        include APP_PATH . '/Views/production/list.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Démarrer une session de travail sur une période (POST).
     * Crée une production_session si elle n'existe pas, ou la réassigne.
     */
    public function startSession(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $periodId = inputInt('period_id');

        if (!$periodId) {
            flash('error', 'Période invalide.');
            redirect('/production');
        }

        // Vérifier que la période appartient bien au cabinet
        $periodStmt = $db->prepare("SELECT dossier_id FROM document_periods WHERE id = ? AND cabinet_id = ?");
        $periodStmt->execute([$periodId, $cabinetId]);
        $period = $periodStmt->fetch();
        if (!$period) {
            flash('error', 'Période introuvable.');
            redirect('/production');
        }

        // Vérifier / créer la session
        $sessStmt = $db->prepare("SELECT * FROM production_sessions WHERE period_id = ? AND cabinet_id = ?");
        $sessStmt->execute([$periodId, $cabinetId]);
        $session = $sessStmt->fetch();

        if (!$session) {
            // Créer
            $db->prepare("
                INSERT INTO production_sessions
                (cabinet_id, period_id, dossier_id, assigned_to, status, started_at, last_activity_at, created_at)
                VALUES (?, ?, ?, ?, 'in_progress', NOW(), NOW(), NOW())
            ")->execute([$cabinetId, $periodId, $period['dossier_id'], $userId]);
            $sessionId = (int)$db->lastInsertId();
            Audit::log('production_session_started', 'production_session', $sessionId);
            flash('success', '✅ Session démarrée. Bonne saisie !');
        } else {
            // Réassigner / reprendre
            $db->prepare("
                UPDATE production_sessions
                SET assigned_to = ?, status = 'in_progress', last_activity_at = NOW()
                WHERE id = ? AND cabinet_id = ?
            ")->execute([$userId, $session['id'], $cabinetId]);
            $sessionId = (int)$session['id'];
            Audit::log('production_session_resumed', 'production_session', $sessionId);
            flash('success', '✅ Session reprise.');
        }

        // Redirection vers la saisie (sera créée en Partie 2)
        redirect('/production/show?session_id=' . $sessionId);
    }

    /**
     * Page détail : saisie Excel-like d'une session.
     */
    public function show(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $sessionId = inputInt('session_id');

        if (!$sessionId) {
            redirect('/production');
        }

        // Charger session + contexte
        $stmt = $db->prepare("
            SELECT ps.*,
                   p.volet, p.frequency, p.year, p.month, p.quarter, p.deadline,
                   d.id AS dossier_id, d.ref AS dossier_ref, d.label AS dossier_label,
                   c.id AS client_id, c.name AS client_name, c.ice AS client_ice,
                   u.first_name AS assigned_first, u.last_name AS assigned_last
            FROM production_sessions ps
            LEFT JOIN document_periods p ON p.id = ps.period_id
            LEFT JOIN dossiers d ON d.id = ps.dossier_id
            LEFT JOIN clients c ON c.id = d.client_id
            LEFT JOIN users u ON u.id = ps.assigned_to
            WHERE ps.id = ? AND ps.cabinet_id = ?
        ");
        $stmt->execute([$sessionId, $cabinetId]);
        $session = $stmt->fetch();

        if (!$session) {
            flash('error', 'Session introuvable.');
            redirect('/production');
        }

        // Mettre à jour last_activity_at si session active
        if (in_array($session['status'], ['in_progress', 'paused'], true)) {
            $db->prepare("UPDATE production_sessions SET last_activity_at = NOW() WHERE id = ?")
               ->execute([$sessionId]);
        }

        // Charger les entries groupées par section
        $entriesStmt = $db->prepare("
            SELECT pe.*,
                   tr.label AS tax_rate_label
            FROM production_entries pe
            LEFT JOIN tax_rates tr ON tr.id = pe.tax_rate_id
            WHERE pe.session_id = ? AND pe.deleted_at IS NULL
            ORDER BY pe.section ASC, pe.line_no ASC, pe.id ASC
        ");
        $entriesStmt->execute([$sessionId]);
        $allEntries = $entriesStmt->fetchAll();

        $entriesBySection = ['ventes' => [], 'achats' => []];
        foreach ($allEntries as $e) {
            $sec = $e['section'];
            if (!isset($entriesBySection[$sec])) $entriesBySection[$sec] = [];
            $entriesBySection[$sec][] = $e;
        }

        // Charger taux TVA actifs du cabinet
        $taxRates = TaxRateController::getActiveRates($cabinetId);

        // Documents disponibles pour cette période (pour référence visuelle)
        $docsStmt = $db->prepare("
            SELECT dr.id, dr.status AS req_status, dr.file_count,
                   cat.label AS cat_label, cat.icon AS cat_icon, cat.code AS cat_code
            FROM document_requests dr
            LEFT JOIN document_categories cat ON cat.id = dr.category_id
            WHERE dr.period_id = ?
            ORDER BY cat.sort_order, cat.label
        ");
        $docsStmt->execute([$session['period_id']]);
        $docRequests = $docsStmt->fetchAll();

        $isReadOnly = in_array($session['status'], ['validated', 'closed'], true);

        // Compter les saisies clients reçues pour cette période (pour afficher alerte)
        $clientSaisiesStmt = $db->prepare("
            SELECT section, status, COUNT(*) AS nb
            FROM client_entries
            WHERE cabinet_id = ? AND period_id = ? AND dossier_id = ?
              AND deleted_at IS NULL
            GROUP BY section, status
        ");
        $clientSaisiesStmt->execute([$cabinetId, $session['period_id'], $session['dossier_id']]);
        $clientSaisies = [];
        foreach ($clientSaisiesStmt->fetchAll() as $r) {
            $clientSaisies[$r['section']][$r['status']] = (int)$r['nb'];
        }

        $pageTitle = 'Saisie — ' . ($session['dossier_ref'] ?? 'Session');
        ob_start();
        include APP_PATH . '/Views/production/show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * API AJAX : sauvegarde des lignes d'une section.
     *
     * Reçoit en POST JSON :
     *   {
     *     "session_id": 123,
     *     "section": "ventes",
     *     "entries": [ {id, date_piece, reference, tiers, ...}, ... ]
     *   }
     *
     * Retourne :
     *   { "success": true, "saved": 5, "errors": [] }
     */
    public function apiSave(): void
    {
        $this->checkAccess();
        header('Content-Type: application/json; charset=utf-8');

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        // Lire JSON body
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);

        if (!is_array($payload)) {
            echo json_encode(['success' => false, 'error' => 'Payload invalide']);
            return;
        }

        $sessionId = (int)($payload['session_id'] ?? 0);
        $section   = $payload['section'] ?? '';
        $entries   = $payload['entries'] ?? [];

        if (!$sessionId || !in_array($section, ['ventes','achats','banque','caisse','paie','immo','autre'], true)) {
            echo json_encode(['success' => false, 'error' => 'Paramètres invalides']);
            return;
        }

        // Vérifier session
        $sStmt = $db->prepare("SELECT id, period_id, dossier_id, status FROM production_sessions WHERE id = ? AND cabinet_id = ?");
        $sStmt->execute([$sessionId, $cabinetId]);
        $session = $sStmt->fetch();

        if (!$session) {
            echo json_encode(['success' => false, 'error' => 'Session introuvable']);
            return;
        }

        if (in_array($session['status'], ['validated','closed'], true)) {
            echo json_encode(['success' => false, 'error' => 'Session verrouillée (validée ou clôturée)']);
            return;
        }

        $saved = 0;
        $errors = [];

        // Supprimer les anciennes lignes de cette section puis recréer
        // (plus simple que gérer les diffs ligne par ligne)
        $db->prepare("DELETE FROM production_entries WHERE session_id = ? AND section = ?")
           ->execute([$sessionId, $section]);

        $insertStmt = $db->prepare("
            INSERT INTO production_entries
            (cabinet_id, session_id, period_id, dossier_id, section, line_no,
             date_piece, reference, tiers, tiers_ice, description,
             montant_ht, taux_tva, montant_tva, montant_ttc,
             tax_rate_id, notes, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $lineNo = 0;
        foreach ($entries as $e) {
            $lineNo++;

            // Normaliser/nettoyer les valeurs
            $datePiece = !empty($e['date_piece']) ? $e['date_piece'] : null;
            $reference = trim((string)($e['reference'] ?? ''));
            $tiers     = trim((string)($e['tiers'] ?? ''));
            $tiersIce  = trim((string)($e['tiers_ice'] ?? ''));
            $description = trim((string)($e['description'] ?? ''));
            $montantHt   = (float)($e['montant_ht'] ?? 0);
            $tauxTva     = (float)($e['taux_tva'] ?? 20);
            $montantTva  = round($montantHt * $tauxTva / 100, 2);
            $montantTtc  = round($montantHt + $montantTva, 2);
            $taxRateId   = !empty($e['tax_rate_id']) ? (int)$e['tax_rate_id'] : null;
            $notes       = trim((string)($e['notes'] ?? ''));

            // Ignorer les lignes totalement vides (pas de tiers ni montant ni reference)
            if (empty($tiers) && empty($reference) && $montantHt == 0 && empty($description)) {
                continue;
            }

            try {
                $insertStmt->execute([
                    $cabinetId,
                    $sessionId,
                    $session['period_id'],
                    $session['dossier_id'],
                    $section,
                    $lineNo,
                    $datePiece,
                    $reference,
                    $tiers,
                    $tiersIce,
                    $description,
                    $montantHt,
                    $tauxTva,
                    $montantTva,
                    $montantTtc,
                    $taxRateId,
                    $notes,
                    $userId,
                ]);
                $saved++;
            } catch (Exception $ex) {
                $errors[] = 'Ligne ' . $lineNo . ': ' . $ex->getMessage();
            }
        }

        // Mettre à jour la session
        // Calculer progression = nombre de lignes non vides (>= 20 lignes = 100%)
        $totalCountStmt = $db->prepare("SELECT COUNT(*) FROM production_entries WHERE session_id = ? AND deleted_at IS NULL");
        $totalCountStmt->execute([$sessionId]);
        $totalLines = (int)$totalCountStmt->fetchColumn();
        $progress = min(100, (int)round($totalLines * 5));  // approx : 5% par ligne, cap 100%

        $db->prepare("
            UPDATE production_sessions
            SET status = CASE WHEN status = 'not_started' THEN 'in_progress' ELSE status END,
                progress = ?,
                last_activity_at = NOW(),
                updated_at = NOW()
            WHERE id = ? AND cabinet_id = ?
        ")->execute([$progress, $sessionId, $cabinetId]);

        echo json_encode([
            'success'     => empty($errors),
            'saved'       => $saved,
            'total_lines' => $totalLines,
            'progress'    => $progress,
            'errors'      => $errors,
            'timestamp'   => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * API AJAX : résumé calculé (totaux, par taux, etc.).
     */
    public function apiSummary(): void
    {
        $this->checkAccess();
        header('Content-Type: application/json; charset=utf-8');

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $sessionId = inputInt('session_id');

        if (!$sessionId) {
            echo json_encode(['success' => false, 'error' => 'Session invalide']);
            return;
        }

        // Totaux par section
        $stmt = $db->prepare("
            SELECT section,
                   COUNT(*) AS line_count,
                   SUM(montant_ht) AS total_ht,
                   SUM(montant_tva) AS total_tva,
                   SUM(montant_ttc) AS total_ttc
            FROM production_entries
            WHERE session_id = ? AND cabinet_id = ? AND deleted_at IS NULL
            GROUP BY section
        ");
        $stmt->execute([$sessionId, $cabinetId]);
        $bySection = $stmt->fetchAll();

        // Totaux par taux
        $stmtT = $db->prepare("
            SELECT section, taux_tva,
                   COUNT(*) AS line_count,
                   SUM(montant_ht) AS total_ht,
                   SUM(montant_tva) AS total_tva
            FROM production_entries
            WHERE session_id = ? AND cabinet_id = ? AND deleted_at IS NULL
            GROUP BY section, taux_tva
            ORDER BY section, taux_tva
        ");
        $stmtT->execute([$sessionId, $cabinetId]);
        $byRate = $stmtT->fetchAll();

        // TVA à payer = TVA collectée (ventes) - TVA déductible (achats)
        $tvaVentes = 0;
        $tvaAchats = 0;
        foreach ($bySection as $r) {
            if ($r['section'] === 'ventes') $tvaVentes = (float)$r['total_tva'];
            if ($r['section'] === 'achats') $tvaAchats = (float)$r['total_tva'];
        }

        echo json_encode([
            'success'       => true,
            'by_section'    => $bySection,
            'by_rate'       => $byRate,
            'tva_ventes'    => $tvaVentes,
            'tva_achats'    => $tvaAchats,
            'tva_a_payer'   => round($tvaVentes - $tvaAchats, 2),
        ]);
    }

    // ========================================================================
    // EXPORTS
    // ========================================================================

    /**
     * Charge les données complètes d'une session pour export.
     */
    private function loadSessionForExport(int $sessionId): ?array
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("
            SELECT ps.*,
                   p.volet, p.frequency, p.year, p.month, p.quarter,
                   d.ref AS dossier_ref, d.label AS dossier_label,
                   c.name AS client_name, c.ice AS client_ice,
                   cab.name AS cabinet_name
            FROM production_sessions ps
            LEFT JOIN document_periods p ON p.id = ps.period_id
            LEFT JOIN dossiers d ON d.id = ps.dossier_id
            LEFT JOIN clients c ON c.id = d.client_id
            LEFT JOIN cabinets cab ON cab.id = ps.cabinet_id
            WHERE ps.id = ? AND ps.cabinet_id = ?
        ");
        $stmt->execute([$sessionId, $cabinetId]);
        $session = $stmt->fetch();
        if (!$session) return null;

        // Entries
        $e = $db->prepare("
            SELECT *
            FROM production_entries
            WHERE session_id = ? AND cabinet_id = ? AND deleted_at IS NULL
            ORDER BY section ASC, line_no ASC, id ASC
        ");
        $e->execute([$sessionId, $cabinetId]);
        $allEntries = $e->fetchAll();

        $entriesBySection = ['ventes' => [], 'achats' => []];
        foreach ($allEntries as $entry) {
            $sec = $entry['section'];
            if (!isset($entriesBySection[$sec])) $entriesBySection[$sec] = [];
            $entriesBySection[$sec][] = $entry;
        }

        return [
            'session' => $session,
            'entries' => $entriesBySection,
        ];
    }

    /**
     * Formate le label de période.
     */
    private function formatPeriodLabel(array $session): string
    {
        $voletLabels = ['tva' => 'TVA', 'bilan' => 'Bilan', 'social' => 'Social', 'autre' => 'Autre'];
        $volet = $voletLabels[$session['volet']] ?? ucfirst($session['volet']);

        if ($session['frequency'] === 'monthly' && $session['month']) {
            $moisNoms = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
            return $volet . ' ' . ($moisNoms[(int)$session['month']] ?? '') . ' ' . $session['year'];
        }
        if ($session['frequency'] === 'quarterly' && $session['quarter']) {
            return $volet . ' T' . (int)$session['quarter'] . ' ' . $session['year'];
        }
        return $volet . ' ' . $session['year'];
    }

    /**
     * Export XLSX multi-onglets.
     */
    public function exportXlsx(): void
    {
        $this->checkAccess();
        $sessionId = inputInt('session_id');
        if (!$sessionId) redirect('/production');

        $data = $this->loadSessionForExport($sessionId);
        if (!$data) {
            flash('error', 'Session introuvable.');
            redirect('/production');
        }

        $session = $data['session'];
        $entries = $data['entries'];
        $periodLabel = $this->formatPeriodLabel($session);
        $clientName = $session['client_name'] ?? 'Client';

        $xlsx = new XlsxWriter();

        // --- Onglet Ventes ---
        $ventesRows = [
            ['N°', 'Date', 'Client', 'ICE', 'Réf. Facture', 'Montant HT', 'Taux TVA', 'Montant TVA', 'Montant TTC']
        ];
        $totalHtV = 0; $totalTvaV = 0; $totalTtcV = 0;
        foreach ($entries['ventes'] as $i => $e) {
            $ventesRows[] = [
                $i + 1,
                !empty($e['date_piece']) && $e['date_piece'] !== '0000-00-00' ? $e['date_piece'] : '',
                $e['tiers'] ?? '',
                $e['tiers_ice'] ?? '',
                $e['reference'] ?? '',
                (float)$e['montant_ht'],
                (float)$e['taux_tva'] . '%',
                (float)$e['montant_tva'],
                (float)$e['montant_ttc'],
            ];
            $totalHtV  += (float)$e['montant_ht'];
            $totalTvaV += (float)$e['montant_tva'];
            $totalTtcV += (float)$e['montant_ttc'];
        }
        $ventesRows[] = ['', '', '', '', 'TOTAL VENTES', round($totalHtV, 2), '', round($totalTvaV, 2), round($totalTtcV, 2)];
        $xlsx->addSheet('Ventes', $ventesRows);

        // --- Onglet Achats ---
        $achatsRows = [
            ['N°', 'Date', 'Fournisseur', 'ICE', 'Réf. Facture', 'Montant HT', 'Taux TVA', 'Montant TVA', 'Montant TTC']
        ];
        $totalHtA = 0; $totalTvaA = 0; $totalTtcA = 0;
        foreach ($entries['achats'] as $i => $e) {
            $achatsRows[] = [
                $i + 1,
                !empty($e['date_piece']) && $e['date_piece'] !== '0000-00-00' ? $e['date_piece'] : '',
                $e['tiers'] ?? '',
                $e['tiers_ice'] ?? '',
                $e['reference'] ?? '',
                (float)$e['montant_ht'],
                (float)$e['taux_tva'] . '%',
                (float)$e['montant_tva'],
                (float)$e['montant_ttc'],
            ];
            $totalHtA  += (float)$e['montant_ht'];
            $totalTvaA += (float)$e['montant_tva'];
            $totalTtcA += (float)$e['montant_ttc'];
        }
        $achatsRows[] = ['', '', '', '', 'TOTAL ACHATS', round($totalHtA, 2), '', round($totalTvaA, 2), round($totalTtcA, 2)];
        $xlsx->addSheet('Achats', $achatsRows);

        // --- Onglet Résumé ---
        $tvaPayer = round($totalTvaV - $totalTvaA, 2);
        $resumeRows = [
            ['CABINET', $session['cabinet_name'] ?? '', '', ''],
            ['CLIENT', $clientName, 'ICE', $session['client_ice'] ?? ''],
            ['DOSSIER', $session['dossier_ref'] ?? '', '', ''],
            ['PÉRIODE', $periodLabel, '', ''],
            ['DATE EDITION', date('d/m/Y H:i'), '', ''],
            ['', '', '', ''],
            ['SYNTHÈSE TVA', '', '', ''],
            ['TVA collectée (Ventes)', round($totalTvaV, 2), 'MAD', ''],
            ['TVA déductible (Achats)', round($totalTvaA, 2), 'MAD', ''],
            [$tvaPayer >= 0 ? 'TVA à décaisser' : 'Crédit de TVA', abs($tvaPayer), 'MAD', ''],
            ['', '', '', ''],
            ['TOTAUX', 'HT', 'TVA', 'TTC'],
            ['Ventes', round($totalHtV, 2), round($totalTvaV, 2), round($totalTtcV, 2)],
            ['Achats', round($totalHtA, 2), round($totalTvaA, 2), round($totalTtcA, 2)],
        ];

        // Ajouter ventilation par taux
        $resumeRows[] = ['', '', '', ''];
        $resumeRows[] = ['VENTILATION PAR TAUX', '', '', ''];
        $resumeRows[] = ['Section', 'Taux', 'Base HT', 'TVA'];

        $db = Database::getInstance();
        $rateStmt = $db->prepare("
            SELECT section, taux_tva, SUM(montant_ht) AS ht, SUM(montant_tva) AS tva
            FROM production_entries
            WHERE session_id = ? AND deleted_at IS NULL
            GROUP BY section, taux_tva
            ORDER BY section, taux_tva
        ");
        $rateStmt->execute([$sessionId]);
        foreach ($rateStmt->fetchAll() as $r) {
            $resumeRows[] = [
                ucfirst($r['section']),
                (float)$r['taux_tva'] . '%',
                round((float)$r['ht'], 2),
                round((float)$r['tva'], 2),
            ];
        }

        $xlsx->addSheet('Resume', $resumeRows);

        // --- Télécharger ---
        $filename = 'Production_' . preg_replace('/[^a-zA-Z0-9]/', '_', $session['dossier_ref'] ?? 'export')
                  . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $periodLabel)
                  . '.xlsx';

        Audit::log('production_export_xlsx', 'production_session', $sessionId);
        $xlsx->download($filename);
    }

    /**
     * Export CSV : un fichier par section (ou le tout zippé).
     */
    public function exportCsv(): void
    {
        $this->checkAccess();
        $sessionId = inputInt('session_id');
        $section = input('section', 'ventes');

        if (!$sessionId || !in_array($section, ['ventes', 'achats'], true)) {
            redirect('/production');
        }

        $data = $this->loadSessionForExport($sessionId);
        if (!$data) {
            flash('error', 'Session introuvable.');
            redirect('/production');
        }

        $session = $data['session'];
        $entries = $data['entries'][$section] ?? [];
        $periodLabel = $this->formatPeriodLabel($session);

        $filename = $section . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $session['dossier_ref'] ?? 'export')
                  . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $periodLabel)
                  . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        // BOM UTF-8 pour Excel
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');

        // Headers
        $label = $section === 'ventes' ? 'Client' : 'Fournisseur';
        fputcsv($out, ['N°', 'Date', $label, 'ICE', 'Réf. Facture', 'Montant HT', 'Taux TVA', 'Montant TVA', 'Montant TTC'], ';');

        // Lignes
        $totalHt = 0; $totalTva = 0; $totalTtc = 0;
        foreach ($entries as $i => $e) {
            fputcsv($out, [
                $i + 1,
                !empty($e['date_piece']) && $e['date_piece'] !== '0000-00-00' ? $e['date_piece'] : '',
                $e['tiers'] ?? '',
                $e['tiers_ice'] ?? '',
                $e['reference'] ?? '',
                number_format((float)$e['montant_ht'], 2, ',', ''),
                number_format((float)$e['taux_tva'], 2, ',', '') . '%',
                number_format((float)$e['montant_tva'], 2, ',', ''),
                number_format((float)$e['montant_ttc'], 2, ',', ''),
            ], ';');
            $totalHt  += (float)$e['montant_ht'];
            $totalTva += (float)$e['montant_tva'];
            $totalTtc += (float)$e['montant_ttc'];
        }

        // Total
        fputcsv($out, ['', '', '', '', 'TOTAL',
            number_format($totalHt, 2, ',', ''),
            '',
            number_format($totalTva, 2, ',', ''),
            number_format($totalTtc, 2, ',', ''),
        ], ';');

        fclose($out);
        Audit::log('production_export_csv', 'production_session', $sessionId, null, ['section' => $section]);
        exit;
    }

    /**
     * Export PDF : page imprimable récapitulative.
     */
    public function exportPdf(): void
    {
        $this->checkAccess();
        $sessionId = inputInt('session_id');
        if (!$sessionId) redirect('/production');

        $data = $this->loadSessionForExport($sessionId);
        if (!$data) {
            flash('error', 'Session introuvable.');
            redirect('/production');
        }

        $session = $data['session'];
        $entries = $data['entries'];
        $periodLabel = $this->formatPeriodLabel($session);

        // Calculs
        $totalHtV = 0; $totalTvaV = 0; $totalTtcV = 0;
        foreach ($entries['ventes'] as $e) {
            $totalHtV  += (float)$e['montant_ht'];
            $totalTvaV += (float)$e['montant_tva'];
            $totalTtcV += (float)$e['montant_ttc'];
        }
        $totalHtA = 0; $totalTvaA = 0; $totalTtcA = 0;
        foreach ($entries['achats'] as $e) {
            $totalHtA  += (float)$e['montant_ht'];
            $totalTvaA += (float)$e['montant_tva'];
            $totalTtcA += (float)$e['montant_ttc'];
        }
        $tvaPayer = round($totalTvaV - $totalTvaA, 2);

        Audit::log('production_export_pdf', 'production_session', $sessionId);

        // Page autonome imprimable (pas de layout global — dédié à l'impression)
        include APP_PATH . '/Views/production/print-pdf.php';
        exit;
    }

    /**
     * Mettre en pause / reprendre / valider une session.
     */
    public function updateStatus(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $sessionId = inputInt('session_id');
        $newStatus = input('status', '');

        $allowed = ['in_progress','paused','review','validated','closed'];
        if (!$sessionId || !in_array($newStatus, $allowed, true)) {
            flash('error', 'Statut invalide.');
            redirect('/production');
        }

        $updates = ['status' => $newStatus];

        if ($newStatus === 'validated') {
            $updates['validated_at'] = date('Y-m-d H:i:s');
            $updates['validated_by'] = Auth::id();
        }
        if ($newStatus === 'in_progress' || $newStatus === 'paused') {
            $updates['last_activity_at'] = date('Y-m-d H:i:s');
        }

        // Construction UPDATE dynamique
        $sets = [];
        $params = [];
        foreach ($updates as $k => $v) {
            $sets[] = "$k = ?";
            $params[] = $v;
        }
        $params[] = $sessionId;
        $params[] = $cabinetId;

        $db->prepare("UPDATE production_sessions SET " . implode(', ', $sets) . " WHERE id = ? AND cabinet_id = ?")
           ->execute($params);

        Audit::log('production_session_status_changed', 'production_session', $sessionId, null, ['new_status' => $newStatus]);
        flash('success', '✅ Statut mis à jour.');
        redirect('/production');
    }

    // ============================================================
    // LOT 2 — FACTURATION DEPUIS UNE PÉRIODE PRODUCTION
    // ============================================================

    /**
     * Affiche le formulaire de confirmation pour générer une facture
     * depuis une période production validée.
     * GET /production/invoice-form?session_id=X
     */
    public function invoicePeriodForm(): void
    {
        $this->checkAccess();
        $sessionId = inputInt('session_id');
        if ($sessionId <= 0) {
            flash('error', 'Identifiant de session invalide.');
            redirect('/production');
        }

        // Vérification + récupération des valeurs pré-remplies
        $check = ProductionToInvoice::canInvoiceSession($sessionId);
        if (!$check['can_invoice']) {
            flash('error', '❌ ' . $check['reason']);
            redirect('/production');
        }

        $prefill = ProductionToInvoice::buildPrefill($sessionId);
        if (!$prefill) {
            flash('error', 'Période production introuvable.');
            redirect('/production');
        }

        // Charger le client pour affichage complet
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $stmt = $db->prepare("SELECT id, name, ice, address, city FROM clients WHERE id = ? AND cabinet_id = ? LIMIT 1");
        $stmt->execute([$prefill['client_id'], $cabinetId]);
        $client = $stmt->fetch() ?: [];

        $pageTitle = 'Facturer la période — ' . $prefill['period_label'];
        ob_start();
        include APP_PATH . '/Views/production/invoice-form.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Génère effectivement la facture en brouillon depuis la période validée.
     * POST /production/invoice-create
     */
    public function invoicePeriodCreate(): void
    {
        $this->checkAccess();
        Csrf::validate();

        $sessionId = inputInt('session_id');
        if ($sessionId <= 0) {
            flash('error', 'Identifiant invalide.');
            redirect('/production');
        }

        // Récupérer les valeurs surchargées (l'utilisateur peut avoir modifié le montant ou l'objet)
        $overrides = [
            'unit_price'  => (float)inputFloat('unit_price', 0),
            'tva_rate'    => (float)inputFloat('tva_rate', 20),
            'object_text' => trim((string)input('object_text', '')),
            'description' => trim((string)input('description', '')),
        ];

        // Validation basique
        if ($overrides['unit_price'] <= 0) {
            flash('error', '❌ Le montant doit être supérieur à 0.');
            redirect('/production/invoice-form?session_id=' . $sessionId);
        }
        if ($overrides['object_text'] === '') {
            flash('error', '❌ L\'objet de la facture est obligatoire.');
            redirect('/production/invoice-form?session_id=' . $sessionId);
        }

        $result = ProductionToInvoice::generateFromSession($sessionId, $overrides);
        if (!$result['ok']) {
            flash('error', '❌ ' . $result['error']);
            redirect('/production');
        }

        // Notification au responsable du cabinet (si quelqu'un d'autre a généré)
        $userId = Auth::id();
        if (class_exists('Notification') && $userId) {
            try {
                $db = Database::getInstance();
                $cabinetId = currentCabinetId();
                // Notifier les cabinet_admin (sauf l'auteur lui-même)
                $stmt = $db->prepare("SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.cabinet_id = ? AND r.name = 'cabinet_admin' AND u.id != ? AND u.status = 'active' AND u.deleted_at IS NULL");
                $stmt->execute([$cabinetId, $userId]);
                foreach ($stmt->fetchAll() as $admin) {
                    Notification::create([
                        'cabinet_id' => $cabinetId,
                        'user_id'    => (int)$admin['id'],
                        'type'       => 'invoice_generated',
                        'title'      => '💰 Nouvelle facture brouillon',
                        'message'    => 'Une facture a été générée depuis la période #' . $sessionId . '. À vérifier avant envoi.',
                        'link'       => '/facturation/show?id=' . $result['invoice_id'],
                    ]);
                }
            } catch (Throwable $e) {
                // Notification optionnelle, on ne fait pas échouer la création de facture
            }
        }

        flash('success', '✅ Facture brouillon créée. Vérifiez et envoyez-la au client.');
        redirect('/facturation/show?id=' . $result['invoice_id']);
    }

    // ============================================================
    // CHANTIER 2 — AUTO-GÉNÉRATION DES PÉRIODES MENSUELLES
    // ============================================================

    /**
     * Page d'aperçu : montre ce qui SERAIT créé pour le mois cible.
     * GET /production/auto-generate?year=2026&month=5
     */
    public function autoGeneratePreview(): void
    {
        $this->checkAccess();
        $cabinetId = currentCabinetId();
        $db = Database::getInstance();

        // Mois cible : par défaut le mois courant
        $year  = inputInt('year')  ?: (int)date('Y');
        $month = inputInt('month') ?: (int)date('n');
        // Bornes
        if ($year < 2020 || $year > 2030) $year = (int)date('Y');
        if ($month < 1 || $month > 12)    $month = (int)date('n');

        // Aperçu (dry-run)
        $stats = PeriodGenerator::previewForCabinet($cabinetId, $year, $month);

        // Récup config par dossier pour affichage tableau
        $stmt = $db->prepare("
            SELECT d.id, d.ref, d.label, d.status,
                   cfg.tva_frequency, cfg.has_bilan, cfg.has_social,
                   cfg.deadline_day_after, cfg.auto_create_periods
            FROM dossiers d
            LEFT JOIN dossier_document_config cfg ON cfg.dossier_id = d.id
            WHERE d.cabinet_id = ?
              AND d.deleted_at IS NULL
              AND d.status IN ('actif', 'en_cours')
            ORDER BY d.ref
        ");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        $moisFr = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
        $monthLabel = $moisFr[$month] . ' ' . $year;

        $pageTitle = 'Auto-génération des périodes — ' . $monthLabel;
        ob_start();
        include APP_PATH . '/Views/production/auto-generate.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Exécute la génération réelle.
     * POST /production/auto-generate-execute
     */
    public function autoGenerateExecute(): void
    {
        $this->checkAccess();
        Csrf::validate();

        $cabinetId = currentCabinetId();
        $year  = inputInt('year')  ?: (int)date('Y');
        $month = inputInt('month') ?: (int)date('n');
        if ($year < 2020 || $year > 2030) $year = (int)date('Y');
        if ($month < 1 || $month > 12)    $month = (int)date('n');

        $stats = PeriodGenerator::generateForCabinet($cabinetId, $year, $month, false);

        $totalCreated = $stats['tva_created'] + $stats['bilan_created'] + $stats['social_created'];
        if (!empty($stats['errors'])) {
            flash('error', '⚠️ Génération partielle. Erreurs : ' . implode(' / ', array_slice($stats['errors'], 0, 3)));
        } elseif ($totalCreated === 0) {
            flash('warning', 'ℹ️ Aucune période créée. Soit elles existent déjà, soit aucun dossier n\'est éligible pour ' . $year . '/' . $month . '.');
        } else {
            flash('success', '✅ ' . PeriodGenerator::formatStats($stats));
        }

        redirect('/production');
    }
}
