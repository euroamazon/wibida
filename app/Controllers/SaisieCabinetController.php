<?php
/**
 * SaisieCabinetController — Côté cabinet, validation des saisies clients.
 *
 * Parcours :
 *   1. Client envoie sa saisie → status='submitted'
 *   2. Cabinet ouvre /saisies-clients → liste des saisies en attente
 *   3. Clic sur une saisie → page détail avec PDF + tableau éditable
 *   4. Cabinet peut :
 *      - Modifier les lignes (erreurs IA)
 *      - Valider individuellement ou en masse → status='validated'
 *      - Rejeter avec motif → status='rejected' (retour au client)
 *      - Fusionner avec production_entries existantes
 *   5. Une fois validé : prêt pour export Excel/XML
 */
class SaisieCabinetController
{
    /**
     * Vérifie que l'utilisateur est un collaborateur cabinet (pas client).
     */
    private function requireCabinetUser(): void
    {
        $user = currentUser();
        if (!$user) {
            flash('error', 'Connexion requise.');
            redirect('/login');
        }
        // Rôles autorisés : cabinet_admin, expert, senior, collaborateur
        $allowedRoles = ['cabinet_admin', 'expert', 'senior', 'collaborateur', 'admin'];
        if (!in_array($user['role_name'] ?? '', $allowedRoles)) {
            flash('error', 'Accès réservé au cabinet.');
            redirect('/dashboard');
        }
    }

    // ========================================================================
    // LISTE DES SAISIES CLIENTS (toutes périodes, tous clients)
    // ========================================================================
    public function index(): void
    {
        $this->requireCabinetUser();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Filtres
        $statusFilter = input('status', 'submitted'); // submitted par défaut
        $dossierFilter = inputInt('dossier_id');
        $sectionFilter = input('section', '');

        $allowedStatus = ['all', 'submitted', 'validated', 'rejected'];
        if (!in_array($statusFilter, $allowedStatus)) $statusFilter = 'submitted';

        // Construire la requête
        $where = ['e.cabinet_id = ?', 'e.deleted_at IS NULL'];
        $params = [$cabinetId];

        if ($statusFilter !== 'all') {
            $where[] = 'e.status = ?';
            $params[] = $statusFilter;
        }
        if ($dossierFilter > 0) {
            $where[] = 'e.dossier_id = ?';
            $params[] = $dossierFilter;
        }
        if (!empty($sectionFilter)) {
            $where[] = 'e.section = ?';
            $params[] = $sectionFilter;
        }

        $whereSql = implode(' AND ', $where);

        // Compter le nombre total de saisies (groupes)
        $countSql = "
            SELECT COUNT(*) FROM (
                SELECT e.dossier_id, e.period_id, e.section, e.status
                FROM client_entries e
                INNER JOIN dossiers d ON d.id = e.dossier_id
                INNER JOIN clients c ON c.id = d.client_id
                INNER JOIN document_periods p ON p.id = e.period_id
                WHERE $whereSql
                GROUP BY e.dossier_id, e.period_id, e.section, e.status
            ) AS sub
        ";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $pagination = new Pagination($total);

        // Grouper par (dossier, période, section) pour afficher une "saisie" par groupe
        $sql = "
            SELECT
                e.dossier_id,
                e.period_id,
                e.section,
                e.status,
                COUNT(*) AS nb_lines,
                SUM(e.montant_ht) AS total_ht,
                SUM(e.montant_tva) AS total_tva,
                SUM(e.montant_ttc) AS total_ttc,
                MIN(e.updated_at) AS first_submitted,
                MAX(e.updated_at) AS last_updated,
                AVG(CASE WHEN e.source IN ('ai', 'ai_corrected') THEN e.ai_confidence ELSE NULL END) AS avg_confidence,
                SUM(CASE WHEN e.source IN ('ai', 'ai_corrected') THEN 1 ELSE 0 END) AS nb_ai_lines,
                d.ref AS dossier_ref,
                d.label AS dossier_label,
                c.name AS client_name,
                p.volet AS period_volet,
                p.frequency AS period_frequency,
                p.year AS period_year,
                p.month AS period_month,
                p.quarter AS period_quarter
            FROM client_entries e
            INNER JOIN dossiers d ON d.id = e.dossier_id
            INNER JOIN clients c ON c.id = d.client_id
            INNER JOIN document_periods p ON p.id = e.period_id
            WHERE $whereSql
            GROUP BY e.dossier_id, e.period_id, e.section, e.status
            ORDER BY
                CASE e.status WHEN 'submitted' THEN 1 WHEN 'rejected' THEN 2 WHEN 'validated' THEN 3 ELSE 4 END,
                last_updated DESC
            LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $saisies = $stmt->fetchAll();

        // Construire le period_label pour chaque saisie (la colonne n'existe pas en BDD)
        foreach ($saisies as &$s) {
            $s['period_label'] = self::buildPeriodLabel(
                $s['period_frequency'],
                (int)$s['period_year'],
                $s['period_month'] ? (int)$s['period_month'] : null,
                $s['period_quarter'] ? (int)$s['period_quarter'] : null,
                $s['period_volet']
            );
        }
        unset($s);

        // Compter les statuts (pour les badges en haut)
        $countStmt = $db->prepare("
            SELECT status, COUNT(DISTINCT CONCAT(dossier_id,'-',period_id,'-',section)) AS nb
            FROM client_entries
            WHERE cabinet_id = ? AND deleted_at IS NULL
            GROUP BY status
        ");
        $countStmt->execute([$cabinetId]);
        $counts = ['submitted' => 0, 'validated' => 0, 'rejected' => 0, 'draft' => 0];
        foreach ($countStmt->fetchAll() as $r) {
            $counts[$r['status']] = (int)$r['nb'];
        }

        // Liste des dossiers pour le filtre
        $dossiersStmt = $db->prepare("
            SELECT DISTINCT d.id, d.ref, d.label
            FROM client_entries e
            INNER JOIN dossiers d ON d.id = e.dossier_id
            WHERE e.cabinet_id = ? AND e.deleted_at IS NULL
            ORDER BY d.label
        ");
        $dossiersStmt->execute([$cabinetId]);
        $dossiers = $dossiersStmt->fetchAll();

        $pageTitle = 'Saisies clients';
        ob_start();
        include APP_PATH . '/Views/production/saisies-clients-list.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    // ========================================================================
    // DÉTAIL D'UNE SAISIE (vérification avant validation)
    // ========================================================================
    public function show(): void
    {
        $this->requireCabinetUser();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $periodId = inputInt('period_id');
        $section = input('section', 'ventes');
        $dossierId = inputInt('dossier_id');

        if ($periodId <= 0 || $dossierId <= 0) {
            flash('error', 'Paramètres manquants.');
            redirect('/saisies-clients');
        }

        // Infos période + dossier + client
        $infoStmt = $db->prepare("
            SELECT p.*, d.id AS did, d.ref AS dossier_ref, d.label AS dossier_label,
                   c.id AS client_id, c.name AS client_name, c.ice AS client_ice
            FROM document_periods p
            INNER JOIN dossiers d ON d.id = p.dossier_id
            INNER JOIN clients c ON c.id = d.client_id
            WHERE p.id = ? AND p.cabinet_id = ? AND d.id = ?
        ");
        $infoStmt->execute([$periodId, $cabinetId, $dossierId]);
        $period = $infoStmt->fetch();

        if (!$period) {
            flash('error', 'Période introuvable.');
            redirect('/saisies-clients');
        }

        // Construire le label (n'existe pas en colonne, à calculer)
        $period['label'] = self::buildPeriodLabel(
            $period['frequency'],
            (int)$period['year'],
            $period['month'] ? (int)$period['month'] : null,
            $period['quarter'] ? (int)$period['quarter'] : null,
            $period['volet']
        );

        // Les lignes de saisie client
        $entriesStmt = $db->prepare("
            SELECT e.*, doc.original_name AS doc_name, doc.extension AS doc_ext
            FROM client_entries e
            LEFT JOIN documents doc ON doc.id = e.document_id
            WHERE e.period_id = ? AND e.section = ? AND e.dossier_id = ?
              AND e.cabinet_id = ? AND e.deleted_at IS NULL
            ORDER BY e.line_no ASC, e.id ASC
        ");
        $entriesStmt->execute([$periodId, $section, $dossierId, $cabinetId]);
        $entries = $entriesStmt->fetchAll();

        if (empty($entries)) {
            flash('error', 'Aucune ligne de saisie trouvée.');
            redirect('/saisies-clients');
        }

        // Statut global
        $statuses = array_unique(array_column($entries, 'status'));
        $globalStatus = count($statuses) === 1 ? $statuses[0] : 'mixed';

        // Documents associés (pour preview)
        $docIds = array_filter(array_unique(array_column($entries, 'document_id')));
        $documents = [];
        if (!empty($docIds)) {
            $placeholders = implode(',', array_fill(0, count($docIds), '?'));
            $docsStmt = $db->prepare("
                SELECT id, original_name, extension, file_size
                FROM documents
                WHERE id IN ($placeholders) AND cabinet_id = ? AND deleted_at IS NULL
            ");
            $docsStmt->execute(array_merge($docIds, [$cabinetId]));
            $documents = $docsStmt->fetchAll();
        }

        // Saisies cabinet existantes (production_entries) pour proposer fusion
        $prodStmt = $db->prepare("
            SELECT pe.*, ps.id AS session_id
            FROM production_entries pe
            INNER JOIN production_sessions ps ON ps.id = pe.session_id
            WHERE ps.period_id = ? AND pe.section = ? AND pe.dossier_id = ?
              AND pe.cabinet_id = ? AND pe.deleted_at IS NULL
            ORDER BY pe.line_no
        ");
        $prodStmt->execute([$periodId, $section, $dossierId, $cabinetId]);
        $productionEntries = $prodStmt->fetchAll();

        // Totaux
        $totals = [
            'ht' => array_sum(array_column($entries, 'montant_ht')),
            'tva' => array_sum(array_column($entries, 'montant_tva')),
            'ttc' => array_sum(array_column($entries, 'montant_ttc')),
            'count' => count($entries),
        ];

        $pageTitle = "Vérification saisie — {$period['client_name']} — {$period['label']}";
        ob_start();
        include APP_PATH . '/Views/production/saisies-clients-show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    // ========================================================================
    // VALIDATION en masse (tout le batch)
    // ========================================================================
    public function validate(): void
    {
        $this->requireCabinetUser();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $periodId = inputInt('period_id');
        $section = input('section', 'ventes');
        $dossierId = inputInt('dossier_id');

        if ($periodId <= 0 || $dossierId <= 0) {
            flash('error', 'Paramètres invalides.');
            redirect('/saisies-clients');
        }

        // Vérifier appartenance
        $check = $db->prepare("
            SELECT COUNT(*) FROM client_entries
            WHERE cabinet_id = ? AND period_id = ? AND section = ? AND dossier_id = ?
              AND status = 'submitted' AND deleted_at IS NULL
        ");
        $check->execute([$cabinetId, $periodId, $section, $dossierId]);
        $nb = (int)$check->fetchColumn();

        if ($nb === 0) {
            flash('error', 'Aucune ligne à valider.');
            redirect('/saisies-clients');
        }

        // Valider
        $upd = $db->prepare("
            UPDATE client_entries
            SET status = 'validated', validated_by = ?, validated_at = NOW()
            WHERE cabinet_id = ? AND period_id = ? AND section = ? AND dossier_id = ?
              AND status = 'submitted' AND deleted_at IS NULL
        ");
        $upd->execute([$userId, $cabinetId, $periodId, $section, $dossierId]);

        // Notifier le client
        $this->notifyClient($periodId, $dossierId, $section, 'validated');

        Audit::log('saisie_client_validated', 'document_period', $periodId, null, [
            'section' => $section,
            'dossier_id' => $dossierId,
            'nb_lines' => $nb,
        ]);

        flash('success', "✅ {$nb} ligne(s) validée(s). Le client a été notifié.");
        redirect('/saisies-clients');
    }

    // ========================================================================
    // REFUS avec motif
    // ========================================================================
    public function reject(): void
    {
        $this->requireCabinetUser();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $periodId = inputInt('period_id');
        $section = input('section', 'ventes');
        $dossierId = inputInt('dossier_id');
        $reason = trim(input('reason', ''));

        if (empty($reason)) {
            flash('error', 'Veuillez préciser un motif de refus.');
            redirect('/saisies-clients/show?period_id=' . $periodId . '&section=' . $section . '&dossier_id=' . $dossierId);
        }

        $upd = $db->prepare("
            UPDATE client_entries
            SET status = 'rejected', rejected_reason = ?, validated_by = ?, validated_at = NOW()
            WHERE cabinet_id = ? AND period_id = ? AND section = ? AND dossier_id = ?
              AND status IN ('submitted', 'validated') AND deleted_at IS NULL
        ");
        $upd->execute([$reason, $userId, $cabinetId, $periodId, $section, $dossierId]);
        $nb = $upd->rowCount();

        $this->notifyClient($periodId, $dossierId, $section, 'rejected', $reason);

        Audit::log('saisie_client_rejected', 'document_period', $periodId, null, [
            'section' => $section,
            'dossier_id' => $dossierId,
            'reason' => $reason,
        ]);

        flash('success', "❌ {$nb} ligne(s) refusée(s). Le client peut maintenant corriger.");
        redirect('/saisies-clients');
    }

    // ========================================================================
    // MODIFIER UNE LIGNE (avant validation)
    // ========================================================================
    public function updateLine(): void
    {
        header('Content-Type: application/json');
        $this->requireCabinetUser();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $entryId = inputInt('id');
        if ($entryId <= 0) jsonResponse(['success' => false, 'error' => 'ID invalide.'], 400);

        // Vérifier appartenance
        $check = $db->prepare("SELECT id, status FROM client_entries WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $check->execute([$entryId, $cabinetId]);
        $entry = $check->fetch();
        if (!$entry) jsonResponse(['success' => false, 'error' => 'Ligne introuvable.'], 404);

        // Interdire modification si déjà validée
        if ($entry['status'] === 'validated') {
            jsonResponse(['success' => false, 'error' => 'Ligne déjà validée, non modifiable.'], 403);
        }

        // Mise à jour des champs
        $upd = $db->prepare("
            UPDATE client_entries
            SET date_piece = ?, reference = ?, tiers = ?, tiers_ice = ?, description = ?,
                montant_ht = ?, taux_tva = ?, montant_tva = ?, montant_ttc = ?, mode_paiement = ?,
                source = CASE WHEN source IN ('ai','ai_corrected') THEN 'ai_corrected' ELSE source END,
                updated_by = ?, updated_at = NOW()
            WHERE id = ? AND cabinet_id = ?
        ");
        $upd->execute([
            self::safeDate(input('date_piece')),
            self::safeStr(input('reference'), 100),
            self::safeStr(input('tiers'), 255),
            self::safeStr(input('tiers_ice'), 50),
            self::safeStr(input('description'), 500),
            self::safeFloat(input('montant_ht')),
            self::safeFloat(input('taux_tva'), 20.0),
            self::safeFloat(input('montant_tva')),
            self::safeFloat(input('montant_ttc')),
            self::safeStr(input('mode_paiement'), 50),
            $userId, $entryId, $cabinetId,
        ]);

        jsonResponse(['success' => true]);
    }

    // ========================================================================
    // SUPPRIMER UNE LIGNE (avant validation, côté cabinet)
    // ========================================================================
    public function deleteLine(): void
    {
        header('Content-Type: application/json');
        $this->requireCabinetUser();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $entryId = inputInt('id');
        if ($entryId <= 0) jsonResponse(['success' => false, 'error' => 'ID invalide.'], 400);

        $check = $db->prepare("SELECT status FROM client_entries WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $check->execute([$entryId, $cabinetId]);
        $entry = $check->fetch();
        if (!$entry) jsonResponse(['success' => false, 'error' => 'Ligne introuvable.'], 404);
        if ($entry['status'] === 'validated') {
            jsonResponse(['success' => false, 'error' => 'Ligne déjà validée.'], 403);
        }

        $db->prepare("UPDATE client_entries SET deleted_at = NOW() WHERE id = ?")
           ->execute([$entryId]);

        jsonResponse(['success' => true]);
    }

    // ========================================================================
    // FUSION : copier les lignes validées vers production_entries
    // ========================================================================
    public function mergeToProduction(): void
    {
        $this->requireCabinetUser();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $periodId = inputInt('period_id');
        $section = input('section', 'ventes');
        $dossierId = inputInt('dossier_id');

        if ($periodId <= 0 || $dossierId <= 0) {
            flash('error', 'Paramètres invalides.');
            redirect('/saisies-clients');
        }

        // Récupérer les lignes validated
        $entriesStmt = $db->prepare("
            SELECT * FROM client_entries
            WHERE cabinet_id = ? AND period_id = ? AND section = ? AND dossier_id = ?
              AND status = 'validated' AND deleted_at IS NULL
            ORDER BY line_no
        ");
        $entriesStmt->execute([$cabinetId, $periodId, $section, $dossierId]);
        $entries = $entriesStmt->fetchAll();

        if (empty($entries)) {
            flash('error', 'Aucune ligne validée à fusionner.');
            redirect('/saisies-clients/show?period_id=' . $periodId . '&section=' . $section . '&dossier_id=' . $dossierId);
        }

        // Trouver ou créer une session de production
        $sessStmt = $db->prepare("
            SELECT id FROM production_sessions
            WHERE cabinet_id = ? AND period_id = ? AND dossier_id = ? AND deleted_at IS NULL
            LIMIT 1
        ");
        $sessStmt->execute([$cabinetId, $periodId, $dossierId]);
        $sessionId = $sessStmt->fetchColumn();

        if (!$sessionId) {
            // Créer une session
            $insSess = $db->prepare("
                INSERT INTO production_sessions
                    (cabinet_id, period_id, dossier_id, status, assigned_to, created_at, updated_at)
                VALUES (?, ?, ?, 'in_progress', ?, NOW(), NOW())
            ");
            $insSess->execute([$cabinetId, $periodId, $dossierId, $userId]);
            $sessionId = (int)$db->lastInsertId();
        }

        // Copier chaque ligne dans production_entries
        $lineStmt = $db->prepare("
            SELECT COALESCE(MAX(line_no), 0) FROM production_entries
            WHERE session_id = ? AND section = ? AND deleted_at IS NULL
        ");
        $lineStmt->execute([$sessionId, $section]);
        $nextLine = (int)$lineStmt->fetchColumn() + 1;

        $insEntry = $db->prepare("
            INSERT INTO production_entries
                (cabinet_id, session_id, period_id, dossier_id, section, line_no,
                 date_piece, reference, tiers, tiers_ice, description,
                 montant_ht, taux_tva, montant_tva, montant_ttc, document_id, tax_rate_id,
                 notes, created_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, NOW(), NOW())
        ");

        $merged = 0;
        foreach ($entries as $e) {
            $notes = 'Importé depuis saisie client' .
                     ($e['source'] === 'ai' ? ' (IA ' . (int)$e['ai_confidence'] . '%)' : '') .
                     ($e['source'] === 'ai_corrected' ? ' (IA corrigée)' : '');

            $insEntry->execute([
                $cabinetId, $sessionId, $periodId, $dossierId, $section, $nextLine++,
                $e['date_piece'], $e['reference'], $e['tiers'], $e['tiers_ice'], $e['description'],
                $e['montant_ht'], $e['taux_tva'], $e['montant_tva'], $e['montant_ttc'],
                $e['document_id'], $notes, $userId,
            ]);
            $merged++;
        }

        Audit::log('saisie_client_merged', 'production_session', $sessionId, null, [
            'section' => $section,
            'nb_lines' => $merged,
        ]);

        flash('success', "🔀 {$merged} ligne(s) fusionnée(s) dans la saisie cabinet (Production).");
        redirect('/production/show?period_id=' . $periodId);
    }

    // ========================================================================
    // NOTIFICATION CLIENT
    // ========================================================================
    private function notifyClient(int $periodId, int $dossierId, string $section, string $action, string $reason = ''): void
    {
        $db = Database::getInstance();

        // Trouver le user_id du client portail (client.email = user.email)
        $stmt = $db->prepare("
            SELECT u.id, c.cabinet_id
            FROM clients c
            INNER JOIN users u ON u.email = c.email AND u.cabinet_id = c.cabinet_id
            INNER JOIN dossiers d ON d.client_id = c.id
            WHERE d.id = ?
            LIMIT 1
        ");
        $stmt->execute([$dossierId]);
        $row = $stmt->fetch();
        if (!$row) return;

        $sectionLabel = ucfirst($section);
        if ($action === 'validated') {
            $title = "✅ Saisie {$sectionLabel} validée";
            $message = "Votre saisie {$sectionLabel} a été validée par le cabinet.";
        } else {
            $title = "❌ Saisie {$sectionLabel} retournée";
            $message = "Le cabinet vous demande de corriger votre saisie {$sectionLabel}. Motif : " . mb_substr($reason, 0, 200);
        }

        $link = '/portail/saisie?period_id=' . $periodId . '&section=' . $section;
        $ins = $db->prepare("
            INSERT INTO notifications (cabinet_id, user_id, type, title, message, link, created_at)
            VALUES (?, ?, 'saisie_validation', ?, ?, ?, NOW())
        ");
        $ins->execute([$row['cabinet_id'], $row['id'], $title, $message, $link]);
    }

    // ========================================================================
    // HELPERS
    // ========================================================================
    private static function safeDate($v): ?string
    {
        if (empty($v)) return null;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return $v;
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private static function safeStr($v, int $max): ?string
    {
        if ($v === null || $v === '') return null;
        $v = trim((string)$v);
        return $v !== '' ? mb_substr($v, 0, $max) : null;
    }

    private static function safeFloat($v, float $default = 0.0): float
    {
        if ($v === null || $v === '') return $default;
        $s = str_replace([' ', ','], ['', '.'], (string)$v);
        $s = preg_replace('/[^0-9.\-]/', '', $s);
        return is_numeric($s) ? (float)$s : $default;
    }

    /**
     * Construit un label lisible pour une période (la colonne n'existe pas en BDD).
     * Ex: "TVA Janvier 2026", "TVA T2 2026", "Bilan 2025"
     */
    private static function buildPeriodLabel(?string $frequency, int $year, ?int $month, ?int $quarter, ?string $volet): string
    {
        $moisNoms = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
                     'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        $voletLabel = ucfirst((string)$volet);

        if ($frequency === 'monthly' && $month) {
            return $voletLabel . ' ' . ($moisNoms[$month] ?? '') . ' ' . $year;
        }
        if ($frequency === 'quarterly' && $quarter) {
            return $voletLabel . ' T' . $quarter . ' ' . $year;
        }
        return $voletLabel . ' ' . $year;
    }
}
