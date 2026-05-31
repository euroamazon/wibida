<?php

class GedController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $search = input('search', '');
        $category = input('category', '');
        $dossierId = inputInt('dossier_id');
        $type = input('type', '');
        $year = input('year', '');

        $sql = "SELECT doc.*, d.label as dossier_label, d.ref as dossier_ref, c.name as client_name,
                u.first_name as uploaded_first, u.last_name as uploaded_last
                FROM documents doc
                LEFT JOIN dossiers d ON doc.dossier_id = d.id
                LEFT JOIN clients c ON d.client_id = c.id
                LEFT JOIN users u ON doc.uploaded_by = u.id
                WHERE doc.cabinet_id = ? AND doc.deleted_at IS NULL";
        $params = [$cabinetId];

        if ($search) {
            $sql .= " AND (doc.original_name LIKE ? OR doc.description LIKE ? OR d.label LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($category) {
            $sql .= " AND doc.category = ?";
            $params[] = $category;
        }
        if ($dossierId) {
            $sql .= " AND doc.dossier_id = ?";
            $params[] = $dossierId;
        }
        // Filtre par type de fichier (pdf, excel, image)
        if ($type === 'pdf') {
            $sql .= " AND doc.extension = 'pdf'";
        } elseif ($type === 'excel') {
            $sql .= " AND doc.extension IN ('xls','xlsx','csv')";
        } elseif ($type === 'image') {
            $sql .= " AND doc.extension IN ('jpg','jpeg','png','gif','webp')";
        }
        // Filtre par année (sur created_at)
        if ($year && ctype_digit((string)$year)) {
            $sql .= " AND YEAR(doc.created_at) = ?";
            $params[] = (int)$year;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY doc.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();

        // Load dossiers for filter/form
        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        // Load missions for form
        $stmt = $db->prepare("SELECT m.id, m.label, d.label as dossier_label FROM missions m JOIN dossiers d ON m.dossier_id = d.id WHERE m.cabinet_id = ? AND m.deleted_at IS NULL ORDER BY m.label");
        $stmt->execute([$cabinetId]);
        $missions = $stmt->fetchAll();

        // Clients (pour validation/correction du classement)
        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY name");
        $stmt->execute([$cabinetId]);
        $clients = $stmt->fetchAll();

        // Catégories du cabinet
        $stmt = $db->prepare("SELECT code, label, volet, icon FROM document_categories WHERE cabinet_id = ? AND is_active = 1 ORDER BY sort_order, label");
        $stmt->execute([$cabinetId]);
        $categories = $stmt->fetchAll();

        // Statistiques de classement (compteurs en haut de page)
        $stats = ['total' => (int)$total, 'pending' => 0, 'ai_suggested' => 0, 'confirmed' => 0, 'duplicates' => 0];
        try {
            $st = $db->prepare("SELECT classification_status, COUNT(*) c FROM documents WHERE cabinet_id = ? AND deleted_at IS NULL GROUP BY classification_status");
            $st->execute([$cabinetId]);
            foreach ($st->fetchAll() as $row) {
                if ($row['classification_status'] === 'ai_suggested') $stats['ai_suggested'] = (int)$row['c'];
                if ($row['classification_status'] === 'confirmed')    $stats['confirmed'] = (int)$row['c'];
                if (in_array($row['classification_status'], ['pending','rules'])) $stats['pending'] += (int)$row['c'];
            }
            $dupSt = $db->prepare("SELECT COUNT(*) FROM documents WHERE cabinet_id = ? AND deleted_at IS NULL AND is_duplicate_of IS NOT NULL");
            $dupSt->execute([$cabinetId]);
            $stats['duplicates'] = (int)$dupSt->fetchColumn();
        } catch (\Throwable $e) { /* colonnes pas encore migrées : stats à 0 */ }

        // L'IA est-elle disponible ?
        $aiEnabled = class_exists('AiExtractor') && AiExtractor::isEnabled() && AiExtractor::getApiKey() !== '';

        $pageTitle = 'Gestion Electronique des Documents';
        ob_start();
        include APP_PATH . '/Views/ged/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function upload(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        if (empty($_FILES['document']) || $_FILES['document']['error'] === UPLOAD_ERR_NO_FILE) {
            flash('error', 'Aucun fichier sélectionné.');
            redirect('/ged');
        }

        try {
            $fileInfo = Upload::handle($_FILES['document'], 'ged');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/ged');
        }

        if (!$fileInfo) {
            flash('error', 'Erreur lors du téléchargement du fichier.');
            redirect('/ged');
        }

        $dossierId = inputInt('dossier_id') ?: null;
        $missionId = inputInt('mission_id') ?: null;
        $category = trim(input('category', ''));
        $description = trim(input('description', ''));

        // ---- CLASSEMENT INTELLIGENT ----
        // Analyse le document (règles + IA) pour pré-remplir type, volet, client, période.
        $useAi = input('use_ai', '1') === '1';
        $fullPath = UPLOAD_PATH . '/' . $fileInfo['file_path'];
        $clf = ['detected_type'=>null,'detected_volet'=>null,'category_code'=>null,'client_id'=>null,
                'dossier_id'=>null,'period_year'=>null,'period_month'=>null,'extracted'=>[],'confidence'=>0,
                'method'=>'rules','duplicate_of'=>null,'file_hash'=>null,'notes'=>'','cost_eur'=>0,'tokens_in'=>0,'tokens_out'=>0];
        if (class_exists('GedClassifier')) {
            try {
                $clf = GedClassifier::classify($fullPath, $fileInfo['original_name'], (int)$cabinetId, $useAi);
            } catch (\Throwable $e) {
                error_log('[GED] Classification: ' . $e->getMessage());
            }
        }

        // Les choix manuels de l'utilisateur priment sur les suggestions
        $dossierId = $dossierId ?: ($clf['dossier_id'] ?: null);
        $finalClientId = $clf['client_id'] ?: null;
        if ($category === '' && !empty($clf['category_code'])) {
            $category = $clf['category_code'];
        }
        $year = $clf['period_year'] ? (string)$clf['period_year'] : null;
        $status = $clf['confidence'] >= 80 ? 'confirmed' : ($clf['method'] === 'ai' ? 'ai_suggested' : 'rules');

        $stmt = $db->prepare("INSERT INTO documents
            (cabinet_id, dossier_id, mission_id, client_id, category, detected_type, detected_volet,
             ai_confidence, classification_status, detected_period_year, detected_period_month,
             extracted_data, file_hash, is_duplicate_of, original_name, name, file_path, file_size,
             mime_type, extension, year, description, uploaded_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $cabinetId, $dossierId, $missionId, $finalClientId, $category,
            $clf['detected_type'], $clf['detected_volet'], $clf['confidence'] ?: null, $status,
            $clf['period_year'], $clf['period_month'],
            !empty($clf['extracted']) ? json_encode($clf['extracted'], JSON_UNESCAPED_UNICODE) : null,
            $clf['file_hash'], $clf['duplicate_of'],
            $fileInfo['original_name'], $fileInfo['name'], $fileInfo['file_path'], $fileInfo['file_size'],
            $fileInfo['mime_type'], $fileInfo['extension'], $year, $description, $userId,
        ]);
        $docId = (int)$db->lastInsertId();

        // Log du classement
        try {
            $db->prepare("INSERT INTO document_classifications
                (cabinet_id, document_id, method, detected_type, detected_volet, detected_client_id,
                 detected_dossier_id, confidence, suggestions, cost_eur, tokens_in, tokens_out, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())")
               ->execute([
                   $cabinetId, $docId, $clf['method'], $clf['detected_type'], $clf['detected_volet'],
                   $clf['client_id'], $clf['dossier_id'], $clf['confidence'],
                   json_encode($clf, JSON_UNESCAPED_UNICODE), $clf['cost_eur'], $clf['tokens_in'], $clf['tokens_out'],
               ]);
        } catch (\Throwable $e) { error_log('[GED] Log classification: ' . $e->getMessage()); }

        Audit::log('document_uploaded', 'document', $docId);

        // Auto-pointage : relier le document à une demande de pièce en attente
        if (class_exists('RequestMatcher') && !empty($finalClientId)) {
            try { RequestMatcher::tryMatch($docId, (int)$cabinetId); } catch (\Throwable $e) { error_log('[GED] match: ' . $e->getMessage()); }
        }

        // Message adapté
        if ($clf['duplicate_of']) {
            flash('warning', 'Document téléchargé, mais il semble être un DOUBLON d\'un document existant. Vérifiez avant de valider.');
        } elseif ($clf['confidence'] >= 80) {
            flash('success', 'Document téléchargé et classé automatiquement (' . GedClassifier::typeLabel($clf['detected_type']) . ', confiance ' . $clf['confidence'] . '%).');
        } elseif ($clf['detected_type']) {
            flash('success', 'Document téléchargé. Classement suggéré : ' . GedClassifier::typeLabel($clf['detected_type']) . ' — à vérifier.');
        } else {
            flash('success', 'Document téléchargé avec succès.');
        }
        redirect('/ged');
    }

    /**
     * Upload par LOT : reçoit plusieurs fichiers, crée un job de classement
     * par fichier (traitement en arrière-plan via la file ai_extraction_jobs).
     */
    public function batchUpload(): void
    {
        $cabinetId = (int)currentCabinetId();
        $userId = (int)Auth::id();

        if (empty($_FILES['documents']) || !is_array($_FILES['documents']['name'])) {
            flash('error', 'Aucun fichier sélectionné.');
            redirect('/ged');
        }

        $names = $_FILES['documents']['name'];
        $created = 0; $skipped = 0; $errors = [];
        $count = count($names);
        $maxBatch = 50;

        if ($count > $maxBatch) {
            flash('error', "Maximum {$maxBatch} fichiers par lot. Vous en avez déposé {$count}.");
            redirect('/ged');
        }

        for ($i = 0; $i < $count; $i++) {
            if (($_FILES['documents']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $skipped++;
                continue;
            }
            // Recomposer un $_FILES simple pour createJob
            $single = [
                'name'     => $_FILES['documents']['name'][$i],
                'type'     => $_FILES['documents']['type'][$i] ?? '',
                'tmp_name' => $_FILES['documents']['tmp_name'][$i],
                'error'    => $_FILES['documents']['error'][$i],
                'size'     => $_FILES['documents']['size'][$i] ?? 0,
            ];
            $res = AiJobQueue::createJob($cabinetId, $userId, $single, 'ged_classify');
            if (!empty($res['success'])) {
                $created++;
            } else {
                $skipped++;
                if (!empty($res['error'])) $errors[] = $single['name'] . ' : ' . $res['error'];
            }
        }

        // Déclencher le traitement en arrière-plan (cron asynchrone), comme l'extraction IA
        if ($created > 0 && class_exists('AiJobQueue')) {
            // Tentative de traitement immédiat d'un premier lot (non bloquant si cron configuré)
            try { AiJobQueue::processNextJobs(2); } catch (\Throwable $e) { /* le cron prendra le relais */ }
        }

        if ($created > 0) {
            $msg = "{$created} document(s) en cours de classement automatique en arrière-plan.";
            if ($skipped > 0) $msg .= " {$skipped} ignoré(s).";
            flash('success', $msg);
        } else {
            flash('error', 'Aucun document n\'a pu être mis en file. ' . implode(' ', array_slice($errors, 0, 3)));
        }
        redirect('/ged');
    }

    /**
     * Statut du traitement par lot (polling JS) : combien de jobs restent.
     */
    public function batchStatus(): void
    {
        $cabinetId = (int)currentCabinetId();
        $db = Database::getInstance();

        $stmt = $db->prepare("SELECT status, COUNT(*) c FROM ai_extraction_jobs
                              WHERE cabinet_id = ? AND section = 'ged_classify'
                                AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                              GROUP BY status");
        $stmt->execute([$cabinetId]);
        $counts = ['pending' => 0, 'processing' => 0, 'done' => 0, 'failed' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int)$row['c'];
        }
        $remaining = $counts['pending'] + $counts['processing'];

        // Traiter quelques jobs à chaque appel de statut (fallback si pas de cron)
        if ($remaining > 0 && class_exists('AiJobQueue')) {
            try { AiJobQueue::processNextJobs(2); } catch (\Throwable $e) {}
        }

        jsonResponse([
            'success'    => true,
            'remaining'  => $remaining,
            'done'       => $counts['done'],
            'failed'     => $counts['failed'],
            'processing' => $counts['processing'],
            'pending'    => $counts['pending'],
        ]);
    }

    public function download(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $stmt = $db->prepare("SELECT * FROM documents WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            flash('error', 'Document introuvable.');
            redirect('/ged');
        }

        $fullPath = UPLOAD_PATH . '/' . $doc['file_path'];
        if (!file_exists($fullPath)) {
            flash('error', 'Fichier introuvable sur le serveur.');
            redirect('/ged');
        }

        Audit::log('document_downloaded', 'document', $id);

        header('Content-Type: ' . ($doc['mime_type'] ?: 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . $doc['original_name'] . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: no-cache, must-revalidate');
        readfile($fullPath);
        exit;
    }

    public function delete(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('documents', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/ged');
        }

        $db->prepare("UPDATE documents SET deleted_at = NOW() WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('document_deleted', 'document', $id);
        flash('success', 'Document supprimé.');
        redirect('/ged');
    }

    public function preview(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $stmt = $db->prepare("SELECT * FROM documents WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            http_response_code(404);
            echo 'Document introuvable.';
            exit;
        }

        $fullPath = UPLOAD_PATH . '/' . $doc['file_path'];
        if (!file_exists($fullPath)) {
            http_response_code(404);
            echo 'Fichier introuvable sur le serveur.';
            exit;
        }

        $previewable = in_array($doc['extension'], ['pdf', 'jpg', 'jpeg', 'png', 'gif']);
        if (!$previewable) {
            flash('error', 'Aperçu non disponible pour ce type de fichier.');
            redirect('/ged');
        }

        header('Content-Type: ' . $doc['mime_type']);
        header('Content-Disposition: inline; filename="' . $doc['original_name'] . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    /**
     * Valide / corrige le classement suggéré d'un document (clic utilisateur).
     */
    public function confirmClassification(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('documents', $id)) {
            jsonResponse(['success' => false, 'error' => 'Accès refusé.'], 403);
        }

        $category   = trim(input('category', ''));
        $clientId   = inputInt('client_id') ?: null;
        $dossierId  = inputInt('dossier_id') ?: null;
        $type       = trim(input('detected_type', ''));
        $volet      = trim(input('detected_volet', ''));
        $year       = inputInt('period_year') ?: null;
        $month      = inputInt('period_month') ?: null;
        $accepted   = input('accepted', '1') === '1';

        $db->prepare("UPDATE documents SET category = ?, client_id = ?, dossier_id = ?, detected_type = ?,
                      detected_volet = ?, detected_period_year = ?, detected_period_month = ?, year = ?,
                      classification_status = ?, updated_at = NOW()
                      WHERE id = ? AND cabinet_id = ?")
           ->execute([
               $category ?: null, $clientId, $dossierId, $type ?: null, $volet ?: null,
               $year, $month, $year ? (string)$year : null,
               $accepted ? 'confirmed' : 'manual', $id, $cabinetId,
           ]);

        // Mémoriser si l'utilisateur a accepté ou corrigé (apprentissage futur)
        $db->prepare("UPDATE document_classifications SET accepted = ? WHERE document_id = ? ORDER BY id DESC LIMIT 1")
           ->execute([$accepted ? 1 : 0, $id]);

        Audit::log('document_classified', 'document', $id);
        jsonResponse(['success' => true, 'message' => 'Classement enregistré.']);
    }

    /**
     * Relance le classement IA sur un document déjà présent.
     */
    public function reclassify(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('documents', $id)) {
            jsonResponse(['success' => false, 'error' => 'Accès refusé.'], 403);
        }

        $stmt = $db->prepare("SELECT * FROM documents WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $doc = $stmt->fetch();
        if (!$doc) jsonResponse(['success' => false, 'error' => 'Document introuvable.'], 404);

        $fullPath = UPLOAD_PATH . '/' . $doc['file_path'];
        if (!is_file($fullPath)) jsonResponse(['success' => false, 'error' => 'Fichier absent du serveur.'], 404);

        if (!class_exists('GedClassifier')) {
            jsonResponse(['success' => false, 'error' => 'Module de classement indisponible.'], 500);
        }

        $clf = GedClassifier::classify($fullPath, $doc['original_name'], (int)$cabinetId, true);
        $status = $clf['confidence'] >= 80 ? 'confirmed' : 'ai_suggested';

        $db->prepare("UPDATE documents SET detected_type = ?, detected_volet = ?, ai_confidence = ?,
                      classification_status = ?, detected_period_year = ?, detected_period_month = ?,
                      extracted_data = ?, category = COALESCE(NULLIF(category,''), ?), client_id = COALESCE(client_id, ?),
                      updated_at = NOW() WHERE id = ? AND cabinet_id = ?")
           ->execute([
               $clf['detected_type'], $clf['detected_volet'], $clf['confidence'] ?: null, $status,
               $clf['period_year'], $clf['period_month'],
               !empty($clf['extracted']) ? json_encode($clf['extracted'], JSON_UNESCAPED_UNICODE) : null,
               $clf['category_code'], $clf['client_id'], $id, $cabinetId,
           ]);

        Audit::log('document_reclassified', 'document', $id);
        jsonResponse([
            'success' => true,
            'classification' => [
                'type'       => $clf['detected_type'],
                'type_label' => GedClassifier::typeLabel($clf['detected_type']),
                'volet'      => $clf['detected_volet'],
                'client_name'=> $clf['client_name'],
                'period'     => trim(($clf['period_month'] ? str_pad((string)$clf['period_month'],2,'0',STR_PAD_LEFT).'/' : '') . ($clf['period_year'] ?? '')),
                'confidence' => $clf['confidence'],
                'extracted'  => $clf['extracted'],
                'notes'      => $clf['notes'],
            ],
        ]);
    }

    /**
     * Extrait les écritures comptables d'un document GED (facture, relevé...).
     * Renvoie les lignes en JSON pour validation avant création de pièce.
     */
    public function extractEntries(): void
    {
        $db = Database::getInstance();
        $cabinetId = (int)currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('documents', $id)) {
            jsonResponse(['success' => false, 'error' => 'Accès refusé.'], 403);
        }

        $stmt = $db->prepare("SELECT * FROM documents WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $doc = $stmt->fetch();
        if (!$doc) jsonResponse(['success' => false, 'error' => 'Document introuvable.'], 404);

        $fullPath = UPLOAD_PATH . '/' . $doc['file_path'];
        if (!is_file($fullPath)) jsonResponse(['success' => false, 'error' => 'Fichier absent du serveur.'], 404);

        if (!class_exists('AiExtractor') || !AiExtractor::isEnabled()) {
            jsonResponse(['success' => false, 'error' => "L'extraction IA n'est pas activée."], 503);
        }

        // Quota (réutilise le gestionnaire existant si présent)
        $userId = (int)Auth::id();
        if (class_exists('AiQuotaManager')) {
            $q = AiQuotaManager::checkAndReserve($cabinetId, $userId);
            if (empty($q['allowed'])) {
                jsonResponse(['success' => false, 'error' => $q['reason'] ?? 'Quota IA dépassé'], 429);
            }
        }

        // Déduire la section d'extraction depuis le type détecté
        $section = self::sectionFromType($doc['detected_type'] ?? '');

        try {
            $result = AiExtractor::extract($fullPath, $section);
        } catch (\Throwable $e) {
            jsonResponse(['success' => false, 'error' => 'Extraction : ' . $e->getMessage()], 500);
        }

        if (empty($result['success'])) {
            jsonResponse(['success' => false, 'error' => $result['error'] ?? 'Extraction échouée.'], 422);
        }

        Audit::log('ged_extract_entries', 'document', $id, null, [
            'section' => $section, 'confidence' => $result['confidence'] ?? null,
        ]);

        jsonResponse([
            'success'     => true,
            'document_id' => $id,
            'section'     => $section,
            'doc_type'    => $result['doc_type'] ?? ($doc['detected_type'] ?? 'autre'),
            'entries'     => $result['entries'] ?? [],
            'confidence'  => $result['confidence'] ?? 0,
            'notes'       => $result['notes'] ?? '',
            'cost_eur'    => $result['cost_eur'] ?? 0,
        ]);
    }

    /**
     * Crée une pièce comptable (pieces_comptables) liée au document,
     * à partir des écritures validées par l'utilisateur.
     */
    public function createPiece(): void
    {
        $db = Database::getInstance();
        $cabinetId = (int)currentCabinetId();
        $documentId = inputInt('document_id');

        if (!Tenant::owns('documents', $documentId)) {
            jsonResponse(['success' => false, 'error' => 'Accès refusé.'], 403);
        }

        $stmt = $db->prepare("SELECT * FROM documents WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$documentId, $cabinetId]);
        $doc = $stmt->fetch();
        if (!$doc) jsonResponse(['success' => false, 'error' => 'Document introuvable.'], 404);

        $label   = trim(input('label', $doc['original_name'] ?? 'Pièce'));
        $type    = trim(input('type', '')) ?: self::pieceTypeFromDoc($doc['detected_type'] ?? '');
        $date    = trim(input('date', '')) ?: null;
        $amount  = inputFloat('amount', 0);
        $dossierId = inputInt('dossier_id') ?: ($doc['dossier_id'] ?: null);
        $notes   = trim(input('notes', ''));

        // Référence auto
        $stmt = $db->prepare("SELECT COUNT(*) FROM pieces_comptables WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $ref = 'PC-' . str_pad((string)((int)$stmt->fetchColumn() + 1), 5, '0', STR_PAD_LEFT);

        try {
            $db->prepare("INSERT INTO pieces_comptables
                (cabinet_id, dossier_id, ref, type, label, date, amount, status, document_id, notes, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'en_traitement', ?, ?, NOW())")
               ->execute([
                   $cabinetId, $dossierId, $ref,
                   in_array($type, ['facture_achat','facture_vente','releve_bancaire','note_frais','autre'], true) ? $type : 'autre',
                   mb_substr($label, 0, 255), $date, $amount, $documentId, $notes ?: null,
               ]);
            $pieceId = (int)$db->lastInsertId();
        } catch (\Throwable $e) {
            jsonResponse(['success' => false, 'error' => 'Création pièce : ' . $e->getMessage()], 500);
        }

        // Marquer le document comme traité comptablement
        $db->prepare("UPDATE documents SET classification_status = 'confirmed', updated_at = NOW() WHERE id = ? AND cabinet_id = ?")
           ->execute([$documentId, $cabinetId]);

        Audit::log('ged_piece_created', 'piece_comptable', $pieceId, null, ['document_id' => $documentId]);
        jsonResponse(['success' => true, 'piece_id' => $pieceId, 'ref' => $ref, 'message' => 'Pièce comptable créée : ' . $ref]);
    }

    /** Mappe le type de document détecté vers la section d'extraction AiExtractor. */
    private static function sectionFromType(string $type): string
    {
        $map = [
            'facture_vente'   => 'ventes',
            'facture_achat'   => 'achats',
            'releve_bancaire' => 'banque',
            'etat_caisse'     => 'caisse',
            'bulletin_paie'   => 'paie',
        ];
        return $map[$type] ?? 'achats';
    }

    /** Mappe le type détecté vers le type enum de pieces_comptables. */
    private static function pieceTypeFromDoc(string $type): string
    {
        $map = [
            'facture_vente'   => 'facture_vente',
            'facture_achat'   => 'facture_achat',
            'releve_bancaire' => 'releve_bancaire',
        ];
        return $map[$type] ?? 'autre';
    }

    /**
     * Rapprochement : extrait les CRÉDITS d'un relevé bancaire et propose,
     * pour chaque encaissement, les factures impayées correspondantes.
     */
    public function reconcileView(): void
    {
        $db = Database::getInstance();
        $cabinetId = (int)currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('documents', $id)) {
            jsonResponse(['success' => false, 'error' => 'Accès refusé.'], 403);
        }

        $stmt = $db->prepare("SELECT * FROM documents WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $doc = $stmt->fetch();
        if (!$doc) jsonResponse(['success' => false, 'error' => 'Document introuvable.'], 404);

        $fullPath = UPLOAD_PATH . '/' . $doc['file_path'];
        if (!is_file($fullPath)) jsonResponse(['success' => false, 'error' => 'Fichier absent.'], 404);

        if (!class_exists('AiExtractor') || !AiExtractor::isEnabled()) {
            jsonResponse(['success' => false, 'error' => "L'IA n'est pas activée."], 503);
        }
        if (!class_exists('BankReconciliation')) {
            jsonResponse(['success' => false, 'error' => 'Module de rapprochement indisponible.'], 500);
        }

        // Quota
        $userId = (int)Auth::id();
        if (class_exists('AiQuotaManager')) {
            $q = AiQuotaManager::checkAndReserve($cabinetId, $userId);
            if (empty($q['allowed'])) jsonResponse(['success' => false, 'error' => $q['reason'] ?? 'Quota IA dépassé'], 429);
        }

        // Extraire les opérations du relevé (section banque)
        try {
            $result = AiExtractor::extract($fullPath, 'banque');
        } catch (\Throwable $e) {
            jsonResponse(['success' => false, 'error' => 'Extraction : ' . $e->getMessage()], 500);
        }
        if (empty($result['success'])) {
            jsonResponse(['success' => false, 'error' => $result['error'] ?? 'Extraction échouée.'], 422);
        }

        // Pour chaque CRÉDIT (encaissement), chercher les factures candidates
        $operations = [];
        foreach (($result['entries'] ?? []) as $entry) {
            $desc = (string)($entry['description'] ?? '');
            $isCredit = (stripos($desc, 'crédit') !== false || stripos($desc, 'credit') !== false);
            $montant = (float)($entry['montant_ttc'] ?? $entry['montant_ht'] ?? 0);
            // On ne propose le rapprochement que sur les encaissements (crédits)
            if (!$isCredit || $montant <= 0) continue;

            $op = [
                'amount' => $montant,
                'label'  => trim(($entry['tiers'] ?? '') . ' ' . $desc),
                'date'   => $entry['date_piece'] ?? null,
            ];
            $matches = BankReconciliation::findMatches($op, $cabinetId, 4);
            $operations[] = [
                'date'      => $entry['date_piece'] ?? null,
                'reference' => $entry['reference'] ?? null,
                'tiers'     => $entry['tiers'] ?? null,
                'amount'    => $montant,
                'matches'   => $matches,
            ];
        }

        Audit::log('ged_reconcile_view', 'document', $id, null, ['operations' => count($operations)]);
        jsonResponse([
            'success'     => true,
            'document_id' => $id,
            'operations'  => $operations,
            'total_ops'   => count($operations),
            'notes'       => $result['notes'] ?? '',
        ]);
    }

    /**
     * Valide un rapprochement : enregistre le paiement sur la facture.
     */
    public function reconcileConfirm(): void
    {
        $cabinetId = (int)currentCabinetId();
        $invoiceId = inputInt('invoice_id');
        $amount    = inputFloat('amount', 0);
        $date      = trim(input('date', date('Y-m-d')));
        $reference = trim(input('reference', ''));
        $method    = trim(input('method', 'virement'));

        if (!$invoiceId || $amount <= 0) {
            jsonResponse(['success' => false, 'error' => 'Facture et montant requis.'], 400);
        }
        if (!class_exists('BankReconciliation')) {
            jsonResponse(['success' => false, 'error' => 'Module indisponible.'], 500);
        }

        $res = BankReconciliation::reconcile($cabinetId, $invoiceId, $amount, $date, $method, $reference, 'Rapprochement bancaire automatique (GED)');
        if (empty($res['success'])) {
            jsonResponse(['success' => false, 'error' => $res['error'] ?? 'Échec du rapprochement.'], 422);
        }

        jsonResponse([
            'success'    => true,
            'payment_id' => $res['payment_id'],
            'new_status' => $res['new_status'],
            'message'    => 'Paiement rapproché. Facture : ' . ($res['new_status'] === 'payee' ? 'payée' : 'partiellement payée') . '.',
        ]);
    }

    /**
     * ARMOIRES VIRTUELLES — navigation Client → Année → Volet → documents.
     * Génère l'arborescence automatiquement à partir du classement IA.
     * 100% lecture, aucune écriture : zéro risque sur les données.
     */
    public function armoires(): void
    {
        $db = Database::getInstance();
        $cabinetId = (int)currentCabinetId();

        $clientId = inputInt('client_id');     // niveau 2 si défini
        $year     = inputInt('year');          // niveau 3 si défini
        $volet    = trim(input('volet', ''));  // niveau 4 (liste docs) si défini

        $voletLabels = [
            'tva' => 'TVA / Comptable', 'social' => 'Social / Paie', 'fiscal' => 'Fiscal',
            'bilan' => 'Bilan / États', 'juridique' => 'Juridique', 'autre' => 'Autres',
        ];
        $voletIcons = [
            'tva' => '&#128202;', 'social' => '&#128100;', 'fiscal' => '&#127963;',
            'bilan' => '&#128200;', 'juridique' => '&#9878;', 'autre' => '&#128193;',
        ];

        $level = 'clients';
        $items = [];
        $breadcrumb = [];
        $clientName = null;

        if (!$clientId) {
            // NIVEAU 1 : liste des clients ayant des documents
            $stmt = $db->prepare("
                SELECT c.id, c.name, COUNT(d.id) AS cnt
                FROM documents d
                JOIN clients c ON d.client_id = c.id
                WHERE d.cabinet_id = ? AND d.deleted_at IS NULL AND d.client_id IS NOT NULL
                GROUP BY c.id, c.name
                ORDER BY c.name
            ");
            $stmt->execute([$cabinetId]);
            $items = $stmt->fetchAll();

            // Documents non rattachés à un client
            $stmt = $db->prepare("SELECT COUNT(*) FROM documents WHERE cabinet_id = ? AND deleted_at IS NULL AND client_id IS NULL");
            $stmt->execute([$cabinetId]);
            $unassigned = (int)$stmt->fetchColumn();

        } elseif ($clientId && !$year) {
            // NIVEAU 2 : années pour ce client
            $level = 'years';
            $stmt = $db->prepare("SELECT name FROM clients WHERE id = ? AND cabinet_id = ?");
            $stmt->execute([$clientId, $cabinetId]);
            $clientName = $stmt->fetchColumn() ?: 'Client';
            $breadcrumb[] = ['label' => $clientName];

            $stmt = $db->prepare("
                SELECT COALESCE(detected_period_year, YEAR(created_at)) AS yr, COUNT(*) AS cnt
                FROM documents
                WHERE cabinet_id = ? AND deleted_at IS NULL AND client_id = ?
                GROUP BY yr ORDER BY yr DESC
            ");
            $stmt->execute([$cabinetId, $clientId]);
            $items = $stmt->fetchAll();

        } elseif ($clientId && $year && $volet === '') {
            // NIVEAU 3 : volets pour ce client + année
            $level = 'volets';
            $stmt = $db->prepare("SELECT name FROM clients WHERE id = ? AND cabinet_id = ?");
            $stmt->execute([$clientId, $cabinetId]);
            $clientName = $stmt->fetchColumn() ?: 'Client';
            $breadcrumb[] = ['label' => $clientName, 'client_id' => $clientId];
            $breadcrumb[] = ['label' => (string)$year];

            $stmt = $db->prepare("
                SELECT COALESCE(detected_volet, 'autre') AS vlt, COUNT(*) AS cnt
                FROM documents
                WHERE cabinet_id = ? AND deleted_at IS NULL AND client_id = ?
                  AND COALESCE(detected_period_year, YEAR(created_at)) = ?
                GROUP BY vlt ORDER BY cnt DESC
            ");
            $stmt->execute([$cabinetId, $clientId, $year]);
            $items = $stmt->fetchAll();

        } else {
            // NIVEAU 4 : documents pour client + année + volet
            $level = 'documents';
            $stmt = $db->prepare("SELECT name FROM clients WHERE id = ? AND cabinet_id = ?");
            $stmt->execute([$clientId, $cabinetId]);
            $clientName = $stmt->fetchColumn() ?: 'Client';
            $breadcrumb[] = ['label' => $clientName, 'client_id' => $clientId];
            $breadcrumb[] = ['label' => (string)$year, 'client_id' => $clientId, 'year' => $year];
            $breadcrumb[] = ['label' => $voletLabels[$volet] ?? $volet];

            $stmt = $db->prepare("
                SELECT * FROM documents
                WHERE cabinet_id = ? AND deleted_at IS NULL AND client_id = ?
                  AND COALESCE(detected_period_year, YEAR(created_at)) = ?
                  AND COALESCE(detected_volet, 'autre') = ?
                ORDER BY created_at DESC
            ");
            $stmt->execute([$cabinetId, $clientId, $year, $volet]);
            $items = $stmt->fetchAll();
        }

        $unassigned = $unassigned ?? 0;
        $pageTitle = 'Armoires documentaires';
        ob_start();
        include APP_PATH . '/Views/ged/armoires.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Pointe automatiquement les documents récents sur les demandes de pièces
     * en attente (rapprochement GED ↔ collecte).
     */
    public function matchRequests(): void
    {
        $cabinetId = (int)currentCabinetId();
        if (!class_exists('RequestMatcher')) {
            jsonResponse(['success' => false, 'error' => 'Module de rapprochement des demandes indisponible.'], 500);
        }
        $matched = RequestMatcher::matchRecent($cabinetId, 200);
        Audit::log('requests_auto_matched', 'cabinet', $cabinetId, null, ['matched' => $matched]);
        jsonResponse([
            'success' => true,
            'matched' => $matched,
            'message' => $matched > 0
                ? $matched . ' demande(s) de pièce pointée(s) automatiquement.'
                : 'Aucune nouvelle correspondance trouvée.',
        ]);
    }
}
