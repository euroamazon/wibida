<?php

class ParametrageController
{
    public function index(): void
    {
        redirect('/parametrage/users');
    }

    public function users(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $search = input('search', '');

        $sql = "SELECT u.*, r.name as role_name, r.label as role_label
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE u.cabinet_id = ? AND u.deleted_at IS NULL";
        $params = [$cabinetId];

        if ($search) {
            $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $countSql = preg_replace('/SELECT .+ FROM/', 'SELECT COUNT(*) FROM', explode('ORDER BY', $sql)[0]);
        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        $pagination = new Pagination($total);
        $sql .= " ORDER BY u.first_name ASC LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        // Roles for form
        $stmt = $db->prepare("SELECT * FROM roles ORDER BY name");
        $stmt->execute();
        $roles = $stmt->fetchAll();

        $pageTitle = 'Utilisateurs';
        ob_start();
        include APP_PATH . '/Views/parametrage/users.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storeUser(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $firstName = trim(input('first_name', ''));
        $lastName = trim(input('last_name', ''));
        $email = trim(input('email', ''));
        $password = input('password', '');
        $roleId = inputInt('role_id');

        if (empty($firstName) || empty($lastName) || empty($email) || empty($password) || !$roleId) {
            flash('error', 'Tous les champs obligatoires doivent être remplis.');
            redirect('/parametrage/users');
        }

        // Check email uniqueness within cabinet
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$email, $cabinetId]);
        if ($stmt->fetch()) {
            flash('error', 'Cet email est déjà utilisé.');
            redirect('/parametrage/users');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $db->prepare("INSERT INTO users (cabinet_id, role_id, first_name, last_name, email, password, status) VALUES (?, ?, ?, ?, ?, ?, 'active')")
            ->execute([$cabinetId, $roleId, $firstName, $lastName, $email, $hash]);

        Audit::log('user_created', 'user', $db->lastInsertId());
        flash('success', 'Utilisateur créé avec succès.');
        redirect('/parametrage/users');
    }

    public function updateUser(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('users', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/parametrage/users');
        }

        $firstName = trim(input('first_name', ''));
        $lastName = trim(input('last_name', ''));
        $email = trim(input('email', ''));
        $roleId = inputInt('role_id');
        $status = input('status', 'active');
        $password = input('password', '');

        // Check email uniqueness (excluding current user)
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND cabinet_id = ? AND id != ? AND deleted_at IS NULL");
        $stmt->execute([$email, $cabinetId, $id]);
        if ($stmt->fetch()) {
            flash('error', 'Cet email est déjà utilisé.');
            redirect('/parametrage/users');
        }

        if ($password) {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, role_id = ?, status = ?, password = ? WHERE id = ? AND cabinet_id = ?")
                ->execute([$firstName, $lastName, $email, $roleId, $status, $hash, $id, $cabinetId]);
        } else {
            $db->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, role_id = ?, status = ? WHERE id = ? AND cabinet_id = ?")
                ->execute([$firstName, $lastName, $email, $roleId, $status, $id, $cabinetId]);
        }

        Audit::log('user_updated', 'user', $id);
        flash('success', 'Utilisateur mis à jour.');
        redirect('/parametrage/users');
    }

    public function deleteUser(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('users', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/parametrage/users');
        }

        // Prevent self-deletion
        if ($id === Auth::id()) {
            flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            redirect('/parametrage/users');
        }

        $db->prepare("UPDATE users SET deleted_at = NOW(), status = 'inactive' WHERE id = ? AND cabinet_id = ?")
            ->execute([$id, $cabinetId]);

        Audit::log('user_deleted', 'user', $id);
        flash('success', 'Utilisateur supprimé.');
        redirect('/parametrage/users');
    }

    public function natures(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Compter pour pagination
        $countStmt = $db->prepare("SELECT COUNT(*) FROM natures WHERE cabinet_id = ? AND is_active = 1");
        $countStmt->execute([$cabinetId]);
        $totalNatures = (int)$countStmt->fetchColumn();

        $pagination = new Pagination($totalNatures);

        $stmt = $db->prepare("SELECT n.*, (SELECT COUNT(*) FROM missions m WHERE m.nature_id = n.id AND m.deleted_at IS NULL) as mission_count FROM natures n WHERE n.cabinet_id = ? AND n.is_active = 1 ORDER BY n.name LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}");
        $stmt->execute([$cabinetId]);
        $natures = $stmt->fetchAll();

        $pageTitle = 'Types de missions';
        ob_start();
        include APP_PATH . '/Views/parametrage/natures.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storeNature(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $name = trim(input('name', ''));
        $code = trim(input('code', ''));
        $color = trim(input('color', '#2475b0'));

        if (empty($name)) {
            flash('error', 'Le nom est obligatoire.');
            redirect('/parametrage/natures');
        }

        $db->prepare("INSERT INTO natures (cabinet_id, name, code, color) VALUES (?, ?, ?, ?)")
            ->execute([$cabinetId, $name, $code, $color]);

        Audit::log('nature_created', 'nature', $db->lastInsertId());
        flash('success', 'Type de mission créé.');
        redirect('/parametrage/natures');
    }

    public function updateNature(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('natures', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/parametrage/natures');
        }

        $name = trim(input('name', ''));
        $code = trim(input('code', ''));
        $color = trim(input('color', '#2475b0'));

        $db->prepare("UPDATE natures SET name = ?, code = ?, color = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$name, $code, $color, $id, $cabinetId]);

        Audit::log('nature_updated', 'nature', $id);
        flash('success', 'Type de mission mis à jour.');
        redirect('/parametrage/natures');
    }

    public function taskTypes(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $countStmt = $db->prepare("SELECT COUNT(*) FROM task_types WHERE cabinet_id = ? AND is_active = 1");
        $countStmt->execute([$cabinetId]);
        $totalTaskTypes = (int)$countStmt->fetchColumn();

        $pagination = new Pagination($totalTaskTypes);

        $stmt = $db->prepare("SELECT tt.*, (SELECT COUNT(*) FROM taches t WHERE t.task_type_id = tt.id AND t.deleted_at IS NULL) as task_count FROM task_types tt WHERE tt.cabinet_id = ? AND tt.is_active = 1 ORDER BY tt.name LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}");
        $stmt->execute([$cabinetId]);
        $taskTypes = $stmt->fetchAll();

        $pageTitle = 'Types de tâches';
        ob_start();
        include APP_PATH . '/Views/parametrage/task-types.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storeTaskType(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $name = trim(input('name', ''));
        $code = trim(input('code', ''));
        $defaultHours = inputFloat('default_hours', 0);

        if (empty($name)) {
            flash('error', 'Le nom est obligatoire.');
            redirect('/parametrage/task-types');
        }

        $db->prepare("INSERT INTO task_types (cabinet_id, name, code, default_hours) VALUES (?, ?, ?, ?)")
            ->execute([$cabinetId, $name, $code, $defaultHours]);

        Audit::log('task_type_created', 'task_type', $db->lastInsertId());
        flash('success', 'Type de tâche créé.');
        redirect('/parametrage/task-types');
    }

    public function updateTaskType(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('task_types', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/parametrage/task-types');
        }

        $name = trim(input('name', ''));
        $code = trim(input('code', ''));
        $defaultHours = inputFloat('default_hours', 0);

        $db->prepare("UPDATE task_types SET name = ?, code = ?, default_hours = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$name, $code, $defaultHours, $id, $cabinetId]);

        Audit::log('task_type_updated', 'task_type', $id);
        flash('success', 'Type de tâche mis à jour.');
        redirect('/parametrage/task-types');
    }

    public function settings(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Get cabinet info (incluant ICE/RC/IF/Patente/CNSS pour mentions légales)
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch();

        // Get all settings (general + facturation group)
        $stmt = $db->prepare("SELECT `setting_key`, `setting_value` FROM settings WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $settingsRaw = $stmt->fetchAll();
        $settings = [];
        foreach ($settingsRaw as $s) {
            $settings[$s['setting_key']] = $s['setting_value'];
        }

        $pageTitle = 'Paramètres';
        ob_start();
        include APP_PATH . '/Views/parametrage/settings.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function saveSettings(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Update cabinet info (incluant mentions légales Maroc)
        $cabinetName = trim(input('cabinet_name', ''));
        $cabinetEmail = trim(input('cabinet_email', ''));
        $cabinetPhone = trim(input('cabinet_phone', ''));
        $cabinetAddress = trim(input('cabinet_address', ''));
        $cabinetCity = trim(input('cabinet_city', ''));
        $cabinetIce = trim(input('cabinet_ice', ''));
        $cabinetRc = trim(input('cabinet_rc', ''));
        $cabinetIf = trim(input('cabinet_if', ''));
        $cabinetPatente = trim(input('cabinet_patente', ''));
        $cabinetCnss = trim(input('cabinet_cnss', ''));

        if ($cabinetName) {
            $db->prepare("UPDATE cabinets SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?")
                ->execute([$cabinetName, $cabinetEmail, $cabinetPhone, $cabinetAddress, $cabinetId]);

            // Tentative MAJ colonnes étendues si présentes dans le schéma
            $extendedCols = [
                'city' => $cabinetCity,
                'ice' => $cabinetIce,
                'rc' => $cabinetRc,
                'if' => $cabinetIf,
                'patente' => $cabinetPatente,
                'cnss' => $cabinetCnss,
            ];
            try {
                $existing = $db->query("SHOW COLUMNS FROM cabinets")->fetchAll(PDO::FETCH_COLUMN);
            } catch (Throwable $e) {
                $existing = [];
            }
            foreach ($extendedCols as $col => $val) {
                if (in_array($col, $existing, true)) {
                    try {
                        $db->prepare("UPDATE cabinets SET `$col` = ? WHERE id = ?")
                            ->execute([$val, $cabinetId]);
                    } catch (Throwable $e) {
                        // ignore
                    }
                }
            }
        }

        // ===== Settings clé/valeur =====
        // Settings hérités (sans group ou group='general')
        $generalKeys = [
            'smtp_host', 'smtp_port', 'smtp_user', 'smtp_password', 'smtp_from',
            'invoice_prefix', 'invoice_footer', 'default_currency', 'fiscal_year_start',
            'notification_email', 'backup_frequency',
        ];
        foreach ($generalKeys as $key) {
            $value = trim(input($key, ''));
            $this->upsertSetting($cabinetId, null, $key, $value);
        }

        // Settings facturation (group='facturation')
        $facturationKeys = [
            'invoice_format', 'quote_format', 'credit_format',
            'default_tva_rate', 'default_ras_rate', 'payment_terms_days',
            'stamp_threshold', 'stamp_amount',
            'bank_name', 'bank_rib',
            'footer_text', 'legal_mentions',
        ];
        foreach ($facturationKeys as $key) {
            $value = trim(input($key, ''));
            $this->upsertSetting($cabinetId, 'facturation', $key, $value);
        }

        // Checkboxes (présence = '1', absence = '0')
        $facturationCheckboxes = ['stamp_enabled', 'show_amount_in_letters'];
        foreach ($facturationCheckboxes as $key) {
            $value = !empty($_POST[$key]) ? '1' : '0';
            $this->upsertSetting($cabinetId, 'facturation', $key, $value);
        }

        // Validation des formats de numérotation
        $invFmt = trim(input('invoice_format', ''));
        if ($invFmt !== '' && class_exists('InvoiceNumbering') && !InvoiceNumbering::isValidFormat($invFmt)) {
            flash('warning', 'Format facture sans variable {NUM} : risque de doublons. Format remis par défaut.');
            $this->upsertSetting($cabinetId, 'facturation', 'invoice_format', 'FAC-{YEAR}-{NUM:5}');
        }

        // ===== Settings relances (Vague 3) =====
        // Préfixe relances_ dans le formulaire pour éviter les collisions
        $relancesKeys = [
            'reminder_1_days', 'reminder_2_days', 'reminder_3_days',
            'max_reminders', 'cc_admin', 'send_hour',
        ];
        foreach ($relancesKeys as $key) {
            $postKey = 'relances_' . $key;
            if (isset($_POST[$postKey])) {
                $value = trim($_POST[$postKey]);
                $this->upsertSetting($cabinetId, 'relances', $key, $value);
            }
        }

        // Checkbox auto_enabled
        if (isset($_POST['active_section']) && $_POST['active_section'] === 'relances') {
            $autoEnabled = !empty($_POST['relances_auto_enabled']) ? '1' : '0';
            $this->upsertSetting($cabinetId, 'relances', 'auto_enabled', $autoEnabled);
        }

        // ===== Settings comptabilité (Vague 4) =====
        // Préfixe compta_ dans le formulaire pour éviter les collisions
        $comptabiliteKeys = [
            'compte_ventes', 'compte_tva_collectee', 'compte_clients',
            'compte_banque', 'compte_caisse',
            'compte_ras', 'compte_timbre', 'compte_remise',
            'journal_ventes', 'journal_banque',
        ];
        foreach ($comptabiliteKeys as $key) {
            $postKey = 'compta_' . $key;
            if (isset($_POST[$postKey])) {
                $value = trim($_POST[$postKey]);
                if ($value !== '') {
                    $this->upsertSetting($cabinetId, 'comptabilite', $key, $value);
                }
            }
        }

        Audit::log('settings_updated', 'settings', null);
        flash('success', 'Paramètres sauvegardés.');

        $section = trim(input('active_section', 'general'));
        redirect('/parametrage/settings?section=' . urlencode($section));
    }

    /**
     * Upsert d'un setting clé/valeur, avec gestion du group.
     */
    private function upsertSetting(int $cabinetId, ?string $group, string $key, string $value): void
    {
        $db = Database::getInstance();

        static $hasGroup = null;
        if ($hasGroup === null) {
            try {
                $cols = $db->query("SHOW COLUMNS FROM settings")->fetchAll(PDO::FETCH_COLUMN);
                $hasGroup = in_array('group', $cols, true);
            } catch (Throwable $e) {
                $hasGroup = false;
            }
        }

        if ($hasGroup && $group !== null) {
            $stmt = $db->prepare("SELECT id FROM settings WHERE cabinet_id = ? AND `group` = ? AND `setting_key` = ?");
            $stmt->execute([$cabinetId, $group, $key]);
            if ($stmt->fetch()) {
                $db->prepare("UPDATE settings SET `setting_value` = ? WHERE cabinet_id = ? AND `group` = ? AND `setting_key` = ?")
                    ->execute([$value, $cabinetId, $group, $key]);
            } else {
                $db->prepare("INSERT INTO settings (cabinet_id, `group`, `setting_key`, `setting_value`) VALUES (?, ?, ?, ?)")
                    ->execute([$cabinetId, $group, $key, $value]);
            }
        } else {
            $stmt = $db->prepare("SELECT id FROM settings WHERE cabinet_id = ? AND `setting_key` = ?");
            $stmt->execute([$cabinetId, $key]);
            if ($stmt->fetch()) {
                $db->prepare("UPDATE settings SET `setting_value` = ? WHERE cabinet_id = ? AND `setting_key` = ?")
                    ->execute([$value, $cabinetId, $key]);
            } else {
                $db->prepare("INSERT INTO settings (cabinet_id, `setting_key`, `setting_value`) VALUES (?, ?, ?)")
                    ->execute([$cabinetId, $key, $value]);
            }
        }
    }

    // =========================================================================
    // VAGUE 3 — Templates email
    // =========================================================================

    /**
     * Page édition des templates email.
     */
    public function emailTemplates(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("SELECT type, subject, body, is_active FROM email_templates WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $rows = $stmt->fetchAll();

        $templates = [];
        foreach ($rows as $r) {
            $templates[$r['type']] = $r;
        }

        $pageTitle = 'Templates email';
        ob_start();
        include APP_PATH . '/Views/parametrage/email-templates.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Sauvegarde d'un template.
     */
    public function saveEmailTemplate(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $type = trim(input('type', ''));
        $subject = trim(input('subject', ''));
        $body = input('body', '');
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        // Utilise EmailTemplateRegistry pour la liste centralisée (16 types)
        require_once APP_PATH . '/Helpers/EmailTemplateRegistry.php';
        $allowedTypes = EmailTemplateRegistry::types();
        if (!in_array($type, $allowedTypes, true)) {
            flash('error', 'Type de template invalide.');
            redirect('/parametrage/email-templates');
        }

        if ($subject === '' || trim(strip_tags($body)) === '') {
            flash('error', 'Sujet et corps du message obligatoires.');
            redirect('/parametrage/email-templates?type=' . urlencode($type));
        }

        // Upsert
        $stmt = $db->prepare("SELECT id FROM email_templates WHERE cabinet_id = ? AND type = ?");
        $stmt->execute([$cabinetId, $type]);
        $existing = $stmt->fetchColumn();

        if ($existing) {
            $db->prepare("UPDATE email_templates SET subject = ?, body = ?, is_active = ? WHERE id = ?")
                ->execute([$subject, $body, $isActive, $existing]);
        } else {
            $db->prepare("INSERT INTO email_templates (cabinet_id, type, subject, body, is_active) VALUES (?, ?, ?, ?, ?)")
                ->execute([$cabinetId, $type, $subject, $body, $isActive]);
        }

        Audit::log('email_template_updated', 'email_template', $existing ?: null);
        flash('success', 'Template enregistré.');
        redirect('/parametrage/email-templates?type=' . urlencode($type));
    }

    /**
     * Réinitialisation d'un template à sa valeur par défaut.
     */
    public function resetEmailTemplate(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $type = trim(input('type', ''));

        $defaults = $this->getDefaultTemplates();
        if (!isset($defaults[$type])) {
            jsonResponse(['success' => false, 'error' => 'Type inconnu']);
        }

        $tpl = $defaults[$type];

        $stmt = $db->prepare("SELECT id FROM email_templates WHERE cabinet_id = ? AND type = ?");
        $stmt->execute([$cabinetId, $type]);
        $existing = $stmt->fetchColumn();

        if ($existing) {
            $db->prepare("UPDATE email_templates SET subject = ?, body = ?, is_active = 1 WHERE id = ?")
                ->execute([$tpl['subject'], $tpl['body'], $existing]);
        } else {
            $db->prepare("INSERT INTO email_templates (cabinet_id, type, subject, body, is_active) VALUES (?, ?, ?, ?, 1)")
                ->execute([$cabinetId, $type, $tpl['subject'], $tpl['body']]);
        }

        jsonResponse(['success' => true]);
    }

    /**
     * Templates par défaut (mêmes valeurs que dans la migration SQL).
     */
    private function getDefaultTemplates(): array
    {
        require_once APP_PATH . '/Helpers/EmailTemplateRegistry.php';

        // Fusion : defaults du registre (couvre tous les 16 types) +
        // surcharge avec les defaults historiques (HTML enrichi pour les 6 originaux)
        $registry = [];
        foreach (EmailTemplateRegistry::types() as $t) {
            $registry[$t] = EmailTemplateRegistry::defaults($t);
        }

        $historical = [
            'invoice_send' => [
                'subject' => 'Facture {{invoice.ref}} - {{cabinet.name}}',
                'body'    => "<p>Bonjour {{client.name}},</p>\n\n<p>Veuillez trouver ci-jointe la facture <strong>{{invoice.ref}}</strong> d'un montant de <strong>{{invoice.total_net}}</strong>.</p>\n\n<p><strong>Date d'émission :</strong> {{invoice.date_emission}}<br>\n<strong>Date d'échéance :</strong> {{invoice.date_echeance}}</p>\n\n<p>Vous pouvez également <a href=\"{{pdf_link}}\">télécharger la facture en PDF</a>.</p>\n\n<p>Cordialement,<br>\n{{cabinet.name}}</p>",
            ],
            'reminder_1' => [
                'subject' => 'Rappel : Facture {{invoice.ref}} en attente de paiement',
                'body'    => "<p>Bonjour {{client.name}},</p>\n\n<p>Sauf erreur de notre part, nous n'avons pas encore reçu le règlement de la facture <strong>{{invoice.ref}}</strong> arrivée à échéance le <strong>{{invoice.date_echeance}}</strong>.</p>\n\n<p><strong>Montant dû :</strong> {{invoice.total_net}}</p>\n\n<p><a href=\"{{pdf_link}}\">Télécharger la facture</a></p>\n\n<p>Cordialement,<br>\n{{cabinet.name}}</p>",
            ],
            'reminder_2' => [
                'subject' => 'Relance : Facture {{invoice.ref}} impayée depuis 15 jours',
                'body'    => "<p>Bonjour {{client.name}},</p>\n\n<p>Malgré notre précédent rappel, la facture <strong>{{invoice.ref}}</strong> reste impayée depuis 15 jours.</p>\n\n<p><strong>Montant dû :</strong> {{invoice.total_net}}<br>\n<strong>Date d'échéance dépassée :</strong> {{invoice.date_echeance}}</p>\n\n<p><a href=\"{{pdf_link}}\">Consulter la facture</a></p>\n\n<p>Cordialement,<br>\n{{cabinet.name}}</p>",
            ],
            'reminder_3' => [
                'subject' => 'Mise en demeure - Facture {{invoice.ref}} impayée',
                'body'    => "<p>Bonjour {{client.name}},</p>\n\n<p>Malgré nos précédentes relances, la facture <strong>{{invoice.ref}}</strong> demeure impayée depuis plus de 30 jours après son échéance.</p>\n\n<p><strong>Montant dû :</strong> {{invoice.total_net}}</p>\n\n<p>La présente lettre constitue une <strong>mise en demeure</strong> de procéder au règlement.</p>\n\n<p>Sans règlement de votre part dans un délai de 8 jours, nous transmettrons votre dossier en recouvrement contentieux.</p>\n\n<p><a href=\"{{pdf_link}}\">Consulter la facture</a></p>\n\n<p>Cordialement,<br>\n{{cabinet.name}}</p>",
            ],
            'quote_send' => [
                'subject' => 'Devis {{quote.ref}} - {{cabinet.name}}',
                'body'    => "<p>Bonjour {{client.name}},</p>\n\n<p>Suite à votre demande, nous avons le plaisir de vous transmettre notre devis <strong>{{quote.ref}}</strong>.</p>\n\n<p><strong>Montant total :</strong> {{quote.total_ttc}}<br>\n<strong>Validité :</strong> jusqu'au {{quote.date_validite}}</p>\n\n<p><a href=\"{{pdf_link}}\">Consulter le devis en PDF</a></p>\n\n<p>Cordialement,<br>\n{{cabinet.name}}</p>",
            ],
            'payment_confirm' => [
                'subject' => 'Confirmation de paiement - Facture {{invoice.ref}}',
                'body'    => "<p>Bonjour {{client.name}},</p>\n\n<p>Nous accusons bonne réception de votre paiement concernant la facture <strong>{{invoice.ref}}</strong>.</p>\n\n<p><strong>Montant réglé :</strong> {{invoice.total_net}}</p>\n\n<p>La facture est maintenant entièrement soldée.</p>\n\n<p>Cordialement,<br>\n{{cabinet.name}}</p>",
            ],        ];

        return array_merge($registry, $historical);
    }

    /**
     * GET /parametrage/templates
     * Page de gestion des templates de documents (factures, devis...).
     * Stub : redirige vers emailTemplates pour l'instant.
     */
    public function templates(): void
    {
        if (!Auth::check()) redirect('/login');
        // Pour l'instant, redirige vers les templates email existants
        // (à implémenter complètement dans une future feature templates de documents)
        flash('info', 'La gestion des templates de documents arrive bientôt. Pour les emails, voir Templates emails.');
        redirect('/parametrage/email-templates');
    }

    /**
     * GET /parametrage/templates/preview
     * Aperçu d'un template avant utilisation.
     * Stub : retourne un message simple.
     */
    public function previewTemplate(): void
    {
        if (!Auth::check()) redirect('/login');
        $templateKey = (string)input('key', '');
        if (function_exists('isAjax') && isAjax()) {
            jsonResponse([
                'ok' => false,
                'message' => 'Aperçu de template à venir dans une prochaine version.',
                'key' => $templateKey,
            ]);
        }
        flash('info', 'Aperçu de template à venir.');
        redirect('/parametrage/templates');
    }

    /**
     * POST /parametrage/templates/choose
     * Sélection d'un template par défaut.
     * Stub : enregistre dans settings.
     */
    public function chooseTemplate(): void
    {
        if (!Auth::check()) redirect('/login');
        Csrf::validate();
        $templateKey = (string)input('template_key', '');
        $type = (string)input('type', '');

        try {
            $db = Database::getInstance();
            $cabinetId = currentCabinetId();
            if ($cabinetId && $templateKey && $type) {
                $stmt = $db->prepare("INSERT INTO settings (cabinet_id, key_name, value) VALUES (?, ?, ?)
                                      ON DUPLICATE KEY UPDATE value = VALUES(value)");
                $stmt->execute([$cabinetId, "template.{$type}.default", $templateKey]);
                flash('success', 'Template par défaut enregistré.');
            }
        } catch (\Throwable $e) {
            flash('error', 'Erreur : ' . $e->getMessage());
        }
        redirect('/parametrage/templates');
    }

}
