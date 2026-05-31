<?php
/**
 * CabExpert — Générateur PDF v2 (HTML print, mPDF-ready)
 *
 * Génère factures, avoirs et devis avec :
 *   - Logo cabinet
 *   - Mentions légales Maroc (ICE, RC, IF, Patente, CNSS)
 *   - Multi-TVA avec tableau récapitulatif
 *   - Remise globale et par ligne
 *   - Retenue à la source (RAS)
 *   - Timbre fiscal
 *   - Montant en lettres
 *   - Pied de page RIB / coordonnées bancaires
 *   - Numéro de page
 */
class PDF
{
    private string $html = '';
    private string $title = '';

    public function __construct(string $title = 'Document')
    {
        $this->title = $title;
    }

    public function setContent(string $html): void
    {
        $this->html = $html;
    }

    public function render(): string
    {
        return '<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>' . e($this->title) . '</title>
<style>
@page { margin: 12mm; size: A4; }
* { box-sizing: border-box; }
body { font-family: "Helvetica Neue", Arial, sans-serif; font-size: 10pt; color: #2c3e50; line-height: 1.5; margin: 0; padding: 0; }

.pdf-header { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 18px; border-bottom: 3px solid #0f1e36; margin-bottom: 25px; }
.pdf-header .left { flex: 1; }
.pdf-header .left .logo img { max-height: 70px; max-width: 200px; }
.pdf-header .left .cabinet-info { margin-top: 8px; font-size: 9pt; color: #555; line-height: 1.5; }
.pdf-header .left .cabinet-info strong { color: #0f1e36; font-size: 11pt; }
.pdf-header .right { text-align: right; }
.pdf-header h1 { color: #0f1e36; font-size: 22pt; margin: 0 0 6px; letter-spacing: 1px; }
.pdf-header .doc-ref { font-size: 14pt; font-weight: bold; color: #c9a84c; margin: 0 0 8px; }
.pdf-header .doc-meta { font-size: 9pt; color: #555; line-height: 1.6; }
.pdf-header .doc-meta strong { color: #0f1e36; }

.client-block { display: flex; justify-content: space-between; margin: 15px 0 25px; gap: 20px; }
.client-box, .info-box { background: #f7f8fa; border: 1px solid #e1e4e8; border-radius: 6px; padding: 12px 16px; flex: 1; }
.client-box h3, .info-box h3 { margin: 0 0 8px; color: #0f1e36; font-size: 10pt; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #d8dde2; padding-bottom: 5px; }
.client-box .name { font-size: 11pt; font-weight: bold; color: #0f1e36; margin-bottom: 3px; }
.client-box, .info-box { font-size: 9pt; line-height: 1.6; }

.object-block { margin-bottom: 18px; padding: 10px 14px; background: #fff8e1; border-left: 4px solid #c9a84c; font-size: 10pt; }
.object-block strong { color: #0f1e36; }

table.items { width: 100%; border-collapse: collapse; margin: 0 0 12px; }
table.items th { background: #0f1e36; color: white; padding: 9px 8px; text-align: left; font-size: 9pt; font-weight: 600; }
table.items td { padding: 8px; border-bottom: 1px solid #ecf0f1; font-size: 9pt; vertical-align: top; }
table.items tr:nth-child(even) td { background: #fbfbfd; }
table.items .text-right { text-align: right; }
table.items .text-center { text-align: center; }
table.items .desc { font-weight: 500; color: #2c3e50; }

.totals-section { display: flex; justify-content: space-between; margin: 15px 0; gap: 20px; }
.tva-breakdown { flex: 1; background: #f7f8fa; border-radius: 6px; padding: 12px; font-size: 8.5pt; }
.tva-breakdown h4 { margin: 0 0 6px; color: #0f1e36; font-size: 9pt; text-transform: uppercase; }
.tva-breakdown table { width: 100%; }
.tva-breakdown td { padding: 3px 6px; border-bottom: 1px dashed #d8dde2; }

.totals-table { width: 280px; border-collapse: collapse; }
.totals-table td { padding: 7px 10px; font-size: 10pt; }
.totals-table tr td:first-child { color: #555; }
.totals-table tr td:last-child { text-align: right; font-weight: 600; color: #0f1e36; }
.totals-table .row-discount td { color: #c0392b; }
.totals-table .row-ras td { color: #c0392b; }
.totals-table .row-stamp td { color: #856404; }
.totals-table .row-ttc td { background: #f7f8fa; border-top: 1px solid #d8dde2; border-bottom: 1px solid #d8dde2; }
.totals-table .row-net td { background: #0f1e36; color: white !important; font-size: 12pt; font-weight: bold; padding: 10px; }
.totals-table .row-net td:last-child { color: #c9a84c !important; font-size: 14pt; }

.amount-letters { background: #f7f8fa; border-left: 4px solid #0f1e36; padding: 10px 14px; margin: 18px 0; font-style: italic; font-size: 9.5pt; color: #555; }
.amount-letters strong { color: #0f1e36; font-style: normal; }

.notes-block { margin: 18px 0; padding: 10px 14px; background: #fffbe6; border-left: 4px solid #c9a84c; font-size: 9pt; }
.notes-block strong { color: #0f1e36; }

.legal-mentions { font-size: 8pt; color: #777; margin: 15px 0; padding: 8px 12px; background: #fafafa; border: 1px dashed #ddd; border-radius: 4px; }

.payment-info { display: flex; gap: 20px; margin: 18px 0; }
.payment-info > div { flex: 1; padding: 10px 14px; background: #e8f4fd; border-left: 4px solid #4b93eb; font-size: 9pt; }
.payment-info strong { color: #0f1e36; }

.pdf-footer { margin-top: 25px; padding-top: 12px; border-top: 1px solid #ddd; font-size: 8pt; color: #888; text-align: center; line-height: 1.6; }
.pdf-footer strong { color: #0f1e36; }

.no-print { padding: 12px; background: #0f1e36; color: white; text-align: center; }
.no-print button { background: #c9a84c; color: #0f1e36; border: none; padding: 10px 24px; font-weight: bold; cursor: pointer; border-radius: 4px; margin-right: 8px; font-size: 10pt; }
.no-print .btn-out { background: transparent; color: white; border: 1px solid white; }

@media print { .no-print { display: none; } }

.badge { display: inline-block; padding: 3px 9px; font-size: 8pt; border-radius: 4px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.badge-draft { background: #f0f0f0; color: #666; }
.badge-sent { background: #fff8e1; color: #8a6d3b; }
.badge-paid { background: #d4edda; color: #155724; }
.badge-partial { background: #cce5ff; color: #004085; }
.badge-unpaid { background: #f8d7da; color: #721c24; }
.badge-cancelled { background: #f0f0f0; color: #999; text-decoration: line-through; }
.badge-credit { background: #fce4ec; color: #b71c5e; }
</style>
</head>
<body>
<div class="no-print">
<button onclick="window.print()">🖨️ Imprimer / Enregistrer en PDF</button>
<button class="btn-out" onclick="window.close()">Fermer</button>
</div>
' . $this->html . '
</body></html>';
    }

    public function output(): void
    {
        echo $this->render();
        exit;
    }

    /**
     * Génère le PDF d'une facture (ou avoir).
     */
    public static function invoice(array $invoice, array $items, array $cabinet, array $client, array $settings = []): string
    {
        $isAvoir = ($invoice['type'] ?? 'facture') === 'avoir';
        $docTitle = $isAvoir ? 'AVOIR' : 'FACTURE';
        $pdf = new self($docTitle . ' ' . $invoice['ref']);

        // -- Header
        $logoHtml = '';
        if (!empty($cabinet['logo']) && file_exists(PUBLIC_PATH . '/uploads/cabinets/' . $cabinet['logo'])) {
            $logoUrl = '/uploads/cabinets/' . $cabinet['logo'];
            $logoHtml = '<div class="logo"><img src="' . e($logoUrl) . '" alt="Logo"></div>';
        }

        $cabinetInfo = '<strong>' . e($cabinet['name']) . '</strong><br>';
        if (!empty($cabinet['address'])) $cabinetInfo .= e($cabinet['address']) . '<br>';
        if (!empty($cabinet['city'])) $cabinetInfo .= e($cabinet['city']) . '<br>';
        if (!empty($cabinet['phone'])) $cabinetInfo .= 'Tél : ' . e($cabinet['phone']) . '<br>';
        if (!empty($cabinet['email'])) $cabinetInfo .= 'Email : ' . e($cabinet['email']);

        $statusBadge = self::getStatusBadge($invoice['status'] ?? 'brouillon', $isAvoir);

        $html = '<div class="pdf-header">
            <div class="left">' . $logoHtml . '
                <div class="cabinet-info">' . $cabinetInfo . '</div>
            </div>
            <div class="right">
                <h1>' . $docTitle . '</h1>
                <div class="doc-ref">' . e($invoice['ref']) . '</div>
                <div>' . $statusBadge . '</div>
                <div class="doc-meta" style="margin-top:10px;">
                    <strong>Date :</strong> ' . formatDate($invoice['date_emission']) . '<br>';
        if (!empty($invoice['date_echeance'])) {
            $html .= '<strong>Échéance :</strong> ' . formatDate($invoice['date_echeance']) . '<br>';
        }
        if ($isAvoir && !empty($invoice['credit_of_invoice_id'])) {
            $html .= '<strong style="color:#c0392b;">Avoir sur facture :</strong> Voir notes<br>';
        }
        $html .= '</div></div></div>';

        // -- Client
        $clientInfo = '<div class="name">' . e($client['name']) . '</div>';
        if (!empty($client['address'])) $clientInfo .= e($client['address']) . '<br>';
        if (!empty($client['ice'])) $clientInfo .= '<strong>ICE :</strong> ' . e($client['ice']) . '<br>';
        if (!empty($client['rc'])) $clientInfo .= '<strong>RC :</strong> ' . e($client['rc']) . '<br>';
        if (!empty($client['if'])) $clientInfo .= '<strong>IF :</strong> ' . e($client['if']) . '<br>';

        $cabinetLegal = '';
        if (!empty($cabinet['ice'])) $cabinetLegal .= '<strong>ICE :</strong> ' . e($cabinet['ice']) . '<br>';
        if (!empty($cabinet['rc'])) $cabinetLegal .= '<strong>RC :</strong> ' . e($cabinet['rc']) . '<br>';
        if (!empty($cabinet['if'])) $cabinetLegal .= '<strong>IF :</strong> ' . e($cabinet['if']) . '<br>';
        if (!empty($cabinet['patente'])) $cabinetLegal .= '<strong>Patente :</strong> ' . e($cabinet['patente']) . '<br>';
        if (!empty($cabinet['cnss'])) $cabinetLegal .= '<strong>CNSS :</strong> ' . e($cabinet['cnss']) . '<br>';

        $html .= '<div class="client-block">
            <div class="client-box">
                <h3>Facturé à</h3>
                ' . $clientInfo . '
            </div>
            <div class="info-box">
                <h3>Émetteur</h3>
                ' . $cabinetLegal . '
            </div>
        </div>';

        // -- Object
        if (!empty($invoice['object_text'])) {
            $html .= '<div class="object-block"><strong>Objet :</strong> ' . e($invoice['object_text']) . '</div>';
        }

        // -- Items table
        $hasDiscount = false;
        foreach ($items as $it) {
            if (!empty($it['discount_percent'])) { $hasDiscount = true; break; }
        }

        $html .= '<table class="items"><thead><tr>
            <th style="width:42%;">Description</th>
            <th class="text-center" style="width:8%;">Qté</th>
            <th class="text-center" style="width:8%;">Unité</th>
            <th class="text-right" style="width:12%;">P.U. HT</th>';
        if ($hasDiscount) {
            $html .= '<th class="text-center" style="width:8%;">Remise</th>';
        }
        $html .= '<th class="text-center" style="width:7%;">TVA</th>
            <th class="text-right" style="width:15%;">Total HT</th>
        </tr></thead><tbody>';

        foreach ($items as $item) {
            $html .= '<tr>
                <td class="desc">' . nl2br(e($item['description'])) . '</td>
                <td class="text-center">' . number_format((float)$item['quantity'], 2, ',', ' ') . '</td>
                <td class="text-center">' . e($item['unit'] ?? 'unité') . '</td>
                <td class="text-right">' . formatMoney($item['unit_price']) . '</td>';
            if ($hasDiscount) {
                $html .= '<td class="text-center">' . (((float)($item['discount_percent'] ?? 0)) > 0 ? number_format((float)$item['discount_percent'], 1) . '%' : '-') . '</td>';
            }
            $html .= '<td class="text-center">' . number_format((float)($item['tva_rate'] ?? 20), 0) . '%</td>
                <td class="text-right">' . formatMoney($item['total_ht_after_discount'] ?? $item['total']) . '</td>
            </tr>';
        }
        $html .= '</tbody></table>';

        // -- TVA breakdown + Totals
        $tvaBreakdown = InvoiceCalculator::computeTvaBreakdown(
            $items,
            (float)($invoice['subtotal_ht'] ?? 0),
            (float)($invoice['subtotal_ht_after_discount'] ?? $invoice['subtotal_ht'] ?? 0)
        );
        $isMultiTva = count($tvaBreakdown) > 1;

        $html .= '<div class="totals-section">';

        // Détail TVA si multi-taux
        if ($isMultiTva) {
            $html .= '<div class="tva-breakdown">
                <h4>Détail TVA</h4>
                <table>';
            foreach ($tvaBreakdown as $b) {
                $html .= '<tr>
                    <td>TVA ' . number_format($b['rate'], 0) . '% sur ' . formatMoney($b['base']) . '</td>
                    <td class="text-right">' . formatMoney($b['amount']) . '</td>
                </tr>';
            }
            $html .= '</table></div>';
        } else {
            $html .= '<div></div>';
        }

        // Totaux
        $html .= '<table class="totals-table">';
        $html .= '<tr><td>Total HT</td><td>' . formatMoney($invoice['subtotal_ht'] ?? 0) . '</td></tr>';

        if (!empty($invoice['discount_amount']) && (float)$invoice['discount_amount'] != 0) {
            $discLabel = ($invoice['discount_type'] === 'percent')
                ? 'Remise (' . number_format((float)$invoice['discount_value'], 1) . '%)'
                : 'Remise';
            $html .= '<tr class="row-discount"><td>' . $discLabel . '</td><td>− ' . formatMoney(abs((float)$invoice['discount_amount'])) . '</td></tr>';
            $html .= '<tr><td>HT après remise</td><td>' . formatMoney($invoice['subtotal_ht_after_discount']) . '</td></tr>';
        }

        if (!$isMultiTva) {
            $html .= '<tr><td>TVA (' . number_format((float)$invoice['tva_rate'], 0) . '%)</td><td>' . formatMoney($invoice['tva_amount']) . '</td></tr>';
        } else {
            $html .= '<tr><td>TVA totale</td><td>' . formatMoney($invoice['tva_amount']) . '</td></tr>';
        }

        $html .= '<tr class="row-ttc"><td><strong>Total TTC</strong></td><td><strong>' . formatMoney($invoice['total_ttc']) . '</strong></td></tr>';

        if (!empty($invoice['ras_amount']) && (float)$invoice['ras_amount'] > 0) {
            $html .= '<tr class="row-ras"><td>Retenue à la source (' . number_format((float)$invoice['ras_rate'], 1) . '%)</td><td>− ' . formatMoney($invoice['ras_amount']) . '</td></tr>';
        }

        if (!empty($invoice['stamp_amount']) && (float)$invoice['stamp_amount'] > 0) {
            $html .= '<tr class="row-stamp"><td>Timbre fiscal</td><td>+ ' . formatMoney($invoice['stamp_amount']) . '</td></tr>';
        }

        $html .= '<tr class="row-net"><td>NET À PAYER</td><td>' . formatMoney($invoice['total_net']) . '</td></tr>';
        $html .= '</table></div>';

        // -- Montant en lettres
        $showLetters = ($settings['show_amount_in_letters'] ?? '1') === '1';
        if ($showLetters) {
            $letters = MoneyConverter::toFrench(
                (float)$invoice['total_net'],
                $invoice['currency'] ?? 'MAD'
            );
            $html .= '<div class="amount-letters">
                <strong>Arrêté la présente ' . ($isAvoir ? 'note de crédit' : 'facture') . ' à la somme de :</strong><br>
                « ' . e($letters) . ' »
            </div>';
        }

        // -- Notes
        if (!empty($invoice['notes'])) {
            $html .= '<div class="notes-block"><strong>Notes :</strong><br>' . nl2br(e($invoice['notes'])) . '</div>';
        }

        // -- Coordonnées bancaires
        $bankName = $settings['bank_name'] ?? '';
        $bankRib = $settings['bank_rib'] ?? '';
        if (!empty($bankRib) || !empty($bankName)) {
            $html .= '<div class="payment-info">
                <div>
                    <strong>Coordonnées bancaires</strong><br>';
            if (!empty($bankName)) $html .= 'Banque : ' . e($bankName) . '<br>';
            if (!empty($bankRib)) $html .= 'RIB : ' . e($bankRib);
            $html .= '</div></div>';
        }

        // -- Mentions légales
        if (!empty($settings['legal_mentions'])) {
            $html .= '<div class="legal-mentions">' . nl2br(e($settings['legal_mentions'])) . '</div>';
        }

        // -- Footer
        $footerText = $settings['footer_text'] ?? 'Merci de votre confiance.';
        $cabinetFooter = e($cabinet['name']);
        if (!empty($cabinet['ice'])) $cabinetFooter .= ' — ICE : ' . e($cabinet['ice']);
        if (!empty($cabinet['rc'])) $cabinetFooter .= ' — RC : ' . e($cabinet['rc']);
        if (!empty($cabinet['if'])) $cabinetFooter .= ' — IF : ' . e($cabinet['if']);

        $html .= '<div class="pdf-footer">
            <strong>' . e($footerText) . '</strong><br>
            ' . $cabinetFooter . '
        </div>';

        $pdf->setContent($html);
        return $pdf->render();
    }

    /**
     * Génère le PDF d'un devis.
     */
    public static function quote(array $quote, array $items, array $cabinet, array $client, array $settings = []): string
    {
        $pdf = new self('Devis ' . $quote['ref']);

        $logoHtml = '';
        if (!empty($cabinet['logo']) && file_exists(PUBLIC_PATH . '/uploads/cabinets/' . $cabinet['logo'])) {
            $logoUrl = '/uploads/cabinets/' . $cabinet['logo'];
            $logoHtml = '<div class="logo"><img src="' . e($logoUrl) . '" alt="Logo"></div>';
        }

        $cabinetInfo = '<strong>' . e($cabinet['name']) . '</strong><br>';
        if (!empty($cabinet['address'])) $cabinetInfo .= e($cabinet['address']) . '<br>';
        if (!empty($cabinet['city'])) $cabinetInfo .= e($cabinet['city']) . '<br>';
        if (!empty($cabinet['phone'])) $cabinetInfo .= 'Tél : ' . e($cabinet['phone']) . '<br>';
        if (!empty($cabinet['email'])) $cabinetInfo .= 'Email : ' . e($cabinet['email']);

        $statusBadge = self::getQuoteStatusBadge($quote['status'] ?? 'brouillon');

        $html = '<div class="pdf-header">
            <div class="left">' . $logoHtml . '
                <div class="cabinet-info">' . $cabinetInfo . '</div>
            </div>
            <div class="right">
                <h1>DEVIS</h1>
                <div class="doc-ref">' . e($quote['ref']) . '</div>
                <div>' . $statusBadge . '</div>
                <div class="doc-meta" style="margin-top:10px;">
                    <strong>Date :</strong> ' . formatDate($quote['date_emission']) . '<br>';
        if (!empty($quote['date_validite'])) {
            $html .= '<strong>Validité :</strong> ' . formatDate($quote['date_validite']) . '<br>';
        }
        $html .= '</div></div></div>';

        // Client
        $clientInfo = '<div class="name">' . e($client['name']) . '</div>';
        if (!empty($client['address'])) $clientInfo .= e($client['address']) . '<br>';
        if (!empty($client['ice'])) $clientInfo .= '<strong>ICE :</strong> ' . e($client['ice']);

        $cabinetLegal = '';
        if (!empty($cabinet['ice'])) $cabinetLegal .= '<strong>ICE :</strong> ' . e($cabinet['ice']) . '<br>';
        if (!empty($cabinet['rc'])) $cabinetLegal .= '<strong>RC :</strong> ' . e($cabinet['rc']) . '<br>';
        if (!empty($cabinet['if'])) $cabinetLegal .= '<strong>IF :</strong> ' . e($cabinet['if']);

        $html .= '<div class="client-block">
            <div class="client-box">
                <h3>Adressé à</h3>
                ' . $clientInfo . '
            </div>
            <div class="info-box">
                <h3>Émetteur</h3>
                ' . $cabinetLegal . '
            </div>
        </div>';

        if (!empty($quote['object_text'])) {
            $html .= '<div class="object-block"><strong>Objet :</strong> ' . e($quote['object_text']) . '</div>';
        }

        // Items
        $hasDiscount = false;
        foreach ($items as $it) {
            if (!empty($it['discount_percent'])) { $hasDiscount = true; break; }
        }

        $html .= '<table class="items"><thead><tr>
            <th style="width:42%;">Description</th>
            <th class="text-center" style="width:8%;">Qté</th>
            <th class="text-center" style="width:8%;">Unité</th>
            <th class="text-right" style="width:12%;">P.U. HT</th>';
        if ($hasDiscount) {
            $html .= '<th class="text-center" style="width:8%;">Remise</th>';
        }
        $html .= '<th class="text-center" style="width:7%;">TVA</th>
            <th class="text-right" style="width:15%;">Total HT</th>
        </tr></thead><tbody>';

        foreach ($items as $item) {
            $html .= '<tr>
                <td class="desc">' . nl2br(e($item['description'])) . '</td>
                <td class="text-center">' . number_format((float)$item['quantity'], 2, ',', ' ') . '</td>
                <td class="text-center">' . e($item['unit'] ?? 'unité') . '</td>
                <td class="text-right">' . formatMoney($item['unit_price']) . '</td>';
            if ($hasDiscount) {
                $html .= '<td class="text-center">' . (((float)($item['discount_percent'] ?? 0)) > 0 ? number_format((float)$item['discount_percent'], 1) . '%' : '-') . '</td>';
            }
            $html .= '<td class="text-center">' . number_format((float)($item['tva_rate'] ?? 20), 0) . '%</td>
                <td class="text-right">' . formatMoney($item['total_ht_after_discount'] ?? $item['total']) . '</td>
            </tr>';
        }
        $html .= '</tbody></table>';

        $tvaBreakdown = InvoiceCalculator::computeTvaBreakdown(
            $items,
            (float)($quote['subtotal_ht'] ?? 0),
            (float)($quote['subtotal_ht_after_discount'] ?? $quote['subtotal_ht'] ?? 0)
        );
        $isMultiTva = count($tvaBreakdown) > 1;

        $html .= '<div class="totals-section">';
        if ($isMultiTva) {
            $html .= '<div class="tva-breakdown"><h4>Détail TVA</h4><table>';
            foreach ($tvaBreakdown as $b) {
                $html .= '<tr><td>TVA ' . number_format($b['rate'], 0) . '% sur ' . formatMoney($b['base']) . '</td><td class="text-right">' . formatMoney($b['amount']) . '</td></tr>';
            }
            $html .= '</table></div>';
        } else {
            $html .= '<div></div>';
        }

        $html .= '<table class="totals-table">';
        $html .= '<tr><td>Total HT</td><td>' . formatMoney($quote['subtotal_ht'] ?? 0) . '</td></tr>';

        if (!empty($quote['discount_amount']) && (float)$quote['discount_amount'] != 0) {
            $discLabel = ($quote['discount_type'] === 'percent')
                ? 'Remise (' . number_format((float)$quote['discount_value'], 1) . '%)'
                : 'Remise';
            $html .= '<tr class="row-discount"><td>' . $discLabel . '</td><td>− ' . formatMoney(abs((float)$quote['discount_amount'])) . '</td></tr>';
        }

        $html .= '<tr><td>TVA</td><td>' . formatMoney($quote['tva_amount']) . '</td></tr>';
        $html .= '<tr class="row-net"><td>TOTAL TTC</td><td>' . formatMoney($quote['total_ttc']) . '</td></tr>';
        $html .= '</table></div>';

        // Montant en lettres
        $showLetters = ($settings['show_amount_in_letters'] ?? '1') === '1';
        if ($showLetters) {
            $letters = MoneyConverter::toFrench((float)$quote['total_ttc'], $quote['currency'] ?? 'MAD');
            $html .= '<div class="amount-letters">
                <strong>Arrêté le présent devis à la somme de :</strong><br>
                « ' . e($letters) . ' »
            </div>';
        }

        if (!empty($quote['notes'])) {
            $html .= '<div class="notes-block"><strong>Notes :</strong><br>' . nl2br(e($quote['notes'])) . '</div>';
        }

        $html .= '<div class="legal-mentions" style="margin-top:25px;">
            <strong>Conditions :</strong> Ce devis est valable jusqu\'au ' . formatDate($quote['date_validite'] ?? '') . '.
            Acceptation : signature et date avec mention « Bon pour accord ».
        </div>';

        $footerText = $settings['footer_text'] ?? 'Merci de votre confiance.';
        $cabinetFooter = e($cabinet['name']);
        if (!empty($cabinet['ice'])) $cabinetFooter .= ' — ICE : ' . e($cabinet['ice']);

        $html .= '<div class="pdf-footer"><strong>' . e($footerText) . '</strong><br>' . $cabinetFooter . '</div>';

        $pdf->setContent($html);
        return $pdf->render();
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
