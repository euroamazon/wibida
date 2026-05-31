<?php
/**
 * CabExpert — PdfTemplatesController v3.1
 *
 * Fix v3.1 : adaptation au retour réel de LogoUploader::handle()
 *   Retourne ['ok' => bool, 'filename' => string, 'error' => string|null]
 *   Et NON ['success' => bool] comme supposé initialement.
 */
class PdfTemplatesController
{
    /**
     * GET /parametrage/templates
     */
    public function index(): void
    {
        if (!Auth::check()) redirect('/login');

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        if (!$cabinetId) {
            flash('error', 'Accès cabinet requis.');
            redirect('/dashboard');
        }

        require_once APP_PATH . '/Helpers/InvoiceTemplateRenderer.php';
        $templates = InvoiceTemplateRenderer::listForCabinet($cabinetId);

        // Auto-seed si table vide (sécurité)
        if (empty($templates)) {
            require_once APP_PATH . '/Helpers/PdfTemplateSeeder.php';
            try {
                PdfTemplateSeeder::seedSystemTemplates();
                $templates = InvoiceTemplateRenderer::listForCabinet($cabinetId);
            } catch (Exception $e) {
                // ignore
            }
        }

        $invoiceCode = self::getDefaultCode($cabinetId, 'invoice');
        $quoteCode = self::getDefaultCode($cabinetId, 'quote');

        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];

        $pageTitle = 'Templates Facture & Devis';
        ob_start();
        include APP_PATH . '/Views/parametrage/templates.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function choose(): void
    {
        if (!Auth::check()) redirect('/login');
        Csrf::validate();

        $cabinetId = currentCabinetId();
        $code = trim(input('code', ''));
        $docType = trim(input('doc_type', 'invoice'));

        if (!in_array($docType, ['invoice', 'quote'], true) || $code === '') {
            flash('error', 'Paramètres invalides.');
            redirect('/parametrage/templates');
        }

        $settingKey = $docType === 'quote' ? 'quote_template_code' : 'invoice_template_code';

        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT id FROM settings WHERE cabinet_id = ? AND `group` = 'invoicing' AND setting_key = ? LIMIT 1");
            $stmt->execute([$cabinetId, $settingKey]);
            $existingId = $stmt->fetchColumn();

            if ($existingId) {
                $db->prepare("UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE id = ?")
                   ->execute([$code, $existingId]);
            } else {
                $db->prepare("INSERT INTO settings (cabinet_id, `group`, setting_key, setting_value, type, created_at) VALUES (?, 'invoicing', ?, ?, 'string', NOW())")
                   ->execute([$cabinetId, $settingKey, $code]);
            }

            Audit::log('pdf_template_chosen', 'template', null, null, ['doc_type' => $docType, 'code' => $code]);
            flash('success', '✅ Template ' . ($docType === 'quote' ? 'devis' : 'facture') . ' défini par défaut.');
        } catch (Exception $e) {
            flash('error', 'Erreur : ' . $e->getMessage());
        }

        redirect('/parametrage/templates');
    }

    public function clone_(): void
    {
        if (!Auth::check()) redirect('/login');
        Csrf::validate();

        $cabinetId = currentCabinetId();
        $sourceId = inputInt('id');

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM invoice_templates WHERE id = ? AND (cabinet_id = 0 OR cabinet_id = ?) AND deleted_at IS NULL");
        $stmt->execute([$sourceId, $cabinetId]);
        $source = $stmt->fetch();
        if (!$source) {
            flash('error', 'Template source introuvable.');
            redirect('/parametrage/templates');
        }

        $newCode = $source['code'] . '_copy_' . substr(uniqid(), -6);
        $newName = $source['name'] . ' (copie)';

        $cols = ['cabinet_id', 'code', 'name', 'description', 'is_system', 'is_active',
                 'primary_color', 'secondary_color', 'text_color', 'font_family',
                 'header_layout', 'header_text', 'footer_text',
                 'header_mode', 'header_tagline',
                 'document_title', 'document_title_ar',
                 'legal_mentions', 'payment_terms', 'quote_terms',
                 'show_logo', 'show_quantity_column', 'show_unit_column', 'show_discount_column',
                 'show_tva_column', 'show_amount_in_words', 'show_signature_block', 'show_qr_code',
                 'bilingual'];

        $values = [
            $cabinetId, $newCode, $newName, $source['description'], 0, 1,
            $source['primary_color'], $source['secondary_color'], $source['text_color'], $source['font_family'],
            $source['header_layout'], $source['header_text'], $source['footer_text'],
            $source['header_mode'] ?? 'logo_and_name', $source['header_tagline'] ?? 'Expertise comptable',
            $source['document_title'] ?? '', $source['document_title_ar'] ?? '',
            $source['legal_mentions'], $source['payment_terms'], $source['quote_terms'],
            $source['show_logo'], $source['show_quantity_column'], $source['show_unit_column'], $source['show_discount_column'],
            $source['show_tva_column'], $source['show_amount_in_words'], $source['show_signature_block'], $source['show_qr_code'],
            $source['bilingual'],
        ];

        try {
            $placeholders = array_fill(0, count($cols), '?');
            $sql = "INSERT INTO invoice_templates (`" . implode('`,`', $cols) . "`, created_at) VALUES (" . implode(',', $placeholders) . ", NOW())";
            $stmt = $db->prepare($sql);
            $stmt->execute($values);
            $newId = (int)$db->lastInsertId();

            Audit::log('pdf_template_cloned', 'template', $newId, null, ['source_id' => $sourceId]);
            flash('success', 'Template cloné. Vous pouvez maintenant le personnaliser.');
            redirect('/parametrage/templates/edit?id=' . $newId);
        } catch (Exception $e) {
            flash('error', 'Erreur clonage : ' . $e->getMessage());
            redirect('/parametrage/templates');
        }
    }

    public function edit(): void
    {
        if (!Auth::check()) redirect('/login');

        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM invoice_templates WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $template = $stmt->fetch();

        if (!$template) {
            flash('error', 'Template introuvable ou non personnalisable.');
            redirect('/parametrage/templates');
        }

        $pageTitle = 'Édition template : ' . $template['name'];
        ob_start();
        include APP_PATH . '/Views/parametrage/templates-edit.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function update(): void
    {
        if (!Auth::check()) redirect('/login');
        Csrf::validate();

        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $db = Database::getInstance();

        $stmt = $db->prepare("SELECT id FROM invoice_templates WHERE id = ? AND cabinet_id = ? AND is_system = 0");
        $stmt->execute([$id, $cabinetId]);
        if (!$stmt->fetchColumn()) {
            flash('error', 'Template non personnalisable ou inexistant.');
            redirect('/parametrage/templates');
        }

        $name = trim(input('name', ''));
        $description = trim(input('description', ''));
        $primaryColor = self::sanitizeColor(input('primary_color', '#1a2d4a'));
        $secondaryColor = self::sanitizeColor(input('secondary_color', '#c9a961'));
        $textColor = self::sanitizeColor(input('text_color', '#222222'));
        $legalMentions = input('legal_mentions', '');
        $paymentTerms = input('payment_terms', '');
        $quoteTerms = input('quote_terms', '');
        $headerText = input('header_text', '');
        $footerText = input('footer_text', '');

        // v3.2 : Header mode + tagline
        $headerMode = input('header_mode', 'logo_and_name');
        if (!in_array($headerMode, ['logo_and_name', 'logo_only', 'name_only', 'none'], true)) {
            $headerMode = 'logo_and_name';
        }
        $headerTagline = trim(input('header_tagline', ''));
        if (mb_strlen($headerTagline) > 200) $headerTagline = mb_substr($headerTagline, 0, 200);

        // v3.3 : Document title override
        $documentTitle = trim(input('document_title', ''));
        $documentTitleAr = trim(input('document_title_ar', ''));
        if (mb_strlen($documentTitle) > 100) $documentTitle = mb_substr($documentTitle, 0, 100);
        if (mb_strlen($documentTitleAr) > 100) $documentTitleAr = mb_substr($documentTitleAr, 0, 100);

        $checkboxes = ['show_logo', 'show_quantity_column', 'show_unit_column', 'show_discount_column',
                       'show_tva_column', 'show_amount_in_words', 'show_signature_block', 'show_qr_code',
                       'bilingual'];
        $checkboxValues = [];
        foreach ($checkboxes as $cb) {
            $checkboxValues[$cb] = !empty($_POST[$cb]) ? 1 : 0;
        }

        if ($name === '') {
            flash('error', 'Le nom est obligatoire.');
            redirect('/parametrage/templates/edit?id=' . $id);
        }

        try {
            $stmt = $db->prepare("
                UPDATE invoice_templates SET
                    name = ?, description = ?,
                    primary_color = ?, secondary_color = ?, text_color = ?,
                    header_text = ?, footer_text = ?,
                    header_mode = ?, header_tagline = ?,
                    document_title = ?, document_title_ar = ?,
                    legal_mentions = ?, payment_terms = ?, quote_terms = ?,
                    show_logo = ?, show_quantity_column = ?, show_unit_column = ?, show_discount_column = ?,
                    show_tva_column = ?, show_amount_in_words = ?, show_signature_block = ?, show_qr_code = ?,
                    bilingual = ?,
                    updated_at = NOW()
                WHERE id = ? AND cabinet_id = ?
            ");
            $stmt->execute([
                $name, $description,
                $primaryColor, $secondaryColor, $textColor,
                $headerText, $footerText,
                $headerMode, $headerTagline,
                $documentTitle, $documentTitleAr,
                $legalMentions, $paymentTerms, $quoteTerms,
                $checkboxValues['show_logo'], $checkboxValues['show_quantity_column'], $checkboxValues['show_unit_column'], $checkboxValues['show_discount_column'],
                $checkboxValues['show_tva_column'], $checkboxValues['show_amount_in_words'], $checkboxValues['show_signature_block'], $checkboxValues['show_qr_code'],
                $checkboxValues['bilingual'],
                $id, $cabinetId,
            ]);

            Audit::log('pdf_template_updated', 'template', $id);
            flash('success', '✅ Template enregistré.');
        } catch (Exception $e) {
            flash('error', 'Erreur : ' . $e->getMessage());
        }

        redirect('/parametrage/templates/edit?id=' . $id);
    }

    public function delete(): void
    {
        if (!Auth::check()) redirect('/login');
        Csrf::validate();

        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM invoice_templates WHERE id = ? AND cabinet_id = ? AND is_system = 0");
        $stmt->execute([$id, $cabinetId]);
        if (!$stmt->fetchColumn()) {
            flash('error', 'Template introuvable ou non supprimable.');
            redirect('/parametrage/templates');
        }

        try {
            $db->prepare("UPDATE invoice_templates SET deleted_at = NOW() WHERE id = ?")->execute([$id]);
            Audit::log('pdf_template_deleted', 'template', $id);
            flash('success', 'Template supprimé.');
        } catch (Exception $e) {
            flash('error', 'Erreur : ' . $e->getMessage());
        }

        redirect('/parametrage/templates');
    }

    /**
     * GET /parametrage/templates/preview?code=X&doc_type=invoice&format=html|pdf&download=1
     *
     * Modes :
     *   format=html (défaut)        → aperçu HTML inline (rapide)
     *   format=pdf                  → vrai PDF inline dans le navigateur (rendu réel)
     *   format=pdf&download=1       → vrai PDF en téléchargement
     */
    public function preview(): void
    {
        if (!Auth::check()) redirect('/login');

        $format = input('format', 'html'); // 'html' ou 'pdf'
        $isHtmlPreview = ($format === 'html');

        // ✅ Mode HTML uniquement : URL HTTP pour le logo (pas filesystem)
        if ($isHtmlPreview && !defined('PDF_RENDER_MODE')) {
            define('PDF_RENDER_MODE', 'preview');
        }

        $cabinetId = currentCabinetId();
        $code = trim(input('code', 'classic'));
        $docType = trim(input('doc_type', 'invoice'));

        require_once APP_PATH . '/Helpers/InvoiceTemplateRenderer.php';

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM invoice_templates WHERE code = ? AND (cabinet_id = 0 OR cabinet_id = ?) AND is_active = 1 AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$code, $cabinetId]);
        $template = $stmt->fetch();

        if (!$template) {
            flash('error', 'Template introuvable.');
            redirect('/parametrage/templates');
        }

        InvoiceTemplateRenderer::forceTemplate($template);

        // Cabinet réel (avec logo)
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];

        // Données fictives pour l'aperçu
        $fakeDoc = [
            'ref' => $docType === 'quote' ? 'DEV-2026-001' : 'FAC-2026-001',
            'date_emission' => date('Y-m-d'),
            'date_echeance' => date('Y-m-d', strtotime('+30 days')),
            'date_validite' => date('Y-m-d', strtotime('+30 days')),
            'object_text' => 'Prestation comptable - exemple aperçu',
            'subtotal_ht' => 10000.00,
            'subtotal_ht_after_discount' => 10000.00,
            'tva_amount' => 2000.00,
            'total_ttc' => 12000.00,
            'total_net' => 12000.00,
            'amount_paid' => 0.00,
            'currency' => 'MAD',
            'notes' => '',
            'status' => 'envoyee',
            'type' => 'facture',
        ];

        $fakeClient = [
            'name' => 'Client Exemple SARL',
            'address' => '123 Avenue Mohammed V',
            'city' => 'Casablanca',
            'email' => 'contact@exemple.ma',
            'phone' => '+212 5 22 00 00 00',
            'ice' => '001234567000089',
        ];

        $fakeItems = [
            ['designation' => 'Tenue de comptabilité mensuelle', 'description' => 'Tenue de comptabilité mensuelle', 'quantity' => 1, 'unit_price' => 5000.00, 'tva_rate' => 20, 'discount' => 0, 'discount_pct' => 0, 'total_ht' => 5000.00],
            ['designation' => 'Déclaration TVA trimestrielle', 'description' => 'Déclaration TVA trimestrielle', 'quantity' => 3, 'unit_price' => 1500.00, 'tva_rate' => 20, 'discount' => 0, 'discount_pct' => 0, 'total_ht' => 4500.00],
            ['designation' => 'Assistance fiscale', 'description' => 'Assistance fiscale', 'quantity' => 1, 'unit_price' => 500.00, 'tva_rate' => 20, 'discount' => 0, 'discount_pct' => 0, 'total_ht' => 500.00],
        ];

        // === MODE PDF (vrai rendu mPDF) ===
        if (!$isHtmlPreview) {
            $download = !empty($_GET['download']);
            $mode = $download ? 'D' : 'I'; // D = Download, I = Inline navigateur
            $filename = ($docType === 'quote' ? 'apercu-devis-' : 'apercu-facture-') . $template['code'] . '.pdf';

            try {
                // Utilise PDFGenerator si disponible (le helper officiel du projet)
                if (class_exists('PDFGenerator')) {
                    // Force le rendu via le template choisi
                    if ($docType === 'quote') {
                        PDFGenerator::quote($fakeDoc, $fakeItems, $cabinet, $fakeClient, [], $mode, $filename);
                    } else {
                        PDFGenerator::invoice($fakeDoc, $fakeItems, $cabinet, $fakeClient, [], $mode, $filename);
                    }
                    InvoiceTemplateRenderer::clearForcedTemplate();
                    return;
                }

                // Fallback : génération mPDF directe si PDFGenerator absent
                if (!class_exists('Mpdf\\Mpdf')) {
                    require_once ROOT_PATH . '/vendor/autoload.php';
                }
                $html = ($docType === 'quote')
                    ? InvoiceTemplateRenderer::renderQuote($fakeDoc, $fakeItems, $cabinet, $fakeClient, [])
                    : InvoiceTemplateRenderer::renderInvoice($fakeDoc, $fakeItems, $cabinet, $fakeClient, []);

                $mpdf = new \Mpdf\Mpdf([
                    'mode' => 'utf-8',
                    'format' => 'A4',
                    'margin_left' => 12,
                    'margin_right' => 12,
                    'margin_top' => 12,
                    'margin_bottom' => 14,
                    'tempDir' => sys_get_temp_dir(),
                ]);
                $mpdf->WriteHTML($html);
                $mpdf->Output($filename, $mode);
                InvoiceTemplateRenderer::clearForcedTemplate();
                return;
            } catch (Throwable $e) {
                InvoiceTemplateRenderer::clearForcedTemplate();
                header('Content-Type: text/html; charset=utf-8');
                echo '<!DOCTYPE html><html><head><title>Erreur PDF</title></head><body style="font-family:sans-serif;padding:30px;">';
                echo '<h1 style="color:#dc2626;">❌ Erreur génération PDF</h1>';
                echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '<p style="font-size:.85rem;color:#666;">' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . '</p>';
                echo '<p><a href="/parametrage/templates">← Retour aux templates</a></p>';
                echo '<details><summary>Stack trace</summary><pre style="font-size:.75rem;">' . htmlspecialchars($e->getTraceAsString()) . '</pre></details>';
                echo '</body></html>';
                exit;
            }
        }

        // === MODE HTML (aperçu rapide existant) ===
        try {
            $html = ($docType === 'quote')
                ? InvoiceTemplateRenderer::renderQuote($fakeDoc, $fakeItems, $cabinet, $fakeClient, [])
                : InvoiceTemplateRenderer::renderInvoice($fakeDoc, $fakeItems, $cabinet, $fakeClient, []);
        } catch (Exception $e) {
            $html = '<h1 style="color:red">Erreur preview : ' . htmlspecialchars($e->getMessage()) . '</h1>';
        } finally {
            InvoiceTemplateRenderer::clearForcedTemplate();
        }

        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }

    /**
     * POST /parametrage/templates/upload-logo
     * ⚠️ FIX v3.1 : LogoUploader retourne ['ok' => bool, 'filename' => str, 'error' => str|null]
     */
    public function uploadLogo(): void
    {
        if (!Auth::check()) redirect('/login');
        Csrf::validate();

        $cabinetId = currentCabinetId();

        if (empty($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Aucun fichier reçu ou erreur d\'upload.');
            redirect('/parametrage/templates');
        }

        if (!class_exists('LogoUploader')) {
            flash('error', 'Service d\'upload indisponible (LogoUploader manquant).');
            redirect('/parametrage/templates');
        }

        try {
            $result = LogoUploader::handle($_FILES['logo'], $cabinetId);

            // ✅ FIX : la clé est 'ok' et NON 'success'
            if (empty($result['ok'])) {
                flash('error', $result['error'] ?? 'Erreur upload (inconnue)');
                redirect('/parametrage/templates');
            }

            // Sauvegarder le filename retourné
            $filename = $result['filename'] ?? null;
            if (!$filename) {
                flash('error', 'Upload OK mais filename manquant.');
                redirect('/parametrage/templates');
            }

            // Récupérer l'ancien logo pour le supprimer
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT logo FROM cabinets WHERE id = ?");
            $stmt->execute([$cabinetId]);
            $oldLogo = $stmt->fetchColumn();

            // Mettre à jour la BDD
            $db->prepare("UPDATE cabinets SET logo = ? WHERE id = ?")->execute([$filename, $cabinetId]);

            // Supprimer l'ancien fichier (best effort)
            if ($oldLogo && $oldLogo !== $filename) {
                LogoUploader::delete($oldLogo);
            }

            Audit::log('logo_uploaded', 'cabinet', $cabinetId, null, ['filename' => $filename]);
            flash('success', '✅ Logo mis à jour avec succès.');
        } catch (Exception $e) {
            flash('error', 'Erreur : ' . $e->getMessage());
        }

        redirect('/parametrage/templates');
    }

    /**
     * POST /parametrage/templates/remove-logo
     */
    public function removeLogo(): void
    {
        if (!Auth::check()) redirect('/login');
        Csrf::validate();

        $cabinetId = currentCabinetId();
        $db = Database::getInstance();

        // Récupérer le logo actuel pour le supprimer physiquement
        $stmt = $db->prepare("SELECT logo FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $currentLogo = $stmt->fetchColumn();

        // Vider la BDD
        $db->prepare("UPDATE cabinets SET logo = NULL WHERE id = ?")->execute([$cabinetId]);

        // Supprimer le fichier physique
        if ($currentLogo && class_exists('LogoUploader')) {
            LogoUploader::delete($currentLogo);
        }

        Audit::log('logo_removed', 'cabinet', $cabinetId);
        flash('success', 'Logo retiré.');
        redirect('/parametrage/templates');
    }

    // ---- Helpers privés ----

    private static function getDefaultCode(int $cabinetId, string $docType): string
    {
        $db = Database::getInstance();
        $key = $docType === 'quote' ? 'quote_template_code' : 'invoice_template_code';
        try {
            $stmt = $db->prepare("SELECT setting_value FROM settings WHERE cabinet_id = ? AND `group` = 'invoicing' AND setting_key = ? LIMIT 1");
            $stmt->execute([$cabinetId, $key]);
            $code = $stmt->fetchColumn();
            if (is_string($code) && $code !== '') return $code;
        } catch (Exception $e) {
            // ignore
        }
        return 'aco_classic';
    }

    private static function sanitizeColor(string $color): string
    {
        $color = trim($color);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) return $color;
        return '#1a2d4a';
    }
}
