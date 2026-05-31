<?php
/**
 * CabExpert — Controller UI pour les auto-relances.
 *
 * Routes :
 *   GET  /parametrage/auto-relances                → config des 4 niveaux
 *   POST /parametrage/auto-relances/save           → sauvegarde des règles
 *   GET  /parametrage/auto-relances/preview        → preview HTML d'un template
 *   GET  /facturation/auto-relances-queue          → queue des factures candidates
 *   POST /facturation/auto-relances-queue/send     → envoi manuel d'une relance
 *   POST /facturation/auto-relances-queue/send-all → envoi en masse
 */
class AutoReminderController
{
    private function checkAccess(): void
    {
        $user = currentUser();
        if (!$user) {
            redirect('/login');
        }
    }

    private function checkAdminAccess(): void
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        if (($user['role_name'] ?? '') !== 'cabinet_admin' && empty($user['is_super_admin'])) {
            flash('error', '🔒 Cette page est réservée aux administrateurs du cabinet.');
            redirect('/dashboard');
        }
    }

    /**
     * GET /parametrage/auto-relances
     */
    public function index(): void
    {
        $this->checkAdminAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Charger les 4 règles du cabinet
        $stmt = $db->prepare("
            SELECT * FROM auto_reminder_rules
            WHERE cabinet_id = ?
            ORDER BY level ASC
        ");
        $stmt->execute([$cabinetId]);
        $rules = $stmt->fetchAll();

        // Garde-fou : si moins de 4 règles, créer les manquantes (au cas où nouveau cabinet)
        if (count($rules) < 4) {
            $existingLevels = array_column($rules, 'level');
            $defaults = self::defaultTemplates();
            foreach ($defaults as $level => $cfg) {
                if (!in_array($level, $existingLevels)) {
                    $db->prepare("INSERT INTO auto_reminder_rules (cabinet_id, level, days_after_due, is_enabled, auto_send, subject, template_html)
                                  VALUES (?, ?, ?, 0, 0, ?, ?)")
                       ->execute([$cabinetId, $level, $cfg['days'], $cfg['subject'], $cfg['template_html']]);
                }
            }
            $stmt->execute([$cabinetId]);
            $rules = $stmt->fetchAll();
        }

        // Stats : nombre de relances envoyées les 30 derniers jours
        $stmt = $db->prepare("
            SELECT level, COUNT(*) AS nb
            FROM reminders
            WHERE cabinet_id = ? AND auto_generated = 1
              AND date_sent >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY level
        ");
        $stmt->execute([$cabinetId]);
        $statsRow = $stmt->fetchAll();
        $statsByLevel = [];
        foreach ($statsRow as $r) {
            $statsByLevel[(int)$r['level']] = (int)$r['nb'];
        }

        // Nombre de candidats actuels (en attente)
        $pendingCount = AutoReminderEngine::countPendingForCabinet($cabinetId);

        $pageTitle = '🔔 Auto-relances factures';
        ob_start();
        include APP_PATH . '/Views/parametrage/auto-relances.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /parametrage/auto-relances/save
     */
    public function save(): void
    {
        $this->checkAdminAccess();

        Csrf::validate();

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $levels = $_POST['levels'] ?? [];
        if (!is_array($levels)) {
            flash('error', 'Données invalides.');
            redirect('/parametrage/auto-relances');
        }

        $updated = 0;
        foreach ($levels as $levelKey => $data) {
            $level = (int)$levelKey;
            if ($level < 1 || $level > 4) continue;

            $isEnabled = !empty($data['is_enabled']) ? 1 : 0;
            $autoSend  = !empty($data['auto_send']) ? 1 : 0;
            $days = max(1, min(365, (int)($data['days_after_due'] ?? 7)));
            $subject = trim((string)($data['subject'] ?? ''));
            $templateHtml = trim((string)($data['template_html'] ?? ''));

            if ($subject === '' || $templateHtml === '') {
                continue; // ignore mais ne crash pas
            }

            $stmt = $db->prepare("
                UPDATE auto_reminder_rules
                SET is_enabled = ?, auto_send = ?, days_after_due = ?, subject = ?, template_html = ?
                WHERE cabinet_id = ? AND level = ?
            ");
            $stmt->execute([$isEnabled, $autoSend, $days, $subject, $templateHtml, $cabinetId, $level]);
            $updated++;
        }

        Audit::log('auto_reminder_rules_updated', 'auto_reminder_rules', null, null, ['levels_updated' => $updated]);
        flash('success', '✅ Règles d\'auto-relance enregistrées (' . $updated . ' niveau' . ($updated > 1 ? 'x' : '') . ').');
        redirect('/parametrage/auto-relances');
    }

    /**
     * GET /parametrage/auto-relances/preview?level=X&invoice_id=Y
     * Preview d'un template avec données réelles (ou exemple si pas de facture)
     */
    public function preview(): void
    {
        $this->checkAdminAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $level = max(1, min(4, inputInt('level', 1)));
        $invoiceId = inputInt('invoice_id', 0);

        $stmt = $db->prepare("SELECT * FROM auto_reminder_rules WHERE cabinet_id = ? AND level = ?");
        $stmt->execute([$cabinetId, $level]);
        $rule = $stmt->fetch();

        if (!$rule) {
            jsonResponse(['ok' => false, 'error' => 'Règle introuvable']);
            return;
        }

        // Si une facture précise est fournie, utiliser ses vraies données
        if ($invoiceId > 0) {
            $stmt = $db->prepare("
                SELECT i.*,
                       c.name AS client_name, c.email AS client_email,
                       DATEDIFF(CURDATE(), i.date_echeance) AS days_overdue,
                       (i.total_ttc - i.amount_paid) AS amount_due
                FROM invoices i
                JOIN clients c ON c.id = i.client_id
                WHERE i.id = ? AND i.cabinet_id = ? AND i.deleted_at IS NULL
                LIMIT 1
            ");
            $stmt->execute([$invoiceId, $cabinetId]);
            $invoice = $stmt->fetch();
        } else {
            $invoice = null;
        }

        // Si pas de facture, on génère un exemple
        if (!$invoice) {
            $invoice = [
                'id'             => 0,
                'cabinet_id'     => $cabinetId,
                'ref'            => 'FAC-2026-00042',
                'client_id'      => 0,
                'client_name'    => 'DIGITAL MAROC SARL',
                'client_email'   => 'finance@example.ma',
                'total_ttc'      => 12000.00,
                'amount_paid'    => 0,
                'amount_due'     => 12000.00,
                'currency'       => 'MAD',
                'date_emission'  => date('Y-m-d', strtotime('-' . ($rule['days_after_due'] + 30) . ' days')),
                'date_echeance'  => date('Y-m-d', strtotime('-' . $rule['days_after_due'] . ' days')),
                'days_overdue'   => (int)$rule['days_after_due'],
            ];
        }

        $candidate = [
            'invoice'      => $invoice,
            'rule'         => $rule,
            'level'        => $level,
            'days_overdue' => (int)$invoice['days_overdue'],
            'amount_due'   => (float)($invoice['amount_due'] ?? 0),
        ];

        $email = AutoReminderEngine::prepareReminder($candidate);

        jsonResponse([
            'ok'        => true,
            'subject'   => $email['subject'],
            'body_html' => $email['body_html'],
            'to'        => $email['to'],
            'is_demo'   => $invoiceId === 0 || $invoice['id'] === 0,
        ]);
    }

    /**
     * GET /facturation/auto-relances-queue
     */
    public function queue(): void
    {
        $this->checkAccess();
        $cabinetId = currentCabinetId();

        // Toutes les candidates (auto + semi)
        $allCandidates = AutoReminderEngine::findCandidateInvoices($cabinetId, 'all');
        // Séparation auto / semi pour clarté UI
        $autoCandidates = array_filter($allCandidates, fn($c) => (int)$c['rule']['auto_send'] === 1);
        $semiCandidates = array_filter($allCandidates, fn($c) => (int)$c['rule']['auto_send'] === 0);

        // Historique récent (30 derniers jours)
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT r.*, i.ref AS invoice_ref, i.total_ttc, i.amount_paid,
                   c.name AS client_name, c.email AS client_email,
                   el.status AS email_status, el.opened_at, el.clicked_at
            FROM reminders r
            LEFT JOIN invoices i ON i.id = r.invoice_id
            LEFT JOIN clients c ON c.id = i.client_id
            LEFT JOIN email_logs el ON el.id = r.email_log_id
            WHERE r.cabinet_id = ? AND r.auto_generated = 1
              AND r.date_sent >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ORDER BY r.id DESC
            LIMIT 30
        ");
        $stmt->execute([$cabinetId]);
        $recentSent = $stmt->fetchAll();

        $pageTitle = '📤 Queue auto-relances';
        ob_start();
        include APP_PATH . '/Views/facturation/auto-relances-queue.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /facturation/auto-relances-queue/send
     * Envoi manuel d'UNE relance depuis la queue
     */
    public function sendOne(): void
    {
        $this->checkAccess();

        // Validation CSRF manuelle pour AJAX (Csrf::validate() ferait redirect au lieu de JSON)
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            jsonResponse(['ok' => false, 'error' => 'Session expirée'], 403);
            return;
        }

        $invoiceId = inputInt('invoice_id', 0);
        $level     = max(1, min(4, inputInt('level', 1)));

        if (!$invoiceId || !Tenant::owns('invoices', $invoiceId)) {
            jsonResponse(['ok' => false, 'error' => 'Facture introuvable']);
            return;
        }

        $userId = Auth::id();
        $result = AutoReminderEngine::sendReminderForInvoice($invoiceId, $level, $userId);

        if (empty($result['success'])) {
            jsonResponse(['ok' => false, 'error' => $result['error'] ?? 'Erreur envoi']);
            return;
        }

        Audit::log('auto_reminder_sent_manually', 'invoice', $invoiceId, null, ['level' => $level, 'reminder_id' => $result['reminder_id']]);
        jsonResponse([
            'ok'          => true,
            'reminder_id' => $result['reminder_id'],
            'message'     => 'Relance niveau ' . $level . ' envoyée ✓',
        ]);
    }

    /**
     * POST /facturation/auto-relances-queue/send-all
     * Envoi en masse de toutes les candidates semi-auto sélectionnées
     */
    public function sendAll(): void
    {
        $this->checkAccess();

        Csrf::validate();

        $cabinetId = currentCabinetId();
        $invoiceIds = $_POST['invoice_ids'] ?? [];
        $levels = $_POST['levels'] ?? [];

        if (!is_array($invoiceIds) || empty($invoiceIds)) {
            flash('warning', 'Aucune facture sélectionnée.');
            redirect('/facturation/auto-relances-queue');
        }

        $sent = 0; $errors = 0;
        $userId = Auth::id();

        foreach ($invoiceIds as $idx => $invoiceId) {
            $invoiceId = (int)$invoiceId;
            $level = (int)($levels[$idx] ?? 1);
            if (!$invoiceId || !Tenant::owns('invoices', $invoiceId)) {
                $errors++;
                continue;
            }
            $result = AutoReminderEngine::sendReminderForInvoice($invoiceId, $level, $userId);
            if (!empty($result['success'])) $sent++;
            else $errors++;
        }

        Audit::log('auto_reminder_batch_sent', 'reminder', null, null, ['sent' => $sent, 'errors' => $errors]);

        if ($sent > 0 && $errors === 0) {
            flash('success', "✅ $sent relance" . ($sent > 1 ? 's' : '') . " envoyée" . ($sent > 1 ? 's' : '') . ".");
        } elseif ($sent > 0) {
            flash('warning', "⚠️ $sent envoyée(s), $errors erreur(s).");
        } else {
            flash('error', "❌ Aucun envoi réussi ($errors erreur" . ($errors > 1 ? 's' : '') . ").");
        }
        redirect('/facturation/auto-relances-queue');
    }

    // ============================================================
    // LOT 3 — Stats détaillées
    // ============================================================

    /**
     * GET /facturation/auto-relances-stats
     */
    public function stats(): void
    {
        $this->checkAccess();
        $cabinetId = currentCabinetId();

        $period = max(7, min(365, inputInt('days', 90)));
        $stats = AutoReminderEngine::getStats($cabinetId, $period);

        $pageTitle = '📊 Statistiques auto-relances';
        ob_start();
        include APP_PATH . '/Views/facturation/auto-relances-stats.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /clients/toggle-relances-disabled
     * Toggle "Ne pas relancer" pour un client (depuis fiche client)
     */
    public function toggleClientRelances(): void
    {
        $this->checkAccess();

        // Validation CSRF manuelle (peut être appelé en AJAX)
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            jsonResponse(['ok' => false, 'error' => 'Session expirée'], 403);
            return;
        }

        $clientId = inputInt('client_id', 0);
        if (!$clientId || !Tenant::owns('clients', $clientId)) {
            jsonResponse(['ok' => false, 'error' => 'Client introuvable'], 403);
            return;
        }

        $disabled = !empty($_POST['disabled']) ? 1 : 0;
        $cabinetId = currentCabinetId();

        $db = Database::getInstance();
        $db->prepare("UPDATE clients SET relances_disabled = ? WHERE id = ? AND cabinet_id = ?")
           ->execute([$disabled, $clientId, $cabinetId]);

        Audit::log(
            $disabled ? 'client_relances_disabled' : 'client_relances_enabled',
            'client',
            $clientId
        );

        jsonResponse([
            'ok'       => true,
            'disabled' => (bool)$disabled,
            'message'  => $disabled ? '🔕 Auto-relances désactivées pour ce client' : '🔔 Auto-relances réactivées pour ce client',
        ]);
    }

    // ============================================================
    // HELPER : templates par défaut
    // ============================================================

    private static function defaultTemplates(): array
    {
        return [
            1 => [
                'days'    => 7,
                'subject' => 'Rappel — Facture {{invoice.ref}}',
                'template_html' => "<p>Bonjour {{client.name}},</p>\n\n<p>Petit rappel concernant la facture <strong>{{invoice.ref}}</strong> d'un montant de <strong>{{invoice.total_ttc}}</strong>, échue le {{invoice.date_echeance}}.</p>\n\n<p>Il s'agit peut-être d'un simple oubli — n'hésitez pas à régulariser à votre convenance ou à nous contacter en cas de question.</p>\n\n<p>Cordialement,<br>\n{{cabinet.signature}}</p>",
            ],
            2 => [
                'days'    => 15,
                'subject' => '2ème relance — Facture {{invoice.ref}} en souffrance',
                'template_html' => "<p>Bonjour {{client.name}},</p>\n\n<p>Sauf erreur de notre part, votre facture <strong>{{invoice.ref}}</strong> ({{invoice.total_ttc}}) reste impayée à ce jour, soit <strong>{{invoice.days_overdue}} jours</strong> après son échéance.</p>\n\n<p>Merci de bien vouloir procéder au règlement dans les meilleurs délais ou nous contacter pour convenir d'un échéancier.</p>\n\n<p>Bien cordialement,<br>\n{{cabinet.signature}}</p>",
            ],
            3 => [
                'days'    => 30,
                'subject' => 'MISE EN DEMEURE — Facture {{invoice.ref}}',
                'template_html' => "<p>Bonjour {{client.name}},</p>\n\n<p>Malgré nos relances précédentes, la facture <strong>{{invoice.ref}}</strong> d'un montant de <strong>{{invoice.total_ttc}}</strong> demeure impayée depuis {{invoice.days_overdue}} jours.</p>\n\n<p><strong>Sans règlement intégral sous 8 jours</strong>, nous serions contraints d'engager les démarches de recouvrement contentieux, frais à votre charge.</p>\n\n<p>Cordialement,<br>\n{{cabinet.signature}}</p>",
            ],
            4 => [
                'days'    => 45,
                'subject' => 'DERNIER AVIS AVANT POURSUITES — Facture {{invoice.ref}}',
                'template_html' => "<p>{{client.name}},</p>\n\n<p>En dépit de nos multiples relances, votre facture <strong>{{invoice.ref}}</strong> ({{invoice.total_ttc}}) reste impayée depuis {{invoice.days_overdue}} jours.</p>\n\n<p>Nous vous informons qu'en l'absence de règlement <strong>dans les 5 jours</strong>, votre dossier sera transmis à notre service contentieux pour action en recouvrement judiciaire.</p>\n\n<p>{{cabinet.signature}}</p>",
            ],
        ];
    }
}
