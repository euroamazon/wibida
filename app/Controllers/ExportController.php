<?php

class ExportController
{
    public function index(): void
    {
        if (!Auth::check()) redirect('/login');

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $modules = [
            'dossiers' => ['label' => 'Dossiers clients', 'icon' => 'folder'],
            'missions' => ['label' => 'Missions', 'icon' => 'briefcase'],
            'taches' => ['label' => 'Tâches', 'icon' => 'check-square'],
            'clients' => ['label' => 'Clients', 'icon' => 'users'],
            'invoices' => ['label' => 'Factures', 'icon' => 'file-text'],
            'timesheet' => ['label' => 'Feuilles de temps', 'icon' => 'clock'],
            'pieces' => ['label' => 'Pièces comptables', 'icon' => 'file'],
            'users' => ['label' => 'Utilisateurs', 'icon' => 'user'],
        ];

        // Pour la section "Exports avancés" : clients + factures
        $clients = [];
        $invoices = [];
        $totalFactures = 0;

        if ($cabinetId) {
            try {
                $stmt = $db->prepare("SELECT id, name, ref FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY name ASC");
                $stmt->execute([$cabinetId]);
                $clients = $stmt->fetchAll();

                $stmt = $db->prepare("
                    SELECT i.id, i.ref, i.date_emission, i.total_ttc, c.name AS client_name
                      FROM invoices i
                      LEFT JOIN clients c ON c.id = i.client_id
                     WHERE i.cabinet_id = ? AND i.deleted_at IS NULL
                       AND i.status NOT IN ('brouillon','draft')
                  ORDER BY i.date_emission DESC, i.id DESC LIMIT 100
                ");
                $stmt->execute([$cabinetId]);
                $invoices = $stmt->fetchAll();

                $stmt = $db->prepare("SELECT COUNT(*) FROM invoices WHERE cabinet_id = ? AND deleted_at IS NULL AND status NOT IN ('brouillon','draft')");
                $stmt->execute([$cabinetId]);
                $totalFactures = (int)$stmt->fetchColumn();
            } catch (Exception $e) {
                error_log('Exports index: ' . $e->getMessage());
            }
        }

        $currentYear = (int)date('Y');
        // Onglet actif via paramètre ?tab=
        $activeTab = input('tab', 'rapide');
        if (!in_array($activeTab, ['rapide', 'avance'], true)) $activeTab = 'rapide';

        $pageTitle = 'Exports';
        ob_start();
        include APP_PATH . '/Views/exports/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function download(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $module = input('module', '');
        $format = input('format', 'csv');  // csv | xlsx

        $exportMap = $this->getExportMap();

        if (!isset($exportMap[$module])) {
            flash('error', 'Module d\'export invalide.');
            redirect('/exports');
        }

        $config = $exportMap[$module];
        $stmt = $db->prepare($config['sql']);
        $stmt->execute([$cabinetId]);
        $rows = $stmt->fetchAll();

        // Transformer les rows en tableaux indexés (sans clés nommées)
        $dataRows = array_map(fn($r) => array_values($r), $rows);

        Audit::log('export_downloaded', 'export', null, null, ['module' => $module, 'format' => $format, 'count' => count($rows)]);

        if ($format === 'xlsx' || $format === 'excel') {
            $this->downloadXlsx($module, $config['headers'], $dataRows, $config['label'] ?? ucfirst($module));
        } else {
            $this->downloadCsv($module, $config['headers'], $dataRows);
        }
    }

    /**
     * Définition centrale des exports (utilisée aussi par d'autres contrôleurs potentiellement).
     */
    private function getExportMap(): array
    {
        return [
            'dossiers' => [
                'label' => 'Dossiers',
                'sql' => "SELECT d.ref, d.label, c.name as client, d.sector, d.status, d.created_at FROM dossiers d LEFT JOIN clients c ON d.client_id = c.id WHERE d.cabinet_id = ? AND d.deleted_at IS NULL ORDER BY d.ref",
                'headers' => ['Référence', 'Intitulé', 'Client', 'Secteur', 'Statut', 'Créé le'],
            ],
            'missions' => [
                'label' => 'Missions',
                'sql' => "SELECT m.ref, m.label, d.label as dossier, n.name as nature, m.status, m.due_date, m.created_at FROM missions m LEFT JOIN dossiers d ON m.dossier_id = d.id LEFT JOIN natures n ON m.nature_id = n.id WHERE m.cabinet_id = ? AND m.deleted_at IS NULL ORDER BY m.ref",
                'headers' => ['Référence', 'Intitulé', 'Dossier', 'Nature', 'Statut', 'Échéance', 'Créé le'],
            ],
            'taches' => [
                'label' => 'Tâches',
                'sql' => "SELECT t.label, m.label as mission, t.status, t.priority, t.due_date, u.first_name, u.last_name FROM taches t LEFT JOIN missions m ON t.mission_id = m.id LEFT JOIN users u ON t.assigned_to = u.id WHERE t.cabinet_id = ? AND t.deleted_at IS NULL ORDER BY t.due_date",
                'headers' => ['Tâche', 'Mission', 'Statut', 'Priorité', 'Échéance', 'Prénom', 'Nom'],
            ],
            'clients' => [
                'label' => 'Clients',
                'sql' => "SELECT name, email, phone, ice, rc, city, status FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY name",
                'headers' => ['Nom', 'Email', 'Téléphone', 'ICE', 'RC', 'Ville', 'Statut'],
            ],
            'invoices' => [
                'label' => 'Factures',
                'sql' => "SELECT i.ref, c.name as client, i.subtotal_ht, i.tva_amount, i.total_ttc, i.status, i.date_emission, i.date_echeance FROM invoices i LEFT JOIN clients c ON i.client_id = c.id WHERE i.cabinet_id = ? AND i.deleted_at IS NULL ORDER BY i.date_emission DESC",
                'headers' => ['Référence', 'Client', 'Total HT', 'TVA', 'Total TTC', 'Statut', 'Date', 'Échéance'],
            ],
            'timesheet' => [
                'label' => 'Feuilles de temps',
                'sql' => "SELECT u.first_name, u.last_name, ts.date, ts.hours, ts.description, t.label as tache FROM timesheets ts LEFT JOIN users u ON ts.user_id = u.id LEFT JOIN taches t ON ts.tache_id = t.id WHERE ts.cabinet_id = ? ORDER BY ts.date DESC",
                'headers' => ['Prénom', 'Nom', 'Date', 'Heures', 'Description', 'Tâche'],
            ],
            'pieces' => [
                'label' => 'Pièces comptables',
                'sql' => "SELECT p.ref, p.label, p.type, d.label as dossier, p.amount, p.status, p.date FROM pieces_comptables p LEFT JOIN dossiers d ON p.dossier_id = d.id WHERE p.cabinet_id = ? ORDER BY p.date DESC",
                'headers' => ['Référence', 'Libellé', 'Type', 'Dossier', 'Montant', 'Statut', 'Date'],
            ],
            'users' => [
                'label' => 'Utilisateurs',
                'sql' => "SELECT u.first_name, u.last_name, u.email, r.label as role, u.status, u.created_at FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.cabinet_id = ? AND u.deleted_at IS NULL ORDER BY u.first_name",
                'headers' => ['Prénom', 'Nom', 'Email', 'Rôle', 'Statut', 'Créé le'],
            ],
        ];
    }

    /** CSV (legacy, conservé pour rétrocompat). */
    private function downloadCsv(string $module, array $headers, array $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $module . '_' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));   // BOM UTF-8
        fputcsv($out, $headers, ';');
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
        fclose($out);
        exit;
    }

    /** XLSX via XlsxWriter. */
    private function downloadXlsx(string $module, array $headers, array $rows, string $sheetName): void
    {
        $xlsx = new XlsxWriter();
        $xlsx->addSheet($sheetName, $headers, $rows);
        $xlsx->download($module . '_' . date('Y-m-d') . '.xlsx');
    }

    /**
     * Rétrocompat : /exports/advanced → /exports?tab=avance
     */
    public function redirectToAdvanced(): void
    {
        redirect('/exports?tab=avance');
    }

    // =========================================================================
    // EXPORTS AVANCÉS (Lot 2)
    // =========================================================================

    /**
     * PDF facture moderne (alternative au PDF standard).
     * GET /exports/invoice-modern?id=X&mode=download|inline
     */
    public function invoiceModern(): void
    {
        if (!Auth::check()) redirect('/login');

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = (int)($_GET['id'] ?? 0);
        $modeParam = strtolower(input('mode', 'inline'));

        $stmt = $db->prepare("SELECT * FROM invoices WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $cabinetId]);
        $invoice = $stmt->fetch();
        if (!$invoice) {
            flash('error', 'Facture introuvable.');
            redirect('/exports?tab=avance');
        }

        $stmt = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order, id");
        $stmt->execute([$id]);
        $items = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];

        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$invoice['client_id'], $cabinetId]);
        $client = $stmt->fetch() ?: [];

        $settings = $this->getCabinetSettings($cabinetId);

        $mode = $modeParam === 'download'
            ? InvoicePdfModern::MODE_DOWNLOAD
            : InvoicePdfModern::MODE_INLINE;

        require_once APP_PATH . '/Helpers/InvoicePdfModern.php';
        InvoicePdfModern::generate($invoice, $items, $cabinet, $client, $settings, $mode);
    }

    /**
     * Relevé de compte client.
     * GET /exports/client-statement?client_id=X&from=&to=&mode=
     */
    public function clientStatement(): void
    {
        if (!Auth::check()) redirect('/login');

        $cabinetId = currentCabinetId();
        $clientId = (int)($_GET['client_id'] ?? 0);
        $from = input('from', '') ?: null;
        $to = input('to', '') ?: null;
        $modeParam = strtolower(input('mode', 'inline'));

        if (!$clientId) {
            flash('error', 'Client requis.');
            redirect('/exports?tab=avance');
        }

        $mode = $modeParam === 'download'
            ? ClientStatementPdf::MODE_DOWNLOAD
            : ClientStatementPdf::MODE_INLINE;

        require_once APP_PATH . '/Helpers/ClientStatementPdf.php';
        try {
            ClientStatementPdf::generate($clientId, $cabinetId, $from, $to, $mode);
        } catch (Exception $e) {
            flash('error', 'Erreur génération relevé : ' . $e->getMessage());
            redirect('/exports?tab=avance');
        }
    }

    /**
     * Export Excel multi-feuilles.
     * GET /exports/xlsx-full?year=2026&client_id=X|0
     */
    public function xlsxFull(): void
    {
        if (!Auth::check()) redirect('/login');

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $year = (int)($_GET['year'] ?? date('Y'));
        $clientId = (int)($_GET['client_id'] ?? 0);

        require_once APP_PATH . '/Helpers/XlsxExporter.php';
        $xls = new XlsxExporter();

        $clientFilter = $clientId ? "AND i.client_id = " . (int)$clientId : '';

        // Feuille 1 : KPIs
        $stmt = $db->prepare("
            SELECT COUNT(*) AS nb_factures,
                   COALESCE(SUM(CASE WHEN type='avoir' THEN -total_ttc ELSE total_ttc END), 0) AS ca_ttc,
                   COALESCE(SUM(CASE WHEN type='avoir' THEN -subtotal_ht_after_discount ELSE subtotal_ht_after_discount END), 0) AS ca_ht,
                   COALESCE(SUM(amount_paid), 0) AS encaisse
              FROM invoices i
             WHERE cabinet_id = ?
               AND deleted_at IS NULL
               AND status NOT IN ('brouillon','draft')
               AND YEAR(date_emission) = ?
               " . ($clientId ? "AND client_id = " . (int)$clientId : '') . "
        ");
        $stmt->execute([$cabinetId, $year]);
        $kpi = $stmt->fetch() ?: [];

        $kpiRows = [
            ['Indicateur', 'Valeur'],
            ['Année', $year],
            ['Nombre de factures', (int)($kpi['nb_factures'] ?? 0)],
            ['Chiffre d\'affaires HT', (float)($kpi['ca_ht'] ?? 0)],
            ['Chiffre d\'affaires TTC', (float)($kpi['ca_ttc'] ?? 0)],
            ['Total encaissé', (float)($kpi['encaisse'] ?? 0)],
            ['Reste à encaisser', (float)($kpi['ca_ttc'] ?? 0) - (float)($kpi['encaisse'] ?? 0)],
            ['Taux de recouvrement', ($kpi['ca_ttc'] ?? 0) > 0 ? round(($kpi['encaisse'] / $kpi['ca_ttc']) * 100, 1) . '%' : 'N/A'],
        ];
        $xls->addSheet('KPIs', $kpiRows, ['col_widths' => [30, 25]]);

        // Feuille 2 : Factures
        $stmt = $db->prepare("
            SELECT i.ref, i.date_emission, i.date_echeance, c.name AS client_name,
                   i.type, i.status, i.subtotal_ht_after_discount AS total_ht, i.total_ttc, i.amount_paid,
                   (i.total_ttc - COALESCE(i.amount_paid, 0)) AS reste,
                   COALESCE(i.object_text, '') AS objet
              FROM invoices i
              LEFT JOIN clients c ON c.id = i.client_id
             WHERE i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status NOT IN ('brouillon','draft')
               AND YEAR(i.date_emission) = ?
               $clientFilter
          ORDER BY i.date_emission DESC, i.id DESC
        ");
        $stmt->execute([$cabinetId, $year]);
        $factures = $stmt->fetchAll();

        $factureRows = [['Référence', 'Date', 'Échéance', 'Client', 'Type', 'Statut', 'HT', 'TTC', 'Encaissé', 'Reste', 'Objet']];
        foreach ($factures as $f) {
            $factureRows[] = [
                $f['ref'], $f['date_emission'], $f['date_echeance'] ?: '', $f['client_name'] ?: '',
                $f['type'], $f['status'],
                (float)$f['total_ht'], (float)$f['total_ttc'],
                (float)$f['amount_paid'], (float)$f['reste'],
                $f['objet'],
            ];
        }
        $xls->addSheet('Factures', $factureRows, ['col_widths' => [14, 11, 11, 28, 10, 12, 11, 11, 11, 11, 30]]);

        // Feuille 3 : Paiements
        $stmt = $db->prepare("
            SELECT p.date, p.amount, p.method, p.reference, p.notes,
                   i.ref AS invoice_ref, c.name AS client_name
              FROM payments p
              JOIN invoices i ON i.id = p.invoice_id
              LEFT JOIN clients c ON c.id = i.client_id
             WHERE p.cabinet_id = ?
               AND YEAR(p.date) = ?
               " . ($clientId ? "AND i.client_id = " . (int)$clientId : '') . "
          ORDER BY p.date DESC
        ");
        $stmt->execute([$cabinetId, $year]);
        $paiements = $stmt->fetchAll();

        $paiementRows = [['Date', 'Facture', 'Client', 'Montant', 'Méthode', 'Référence', 'Notes']];
        foreach ($paiements as $p) {
            $paiementRows[] = [
                $p['date'], $p['invoice_ref'], $p['client_name'] ?: '',
                (float)$p['amount'], $p['method'] ?: '', $p['reference'] ?: '', $p['notes'] ?: '',
            ];
        }
        $xls->addSheet('Paiements', $paiementRows, ['col_widths' => [12, 14, 28, 12, 14, 18, 30]]);

        // Feuille 4 : TVA
        $stmt = $db->prepare("
            SELECT YEAR(i.date_emission) AS annee, MONTH(i.date_emission) AS mois,
                   ii.tva_rate AS taux,
                   COUNT(DISTINCT i.id) AS nb_factures,
                   SUM(ii.total_ht_after_discount) AS base_ht,
                   SUM(ii.tva_amount) AS montant_tva
              FROM invoice_items ii
              JOIN invoices i ON i.id = ii.invoice_id
             WHERE i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status NOT IN ('brouillon','draft')
               AND YEAR(i.date_emission) = ?
               $clientFilter
          GROUP BY YEAR(i.date_emission), MONTH(i.date_emission), ii.tva_rate
          ORDER BY annee, mois, taux
        ");
        $stmt->execute([$cabinetId, $year]);
        $tva = $stmt->fetchAll();

        $tvaRows = [['Année', 'Mois', 'Taux TVA (%)', 'Nb factures', 'Base HT', 'Montant TVA']];
        foreach ($tva as $t) {
            $tvaRows[] = [(int)$t['annee'], (int)$t['mois'], (float)$t['taux'],
                          (int)$t['nb_factures'], (float)$t['base_ht'], (float)$t['montant_tva']];
        }
        $xls->addSheet('TVA', $tvaRows, ['col_widths' => [10, 8, 14, 14, 14, 14]]);

        // Feuille 5 : Top Clients (si pas filtré sur 1 client)
        if (!$clientId) {
            $stmt = $db->prepare("
                SELECT c.name, c.ice, c.email,
                       COUNT(i.id) AS nb_factures,
                       COALESCE(SUM(CASE WHEN i.type='avoir' THEN -i.total_ttc ELSE i.total_ttc END), 0) AS ca_ttc,
                       COALESCE(SUM(i.amount_paid), 0) AS encaisse
                  FROM clients c
                  LEFT JOIN invoices i ON i.client_id = c.id
                       AND i.deleted_at IS NULL
                       AND i.status NOT IN ('brouillon','draft')
                       AND YEAR(i.date_emission) = ?
                 WHERE c.cabinet_id = ? AND c.deleted_at IS NULL
              GROUP BY c.id
              ORDER BY ca_ttc DESC
            ");
            $stmt->execute([$year, $cabinetId]);
            $tops = $stmt->fetchAll();

            $topRows = [['Client', 'ICE', 'Email', 'Nb factures', 'CA TTC', 'Encaissé', 'Restant dû']];
            foreach ($tops as $t) {
                $topRows[] = [$t['name'], $t['ice'] ?: '', $t['email'] ?: '',
                              (int)$t['nb_factures'], (float)$t['ca_ttc'],
                              (float)$t['encaisse'], (float)$t['ca_ttc'] - (float)$t['encaisse']];
            }
            $xls->addSheet('Top Clients', $topRows, ['col_widths' => [28, 16, 28, 12, 14, 14, 14]]);
        }

        $suffix = $clientId ? "_client{$clientId}" : '';
        $filename = "Export_CabExpert_{$year}{$suffix}.xlsx";
        $xls->download($filename);
    }

    /**
     * Déclaration TVA pré-remplie.
     * GET /exports/tva-declaration?client_id=X&year=2026&period=M01
     */
    public function tvaDeclaration(): void
    {
        if (!Auth::check()) redirect('/login');

        $cabinetId = currentCabinetId();
        $clientId = (int)($_GET['client_id'] ?? 0);
        $year = (int)($_GET['year'] ?? date('Y'));
        $period = input('period', 'M' . date('m'));
        $modeParam = strtolower(input('mode', 'inline'));

        if (!$clientId) {
            flash('error', 'Client requis.');
            redirect('/exports?tab=avance');
        }

        $mode = $modeParam === 'download' ? TvaDeclarationPdf::MODE_DOWNLOAD : TvaDeclarationPdf::MODE_INLINE;

        require_once APP_PATH . '/Helpers/TvaDeclarationPdf.php';
        try {
            TvaDeclarationPdf::generate($clientId, $cabinetId, $year, $period, $mode);
        } catch (Exception $e) {
            flash('error', 'Erreur déclaration TVA : ' . $e->getMessage());
            redirect('/exports?tab=avance');
        }
    }

    /**
     * Bilan annuel PDF.
     * GET /exports/rapport-annuel?year=2026&client_id=0|X
     */
    public function rapportAnnuel(): void
    {
        if (!Auth::check()) redirect('/login');

        $cabinetId = currentCabinetId();
        $year = (int)($_GET['year'] ?? date('Y'));
        $clientId = (int)($_GET['client_id'] ?? 0) ?: null;
        $modeParam = strtolower(input('mode', 'inline'));

        $mode = $modeParam === 'download' ? RapportAnnuelPdf::MODE_DOWNLOAD : RapportAnnuelPdf::MODE_INLINE;

        require_once APP_PATH . '/Helpers/RapportAnnuelPdf.php';
        try {
            RapportAnnuelPdf::generate($cabinetId, $year, $clientId, $mode);
        } catch (Exception $e) {
            flash('error', 'Erreur rapport annuel : ' . $e->getMessage());
            redirect('/exports?tab=avance');
        }
    }

    /**
     * Récupère les settings de facturation du cabinet.
     */
    private function getCabinetSettings(int $cabinetId): array
    {
        $db = Database::getInstance();
        $settings = [];
        try {
            $stmt = $db->prepare("SELECT name, value FROM cabinet_settings WHERE cabinet_id = ?");
            $stmt->execute([$cabinetId]);
            foreach ($stmt->fetchAll() as $row) {
                $settings[$row['name']] = $row['value'];
            }
        } catch (Exception $e) {
            // Table peut ne pas exister
        }
        return $settings;
    }
}
