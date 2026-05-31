<?php
/**
 * SaisieController — Saisie comptable côté client (avec extraction IA).
 *
 * Le client ouvre la page /portail/saisie?period_id=X&section=ventes,
 * voit ses PDF uploadés, clique "Extraire" pour que l'IA pré-remplisse
 * le tableau, corrige si besoin, puis envoie au cabinet.
 *
 * Statuts :
 *   draft     → Brouillon modifiable par le client
 *   submitted → Envoyé au cabinet (client ne peut plus modifier)
 *   validated → Validé par le cabinet (figé)
 *   rejected  → Refusé, retour au client pour correction
 */
class SaisieController
{
    /**
     * Récupère le client_id associé à l'utilisateur connecté.
     * Retourne null si l'utilisateur n'est pas un client portail.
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
     * Vérifie que la période appartient bien à un dossier du client connecté.
     * Retourne [period, dossier] ou redirige en erreur.
     */
    private function fetchPeriodForClient(int $periodId): array
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();

        if (!$clientId) {
            flash('error', 'Profil client introuvable.');
            redirect('/login');
        }

        $stmt = $db->prepare("
            SELECT p.*, d.id AS dossier_id, d.label AS dossier_label, d.ref AS dossier_ref,
                   cl.name AS client_name
            FROM document_periods p
            INNER JOIN dossiers d ON d.id = p.dossier_id
            INNER JOIN clients cl ON cl.id = d.client_id
            WHERE p.id = ? AND p.cabinet_id = ? AND cl.id = ?
        ");
        $stmt->execute([$periodId, $cabinetId, $clientId]);
        $data = $stmt->fetch();

        if (!$data) {
            flash('error', 'Période introuvable ou accès refusé.');
            redirect('/portail');
        }

        // Construire le label (colonne absente en BDD)
        $data['label'] = self::buildPeriodLabel(
            $data['frequency'],
            (int)$data['year'],
            $data['month'] ? (int)$data['month'] : null,
            $data['quarter'] ? (int)$data['quarter'] : null,
            $data['volet']
        );

        return $data;
    }

    /**
     * Construit un label lisible pour une période (la colonne n'existe pas en BDD).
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

    // ========================================================================
    // VUE PRINCIPALE : tableau de saisie
    // ========================================================================
    public function index(): void
    {
        $periodId = inputInt('period_id');
        $section = input('section', 'ventes');
        $allowedSections = ['ventes', 'achats', 'banque', 'caisse', 'paie', 'immo', 'autre'];
        if (!in_array($section, $allowedSections)) $section = 'ventes';

        $period = $this->fetchPeriodForClient($periodId);
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();
        $db = Database::getInstance();

        // Récupérer les lignes de saisie existantes
        $stmt = $db->prepare("
            SELECT e.*, d.original_name AS doc_name, d.extension AS doc_ext
            FROM client_entries e
            LEFT JOIN documents d ON d.id = e.document_id
            WHERE e.period_id = ?
              AND e.section = ?
              AND e.dossier_id = ?
              AND e.deleted_at IS NULL
            ORDER BY e.line_no ASC, e.id ASC
        ");
        $stmt->execute([$periodId, $section, $period['dossier_id']]);
        $entries = $stmt->fetchAll();

        // Statut global de la saisie pour cette section
        $status = $this->computeSectionStatus($entries);

        // Récupérer les documents uploadés STRICTEMENT pour cette période et cette section
        // On filtre par période (request_id → period_id) et par correspondance catégorie → section
        $sectionCategoryCodes = self::getCategoryCodesForSection($section);
        $placeholders = implode(',', array_fill(0, count($sectionCategoryCodes), '?'));

        // Construire la requête : tous les docs client de cette période ET de cette section
        $sql = "
            SELECT DISTINCT d.id, d.original_name, d.extension, d.file_size, d.created_at, d.request_id,
                   c.code AS cat_code, c.label AS cat_label, c.icon AS cat_icon, c.volet
            FROM documents d
            INNER JOIN document_requests r ON r.id = d.request_id
            INNER JOIN document_categories c ON c.id = r.category_id
            WHERE d.dossier_id = ?
              AND d.cabinet_id = ?
              AND d.category = 'client_upload'
              AND d.deleted_at IS NULL
              AND r.period_id = ?
              AND c.code IN ($placeholders)
            ORDER BY d.created_at DESC
            LIMIT 100
        ";
        $params = array_merge(
            [$period['dossier_id'], $cabinetId, $periodId],
            $sectionCategoryCodes
        );
        $docsStmt = $db->prepare($sql);
        $docsStmt->execute($params);
        $documents = $docsStmt->fetchAll();

        // Configuration IA pour info client
        $aiEnabled = AiExtractor::isEnabled();

        // Calcul des totaux pour affichage
        $totals = $this->computeTotals($entries);

        $pageTitle = 'Saisie ' . ucfirst($section) . ' — ' . ($period['label'] ?? '');
        ob_start();
        include APP_PATH . '/Views/portail/saisie.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Retourne les codes de catégories pertinents pour une section de saisie.
     * Permet de filtrer les documents affichés : on ne montre dans "Ventes"
     * que les docs qui appartiennent à des catégories de ventes.
     */
    private static function getCategoryCodesForSection(string $section): array
    {
        $map = [
            'ventes' => [
                'tva_ventes_factures',
                'tva_ventes_especes',
                'tva_ventes_journal',
                'tva_ventes_contrats',
                'tva_ventes_avoirs',
                'bilan_factures_ventes',
                'autre_divers',  // Catégorie générique si le client s'est trompé
            ],
            'achats' => [
                'tva_achats_fournisseurs',
                'tva_achats_frais',
                'tva_achats_avoirs',
                'tva_achats_immos',
                'tva_achats_depenses_diverses',
                'bilan_factures_fournisseurs',
                'bilan_immos_factures',
                'autre_divers',
            ],
            'banque' => [
                'tva_banque_releves',
                'tva_banque_avis_debit',
                'tva_banque_avis_credit',
                'bilan_rapprochements',
                'bilan_releves_annee',
                'autre_divers',
            ],
            'caisse' => [
                'tva_caisse_etat',
                'bilan_situation_caisse',
                'autre_divers',
            ],
            'paie' => [
                'social_bulletins',
                'social_cnss',
                'social_contrats',
                'social_pointage',
                'social_conges_etats',
                'social_primes_variables',
                'autre_divers',
            ],
            'immo' => [
                'tva_achats_immos',
                'bilan_immos_factures',
                'bilan_amortissements',
                'bilan_leasing',
                'autre_divers',
            ],
            'autre' => [
                // Pour "autre", on prend quelques catégories moins courantes + générique
                'tva_declaration_prec',
                'tva_recus_impots',
                'bilan_dossier_import',
                'autre_divers',
            ],
        ];
        return $map[$section] ?? ['autre_divers'];
    }

    /**
     * Calcule le statut général d'une section (selon les statuts des entries).
     */
    private function computeSectionStatus(array $entries): string
    {
        if (empty($entries)) return 'empty';
        $statuses = array_column($entries, 'status');
        if (in_array('rejected', $statuses)) return 'rejected';
        if (in_array('draft', $statuses)) return 'draft';
        if (!in_array('validated', $statuses) && in_array('submitted', $statuses)) return 'submitted';
        if (count(array_unique($statuses)) === 1 && $statuses[0] === 'validated') return 'validated';
        return 'partial';
    }

    private function computeTotals(array $entries): array
    {
        $ht = 0.0; $tva = 0.0; $ttc = 0.0;
        foreach ($entries as $e) {
            $ht  += (float)($e['montant_ht'] ?? 0);
            $tva += (float)($e['montant_tva'] ?? 0);
            $ttc += (float)($e['montant_ttc'] ?? 0);
        }
        return ['ht' => $ht, 'tva' => $tva, 'ttc' => $ttc, 'count' => count($entries)];
    }

    // ========================================================================
    // SAUVEGARDE DES LIGNES (auto-save en AJAX)
    // ========================================================================
    public function save(): void
    {
        header('Content-Type: application/json');

        $periodId = inputInt('period_id');
        $section = input('section', 'ventes');
        $period = $this->fetchPeriodForClient($periodId);
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $db = Database::getInstance();

        // Refuser si section déjà soumise
        $statusCheck = $db->prepare("
            SELECT status FROM client_entries
            WHERE period_id = ? AND section = ? AND dossier_id = ? AND deleted_at IS NULL
            LIMIT 1
        ");
        $statusCheck->execute([$periodId, $section, $period['dossier_id']]);
        $existingStatus = $statusCheck->fetchColumn();
        if ($existingStatus === 'submitted' || $existingStatus === 'validated') {
            jsonResponse(['success' => false, 'error' => 'Saisie déjà envoyée au cabinet, modification impossible.'], 403);
        }

        // Lire les entries postées (JSON dans $_POST['entries'])
        $raw = $_POST['entries'] ?? '[]';
        $entries = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        if (!is_array($entries)) {
            jsonResponse(['success' => false, 'error' => 'Données invalides.'], 400);
        }

        $saved = 0;
        $deleted = 0;
        $keepIds = [];

        $upsert = $db->prepare("
            INSERT INTO client_entries
                (cabinet_id, dossier_id, period_id, section, status, line_no,
                 date_piece, reference, tiers, tiers_ice, description,
                 montant_ht, taux_tva, montant_tva, montant_ttc, mode_paiement,
                 document_id, source, ai_confidence, notes, created_by, updated_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, 'draft', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");

        $updateStmt = $db->prepare("
            UPDATE client_entries
            SET line_no = ?, date_piece = ?, reference = ?, tiers = ?, tiers_ice = ?,
                description = ?, montant_ht = ?, taux_tva = ?, montant_tva = ?, montant_ttc = ?,
                mode_paiement = ?, document_id = ?, source = ?, ai_confidence = ?, notes = ?,
                updated_by = ?, updated_at = NOW()
            WHERE id = ? AND cabinet_id = ? AND dossier_id = ? AND deleted_at IS NULL
        ");

        foreach ($entries as $idx => $e) {
            if (!is_array($e)) continue;

            // Nettoyer
            $id = (int)($e['id'] ?? 0);
            $line_no = (int)($e['line_no'] ?? ($idx + 1));
            $date_piece = self::safeDate($e['date_piece'] ?? null);
            $reference = self::safeStr($e['reference'] ?? null, 100);
            $tiers = self::safeStr($e['tiers'] ?? null, 255);
            $tiers_ice = self::safeStr($e['tiers_ice'] ?? null, 50);
            $description = self::safeStr($e['description'] ?? null, 500);
            $ht = self::safeFloat($e['montant_ht'] ?? 0);
            $tva_rate = self::safeFloat($e['taux_tva'] ?? 20, 20.0);
            $tva_amt = self::safeFloat($e['montant_tva'] ?? 0);
            $ttc = self::safeFloat($e['montant_ttc'] ?? 0);
            $paiement = self::safeStr($e['mode_paiement'] ?? null, 50);
            $doc_id = !empty($e['document_id']) ? (int)$e['document_id'] : null;
            $source = in_array($e['source'] ?? 'manual', ['manual', 'ai', 'ai_corrected']) ? $e['source'] : 'manual';
            $ai_conf = isset($e['ai_confidence']) ? self::safeFloat($e['ai_confidence']) : null;
            $notes = self::safeStr($e['notes'] ?? null, 500);

            // Ligne vide (aucune info) → on ignore
            if (empty($tiers) && empty($reference) && $ht == 0 && $ttc == 0) continue;

            if ($id > 0) {
                // Update
                $updateStmt->execute([
                    $line_no, $date_piece, $reference, $tiers, $tiers_ice, $description,
                    $ht, $tva_rate, $tva_amt, $ttc, $paiement, $doc_id, $source, $ai_conf, $notes,
                    $userId, $id, $cabinetId, $period['dossier_id'],
                ]);
                $keepIds[] = $id;
            } else {
                // Insert
                $upsert->execute([
                    $cabinetId, $period['dossier_id'], $periodId, $section, $line_no,
                    $date_piece, $reference, $tiers, $tiers_ice, $description,
                    $ht, $tva_rate, $tva_amt, $ttc, $paiement, $doc_id, $source, $ai_conf, $notes,
                    $userId, $userId,
                ]);
                $newId = (int)$db->lastInsertId();
                $keepIds[] = $newId;
            }
            $saved++;
        }

        // Supprimer les entries draft de cette section qui ne sont plus dans la liste (soft delete)
        $keepList = !empty($keepIds) ? implode(',', array_map('intval', $keepIds)) : '0';
        $deleteStmt = $db->prepare("
            UPDATE client_entries
            SET deleted_at = NOW()
            WHERE period_id = ? AND section = ? AND dossier_id = ?
              AND status = 'draft'
              AND deleted_at IS NULL
              AND id NOT IN ($keepList)
        ");
        $deleteStmt->execute([$periodId, $section, $period['dossier_id']]);
        $deleted = $deleteStmt->rowCount();

        jsonResponse([
            'success' => true,
            'saved' => $saved,
            'deleted' => $deleted,
            'saved_at' => date('H:i:s'),
        ]);
    }

    // ========================================================================
    // EXTRACTION IA depuis un PDF/image
    // ========================================================================
    public function aiExtract(): void
    {
        header('Content-Type: application/json');

        $documentId = inputInt('document_id');
        $section = input('section', 'ventes');
        $periodId = inputInt('period_id');

        $period = $this->fetchPeriodForClient($periodId);
        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();
        $db = Database::getInstance();

        if (!AiExtractor::isEnabled()) {
            jsonResponse(['success' => false, 'error' => "L'extraction IA n'est pas activée par l'administrateur."], 503);
        }

        // Vérifier que le document appartient à un dossier du client
        $docStmt = $db->prepare("
            SELECT d.*
            FROM documents d
            INNER JOIN dossiers dos ON dos.id = d.dossier_id
            WHERE d.id = ?
              AND d.cabinet_id = ?
              AND d.deleted_at IS NULL
              AND dos.client_id = ?
        ");
        $docStmt->execute([$documentId, $cabinetId, $clientId]);
        $doc = $docStmt->fetch();

        if (!$doc) {
            jsonResponse(['success' => false, 'error' => 'Document introuvable.'], 404);
        }

        $fullPath = UPLOAD_PATH . '/' . $doc['file_path'];
        if (!file_exists($fullPath)) {
            jsonResponse(['success' => false, 'error' => 'Fichier source introuvable.'], 404);
        }

        // Appel IA
        $result = AiExtractor::extract($fullPath, $section);

        if (!$result['success']) {
            jsonResponse(['success' => false, 'error' => $result['error'] ?? 'Erreur extraction.'], 500);
        }

        // Audit
        Audit::log('ai_extraction_done', 'document', $documentId, null, [
            'section' => $section,
            'entries_count' => count($result['entries']),
            'confidence' => $result['confidence'],
            'cost_eur' => $result['cost_eur'],
        ]);

        // Retourner les entries sans encore les sauver : le client les verra,
        // pourra les corriger, puis cliquera "Enregistrer"
        jsonResponse([
            'success' => true,
            'entries' => $result['entries'],
            'confidence' => $result['confidence'],
            'doc_type' => $result['doc_type'],
            'notes' => $result['notes'],
            'tokens' => ['in' => $result['tokens_in'], 'out' => $result['tokens_out']],
            'cost_eur' => $result['cost_eur'],
            'document_id' => $documentId,
        ]);
    }

    // ========================================================================
    // SOUMISSION au cabinet (passage draft → submitted)
    // ========================================================================
    public function submit(): void
    {
        $periodId = inputInt('period_id');
        $section = input('section', 'ventes');
        $period = $this->fetchPeriodForClient($periodId);
        $db = Database::getInstance();
        $userId = Auth::id();

        // Passer toutes les lignes draft en submitted
        $stmt = $db->prepare("
            UPDATE client_entries
            SET status = 'submitted', updated_by = ?, updated_at = NOW()
            WHERE period_id = ? AND section = ? AND dossier_id = ?
              AND status = 'draft'
              AND deleted_at IS NULL
        ");
        $stmt->execute([$userId, $periodId, $section, $period['dossier_id']]);
        $count = $stmt->rowCount();

        if ($count === 0) {
            flash('error', 'Aucune ligne à envoyer (vérifiez que vous avez bien des lignes en brouillon).');
            redirect('/portail/saisie?period_id=' . $periodId . '&section=' . $section);
        }

        // Notifier le cabinet
        $this->notifyCabinetOfSubmission($period, $section, $count);

        Audit::log('client_saisie_submitted', 'document_period', $periodId, null, [
            'section' => $section,
            'count' => $count,
        ]);

        flash('success', "✅ {$count} ligne(s) envoyée(s) au cabinet pour validation.");
        redirect('/portail/saisie?period_id=' . $periodId . '&section=' . $section);
    }

    private function notifyCabinetOfSubmission(array $period, string $section, int $count): void
    {
        $db = Database::getInstance();
        $cabinetId = (int)$period['cabinet_id'];

        // Trouver les admins cabinet (avec leur email pour les notifications)
        $stmt = $db->prepare("
            SELECT u.id, u.email, u.first_name, u.last_name FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.cabinet_id = ? AND r.name IN ('cabinet_admin','expert','senior')
              AND u.status = 'actif' AND u.deleted_at IS NULL
        ");
        $stmt->execute([$cabinetId]);
        $admins = $stmt->fetchAll();

        $sectionLabel = ucfirst($section);
        $clientName = $period['client_name'] ?? 'Un client';
        $title = "📝 Saisie {$sectionLabel} reçue";
        $message = "{$clientName} a envoyé {$count} ligne(s) de saisie {$sectionLabel} à valider.";
        $link = '/saisies-clients/show?period_id=' . (int)$period['id'] . '&section=' . $section . '&dossier_id=' . (int)$period['dossier_id'];

        // Notification IN-APP (toujours)
        $nStmt = $db->prepare("
            INSERT INTO notifications (cabinet_id, user_id, type, title, message, link, created_at)
            VALUES (?, ?, 'saisie_client', ?, ?, ?, NOW())
        ");
        foreach ($admins as $admin) {
            $nStmt->execute([$cabinetId, (int)$admin['id'], $title, $message, $link]);
        }

        // === NOTIFICATION EMAIL (si activée dans settings) ===
        $this->sendNotificationEmail('saisie_submitted', $admins, $title, $message, $link, $period);
    }

    /**
     * Envoie un email de notification si activé pour cet event.
     * @param string $event  Code de l'événement (saisie_submitted, document_uploaded, etc.)
     * @param array $recipients  Liste users avec ['email', 'first_name', 'last_name']
     */
    private function sendNotificationEmail(string $event, array $recipients, string $title, string $message, string $link, array $context = []): void
    {
        if (!class_exists('PlatformSettings') || !class_exists('Mailer')) return;
        if (!PlatformSettings::getBool('notif_email_enabled')) return;
        if (!PlatformSettings::smtpConfigured()) return;

        $events = PlatformSettings::getJson('notif_email_events');
        if (empty($events[$event])) return;

        $appName = PlatformSettings::appName();
        $supportEmail = PlatformSettings::supportEmail();

        // Construire HTML email
        $html = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">'
              . '<div style="background:linear-gradient(135deg,#1a2d4a,#2c4a72);color:#fff;padding:24px;text-align:center;border-radius:12px 12px 0 0;">'
              . '<h2 style="margin:0;color:#fff;">' . htmlspecialchars($title) . '</h2>'
              . '</div>'
              . '<div style="background:#fff;padding:30px 24px;border:1px solid #ddd;border-top:0;border-radius:0 0 12px 12px;">'
              . '<p style="font-size:1rem;line-height:1.6;color:#333;">' . htmlspecialchars($message) . '</p>';

        if (!empty($context['dossier_label'])) {
            $html .= '<div style="background:#f5f5f7;padding:14px 18px;border-radius:8px;margin:20px 0;">'
                   . '<strong>📁 Dossier :</strong> ' . htmlspecialchars($context['dossier_label']) . '<br>'
                   . '<strong>📅 Période :</strong> ' . htmlspecialchars($context['label'] ?? '')
                   . '</div>';
        }

        $baseUrl = ($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://';
        $baseUrl .= $_SERVER['HTTP_HOST'] ?? 'localhost';
        $html .= '<div style="text-align:center;margin:24px 0;">'
              . '<a href="' . htmlspecialchars($baseUrl . $link) . '" style="display:inline-block;padding:12px 28px;background:#d4af37;color:#1a2d4a;text-decoration:none;border-radius:8px;font-weight:bold;">Ouvrir dans ' . htmlspecialchars($appName) . '</a>'
              . '</div>'
              . '<hr style="border:0;border-top:1px solid #eee;margin:24px 0;">'
              . '<p style="color:#888;font-size:.85rem;text-align:center;">'
              . 'Notification automatique de ' . htmlspecialchars($appName) . '<br>'
              . 'Pour toute question : <a href="mailto:' . htmlspecialchars($supportEmail) . '">' . htmlspecialchars($supportEmail) . '</a>'
              . '</p></div></div>';

        // Envoyer à chaque destinataire
        foreach ($recipients as $r) {
            $email = $r['email'] ?? null;
            if (!$email) continue;
            try {
                Mailer::send($email, $title, $html);
            } catch (Throwable $e) {
                // Log silent — ne doit pas casser le workflow
                error_log('[Mailer] Erreur envoi email : ' . $e->getMessage());
            }
        }
    }

    // ========================================================================
    // SUPPRESSION d'une ligne (par le client, draft only)
    // ========================================================================
    public function deleteEntry(): void
    {
        header('Content-Type: application/json');
        $entryId = inputInt('id');
        if ($entryId <= 0) jsonResponse(['success' => false, 'error' => 'ID invalide.'], 400);

        $cabinetId = currentCabinetId();
        $clientId = $this->getClientId();
        $db = Database::getInstance();

        // Vérifier appartenance + statut draft
        $stmt = $db->prepare("
            SELECT e.id, e.status, e.period_id, e.section, e.dossier_id
            FROM client_entries e
            INNER JOIN dossiers d ON d.id = e.dossier_id
            WHERE e.id = ? AND e.cabinet_id = ? AND d.client_id = ?
              AND e.deleted_at IS NULL
        ");
        $stmt->execute([$entryId, $cabinetId, $clientId]);
        $entry = $stmt->fetch();

        if (!$entry) jsonResponse(['success' => false, 'error' => 'Ligne introuvable.'], 404);
        if ($entry['status'] !== 'draft') {
            jsonResponse(['success' => false, 'error' => 'Ligne déjà envoyée, suppression impossible.'], 403);
        }

        $db->prepare("UPDATE client_entries SET deleted_at = NOW() WHERE id = ?")
           ->execute([$entryId]);

        jsonResponse(['success' => true]);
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
}
