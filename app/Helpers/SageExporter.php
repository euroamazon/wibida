<?php
/**
 * CabExpert — Export comptable Sage 100c Maroc (Vague 4).
 *
 * Génère un fichier d'écritures comptables au format Sage Compta Maroc.
 * Format : CSV avec séparateur ';' (compatible européen)
 *
 * Plan comptable utilisé : CGNC (Code Général de Normalisation Comptable Marocain)
 *
 * Logique d'écriture pour une facture :
 *   - Compte client (3421 par défaut)         → DÉBIT  (montant TTC)
 *   - Compte ventes (7110 par défaut)         → CRÉDIT (HT)
 *   - Compte TVA collectée (44570 par défaut) → CRÉDIT (TVA)
 *   - Compte RAS (4458 par défaut)            → DÉBIT  (si RAS, réduit le client)
 *   - Compte timbre (6147 par défaut)         → DÉBIT  (si timbre)
 *
 * Pour un avoir : montants inversés (CRÉDIT client, DÉBIT ventes/TVA).
 *
 * Pour un paiement :
 *   - Compte banque ou caisse → DÉBIT  (montant)
 *   - Compte client           → CRÉDIT (lettrage)
 */
class SageExporter
{
    private array $settings;
    private int $cabinetId;

    public function __construct(int $cabinetId)
    {
        $this->cabinetId = $cabinetId;
        $this->settings = $this->loadSettings();
    }

    /**
     * Charge les settings comptables du cabinet.
     */
    private function loadSettings(): array
    {
        $defaults = [
            'compte_ventes'        => '7110',
            'compte_tva_collectee' => '44570',
            'compte_clients'       => '3421',
            'compte_banque'        => '5141',
            'compte_caisse'        => '5161',
            'compte_ras'           => '4458',
            'compte_timbre'        => '6147',
            'compte_remise'        => '7129',
            'journal_ventes'       => 'VTE',
            'journal_banque'       => 'BQ',
        ];

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings
                WHERE cabinet_id = ? AND `group` = 'comptabilite'");
            $stmt->execute([$this->cabinetId]);
            foreach ($stmt->fetchAll() as $r) {
                if (isset($defaults[$r['setting_key']])) {
                    $defaults[$r['setting_key']] = $r['setting_value'];
                }
            }
        } catch (Throwable $e) {
            // ignore, on garde les défauts
        }

        return $defaults;
    }

    /**
     * Génère les écritures comptables pour une période.
     *
     * @param string $dateFrom    Y-m-d
     * @param string $dateTo      Y-m-d
     * @param array  $options     ['include_payments' => bool, 'only_locked' => bool]
     * @return array  Liste des écritures
     */
    public function buildEntries(string $dateFrom, string $dateTo, array $options = []): array
    {
        $entries = [];
        $includePayments = $options['include_payments'] ?? true;
        $onlyLocked = $options['only_locked'] ?? true;

        $db = Database::getInstance();

        // Charger les factures et avoirs verrouillés sur la période
        $sql = "SELECT i.*, c.name AS client_name, c.ice AS client_ice
            FROM invoices i
            LEFT JOIN clients c ON c.id = i.client_id
            WHERE i.cabinet_id = ?
              AND i.deleted_at IS NULL
              AND i.date_emission BETWEEN ? AND ?";

        if ($onlyLocked) {
            $sql .= " AND i.locked_at IS NOT NULL AND i.status != 'annulee'";
        }
        $sql .= " ORDER BY i.date_emission, i.id";

        $stmt = $db->prepare($sql);
        $stmt->execute([$this->cabinetId, $dateFrom, $dateTo]);
        $invoices = $stmt->fetchAll();

        foreach ($invoices as $inv) {
            $entries = array_merge($entries, $this->buildInvoiceEntries($inv));
        }

        // Paiements
        if ($includePayments) {
            $stmtP = $db->prepare("SELECT p.*, i.ref AS invoice_ref, i.client_id, c.name AS client_name, c.ice AS client_ice
                FROM payments p
                JOIN invoices i ON i.id = p.invoice_id
                LEFT JOIN clients c ON c.id = i.client_id
                WHERE p.cabinet_id = ?
                  AND p.date BETWEEN ? AND ?
                  AND i.deleted_at IS NULL
                ORDER BY p.date, p.id");
            $stmtP->execute([$this->cabinetId, $dateFrom, $dateTo]);
            $payments = $stmtP->fetchAll();

            foreach ($payments as $pay) {
                $entries = array_merge($entries, $this->buildPaymentEntries($pay));
            }
        }

        return $entries;
    }

    /**
     * Construit les écritures comptables pour une facture.
     */
    private function buildInvoiceEntries(array $invoice): array
    {
        $entries = [];
        $isAvoir = ($invoice['type'] ?? 'facture') === 'avoir';
        $sign = $isAvoir ? -1 : 1;

        $journal = $this->settings['journal_ventes'];
        $date = self::formatDateSage($invoice['date_emission']);
        $piece = $invoice['ref'];
        $clientNum = $this->buildClientNumber((int)$invoice['client_id'], $invoice['client_ice'] ?? '');
        $clientName = $invoice['client_name'] ?? 'Client inconnu';
        $libelle = ($isAvoir ? 'Avoir ' : 'Facture ') . $piece . ' - ' . substr($clientName, 0, 50);

        $totalTtc = (float)$invoice['total_ttc'] * $sign;
        $totalNet = (float)$invoice['total_net'] * $sign;
        $tvaAmount = (float)$invoice['tva_amount'] * $sign;
        $rasAmount = (float)($invoice['ras_amount'] ?? 0) * $sign;
        $stampAmount = (float)($invoice['stamp_amount'] ?? 0) * $sign;
        $subtotalHt = (float)$invoice['subtotal_ht_after_discount'] * $sign;

        if ($subtotalHt == 0) {
            $subtotalHt = (float)$invoice['subtotal_ht'] * $sign;
        }

        // 1) Client (3421) — DÉBIT du Net à payer
        $entries[] = [
            'JournalCode' => $journal,
            'Date'        => $date,
            'PieceRef'    => $piece,
            'CompteNum'   => $this->settings['compte_clients'],
            'CompteAux'   => $clientNum,
            'Libelle'     => $libelle,
            'Debit'       => $isAvoir ? 0 : abs($totalNet),
            'Credit'      => $isAvoir ? abs($totalNet) : 0,
            'TypeTVA'     => '',
        ];

        // 2) Ventes HT (7110) — CRÉDIT du HT
        $tvaRateLabel = $invoice['tva_rate'] > 0 ? 'TVA' . (int)$invoice['tva_rate'] : '';
        $entries[] = [
            'JournalCode' => $journal,
            'Date'        => $date,
            'PieceRef'    => $piece,
            'CompteNum'   => $this->settings['compte_ventes'],
            'CompteAux'   => '',
            'Libelle'     => $libelle . ' (HT)',
            'Debit'       => $isAvoir ? abs($subtotalHt) : 0,
            'Credit'      => $isAvoir ? 0 : abs($subtotalHt),
            'TypeTVA'     => $tvaRateLabel,
        ];

        // 3) TVA collectée (44570) — CRÉDIT de la TVA
        if ($tvaAmount != 0) {
            $entries[] = [
                'JournalCode' => $journal,
                'Date'        => $date,
                'PieceRef'    => $piece,
                'CompteNum'   => $this->settings['compte_tva_collectee'],
                'CompteAux'   => '',
                'Libelle'     => $libelle . ' (TVA)',
                'Debit'       => $isAvoir ? abs($tvaAmount) : 0,
                'Credit'      => $isAvoir ? 0 : abs($tvaAmount),
                'TypeTVA'     => '',
            ];
        }

        // 4) RAS (4458) — DÉBIT (réduit le client)
        if ($rasAmount != 0) {
            $entries[] = [
                'JournalCode' => $journal,
                'Date'        => $date,
                'PieceRef'    => $piece,
                'CompteNum'   => $this->settings['compte_ras'],
                'CompteAux'   => '',
                'Libelle'     => $libelle . ' (RAS)',
                'Debit'       => $isAvoir ? 0 : abs($rasAmount),
                'Credit'      => $isAvoir ? abs($rasAmount) : 0,
                'TypeTVA'     => '',
            ];
        }

        // 5) Timbre fiscal (6147) — DÉBIT (charge)
        if ($stampAmount != 0) {
            $entries[] = [
                'JournalCode' => $journal,
                'Date'        => $date,
                'PieceRef'    => $piece,
                'CompteNum'   => $this->settings['compte_timbre'],
                'CompteAux'   => '',
                'Libelle'     => $libelle . ' (Timbre)',
                'Debit'       => $isAvoir ? 0 : abs($stampAmount),
                'Credit'      => $isAvoir ? abs($stampAmount) : 0,
                'TypeTVA'     => '',
            ];
        }

        return $entries;
    }

    /**
     * Construit les écritures pour un paiement.
     */
    private function buildPaymentEntries(array $payment): array
    {
        $journal = $this->settings['journal_banque'];
        $date = self::formatDateSage($payment['date']);
        $piece = $payment['reference'] ?: ('PAY-' . $payment['id']);
        $clientNum = $this->buildClientNumber((int)$payment['client_id'], $payment['client_ice'] ?? '');
        $clientName = $payment['client_name'] ?? '';
        $invoiceRef = $payment['invoice_ref'] ?? '';
        $libelle = "Règlement $invoiceRef - " . substr($clientName, 0, 40);

        $compteContrepartie = match($payment['method']) {
            'especes' => $this->settings['compte_caisse'],
            default   => $this->settings['compte_banque'],
        };

        $amount = (float)$payment['amount'];

        return [
            // Banque/Caisse — DÉBIT
            [
                'JournalCode' => $journal,
                'Date'        => $date,
                'PieceRef'    => $piece,
                'CompteNum'   => $compteContrepartie,
                'CompteAux'   => '',
                'Libelle'     => $libelle,
                'Debit'       => abs($amount),
                'Credit'      => 0,
                'TypeTVA'     => '',
            ],
            // Client — CRÉDIT (lettrage)
            [
                'JournalCode' => $journal,
                'Date'        => $date,
                'PieceRef'    => $piece,
                'CompteNum'   => $this->settings['compte_clients'],
                'CompteAux'   => $clientNum,
                'Libelle'     => $libelle,
                'Debit'       => 0,
                'Credit'      => abs($amount),
                'TypeTVA'     => '',
            ],
        ];
    }

    /**
     * Génère un numéro de compte auxiliaire client.
     * Format : C001, C002, etc. — basé sur l'ID du client (padding 4)
     */
    private function buildClientNumber(int $clientId, string $ice = ''): string
    {
        return 'C' . str_pad((string)$clientId, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Format Sage : DD/MM/YYYY
     */
    private static function formatDateSage(string $date): string
    {
        $ts = strtotime($date);
        return $ts ? date('d/m/Y', $ts) : $date;
    }

    /**
     * Génère le CSV (string) prêt à téléchargement.
     */
    public function toCsv(string $dateFrom, string $dateTo, array $options = []): string
    {
        $entries = $this->buildEntries($dateFrom, $dateTo, $options);

        $output = fopen('php://temp', 'r+');

        // BOM UTF-8 pour Excel
        fwrite($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // En-têtes
        fputcsv($output, [
            'JournalCode', 'Date', 'PieceRef', 'CompteNum', 'CompteAux',
            'Libelle', 'Debit', 'Credit', 'TypeTVA',
        ], ';', '"', '\\');

        foreach ($entries as $entry) {
            fputcsv($output, [
                $entry['JournalCode'],
                $entry['Date'],
                $entry['PieceRef'],
                $entry['CompteNum'],
                $entry['CompteAux'],
                $entry['Libelle'],
                number_format($entry['Debit'], 2, ',', ''),
                number_format($entry['Credit'], 2, ',', ''),
                $entry['TypeTVA'],
            ], ';', '"', '\\');
        }

        rewind($output);
        $content = stream_get_contents($output);
        fclose($output);

        return $content;
    }

    /**
     * Streaming HTTP du CSV vers le navigateur.
     */
    public function streamCsv(string $dateFrom, string $dateTo, array $options = []): void
    {
        $filename = 'sage_export_' . $dateFrom . '_' . $dateTo . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');

        echo $this->toCsv($dateFrom, $dateTo, $options);
        exit;
    }

    /**
     * Calcule la ventilation TVA pour une période (pour déclaration DGI).
     */
    public function tvaBreakdown(string $dateFrom, string $dateTo): array
    {
        $db = Database::getInstance();

        // Pour chaque facture verrouillée + ses items, agréger par taux TVA
        $stmt = $db->prepare("SELECT
                ii.tva_rate,
                SUM(CASE WHEN i.type = 'avoir' THEN -ii.total_ht_after_discount ELSE ii.total_ht_after_discount END) AS base_ht,
                SUM(CASE WHEN i.type = 'avoir' THEN -ii.tva_amount ELSE ii.tva_amount END) AS tva
            FROM invoices i
            JOIN invoice_items ii ON ii.invoice_id = i.id
            WHERE i.cabinet_id = ?
              AND i.deleted_at IS NULL
              AND i.locked_at IS NOT NULL
              AND i.status != 'annulee'
              AND i.date_emission BETWEEN ? AND ?
            GROUP BY ii.tva_rate
            ORDER BY ii.tva_rate DESC");
        $stmt->execute([$this->cabinetId, $dateFrom, $dateTo]);

        return $stmt->fetchAll();
    }

    /**
     * Livre journal complet pour une période (CSV).
     */
    public function streamLivreJournal(string $dateFrom, string $dateTo): void
    {
        $entries = $this->buildEntries($dateFrom, $dateTo, ['include_payments' => true, 'only_locked' => true]);

        $filename = 'livre_journal_' . $dateFrom . '_' . $dateTo . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');

        $output = fopen('php://output', 'w');
        fwrite($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, [
            'Date', 'Journal', 'Pièce', 'Compte', 'Auxiliaire',
            'Libellé', 'Débit (MAD)', 'Crédit (MAD)',
        ], ';', '"', '\\');

        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($entries as $entry) {
            fputcsv($output, [
                $entry['Date'],
                $entry['JournalCode'],
                $entry['PieceRef'],
                $entry['CompteNum'],
                $entry['CompteAux'],
                $entry['Libelle'],
                number_format($entry['Debit'], 2, ',', ' '),
                number_format($entry['Credit'], 2, ',', ' '),
            ], ';', '"', '\\');

            $totalDebit += $entry['Debit'];
            $totalCredit += $entry['Credit'];
        }

        // Ligne totaux
        fputcsv($output, ['', '', '', '', '', 'TOTAUX',
            number_format($totalDebit, 2, ',', ' '),
            number_format($totalCredit, 2, ',', ' '),
        ], ';', '"', '\\');

        fclose($output);
        exit;
    }
}
