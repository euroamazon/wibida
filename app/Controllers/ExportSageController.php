<?php
/**
 * CabExpert — Export comptable Sage Maroc + Stats DGI (Vague 4).
 */
class ExportSageController
{
    /**
     * Page Export.
     */
    public function index(): void
    {
        $cabinetId = currentCabinetId();
        $tab = 'export';

        // Charger settings comptables
        $exporter = new SageExporter($cabinetId);

        // Statistiques rapides : nb factures non exportables (brouillon)
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT
            SUM(CASE WHEN locked_at IS NOT NULL AND status != 'annulee' THEN 1 ELSE 0 END) AS exportable,
            SUM(CASE WHEN status = 'brouillon' THEN 1 ELSE 0 END) AS drafts,
            SUM(CASE WHEN status = 'annulee' THEN 1 ELSE 0 END) AS cancelled
            FROM invoices WHERE cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $stats = $stmt->fetch() ?: [];

        // Comptes paramétrés
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings
            WHERE cabinet_id = ? AND `group` = 'comptabilite'");
        $stmt->execute([$cabinetId]);
        $accountSettings = [];
        foreach ($stmt->fetchAll() as $r) {
            $accountSettings[$r['setting_key']] = $r['setting_value'];
        }

        $pageTitle = 'Export comptable';
        ob_start();
        include APP_PATH . '/Views/facturation/export.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Téléchargement CSV Sage.
     */
    public function downloadSage(): void
    {
        $cabinetId = currentCabinetId();
        $dateFrom = trim(input('date_from', ''));
        $dateTo = trim(input('date_to', ''));
        $includePayments = !empty($_GET['include_payments']) || !empty($_POST['include_payments']);

        if (!$dateFrom || !$dateTo) {
            flash('error', 'Période obligatoire.');
            redirect('/facturation/export');
        }

        $exporter = new SageExporter($cabinetId);

        Audit::log('sage_exported', 'export', null);

        $exporter->streamCsv($dateFrom, $dateTo, [
            'include_payments' => $includePayments,
            'only_locked'      => true,
        ]);
    }

    /**
     * Téléchargement Livre Journal.
     */
    public function downloadLivreJournal(): void
    {
        $cabinetId = currentCabinetId();
        $dateFrom = trim(input('date_from', ''));
        $dateTo = trim(input('date_to', ''));

        if (!$dateFrom || !$dateTo) {
            flash('error', 'Période obligatoire.');
            redirect('/facturation/export');
        }

        $exporter = new SageExporter($cabinetId);

        Audit::log('livre_journal_exported', 'export', null);

        $exporter->streamLivreJournal($dateFrom, $dateTo);
    }

    /**
     * Stats TVA (pour déclaration DGI).
     */
    public function tvaStats(): void
    {
        $cabinetId = currentCabinetId();
        $dateFrom = trim(input('date_from', date('Y-m-01')));
        $dateTo = trim(input('date_to', date('Y-m-t')));

        $exporter = new SageExporter($cabinetId);
        $breakdown = $exporter->tvaBreakdown($dateFrom, $dateTo);

        // Format CSV
        $filename = 'ventilation_tva_' . $dateFrom . '_' . $dateTo . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');

        $output = fopen('php://output', 'w');
        fwrite($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, ['Taux TVA', 'Base HT (MAD)', 'TVA collectée (MAD)', 'TTC (MAD)'], ';', '"', '\\');

        $totalHt = 0;
        $totalTva = 0;

        foreach ($breakdown as $row) {
            $ht = (float)$row['base_ht'];
            $tva = (float)$row['tva'];
            fputcsv($output, [
                number_format((float)$row['tva_rate'], 0) . '%',
                number_format($ht, 2, ',', ' '),
                number_format($tva, 2, ',', ' '),
                number_format($ht + $tva, 2, ',', ' '),
            ], ';', '"', '\\');
            $totalHt += $ht;
            $totalTva += $tva;
        }

        fputcsv($output, ['TOTAL',
            number_format($totalHt, 2, ',', ' '),
            number_format($totalTva, 2, ',', ' '),
            number_format($totalHt + $totalTva, 2, ',', ' '),
        ], ';', '"', '\\');

        fclose($output);

        Audit::log('tva_stats_exported', 'export', null);
        exit;
    }
}
