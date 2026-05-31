<?php
/**
 * CabExpert — Contrôleur emails (Vague 3).
 *
 * Routes :
 *   GET  /email/preview      → Aperçu d'un template avec variables remplies
 *   POST /email/send-invoice → Envoi d'une facture par email
 *   POST /email/send-quote   → Envoi d'un devis par email
 *   GET  /email/log/{id}     → Détails d'un envoi (modale)
 *   GET  /track/open         → Pixel de tracking ouverture
 *   GET  /track/click        → Tracking clic + redirect
 *   POST /email/test-smtp    → Test config SMTP
 */
class EmailController
{
    /**
     * Aperçu d'un template avec variables remplies (AJAX).
     * Params : type (invoice|quote), id, template (invoice_send|reminder_1|...)
     */
    public function preview(): void
    {
        $cabinetId = currentCabinetId();
        $type = input('type', 'invoice');         // invoice | quote
        $docId = inputInt('id');
        $templateType = input('template', 'invoice_send');

        // Charger document
        $document = $this->loadDocument($type, $docId, $cabinetId);
        if (!$document) {
            jsonResponse(['error' => 'Document introuvable'], 404);
        }

        // Charger template
        $template = EmailTemplate::load($cabinetId, $templateType);
        if (!$template) {
            jsonResponse(['error' => 'Template introuvable. Configurez les templates dans Paramètres.'], 404);
        }

        // Construire contexte
        $pdfLink = $this->buildPdfLink($type, $docId);
        $context = EmailTemplate::buildContext($cabinetId, $document, $type, $pdfLink);

        // Render
        $subject = EmailTemplate::render($template['subject'], $context);
        $body = EmailTemplate::render($template['body'], $context);

        // Récupérer email destinataire
        $to = $this->getRecipientEmail($document, $cabinetId);

        jsonResponse([
            'subject' => $subject,
            'body'    => $body,
            'to'      => $to,
            'pdf_link' => $pdfLink,
        ]);
    }

    /**
     * Envoi d'une facture par email.
     */
    public function sendInvoice(): void
    {
        $cabinetId = currentCabinetId();
        $invoiceId = inputInt('id');
        $to = trim(input('to', ''));
        $cc = trim(input('cc', ''));
        $subject = trim(input('subject', ''));
        $body = input('body', ''); // HTML
        $templateType = input('template_type', 'invoice_send');
        $tracking = !empty($_POST['tracking']);
        $attachPdf = !empty($_POST['attach_pdf']);

        if (!Tenant::owns('invoices', $invoiceId)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation');
        }

        $invoice = $this->loadDocument('invoice', $invoiceId, $cabinetId);
        if (!$invoice) {
            flash('error', 'Facture introuvable.');
            redirect('/facturation');
        }

        // Préparation pièce jointe PDF
        $attachmentPath = null;
        if ($attachPdf && class_exists('PDFGenerator')) {
            $attachmentPath = $this->preparePdfAttachment('invoice', $invoice, $cabinetId);
        }

        $attachmentName = ($invoice['type'] === 'avoir' ? 'avoir' : 'facture') . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $invoice['ref']) . '.pdf';

        // Envoi
        $result = EmailService::send([
            'cabinet_id'      => $cabinetId,
            'to'              => $to,
            'cc'              => $cc,
            'subject'         => $subject,
            'body_html'       => $body,
            'invoice_id'      => $invoiceId,
            'template_type'   => $templateType,
            'sent_by'         => Auth::id(),
            'tracking'        => $tracking,
            'attachment'      => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);

        if ($result['success']) {
            // Si c'est une relance manuelle, créer aussi entrée reminders
            if (str_starts_with($templateType, 'reminder_')) {
                $this->createReminderEntry($cabinetId, $invoiceId, $templateType, $result['log_id'], false);
            }

            // Log audit
            Audit::log('invoice_emailed', 'invoice', $invoiceId);

            // Si statut brouillon, on le verrouille automatiquement
            if (($invoice['status'] ?? '') === 'brouillon') {
                $db = Database::getInstance();
                $db->prepare("UPDATE invoices SET status = 'envoyee', locked_at = COALESCE(locked_at, NOW()), locked_by = COALESCE(locked_by, ?), sent_at = COALESCE(sent_at, NOW()) WHERE id = ?")
                    ->execute([Auth::id(), $invoiceId]);
            }

            flash('success', 'Email envoyé avec succès à ' . htmlspecialchars($to) . '.');
        } else {
            flash('error', 'Échec d\'envoi : ' . ($result['error'] ?? 'Erreur inconnue'));
        }

        redirect('/facturation/show?id=' . $invoiceId);
    }

    /**
     * Envoi d'un devis par email.
     */
    public function sendQuote(): void
    {
        $cabinetId = currentCabinetId();
        $quoteId = inputInt('id');
        $to = trim(input('to', ''));
        $cc = trim(input('cc', ''));
        $subject = trim(input('subject', ''));
        $body = input('body', '');
        $tracking = !empty($_POST['tracking']);
        $attachPdf = !empty($_POST['attach_pdf']);

        if (!Tenant::owns('quotes', $quoteId)) {
            flash('error', 'Accès refusé.');
            redirect('/facturation?tab=devis');
        }

        $quote = $this->loadDocument('quote', $quoteId, $cabinetId);
        if (!$quote) {
            flash('error', 'Devis introuvable.');
            redirect('/facturation?tab=devis');
        }

        $attachmentPath = null;
        if ($attachPdf && class_exists('PDFGenerator')) {
            $attachmentPath = $this->preparePdfAttachment('quote', $quote, $cabinetId);
        }

        $attachmentName = 'devis_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $quote['ref']) . '.pdf';

        $result = EmailService::send([
            'cabinet_id'      => $cabinetId,
            'to'              => $to,
            'cc'              => $cc,
            'subject'         => $subject,
            'body_html'       => $body,
            'quote_id'        => $quoteId,
            'template_type'   => 'quote_send',
            'sent_by'         => Auth::id(),
            'tracking'        => $tracking,
            'attachment'      => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);

        if ($result['success']) {
            Audit::log('quote_emailed', 'quote', $quoteId);
            // Si brouillon, passer en envoyé
            if (($quote['status'] ?? '') === 'brouillon') {
                $db = Database::getInstance();
                $db->prepare("UPDATE quotes SET status = 'envoye' WHERE id = ?")->execute([$quoteId]);
            }
            flash('success', 'Devis envoyé à ' . htmlspecialchars($to) . '.');
        } else {
            flash('error', 'Échec : ' . ($result['error'] ?? 'Erreur inconnue'));
        }

        redirect('/facturation/show-quote?id=' . $quoteId);
    }

    /**
     * Test de la configuration SMTP (envoie un mail à l'admin).
     */
    public function testSmtp(): void
    {
        $cabinetId = currentCabinetId();
        $email = trim(input('email', ''));

        if (!$email) {
            $current = currentUser();
            $email = $current['email'] ?? '';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Email destinataire invalide.');
            redirect('/parametrage/settings?section=smtp');
        }

        $result = EmailService::testSmtp($cabinetId, $email);

        if ($result['success']) {
            flash('success', 'Email de test envoyé à ' . htmlspecialchars($email) . '. Vérifiez votre boîte de réception (et spams).');
        } else {
            flash('error', 'Échec du test SMTP : ' . ($result['error'] ?? 'Erreur inconnue'));
        }

        redirect('/parametrage/settings?section=smtp');
    }

    /**
     * Pixel de tracking ouverture (1x1 transparent).
     * URL : /track/open?t=TOKEN
     */
    public function trackOpen(): void
    {
        $token = trim(input('t', ''));
        if ($token) {
            EmailService::markOpened($token);
        }

        // Servir un pixel transparent 1x1 (GIF)
        header('Content-Type: image/gif');
        header('Content-Length: 43');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo base64_decode('R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==');
        exit;
    }

    /**
     * Tracking clic + redirection.
     * URL : /track/click?t=TOKEN&u=URL_ENCODED
     */
    public function trackClick(): void
    {
        $token = trim(input('t', ''));
        $url = trim(input('u', ''));

        if ($token) {
            EmailService::markClicked($token);
        }

        // Validation de l'URL pour éviter open redirect : on autorise seulement les URLs internes ou le domaine du host
        if ($url) {
            $parsed = parse_url($url);
            $currentHost = $_SERVER['HTTP_HOST'] ?? '';
            $allowedHosts = [$currentHost];

            if (!isset($parsed['host']) || in_array($parsed['host'], $allowedHosts, true)) {
                header('Location: ' . $url);
                exit;
            }
        }

        // Sinon, redirige vers l'accueil
        header('Location: /');
        exit;
    }

    // =========================================================================
    // INTERNES
    // =========================================================================

    private function loadDocument(string $type, int $id, int $cabinetId): ?array
    {
        $db = Database::getInstance();
        $table = $type === 'invoice' ? 'invoices' : 'quotes';
        $stmt = $db->prepare("SELECT * FROM $table WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        return $stmt->fetch() ?: null;
    }

    private function buildPdfLink(string $type, int $id): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'app.wibida.com';
        $path = $type === 'invoice'
            ? "/facturation/factures/pdf?id=$id&mode=inline"
            : "/facturation/devis/pdf?id=$id&mode=inline";
        return $scheme . '://' . $host . $path;
    }

    private function getRecipientEmail(array $document, int $cabinetId): string
    {
        if (empty($document['client_id'])) return '';

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT email FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$document['client_id'], $cabinetId]);
        return $stmt->fetchColumn() ?: '';
    }

    /**
     * Génère le PDF en cache et retourne le chemin.
     */
    private function preparePdfAttachment(string $type, array $document, int $cabinetId): ?string
    {
        if (!class_exists('PDFGenerator')) return null;
        if (!defined('STORAGE_PATH')) return null;

        $db = Database::getInstance();

        // Charger items
        $itemsTable = $type === 'invoice' ? 'invoice_items' : 'quote_items';
        $fk = $type === 'invoice' ? 'invoice_id' : 'quote_id';
        $stmt = $db->prepare("SELECT * FROM $itemsTable WHERE $fk = ? ORDER BY sort_order, id");
        $stmt->execute([$document['id']]);
        $items = $stmt->fetchAll();

        // Cabinet
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];

        // Client
        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$document['client_id'], $cabinetId]);
        $client = $stmt->fetch() ?: [];

        // Settings
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE cabinet_id = ? AND `group` = 'facturation'");
        $stmt->execute([$cabinetId]);
        $settings = [];
        foreach ($stmt->fetchAll() as $r) {
            $settings[$r['setting_key']] = $r['setting_value'];
        }

        // Génération en mode FILE
        $cacheDir = STORAGE_PATH . '/pdf/' . ($type === 'invoice' ? 'invoices' : 'quotes') . '/' . $cabinetId;
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        $cachePath = $cacheDir . '/' . ($type === 'invoice' ? 'invoice' : 'quote') . '_' . $document['id'] . '.pdf';

        try {
            if ($type === 'invoice') {
                PDFGenerator::invoice($document, $items, $cabinet, $client, $settings, PDFGenerator::MODE_FILE, $cachePath);
            } else {
                PDFGenerator::quote($document, $items, $cabinet, $client, $settings, PDFGenerator::MODE_FILE, $cachePath);
            }
            return $cachePath;
        } catch (Throwable $e) {
            error_log('PDF attachment generation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Crée une entrée dans la table reminders quand une relance est envoyée.
     */
    private function createReminderEntry(int $cabinetId, int $invoiceId, string $templateType, int $emailLogId, bool $autoGenerated): void
    {
        $db = Database::getInstance();

        // Map template_type → reminder.type
        $type = 'email';

        $msg = match($templateType) {
            'reminder_1' => 'Rappel courtois (J+5)',
            'reminder_2' => 'Relance ferme (J+15)',
            'reminder_3' => 'Mise en demeure (J+30)',
            default      => 'Relance',
        };

        $db->prepare("INSERT INTO reminders
            (cabinet_id, invoice_id, type, message, date_sent, status, email_log_id, auto_generated)
            VALUES (?, ?, ?, ?, CURDATE(), 'envoyee', ?, ?)")
            ->execute([$cabinetId, $invoiceId, $type, $msg, $emailLogId, $autoGenerated ? 1 : 0]);
    }
}
