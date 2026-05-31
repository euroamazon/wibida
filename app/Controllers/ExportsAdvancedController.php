<?php

class ExportsAdvancedController
{
    /**
     * Page d'accueil — UI de sélection des exports.
     * GET /exports/advanced
     */
    public function index(): void
    {
        if (!Auth::check()) redirect('/login');

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Si l'utilisateur n'est pas dans un cabinet (super-admin platform), redirection
        if (!$cabinetId) {
            flash('error', "Cette page est accessible depuis un cabinet uniquement.");
            redirect('/dashboard');
        }

        // Charger la liste des clients pour les selectors
        $clients = [];
        try {
            $stmt = $db->prepare("
                SELECT id, name, ref FROM clients
                 WHERE cabinet_id = ? AND deleted_at IS NULL
              ORDER BY name ASC
            ");
            $stmt->execute([$cabinetId]);
            $clients = $stmt->fetchAll();
        } catch (Exception $e) {
            error_log('ExportsAdvanced: clients load failed: ' . $e->getMessage());
        }

        // Charger la liste des factures (pour le selector PDF facture moderne)
        $invoices = [];
        try {
            $stmt = $db->prepare("
                SELECT i.id, i.ref, i.date, i.total_ttc, c.name AS client_name
                  FROM invoices i
                  LEFT JOIN clients c ON c.id = i.client_id
                 WHERE i.cabinet_id = ?
                   AND i.deleted_at IS NULL
                   AND i.status NOT IN ('brouillon', 'draft')
              ORDER BY i.date DESC, i.id DESC
                 LIMIT 100
            ");
            $stmt->execute([$cabinetId]);
            $invoices = $stmt->fetchAll();
        } catch (Exception $e) {
            error_log('ExportsAdvanced: invoices load failed: ' . $e->getMessage());
        }

        // Stats rapides
        $totalFactures = 0;
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM invoices WHERE cabinet_id = ? AND deleted_at IS NULL AND status NOT IN ('brouillon','draft')");
            $stmt->execute([$cabinetId]);
            $totalFactures = (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            error_log('ExportsAdvanced: stats failed: ' . $e->getMessage());
        }

        $currentYear = (int)date('Y');
        $currentUser = currentUser();
        $title = 'Exports avancés';

        view('exports/advanced', [
            'clients' => $clients,
            'invoices' => $invoices,
            'totalFactures' => $totalFactures,
            'currentYear' => $currentYear,
            'currentUser' => $currentUser,
            'title' => $title,
        ]);
    }

    /**
     * PDF facture moderne (alternatif au standard).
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
            redirect('/facturation');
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

        // Settings cabinet (TVA, IBAN, etc.)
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
            redirect('/exports/advanced');
        }

        $mode = $modeParam === 'download'
            ? ClientStatementPdf::MODE_DOWNLOAD
            : ClientStatementPdf::MODE_INLINE;

        require_once APP_PATH . '/Helpers/ClientStatementPdf.php';
        try {
            ClientStatementPdf::generate($clientId, $cabinetId, $from, $to, $mode);
        } catch (Exception $e) {
            flash('error', 'Erreur génération relevé : ' . $e->getMessage());
            redirect('/exports/advanced');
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
            SELECT
                COUNT(*) AS nb_factures,
                COALESCE(SUM(CASE WHEN type='avoir' THEN -total_ttc ELSE total_ttc END), 0) AS ca_ttc,
                COALESCE(SUM(CASE WHEN type='avoir' THEN -total_ht ELSE total_ht END), 0) AS ca_ht,
                COALESCE(SUM(amount_paid), 0) AS encaisse
              FROM invoices i
             WHERE cabinet_id = ?
               AND deleted_at IS NULL
               AND status NOT IN ('brouillon','draft')
               AND YEAR(date) = ?
               $clientFilter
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

        // Feuille 2 : Factures détaillées
        $stmt = $db->prepare("
            SELECT i.ref, i.date, i.due_date, c.name AS client_name,
                   i.type, i.status, i.total_ht, i.total_ttc, i.amount_paid,
                   (i.total_ttc - COALESCE(i.amount_paid, 0)) AS reste,
                   COALESCE(i.object_text, '') AS objet
              FROM invoices i
              LEFT JOIN clients c ON c.id = i.client_id
             WHERE i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status NOT IN ('brouillon','draft')
               AND YEAR(i.date) = ?
               $clientFilter
          ORDER BY i.date DESC, i.id DESC
        ");
        $stmt->execute([$cabinetId, $year]);
        $factures = $stmt->fetchAll();

        $factureRows = [
            ['Référence', 'Date', 'Échéance', 'Client', 'Type', 'Statut', 'HT', 'TTC', 'Encaissé', 'Reste', 'Objet']
        ];
        foreach ($factures as $f) {
            $factureRows[] = [
                $f['ref'], $f['date'], $f['due_date'] ?: '', $f['client_name'] ?: '',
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

        $paiementRows = [
            ['Date', 'Facture', 'Client', 'Montant', 'Méthode', 'Référence', 'Notes']
        ];
        foreach ($paiements as $p) {
            $paiementRows[] = [
                $p['date'], $p['invoice_ref'], $p['client_name'] ?: '',
                (float)$p['amount'],
                $p['method'] ?: '',
                $p['reference'] ?: '',
                $p['notes'] ?: '',
            ];
        }
        $xls->addSheet('Paiements', $paiementRows, ['col_widths' => [12, 14, 28, 12, 14, 18, 30]]);

        // Feuille 4 : Détail TVA par taux
        $stmt = $db->prepare("
            SELECT YEAR(i.date) AS annee, MONTH(i.date) AS mois,
                   ii.tva_rate AS taux,
                   COUNT(DISTINCT i.id) AS nb_factures,
                   SUM(ii.total_ht_after_discount) AS base_ht,
                   SUM(ii.tva_amount) AS montant_tva
              FROM invoice_items ii
              JOIN invoices i ON i.id = ii.invoice_id
             WHERE i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status NOT IN ('brouillon','draft')
               AND YEAR(i.date) = ?
               $clientFilter
          GROUP BY YEAR(i.date), MONTH(i.date), ii.tva_rate
          ORDER BY annee, mois, taux
        ");
        $stmt->execute([$cabinetId, $year]);
        $tva = $stmt->fetchAll();

        $tvaRows = [
            ['Année', 'Mois', 'Taux TVA (%)', 'Nb factures', 'Base HT', 'Montant TVA']
        ];
        foreach ($tva as $t) {
            $tvaRows[] = [
                (int)$t['annee'], (int)$t['mois'], (float)$t['taux'],
                (int)$t['nb_factures'], (float)$t['base_ht'], (float)$t['montant_tva'],
            ];
        }
        $xls->addSheet('TVA', $tvaRows, ['col_widths' => [10, 8, 14, 14, 14, 14]]);

        // Feuille 5 : Top clients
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
                       AND YEAR(i.date) = ?
                 WHERE c.cabinet_id = ? AND c.deleted_at IS NULL
              GROUP BY c.id
              ORDER BY ca_ttc DESC
            ");
            $stmt->execute([$year, $cabinetId]);
            $tops = $stmt->fetchAll();

            $topRows = [
                ['Client', 'ICE', 'Email', 'Nb factures', 'CA TTC', 'Encaissé', 'Restant dû']
            ];
            foreach ($tops as $t) {
                $topRows[] = [
                    $t['name'], $t['ice'] ?: '', $t['email'] ?: '',
                    (int)$t['nb_factures'], (float)$t['ca_ttc'],
                    (float)$t['encaisse'], (float)$t['ca_ttc'] - (float)$t['encaisse'],
                ];
            }
            $xls->addSheet('Top Clients', $topRows, ['col_widths' => [28, 16, 28, 12, 14, 14, 14]]);
        }

        // Téléchargement
        $suffix = $clientId ? "_client{$clientId}" : '';
        $filename = "Export_CabExpert_{$year}{$suffix}.xlsx";
        $xls->download($filename);
    }

    /**
     * Déclaration TVA pré-remplie.
     * GET /exports/tva-declaration?client_id=X&year=2026&period=M01&mode=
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
            redirect('/exports/advanced');
        }

        $mode = $modeParam === 'download'
            ? TvaDeclarationPdf::MODE_DOWNLOAD
            : TvaDeclarationPdf::MODE_INLINE;

        require_once APP_PATH . '/Helpers/TvaDeclarationPdf.php';
        try {
            TvaDeclarationPdf::generate($clientId, $cabinetId, $year, $period, $mode);
        } catch (Exception $e) {
            flash('error', 'Erreur déclaration TVA : ' . $e->getMessage());
            redirect('/exports/advanced');
        }
    }

    /**
     * Bilan annuel PDF.
     * GET /exports/rapport-annuel?year=2026&client_id=0|X&mode=
     */
    public function rapportAnnuel(): void
    {
        if (!Auth::check()) redirect('/login');

        $cabinetId = currentCabinetId();
        $year = (int)($_GET['year'] ?? date('Y'));
        $clientId = (int)($_GET['client_id'] ?? 0) ?: null;
        $modeParam = strtolower(input('mode', 'inline'));

        $mode = $modeParam === 'download'
            ? RapportAnnuelPdf::MODE_DOWNLOAD
            : RapportAnnuelPdf::MODE_INLINE;

        require_once APP_PATH . '/Helpers/RapportAnnuelPdf.php';
        try {
            RapportAnnuelPdf::generate($cabinetId, $year, $clientId, $mode);
        } catch (Exception $e) {
            flash('error', 'Erreur rapport annuel : ' . $e->getMessage());
            redirect('/exports/advanced');
        }
    }

    /**
     * Récupère les settings de facturation du cabinet (footer, IBAN, etc.)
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
