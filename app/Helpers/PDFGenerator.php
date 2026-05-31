<?php
/**
 * CabExpert — Générateur PDF avec mPDF (Vague 2)
 *
 * Génération PDF binaire native :
 *   - Téléchargement direct (D), inline (I), sauvegarde fichier (F), string (S)
 *   - Logo cabinet embarqué
 *   - Mentions légales Maroc (ICE, RC, IF, Patente, CNSS)
 *   - Multi-TVA + remise + RAS + timbre fiscal
 *   - Montant en lettres FR + AR
 *   - Watermark "BROUILLON" pour factures non verrouillées
 *   - Cache disque (1 fois) pour réutilisation
 *
 * Utilise vendor/autoload.php (mPDF + ses dépendances en namespace).
 */
class PDFGenerator
{
    /**
     * Mode de sortie : 'D' download, 'I' inline (browser), 'F' file, 'S' string.
     */
    public const MODE_DOWNLOAD = 'D';
    public const MODE_INLINE   = 'I';
    public const MODE_FILE     = 'F';
    public const MODE_STRING   = 'S';

    /**
     * Génère le PDF d'une facture (ou avoir).
     *
     * @param array  $invoice   Row de la facture
     * @param array  $items     Lignes
     * @param array  $cabinet   Infos cabinet (avec logo, ICE, RC, IF...)
     * @param array  $client    Infos client
     * @param array  $settings  Settings facturation (footer, banque, etc.)
     * @param string $mode      'D' (download), 'I' (inline), 'F' (file), 'S' (string)
     * @param string|null $filename  Nom du fichier (sinon auto)
     * @return string|void  Si mode 'S', retourne le PDF en string. Sinon void.
     */
    public static function invoice(array $invoice, array $items, array $cabinet, array $client, array $settings = [], string $mode = self::MODE_DOWNLOAD, ?string $filename = null)
    {
        self::ensureLoaded();

        $isAvoir = ($invoice['type'] ?? 'facture') === 'avoir';
        $docName = $isAvoir ? 'Avoir' : 'Facture';
        $title = $docName . ' ' . $invoice['ref'];

        if (!$filename) {
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $invoice['ref']);
            $filename = ($isAvoir ? 'avoir' : 'facture') . '_' . $safeName . '.pdf';
        }

        $html = class_exists('InvoiceTemplateRenderer')
            ? InvoiceTemplateRenderer::renderInvoice($invoice, $items, $cabinet, $client, $settings)
            : self::buildInvoiceHtml($invoice, $items, $cabinet, $client, $settings);
        return self::renderPdf($html, $title, $cabinet, $invoice, $mode, $filename);
    }

    /**
     * Génère le PDF d'un devis.
     */
    public static function quote(array $quote, array $items, array $cabinet, array $client, array $settings = [], string $mode = self::MODE_DOWNLOAD, ?string $filename = null)
    {
        self::ensureLoaded();

        $title = 'Devis ' . $quote['ref'];

        if (!$filename) {
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $quote['ref']);
            $filename = 'devis_' . $safeName . '.pdf';
        }

        $html = class_exists('InvoiceTemplateRenderer')
            ? InvoiceTemplateRenderer::renderQuote($quote, $items, $cabinet, $client, $settings)
            : self::buildQuoteHtml($quote, $items, $cabinet, $client, $settings);
        return self::renderPdf($html, $title, $cabinet, $quote, $mode, $filename);
    }

    /**
     * Génération PDF + cache disque (1 fois).
     *
     * Si $cachePath est fourni et fichier existant + plus récent que updated_at,
     * on retourne le cache au lieu de re-générer.
     */
    public static function invoiceCached(array $invoice, array $items, array $cabinet, array $client, array $settings = [], string $mode = self::MODE_DOWNLOAD): void
    {
        $cachePath = self::getCachePath('invoice', (int)$invoice['cabinet_id'], (int)$invoice['id']);

        // Cache valide si fichier existe et plus récent que invoice.updated_at
        if ($cachePath && file_exists($cachePath)) {
            $invoiceUpdate = strtotime($invoice['updated_at'] ?? $invoice['created_at']);
            if (filemtime($cachePath) >= $invoiceUpdate) {
                self::serveCachedFile($cachePath, $invoice['ref'], $mode, false);
                return;
            }
        }

        // Sinon, génération + sauvegarde cache
        if ($cachePath) {
            self::ensureCacheDirExists($cachePath);
            self::invoice($invoice, $items, $cabinet, $client, $settings, self::MODE_FILE, $cachePath);
            self::serveCachedFile($cachePath, $invoice['ref'], $mode, false);
        } else {
            // Pas de cache possible (storage indisponible) → génération directe
            self::invoice($invoice, $items, $cabinet, $client, $settings, $mode);
        }
    }

    public static function quoteCached(array $quote, array $items, array $cabinet, array $client, array $settings = [], string $mode = self::MODE_DOWNLOAD): void
    {
        $cachePath = self::getCachePath('quote', (int)$quote['cabinet_id'], (int)$quote['id']);

        if ($cachePath && file_exists($cachePath)) {
            $quoteUpdate = strtotime($quote['updated_at'] ?? $quote['created_at']);
            if (filemtime($cachePath) >= $quoteUpdate) {
                self::serveCachedFile($cachePath, $quote['ref'], $mode, true);
                return;
            }
        }

        if ($cachePath) {
            self::ensureCacheDirExists($cachePath);
            self::quote($quote, $items, $cabinet, $client, $settings, self::MODE_FILE, $cachePath);
            self::serveCachedFile($cachePath, $quote['ref'], $mode, true);
        } else {
            self::quote($quote, $items, $cabinet, $client, $settings, $mode);
        }
    }

    // =========================================================================
    // INTERNES — Rendu PDF
    // =========================================================================

    /**
     * Crée l'instance mPDF et génère le PDF.
     */
    private static function renderPdf(string $html, string $title, array $cabinet, array $doc, string $mode, string $filename)
    {
        // Préparation tempDir
        $tempDir = self::getTempDir();

        $config = [
            'mode'             => 'utf-8',
            'format'           => 'A4',
            'orientation'      => 'P',
            'margin_left'      => 12,
            'margin_right'     => 12,
            'margin_top'       => 14,
            'margin_bottom'    => 14,
            'margin_header'    => 5,
            'margin_footer'    => 8,
            'tempDir'          => $tempDir,
            'default_font'     => 'dejavusans',
            'default_font_size' => 10,
        ];

        try {
            $mpdf = new \Mpdf\Mpdf($config);

            // Métadonnées PDF
            $mpdf->SetTitle($title);
            $mpdf->SetAuthor($cabinet['name'] ?? 'CabExpert');
            $mpdf->SetCreator('CabExpert');
            $mpdf->SetSubject($title);
            $mpdf->SetKeywords('facture, ' . ($cabinet['name'] ?? '') . ', ' . ($doc['ref'] ?? ''));

            // Watermark BROUILLON si pas verrouillée
            $isBrouillon = isset($doc['status']) && $doc['status'] === 'brouillon';
            if ($isBrouillon) {
                $mpdf->SetWatermarkText('BROUILLON', 0.15);
                $mpdf->showWatermarkText = true;
                $mpdf->watermark_font = 'DejaVuSans';
                $mpdf->watermarkTextAlpha = 0.15;
            }

            // Embed logo si disponible (en base64 pour être sûr)
            $logoSrc = self::getCabinetLogoSrc($cabinet);
            $html = str_replace('{{LOGO_SRC}}', $logoSrc, $html);

            // Écriture HTML
            $mpdf->WriteHTML($html);

            // Output selon mode
            switch ($mode) {
                case self::MODE_DOWNLOAD:
                    $mpdf->Output($filename, 'D');
                    exit;
                case self::MODE_INLINE:
                    $mpdf->Output($filename, 'I');
                    exit;
                case self::MODE_FILE:
                    $mpdf->Output($filename, 'F');
                    return $filename;
                case self::MODE_STRING:
                    return $mpdf->Output($filename, 'S');
                default:
                    $mpdf->Output($filename, 'D');
                    exit;
            }
        } catch (\Throwable $e) {
            // Fallback : si mPDF échoue, retomber sur le helper PDF (HTML)
            error_log('PDFGenerator error: ' . $e->getMessage());
            if (class_exists('PDF') && $mode !== self::MODE_FILE && $mode !== self::MODE_STRING) {
                // Tentative de fallback HTML
                throw $e;
            }
            throw $e;
        }
    }

    // =========================================================================
    // INTERNES — HTML Builders
    // =========================================================================

    /**
     * Construit le HTML d'une facture/avoir pour mPDF.
     */
    /**
     * Helper public exposé pour le fallback (ancien renderer monolithique).
     * @internal Ne pas utiliser dans le nouveau code — préférer InvoiceTemplateRenderer.
     */
    public static function buildInvoiceHtmlLegacy(array $invoice, array $items, array $cabinet, array $client, array $settings): string
    {
        return self::buildInvoiceHtml($invoice, $items, $cabinet, $client, $settings);
    }

    /**
     * Helper public exposé pour le fallback (ancien renderer monolithique).
     * @internal Ne pas utiliser dans le nouveau code — préférer InvoiceTemplateRenderer.
     */
    public static function buildQuoteHtmlLegacy(array $quote, array $items, array $cabinet, array $client, array $settings): string
    {
        return self::buildQuoteHtml($quote, $items, $cabinet, $client, $settings);
    }

    private static function buildInvoiceHtml(array $invoice, array $items, array $cabinet, array $client, array $settings): string
    {
        $isAvoir = ($invoice['type'] ?? 'facture') === 'avoir';
        $docTitle = $isAvoir ? 'AVOIR' : 'FACTURE';

        // CSS
        $css = self::getCss();

        // Header
        $cabinetInfo = '<strong>' . e($cabinet['name'] ?? '') . '</strong><br>';
        if (!empty($cabinet['address'])) $cabinetInfo .= e($cabinet['address']) . '<br>';
        if (!empty($cabinet['city'])) $cabinetInfo .= e($cabinet['city']) . '<br>';
        if (!empty($cabinet['phone'])) $cabinetInfo .= 'Tél : ' . e($cabinet['phone']) . '<br>';
        if (!empty($cabinet['email'])) $cabinetInfo .= 'Email : ' . e($cabinet['email']);

        $statusBadge = self::getStatusBadge($invoice['status'] ?? 'brouillon', $isAvoir);

        $html = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>' . e($docTitle . ' ' . $invoice['ref']) . '</title>'
            . '<style>' . $css . '</style></head><body>';

        // === En-tête ===
        $html .= '<table class="hdr-table" width="100%"><tr>';
        $html .= '<td width="55%" valign="top">';
        $html .= '<div class="logo-wrap">{{LOGO_SRC}}</div>';
        $html .= '<div class="cabinet-info">' . $cabinetInfo . '</div>';
        $html .= '</td>';
        $html .= '<td width="45%" valign="top" align="right">';
        $html .= '<div class="doc-title">' . $docTitle . '</div>';
        $html .= '<div class="doc-ref">' . e($invoice['ref']) . '</div>';
        $html .= '<div>' . $statusBadge . '</div>';
        $html .= '<div class="doc-meta">';
        $html .= '<strong>Date :</strong> ' . formatDate($invoice['date_emission']) . '<br>';
        if (!empty($invoice['date_echeance'])) {
            $html .= '<strong>Échéance :</strong> ' . formatDate($invoice['date_echeance']);
        }
        $html .= '</div>';
        $html .= '</td></tr></table>';

        $html .= '<hr class="hdr-sep">';

        // === Client + Émetteur (mentions légales) ===
        $html .= '<table class="info-table" width="100%"><tr>';

        // Client
        $html .= '<td width="49%" valign="top" class="info-box client-box">';
        $html .= '<div class="info-title">Facturé à</div>';
        $html .= '<div class="client-name">' . e($client['name'] ?? '') . '</div>';
        if (!empty($client['address'])) $html .= e($client['address']) . '<br>';
        if (!empty($client['ice'])) $html .= '<strong>ICE :</strong> ' . e($client['ice']) . '<br>';
        if (!empty($client['rc'])) $html .= '<strong>RC :</strong> ' . e($client['rc']) . '<br>';
        if (!empty($client['if'])) $html .= '<strong>IF :</strong> ' . e($client['if']) . '<br>';
        $html .= '</td>';

        $html .= '<td width="2%"></td>';

        // Émetteur (mentions légales)
        $html .= '<td width="49%" valign="top" class="info-box emitter-box">';
        $html .= '<div class="info-title">Émetteur</div>';
        if (!empty($cabinet['ice'])) $html .= '<strong>ICE :</strong> ' . e($cabinet['ice']) . '<br>';
        if (!empty($cabinet['rc'])) $html .= '<strong>RC :</strong> ' . e($cabinet['rc']) . '<br>';
        if (!empty($cabinet['if'])) $html .= '<strong>IF :</strong> ' . e($cabinet['if']) . '<br>';
        if (!empty($cabinet['patente'])) $html .= '<strong>Patente :</strong> ' . e($cabinet['patente']) . '<br>';
        if (!empty($cabinet['cnss'])) $html .= '<strong>CNSS :</strong> ' . e($cabinet['cnss']);
        $html .= '</td>';

        $html .= '</tr></table>';

        // === Objet ===
        if (!empty($invoice['object_text'])) {
            $html .= '<div class="object-block"><strong>Objet :</strong> ' . e($invoice['object_text']) . '</div>';
        }

        // === Lignes ===
        $hasDiscount = false;
        foreach ($items as $it) {
            if (!empty($it['discount_percent'])) { $hasDiscount = true; break; }
        }

        $html .= '<table class="items-table" width="100%">';
        $html .= '<thead><tr>';
        $html .= '<th class="th-desc" width="42%">Description</th>';
        $html .= '<th width="8%" align="center">Qté</th>';
        $html .= '<th width="8%" align="center">Unité</th>';
        $html .= '<th width="12%" align="right">P.U. HT</th>';
        if ($hasDiscount) {
            $html .= '<th width="8%" align="center">Remise</th>';
        }
        $html .= '<th width="7%" align="center">TVA</th>';
        $html .= '<th width="15%" align="right">Total HT</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($items as $item) {
            $html .= '<tr>';
            $html .= '<td>' . nl2br(e($item['description'])) . '</td>';
            $html .= '<td align="center">' . number_format((float)$item['quantity'], 2, ',', ' ') . '</td>';
            $html .= '<td align="center">' . e($item['unit'] ?? 'unité') . '</td>';
            $html .= '<td align="right">' . formatMoney($item['unit_price']) . '</td>';
            if ($hasDiscount) {
                $disc = (float)($item['discount_percent'] ?? 0);
                $html .= '<td align="center">' . ($disc > 0 ? number_format($disc, 1) . '%' : '-') . '</td>';
            }
            $html .= '<td align="center">' . number_format((float)($item['tva_rate'] ?? 20), 0) . '%</td>';
            $html .= '<td align="right">' . formatMoney($item['total_ht_after_discount'] ?? $item['total']) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        // === Totaux ===
        $tvaBreakdown = InvoiceCalculator::computeTvaBreakdown(
            $items,
            (float)($invoice['subtotal_ht'] ?? 0),
            (float)($invoice['subtotal_ht_after_discount'] ?? $invoice['subtotal_ht'] ?? 0)
        );
        $isMultiTva = count($tvaBreakdown) > 1;

        $html .= '<table width="100%" class="totals-wrap"><tr>';

        // Détail TVA
        if ($isMultiTva) {
            $html .= '<td width="50%" valign="top" class="tva-breakdown-cell">';
            $html .= '<div class="tva-breakdown">';
            $html .= '<div class="tva-title">Détail TVA</div>';
            $html .= '<table width="100%">';
            foreach ($tvaBreakdown as $b) {
                $html .= '<tr><td>TVA ' . number_format($b['rate'], 0) . '% sur ' . formatMoney($b['base']) . '</td>';
                $html .= '<td align="right">' . formatMoney($b['amount']) . '</td></tr>';
            }
            $html .= '</table></div>';
            $html .= '</td>';
            $html .= '<td width="50%" valign="top">';
        } else {
            $html .= '<td width="55%"></td>';
            $html .= '<td width="45%" valign="top">';
        }

        // Bloc totaux
        $html .= '<table class="totals-table" width="100%">';
        $html .= '<tr><td>Total HT</td><td align="right">' . formatMoney($invoice['subtotal_ht'] ?? 0) . '</td></tr>';

        if (!empty($invoice['discount_amount']) && (float)$invoice['discount_amount'] != 0) {
            $discLabel = ($invoice['discount_type'] === 'percent')
                ? 'Remise (' . number_format((float)$invoice['discount_value'], 1) . '%)'
                : 'Remise';
            $html .= '<tr class="row-discount"><td>' . $discLabel . '</td><td align="right">− ' . formatMoney(abs((float)$invoice['discount_amount'])) . '</td></tr>';
            $html .= '<tr><td>HT après remise</td><td align="right">' . formatMoney($invoice['subtotal_ht_after_discount']) . '</td></tr>';
        }

        if (!$isMultiTva) {
            $html .= '<tr><td>TVA (' . number_format((float)$invoice['tva_rate'], 0) . '%)</td>';
            $html .= '<td align="right">' . formatMoney($invoice['tva_amount']) . '</td></tr>';
        } else {
            $html .= '<tr><td>TVA totale</td><td align="right">' . formatMoney($invoice['tva_amount']) . '</td></tr>';
        }

        $html .= '<tr class="row-ttc"><td><strong>Total TTC</strong></td>';
        $html .= '<td align="right"><strong>' . formatMoney($invoice['total_ttc']) . '</strong></td></tr>';

        if (!empty($invoice['ras_amount']) && (float)$invoice['ras_amount'] > 0) {
            $html .= '<tr class="row-ras"><td>Retenue à la source (' . number_format((float)$invoice['ras_rate'], 1) . '%)</td>';
            $html .= '<td align="right">− ' . formatMoney($invoice['ras_amount']) . '</td></tr>';
        }

        if (!empty($invoice['stamp_amount']) && (float)$invoice['stamp_amount'] > 0) {
            $html .= '<tr class="row-stamp"><td>Timbre fiscal</td>';
            $html .= '<td align="right">+ ' . formatMoney($invoice['stamp_amount']) . '</td></tr>';
        }

        $html .= '<tr class="row-net"><td>NET À PAYER</td>';
        $html .= '<td align="right">' . formatMoney($invoice['total_net']) . '</td></tr>';
        $html .= '</table>';

        $html .= '</td></tr></table>';

        // === Montant en lettres (FR + AR) ===
        $showLetters = ($settings['show_amount_in_letters'] ?? '1') === '1';
        if ($showLetters) {
            $lettersFr = MoneyConverter::toFrench(
                (float)abs($invoice['total_net']),
                $invoice['currency'] ?? 'MAD'
            );
            $lettersAr = MoneyConverter::toArabic(
                (float)abs($invoice['total_net']),
                $invoice['currency'] ?? 'MAD'
            );

            $html .= '<div class="amount-letters">';
            $html .= '<strong>Arrêté la présente ' . ($isAvoir ? 'note de crédit' : 'facture') . ' à la somme de :</strong><br>';
            $html .= '« ' . e($lettersFr) . ' »';
            // Arabe en version plus discrète
            $html .= '<div class="amount-letters-ar">' . e($lettersAr) . '</div>';
            $html .= '</div>';
        }

        // === Notes ===
        if (!empty($invoice['notes'])) {
            $html .= '<div class="notes-block"><strong>Notes :</strong><br>' . nl2br(e($invoice['notes'])) . '</div>';
        }

        // === Coordonnées bancaires ===
        $bankName = $settings['bank_name'] ?? '';
        $bankRib = $settings['bank_rib'] ?? '';
        if (!empty($bankRib) || !empty($bankName)) {
            $html .= '<div class="payment-info"><strong>Coordonnées bancaires</strong><br>';
            if (!empty($bankName)) $html .= 'Banque : ' . e($bankName) . '<br>';
            if (!empty($bankRib)) $html .= 'RIB : ' . e($bankRib);
            $html .= '</div>';
        }

        // === Mentions légales ===
        if (!empty($settings['legal_mentions'])) {
            $html .= '<div class="legal-mentions">' . nl2br(e($settings['legal_mentions'])) . '</div>';
        }

        // === Footer ===
        $footerText = $settings['footer_text'] ?? 'Merci de votre confiance.';
        $cabinetFooter = e($cabinet['name'] ?? '');
        if (!empty($cabinet['ice'])) $cabinetFooter .= ' — ICE : ' . e($cabinet['ice']);
        if (!empty($cabinet['rc'])) $cabinetFooter .= ' — RC : ' . e($cabinet['rc']);
        if (!empty($cabinet['if'])) $cabinetFooter .= ' — IF : ' . e($cabinet['if']);

        $html .= '<div class="pdf-footer"><strong>' . e($footerText) . '</strong><br>';
        $html .= $cabinetFooter . '</div>';

        $html .= '</body></html>';

        return $html;
    }

    /**
     * Construit le HTML d'un devis pour mPDF.
     */
    private static function buildQuoteHtml(array $quote, array $items, array $cabinet, array $client, array $settings): string
    {
        $css = self::getCss();

        $cabinetInfo = '<strong>' . e($cabinet['name'] ?? '') . '</strong><br>';
        if (!empty($cabinet['address'])) $cabinetInfo .= e($cabinet['address']) . '<br>';
        if (!empty($cabinet['city'])) $cabinetInfo .= e($cabinet['city']) . '<br>';
        if (!empty($cabinet['phone'])) $cabinetInfo .= 'Tél : ' . e($cabinet['phone']) . '<br>';
        if (!empty($cabinet['email'])) $cabinetInfo .= 'Email : ' . e($cabinet['email']);

        $statusBadge = self::getQuoteStatusBadge($quote['status'] ?? 'brouillon');

        $html = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>' . e('Devis ' . $quote['ref']) . '</title>'
            . '<style>' . $css . '</style></head><body>';

        // En-tête
        $html .= '<table class="hdr-table" width="100%"><tr>';
        $html .= '<td width="55%" valign="top">';
        $html .= '<div class="logo-wrap">{{LOGO_SRC}}</div>';
        $html .= '<div class="cabinet-info">' . $cabinetInfo . '</div>';
        $html .= '</td>';
        $html .= '<td width="45%" valign="top" align="right">';
        $html .= '<div class="doc-title">DEVIS</div>';
        $html .= '<div class="doc-ref">' . e($quote['ref']) . '</div>';
        $html .= '<div>' . $statusBadge . '</div>';
        $html .= '<div class="doc-meta">';
        $html .= '<strong>Date :</strong> ' . formatDate($quote['date_emission']) . '<br>';
        if (!empty($quote['date_validite'])) {
            $html .= '<strong>Validité :</strong> ' . formatDate($quote['date_validite']);
        }
        $html .= '</div>';
        $html .= '</td></tr></table>';

        $html .= '<hr class="hdr-sep">';

        // Client + émetteur
        $html .= '<table class="info-table" width="100%"><tr>';
        $html .= '<td width="49%" valign="top" class="info-box client-box">';
        $html .= '<div class="info-title">Adressé à</div>';
        $html .= '<div class="client-name">' . e($client['name'] ?? '') . '</div>';
        if (!empty($client['address'])) $html .= e($client['address']) . '<br>';
        if (!empty($client['ice'])) $html .= '<strong>ICE :</strong> ' . e($client['ice']);
        $html .= '</td><td width="2%"></td>';
        $html .= '<td width="49%" valign="top" class="info-box emitter-box">';
        $html .= '<div class="info-title">Émetteur</div>';
        if (!empty($cabinet['ice'])) $html .= '<strong>ICE :</strong> ' . e($cabinet['ice']) . '<br>';
        if (!empty($cabinet['rc'])) $html .= '<strong>RC :</strong> ' . e($cabinet['rc']) . '<br>';
        if (!empty($cabinet['if'])) $html .= '<strong>IF :</strong> ' . e($cabinet['if']);
        $html .= '</td></tr></table>';

        // Objet
        if (!empty($quote['object_text'])) {
            $html .= '<div class="object-block"><strong>Objet :</strong> ' . e($quote['object_text']) . '</div>';
        }

        // Lignes
        $hasDiscount = false;
        foreach ($items as $it) {
            if (!empty($it['discount_percent'])) { $hasDiscount = true; break; }
        }

        $html .= '<table class="items-table" width="100%">';
        $html .= '<thead><tr>';
        $html .= '<th width="42%">Description</th>';
        $html .= '<th width="8%" align="center">Qté</th>';
        $html .= '<th width="8%" align="center">Unité</th>';
        $html .= '<th width="12%" align="right">P.U. HT</th>';
        if ($hasDiscount) $html .= '<th width="8%" align="center">Remise</th>';
        $html .= '<th width="7%" align="center">TVA</th>';
        $html .= '<th width="15%" align="right">Total HT</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($items as $item) {
            $html .= '<tr>';
            $html .= '<td>' . nl2br(e($item['description'])) . '</td>';
            $html .= '<td align="center">' . number_format((float)$item['quantity'], 2, ',', ' ') . '</td>';
            $html .= '<td align="center">' . e($item['unit'] ?? 'unité') . '</td>';
            $html .= '<td align="right">' . formatMoney($item['unit_price']) . '</td>';
            if ($hasDiscount) {
                $disc = (float)($item['discount_percent'] ?? 0);
                $html .= '<td align="center">' . ($disc > 0 ? number_format($disc, 1) . '%' : '-') . '</td>';
            }
            $html .= '<td align="center">' . number_format((float)($item['tva_rate'] ?? 20), 0) . '%</td>';
            $html .= '<td align="right">' . formatMoney($item['total_ht_after_discount'] ?? $item['total']) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        // Totaux
        $tvaBreakdown = InvoiceCalculator::computeTvaBreakdown(
            $items,
            (float)($quote['subtotal_ht'] ?? 0),
            (float)($quote['subtotal_ht_after_discount'] ?? $quote['subtotal_ht'] ?? 0)
        );
        $isMultiTva = count($tvaBreakdown) > 1;

        $html .= '<table width="100%" class="totals-wrap"><tr>';
        if ($isMultiTva) {
            $html .= '<td width="50%" valign="top"><div class="tva-breakdown">';
            $html .= '<div class="tva-title">Détail TVA</div><table width="100%">';
            foreach ($tvaBreakdown as $b) {
                $html .= '<tr><td>TVA ' . number_format($b['rate'], 0) . '% sur ' . formatMoney($b['base']) . '</td>';
                $html .= '<td align="right">' . formatMoney($b['amount']) . '</td></tr>';
            }
            $html .= '</table></div></td><td width="50%" valign="top">';
        } else {
            $html .= '<td width="55%"></td><td width="45%" valign="top">';
        }

        $html .= '<table class="totals-table" width="100%">';
        $html .= '<tr><td>Total HT</td><td align="right">' . formatMoney($quote['subtotal_ht'] ?? 0) . '</td></tr>';

        if (!empty($quote['discount_amount']) && (float)$quote['discount_amount'] != 0) {
            $discLabel = ($quote['discount_type'] === 'percent')
                ? 'Remise (' . number_format((float)$quote['discount_value'], 1) . '%)'
                : 'Remise';
            $html .= '<tr class="row-discount"><td>' . $discLabel . '</td>';
            $html .= '<td align="right">− ' . formatMoney(abs((float)$quote['discount_amount'])) . '</td></tr>';
        }

        $html .= '<tr><td>TVA</td><td align="right">' . formatMoney($quote['tva_amount']) . '</td></tr>';
        $html .= '<tr class="row-net"><td>TOTAL TTC</td>';
        $html .= '<td align="right">' . formatMoney($quote['total_ttc']) . '</td></tr>';
        $html .= '</table>';

        $html .= '</td></tr></table>';

        // Montant en lettres
        $showLetters = ($settings['show_amount_in_letters'] ?? '1') === '1';
        if ($showLetters) {
            $lettersFr = MoneyConverter::toFrench((float)$quote['total_ttc'], $quote['currency'] ?? 'MAD');
            $html .= '<div class="amount-letters">';
            $html .= '<strong>Arrêté le présent devis à la somme de :</strong><br>';
            $html .= '« ' . e($lettersFr) . ' »';
            $html .= '</div>';
        }

        if (!empty($quote['notes'])) {
            $html .= '<div class="notes-block"><strong>Notes :</strong><br>' . nl2br(e($quote['notes'])) . '</div>';
        }

        // Mentions devis
        $html .= '<div class="legal-mentions">';
        $html .= '<strong>Conditions :</strong> Ce devis est valable jusqu\'au ' . formatDate($quote['date_validite'] ?? '') . '. ';
        $html .= 'Acceptation : signature et date avec mention « Bon pour accord ».';
        $html .= '</div>';

        // Footer
        $footerText = $settings['footer_text'] ?? 'Merci de votre confiance.';
        $cabinetFooter = e($cabinet['name'] ?? '');
        if (!empty($cabinet['ice'])) $cabinetFooter .= ' — ICE : ' . e($cabinet['ice']);

        $html .= '<div class="pdf-footer"><strong>' . e($footerText) . '</strong><br>';
        $html .= $cabinetFooter . '</div>';

        $html .= '</body></html>';

        return $html;
    }

    // =========================================================================
    // INTERNES — Helpers
    // =========================================================================

    /**
     * Charge l'autoloader vendor/ s'il n'est pas déjà chargé.
     */
    private static function ensureLoaded(): void
    {
        if (class_exists('Mpdf\\Mpdf')) {
            return;
        }

        // Cherche vendor/autoload.php : APP_PATH/.. ou ROOT_PATH/vendor
        $candidates = [];
        if (defined('ROOT_PATH')) {
            $candidates[] = ROOT_PATH . '/vendor/autoload.php';
        }
        if (defined('APP_PATH')) {
            $candidates[] = dirname(APP_PATH) . '/vendor/autoload.php';
        }
        $candidates[] = __DIR__ . '/../../vendor/autoload.php';
        $candidates[] = __DIR__ . '/../../../vendor/autoload.php';

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                require_once $path;
                return;
            }
        }

        throw new \RuntimeException('Library mPDF non installée. Vérifiez que /vendor/autoload.php existe.');
    }

    /**
     * Retourne le chemin temp pour mPDF (writable).
     */
    private static function getTempDir(): string
    {
        $candidates = [];
        if (defined('STORAGE_PATH')) {
            $candidates[] = STORAGE_PATH . '/mpdf';
        }
        $candidates[] = sys_get_temp_dir() . '/cabexpert-mpdf';

        foreach ($candidates as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (is_dir($dir) && is_writable($dir)) {
                return $dir;
            }
        }

        return sys_get_temp_dir();
    }

    /**
     * Retourne le src de l'image logo (data URI base64 si possible, sinon path).
     */
    private static function getCabinetLogoSrc(array $cabinet): string
    {
        if (empty($cabinet['logo'])) {
            return '';
        }

        $logoPath = '';
        if (defined('PUBLIC_PATH')) {
            $logoPath = PUBLIC_PATH . '/uploads/cabinets/' . $cabinet['logo'];
        }

        if (!file_exists($logoPath)) {
            return '';
        }

        // Détection MIME
        $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
        $mime = match($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        $data = base64_encode(file_get_contents($logoPath));
        return '<img src="data:' . $mime . ';base64,' . $data . '" alt="Logo" style="max-height:70px;max-width:200px;">';
    }

    /**
     * Chemin de cache pour un PDF.
     */
    private static function getCachePath(string $type, int $cabinetId, int $docId): ?string
    {
        if (!defined('STORAGE_PATH')) return null;

        $dir = STORAGE_PATH . '/pdf/' . $type . 's/' . $cabinetId;
        return $dir . '/' . $type . '_' . $docId . '.pdf';
    }

    private static function ensureCacheDirExists(string $cachePath): void
    {
        $dir = dirname($cachePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    /**
     * Sert un fichier PDF en cache au navigateur.
     */
    private static function serveCachedFile(string $path, string $ref, string $mode, bool $isQuote): void
    {
        if (!file_exists($path)) {
            throw new \RuntimeException('Cache PDF introuvable.');
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $ref);
        $filename = ($isQuote ? 'devis' : 'facture') . '_' . $safeName . '.pdf';

        $size = filesize($path);
        header('Content-Type: application/pdf');
        header('Content-Length: ' . $size);

        if ($mode === self::MODE_DOWNLOAD) {
            header('Content-Disposition: attachment; filename="' . $filename . '"');
        } else {
            header('Content-Disposition: inline; filename="' . $filename . '"');
        }

        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        readfile($path);
        exit;
    }

    /**
     * Invalide le cache pour une facture/devis.
     * À appeler depuis updateFacture/storePaiement/etc.
     */
    public static function invalidateCache(string $type, int $cabinetId, int $docId): void
    {
        $path = self::getCachePath($type, $cabinetId, $docId);
        if ($path && file_exists($path)) {
            @unlink($path);
        }
    }

    // =========================================================================
    // CSS
    // =========================================================================

    private static function getCss(): string
    {
        return <<<CSS
* { box-sizing: border-box; }
body { font-family: dejavusanscondensed, sans-serif; font-size: 10pt; color: #2c3e50; line-height: 1.5; }

table { border-collapse: collapse; }

.hdr-table { margin-bottom: 5px; }
.logo-wrap { margin-bottom: 8px; }
.cabinet-info { font-size: 9pt; color: #555; line-height: 1.5; }
.cabinet-info strong { color: #0f1e36; font-size: 11pt; }

.doc-title { color: #0f1e36; font-size: 22pt; font-weight: bold; letter-spacing: 1px; margin: 0; line-height: 1; }
.doc-ref { font-size: 14pt; font-weight: bold; color: #c9a84c; margin: 4px 0; }
.doc-meta { font-size: 9pt; color: #555; line-height: 1.6; margin-top: 8px; }
.doc-meta strong { color: #0f1e36; }

.hdr-sep { border: 0; border-top: 3px solid #0f1e36; margin: 5px 0 20px; }

.info-table { margin-bottom: 18px; }
.info-box { background-color: #f7f8fa; border: 1px solid #e1e4e8; padding: 12px 14px; font-size: 9pt; line-height: 1.6; }
.info-title { color: #0f1e36; font-size: 9pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #d8dde2; padding-bottom: 5px; margin-bottom: 6px; }
.client-name { font-size: 11pt; font-weight: bold; color: #0f1e36; margin-bottom: 3px; }

.object-block { padding: 10px 14px; background-color: #fff8e1; border-left: 4px solid #c9a84c; font-size: 10pt; margin-bottom: 12px; }
.object-block strong { color: #0f1e36; }

.items-table { margin-bottom: 12px; }
.items-table th { background-color: #0f1e36; color: white; padding: 9px 8px; text-align: left; font-size: 9pt; font-weight: bold; }
.items-table td { padding: 8px; border-bottom: 1px solid #ecf0f1; font-size: 9pt; }
.items-table tr.even td { background-color: #fbfbfd; }

.totals-wrap { margin: 10px 0; }
.tva-breakdown { background-color: #f7f8fa; padding: 12px; font-size: 8.5pt; }
.tva-title { color: #0f1e36; font-size: 9pt; font-weight: bold; text-transform: uppercase; margin-bottom: 6px; }
.tva-breakdown td { padding: 3px 6px; border-bottom: 1px dashed #d8dde2; }

.totals-table td { padding: 7px 10px; font-size: 10pt; }
.totals-table tr td:first-child { color: #555; }
.totals-table tr td:last-child { font-weight: bold; color: #0f1e36; }
.totals-table .row-discount td { color: #c0392b; }
.totals-table .row-ras td { color: #c0392b; }
.totals-table .row-stamp td { color: #856404; }
.totals-table .row-ttc td { background-color: #f7f8fa; border-top: 1px solid #d8dde2; border-bottom: 1px solid #d8dde2; }
.totals-table .row-net td { background-color: #0f1e36; color: white; font-size: 12pt; font-weight: bold; padding: 10px; }
.totals-table .row-net td:last-child { color: #c9a84c; font-size: 14pt; }

.amount-letters { background-color: #f7f8fa; border-left: 4px solid #0f1e36; padding: 10px 14px; margin: 18px 0; font-style: italic; font-size: 9.5pt; color: #555; }
.amount-letters strong { color: #0f1e36; font-style: normal; }
.amount-letters-ar { font-family: xbriyaz, sans-serif; direction: rtl; text-align: right; font-size: 11pt; color: #555; margin-top: 6px; padding-top: 6px; border-top: 1px dashed #ddd; }

.notes-block { margin: 15px 0; padding: 10px 14px; background-color: #fffbe6; border-left: 4px solid #c9a84c; font-size: 9pt; }
.notes-block strong { color: #0f1e36; }

.payment-info { padding: 10px 14px; background-color: #e8f4fd; border-left: 4px solid #4b93eb; font-size: 9pt; margin: 15px 0; }
.payment-info strong { color: #0f1e36; }

.legal-mentions { font-size: 8pt; color: #777; margin: 15px 0; padding: 8px 12px; background-color: #fafafa; border: 1px dashed #ddd; }

.pdf-footer { margin-top: 25px; padding-top: 12px; border-top: 1px solid #ddd; font-size: 8pt; color: #888; text-align: center; line-height: 1.6; }
.pdf-footer strong { color: #0f1e36; }

.badge { display: inline-block; padding: 3px 9px; font-size: 8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
.badge-draft { background-color: #f0f0f0; color: #666; }
.badge-sent { background-color: #fff8e1; color: #8a6d3b; }
.badge-paid { background-color: #d4edda; color: #155724; }
.badge-partial { background-color: #cce5ff; color: #004085; }
.badge-unpaid { background-color: #f8d7da; color: #721c24; }
.badge-cancelled { background-color: #f0f0f0; color: #999; }
.badge-credit { background-color: #fce4ec; color: #b71c5e; }
CSS;
    }

    private static function getStatusBadge(string $status, bool $isAvoir = false): string
    {
        if ($isAvoir) {
            return '<span class="badge badge-credit">AVOIR</span>';
        }
        $map = [
            'brouillon' => ['Brouillon', 'badge-draft'],
            'envoyee'   => ['Envoyée', 'badge-sent'],
            'payee'     => ['Payée', 'badge-paid'],
            'partielle' => ['Partielle', 'badge-partial'],
            'impayee'   => ['Impayée', 'badge-unpaid'],
            'annulee'   => ['Annulée', 'badge-cancelled'],
        ];
        $info = $map[$status] ?? [$status, 'badge-draft'];
        return '<span class="badge ' . $info[1] . '">' . $info[0] . '</span>';
    }

    private static function getQuoteStatusBadge(string $status): string
    {
        $map = [
            'brouillon' => ['Brouillon', 'badge-draft'],
            'envoye'    => ['Envoyé', 'badge-sent'],
            'accepte'   => ['Accepté', 'badge-paid'],
            'refuse'    => ['Refusé', 'badge-unpaid'],
            'expire'    => ['Expiré', 'badge-cancelled'],
        ];
        $info = $map[$status] ?? [$status, 'badge-draft'];
        return '<span class="badge ' . $info[1] . '">' . $info[0] . '</span>';
    }
}
