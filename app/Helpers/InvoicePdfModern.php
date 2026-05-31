<?php
/**
 * CabExpert — InvoicePdfModern
 *
 * Template alternatif pour les factures PDF avec un design moderne.
 * Style minimaliste, gradient navy/or, sections claires.
 *
 * Usage :
 *   InvoicePdfModern::generate($invoice, $items, $cabinet, $client, $settings, $mode);
 *
 * S'utilise comme alternative à PDFGenerator::invoice() sans casser l'existant.
 */
class InvoicePdfModern
{
    public const MODE_DOWNLOAD = 'D';
    public const MODE_INLINE   = 'I';
    public const MODE_FILE     = 'F';

    /**
     * Génère le PDF moderne d'une facture.
     */
    public static function generate(
        array $invoice,
        array $items,
        array $cabinet,
        array $client,
        array $settings = [],
        string $mode = self::MODE_DOWNLOAD,
        ?string $filename = null
    ): void {
        // Charger mPDF
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (is_file($autoload)) require_once $autoload;

        if (!class_exists('\\Mpdf\\Mpdf')) {
            // Fallback : afficher en HTML si mPDF indisponible
            header('Content-Type: text/html; charset=utf-8');
            echo self::buildHtml($invoice, $items, $cabinet, $client, $settings);
            exit;
        }

        $isAvoir = ($invoice['type'] ?? 'facture') === 'avoir';
        $docName = $isAvoir ? 'AVOIR' : 'FACTURE';
        $title = $docName . ' ' . $invoice['ref'];

        if (!$filename) {
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $invoice['ref']);
            $filename = strtolower($docName) . '_' . $safeName . '_modern.pdf';
        }

        $html = self::buildHtml($invoice, $items, $cabinet, $client, $settings);

        $mpdf = new \Mpdf\Mpdf([
            'mode'              => 'utf-8',
            'format'            => 'A4',
            'default_font'      => 'dejavusans',
            'tempDir'           => sys_get_temp_dir(),
            'margin_left'       => 12,
            'margin_right'      => 12,
            'margin_top'        => 14,
            'margin_bottom'     => 16,
            'margin_header'     => 0,
            'margin_footer'     => 8,
        ]);

        $mpdf->SetTitle($title);
        $mpdf->SetAuthor($cabinet['name'] ?? 'CabExpert');
        $mpdf->SetCreator('CabExpert');

        // Filigrane si brouillon
        if (($invoice['status'] ?? '') === 'brouillon' || ($invoice['status'] ?? '') === 'draft') {
            $mpdf->SetWatermarkText('BROUILLON', 0.1);
            $mpdf->showWatermarkText = true;
        }

        $mpdf->WriteHTML($html);
        $mpdf->Output($filename, $mode);
    }

    /**
     * Construit le HTML du PDF.
     */
    private static function buildHtml(array $invoice, array $items, array $cabinet, array $client, array $settings): string
    {
        $isAvoir = ($invoice['type'] ?? 'facture') === 'avoir';
        $docName = $isAvoir ? 'AVOIR' : 'FACTURE';

        // Helpers locaux
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $money = fn($v) => number_format((float)$v, 2, ',', ' ');
        $date = function($d) {
            if (empty($d)) return '—';
            $ts = is_numeric($d) ? (int)$d : strtotime($d);
            return $ts ? date('d/m/Y', $ts) : '—';
        };

        // Calculs totaux
        $totalHT = 0;
        $totalTVA = 0;
        $totalTTC = 0;
        $tvaBreakdown = []; // par taux
        foreach ($items as $item) {
            $totalHT += (float)($item['total_ht_after_discount'] ?? $item['total'] ?? 0);
            $totalTVA += (float)($item['tva_amount'] ?? 0);
            $totalTTC += (float)($item['total_ttc'] ?? 0);
            $rate = (float)($item['tva_rate'] ?? 0);
            $key = number_format($rate, 0, '', '');
            if (!isset($tvaBreakdown[$key])) {
                $tvaBreakdown[$key] = ['rate' => $rate, 'base' => 0, 'amount' => 0];
            }
            $tvaBreakdown[$key]['base'] += (float)($item['total_ht_after_discount'] ?? $item['total'] ?? 0);
            $tvaBreakdown[$key]['amount'] += (float)($item['tva_amount'] ?? 0);
        }

        // Adresses
        $cabinetAddr = trim(($cabinet['address'] ?? '') . "\n" . ($cabinet['city'] ?? ''));
        $clientAddr  = trim(($client['address'] ?? '') . "\n" . ($client['city'] ?? ''));

        // Footer settings
        $footerText = $settings['invoice_footer'] ?? '';
        $bankInfo = $settings['bank_info'] ?? '';
        $iban = $settings['iban'] ?? '';
        $rib = $settings['rib'] ?? '';
        $cgv = $settings['cgv'] ?? 'Pénalités de retard : 3 fois le taux d\'intérêt légal. Pas d\'escompte pour règlement anticipé. TVA non récupérable selon article 106 du CGI.';

        // Couleurs (utilisable via settings)
        $colorPrimary = $settings['pdf_color_primary'] ?? '#1c4a8a';
        $colorAccent  = $settings['pdf_color_accent'] ?? '#c9a84c';

        // Logo cabinet
        $logoUrl = $cabinet['logo'] ?? '';
        $logoTag = '';
        if ($logoUrl) {
            // Préfixer si chemin relatif
            if (!str_starts_with($logoUrl, 'http') && !str_starts_with($logoUrl, '/')) {
                $logoUrl = '/' . $logoUrl;
            }
            $logoTag = '<img src="' . $h($logoUrl) . '" style="max-height:70px; max-width:200px;" alt="Logo">';
        }

        return <<<HTML
<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<style>
@page { margin: 14mm 12mm 16mm 12mm; }
body {
    font-family: 'dejavusans', sans-serif;
    font-size: 9pt;
    color: #1f2937;
    line-height: 1.45;
}
.bar-top {
    background: {$colorPrimary};
    height: 6mm;
    width: 100%;
    margin: -14mm -12mm 6mm -12mm;
    padding: 0;
}
.header {
    display: table;
    width: 100%;
    margin-bottom: 8mm;
}
.header-left {
    display: table-cell;
    vertical-align: top;
    width: 60%;
}
.header-right {
    display: table-cell;
    vertical-align: top;
    width: 40%;
    text-align: right;
}
.cabinet-name {
    font-size: 14pt;
    font-weight: bold;
    color: {$colorPrimary};
    margin-bottom: 2mm;
}
.cabinet-info {
    font-size: 8pt;
    color: #6b7280;
    line-height: 1.3;
}
.doc-title-box {
    display: inline-block;
    background: {$colorPrimary};
    color: #fff;
    padding: 4mm 8mm;
    font-size: 16pt;
    font-weight: bold;
    letter-spacing: 1px;
    margin-bottom: 3mm;
}
.doc-meta {
    text-align: right;
    font-size: 9pt;
}
.doc-meta div { margin-bottom: 1mm; }
.doc-meta strong { color: {$colorPrimary}; }

.parties {
    display: table;
    width: 100%;
    margin: 6mm 0 8mm 0;
}
.party {
    display: table-cell;
    width: 48%;
    vertical-align: top;
    background: #f9fafb;
    padding: 4mm 5mm;
    border-left: 3pt solid {$colorAccent};
    border-radius: 1mm;
}
.party-spacer { display: table-cell; width: 4%; }
.party-label {
    font-size: 7.5pt;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 2mm;
}
.party-name {
    font-size: 11pt;
    font-weight: bold;
    color: {$colorPrimary};
    margin-bottom: 2mm;
}
.party-info {
    font-size: 8.5pt;
    line-height: 1.4;
    white-space: pre-line;
}

.subject-box {
    background: #fff;
    border: 1pt solid #e6e8ec;
    padding: 3mm 5mm;
    margin: 4mm 0;
    border-radius: 1mm;
    font-size: 9pt;
}
.subject-box strong { color: {$colorPrimary}; }

table.items {
    width: 100%;
    border-collapse: collapse;
    margin: 4mm 0;
}
table.items thead th {
    background: {$colorPrimary};
    color: #fff;
    padding: 3mm 2mm;
    text-align: left;
    font-size: 8.5pt;
    font-weight: bold;
    letter-spacing: .5px;
}
table.items thead th.right { text-align: right; }
table.items thead th.center { text-align: center; }
table.items tbody td {
    padding: 2.5mm 2mm;
    border-bottom: 0.3pt solid #e6e8ec;
    font-size: 9pt;
    vertical-align: top;
}
table.items tbody td.right { text-align: right; font-variant-numeric: tabular-nums; }
table.items tbody td.center { text-align: center; }
table.items tbody tr:nth-child(even) td { background: #fafbfc; }

.totals-section {
    margin-top: 5mm;
    display: table;
    width: 100%;
}
.tva-detail {
    display: table-cell;
    width: 55%;
    vertical-align: top;
    font-size: 8pt;
    color: #6b7280;
}
.tva-detail-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1mm;
}
.tva-detail-table td {
    padding: 1.5mm 2mm;
    border-bottom: 0.3pt solid #e6e8ec;
}

.totals {
    display: table-cell;
    width: 45%;
    vertical-align: top;
}
.totals table {
    width: 100%;
    border-collapse: collapse;
}
.totals td {
    padding: 2.5mm 3mm;
    font-size: 9.5pt;
}
.totals td.label {
    text-align: right;
    color: #4b5563;
}
.totals td.value {
    text-align: right;
    font-variant-numeric: tabular-nums;
    font-weight: 500;
    width: 35mm;
}
.totals tr.ttc td {
    background: {$colorPrimary};
    color: #fff;
    font-size: 11pt;
    font-weight: bold;
    padding: 4mm;
}
.totals tr.ttc td.label { color: rgba(255,255,255,.85); }

.payment-info {
    margin-top: 6mm;
    background: #fff8eb;
    border-left: 3pt solid {$colorAccent};
    padding: 4mm 5mm;
    font-size: 8.5pt;
    border-radius: 1mm;
}
.payment-info strong { color: {$colorPrimary}; }

.footer-box {
    margin-top: 6mm;
    padding-top: 3mm;
    border-top: 0.5pt solid #e6e8ec;
    font-size: 7.5pt;
    color: #9ca3af;
    line-height: 1.4;
    text-align: center;
}

.cgv-box {
    margin-top: 4mm;
    padding: 3mm 4mm;
    background: #f9fafb;
    font-size: 7.5pt;
    color: #6b7280;
    line-height: 1.4;
    border-radius: 1mm;
}
.cgv-box strong { color: #4b5563; }
</style>
</head>
<body>

<div class="bar-top"></div>

<div class="header">
    <div class="header-left">
        {$logoTag}
        <div class="cabinet-name">{$h($cabinet['name'] ?? '')}</div>
        <div class="cabinet-info">
            {$h($cabinet['address'] ?? '')}<br>
            {$h($cabinet['city'] ?? '')}<br>
            {$h($cabinet['phone'] ?? '')} · {$h($cabinet['email'] ?? '')}
            <br>
            ICE: {$h($cabinet['ice'] ?? '—')} · IF: {$h($cabinet['if'] ?? '—')} · RC: {$h($cabinet['rc'] ?? '—')}
        </div>
    </div>
    <div class="header-right">
        <div class="doc-title-box">{$docName}</div>
        <div class="doc-meta">
            <div><strong>Référence :</strong> {$h($invoice['ref'])}</div>
            <div><strong>Date :</strong> {$h($date($invoice['date_emission'] ?? ''))}</div>
            <div><strong>Échéance :</strong> {$h($date($invoice['date_echeance'] ?? ''))}</div>
        </div>
    </div>
</div>

<div class="parties">
    <div class="party">
        <div class="party-label">Émetteur</div>
        <div class="party-name">{$h($cabinet['name'] ?? '')}</div>
        <div class="party-info">{$h($cabinetAddr)}</div>
    </div>
    <div class="party-spacer"></div>
    <div class="party">
        <div class="party-label">Client</div>
        <div class="party-name">{$h($client['name'] ?? '—')}</div>
        <div class="party-info">{$h($clientAddr)}
{$h($client['phone'] ?? '')}
ICE: {$h($client['ice'] ?? '—')}</div>
    </div>
</div>

HTML
        . (
            !empty($invoice['object_text'] ?? '') ?
            '<div class="subject-box"><strong>Objet :</strong> ' . $h($invoice['object_text']) . '</div>' :
            ''
        )
        . <<<HTML

<table class="items">
<thead>
    <tr>
        <th style="width:5%;" class="center">#</th>
        <th style="width:42%;">Désignation</th>
        <th style="width:9%;" class="center">Qté</th>
        <th style="width:14%;" class="right">P.U. HT</th>
        <th style="width:9%;" class="center">TVA</th>
        <th style="width:21%;" class="right">Total HT</th>
    </tr>
</thead>
<tbody>
HTML;

        $rendered = '';
        foreach ($items as $idx => $item) {
            $line = $idx + 1;
            $desc = $h($item['description'] ?? '');
            $qty = $money($item['quantity'] ?? 1);
            $pu = $money($item['unit_price'] ?? 0);
            $tva = $money($item['tva_rate'] ?? 0) . '%';
            $totalLine = $money($item['total_ht_after_discount'] ?? $item['total'] ?? 0);
            $rendered .= "<tr><td class='center'>$line</td><td>$desc</td><td class='center'>$qty</td><td class='right'>$pu</td><td class='center'>$tva</td><td class='right'>$totalLine</td></tr>";
        }

        $tvaRows = '';
        foreach ($tvaBreakdown as $tva) {
            $tvaRows .= "<tr><td>TVA " . number_format($tva['rate'], 0) . "% sur " . $money($tva['base']) . " MAD</td><td style='text-align:right;'>" . $money($tva['amount']) . " MAD</td></tr>";
        }

        $statusBadge = '';
        $status = strtolower($invoice['status'] ?? 'brouillon');
        $statusLabel = match($status) {
            'paid', 'paye', 'payee' => '✓ PAYÉE',
            'sent', 'envoyee'       => 'Envoyée',
            'draft', 'brouillon'    => 'Brouillon',
            'overdue', 'retard'     => '⚠ EN RETARD',
            default => ucfirst($status)
        };

        // Total payé
        $totalPaid = (float)($invoice['amount_paid'] ?? 0);
        $remaining = max(0, $totalTTC - $totalPaid);

        return $html . $rendered . <<<HTML
</tbody>
</table>

<div class="totals-section">
    <div class="tva-detail">
        <div style="font-weight:bold; color:{$colorPrimary}; margin-bottom:1mm;">Détail TVA</div>
        <table class="tva-detail-table">
            $tvaRows
        </table>
    </div>
    <div class="totals">
        <table>
            <tr>
                <td class="label">Total HT</td>
                <td class="value">{$money($totalHT)} MAD</td>
            </tr>
            <tr>
                <td class="label">TVA</td>
                <td class="value">{$money($totalTVA)} MAD</td>
            </tr>
            <tr class="ttc">
                <td class="label">TOTAL TTC</td>
                <td class="value">{$money($totalTTC)} MAD</td>
            </tr>
HTML
        . ($totalPaid > 0 ? "<tr><td class='label'>Acompte versé</td><td class='value'>{$money($totalPaid)} MAD</td></tr><tr style='font-weight:bold; color:#dc2626;'><td class='label'>Reste à payer</td><td class='value'>{$money($remaining)} MAD</td></tr>" : '')
        . <<<HTML
        </table>
    </div>
</div>

HTML
        . ($iban || $rib || $bankInfo ? "<div class='payment-info'><strong>💳 Coordonnées bancaires</strong><br>" . ($bankInfo ? $h($bankInfo) . '<br>' : '') . ($iban ? "IBAN : <strong>{$h($iban)}</strong><br>" : '') . ($rib ? "RIB : <strong>{$h($rib)}</strong>" : '') . "</div>" : '')
        . "<div class='cgv-box'><strong>Conditions générales :</strong> " . $h($cgv) . "</div>"
        . ($footerText ? "<div class='footer-box'>" . $h($footerText) . "</div>" : "<div class='footer-box'>{$h($cabinet['name'] ?? 'CabExpert')} · {$h($cabinet['email'] ?? '')} · TVA selon article 106 du CGI</div>")
        . '</body></html>';
    }
}
