<?php

class FacturationController
{
    /**
     * Page d'accueil — onglet par défaut "factures".
     */
    public function index(): void
    {
        $this->factures();
    }

    // =========================================================================
    // FACTURES
    // =========================================================================

    public function factures(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $tab = 'factures';
        $search = trim(input('search', ''));
        $status = input('status', '');
        $type = input('type', ''); // facture | avoir

        // Stats globales factures (indépendantes des filtres)
        $statsStmt = $db->prepare("SELECT
            COUNT(*) AS total,
            COALESCE(SUM(total_ttc), 0) AS ca_total,
            COALESCE(SUM(amount_paid), 0) AS ca_paid,
            COALESCE(SUM(CASE WHEN status IN ('envoyee','impayee','partielle') THEN total_ttc - amount_paid ELSE 0 END), 0) AS ca_pending,
            COALESCE(SUM(CASE WHEN status IN ('impayee') OR (status IN ('envoyee','partielle') AND date_echeance < CURDATE()) THEN total_ttc - amount_paid ELSE 0 END), 0) AS ca_overdue,
            SUM(CASE WHEN status = 'brouillon' THEN 1 ELSE 0 END) AS count_draft,
            SUM(CASE WHEN status = 'envoyee' THEN 1 ELSE 0 END) AS count_sent,
            SUM(CASE WHEN status = 'payee' THEN 1 ELSE 0 END) AS count_paid,
            SUM(CASE WHEN status = 'partielle' THEN 1 ELSE 0 END) AS count_partial,
            SUM(CASE WHEN status = 'impayee' THEN 1 ELSE 0 END) AS count_unpaid
            FROM invoices WHERE cabinet_id = ? AND deleted_at IS NULL AND type = 'facture'");
        $statsStmt->execute([$cabinetId]);
        $statsInvoices = $statsStmt->fetch() ?: [];

        $totals = [
            'total'   => (float)($statsInvoices['ca_total'] ?? 0),
            'paid'    => (float)($statsInvoices['ca_paid'] ?? 0),
            'pending' => (float)($statsInvoices['ca_pending'] ?? 0),
            'overdue' => (float)($statsInvoices['ca_overdue'] ?? 0),
        ];

        // Liste paginée
        $sql = "SELECT i.*, c.name as client_name,
                COALESCE(orig.ref, '') AS credit_origin_ref
                FROM invoices i
                LEFT JOIN clients c ON i.client_id = c.id
                LEFT JOIN invoices orig ON i.credit_of_invoice_id = orig.id
                WHERE i.cabinet_id = ? AND i.deleted_at IS NULL";
        $params = [$cabinetId];

        if ($search !== '') {
            $sql .= " AND (i.ref LIKE ? OR c.name LIKE ? OR i.object_text LIKE ?)";
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        }
        if ($status !== '') {
            $sql .= " AND i.status = ?";
            $params[] = $status;
        }
        if ($type !== '') {
            $sql .= " AND i.type = ?";
            $params[] = $type;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $pagination = new Pagination($total, 25);
        $sql .= " ORDER BY i.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $factures = $stmt->fetchAll();

        // Form data
        $clients = $this->getClientsList($cabinetId);
        $dossiers = $this->getDossiersList($cabinetId);
        $defaults = InvoiceCalculator::getDefaultOptionsFromCabinet($cabinetId);

        $pageTitle = 'Facturation';
        ob_start();
        include APP_PATH . '/Views/facturation/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function showFacture(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('invoices', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation');
        }

        $stmt = $db->prepare("
            SELECT i.*, c.name AS client_name, c.address AS client_address, c.ice AS client_ice,
                   c.email AS client_email, c.phone AS client_phone,
                   d.label AS dossier_label, d.ref AS dossier_ref,
                   orig.ref AS credit_origin_ref, orig.id AS credit_origin_id,
                   u_lock.first_name AS locked_by_first, u_lock.last_name AS locked_by_last
            FROM invoices i
            LEFT JOIN clients c ON i.client_id = c.id
            LEFT JOIN dossiers d ON i.dossier_id = d.id
            LEFT JOIN invoices orig ON i.credit_of_invoice_id = orig.id
            LEFT JOIN users u_lock ON i.locked_by = u_lock.id
            WHERE i.id = ? AND i.cabinet_id = ? AND i.deleted_at IS NULL
        ");
        $stmt->execute([$id, $cabinetId]);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            flash('error', 'Facture introuvable.');
            redirect('/facturation');
        }

        // Lignes
        $stmt = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order, id");
        $stmt->execute([$id]);
        $items = $stmt->fetchAll();

        // Paiements
        $stmt = $db->prepare("SELECT * FROM payments WHERE invoice_id = ? ORDER BY date DESC, id DESC");
        $stmt->execute([$id]);
        $payments = $stmt->fetchAll();

        // Relances
        $stmt = $db->prepare("SELECT * FROM reminders WHERE invoice_id = ? ORDER BY date_sent DESC, id DESC");
        $stmt->execute([$id]);
        $reminders = $stmt->fetchAll();

        // Avoirs liés (si cette facture a des avoirs)
        $stmt = $db->prepare("SELECT id, ref, total_ttc, date_emission FROM invoices WHERE credit_of_invoice_id = ? AND deleted_at IS NULL ORDER BY date_emission DESC");
        $stmt->execute([$id]);
        $linkedCredits = $stmt->fetchAll();

        // Lot 3 : période production liée (si la facture a été générée depuis une période)
        $linkedSession = null;
        $stmt = $db->prepare("
            SELECT ps.id AS session_id, ps.dossier_id, ps.status AS session_status,
                   p.volet, p.year, p.month, p.quarter, p.frequency,
                   d.ref AS dossier_ref, d.label AS dossier_label
            FROM production_sessions ps
            LEFT JOIN document_periods p ON p.id = ps.period_id
            LEFT JOIN dossiers d ON d.id = ps.dossier_id
            WHERE ps.invoice_id = ? AND ps.cabinet_id = ? AND ps.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$id, $cabinetId]);
        $linkedSession = $stmt->fetch() ?: null;

        // Construire le label lisible de la période liée
        if ($linkedSession) {
            $voletLabels = ['tva' => '💰 TVA', 'bilan' => '📊 Bilan', 'social' => '👥 Social', 'autre' => '📁 Mission'];
            $moisFr = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
            $voletLabel = $voletLabels[$linkedSession['volet']] ?? ucfirst((string)$linkedSession['volet']);
            $year = (int)($linkedSession['year'] ?? 0);
            $month = (int)($linkedSession['month'] ?? 0);
            $quarter = (int)($linkedSession['quarter'] ?? 0);
            $frequency = (string)($linkedSession['frequency'] ?? '');

            if ($frequency === 'monthly' && $month > 0) {
                $linkedSession['label'] = "$voletLabel " . $moisFr[$month] . " $year";
            } elseif ($frequency === 'quarterly' && $quarter > 0) {
                $linkedSession['label'] = "$voletLabel T$quarter $year";
            } else {
                $linkedSession['label'] = "$voletLabel $year";
            }
        }

        // Détail TVA
        $tvaBreakdown = InvoiceCalculator::computeTvaBreakdown(
            $items,
            (float)$invoice['subtotal_ht'],
            (float)$invoice['subtotal_ht_after_discount']
        );

        // Montant en lettres
        $amountInLetters = MoneyConverter::toFrench(
            (float)$invoice['total_net'],
            $invoice['currency'] ?? 'MAD'
        );

        $isLocked = !empty($invoice['locked_at']);
        $isAvoir = ($invoice['type'] ?? 'facture') === 'avoir';

        $pageTitle = ($isAvoir ? 'Avoir' : 'Facture') . ' ' . $invoice['ref'];
        ob_start();
        include APP_PATH . '/Views/facturation/show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storeFacture(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $clientId = inputInt('client_id');
        $dossierId = inputInt('dossier_id') ?: null;
        $missionId = inputInt('mission_id') ?: null;
        $dateEmission = trim(input('date_emission', date('Y-m-d')));
        $dateEcheance = trim(input('date_echeance', ''));
        $objectText = trim(input('object_text', ''));
        $notes = trim(input('notes', ''));
        $statusInput = input('status', 'brouillon');

        // Si pas d'échéance, calcul automatique selon settings
        if ($dateEcheance === '') {
            $defaults = InvoiceCalculator::getDefaultOptionsFromCabinet($cabinetId);
            $days = (int)($this->getSetting($cabinetId, 'payment_terms_days') ?? 30);
            $dateEcheance = date('Y-m-d', strtotime($dateEmission . ' + ' . $days . ' days'));
        }

        // Type : facture ou avoir
        $type = input('type', 'facture') === 'avoir' ? 'avoir' : 'facture';
        $creditOfInvoiceId = $type === 'avoir' ? (inputInt('credit_of_invoice_id') ?: null) : null;

        // Options de calcul
        $items = $this->parseItemsFromPost();
        if (empty($items)) {
            flash('error', 'Au moins une ligne est requise.');
            redirect('/facturation');
        }

        if (!$clientId) {
            flash('error', 'Le client est obligatoire.');
            redirect('/facturation');
        }

        $options = [
            'discount_type'   => input('discount_type', '') ?: null,
            'discount_value'  => inputFloat('discount_value', 0),
            'ras_enabled'     => !empty($_POST['ras_enabled']),
            'ras_rate'        => inputFloat('ras_rate', 0),
            'stamp_enabled'   => (int)($this->getSetting($cabinetId, 'stamp_enabled') ?? 1) === 1,
            'stamp_threshold' => (float)($this->getSetting($cabinetId, 'stamp_threshold') ?? 1000),
            'stamp_amount'    => (float)($this->getSetting($cabinetId, 'stamp_amount') ?? 20),
            'payment_method'  => input('payment_method_used', '') ?: null,
        ];

        // Pour un avoir : montants négatifs
        $isAvoir = ($type === 'avoir');
        if ($isAvoir) {
            foreach ($items as &$it) {
                $it['quantity'] = -abs((float)$it['quantity']);
            }
            unset($it);
        }

        $calc = InvoiceCalculator::compute($items, $options);

        // Numérotation
        $year = (int)date('Y', strtotime($dateEmission));
        $numType = $isAvoir ? 'credit' : 'invoice';
        $ref = InvoiceNumbering::next($cabinetId, $numType, $year);

        // Statut initial
        $status = $statusInput === 'envoyee' ? 'envoyee' : 'brouillon';
        $lockedAt = ($status === 'envoyee') ? date('Y-m-d H:i:s') : null;
        $lockedBy = ($status === 'envoyee') ? Auth::id() : null;

        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO invoices (
                cabinet_id, client_id, dossier_id, mission_id, ref, type, credit_of_invoice_id,
                status, locked_at, locked_by, date_emission, date_echeance, object_text,
                subtotal_ht, discount_type, discount_value, discount_amount, subtotal_ht_after_discount,
                tva_rate, tva_amount, ras_enabled, ras_rate, ras_amount, stamp_amount,
                total_ttc, total_net, amount_paid, currency, payment_method_used, notes, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'MAD', ?, ?, NOW())")
                ->execute([
                    $cabinetId, $clientId, $dossierId, $missionId, $ref, $type, $creditOfInvoiceId,
                    $status, $lockedAt, $lockedBy, $dateEmission, $dateEcheance ?: null, $objectText ?: null,
                    $calc['subtotal_ht'], $options['discount_type'], $options['discount_value'], $calc['discount_amount'], $calc['subtotal_ht_after_discount'],
                    $calc['tva_rate'], $calc['tva_amount'], $calc['ras_enabled'], $calc['ras_rate'], $calc['ras_amount'], $calc['stamp_amount'],
                    $calc['total_ttc'], $calc['total_net'], $options['payment_method'], $notes,
                ]);

            $invoiceId = (int)$db->lastInsertId();

            // Insérer les lignes
            $sortOrder = 0;
            foreach ($calc['items'] as $item) {
                $db->prepare("INSERT INTO invoice_items
                    (invoice_id, description, quantity, unit, unit_price, discount_percent, total, total_ht_after_discount, tva_rate, tva_amount, total_ttc, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $invoiceId,
                        $item['description'],
                        $item['quantity'],
                        $item['unit'] ?? 'unité',
                        $item['unit_price'],
                        $item['discount_percent'] ?? 0,
                        $item['total'],
                        $item['total_ht_after_discount'],
                        $item['tva_rate'],
                        $item['tva_amount'],
                        $item['total_ttc'],
                        $sortOrder++,
                    ]);
            }

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            flash('error', 'Erreur lors de la création : ' . $e->getMessage());
            redirect('/facturation');
        }

        Audit::log(($isAvoir ? 'credit_created' : 'invoice_created'), 'invoice', $invoiceId);
        flash('success', ($isAvoir ? 'Avoir' : 'Facture') . ' ' . $ref . ' créé(e) avec succès.');
        redirect('/facturation/show?id=' . $invoiceId);
    }

    public function updateFacture(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('invoices', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation');
        }

        // Vérifier qu'elle n'est pas verrouillée
        $stmt = $db->prepare("SELECT type, status, locked_at FROM invoices WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        $current = $stmt->fetch();

        if (!$current) {
            flash('error', 'Facture introuvable.');
            redirect('/facturation');
        }

        if (!empty($current['locked_at'])) {
            flash('error', 'Cette facture est verrouillée et ne peut plus être modifiée. Créez un avoir si besoin.');
            redirect('/facturation/show?id=' . $id);
        }

        $clientId = inputInt('client_id');
        $dossierId = inputInt('dossier_id') ?: null;
        $missionId = inputInt('mission_id') ?: null;
        $dateEmission = trim(input('date_emission', ''));
        $dateEcheance = trim(input('date_echeance', ''));
        $objectText = trim(input('object_text', ''));
        $notes = trim(input('notes', ''));

        $items = $this->parseItemsFromPost();
        if (empty($items)) {
            flash('error', 'Au moins une ligne est requise.');
            redirect('/facturation/show?id=' . $id);
        }

        // Si avoir : forcer quantités négatives
        if (($current['type'] ?? 'facture') === 'avoir') {
            foreach ($items as &$it) {
                $it['quantity'] = -abs((float)$it['quantity']);
            }
            unset($it);
        }

        $options = [
            'discount_type'   => input('discount_type', '') ?: null,
            'discount_value'  => inputFloat('discount_value', 0),
            'ras_enabled'     => !empty($_POST['ras_enabled']),
            'ras_rate'        => inputFloat('ras_rate', 0),
            'stamp_enabled'   => (int)($this->getSetting($cabinetId, 'stamp_enabled') ?? 1) === 1,
            'stamp_threshold' => (float)($this->getSetting($cabinetId, 'stamp_threshold') ?? 1000),
            'stamp_amount'    => (float)($this->getSetting($cabinetId, 'stamp_amount') ?? 20),
            'payment_method'  => input('payment_method_used', '') ?: null,
        ];

        $calc = InvoiceCalculator::compute($items, $options);

        $db->beginTransaction();
        try {
            $db->prepare("UPDATE invoices SET
                client_id = ?, dossier_id = ?, mission_id = ?,
                date_emission = ?, date_echeance = ?, object_text = ?,
                subtotal_ht = ?, discount_type = ?, discount_value = ?, discount_amount = ?, subtotal_ht_after_discount = ?,
                tva_rate = ?, tva_amount = ?,
                ras_enabled = ?, ras_rate = ?, ras_amount = ?, stamp_amount = ?,
                total_ttc = ?, total_net = ?, payment_method_used = ?, notes = ?
                WHERE id = ? AND cabinet_id = ?")
                ->execute([
                    $clientId, $dossierId, $missionId,
                    $dateEmission, $dateEcheance ?: null, $objectText ?: null,
                    $calc['subtotal_ht'], $options['discount_type'], $options['discount_value'], $calc['discount_amount'], $calc['subtotal_ht_after_discount'],
                    $calc['tva_rate'], $calc['tva_amount'],
                    $calc['ras_enabled'], $calc['ras_rate'], $calc['ras_amount'], $calc['stamp_amount'],
                    $calc['total_ttc'], $calc['total_net'], $options['payment_method'], $notes,
                    $id, $cabinetId,
                ]);

            $db->prepare("DELETE FROM invoice_items WHERE invoice_id = ?")->execute([$id]);

            $sortOrder = 0;
            foreach ($calc['items'] as $item) {
                $db->prepare("INSERT INTO invoice_items
                    (invoice_id, description, quantity, unit, unit_price, discount_percent, total, total_ht_after_discount, tva_rate, tva_amount, total_ttc, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $id,
                        $item['description'],
                        $item['quantity'],
                        $item['unit'] ?? 'unité',
                        $item['unit_price'],
                        $item['discount_percent'] ?? 0,
                        $item['total'],
                        $item['total_ht_after_discount'],
                        $item['tva_rate'],
                        $item['tva_amount'],
                        $item['total_ttc'],
                        $sortOrder++,
                    ]);
            }

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            flash('error', 'Erreur de mise à jour : ' . $e->getMessage());
            redirect('/facturation/show?id=' . $id);
        }

        Audit::log('invoice_updated', 'invoice', $id);
        if (class_exists('PDFGenerator')) {
            PDFGenerator::invalidateCache('invoice', $cabinetId, $id);
        }
        flash('success', 'Facture mise à jour.');
        redirect('/facturation/show?id=' . $id);
    }

    /**
     * Verrouille une facture (passage en "envoyée") — devient lecture seule.
     */
    public function lockFacture(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('invoices', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation');
        }

        $stmt = $db->prepare("SELECT status, locked_at FROM invoices WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            flash('error', 'Facture introuvable.');
            redirect('/facturation');
        }

        if (!empty($invoice['locked_at'])) {
            flash('info', 'Facture déjà verrouillée.');
            redirect('/facturation/show?id=' . $id);
        }

        $db->prepare("UPDATE invoices SET status = 'envoyee', locked_at = NOW(), locked_by = ?, sent_at = COALESCE(sent_at, NOW()) WHERE id = ?")
            ->execute([Auth::id(), $id]);

        Audit::log('invoice_locked', 'invoice', $id);
        if (class_exists('PDFGenerator')) {
            PDFGenerator::invalidateCache('invoice', $cabinetId, $id);
        }
        flash('success', 'Facture verrouillée et marquée comme envoyée.');
        redirect('/facturation/show?id=' . $id);
    }

    /**
     * Annule une facture (statut 'annulee'). Reste verrouillée mais bloquée.
     */
    public function cancelFacture(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('invoices', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation');
        }

        $db->beginTransaction();
        try {
            // Lot 3 : si la facture est liée à une période production, on délie la session
            // pour permettre une re-facturation propre. La période revient à l'état "non facturée".
            $stmt = $db->prepare("SELECT id FROM production_sessions WHERE invoice_id = ? AND cabinet_id = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$id, $cabinetId]);
            $linkedSessionId = $stmt->fetchColumn();
            if ($linkedSessionId) {
                $db->prepare("UPDATE production_sessions SET invoice_id = NULL, updated_at = NOW() WHERE id = ?")
                   ->execute([$linkedSessionId]);
                Audit::log('production_session_unlinked_from_invoice', 'production_session', (int)$linkedSessionId, null, [
                    'invoice_id' => $id, 'reason' => 'invoice_cancelled',
                ]);
            }

            $db->prepare("UPDATE invoices SET status = 'annulee', locked_at = COALESCE(locked_at, NOW()), locked_by = COALESCE(locked_by, ?) WHERE id = ?")
                ->execute([Auth::id(), $id]);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            flash('error', 'Erreur lors de l\'annulation : ' . $e->getMessage());
            redirect('/facturation/show?id=' . $id);
        }

        Audit::log('invoice_cancelled', 'invoice', $id);
        if (class_exists('PDFGenerator')) {
            PDFGenerator::invalidateCache('invoice', $cabinetId, $id);
        }
        $msg = 'Facture annulée. Vous pouvez créer un avoir si besoin.';
        if (!empty($linkedSessionId)) {
            $msg .= ' La période production a été déliée et peut être re-facturée.';
        }
        flash('success', $msg);
        redirect('/facturation/show?id=' . $id);
    }

    /**
     * Crée un avoir à partir d'une facture existante.
     */
    public function createCredit(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $sourceId = inputInt('source_id');

        if (!Tenant::owns('invoices', $sourceId)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation');
        }

        $stmt = $db->prepare("SELECT * FROM invoices WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$sourceId, $cabinetId]);
        $source = $stmt->fetch();

        if (!$source || $source['type'] !== 'facture') {
            flash('error', 'Facture source introuvable.');
            redirect('/facturation');
        }

        $stmt = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order, id");
        $stmt->execute([$sourceId]);
        $sourceItems = $stmt->fetchAll();

        // Numérotation pour avoir
        $year = (int)date('Y');
        $ref = InvoiceNumbering::next($cabinetId, 'credit', $year);

        $db->beginTransaction();
        try {
            // Créer l'avoir avec montants négatifs
            $db->prepare("INSERT INTO invoices (
                cabinet_id, client_id, dossier_id, mission_id, ref, type, credit_of_invoice_id,
                status, date_emission, date_echeance, object_text,
                subtotal_ht, discount_type, discount_value, discount_amount, subtotal_ht_after_discount,
                tva_rate, tva_amount, ras_enabled, ras_rate, ras_amount, stamp_amount,
                total_ttc, total_net, currency, notes, created_at
            ) VALUES (?, ?, ?, ?, ?, 'avoir', ?, 'brouillon', CURDATE(), CURDATE(), ?,
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())")
                ->execute([
                    $cabinetId, $source['client_id'], $source['dossier_id'], $source['mission_id'], $ref, $sourceId,
                    'Avoir sur facture ' . $source['ref'],
                    -abs((float)$source['subtotal_ht']),
                    $source['discount_type'], $source['discount_value'], -abs((float)$source['discount_amount']),
                    -abs((float)$source['subtotal_ht_after_discount']),
                    $source['tva_rate'], -abs((float)$source['tva_amount']),
                    $source['ras_enabled'], $source['ras_rate'], -abs((float)$source['ras_amount']),
                    -abs((float)$source['stamp_amount']),
                    -abs((float)$source['total_ttc']), -abs((float)$source['total_net']),
                    $source['currency'] ?? 'MAD',
                    "Avoir lié à la facture {$source['ref']}",
                ]);

            $creditId = (int)$db->lastInsertId();

            // Copier les lignes en négatif
            $sortOrder = 0;
            foreach ($sourceItems as $item) {
                $db->prepare("INSERT INTO invoice_items
                    (invoice_id, description, quantity, unit, unit_price, discount_percent, total, total_ht_after_discount, tva_rate, tva_amount, total_ttc, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $creditId,
                        $item['description'],
                        -abs((float)$item['quantity']),
                        $item['unit'] ?? 'unité',
                        $item['unit_price'],
                        $item['discount_percent'] ?? 0,
                        -abs((float)$item['total']),
                        -abs((float)$item['total_ht_after_discount']),
                        $item['tva_rate'] ?? 20,
                        -abs((float)$item['tva_amount']),
                        -abs((float)$item['total_ttc']),
                        $sortOrder++,
                    ]);
            }

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            flash('error', 'Erreur création avoir : ' . $e->getMessage());
            redirect('/facturation/show?id=' . $sourceId);
        }

        Audit::log('credit_created', 'invoice', $creditId);
        flash('success', 'Avoir ' . $ref . ' créé. Vous pouvez le modifier puis le valider.');
        redirect('/facturation/show?id=' . $creditId);
    }

    public function facturePdf(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');
        $modeParam = strtolower(input('mode', 'download')); // 'download' (default) | 'inline'

        $stmt = $db->prepare("SELECT * FROM invoices WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            flash('error', 'Facture introuvable.');
            redirect('/facturation');
        }

        $stmt = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order, id");
        $stmt->execute([$id]);
        $items = $stmt->fetchAll();

        $cabinet = Tenant::cabinet();

        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$invoice['client_id'], $cabinetId]);
        $client = $stmt->fetch() ?: [];

        // Settings facturation cabinet (footer, banque, etc.)
        $settings = $this->getAllSettings($cabinetId);

        $mode = $modeParam === 'inline' ? PDFGenerator::MODE_INLINE : PDFGenerator::MODE_DOWNLOAD;

        // Vague 2 : utilisation de mPDF avec cache disque (1 fois)
        try {
            if (class_exists('PDFGenerator')) {
                Audit::log('invoice_pdf_generated', 'invoice', $id);
                PDFGenerator::invoiceCached($invoice, $items, $cabinet, $client, $settings, $mode);
                return;
            }
        } catch (Throwable $e) {
            error_log('PDFGenerator failed, fallback to HTML: ' . $e->getMessage());
        }

        // Fallback : helper PDF HTML (Vague 1) si mPDF indisponible
        echo PDF::invoice($invoice, $items, $cabinet, $client, $settings);
        exit;
    }

    // =========================================================================
    // DEVIS
    // =========================================================================

    public function devis(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $tab = 'devis';
        $search = trim(input('search', ''));
        $status = input('status', '');

        $sql = "SELECT q.*, c.name as client_name,
                COALESCE(i.ref, '') AS converted_invoice_ref
                FROM quotes q
                LEFT JOIN clients c ON q.client_id = c.id
                LEFT JOIN invoices i ON q.converted_to_invoice_id = i.id
                WHERE q.cabinet_id = ? AND q.deleted_at IS NULL";
        $params = [$cabinetId];

        if ($search !== '') {
            $sql .= " AND (q.ref LIKE ? OR c.name LIKE ? OR q.object_text LIKE ?)";
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        }
        if ($status !== '') {
            $sql .= " AND q.status = ?";
            $params[] = $status;
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $pagination = new Pagination($total, 25);
        $sql .= " ORDER BY q.created_at DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $devisList = $stmt->fetchAll();

        $clients = $this->getClientsList($cabinetId);
        $dossiers = $this->getDossiersList($cabinetId);
        $totals = ['total' => 0, 'paid' => 0, 'pending' => 0, 'overdue' => 0]; // Stats vides pour devis

        $tab = 'devis';
        $pageTitle = 'Devis';
        ob_start();
        include APP_PATH . '/Views/facturation/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storeDevis(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $clientId = inputInt('client_id');
        $dossierId = inputInt('dossier_id') ?: null;
        $dateEmission = trim(input('date_emission', date('Y-m-d')));
        $dateValidite = trim(input('date_validite', ''));
        $objectText = trim(input('object_text', ''));
        $notes = trim(input('notes', ''));

        if ($dateValidite === '') {
            $dateValidite = date('Y-m-d', strtotime($dateEmission . ' + 30 days'));
        }

        if (!$clientId) {
            flash('error', 'Le client est obligatoire.');
            redirect('/facturation?tab=devis');
        }

        $items = $this->parseItemsFromPost();
        if (empty($items)) {
            flash('error', 'Au moins une ligne est requise.');
            redirect('/facturation?tab=devis');
        }

        $options = [
            'discount_type'  => input('discount_type', '') ?: null,
            'discount_value' => inputFloat('discount_value', 0),
        ];

        $calc = InvoiceCalculator::compute($items, $options);

        $year = (int)date('Y', strtotime($dateEmission));
        $ref = InvoiceNumbering::next($cabinetId, 'quote', $year);

        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO quotes (
                cabinet_id, client_id, dossier_id, ref, status, date_emission, date_validite, object_text,
                subtotal_ht, discount_type, discount_value, discount_amount, subtotal_ht_after_discount,
                tva_rate, tva_amount, total_ttc, currency, notes, created_at
            ) VALUES (?, ?, ?, ?, 'brouillon', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'MAD', ?, NOW())")
                ->execute([
                    $cabinetId, $clientId, $dossierId, $ref,
                    $dateEmission, $dateValidite ?: null, $objectText ?: null,
                    $calc['subtotal_ht'], $options['discount_type'], $options['discount_value'], $calc['discount_amount'], $calc['subtotal_ht_after_discount'],
                    $calc['tva_rate'], $calc['tva_amount'], $calc['total_ttc'], $notes,
                ]);

            $quoteId = (int)$db->lastInsertId();
            $sortOrder = 0;
            foreach ($calc['items'] as $item) {
                $db->prepare("INSERT INTO quote_items
                    (quote_id, description, quantity, unit, unit_price, discount_percent, total, total_ht_after_discount, tva_rate, tva_amount, total_ttc, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $quoteId,
                        $item['description'],
                        $item['quantity'],
                        $item['unit'] ?? 'unité',
                        $item['unit_price'],
                        $item['discount_percent'] ?? 0,
                        $item['total'],
                        $item['total_ht_after_discount'],
                        $item['tva_rate'],
                        $item['tva_amount'],
                        $item['total_ttc'],
                        $sortOrder++,
                    ]);
            }

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            flash('error', 'Erreur création devis : ' . $e->getMessage());
            redirect('/facturation?tab=devis');
        }

        Audit::log('quote_created', 'quote', $quoteId);
        flash('success', 'Devis ' . $ref . ' créé.');
        redirect('/facturation/show-quote?id=' . $quoteId);
    }

    public function showQuote(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('quotes', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation?tab=devis');
        }

        $stmt = $db->prepare("
            SELECT q.*, c.name AS client_name, c.address AS client_address, c.ice AS client_ice,
                   c.email AS client_email, c.phone AS client_phone,
                   d.label AS dossier_label, d.ref AS dossier_ref,
                   i.ref AS converted_invoice_ref, i.id AS converted_invoice_id
            FROM quotes q
            LEFT JOIN clients c ON q.client_id = c.id
            LEFT JOIN dossiers d ON q.dossier_id = d.id
            LEFT JOIN invoices i ON q.converted_to_invoice_id = i.id
            WHERE q.id = ? AND q.cabinet_id = ? AND q.deleted_at IS NULL
        ");
        $stmt->execute([$id, $cabinetId]);
        $quote = $stmt->fetch();

        if (!$quote) {
            flash('error', 'Devis introuvable.');
            redirect('/facturation?tab=devis');
        }

        $stmt = $db->prepare("SELECT * FROM quote_items WHERE quote_id = ? ORDER BY sort_order, id");
        $stmt->execute([$id]);
        $items = $stmt->fetchAll();

        $tvaBreakdown = InvoiceCalculator::computeTvaBreakdown(
            $items,
            (float)$quote['subtotal_ht'],
            (float)$quote['subtotal_ht_after_discount']
        );

        $amountInLetters = MoneyConverter::toFrench(
            (float)$quote['total_ttc'],
            $quote['currency'] ?? 'MAD'
        );

        $pageTitle = 'Devis ' . $quote['ref'];
        ob_start();
        include APP_PATH . '/Views/facturation/show-quote.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function devisPdf(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');
        $modeParam = strtolower(input('mode', 'download'));

        $stmt = $db->prepare("SELECT * FROM quotes WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $quote = $stmt->fetch();

        if (!$quote) {
            flash('error', 'Devis introuvable.');
            redirect('/facturation?tab=devis');
        }

        $stmt = $db->prepare("SELECT * FROM quote_items WHERE quote_id = ? ORDER BY sort_order, id");
        $stmt->execute([$id]);
        $items = $stmt->fetchAll();

        $cabinet = Tenant::cabinet();

        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$quote['client_id'], $cabinetId]);
        $client = $stmt->fetch() ?: [];

        $settings = $this->getAllSettings($cabinetId);

        $mode = $modeParam === 'inline' ? PDFGenerator::MODE_INLINE : PDFGenerator::MODE_DOWNLOAD;

        try {
            if (class_exists('PDFGenerator')) {
                Audit::log('quote_pdf_generated', 'quote', $id);
                PDFGenerator::quoteCached($quote, $items, $cabinet, $client, $settings, $mode);
                return;
            }
        } catch (Throwable $e) {
            error_log('PDFGenerator failed, fallback to HTML: ' . $e->getMessage());
        }

        echo PDF::quote($quote, $items, $cabinet, $client, $settings);
        exit;
    }

    /**
     * Convertit un devis accepté en facture.
     */
    public function convertQuoteToInvoice(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $quoteId = inputInt('id');

        if (!Tenant::owns('quotes', $quoteId)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation?tab=devis');
        }

        $stmt = $db->prepare("SELECT * FROM quotes WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$quoteId, $cabinetId]);
        $quote = $stmt->fetch();

        if (!$quote) {
            flash('error', 'Devis introuvable.');
            redirect('/facturation?tab=devis');
        }

        if (!empty($quote['converted_to_invoice_id'])) {
            flash('info', 'Devis déjà converti en facture #' . $quote['converted_to_invoice_id']);
            redirect('/facturation/show?id=' . $quote['converted_to_invoice_id']);
        }

        $stmt = $db->prepare("SELECT * FROM quote_items WHERE quote_id = ? ORDER BY sort_order, id");
        $stmt->execute([$quoteId]);
        $items = $stmt->fetchAll();

        // Numérotation facture
        $year = (int)date('Y');
        $ref = InvoiceNumbering::next($cabinetId, 'invoice', $year);

        $defaults = InvoiceCalculator::getDefaultOptionsFromCabinet($cabinetId);
        $paymentTerms = (int)($this->getSetting($cabinetId, 'payment_terms_days') ?? 30);
        $dateEcheance = date('Y-m-d', strtotime('+' . $paymentTerms . ' days'));

        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO invoices (
                cabinet_id, client_id, dossier_id, ref, type, status,
                date_emission, date_echeance, object_text,
                subtotal_ht, discount_type, discount_value, discount_amount, subtotal_ht_after_discount,
                tva_rate, tva_amount, total_ttc, total_net, currency, notes, created_at
            ) VALUES (?, ?, ?, ?, 'facture', 'brouillon',
                CURDATE(), ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())")
                ->execute([
                    $cabinetId, $quote['client_id'], $quote['dossier_id'], $ref,
                    $dateEcheance, $quote['object_text'],
                    $quote['subtotal_ht'], $quote['discount_type'], $quote['discount_value'],
                    $quote['discount_amount'], $quote['subtotal_ht_after_discount'],
                    $quote['tva_rate'], $quote['tva_amount'], $quote['total_ttc'], $quote['total_ttc'],
                    $quote['currency'] ?? 'MAD', "Issu du devis {$quote['ref']}",
                ]);

            $invoiceId = (int)$db->lastInsertId();

            // Copier les lignes
            $sortOrder = 0;
            foreach ($items as $item) {
                $db->prepare("INSERT INTO invoice_items
                    (invoice_id, description, quantity, unit, unit_price, discount_percent, total, total_ht_after_discount, tva_rate, tva_amount, total_ttc, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $invoiceId,
                        $item['description'], $item['quantity'],
                        $item['unit'] ?? 'unité',
                        $item['unit_price'],
                        $item['discount_percent'] ?? 0,
                        $item['total'],
                        $item['total_ht_after_discount'] ?? $item['total'],
                        $item['tva_rate'] ?? $quote['tva_rate'],
                        $item['tva_amount'] ?? 0,
                        $item['total_ttc'] ?? $item['total'],
                        $sortOrder++,
                    ]);
            }

            // Marquer devis comme converti
            $db->prepare("UPDATE quotes SET converted_to_invoice_id = ?, status = 'accepte' WHERE id = ?")
                ->execute([$invoiceId, $quoteId]);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            flash('error', 'Erreur conversion : ' . $e->getMessage());
            redirect('/facturation/show-quote?id=' . $quoteId);
        }

        Audit::log('quote_converted', 'invoice', $invoiceId);
        flash('success', 'Devis converti en facture ' . $ref);
        redirect('/facturation/show?id=' . $invoiceId);
    }

    // =========================================================================
    // PAIEMENTS
    // =========================================================================

    public function paiements(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $tab = 'paiements';
        $mode = input('method', '');
        $search = trim(input('search', ''));

        $sql = "SELECT p.*, i.ref as invoice_ref, c.name as client_name
                FROM payments p
                JOIN invoices i ON p.invoice_id = i.id
                LEFT JOIN clients c ON i.client_id = c.id
                WHERE p.cabinet_id = ?";
        $params = [$cabinetId];

        if ($mode !== '') {
            $sql .= " AND p.method = ?";
            $params[] = $mode;
        }
        if ($search !== '') {
            $sql .= " AND (i.ref LIKE ? OR c.name LIKE ? OR p.reference LIKE ?)";
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $pagination = new Pagination($total, 25);
        $sql .= " ORDER BY p.date DESC, p.id DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $paiements = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, ref, total_ttc, total_net, amount_paid FROM invoices
            WHERE cabinet_id = ? AND status IN ('envoyee','impayee','partielle') AND type = 'facture' AND deleted_at IS NULL
            ORDER BY date_echeance");
        $stmt->execute([$cabinetId]);
        $invoicesForPayment = $stmt->fetchAll();

        $totals = ['total' => 0, 'paid' => 0, 'pending' => 0, 'overdue' => 0];

        $tab = 'paiements';
        $pageTitle = 'Paiements';
        ob_start();
        include APP_PATH . '/Views/facturation/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storePaiement(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $invoiceId = inputInt('invoice_id');
        $amount = inputFloat('amount');
        $date = trim(input('date', date('Y-m-d')));
        $method = trim(input('method', 'virement'));
        $reference = trim(input('reference', ''));
        $notes = trim(input('notes', ''));

        if (!$invoiceId || $amount <= 0) {
            flash('error', 'Facture et montant obligatoires.');
            redirect('/facturation?tab=paiements');
        }

        if (!Tenant::owns('invoices', $invoiceId)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation?tab=paiements');
        }

        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO payments (cabinet_id, invoice_id, amount, date, method, reference, notes) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$cabinetId, $invoiceId, $amount, $date, $method, $reference, $notes]);
            $paymentId = (int)$db->lastInsertId();

            // Recalcule le statut de la facture en se basant sur total_net (et non total_ttc) si RAS
            $stmt = $db->prepare("SELECT total_ttc, total_net, ras_enabled, amount_paid FROM invoices WHERE id = ?");
            $stmt->execute([$invoiceId]);
            $invoice = $stmt->fetch();

            $newAmountPaid = (float)$invoice['amount_paid'] + $amount;
            // Référence de comparaison : si RAS activée, c'est total_net, sinon total_ttc
            $reference_amount = !empty($invoice['ras_enabled']) ? (float)$invoice['total_net'] : (float)$invoice['total_ttc'];

            if ($newAmountPaid + 0.01 >= $reference_amount) {
                $newStatus = 'payee';
            } elseif ($newAmountPaid > 0) {
                $newStatus = 'partielle';
            } else {
                $newStatus = 'envoyee';
            }

            $db->prepare("UPDATE invoices SET amount_paid = ?, status = ? WHERE id = ? AND cabinet_id = ?")
                ->execute([$newAmountPaid, $newStatus, $invoiceId, $cabinetId]);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            flash('error', 'Erreur : ' . $e->getMessage());
            redirect('/facturation?tab=paiements');
        }

        Audit::log('payment_created', 'payment', $paymentId);
        if (class_exists('PDFGenerator')) {
            // Invalide cache facture (status change : envoyée → partielle/payée)
            PDFGenerator::invalidateCache('invoice', $cabinetId, $invoiceId);
        }
        flash('success', 'Paiement enregistré.');
        redirect('/facturation/show?id=' . $invoiceId);
    }

    // =========================================================================
    // RELANCES
    // =========================================================================

    public function relances(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $tab = 'relances';

        $sql = "SELECT r.*, i.ref as invoice_ref, c.name as client_name, c.email as client_email,
                i.total_net, i.amount_paid, i.date_echeance
                FROM reminders r
                JOIN invoices i ON r.invoice_id = i.id
                LEFT JOIN clients c ON i.client_id = c.id
                WHERE r.cabinet_id = ?";
        $params = [$cabinetId];

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $pagination = new Pagination($total, 25);
        $sql .= " ORDER BY r.date_sent DESC, r.id DESC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $relances = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT i.id, i.ref, c.name as client_name, i.total_ttc, i.total_net, i.amount_paid, i.date_echeance
            FROM invoices i LEFT JOIN clients c ON i.client_id = c.id
            WHERE i.cabinet_id = ? AND i.status IN ('envoyee','impayee','partielle') AND i.type = 'facture' AND i.deleted_at IS NULL
            ORDER BY i.date_echeance");
        $stmt->execute([$cabinetId]);
        $unpaidInvoices = $stmt->fetchAll();

        $totals = ['total' => 0, 'paid' => 0, 'pending' => 0, 'overdue' => 0];

        $tab = 'relances';
        $pageTitle = 'Relances';
        ob_start();
        include APP_PATH . '/Views/facturation/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storeRelance(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $invoiceId = inputInt('invoice_id');
        $type = trim(input('type', 'email'));
        $message = trim(input('message', ''));
        $dateSent = trim(input('date_sent', date('Y-m-d')));

        if (!$invoiceId) {
            flash('error', 'La facture est obligatoire.');
            redirect('/facturation?tab=relances');
        }

        if (!Tenant::owns('invoices', $invoiceId)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation?tab=relances');
        }

        $db->prepare("INSERT INTO reminders (cabinet_id, invoice_id, type, message, date_sent) VALUES (?, ?, ?, ?, ?)")
            ->execute([$cabinetId, $invoiceId, $type, $message, $dateSent]);

        Audit::log('reminder_created', 'reminder', (int)$db->lastInsertId());
        flash('success', 'Relance enregistrée.');
        redirect('/facturation?tab=relances');
    }

    // =========================================================================
    // EXPORT
    // =========================================================================

    public function export(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $type = input('type', 'factures');

        if ($type === 'devis') {
            $stmt = $db->prepare("SELECT q.ref, c.name as client, q.date_emission, q.date_validite, q.subtotal_ht, q.tva_amount, q.total_ttc, q.status FROM quotes q LEFT JOIN clients c ON q.client_id = c.id WHERE q.cabinet_id = ? AND q.deleted_at IS NULL ORDER BY q.created_at DESC");
            $stmt->execute([$cabinetId]);
            $rows = $stmt->fetchAll();
            $headers = ['Référence', 'Client', 'Date émission', 'Date validité', 'Total HT', 'TVA', 'Total TTC', 'Statut'];
            $filename = 'devis_' . date('Y-m-d') . '.csv';
        } else {
            $stmt = $db->prepare("SELECT i.ref, i.type, c.name as client, i.date_emission, i.date_echeance, i.subtotal_ht, i.discount_amount, i.tva_amount, i.total_ttc, i.ras_amount, i.stamp_amount, i.total_net, i.amount_paid, i.status FROM invoices i LEFT JOIN clients c ON i.client_id = c.id WHERE i.cabinet_id = ? AND i.deleted_at IS NULL ORDER BY i.created_at DESC");
            $stmt->execute([$cabinetId]);
            $rows = $stmt->fetchAll();
            $headers = ['Référence', 'Type', 'Client', 'Date émission', 'Échéance', 'Total HT', 'Remise', 'TVA', 'Total TTC', 'RAS', 'Timbre', 'Net à payer', 'Payé', 'Statut'];
            $filename = 'factures_' . date('Y-m-d') . '.csv';
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, $headers, ';', '"', '\\');
        foreach ($rows as $row) {
            fputcsv($out, $row, ';', '"', '\\');
        }
        fclose($out);
        exit;
    }

    // =========================================================================
    // HELPERS PRIVÉS
    // =========================================================================

    /**
     * Parse les champs item_* du POST en lignes structurées.
     */
    private function parseItemsFromPost(): array
    {
        $descriptions = $_POST['item_description'] ?? [];
        $quantities = $_POST['item_quantity'] ?? [];
        $units = $_POST['item_unit'] ?? [];
        $unitPrices = $_POST['item_unit_price'] ?? [];
        $discountPercents = $_POST['item_discount_percent'] ?? [];
        $tvaRates = $_POST['item_tva_rate'] ?? [];

        $items = [];
        $count = max(count($descriptions), count($quantities), count($unitPrices));

        for ($i = 0; $i < $count; $i++) {
            $desc = trim($descriptions[$i] ?? '');
            $qty = (float)($quantities[$i] ?? 0);
            $price = (float)($unitPrices[$i] ?? 0);
            if ($desc === '' || $qty == 0) continue;

            $items[] = [
                'description'      => $desc,
                'quantity'         => $qty,
                'unit'             => $units[$i] ?? 'unité',
                'unit_price'       => $price,
                'discount_percent' => (float)($discountPercents[$i] ?? 0),
                'tva_rate'         => (float)($tvaRates[$i] ?? 20),
            ];
        }

        return $items;
    }

    private function getClientsList(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, name, ice, address, email FROM clients WHERE cabinet_id = ? AND status = 'active' ORDER BY name");
        $stmt->execute([$cabinetId]);
        return $stmt->fetchAll();
    }

    private function getDossiersList(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        return $stmt->fetchAll();
    }

    private function getSetting(int $cabinetId, string $key): ?string
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE cabinet_id = ? AND `group` = 'facturation' AND setting_key = ? LIMIT 1");
        $stmt->execute([$cabinetId, $key]);
        $value = $stmt->fetchColumn();
        return $value !== false ? (string)$value : null;
    }

    private function getAllSettings(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE cabinet_id = ? AND `group` = 'facturation'");
        $stmt->execute([$cabinetId]);
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows as $r) {
            $result[$r['setting_key']] = $r['setting_value'];
        }
        return $result;
    }
}
