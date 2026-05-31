<?php
/**
 * CabExpert — ClientStatementPdf
 *
 * Génère un relevé de compte client professionnel.
 * Affiche : factures + paiements + soldes par période + récap.
 *
 * Usage :
 *   ClientStatementPdf::generate($clientId, $cabinetId, $dateFrom, $dateTo, $mode);
 */
class ClientStatementPdf
{
    public const MODE_DOWNLOAD = 'D';
    public const MODE_INLINE   = 'I';

    /**
     * Génère le PDF du relevé.
     */
    public static function generate(
        int $clientId,
        int $cabinetId,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        string $mode = self::MODE_DOWNLOAD
    ): void {
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (is_file($autoload)) require_once $autoload;

        if (!class_exists('\\Mpdf\\Mpdf')) {
            header('Content-Type: text/html; charset=utf-8');
            echo self::buildHtml($clientId, $cabinetId, $dateFrom, $dateTo);
            exit;
        }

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

        $html = self::buildHtml($clientId, $cabinetId, $dateFrom, $dateTo, $client, $cabinet);

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $client['name'] ?? 'client');
        $filename = 'releve_' . $safeName . '_' . date('Ymd') . '.pdf';

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavusans',
            'tempDir' => sys_get_temp_dir(),
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 14,
            'margin_bottom' => 16,
        ]);

        $mpdf->SetTitle('Relevé de compte - ' . ($client['name'] ?? ''));
        $mpdf->SetAuthor($cabinet['name'] ?? 'CabExpert');
        $mpdf->WriteHTML($html);
        $mpdf->Output($filename, $mode);
    }

    /**
     * Construit le HTML du relevé.
     */
    private static function buildHtml(int $clientId, int $cabinetId, ?string $dateFrom, ?string $dateTo, ?array $client = null, ?array $cabinet = null): string
    {
        $db = Database::getInstance();

        if (!$client) {
            $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
            $stmt->execute([$clientId, $cabinetId]);
            $client = $stmt->fetch() ?: [];
        }
        if (!$cabinet) {
            $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
            $stmt->execute([$cabinetId]);
            $cabinet = $stmt->fetch() ?: [];
        }

        // Helpers
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $money = fn($v) => number_format((float)$v, 2, ',', ' ');
        $date = function($d) {
            if (empty($d)) return '—';
            $ts = is_numeric($d) ? (int)$d : strtotime($d);
            return $ts ? date('d/m/Y', $ts) : '—';
        };

        // Période par défaut : 12 derniers mois
        $dateFrom = $dateFrom ?: date('Y-m-d', strtotime('-12 months'));
        $dateTo   = $dateTo   ?: date('Y-m-d');

        // Récupérer factures
        $stmt = $db->prepare("
            SELECT i.*, COALESCE(SUM(p.amount), 0) AS paid_amount
              FROM invoices i
              LEFT JOIN payments p ON p.invoice_id = i.id
             WHERE i.client_id = ? AND i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status NOT IN ('brouillon', 'draft')
               AND i.date_emission >= ? AND i.date_emission <= ?
          GROUP BY i.id
          ORDER BY i.date_emission ASC, i.id ASC
        ");
        $stmt->execute([$clientId, $cabinetId, $dateFrom, $dateTo]);
        $invoices = $stmt->fetchAll();

        // Récupérer paiements (pour timeline détaillée)
        $stmt = $db->prepare("
            SELECT p.*, i.ref AS invoice_ref
              FROM payments p
              JOIN invoices i ON i.id = p.invoice_id
             WHERE i.client_id = ? AND p.cabinet_id = ?
               AND p.date >= ? AND p.date <= ?
          ORDER BY p.date ASC, p.id ASC
        ");
        $stmt->execute([$clientId, $cabinetId, $dateFrom, $dateTo]);
        $payments = $stmt->fetchAll();

        // Construire la timeline (factures + paiements en chronologique)
        $timeline = [];
        foreach ($invoices as $inv) {
            $timeline[] = [
                'date' => $inv['date_emission'] ?? $inv['date_emission'] ?? '',
                'type' => 'invoice',
                'data' => $inv,
                'sort' => strtotime($inv['date_emission'] ?? '1970-01-01') . sprintf('%05d', $inv['id']),
            ];
        }
        foreach ($payments as $p) {
            $timeline[] = [
                'date' => $p['date'] ?? '',
                'type' => 'payment',
                'data' => $p,
                'sort' => strtotime($p['date'] ?? '1970-01-01') . sprintf('%05d', $p['id'] + 999999),
            ];
        }
        usort($timeline, fn($a, $b) => $a['sort'] <=> $b['sort']);

        // Calculer le solde courant après chaque opération
        $runningBalance = 0;
        foreach ($timeline as &$item) {
            if ($item['type'] === 'invoice') {
                $isAvoir = ($item['data']['type'] ?? 'facture') === 'avoir';
                $amount = (float)($item['data']['total_ttc'] ?? $item['data']['total'] ?? 0);
                $runningBalance += $isAvoir ? -$amount : $amount;
            } else {
                $runningBalance -= (float)($item['data']['amount'] ?? 0);
            }
            $item['balance'] = $runningBalance;
        }
        unset($item);

        // Totaux
        $totalInvoiced = array_sum(array_map(fn($i) => (($i['type'] ?? 'facture') === 'avoir' ? -1 : 1) * (float)($i['total_ttc'] ?? $i['total'] ?? 0), $invoices));
        $totalPaid = array_sum(array_map(fn($p) => (float)$p['amount'], $payments));
        $balance = $totalInvoiced - $totalPaid;

        // Factures impayées (anciennes)
        $stmt = $db->prepare("
            SELECT i.*, COALESCE(SUM(p.amount), 0) AS paid_amount,
                   DATEDIFF(CURDATE(), i.date_echeance) AS days_overdue
              FROM invoices i
              LEFT JOIN payments p ON p.invoice_id = i.id
             WHERE i.client_id = ? AND i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status NOT IN ('brouillon', 'draft', 'paye', 'paid')
               AND i.date_echeance < CURDATE()
          GROUP BY i.id
          HAVING (i.total_ttc - paid_amount) > 0.01
          ORDER BY i.date_echeance ASC
        ");
        $stmt->execute([$clientId, $cabinetId]);
        $overdue = $stmt->fetchAll();

        $totalOverdue = 0;
        foreach ($overdue as $o) {
            $totalOverdue += (float)($o['total_ttc'] ?? 0) - (float)($o['paid_amount'] ?? 0);
        }

        // HTML
        return self::renderHtml($client, $cabinet, $timeline, $invoices, $payments, $overdue, $totalInvoiced, $totalPaid, $balance, $totalOverdue, $dateFrom, $dateTo, $h, $money, $date);
    }

    /**
     * Génère le HTML final.
     */
    private static function renderHtml(
        array $client, array $cabinet, array $timeline, array $invoices, array $payments,
        array $overdue, float $totalInvoiced, float $totalPaid, float $balance, float $totalOverdue,
        string $dateFrom, string $dateTo, callable $h, callable $money, callable $date
    ): string {
        $colorPrimary = '#1c4a8a';
        $colorAccent = '#c9a84c';
        $balanceColor = $balance > 0 ? '#dc2626' : ($balance < 0 ? '#059669' : '#6b7280');

        $html = <<<HTML
<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<style>
@page { margin: 14mm 12mm 16mm 12mm; }
body { font-family: 'dejavusans', sans-serif; font-size: 9pt; color: #1f2937; line-height: 1.45; }
.bar-top { background: {$colorPrimary}; height: 6mm; width: 100%; margin: -14mm -12mm 6mm -12mm; }
.title-section {
    display: table; width: 100%; margin-bottom: 6mm;
}
.title-left { display: table-cell; vertical-align: top; }
.title-right { display: table-cell; vertical-align: top; text-align: right; }
.title-main {
    font-size: 18pt; font-weight: bold; color: {$colorPrimary};
    margin-bottom: 1mm; letter-spacing: 1px;
}
.title-period {
    font-size: 9pt; color: #6b7280;
}
.cabinet-mini { font-size: 8pt; color: #6b7280; line-height: 1.4; }

.client-box {
    background: #f9fafb;
    border-left: 3pt solid {$colorAccent};
    padding: 4mm 6mm;
    margin: 4mm 0 6mm 0;
    border-radius: 1mm;
}
.client-name { font-size: 13pt; font-weight: bold; color: {$colorPrimary}; margin-bottom: 1mm; }
.client-info { font-size: 9pt; line-height: 1.4; }

.summary-cards {
    display: table; width: 100%; margin: 5mm 0; border-collapse: separate; border-spacing: 4mm 0;
}
.sum-card {
    display: table-cell;
    width: 25%;
    background: #fff;
    border: 1pt solid #e6e8ec;
    padding: 4mm 5mm;
    text-align: center;
    border-radius: 2mm;
}
.sum-card.primary { border-color: {$colorPrimary}; border-width: 2pt; }
.sum-card.danger { border-color: #fca5a5; border-width: 2pt; background: #fff5f5; }
.sum-label {
    font-size: 7.5pt;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 2mm;
}
.sum-value {
    font-size: 14pt;
    font-weight: bold;
    color: {$colorPrimary};
}
.sum-value.danger { color: #dc2626; }
.sum-value.success { color: #059669; }
.sum-sub { font-size: 8pt; color: #9ca3af; margin-top: 1mm; }

h2 {
    color: {$colorPrimary};
    font-size: 11pt;
    margin: 6mm 0 3mm 0;
    padding-bottom: 1mm;
    border-bottom: 1pt solid {$colorAccent};
}

table.timeline, table.overdue-table {
    width: 100%;
    border-collapse: collapse;
    margin: 3mm 0;
}
table.timeline thead th, table.overdue-table thead th {
    background: {$colorPrimary};
    color: #fff;
    padding: 2.5mm 2mm;
    text-align: left;
    font-size: 8pt;
    font-weight: bold;
}
table.timeline thead th.right, table.overdue-table thead th.right { text-align: right; }
table.timeline tbody td, table.overdue-table tbody td {
    padding: 2mm 2mm;
    border-bottom: 0.3pt solid #e6e8ec;
    font-size: 8.5pt;
    vertical-align: top;
}
table.timeline tbody td.right { text-align: right; font-variant-numeric: tabular-nums; }
table.timeline tbody tr.invoice { background: #fdfdfe; }
table.timeline tbody tr.payment { background: #f0fdf4; }
table.timeline tbody tr.payment td { color: #047857; }

.label-tag {
    display: inline-block;
    padding: 0.5mm 2mm;
    border-radius: 2mm;
    font-size: 7pt;
    font-weight: bold;
    letter-spacing: .5px;
}
.tag-paid { background: #d1fae5; color: #065f46; }
.tag-overdue { background: #fee2e2; color: #991b1b; }
.tag-pending { background: #fff4dd; color: #8a5a00; }
.tag-credit { background: #ddd6fe; color: #5b21b6; }

.footer-box {
    margin-top: 8mm; padding-top: 3mm;
    border-top: 0.5pt solid #e6e8ec;
    font-size: 7.5pt; color: #9ca3af; line-height: 1.4; text-align: center;
}

.no-data {
    padding: 8mm; text-align: center; color: #9ca3af; font-size: 9pt;
    background: #f9fafb; border-radius: 2mm;
}
</style>
</head>
<body>

<div class="bar-top"></div>

<div class="title-section">
    <div class="title-left">
        <div class="title-main">RELEVÉ DE COMPTE</div>
        <div class="title-period">Période : du {$h($date($dateFrom))} au {$h($date($dateTo))}</div>
    </div>
    <div class="title-right">
        <div class="cabinet-mini">
            <strong style="color:{$colorPrimary};">{$h($cabinet['name'] ?? 'Cabinet')}</strong><br>
            {$h($cabinet['phone'] ?? '')}<br>
            {$h($cabinet['email'] ?? '')}<br>
            ICE: {$h($cabinet['ice'] ?? '—')}
        </div>
    </div>
</div>

<div class="client-box">
    <div class="client-name">{$h($client['name'] ?? '')}</div>
    <div class="client-info">
        {$h($client['address'] ?? '')} {$h($client['city'] ?? '')}<br>
        {$h($client['email'] ?? '')} · {$h($client['phone'] ?? '')}<br>
        ICE: {$h($client['ice'] ?? '—')} · IF: {$h($client['if'] ?? '—')}
    </div>
</div>

<div class="summary-cards">
    <div class="sum-card primary">
        <div class="sum-label">Total facturé</div>
        <div class="sum-value">{$money($totalInvoiced)}</div>
        <div class="sum-sub">MAD TTC</div>
    </div>
    <div class="sum-card">
        <div class="sum-label">Total réglé</div>
        <div class="sum-value success">{$money($totalPaid)}</div>
        <div class="sum-sub">MAD encaissés</div>
    </div>
    <div class="sum-card">
        <div class="sum-label">Solde actuel</div>
        <div class="sum-value" style="color:{$balanceColor};">{$money($balance)}</div>
        <div class="sum-sub">MAD à régler</div>
    </div>
HTML;

        if ($totalOverdue > 0) {
            $html .= '<div class="sum-card danger"><div class="sum-label">⚠ En retard</div><div class="sum-value danger">' . $money($totalOverdue) . '</div><div class="sum-sub">' . count($overdue) . ' facture(s)</div></div>';
        } else {
            $html .= '<div class="sum-card"><div class="sum-label">✓ À jour</div><div class="sum-value success">0</div><div class="sum-sub">Aucun retard</div></div>';
        }

        $html .= '</div>';

        // Section : Factures en retard (s'il y en a)
        if (count($overdue) > 0) {
            $html .= '<h2>⚠ Factures en retard</h2>';
            $html .= '<table class="overdue-table"><thead><tr><th>Réf.</th><th>Date émission</th><th>Échéance</th><th>Retard</th><th class="right">Total TTC</th><th class="right">Reste dû</th></tr></thead><tbody>';
            foreach ($overdue as $o) {
                $remaining = (float)($o['total_ttc'] ?? 0) - (float)($o['paid_amount'] ?? 0);
                $days = (int)($o['days_overdue'] ?? 0);
                $html .= "<tr>";
                $html .= "<td><strong>" . $h($o['ref']) . "</strong></td>";
                $html .= "<td>" . $h($date($o['date_emission'] ?? '')) . "</td>";
                $html .= "<td>" . $h($date($o['date_echeance'] ?? '')) . "</td>";
                $html .= "<td><span class='label-tag tag-overdue'>{$days} jours</span></td>";
                $html .= "<td class='right'>" . $money($o['total_ttc'] ?? 0) . " MAD</td>";
                $html .= "<td class='right' style='color:#dc2626; font-weight:bold;'>" . $money($remaining) . " MAD</td>";
                $html .= "</tr>";
            }
            $html .= '</tbody></table>';
        }

        // Section : Mouvements
        $html .= '<h2>📋 Mouvements de la période</h2>';

        if (count($timeline) === 0) {
            $html .= '<div class="no-data">Aucun mouvement sur cette période.</div>';
        } else {
            $html .= '<table class="timeline"><thead><tr><th style="width:8%;">Date</th><th style="width:10%;">Type</th><th>Référence / Description</th><th class="right" style="width:14%;">Débit</th><th class="right" style="width:14%;">Crédit</th><th class="right" style="width:14%;">Solde</th></tr></thead><tbody>';

            foreach ($timeline as $item) {
                if ($item['type'] === 'invoice') {
                    $inv = $item['data'];
                    $isAvoir = ($inv['type'] ?? 'facture') === 'avoir';
                    $amount = (float)($inv['total_ttc'] ?? $inv['total'] ?? 0);
                    $debit = $isAvoir ? '—' : $money($amount) . ' MAD';
                    $credit = $isAvoir ? $money($amount) . ' MAD' : '—';
                    $statusClass = match($inv['status'] ?? 'brouillon') {
                        'paid', 'paye'    => 'tag-paid',
                        'overdue'         => 'tag-overdue',
                        'sent', 'envoyee' => 'tag-pending',
                        default           => 'tag-pending',
                    };
                    $statusLabel = match($inv['status'] ?? '') {
                        'paid', 'paye'      => 'Payée',
                        'sent', 'envoyee'   => 'Envoyée',
                        'overdue'           => 'Retard',
                        default => ucfirst($inv['status'] ?? '')
                    };
                    $html .= "<tr class='invoice'>";
                    $html .= "<td>" . $h($date($inv['date_emission'] ?? '')) . "</td>";
                    $html .= "<td>" . ($isAvoir ? '<span class="label-tag tag-credit">Avoir</span>' : 'Facture') . "</td>";
                    $html .= "<td><strong>" . $h($inv['ref']) . "</strong>" . (!empty($inv['object_text']) ? ' — ' . $h($inv['object_text']) : '') . " <span class='label-tag $statusClass'>" . $h($statusLabel) . "</span></td>";
                    $html .= "<td class='right'>$debit</td>";
                    $html .= "<td class='right'>$credit</td>";
                    $html .= "<td class='right'><strong>" . $money($item['balance']) . "</strong></td>";
                    $html .= "</tr>";
                } else {
                    $p = $item['data'];
                    $methodLabel = match($p['method'] ?? '') {
                        'cash', 'especes'  => 'Espèces',
                        'cheque'           => 'Chèque',
                        'virement'         => 'Virement',
                        'carte', 'cb'      => 'CB',
                        default            => $p['method'] ?? 'Paiement'
                    };
                    $html .= "<tr class='payment'>";
                    $html .= "<td>" . $h($date($p['date'] ?? '')) . "</td>";
                    $html .= "<td>Règlement</td>";
                    $html .= "<td>✓ {$h($methodLabel)} sur facture <strong>" . $h($p['invoice_ref'] ?? '') . "</strong>" . (!empty($p['reference']) ? ' (réf. ' . $h($p['reference']) . ')' : '') . "</td>";
                    $html .= "<td class='right'>—</td>";
                    $html .= "<td class='right'><strong>" . $money($p['amount']) . " MAD</strong></td>";
                    $html .= "<td class='right'><strong>" . $money($item['balance']) . "</strong></td>";
                    $html .= "</tr>";
                }
            }
            $html .= '</tbody></table>';
        }

        // Footer
        $generatedAt = date('d/m/Y H:i');
        $html .= "<div class='footer-box'>Document généré le {$generatedAt} par {$h($cabinet['name'] ?? 'CabExpert')} · Pour toute question, contactez-nous à {$h($cabinet['email'] ?? '')}</div>";

        $html .= '</body></html>';
        return $html;
    }
}
