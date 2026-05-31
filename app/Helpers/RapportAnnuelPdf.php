<?php
/**
 * CabExpert — RapportAnnuelPdf
 *
 * Génère un bilan annuel PDF avec graphiques SVG inline.
 * Sections : KPIs, CA mensuel, top clients, évolution missions, synthèse fiscale.
 *
 * Usage :
 *   RapportAnnuelPdf::generate($cabinetId, $year, $clientId|null, $mode);
 */
class RapportAnnuelPdf
{
    public const MODE_DOWNLOAD = 'D';
    public const MODE_INLINE = 'I';

    public static function generate(
        int $cabinetId,
        int $year,
        ?int $clientId = null,
        string $mode = self::MODE_DOWNLOAD
    ): void {
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (is_file($autoload)) require_once $autoload;

        $db = Database::getInstance();

        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];

        $client = null;
        if ($clientId) {
            $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
            $stmt->execute([$clientId, $cabinetId]);
            $client = $stmt->fetch() ?: null;
        }

        $data = self::computeData($cabinetId, $year, $clientId);
        $html = self::buildHtml($cabinet, $client, $year, $data);

        if (!class_exists('\\Mpdf\\Mpdf')) {
            header('Content-Type: text/html; charset=utf-8');
            echo $html;
            exit;
        }

        $suffix = $client ? '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $client['name']) : '';
        $filename = "Bilan_Annuel_{$year}{$suffix}.pdf";

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavusans',
            'tempDir' => sys_get_temp_dir(),
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 14,
        ]);
        $mpdf->SetTitle("Bilan annuel $year");
        $mpdf->WriteHTML($html);
        $mpdf->Output($filename, $mode);
    }

    /**
     * Calcule les données du rapport.
     */
    private static function computeData(int $cabinetId, int $year, ?int $clientId): array
    {
        $db = Database::getInstance();

        $clientFilter = $clientId ? "AND i.client_id = " . (int)$clientId : '';
        $clientFilterNoAlias = $clientId ? "AND client_id = " . (int)$clientId : '';

        // 1. CA total annuel
        $stmt = $db->prepare("
            SELECT
                COUNT(*) AS nb_factures,
                COALESCE(SUM(CASE WHEN type='avoir' THEN -total_ttc ELSE total_ttc END), 0) AS total_ttc,
                COALESCE(SUM(CASE WHEN type='avoir' THEN -subtotal_ht_after_discount ELSE subtotal_ht_after_discount END), 0) AS total_ht
            FROM invoices i
            WHERE cabinet_id = ?
              AND deleted_at IS NULL
              AND status NOT IN ('brouillon', 'draft')
              AND YEAR(date_emission) = ?
              $clientFilterNoAlias
        ");
        $stmt->execute([$cabinetId, $year]);
        $kpi = $stmt->fetch() ?: ['nb_factures' => 0, 'total_ttc' => 0, 'total_ht' => 0];

        // 2. CA mois par mois (12 mois)
        $stmt = $db->prepare("
            SELECT MONTH(date_emission) AS mois,
                   COALESCE(SUM(CASE WHEN type='avoir' THEN -total_ttc ELSE total_ttc END), 0) AS ca_ttc,
                   COUNT(*) AS nb
              FROM invoices i
             WHERE cabinet_id = ?
               AND deleted_at IS NULL
               AND status NOT IN ('brouillon', 'draft')
               AND YEAR(date_emission) = ?
               $clientFilterNoAlias
          GROUP BY MONTH(date_emission)
        ");
        $stmt->execute([$cabinetId, $year]);
        $rows = $stmt->fetchAll();
        $caMensuel = array_fill(1, 12, 0);
        $nbMensuel = array_fill(1, 12, 0);
        foreach ($rows as $r) {
            $caMensuel[(int)$r['mois']] = (float)$r['ca_ttc'];
            $nbMensuel[(int)$r['mois']] = (int)$r['nb'];
        }

        // 3. Encaissements
        $stmt = $db->prepare("
            SELECT COUNT(*) AS nb, COALESCE(SUM(amount), 0) AS total
              FROM payments p
              JOIN invoices i ON i.id = p.invoice_id
             WHERE p.cabinet_id = ?
               AND YEAR(p.date) = ?
               $clientFilter
        ");
        $stmt->execute([$cabinetId, $year]);
        $paiements = $stmt->fetch() ?: ['nb' => 0, 'total' => 0];

        // 4. Top 5 clients (si pas client_id filtré)
        $topClients = [];
        if (!$clientId) {
            $stmt = $db->prepare("
                SELECT c.id, c.name,
                       COALESCE(SUM(CASE WHEN i.type='avoir' THEN -i.total_ttc ELSE i.total_ttc END), 0) AS ca,
                       COUNT(i.id) AS nb_factures
                  FROM clients c
                  LEFT JOIN invoices i ON i.client_id = c.id
                       AND i.deleted_at IS NULL
                       AND i.status NOT IN ('brouillon', 'draft')
                       AND YEAR(i.date_emission) = ?
                 WHERE c.cabinet_id = ?
                   AND c.deleted_at IS NULL
              GROUP BY c.id, c.name
              HAVING ca > 0
              ORDER BY ca DESC
              LIMIT 5
            ");
            $stmt->execute([$year, $cabinetId]);
            $topClients = $stmt->fetchAll();
        }

        // 5. Statut des factures (payées / impayées / retard)
        $stmt = $db->prepare("
            SELECT
                SUM(CASE WHEN status IN ('paid','paye') THEN 1 ELSE 0 END) AS payees,
                SUM(CASE WHEN status IN ('sent','envoyee') AND (date_echeance IS NULL OR date_echeance >= CURDATE()) THEN 1 ELSE 0 END) AS en_cours,
                SUM(CASE WHEN status IN ('sent','envoyee','overdue') AND date_echeance < CURDATE() THEN 1 ELSE 0 END) AS retard,
                SUM(CASE WHEN status IN ('paid','paye') THEN total_ttc ELSE 0 END) AS montant_paye,
                SUM(CASE WHEN status IN ('sent','envoyee','overdue') THEN total_ttc - COALESCE(amount_paid,0) ELSE 0 END) AS montant_du
              FROM invoices
             WHERE cabinet_id = ?
               AND deleted_at IS NULL
               AND status NOT IN ('brouillon', 'draft')
               AND YEAR(date_emission) = ?
               $clientFilterNoAlias
        ");
        $stmt->execute([$cabinetId, $year]);
        $statuts = $stmt->fetch() ?: ['payees' => 0, 'en_cours' => 0, 'retard' => 0, 'montant_paye' => 0, 'montant_du' => 0];

        // 6. Comparaison année précédente
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(CASE WHEN type='avoir' THEN -total_ttc ELSE total_ttc END), 0) AS total_ttc
              FROM invoices i
             WHERE cabinet_id = ?
               AND deleted_at IS NULL
               AND status NOT IN ('brouillon', 'draft')
               AND YEAR(date_emission) = ?
               $clientFilterNoAlias
        ");
        $stmt->execute([$cabinetId, $year - 1]);
        $caAnneePrec = (float)($stmt->fetchColumn() ?: 0);

        $variation = 0;
        if ($caAnneePrec > 0) {
            $variation = (($kpi['total_ttc'] - $caAnneePrec) / $caAnneePrec) * 100;
        }

        return [
            'kpi' => $kpi,
            'ca_mensuel' => $caMensuel,
            'nb_mensuel' => $nbMensuel,
            'paiements' => $paiements,
            'top_clients' => $topClients,
            'statuts' => $statuts,
            'ca_annee_prec' => $caAnneePrec,
            'variation_pct' => $variation,
        ];
    }

    /**
     * Génère un graphique SVG en barres (CA mensuel).
     */
    private static function svgBarChart(array $values, int $width = 540, int $height = 180): string
    {
        $months = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
        $max = max($values) ?: 1;
        $padding = 28;
        $availW = $width - 2 * $padding;
        $availH = $height - 2 * $padding;
        $barW = $availW / 12 * 0.7;
        $gap = $availW / 12 * 0.3;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
        // Axes
        $svg .= '<line x1="' . $padding . '" y1="' . ($height - $padding) . '" x2="' . ($width - $padding) . '" y2="' . ($height - $padding) . '" stroke="#9ca3af" stroke-width="0.5"/>';

        // Grilles horizontales
        for ($i = 1; $i <= 4; $i++) {
            $y = $height - $padding - ($i / 4) * $availH;
            $svg .= '<line x1="' . $padding . '" y1="' . $y . '" x2="' . ($width - $padding) . '" y2="' . $y . '" stroke="#e6e8ec" stroke-width="0.3" stroke-dasharray="2,2"/>';
            $svg .= '<text x="' . ($padding - 4) . '" y="' . ($y + 3) . '" text-anchor="end" font-size="7" fill="#9ca3af">' . self::shortNumber(($i / 4) * $max) . '</text>';
        }

        // Barres
        $i = 0;
        foreach ($values as $month => $val) {
            $x = $padding + ($i * ($barW + $gap)) + ($gap / 2);
            $h = ($val / $max) * $availH;
            $y = $height - $padding - $h;
            $svg .= '<rect x="' . $x . '" y="' . $y . '" width="' . $barW . '" height="' . $h . '" fill="#1c4a8a" rx="2"/>';
            $svg .= '<text x="' . ($x + $barW / 2) . '" y="' . ($height - $padding + 10) . '" text-anchor="middle" font-size="7.5" fill="#6b7280">' . $months[$i] . '</text>';
            if ($val > 0) {
                $svg .= '<text x="' . ($x + $barW / 2) . '" y="' . max(8, $y - 2) . '" text-anchor="middle" font-size="6.5" fill="#1c4a8a" font-weight="bold">' . self::shortNumber($val) . '</text>';
            }
            $i++;
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Donut chart simple pour répartition statuts.
     */
    private static function svgDonut(array $segments, int $size = 130): string
    {
        $total = array_sum(array_column($segments, 'value'));
        if ($total <= 0) return '';
        $cx = $size / 2;
        $cy = $size / 2;
        $r = $size / 2 - 8;
        $rIn = $r * 0.55;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '">';

        $startAngle = -90;
        foreach ($segments as $seg) {
            $val = (float)$seg['value'];
            if ($val <= 0) continue;
            $angle = ($val / $total) * 360;
            $endAngle = $startAngle + $angle;

            $x1 = $cx + $r * cos(deg2rad($startAngle));
            $y1 = $cy + $r * sin(deg2rad($startAngle));
            $x2 = $cx + $r * cos(deg2rad($endAngle));
            $y2 = $cy + $r * sin(deg2rad($endAngle));

            $x3 = $cx + $rIn * cos(deg2rad($endAngle));
            $y3 = $cy + $rIn * sin(deg2rad($endAngle));
            $x4 = $cx + $rIn * cos(deg2rad($startAngle));
            $y4 = $cy + $rIn * sin(deg2rad($startAngle));

            $largeArc = $angle > 180 ? 1 : 0;

            $path = "M $x1 $y1 A $r $r 0 $largeArc 1 $x2 $y2 L $x3 $y3 A $rIn $rIn 0 $largeArc 0 $x4 $y4 Z";
            $svg .= '<path d="' . $path . '" fill="' . $seg['color'] . '" stroke="#fff" stroke-width="1"/>';

            $startAngle = $endAngle;
        }

        $svg .= '</svg>';
        return $svg;
    }

    private static function shortNumber(float $v): string
    {
        if ($v >= 1000000) return number_format($v / 1000000, 1) . 'M';
        if ($v >= 1000)    return number_format($v / 1000, 0) . 'K';
        return number_format($v, 0);
    }

    /**
     * Construit le HTML.
     */
    private static function buildHtml(array $cabinet, ?array $client, int $year, array $data): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $money = fn($v) => number_format((float)$v, 2, ',', ' ');

        $colorPrimary = '#1c4a8a';
        $colorAccent = '#c9a84c';

        // Graphique CA mensuel
        $svgChart = self::svgBarChart($data['ca_mensuel']);

        // Donut statuts
        $stat = $data['statuts'];
        $donutSegs = [
            ['value' => (int)$stat['payees'], 'color' => '#10b981', 'label' => 'Payées'],
            ['value' => (int)$stat['en_cours'], 'color' => '#f59e0b', 'label' => 'En cours'],
            ['value' => (int)$stat['retard'], 'color' => '#ef4444', 'label' => 'En retard'],
        ];
        $svgDonut = self::svgDonut($donutSegs, 130);

        $totalStatuts = array_sum(array_column($donutSegs, 'value'));

        // Variation badge
        $varColor = $data['variation_pct'] >= 0 ? '#10b981' : '#ef4444';
        $varSign = $data['variation_pct'] >= 0 ? '↑' : '↓';
        $varText = $data['ca_annee_prec'] > 0
            ? sprintf('%s %.1f%% vs %d', $varSign, abs($data['variation_pct']), $year - 1)
            : 'Première année';

        // Top clients rows
        $topClientsRows = '';
        $maxCa = !empty($data['top_clients']) ? max(array_map(fn($c) => (float)$c['ca'], $data['top_clients'])) : 1;
        foreach ($data['top_clients'] as $i => $c) {
            $pct = ($maxCa > 0) ? ($c['ca'] / $maxCa) * 100 : 0;
            $topClientsRows .= '<tr>';
            $topClientsRows .= '<td style="width:5%;"><strong>#' . ($i + 1) . '</strong></td>';
            $topClientsRows .= '<td style="width:35%;">' . $h($c['name']) . '</td>';
            $topClientsRows .= '<td style="width:10%;" class="center">' . $c['nb_factures'] . '</td>';
            $topClientsRows .= '<td style="width:25%;"><div style="background:#e6e8ec; height:8px; border-radius:4px; overflow:hidden;"><div style="background:' . $colorPrimary . '; height:100%; width:' . round($pct, 1) . '%;"></div></div></td>';
            $topClientsRows .= '<td style="width:25%;" class="right"><strong>' . $money($c['ca']) . ' MAD</strong></td>';
            $topClientsRows .= '</tr>';
        }
        if ($topClientsRows === '') {
            $topClientsRows = '<tr><td colspan="5" style="text-align:center; color:#9ca3af;">Aucun client avec CA</td></tr>';
        }

        $titleSubject = $client ? 'Bilan annuel client' : 'Bilan annuel cabinet';
        $titleEntity = $client ? $h($client['name']) : $h($cabinet['name'] ?? 'Cabinet');

        return <<<HTML
<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<style>
@page { margin: 14mm 12mm 14mm 12mm; }
body { font-family: 'dejavusans', sans-serif; font-size: 9pt; color: #1f2937; line-height: 1.45; }
.bar-top { background: {$colorPrimary}; height: 6mm; margin: -14mm -12mm 6mm -12mm; }

.title-section {
    text-align: center;
    margin-bottom: 8mm;
}
.title-main {
    font-size: 24pt;
    font-weight: bold;
    color: {$colorPrimary};
    letter-spacing: 1px;
    margin-bottom: 1mm;
}
.title-year {
    font-size: 32pt;
    font-weight: bold;
    color: {$colorAccent};
    margin: 1mm 0;
}
.title-entity { font-size: 11pt; color: #6b7280; }

.kpi-grid {
    display: table; width: 100%; border-collapse: separate; border-spacing: 4mm 0; margin: 6mm 0;
}
.kpi-card {
    display: table-cell;
    width: 25%;
    background: #fff;
    border: 1pt solid #e6e8ec;
    border-top: 3pt solid {$colorPrimary};
    padding: 4mm 5mm;
    text-align: center;
    border-radius: 1mm;
}
.kpi-card.gold { border-top-color: {$colorAccent}; }
.kpi-card.green { border-top-color: #10b981; }
.kpi-card.red { border-top-color: #ef4444; }
.kpi-label {
    font-size: 7.5pt;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 2mm;
}
.kpi-value {
    font-size: 16pt;
    font-weight: bold;
    color: {$colorPrimary};
    line-height: 1.1;
}
.kpi-sub {
    font-size: 8pt;
    color: #9ca3af;
    margin-top: 1mm;
}
.kpi-badge {
    display: inline-block;
    padding: 1mm 3mm;
    border-radius: 4mm;
    font-size: 8pt;
    font-weight: bold;
    margin-top: 2mm;
    color: #fff;
}

h2 {
    color: {$colorPrimary};
    font-size: 12pt;
    margin: 8mm 0 3mm 0;
    padding-bottom: 1mm;
    border-bottom: 1.5pt solid {$colorAccent};
}

.chart-box {
    background: #fff;
    border: 1pt solid #e6e8ec;
    padding: 5mm;
    border-radius: 2mm;
    text-align: center;
}

.split {
    display: table; width: 100%; margin: 4mm 0;
}
.split .left { display: table-cell; width: 60%; vertical-align: top; padding-right: 4mm; }
.split .right { display: table-cell; width: 40%; vertical-align: top; padding-left: 4mm; }

table.compact {
    width: 100%;
    border-collapse: collapse;
    margin: 2mm 0;
    font-size: 9pt;
}
table.compact th {
    background: {$colorPrimary};
    color: #fff;
    padding: 2.5mm;
    text-align: left;
    font-size: 8.5pt;
}
table.compact th.right { text-align: right; }
table.compact th.center { text-align: center; }
table.compact td {
    padding: 2.5mm;
    border-bottom: 0.3pt solid #e6e8ec;
}
table.compact td.right { text-align: right; }
table.compact td.center { text-align: center; }

.donut-legend {
    margin-top: 2mm;
    font-size: 8.5pt;
}
.donut-legend div { margin: 1mm 0; }
.swatch { display: inline-block; width: 8pt; height: 8pt; border-radius: 2pt; margin-right: 2mm; vertical-align: middle; }

.synthesis {
    background: #f9fafb;
    border-left: 3pt solid {$colorAccent};
    padding: 4mm 6mm;
    margin-top: 6mm;
    border-radius: 1mm;
    font-size: 9.5pt;
    line-height: 1.6;
}
.synthesis strong { color: {$colorPrimary}; }

.footer-pdf {
    margin-top: 8mm;
    padding-top: 3mm;
    border-top: 0.5pt solid #e6e8ec;
    font-size: 7.5pt;
    color: #9ca3af;
    text-align: center;
}
</style>
</head>
<body>

<div class="bar-top"></div>

<div class="title-section">
    <div class="title-main">BILAN ANNUEL</div>
    <div class="title-year">{$year}</div>
    <div class="title-entity">{$h($titleSubject)} : <strong style="color:{$colorPrimary};">{$titleEntity}</strong></div>
</div>

<h2>📊 Indicateurs clés</h2>

<div class="kpi-grid">
    <div class="kpi-card gold">
        <div class="kpi-label">Chiffre d'affaires</div>
        <div class="kpi-value">{$money($data['kpi']['total_ttc'])}</div>
        <div class="kpi-sub">MAD TTC</div>
        <div class="kpi-badge" style="background:{$varColor};">{$h($varText)}</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Factures émises</div>
        <div class="kpi-value">{$data['kpi']['nb_factures']}</div>
        <div class="kpi-sub">documents</div>
    </div>
    <div class="kpi-card green">
        <div class="kpi-label">Encaissements</div>
        <div class="kpi-value">{$money($data['paiements']['total'])}</div>
        <div class="kpi-sub">{$data['paiements']['nb']} paiements</div>
    </div>
    <div class="kpi-card red">
        <div class="kpi-label">Restant dû</div>
        <div class="kpi-value">{$money($stat['montant_du'])}</div>
        <div class="kpi-sub">à encaisser</div>
    </div>
</div>

<h2>📈 Évolution mensuelle du chiffre d'affaires</h2>
<div class="chart-box">
    {$svgChart}
</div>

<div class="split">
    <div class="left">
        <h2>🏆 Top 5 clients</h2>
        <table class="compact">
            <thead>
                <tr>
                    <th style="width:5%;">#</th>
                    <th style="width:35%;">Client</th>
                    <th style="width:10%;" class="center">Fact.</th>
                    <th style="width:25%;">Part</th>
                    <th style="width:25%;" class="right">CA TTC</th>
                </tr>
            </thead>
            <tbody>
                $topClientsRows
            </tbody>
        </table>
    </div>
    <div class="right">
        <h2>📋 Statut factures</h2>
        <div style="text-align:center;">{$svgDonut}</div>
        <div class="donut-legend">
            <div><span class="swatch" style="background:#10b981;"></span> <strong>{$stat['payees']}</strong> Payées</div>
            <div><span class="swatch" style="background:#f59e0b;"></span> <strong>{$stat['en_cours']}</strong> En cours</div>
            <div><span class="swatch" style="background:#ef4444;"></span> <strong>{$stat['retard']}</strong> En retard</div>
            <div style="margin-top:3mm; padding-top:2mm; border-top:0.3pt solid #e6e8ec;">
                <strong>Total :</strong> {$totalStatuts} factures
            </div>
        </div>
    </div>
</div>

<div class="synthesis">
    <strong>📝 Synthèse de l'année {$year}</strong><br>
HTML
        . self::synthesisText($data, $year)
        . <<<HTML
</div>

<div class="footer-pdf">
    Bilan généré par CabExpert le {$h(date('d/m/Y H:i'))} · {$h($cabinet['name'] ?? '')} · Document à des fins informatives
</div>

</body>
</html>
HTML;
    }

    /**
     * Génère un texte de synthèse selon les données.
     */
    private static function synthesisText(array $data, int $year): string
    {
        $caTotal = $data['kpi']['total_ttc'];
        $stat = $data['statuts'];

        $parts = [];

        // Phrase CA
        if ($caTotal > 0) {
            $parts[] = sprintf("Le chiffre d'affaires <strong>%s MAD TTC</strong> a été réalisé sur %d facture(s) émise(s).",
                number_format($caTotal, 2, ',', ' '),
                $data['kpi']['nb_factures']);
        } else {
            $parts[] = "Aucune facturation enregistrée sur l'année.";
        }

        // Variation
        if ($data['ca_annee_prec'] > 0) {
            if ($data['variation_pct'] >= 5) {
                $parts[] = sprintf("Forte progression : <strong>+%.1f%%</strong> par rapport à %d.",
                    $data['variation_pct'], $year - 1);
            } elseif ($data['variation_pct'] <= -5) {
                $parts[] = sprintf("Recul : <strong>%.1f%%</strong> par rapport à %d.",
                    $data['variation_pct'], $year - 1);
            } else {
                $parts[] = sprintf("Stabilité (%.1f%% vs %d).", $data['variation_pct'], $year - 1);
            }
        }

        // Recouvrement
        $totalFactures = $stat['payees'] + $stat['en_cours'] + $stat['retard'];
        if ($totalFactures > 0) {
            $tauxPaiement = round(($stat['payees'] / $totalFactures) * 100);
            $parts[] = sprintf("Taux de recouvrement : <strong>%d%%</strong> des factures payées.", $tauxPaiement);
            if ($stat['retard'] > 0) {
                $parts[] = sprintf("⚠️ <strong>%d facture(s) en retard</strong> à relancer (%s MAD).",
                    $stat['retard'],
                    number_format($stat['montant_du'], 2, ',', ' '));
            }
        }

        // Mois fort / faible
        $caMensuel = $data['ca_mensuel'];
        $monthsLabel = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        if (max($caMensuel) > 0) {
            $bestMonth = array_search(max($caMensuel), $caMensuel);
            $parts[] = sprintf("Meilleur mois : <strong>%s</strong> (%s MAD).",
                $monthsLabel[$bestMonth],
                number_format($caMensuel[$bestMonth], 2, ',', ' '));
        }

        return implode(' ', $parts);
    }
}
