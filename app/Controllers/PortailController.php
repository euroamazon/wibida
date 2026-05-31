<?php

class PortailController
{
    /**
     * Get the client ID linked to the current user by email match.
     */
    private function getClientId(): ?int
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $user = currentUser();

        if (!$user || empty($user['email'])) {
            return null;
        }

        $stmt = $db->prepare("SELECT c.id FROM clients c WHERE c.cabinet_id = ? AND c.email = ? AND c.status = 'active' LIMIT 1");
        $stmt->execute([$cabinetId, $user['email']]);
        $client = $stmt->fetch();

        return $client ? (int)$client['id'] : null;
    }

    /**
     * Client dashboard: show dossiers, recent missions, recent documents.
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();

        if (!$clientId) {
            flash('error', 'Aucun profil client associé à votre compte.');
            redirect('/login');
        }

        // Dossiers du client (pour avoir leurs IDs)
        $stmt = $db->prepare("
            SELECT d.*, c.name AS client_name
            FROM dossiers d
            LEFT JOIN clients c ON d.client_id = c.id
            WHERE d.cabinet_id = ? AND d.client_id = ? AND d.deleted_at IS NULL
            ORDER BY d.ref
        ");
        $stmt->execute([$cabinetId, $clientId]);
        $dossiers = $stmt->fetchAll();

        if (empty($dossiers)) {
            // Client sans dossier : affichage basique
            $periods = [];
            $stats = ['active' => 0, 'late' => 0, 'complete' => 0, 'total_docs' => 0, 'total_requested' => 0];
        } else {
            $dossierIds = array_column($dossiers, 'id');

            // S'assurer que les périodes courantes existent
            if (class_exists('DocumentManager')) {
                foreach ($dossierIds as $did) {
                    try { DocumentManager::autoOpenPeriods((int)$did); } catch (Throwable $e) {}
                }
            }

            // Récupérer les périodes actives de ces dossiers
            $placeholders = implode(',', array_fill(0, count($dossierIds), '?'));
            $stmt = $db->prepare("
                SELECT p.*, d.ref AS dossier_ref, d.label AS dossier_label
                FROM document_periods p
                JOIN dossiers d ON p.dossier_id = d.id
                WHERE p.cabinet_id = ?
                  AND p.dossier_id IN ($placeholders)
                  AND p.status IN ('open','collecting','complete')
                ORDER BY p.deadline ASC, p.year DESC, p.month DESC, p.quarter DESC
                LIMIT 12
            ");
            $stmt->execute(array_merge([$cabinetId], $dossierIds));
            $periods = $stmt->fetchAll();

            // Enrichir chaque période avec sa progression
            foreach ($periods as &$period) {
                $period['progress'] = DocumentManager::getPeriodProgress((int)$period['id']);
                $period['label']    = DocumentManager::periodLabel($period);

                // Jours restants (peut être négatif = retard)
                if (!empty($period['deadline'])) {
                    $deadlineTs = strtotime($period['deadline']);
                    $period['days_left'] = (int)ceil(($deadlineTs - time()) / 86400);
                } else {
                    $period['days_left'] = null;
                }
            }
            unset($period);

            // Stats
            $stats = [
                'active'          => count(array_filter($periods, fn($p) => $p['progress']['percentage'] < 100)),
                'late'            => count(array_filter($periods, fn($p) => isset($p['days_left']) && $p['days_left'] < 0 && $p['progress']['percentage'] < 100)),
                'complete'        => count(array_filter($periods, fn($p) => $p['progress']['percentage'] >= 100)),
                'total_docs'      => array_sum(array_map(fn($p) => $p['progress']['received'], $periods)),
                'total_requested' => array_sum(array_map(fn($p) => $p['progress']['total'], $periods)),
            ];
        }

        // Messages non lus
        $stmtMsg = $db->prepare("SELECT COUNT(*) FROM messages WHERE cabinet_id = ? AND receiver_id = ? AND is_read = 0");
        $stmtMsg->execute([$cabinetId, Auth::id()]);
        $unreadMessages = (int)$stmtMsg->fetchColumn();

        $pageTitle = 'Mon portail';
        ob_start();
        include APP_PATH . '/Views/portail/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Page de dépôt pour une période donnée.
     * Affiche la checklist des documents demandés avec upload par catégorie.
     */
    public function depot(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();
        if (!$clientId) {
            flash('error', 'Aucun profil client associé.');
            redirect('/login');
        }

        $periodId = inputInt('period_id');
        if ($periodId <= 0) {
            flash('error', 'Période invalide.');
            redirect('/portail');
        }

        // Vérifier que la période appartient à un dossier de ce client
        $stmt = $db->prepare("
            SELECT p.*, d.ref AS dossier_ref, d.label AS dossier_label, d.client_id
            FROM document_periods p
            JOIN dossiers d ON p.dossier_id = d.id
            WHERE p.id = ? AND p.cabinet_id = ? AND d.client_id = ?
        ");
        $stmt->execute([$periodId, $cabinetId, $clientId]);
        $period = $stmt->fetch();

        if (!$period) {
            flash('error', 'Période introuvable ou accès refusé.');
            redirect('/portail');
        }

        // Charger les demandes + catégorie de chaque demande
        $stmt = $db->prepare("
            SELECT r.*, c.code AS cat_code, c.label AS cat_label, c.icon AS cat_icon,
                   c.section AS cat_section, c.volet AS cat_volet, c.description AS cat_description
            FROM document_requests r
            JOIN document_categories c ON r.category_id = c.id
            WHERE r.period_id = ?
              AND c.is_active = 1
            ORDER BY c.sort_order, c.label
        ");
        $stmt->execute([$periodId]);
        $requests = $stmt->fetchAll();

        // Grouper par section
        $bySection = [];
        foreach ($requests as $req) {
            $bySection[$req['cat_section'] ?? 'Autres'][] = $req;
        }

        $period['label']    = DocumentManager::periodLabel($period);
        $period['progress'] = DocumentManager::getPeriodProgress($periodId);
        if (!empty($period['deadline'])) {
            $period['days_left'] = (int)ceil((strtotime($period['deadline']) - time()) / 86400);
        }

        $pageTitle = 'Dépôt — ' . $period['label'];
        ob_start();
        include APP_PATH . '/Views/portail/depot.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Upload d'un fichier pour une demande spécifique (request_id).
     */
    public function uploadForRequest(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $clientId = $this->getClientId();

        if (!$clientId) {
            flash('error', 'Aucun profil client associé.');
            redirect('/login');
        }

        // === CHECK QUOTA STOCKAGE ===
        if (class_exists('PlatformSettings') && class_exists('QuotaManager')) {
            $action = PlatformSettings::get('quota_exceeded_action', 'warn');
            if ($action === 'block') {
                $usage = QuotaManager::forCabinet($cabinetId);
                if ($usage['storage']['percent'] !== null && $usage['storage']['percent'] >= 100) {
                    flash('error', '🚫 Quota de stockage atteint pour votre cabinet. Contactez votre administrateur.');
                    redirect('/portail');
                }
            }
        }

        $requestId = inputInt('request_id');
        if ($requestId <= 0) {
            flash('error', 'Demande invalide.');
            redirect('/portail');
        }

        // Vérifier l'appartenance de la demande
        $stmt = $db->prepare("
            SELECT r.*, d.client_id
            FROM document_requests r
            JOIN dossiers d ON r.dossier_id = d.id
            WHERE r.id = ? AND r.cabinet_id = ? AND d.client_id = ?
        ");
        $stmt->execute([$requestId, $cabinetId, $clientId]);
        $req = $stmt->fetch();
        if (!$req) {
            flash('error', 'Demande introuvable.');
            redirect('/portail');
        }

        // Support double : documents[] (multi) et document (ancien single)
        $filesData = [];
        if (!empty($_FILES['documents']) && is_array($_FILES['documents']['name'])) {
            // Cas multi-fichiers : normalise en tableau de fichiers individuels
            $count = count($_FILES['documents']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['documents']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                $filesData[] = [
                    'name'     => $_FILES['documents']['name'][$i],
                    'type'     => $_FILES['documents']['type'][$i],
                    'tmp_name' => $_FILES['documents']['tmp_name'][$i],
                    'error'    => $_FILES['documents']['error'][$i],
                    'size'     => $_FILES['documents']['size'][$i],
                ];
            }
        } elseif (!empty($_FILES['document']) && $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Cas mono-fichier (rétrocompatibilité)
            $filesData[] = $_FILES['document'];
        }

        if (empty($filesData)) {
            flash('error', 'Aucun fichier sélectionné.');
            redirect('/portail/depot?period_id=' . $req['period_id']);
        }

        $description = trim(input('description', ''));
        $uploaded = [];
        $errors = [];
        $firstDocumentId = null;

        // Prepared statement réutilisable
        $insertStmt = $db->prepare("
            INSERT INTO documents
                (cabinet_id, dossier_id, request_id, category, original_name, name, file_path, file_size, mime_type, extension, description, uploaded_by, created_at)
            VALUES (?, ?, ?, 'client_upload', ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        // Traiter chaque fichier
        foreach ($filesData as $fileData) {
            try {
                $fileInfo = Upload::handle($fileData, 'portail');
            } catch (\RuntimeException $e) {
                $errors[] = $fileData['name'] . ': ' . $e->getMessage();
                continue;
            }
            if (!$fileInfo) {
                $errors[] = $fileData['name'] . ': erreur lors du téléchargement';
                continue;
            }

            // Créer le document
            $insertStmt->execute([
                $cabinetId,
                $req['dossier_id'],
                $requestId,
                $fileInfo['original_name'],
                $fileInfo['name'],
                $fileInfo['file_path'],
                $fileInfo['file_size'],
                $fileInfo['mime_type'],
                $fileInfo['extension'],
                $description,
                $userId,
            ]);
            $docId = (int)$db->lastInsertId();
            if ($firstDocumentId === null) $firstDocumentId = $docId;

            $uploaded[] = $fileInfo['original_name'];
        }

        if (empty($uploaded)) {
            flash('error', 'Aucun fichier n\'a pu être enregistré. ' . implode(' · ', $errors));
            redirect('/portail/depot?period_id=' . $req['period_id']);
        }

        // Mettre à jour la demande (1 seule ligne, on cumule file_count)
        $db->prepare("
            UPDATE document_requests
            SET status = 'received',
                file_id = COALESCE(file_id, ?),
                file_count = file_count + ?,
                received_at = COALESCE(received_at, NOW())
            WHERE id = ?
        ")->execute([$firstDocumentId, count($uploaded), $requestId]);

        // Si toutes les demandes de la période sont reçues → marquer la période comme 'complete'
        $progress = DocumentManager::getPeriodProgress((int)$req['period_id']);
        if ($progress['percentage'] >= 100) {
            $db->prepare("UPDATE document_periods SET status = 'complete', completed_at = NOW() WHERE id = ? AND status IN ('open','collecting')")
               ->execute([$req['period_id']]);
        } else {
            $db->prepare("UPDATE document_periods SET status = 'collecting' WHERE id = ? AND status = 'open'")
               ->execute([$req['period_id']]);
        }

        // Notifier le cabinet (1 notification globale pour le batch)
        $batchLabel = count($uploaded) === 1
            ? $uploaded[0]
            : count($uploaded) . ' documents (' . implode(', ', array_slice($uploaded, 0, 3)) . (count($uploaded) > 3 ? '...' : '') . ')';
        $this->notifyCabinetOfUpload($cabinetId, (int)$req['dossier_id'], $batchLabel);

        Audit::log('portal_request_uploaded', 'document_request', $requestId, null, [
            'count'      => count($uploaded),
            'files'      => $uploaded,
            'errors'     => $errors,
        ]);

        // Message flash adapté
        if (count($uploaded) === 1) {
            $msg = '✅ Document « ' . $uploaded[0] . ' » envoyé avec succès.';
        } else {
            $msg = '✅ ' . count($uploaded) . ' documents envoyés avec succès.';
        }
        if (!empty($errors)) {
            $msg .= ' ⚠️ ' . count($errors) . ' échec(s) : ' . implode(' · ', $errors);
            flash('info', $msg);
        } else {
            flash('success', $msg);
        }

        redirect('/portail/depot?period_id=' . $req['period_id']);
    }


    // ========================================================================
    // GED CLIENT : visualiser, télécharger, supprimer les fichiers déposés
    // ========================================================================

    /**
     * Récupère le document ET vérifie que le client connecté y a bien accès.
     * Retourne [document, request] ou redirige en cas d'erreur.
     */
    private function fetchClientDocument(int $documentId): array
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();

        if (!$clientId) {
            flash('error', 'Aucun profil client associé.');
            redirect('/login');
        }

        // Le document doit : appartenir au cabinet, être dans un dossier du client,
        // être un upload client (catégorie 'client_upload'), non supprimé.
        $stmt = $db->prepare("
            SELECT d.*, r.id AS req_id, r.status AS req_status, r.period_id,
                   c.label AS cat_label, c.icon AS cat_icon
            FROM documents d
            LEFT JOIN document_requests r ON r.id = d.request_id
            LEFT JOIN document_categories c ON c.id = r.category_id
            INNER JOIN dossiers dos ON dos.id = d.dossier_id
            WHERE d.id = ?
              AND d.cabinet_id = ?
              AND d.category = 'client_upload'
              AND d.deleted_at IS NULL
              AND dos.client_id = ?
        ");
        $stmt->execute([$documentId, $cabinetId, $clientId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            flash('error', 'Document introuvable ou accès refusé.');
            redirect('/portail');
        }

        return $doc;
    }

    /**
     * Aperçu inline d'un fichier (PDF, image) dans le navigateur.
     * URL : GET /portail/document/view?id=123
     */
    public function documentView(): void
    {
        $id = inputInt('id');
        if ($id <= 0) {
            http_response_code(404);
            echo 'Document invalide.';
            exit;
        }

        $doc = $this->fetchClientDocument($id);

        $fullPath = UPLOAD_PATH . '/' . $doc['file_path'];
        if (!file_exists($fullPath)) {
            http_response_code(404);
            echo 'Fichier introuvable sur le serveur.';
            exit;
        }

        $previewable = in_array(strtolower($doc['extension']), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp']);
        if (!$previewable) {
            // Pour les types non previewables (xlsx, docx...), télécharger à la place
            $this->streamFile($fullPath, $doc, 'attachment');
            return;
        }

        Audit::log('portal_document_viewed', 'document', $id);
        $this->streamFile($fullPath, $doc, 'inline');
    }

    /**
     * Téléchargement forcé d'un fichier.
     * URL : GET /portail/document/download?id=123
     */
    public function documentDownload(): void
    {
        $id = inputInt('id');
        if ($id <= 0) {
            flash('error', 'Document invalide.');
            redirect('/portail');
        }

        $doc = $this->fetchClientDocument($id);

        $fullPath = UPLOAD_PATH . '/' . $doc['file_path'];
        if (!file_exists($fullPath)) {
            flash('error', 'Fichier introuvable sur le serveur.');
            redirect('/portail/depot?period_id=' . $doc['period_id']);
        }

        Audit::log('portal_document_downloaded', 'document', $id);
        $this->streamFile($fullPath, $doc, 'attachment');
    }

    /**
     * Helper : envoie le fichier au navigateur avec les bons headers.
     */
    private function streamFile(string $fullPath, array $doc, string $disposition): void
    {
        $mime = $doc['mime_type'] ?: 'application/octet-stream';
        $name = addslashes($doc['original_name']);

        // Nettoyer tout output buffer avant d'envoyer les headers
        while (ob_get_level() > 0) ob_end_clean();

        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . $disposition . '; filename="' . $name . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        readfile($fullPath);
        exit;
    }

    /**
     * Suppression (soft delete) d'un fichier par le client.
     * URL : POST /portail/document/delete
     *
     * Règle métier : impossible de supprimer un document validé par le cabinet.
     * Si c'est le dernier fichier de la demande, la demande repasse en 'pending'.
     */
    public function documentDelete(): void
    {
        $id = inputInt('id');
        if ($id <= 0) {
            flash('error', 'Document invalide.');
            redirect('/portail');
        }

        $doc = $this->fetchClientDocument($id);

        // Règle : pas de suppression si le cabinet a validé
        if ($doc['req_status'] === 'validated') {
            flash('error', '🔒 Ce document a été validé par votre cabinet comptable. Il ne peut plus être supprimé. Contactez votre cabinet si nécessaire.');
            redirect('/portail/depot?period_id=' . $doc['period_id']);
        }

        $db = Database::getInstance();

        // Soft delete du document
        $db->prepare("UPDATE documents SET deleted_at = NOW() WHERE id = ?")
           ->execute([$id]);

        // Mettre à jour la demande : décrémenter file_count
        $requestId = (int)$doc['req_id'];
        if ($requestId > 0) {
            // Compter les fichiers restants (actifs) pour cette demande
            $count = $db->prepare("
                SELECT COUNT(*) FROM documents
                WHERE request_id = ? AND deleted_at IS NULL
            ");
            $count->execute([$requestId]);
            $remaining = (int)$count->fetchColumn();

            // Récupérer un file_id de référence (le plus récent restant)
            $newFileId = null;
            if ($remaining > 0) {
                $lastStmt = $db->prepare("
                    SELECT id FROM documents
                    WHERE request_id = ? AND deleted_at IS NULL
                    ORDER BY created_at DESC LIMIT 1
                ");
                $lastStmt->execute([$requestId]);
                $newFileId = $lastStmt->fetchColumn() ?: null;
            }

            if ($remaining === 0) {
                // Plus aucun fichier → demande retourne à 'pending'
                $db->prepare("
                    UPDATE document_requests
                    SET status = 'pending',
                        file_id = NULL,
                        file_count = 0,
                        received_at = NULL
                    WHERE id = ?
                ")->execute([$requestId]);
            } else {
                $db->prepare("
                    UPDATE document_requests
                    SET file_id = ?,
                        file_count = ?
                    WHERE id = ?
                ")->execute([$newFileId, $remaining, $requestId]);
            }

            // Mettre à jour le statut global de la période
            $progress = DocumentManager::getPeriodProgress((int)$doc['period_id']);
            if ($progress['received'] === 0) {
                $db->prepare("UPDATE document_periods SET status = 'open', completed_at = NULL WHERE id = ?")
                   ->execute([$doc['period_id']]);
            } elseif ($progress['percentage'] < 100) {
                $db->prepare("UPDATE document_periods SET status = 'collecting', completed_at = NULL WHERE id = ? AND status = 'complete'")
                   ->execute([$doc['period_id']]);
            }
        }

        Audit::log('portal_document_deleted', 'document', $id, null, [
            'original_name' => $doc['original_name'],
            'request_id'    => $requestId,
        ]);

        flash('success', '🗑️ Document « ' . $doc['original_name'] . ' » supprimé.');
        redirect('/portail/depot?period_id=' . $doc['period_id']);
    }

    /**
     * API JSON : liste des fichiers d'une demande.
     * Utilisé par la vue depot.php pour afficher la liste des fichiers
     * déposés par catégorie.
     * URL : GET /portail/request-files?request_id=123
     */
    public function requestFiles(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();

        if (!$clientId) {
            jsonResponse(['error' => 'Non authentifié.'], 401);
        }

        $requestId = inputInt('request_id');
        if ($requestId <= 0) {
            jsonResponse(['error' => 'Demande invalide.'], 400);
        }

        // Vérifier que la demande appartient bien à un dossier du client
        $reqStmt = $db->prepare("
            SELECT r.id, r.status, r.validated_at
            FROM document_requests r
            INNER JOIN dossiers d ON d.id = r.dossier_id
            WHERE r.id = ? AND r.cabinet_id = ? AND d.client_id = ?
        ");
        $reqStmt->execute([$requestId, $cabinetId, $clientId]);
        $req = $reqStmt->fetch();

        if (!$req) {
            jsonResponse(['error' => 'Demande introuvable.'], 404);
        }

        // Lister les fichiers rattachés à cette demande
        $filesStmt = $db->prepare("
            SELECT id, original_name, file_size, mime_type, extension, created_at
            FROM documents
            WHERE request_id = ?
              AND category = 'client_upload'
              AND deleted_at IS NULL
            ORDER BY created_at ASC
        ");
        $filesStmt->execute([$requestId]);
        $files = $filesStmt->fetchAll();

        // Ajouter URL de preview/download + icône
        $result = array_map(function ($f) {
            return [
                'id'            => (int)$f['id'],
                'name'          => $f['original_name'],
                'size'          => (int)$f['file_size'],
                'size_label'    => self::formatBytes((int)$f['file_size']),
                'extension'     => strtolower($f['extension']),
                'icon'          => self::fileIconForExt(strtolower($f['extension'])),
                'view_url'      => '/portail/document/view?id=' . (int)$f['id'],
                'download_url'  => '/portail/document/download?id=' . (int)$f['id'],
                'previewable'   => in_array(strtolower($f['extension']), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp']),
                'uploaded_at'   => $f['created_at'],
                'uploaded_label'=> formatDateTime($f['created_at']),
            ];
        }, $files);

        jsonResponse([
            'files'      => $result,
            'count'      => count($result),
            'status'     => $req['status'],
            'is_locked'  => $req['status'] === 'validated',
        ]);
    }

    /**
     * Formater une taille en octets → Ko / Mo.
     */
    private static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) return $bytes . ' o';
        if ($bytes < 1024 * 1024) return number_format($bytes / 1024, 1) . ' Ko';
        return number_format($bytes / (1024 * 1024), 2) . ' Mo';
    }

    /**
     * Icône emoji selon l'extension.
     */
    private static function fileIconForExt(string $ext): string
    {
        $map = [
            'pdf'  => '📕',
            'jpg'  => '🖼️', 'jpeg' => '🖼️', 'png' => '🖼️', 'gif' => '🖼️', 'webp' => '🖼️',
            'xlsx' => '📊', 'xls' => '📊', 'csv' => '📊',
            'doc'  => '📄', 'docx' => '📄',
            'zip'  => '🗜️', 'rar' => '🗜️',
        ];
        return $map[$ext] ?? '📎';
    }

    /**
     * Notifier les admins du cabinet qu'un document a été déposé.
     */
    private function notifyCabinetOfUpload(int $cabinetId, int $dossierId, string $fileName): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.cabinet_id = ?
              AND u.status = 'active'
              AND u.deleted_at IS NULL
              AND r.name IN ('cabinet_admin','expert','senior')
        ");
        $stmt->execute([$cabinetId]);
        $admins = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        // Trouver le nom du client
        $dStmt = $db->prepare("SELECT c.name FROM dossiers d LEFT JOIN clients c ON d.client_id = c.id WHERE d.id = ?");
        $dStmt->execute([$dossierId]);
        $clientName = $dStmt->fetchColumn() ?: 'un client';

        $title   = '📤 Nouveau dépôt de document';
        $message = "{$clientName} a déposé : {$fileName}";

        foreach ($admins as $adminId) {
            $db->prepare("INSERT INTO notifications (cabinet_id, user_id, type, title, message, link) VALUES (?, ?, 'info', ?, ?, ?)")
                ->execute([$cabinetId, $adminId, $title, $message, '/portail-admin']);
        }
    }

    /**
     * Historique des périodes (toutes périodes du client, incluant validées/closes).
     */
    public function historique(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();
        if (!$clientId) redirect('/login');

        $stmt = $db->prepare("SELECT id FROM dossiers WHERE cabinet_id = ? AND client_id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId, $clientId]);
        $dossierIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        $periods = [];
        if (!empty($dossierIds)) {
            $placeholders = implode(',', array_fill(0, count($dossierIds), '?'));
            $stmt = $db->prepare("
                SELECT p.*, d.ref AS dossier_ref, d.label AS dossier_label
                FROM document_periods p
                JOIN dossiers d ON p.dossier_id = d.id
                WHERE p.cabinet_id = ?
                  AND p.dossier_id IN ($placeholders)
                ORDER BY p.year DESC, p.month DESC, p.quarter DESC, p.volet
                LIMIT 50
            ");
            $stmt->execute(array_merge([$cabinetId], $dossierIds));
            $periods = $stmt->fetchAll();

            foreach ($periods as &$period) {
                $period['progress'] = DocumentManager::getPeriodProgress((int)$period['id']);
                $period['label']    = DocumentManager::periodLabel($period);
            }
            unset($period);
        }

        $pageTitle = 'Historique';
        ob_start();
        include APP_PATH . '/Views/portail/historique.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * List missions for client's dossiers.
     */
    public function missions(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();

        if (!$clientId) {
            flash('error', 'Aucun profil client associé.');
            redirect('/login');
        }

        $sql = "SELECT m.*, d.label as dossier_label, d.ref as dossier_ref,
                n.name as nature_name
                FROM missions m
                JOIN dossiers d ON m.dossier_id = d.id
                LEFT JOIN natures n ON m.nature_id = n.id
                WHERE m.cabinet_id = ? AND d.client_id = ? AND m.deleted_at IS NULL AND d.deleted_at IS NULL";
        $params = [$cabinetId, $clientId];

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY m.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $missions = $stmt->fetchAll();

        $pageTitle = 'Mes missions';
        ob_start();
        include APP_PATH . '/Views/portail/missions.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * List client-visible documents with upload capability.
     */
    public function documents(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();

        if (!$clientId) {
            flash('error', 'Aucun profil client associé.');
            redirect('/login');
        }

        $sql = "SELECT doc.*, d.label as dossier_label, d.ref as dossier_ref
                FROM documents doc
                JOIN dossiers d ON doc.dossier_id = d.id
                WHERE doc.cabinet_id = ? AND d.client_id = ? AND doc.deleted_at IS NULL AND d.deleted_at IS NULL";
        $params = [$cabinetId, $clientId];

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY doc.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();

        // Load client's dossiers for upload form
        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND client_id = ? AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId, $clientId]);
        $dossiers = $stmt->fetchAll();

        $pageTitle = 'Mes documents';
        ob_start();
        include APP_PATH . '/Views/portail/documents.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Client uploads a document.
     */
    public function upload(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $clientId = $this->getClientId();

        if (!$clientId) {
            flash('error', 'Aucun profil client associé.');
            redirect('/login');
        }

        if (empty($_FILES['document']) || $_FILES['document']['error'] === UPLOAD_ERR_NO_FILE) {
            flash('error', 'Aucun fichier sélectionné.');
            redirect('/portail/documents');
        }

        // Verify the selected dossier belongs to this client
        $dossierId = inputInt('dossier_id');
        if ($dossierId) {
            $stmt = $db->prepare("SELECT id FROM dossiers WHERE id = ? AND cabinet_id = ? AND client_id = ? AND deleted_at IS NULL");
            $stmt->execute([$dossierId, $cabinetId, $clientId]);
            if (!$stmt->fetch()) {
                flash('error', 'Dossier introuvable.');
                redirect('/portail/documents');
            }
        }

        try {
            $fileInfo = Upload::handle($_FILES['document'], 'portail');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/portail/documents');
        }

        if (!$fileInfo) {
            flash('error', 'Erreur lors du téléchargement.');
            redirect('/portail/documents');
        }

        $description = trim(input('description', ''));

        $stmt = $db->prepare("INSERT INTO documents (cabinet_id, dossier_id, category, original_name, name, file_path, file_size, mime_type, extension, description, uploaded_by, created_at) VALUES (?, ?, 'client_upload', ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $cabinetId,
            $dossierId ?: null,
            $fileInfo['original_name'],
            $fileInfo['name'],
            $fileInfo['file_path'],
            $fileInfo['file_size'],
            $fileInfo['mime_type'],
            $fileInfo['extension'],
            $description,
            $userId,
        ]);

        Audit::log('client_document_uploaded', 'document', (int)$db->lastInsertId());
        flash('success', 'Document envoyé avec succès.');
        redirect('/portail/documents');
    }

    /**
     * Inbox client : liste des conversations groupées par thread.
     * (Identique au fonctionnement côté cabinet /messages)
     */
    public function messages(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();
        $userId = Auth::id();

        if (!$clientId) {
            flash('error', 'Aucun profil client associé.');
            redirect('/login');
        }

        $filter = input('filter', 'active');  // active / unread / archived
        $search = trim(input('search', ''));

        // WHERE construction
        $where = ["m.cabinet_id = ?", "(m.sender_id = ? OR m.receiver_id = ?)"];
        $params = [$cabinetId, $userId, $userId];

        // Filtre actif/archivé
        if ($filter === 'archived') {
            $where[] = "m.archived_at IS NOT NULL";
        } else {
            $where[] = "m.archived_at IS NULL";
        }

        if (!empty($search)) {
            $where[] = "(m.subject LIKE ? OR m.body LIKE ?)";
            $s = '%' . $search . '%';
            array_push($params, $s, $s);
        }

        $whereClause = implode(' AND ', $where);

        $sql = "
            SELECT m.id, m.sender_id, m.receiver_id, m.parent_id, m.subject, m.body,
                   m.is_read, m.archived_at, m.created_at,
                   COALESCE(m.parent_id, m.id) AS thread_root,
                   s.first_name AS sender_first, s.last_name AS sender_last,
                   sr.name AS sender_role
            FROM messages m
            LEFT JOIN users s ON s.id = m.sender_id
            LEFT JOIN roles sr ON sr.id = s.role_id
            WHERE {$whereClause}
            ORDER BY m.created_at DESC
            LIMIT 500
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $raw = $stmt->fetchAll();

        // Déduplication + groupement par thread
        $threads = [];
        $seenBodyKeys = [];
        foreach ($raw as $m) {
            $rootId = $m['thread_root'];
            $isFromMe = ((int)$m['sender_id'] === $userId);

            // Dédupliquer les messages que le client a envoyés (N copies créées)
            if ($isFromMe) {
                $bodyKey = $m['sender_id'] . '|' . md5($m['body']) . '|' . substr($m['created_at'], 0, 16);
                if (isset($seenBodyKeys[$bodyKey])) continue;
                $seenBodyKeys[$bodyKey] = true;
            }

            // Initialiser le thread si nouveau
            if (!isset($threads[$rootId])) {
                $threads[$rootId] = [
                    'root_id'      => $rootId,
                    'last_msg'     => $m,
                    'latest_at'    => $m['created_at'],
                    'count'        => 0,
                    'unread_count' => 0,
                    'has_unread'   => false,
                    'is_archived'  => !empty($m['archived_at']),
                ];
            }
            $threads[$rootId]['count']++;

            // Non lu ?
            if (!$isFromMe && (int)$m['receiver_id'] === $userId && !$m['is_read']) {
                $threads[$rootId]['unread_count']++;
                $threads[$rootId]['has_unread'] = true;
            }
        }

        // Filtre "unread"
        if ($filter === 'unread') {
            $threads = array_filter($threads, fn($t) => $t['has_unread']);
        }

        $threadsList = array_values($threads);
        usort($threadsList, fn($a, $b) => strcmp($b['latest_at'], $a['latest_at']));

        // Stats
        $s = $db->prepare("SELECT COUNT(*) FROM messages WHERE cabinet_id = ? AND receiver_id = ? AND is_read = 0 AND archived_at IS NULL");
        $s->execute([$cabinetId, $userId]);
        $unreadCount = (int)$s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(DISTINCT COALESCE(parent_id, id)) FROM messages WHERE cabinet_id = ? AND (sender_id = ? OR receiver_id = ?) AND archived_at IS NULL");
        $s->execute([$cabinetId, $userId, $userId]);
        $totalActive = (int)$s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(DISTINCT COALESCE(parent_id, id)) FROM messages WHERE cabinet_id = ? AND (sender_id = ? OR receiver_id = ?) AND archived_at IS NOT NULL");
        $s->execute([$cabinetId, $userId, $userId]);
        $totalArchived = (int)$s->fetchColumn();

        // Nom du client
        $clStmt = $db->prepare("SELECT name FROM clients WHERE id = ? LIMIT 1");
        $clStmt->execute([$clientId]);
        $clientName = $clStmt->fetchColumn() ?: '';

        $threads = $threadsList;
        $pageTitle = 'Messagerie';
        ob_start();
        include APP_PATH . '/Views/portail/messages.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Vue d'une conversation (fil de discussion complet).
     */
    public function messageShow(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();
        $userId = Auth::id();

        if (!$clientId) redirect('/login');

        $id = inputInt('id');

        // Vérifier l'accès
        $stmt = $db->prepare("SELECT * FROM messages WHERE id = ? AND cabinet_id = ? AND (sender_id = ? OR receiver_id = ?)");
        $stmt->execute([$id, $cabinetId, $userId, $userId]);
        $message = $stmt->fetch();
        if (!$message) {
            flash('error', 'Message introuvable.');
            redirect('/portail/messages');
        }

        $rootId = $message['parent_id'] ?? $message['id'];

        // Récupérer tous les messages du thread
        $threadStmt = $db->prepare("
            SELECT m.*, u.first_name, u.last_name, r.name AS role_name
            FROM messages m
            LEFT JOIN users u ON u.id = m.sender_id
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE m.cabinet_id = ?
              AND (m.id = ? OR m.parent_id = ?)
              AND (m.sender_id = ? OR m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $threadStmt->execute([$cabinetId, $rootId, $rootId, $userId, $userId]);
        $rawThread = $threadStmt->fetchAll();

        // Déduplication des messages envoyés par le client (N copies)
        $thread = [];
        $seenKeys = [];
        foreach ($rawThread as $m) {
            if ((int)$m['sender_id'] === $userId) {
                $k = md5($m['body']) . '|' . substr($m['created_at'], 0, 16);
                if (isset($seenKeys[$k])) continue;
                $seenKeys[$k] = true;
            }
            $thread[] = $m;
        }

        // Marquer tous les messages non lus (du thread) comme lus
        $db->prepare("UPDATE messages SET is_read = 1
                      WHERE cabinet_id = ? AND receiver_id = ?
                        AND is_read = 0
                        AND (id = ? OR parent_id = ?)")
           ->execute([$cabinetId, $userId, $rootId, $rootId]);

        // Nom du client
        $clStmt = $db->prepare("SELECT name FROM clients WHERE id = ? LIMIT 1");
        $clStmt->execute([$clientId]);
        $clientName = $clStmt->fetchColumn() ?: '';

        $isArchived = !empty($message['archived_at']);

        $pageTitle = $message['subject'] ?: 'Message';
        ob_start();
        include APP_PATH . '/Views/portail/message-show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Archive un thread entier (tous les messages liés).
     */
    public function messageArchive(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $id = inputInt('id');

        // Trouver le root
        $stmt = $db->prepare("SELECT COALESCE(parent_id, id) AS root FROM messages WHERE id = ? AND cabinet_id = ? AND (sender_id = ? OR receiver_id = ?)");
        $stmt->execute([$id, $cabinetId, $userId, $userId]);
        $rootId = $stmt->fetchColumn();

        if (!$rootId) {
            flash('error', 'Message introuvable.');
            redirect('/portail/messages');
        }

        // Archiver tous les messages du thread où le client est concerné
        $db->prepare("UPDATE messages SET archived_at = NOW()
                      WHERE cabinet_id = ?
                        AND (id = ? OR parent_id = ?)
                        AND (sender_id = ? OR receiver_id = ?)")
           ->execute([$cabinetId, $rootId, $rootId, $userId, $userId]);

        Audit::log('portal_message_archived', 'message', (int)$rootId);
        flash('success', '✅ Conversation archivée.');
        redirect('/portail/messages');
    }

    /**
     * Désarchive un thread.
     */
    public function messageUnarchive(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $id = inputInt('id');

        $stmt = $db->prepare("SELECT COALESCE(parent_id, id) AS root FROM messages WHERE id = ? AND cabinet_id = ? AND (sender_id = ? OR receiver_id = ?)");
        $stmt->execute([$id, $cabinetId, $userId, $userId]);
        $rootId = $stmt->fetchColumn();

        if (!$rootId) {
            redirect('/portail/messages');
        }

        $db->prepare("UPDATE messages SET archived_at = NULL
                      WHERE cabinet_id = ?
                        AND (id = ? OR parent_id = ?)
                        AND (sender_id = ? OR receiver_id = ?)")
           ->execute([$cabinetId, $rootId, $rootId, $userId, $userId]);

        Audit::log('portal_message_unarchived', 'message', (int)$rootId);
        flash('success', '✅ Conversation désarchivée.');
        redirect('/portail/messages?filter=archived');
    }

    /**
     * Page composer : nouveau message.
     */
    public function messageCompose(): void
    {
        $clientId = $this->getClientId();
        if (!$clientId) redirect('/login');

        $pageTitle = 'Nouveau message';
        ob_start();
        include APP_PATH . '/Views/portail/message-compose.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Client envoie un message (nouveau ou réponse à un thread).
     *
     * - Si `reply_to` fourni : c'est une réponse dans un thread existant
     * - Sinon : nouveau message (nouveau thread)
     *
     * Dans les 2 cas, le message est envoyé à TOUS les admins/experts actifs
     * du cabinet. Côté BDD, c'est 1 ligne par destinataire avec le même parent_id.
     */
    public function sendMessage(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $clientId = $this->getClientId();

        if (!$clientId) {
            flash('error', 'Aucun profil client associé.');
            redirect('/login');
        }

        $body = trim(input('body', ''));
        $subject = trim(input('subject', ''));
        $replyTo = inputInt('reply_to');  // ID du message auquel on répond (optionnel)

        if (empty($body)) {
            flash('error', 'Le message ne peut pas être vide.');
            redirect($replyTo ? '/portail/messages/show?id=' . $replyTo : '/portail/messages');
        }

        // Déterminer le parent_id
        $parentId = null;
        if ($replyTo > 0) {
            // Réponse à un thread spécifique : utiliser le root du thread
            $stmt = $db->prepare("SELECT COALESCE(parent_id, id) AS root FROM messages WHERE id = ? AND cabinet_id = ? AND (sender_id = ? OR receiver_id = ?)");
            $stmt->execute([$replyTo, $cabinetId, $userId, $userId]);
            $parentId = $stmt->fetchColumn() ?: null;
        }
        // Sinon : pas de parent_id = nouveau thread

        // Trouver les destinataires : admins + experts + seniors actifs du cabinet
        $stmt = $db->prepare("
            SELECT u.id
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.cabinet_id = ?
              AND u.status = 'active'
              AND u.deleted_at IS NULL
              AND r.name IN ('cabinet_admin','expert','senior')
        ");
        $stmt->execute([$cabinetId]);
        $recipientIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        if (empty($recipientIds)) {
            flash('error', 'Aucun destinataire disponible. Contactez l\'administrateur.');
            redirect('/portail/messages');
        }

        // Insérer 1 message par destinataire (avec le même parent_id pour tous)
        $insertStmt = $db->prepare("INSERT INTO messages (cabinet_id, sender_id, receiver_id, subject, body, parent_id, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $firstMessageId = null;
        foreach ($recipientIds as $rid) {
            $insertStmt->execute([$cabinetId, $userId, $rid, $subject, $body, $parentId]);
            if ($firstMessageId === null) {
                $firstMessageId = (int)$db->lastInsertId();
            }
        }

        Audit::log('client_message_sent', 'message', $firstMessageId, null, [
            'recipients' => count($recipientIds),
            'parent_id'  => $parentId,
            'is_reply'   => $replyTo > 0,
        ]);

        flash('success', '✅ Message envoyé à votre cabinet.');

        // Redirection intelligente : si c'était une réponse, retour au fil
        if ($replyTo > 0 && $firstMessageId) {
            redirect('/portail/messages/show?id=' . $firstMessageId);
        }
        redirect('/portail/messages');
    }
}
