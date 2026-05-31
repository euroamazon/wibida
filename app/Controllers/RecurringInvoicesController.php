<?php
/**
 * CabExpert — Gestion des modèles de factures récurrentes (Vague 4).
 */
class RecurringInvoicesController
{
    /**
     * Liste des modèles récurrents.
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $tab = 'recurring';
        $search = trim(input('search', ''));
        $statusFilter = input('status', '');

        $sql = "SELECT r.*, c.name AS client_name, d.label AS dossier_label,
                u.first_name, u.last_name
                FROM recurring_invoices r
                LEFT JOIN clients c ON c.id = r.client_id
                LEFT JOIN dossiers d ON d.id = r.dossier_id
                LEFT JOIN users u ON u.id = r.created_by
                WHERE r.cabinet_id = ?";
        $params = [$cabinetId];

        if ($search !== '') {
            $sql .= " AND (r.name LIKE ? OR c.name LIKE ?)";
            $params[] = "%$search%"; $params[] = "%$search%";
        }
        if ($statusFilter === 'active') {
            $sql .= " AND r.is_active = 1";
        } elseif ($statusFilter === 'paused') {
            $sql .= " AND r.is_active = 0";
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY r.is_active DESC, r.next_run_date ASC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $models = $stmt->fetchAll();

        // Stats
        $statsStmt = $db->prepare("SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_count,
            SUM(CASE WHEN is_active = 1 AND next_run_date <= CURDATE() THEN 1 ELSE 0 END) AS due_count,
            SUM(total_generated) AS total_invoices_generated
            FROM recurring_invoices WHERE cabinet_id = ?");
        $statsStmt->execute([$cabinetId]);
        $stats = $statsStmt->fetch() ?: [];

        $pageTitle = 'Factures récurrentes';
        ob_start();
        include APP_PATH . '/Views/facturation/recurring/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Page création nouveau modèle.
     */
    public function create(): void
    {
        $cabinetId = currentCabinetId();
        $clients = $this->getClientsList($cabinetId);
        $dossiers = $this->getDossiersList($cabinetId);

        $model = [
            'frequency'         => 'monthly',
            'interval_value'    => 1,
            'next_run_date'     => date('Y-m-d', strtotime('+1 month')),
            'payment_terms_days' => 30,
            'is_active'         => 1,
            'currency'          => 'MAD',
        ];
        $items = [];
        $isCreate = true;

        $pageTitle = 'Nouveau modèle récurrent';
        ob_start();
        include APP_PATH . '/Views/facturation/recurring/edit.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Page édition modèle existant.
     */
    public function edit(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $stmt = $db->prepare("SELECT * FROM recurring_invoices WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        $model = $stmt->fetch();

        if (!$model) {
            flash('error', 'Modèle introuvable.');
            redirect('/facturation/recurring');
        }

        $stmt = $db->prepare("SELECT * FROM recurring_invoice_items WHERE recurring_invoice_id = ? ORDER BY sort_order, id");
        $stmt->execute([$id]);
        $items = $stmt->fetchAll();

        $clients = $this->getClientsList($cabinetId);
        $dossiers = $this->getDossiersList($cabinetId);
        $isCreate = false;

        // Charger les factures déjà générées
        $stmt = $db->prepare("SELECT id, ref, date_emission, total_net, status FROM invoices
            WHERE recurring_invoice_id = ? AND deleted_at IS NULL
            ORDER BY date_emission DESC LIMIT 20");
        $stmt->execute([$id]);
        $generatedInvoices = $stmt->fetchAll();

        $pageTitle = 'Modèle récurrent : ' . $model['name'];
        ob_start();
        include APP_PATH . '/Views/facturation/recurring/edit.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Sauvegarde (create + update).
     */
    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id') ?: null;

        $name = trim(input('name', ''));
        $clientId = inputInt('client_id');
        $dossierId = inputInt('dossier_id') ?: null;
        $objectText = trim(input('object_text', ''));
        $frequency = input('frequency', 'monthly');
        $intervalValue = max(1, inputInt('interval_value', 1));
        $dayOfMonth = $_POST['day_of_month'] ?? null;
        $dayOfMonth = ($dayOfMonth === '' || $dayOfMonth === null) ? null : (int)$dayOfMonth;
        $nextRunDate = trim(input('next_run_date', date('Y-m-d')));
        $endDate = trim(input('end_date', '')) ?: null;
        $paymentTerms = max(0, inputInt('payment_terms_days', 30));
        $autoSendEmail = !empty($_POST['auto_send_email']) ? 1 : 0;
        $autoLock = !empty($_POST['auto_lock']) ? 1 : 0;
        $discountType = input('discount_type', '') ?: null;
        $discountValue = inputFloat('discount_value', 0);
        $rasEnabled = !empty($_POST['ras_enabled']) ? 1 : 0;
        $rasRate = inputFloat('ras_rate', 0);
        $notes = trim(input('notes', ''));
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        // Validation
        if ($name === '' || !$clientId) {
            flash('error', 'Nom et client obligatoires.');
            redirect($id ? "/facturation/recurring/edit?id=$id" : '/facturation/recurring/create');
        }
        if (!in_array($frequency, ['weekly', 'monthly', 'quarterly', 'semestrial', 'yearly'])) {
            flash('error', 'Fréquence invalide.');
            redirect('/facturation/recurring');
        }

        // Lignes
        $items = $this->parseItemsFromPost();
        if (empty($items)) {
            flash('error', 'Au moins une ligne est requise.');
            redirect($id ? "/facturation/recurring/edit?id=$id" : '/facturation/recurring/create');
        }

        $db->beginTransaction();
        try {
            if ($id) {
                // Update
                $stmtCheck = $db->prepare("SELECT 1 FROM recurring_invoices WHERE id = ? AND cabinet_id = ?");
                $stmtCheck->execute([$id, $cabinetId]);
                if (!$stmtCheck->fetch()) throw new RuntimeException('Modèle introuvable.');

                $db->prepare("UPDATE recurring_invoices SET
                    name = ?, client_id = ?, dossier_id = ?, object_text = ?,
                    frequency = ?, interval_value = ?, day_of_month = ?,
                    next_run_date = ?, end_date = ?, payment_terms_days = ?,
                    auto_send_email = ?, auto_lock = ?,
                    discount_type = ?, discount_value = ?,
                    ras_enabled = ?, ras_rate = ?,
                    notes = ?, is_active = ?
                    WHERE id = ? AND cabinet_id = ?")
                    ->execute([
                        $name, $clientId, $dossierId, $objectText ?: null,
                        $frequency, $intervalValue, $dayOfMonth,
                        $nextRunDate, $endDate, $paymentTerms,
                        $autoSendEmail, $autoLock,
                        $discountType, $discountValue,
                        $rasEnabled, $rasRate,
                        $notes, $isActive,
                        $id, $cabinetId,
                    ]);

                $db->prepare("DELETE FROM recurring_invoice_items WHERE recurring_invoice_id = ?")->execute([$id]);
                $auditAction = 'recurring_updated';
            } else {
                // Create
                $db->prepare("INSERT INTO recurring_invoices
                    (cabinet_id, client_id, dossier_id, name, object_text,
                     frequency, interval_value, day_of_month,
                     next_run_date, end_date, payment_terms_days,
                     auto_send_email, auto_lock,
                     discount_type, discount_value,
                     ras_enabled, ras_rate,
                     notes, is_active, created_by)
                    VALUES (?, ?, ?, ?, ?,
                            ?, ?, ?,
                            ?, ?, ?,
                            ?, ?,
                            ?, ?,
                            ?, ?,
                            ?, ?, ?)")
                    ->execute([
                        $cabinetId, $clientId, $dossierId, $name, $objectText ?: null,
                        $frequency, $intervalValue, $dayOfMonth,
                        $nextRunDate, $endDate, $paymentTerms,
                        $autoSendEmail, $autoLock,
                        $discountType, $discountValue,
                        $rasEnabled, $rasRate,
                        $notes, $isActive, Auth::id(),
                    ]);
                $id = (int)$db->lastInsertId();
                $auditAction = 'recurring_created';
            }

            // Insérer items
            $sortOrder = 0;
            foreach ($items as $item) {
                $db->prepare("INSERT INTO recurring_invoice_items
                    (recurring_invoice_id, description, quantity, unit, unit_price, discount_percent, tva_rate, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $id,
                        $item['description'],
                        $item['quantity'],
                        $item['unit'] ?? 'unité',
                        $item['unit_price'],
                        $item['discount_percent'] ?? 0,
                        $item['tva_rate'] ?? 20,
                        $sortOrder++,
                    ]);
            }

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            flash('error', 'Erreur : ' . $e->getMessage());
            redirect('/facturation/recurring');
        }

        Audit::log($auditAction, 'recurring_invoice', $id);
        flash('success', 'Modèle récurrent enregistré.');
        redirect("/facturation/recurring/edit?id=$id");
    }

    /**
     * Active / désactive un modèle.
     */
    public function toggle(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $stmt = $db->prepare("SELECT is_active FROM recurring_invoices WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            flash('error', 'Modèle introuvable.');
            redirect('/facturation/recurring');
        }

        $newState = $current ? 0 : 1;
        $db->prepare("UPDATE recurring_invoices SET is_active = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$newState, $id, $cabinetId]);

        Audit::log('recurring_toggled', 'recurring_invoice', $id);
        flash('success', $newState ? 'Modèle réactivé.' : 'Modèle mis en pause.');
        redirect('/facturation/recurring');
    }

    /**
     * Suppression d'un modèle (les factures déjà générées restent).
     */
    public function delete(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $stmt = $db->prepare("SELECT 1 FROM recurring_invoices WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        if (!$stmt->fetch()) {
            flash('error', 'Modèle introuvable.');
            redirect('/facturation/recurring');
        }

        $db->prepare("DELETE FROM recurring_invoice_items WHERE recurring_invoice_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM recurring_invoices WHERE id = ? AND cabinet_id = ?")->execute([$id, $cabinetId]);

        // Détacher les factures déjà générées (mais on les conserve)
        $db->prepare("UPDATE invoices SET recurring_invoice_id = NULL WHERE recurring_invoice_id = ?")->execute([$id]);

        Audit::log('recurring_deleted', 'recurring_invoice', $id);
        flash('success', 'Modèle supprimé. Les factures déjà générées sont conservées.');
        redirect('/facturation/recurring');
    }

    /**
     * Génération immédiate (manuelle) d'une facture depuis un modèle.
     */
    public function generateNow(): void
    {
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $stmt = Database::getInstance()->prepare("SELECT 1 FROM recurring_invoices WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        if (!$stmt->fetch()) {
            flash('error', 'Modèle introuvable.');
            redirect('/facturation/recurring');
        }

        $result = RecurringEngine::generateInvoice($id);

        if ($result['success']) {
            flash('success', 'Facture générée avec succès.');
            redirect('/facturation/show?id=' . $result['invoice_id']);
        } else {
            flash('error', 'Échec génération : ' . $result['error']);
            redirect("/facturation/recurring/edit?id=$id");
        }
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function parseItemsFromPost(): array
    {
        $descriptions = $_POST['item_description'] ?? [];
        $quantities = $_POST['item_quantity'] ?? [];
        $units = $_POST['item_unit'] ?? [];
        $unitPrices = $_POST['item_unit_price'] ?? [];
        $discountPercents = $_POST['item_discount_percent'] ?? [];
        $tvaRates = $_POST['item_tva_rate'] ?? [];

        $items = [];
        $count = max(count($descriptions), count($quantities), count($unitPrices));

        for ($i = 0; $i < $count; $i++) {
            $desc = trim($descriptions[$i] ?? '');
            $qty = (float)($quantities[$i] ?? 0);
            $price = (float)($unitPrices[$i] ?? 0);
            if ($desc === '' || $qty == 0) continue;

            $items[] = [
                'description'      => $desc,
                'quantity'         => $qty,
                'unit'             => $units[$i] ?? 'unité',
                'unit_price'       => $price,
                'discount_percent' => (float)($discountPercents[$i] ?? 0),
                'tva_rate'         => (float)($tvaRates[$i] ?? 20),
            ];
        }

        return $items;
    }

    private function getClientsList(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND status = 'active' ORDER BY name");
        $stmt->execute([$cabinetId]);
        return $stmt->fetchAll();
    }

    private function getDossiersList(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        return $stmt->fetchAll();
    }
}
