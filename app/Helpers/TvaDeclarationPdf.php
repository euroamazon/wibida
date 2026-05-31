<?php
/**
 * CabExpert — TvaDeclarationPdf
 *
 * Génère une déclaration TVA pré-remplie au format DGI (Maroc).
 * Calcule automatiquement à partir des factures et achats du cabinet.
 *
 * Usage :
 *   TvaDeclarationPdf::generate($clientId, $cabinetId, $year, $period, $mode);
 *   $period = 'M01' à 'M12' (mensuel) ou 'T1' à 'T4' (trimestriel)
 */
class TvaDeclarationPdf
{
    public const MODE_DOWNLOAD = 'D';
    public const MODE_INLINE = 'I';

    public static function generate(
        int $clientId,
        int $cabinetId,
        int $year,
        string $period = 'M01',
        string $mode = self::MODE_DOWNLOAD
    ): void {
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (is_file($autoload)) require_once $autoload;

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$clientId, $cabinetId]);
        $client = $stmt->fetch();
        if (!$client) {
            throw new RuntimeException("Client #$clientId introuvable.");
        }

        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];

        // Déterminer les bornes de la période
        [$dateFrom, $dateTo, $periodLabel, $periodType] = self::resolvePeriod($year, $period);

        // Calculer la TVA collectée et déductible
        $data = self::computeTva($clientId, $cabinetId, $dateFrom, $dateTo);

        $html = self::buildHtml($client, $cabinet, $year, $periodLabel, $periodType, $dateFrom, $dateTo, $data);

        if (!class_exists('\\Mpdf\\Mpdf')) {
            header('Content-Type: text/html; charset=utf-8');
            echo $html;
            exit;
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $client['name']);
        $filename = 'TVA_' . $safeName . '_' . $year . '_' . $period . '.pdf';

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
        $mpdf->SetTitle("Déclaration TVA $year-$period");
        $mpdf->SetWatermarkText('PRÉ-REMPLI', 0.07);
        $mpdf->showWatermarkText = true;
        $mpdf->WriteHTML($html);
        $mpdf->Output($filename, $mode);
    }

    /**
     * Résout la période : Mxx, Txx → dates from/to.
     * @return array{0:string,1:string,2:string,3:string}
     */
    private static function resolvePeriod(int $year, string $period): array
    {
        if (preg_match('/^M(\d{1,2})$/', $period, $m)) {
            $month = (int)$m[1];
            $from = sprintf('%04d-%02d-01', $year, $month);
            $to   = date('Y-m-t', strtotime($from));
            $monthNames = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
            $label = ($monthNames[$month - 1] ?? '') . ' ' . $year;
            return [$from, $to, $label, 'mensuelle'];
        }
        if (preg_match('/^T([1-4])$/', $period, $m)) {
            $q = (int)$m[1];
            $from = sprintf('%04d-%02d-01', $year, ($q - 1) * 3 + 1);
            $to = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $q * 3)));
            $label = "T{$q} {$year}";
            return [$from, $to, $label, 'trimestrielle'];
        }
        // Fallback : année entière
        return ["$year-01-01", "$year-12-31", "Année $year", 'annuelle'];
    }

    /**
     * Calcule la TVA collectée (factures émises) et déductible (à enrichir si charges).
     */
    private static function computeTva(int $clientId, int $cabinetId, string $from, string $to): array
    {
        $db = Database::getInstance();

        // TVA collectée (factures émises au client)
        $stmt = $db->prepare("
            SELECT i.id, i.ref, i.date_emission, i.subtotal_ht_after_discount, i.total_ttc,
                   COALESCE(SUM(ii.total_ht_after_discount), 0) AS items_ht,
                   COALESCE(SUM(ii.tva_amount), 0) AS items_tva,
                   COALESCE(SUM(ii.total_ttc), 0) AS items_ttc
              FROM invoices i
              LEFT JOIN invoice_items ii ON ii.invoice_id = i.id
             WHERE i.client_id = ? AND i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status NOT IN ('brouillon', 'draft')
               AND (i.type = 'facture' OR i.type IS NULL)
               AND i.date_emission >= ? AND i.date_emission <= ?
          GROUP BY i.id
          ORDER BY i.date_emission
        ");
        $stmt->execute([$clientId, $cabinetId, $from, $to]);
        $invoices = $stmt->fetchAll();

        // Détail TVA collectée par taux
        $stmt = $db->prepare("
            SELECT ii.tva_rate AS rate,
                   SUM(ii.total_ht_after_discount) AS base,
                   SUM(ii.tva_amount) AS amount
              FROM invoice_items ii
              JOIN invoices i ON i.id = ii.invoice_id
             WHERE i.client_id = ? AND i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status NOT IN ('brouillon', 'draft')
               AND (i.type = 'facture' OR i.type IS NULL)
               AND i.date_emission >= ? AND i.date_emission <= ?
          GROUP BY ii.tva_rate
          ORDER BY ii.tva_rate
        ");
        $stmt->execute([$clientId, $cabinetId, $from, $to]);
        $tvaCollectee = $stmt->fetchAll();

        // Avoirs (TVA à déduire)
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(ii.total_ht_after_discount), 0) AS base,
                   COALESCE(SUM(ii.tva_amount), 0) AS amount
              FROM invoices i
              JOIN invoice_items ii ON ii.invoice_id = i.id
             WHERE i.client_id = ? AND i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status NOT IN ('brouillon', 'draft')
               AND i.type = 'avoir'
               AND i.date_emission >= ? AND i.date_emission <= ?
        ");
        $stmt->execute([$clientId, $cabinetId, $from, $to]);
        $avoirs = $stmt->fetch() ?: ['base' => 0, 'amount' => 0];

        // Totaux
        $totalCollectee = array_sum(array_map(fn($t) => (float)$t['amount'], $tvaCollectee));
        $totalCollecteeBase = array_sum(array_map(fn($t) => (float)$t['base'], $tvaCollectee));
        $totalAvoirs = (float)$avoirs['amount'];

        // TVA déductible : sans système comptable charges, on laisse à 0
        // (l'utilisateur saisira manuellement ou on intègre les "expenses" si présents)
        $totalDeductible = 0;

        // Tentative : si la table 'expenses' ou 'achats' existe, l'utiliser
        try {
            $stmt = $db->prepare("
                SELECT COALESCE(SUM(amount_ht), 0) AS base,
                       COALESCE(SUM(amount_tva), 0) AS amount
                  FROM task_expenses
                 WHERE cabinet_id = ?
                   AND date >= ? AND date <= ?
            ");
            $stmt->execute([$cabinetId, $from, $to]);
            $expenses = $stmt->fetch();
            if ($expenses) {
                $totalDeductible = (float)$expenses['amount'];
            }
        } catch (Exception $e) {
            // Table absente, tant pis
        }

        $tvaNette = $totalCollectee - $totalAvoirs - $totalDeductible;

        return [
            'invoices_count' => count($invoices),
            'invoices' => $invoices,
            'tva_collectee_base' => $totalCollecteeBase,
            'tva_collectee' => $totalCollectee,
            'tva_collectee_par_taux' => $tvaCollectee,
            'avoirs_base' => (float)$avoirs['base'],
            'avoirs_tva' => $totalAvoirs,
            'tva_deductible' => $totalDeductible,
            'tva_nette' => $tvaNette,
            'a_payer' => max(0, $tvaNette),
            'credit' => max(0, -$tvaNette),
        ];
    }

    /**
     * Construit le HTML de la déclaration.
     */
    private static function buildHtml(array $client, array $cabinet, int $year, string $periodLabel, string $periodType, string $dateFrom, string $dateTo, array $data): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $money = fn($v) => number_format((float)$v, 2, ',', ' ');
        $date = function($d) {
            if (empty($d)) return '—';
            $ts = is_numeric($d) ? (int)$d : strtotime($d);
            return $ts ? date('d/m/Y', $ts) : '—';
        };

        $colorPrimary = '#1c4a8a';
        $colorAccent = '#c9a84c';

        // Détail TVA par taux
        $tauxRows = '';
        foreach ($data['tva_collectee_par_taux'] as $t) {
            $rate = (float)$t['rate'];
            $tauxRows .= '<tr>';
            $tauxRows .= '<td>TVA ' . number_format($rate, 0) . '%</td>';
            $tauxRows .= '<td class="right">' . $money($t['base']) . '</td>';
            $tauxRows .= '<td class="right"><strong>' . $money($t['amount']) . '</strong></td>';
            $tauxRows .= '</tr>';
        }
        if ($tauxRows === '') {
            $tauxRows = '<tr><td colspan="3" style="text-align:center; color:#9ca3af;">Aucune facture sur cette période</td></tr>';
        }

        $verdict = '';
        if ($data['a_payer'] > 0) {
            $verdict = '<div class="verdict verdict-pay"><strong>💰 TVA à payer :</strong> ' . $money($data['a_payer']) . ' MAD</div>';
        } elseif ($data['credit'] > 0) {
            $verdict = '<div class="verdict verdict-credit"><strong>📥 Crédit de TVA :</strong> ' . $money($data['credit']) . ' MAD à reporter</div>';
        } else {
            $verdict = '<div class="verdict verdict-zero"><strong>⚖️ Pas de TVA à payer</strong></div>';
        }

        return <<<HTML
<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<style>
@page { margin: 14mm 12mm 14mm 12mm; }
body { font-family: 'dejavusans', sans-serif; font-size: 9pt; color: #1f2937; line-height: 1.45; }
.bar-top { background: {$colorPrimary}; height: 6mm; margin: -14mm -12mm 6mm -12mm; }
.title { color: {$colorPrimary}; font-size: 18pt; font-weight: bold; text-align: center; margin: 4mm 0 1mm 0; letter-spacing: 1px; }
.subtitle { text-align: center; color: #6b7280; font-size: 9pt; margin-bottom: 6mm; }
.subtitle strong { color: {$colorPrimary}; }

.dgi-frame {
    border: 2pt solid {$colorPrimary};
    padding: 5mm;
    margin: 4mm 0;
    border-radius: 1mm;
}
.dgi-label {
    background: {$colorPrimary};
    color: #fff;
    padding: 1mm 3mm;
    font-size: 8pt;
    font-weight: bold;
    letter-spacing: 1px;
    margin: -5mm -5mm 4mm -5mm;
    border-radius: 1mm 1mm 0 0;
}

.info-grid {
    display: table; width: 100%; margin: 3mm 0;
}
.info-cell {
    display: table-cell;
    width: 50%;
    padding: 0 4mm 2mm 0;
    font-size: 9pt;
    vertical-align: top;
}
.info-cell strong { color: {$colorPrimary}; }

table.compute, table.detail {
    width: 100%;
    border-collapse: collapse;
    margin: 3mm 0;
}
table.compute thead th, table.detail thead th {
    background: {$colorPrimary};
    color: #fff;
    padding: 2.5mm 2mm;
    text-align: left;
    font-size: 8.5pt;
    font-weight: bold;
}
table.compute thead th.right, table.detail thead th.right { text-align: right; }
table.compute tbody td, table.detail tbody td {
    padding: 2.5mm 2mm;
    border-bottom: 0.3pt solid #e6e8ec;
    font-size: 9pt;
    vertical-align: top;
}
table.compute tbody td.right, table.detail tbody td.right {
    text-align: right;
    font-variant-numeric: tabular-nums;
}
table.compute tr.total td {
    background: #f9fafb;
    font-weight: bold;
    font-size: 10pt;
    color: {$colorPrimary};
}
table.compute tr.deduction td { color: #6b7280; }

.verdict {
    margin: 6mm 0 2mm 0;
    padding: 5mm 6mm;
    border-radius: 2mm;
    text-align: center;
    font-size: 12pt;
}
.verdict-pay { background: #fee2e2; color: #991b1b; border: 2pt solid #fca5a5; }
.verdict-credit { background: #d1fae5; color: #065f46; border: 2pt solid #6ee7b7; }
.verdict-zero { background: #f9fafb; color: #6b7280; border: 2pt solid #d1d5db; }

.notice {
    margin-top: 6mm; padding: 3mm 4mm;
    background: #fff4dd;
    border-left: 3pt solid {$colorAccent};
    font-size: 8pt;
    color: #8a5a00;
    border-radius: 1mm;
}
.signature {
    margin-top: 8mm; padding-top: 4mm;
    border-top: 0.5pt solid #e6e8ec;
    display: table; width: 100%;
}
.signature .col { display: table-cell; width: 50%; vertical-align: top; padding: 4mm 4mm 12mm 4mm; }
.signature .col-label { font-size: 8pt; color: #6b7280; margin-bottom: 12mm; }
.signature .col strong { color: {$colorPrimary}; }
.footer-pdf { font-size: 7.5pt; color: #9ca3af; text-align: center; margin-top: 3mm; }
</style>
</head>
<body>

<div class="bar-top"></div>

<div class="title">DÉCLARATION TVA</div>
<div class="subtitle"><strong>{$h($periodLabel)}</strong> · Déclaration {$h($periodType)} · Période du {$h($date($dateFrom))} au {$h($date($dateTo))}</div>

<div class="dgi-frame">
    <div class="dgi-label">▣ IDENTIFICATION DU CONTRIBUABLE</div>
    <div class="info-grid">
        <div class="info-cell">
            <strong>Raison sociale :</strong><br>
            {$h($client['name'] ?? '')}
        </div>
        <div class="info-cell">
            <strong>N° identification fiscale (IF) :</strong><br>
            {$h($client['if'] ?? '—')}
        </div>
    </div>
    <div class="info-grid">
        <div class="info-cell">
            <strong>ICE :</strong> {$h($client['ice'] ?? '—')}<br>
            <strong>RC :</strong> {$h($client['rc'] ?? '—')}
        </div>
        <div class="info-cell">
            <strong>Adresse :</strong><br>
            {$h($client['address'] ?? '')} {$h($client['city'] ?? '')}
        </div>
    </div>
</div>

<div class="dgi-frame">
    <div class="dgi-label">▣ TVA COLLECTÉE (chiffre d'affaires)</div>
    <table class="compute">
        <thead>
            <tr>
                <th style="width:45%;">Nature</th>
                <th class="right" style="width:25%;">Base imposable HT</th>
                <th class="right" style="width:30%;">Montant TVA</th>
            </tr>
        </thead>
        <tbody>
            $tauxRows
HTML
        . ($data['avoirs_tva'] > 0 ? '<tr class="deduction"><td>Avoirs de la période</td><td class="right">- ' . $money($data['avoirs_base']) . '</td><td class="right">- ' . $money($data['avoirs_tva']) . '</td></tr>' : '')
        . <<<HTML
            <tr class="total">
                <td>TOTAL TVA COLLECTÉE</td>
                <td class="right">{$money($data['tva_collectee_base'] - $data['avoirs_base'])}</td>
                <td class="right">{$money($data['tva_collectee'] - $data['avoirs_tva'])}</td>
            </tr>
        </tbody>
    </table>
    <div style="font-size:8pt; color:#6b7280; margin-top:2mm;">
        Calculé à partir de <strong>{$data['invoices_count']}</strong> facture(s) émise(s) sur la période.
    </div>
</div>

<div class="dgi-frame">
    <div class="dgi-label">▣ TVA DÉDUCTIBLE (achats / charges)</div>
    <table class="compute">
        <thead>
            <tr>
                <th>Nature</th>
                <th class="right">Base HT</th>
                <th class="right">TVA déductible</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>TVA récupérable sur charges et investissements</td>
                <td class="right">—</td>
                <td class="right"><strong>{$money($data['tva_deductible'])}</strong></td>
            </tr>
        </tbody>
    </table>
    <div style="font-size:8pt; color:#6b7280; margin-top:2mm;">
        ⚠️ La TVA déductible doit être complétée par le contribuable selon ses charges déductibles (factures fournisseurs, etc.).
    </div>
</div>

<div class="dgi-frame">
    <div class="dgi-label">▣ CALCUL DE LA TVA NETTE</div>
    <table class="compute">
        <tr>
            <td>TVA collectée nette des avoirs</td>
            <td class="right">{$money($data['tva_collectee'] - $data['avoirs_tva'])} MAD</td>
        </tr>
        <tr class="deduction">
            <td>− TVA déductible</td>
            <td class="right">- {$money($data['tva_deductible'])} MAD</td>
        </tr>
        <tr class="total">
            <td>= TVA NETTE</td>
            <td class="right">{$money($data['tva_nette'])} MAD</td>
        </tr>
    </table>

    $verdict
</div>

<div class="notice">
    📋 <strong>Document pré-rempli automatiquement par CabExpert</strong> à partir des factures saisies.
    À vérifier et compléter (TVA déductible) avant transmission à la DGI via le portail SIMPL-IS / SIMPL-TVA.
    Date limite de dépôt : <strong>20 du mois suivant</strong> (déclaration mensuelle) ou <strong>20 du mois suivant le trimestre</strong> (déclaration trimestrielle).
</div>

<div class="signature">
    <div class="col">
        <div class="col-label">Cachet et signature du contribuable :</div>
        <div style="border-bottom: 0.5pt solid #6b7280; padding-top:10mm;"></div>
        <div style="font-size:8pt; color:#6b7280; padding-top:1mm;">Date :</div>
    </div>
    <div class="col">
        <div class="col-label">Cabinet émetteur :</div>
        <strong>{$h($cabinet['name'] ?? '')}</strong><br>
        <span style="font-size:8pt; color:#6b7280;">
            {$h($cabinet['phone'] ?? '')}<br>
            {$h($cabinet['email'] ?? '')}<br>
            ICE: {$h($cabinet['ice'] ?? '—')}
        </span>
    </div>
</div>

<div class="footer-pdf">Document généré par CabExpert le {$h(date('d/m/Y H:i'))}</div>

</body>
</html>
HTML;
    }
}
