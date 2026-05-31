<?php

class PlatformController
{
    /**
     * Liste des modules disponibles pour le système de features.
     * Utilisée à la fois dans la vue (checkboxes) et côté serveur (validation).
     */
    public static function availableFeatures(): array
    {
        return [
            'dossiers'       => 'Dossiers clients',
            'missions'       => 'Missions',
            'taches'         => 'Tâches',
            'timesheet'      => 'Timesheet (temps passé)',
            'facturation'    => 'Facturation (factures, devis, paiements)',
            'ged'            => 'GED (documents)',
            'calendrier'     => 'Calendrier fiscal',
            'crm'            => 'CRM (prospects/clients)',
            'rh'             => 'RH & Congés',
            'portail'        => 'Portail client',
            'signatures'     => 'Signatures électroniques',
            'workflow'       => 'Workflow & Validation',
            'rentabilite'    => 'Rentabilité',
            'automatisation' => 'Automatisation',
            'api'            => 'API REST',
            'exports'        => 'Exports',
            'sauvegardes'    => 'Sauvegardes',
        ];
    }

    public function loginPage(): void
    {
        if (Auth::isSuperAdmin()) redirect('/platform');
        include APP_PATH . '/Views/platform/login.php';
    }

    public function login(): void
    {
        $email = trim(input('email', ''));
        $password = input('password', '');

        if (empty($email) || empty($password)) {
            flash('error', 'Veuillez remplir tous les champs.');
            redirect('/platform/login');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT u.*, r.name as role_name, r.label as role_label FROM users u JOIN roles r ON u.role_id = r.id WHERE u.email = ? AND u.is_super_admin = 1 AND u.status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            flash('error', 'Identifiants incorrects.');
            redirect('/platform/login');
        }

        unset($user['password'], $user['password_reset_token']);
        $_SESSION['user'] = $user;
        $_SESSION['permissions'] = ['*'];

        $db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?")->execute([$user['id']]);
        Audit::log('platform_login', 'user', $user['id']);

        redirect('/platform');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/platform/login');
    }

    public function index(): void
    {
        // Dashboard Pro — agrégations centralisées dans PlatformDashboardService
        // pour garder ce contrôleur lisible et faciliter les tests.
        // Si le helper n'est pas disponible (upload partiel), on fallback sur des valeurs vides
        // pour éviter de tout faire planter.

        if (class_exists('PlatformDashboardService')) {
            $kpis              = PlatformDashboardService::kpis();
            $mrrTrend          = PlatformDashboardService::mrrTrend12m();
            $acquisitionsTrend = PlatformDashboardService::acquisitionsTrend12m();
            $planDistribution  = PlatformDashboardService::planDistribution();
            $topMRR            = PlatformDashboardService::topByMRR(5);
            $trialExpiring     = PlatformDashboardService::trialExpiring(7, 5);
            $mostEngaged       = PlatformDashboardService::mostEngaged7d(5);
            $alerts            = PlatformDashboardService::alerts();
            $subscriptionEvents= PlatformDashboardService::recentSubscriptionEvents(15);
        } else {
            // Fallback minimal si le helper n'a pas été uploadé
            $kpis = ['mrr'=>['value'=>0,'delta_pct'=>0],'arr'=>['value'=>0],'cabinets'=>['active'=>0,'trial'=>0,'total'=>0],'users'=>['total'=>0,'active_7d'=>0],'revenue_30d'=>['value'=>0],'churn_30d'=>['count'=>0,'rate'=>0]];
            $mrrTrend = [];
            $acquisitionsTrend = [];
            $planDistribution = [];
            $topMRR = [];
            $trialExpiring = [];
            $mostEngaged = [];
            $alerts = ['critical'=>[],'warning'=>[],'info'=>[],'success'=>[]];
            $subscriptionEvents = [];
        }

        $pageTitle  = 'Dashboard Plateforme';
        $currentUri = '/platform';

        ob_start();
        include APP_PATH . '/Views/platform/dashboard.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    public function cabinets(): void
    {
        $db = Database::getInstance();
        $search = input('search', '');
        $status = input('status', '');

        $sql = "SELECT c.*, (SELECT COUNT(*) FROM users u WHERE u.cabinet_id = c.id AND u.deleted_at IS NULL) as user_count FROM cabinets c WHERE c.deleted_at IS NULL";
        $params = [];

        if ($search) {
            $sql .= " AND (c.name LIKE ? OR c.email LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($status) {
            $sql .= " AND c.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY c.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $cabinets = $stmt->fetchAll();
        $plans = $db->query("SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY price_monthly")->fetchAll();

        $pageTitle = 'Gestion des Cabinets';
        $currentUri = '/platform/cabinets';

        ob_start();
        include APP_PATH . '/Views/platform/cabinets.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    public function createCabinet(): void
    {
        $name = trim(input('name', ''));
        $email = trim(input('email', ''));
        $phone = trim(input('phone', ''));
        $city = trim(input('city', ''));
        $planSlug = input('plan', 'starter');
        $adminEmail = trim(input('admin_email', ''));
        $adminPassword = input('admin_password', '');
        $adminFirstName = trim(input('admin_first_name', ''));
        $adminLastName = trim(input('admin_last_name', ''));

        if (empty($name) || empty($email) || empty($adminEmail) || empty($adminPassword)) {
            flash('error', 'Veuillez remplir tous les champs obligatoires.');
            redirect('/platform/cabinets');
        }

        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        $db = Database::getInstance();

        // Check slug unique
        $stmt = $db->prepare("SELECT id FROM cabinets WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $slug .= '-' . rand(100, 999);
        }

        // Récupérer les limites depuis le plan sélectionné
        $stmt = $db->prepare("SELECT * FROM subscription_plans WHERE slug = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$planSlug]);
        $planRow = $stmt->fetch();

        $maxUsers   = $planRow['max_users']       ?? 3;
        $maxStorage = $planRow['max_storage_mb']  ?? 500;
        $trialDays  = (int)($planRow['trial_days'] ?? 30);
        if ($trialDays < 1) $trialDays = 30; // fallback raisonnable
        // cabinets.plan est un ENUM, on garde une valeur compatible
        $planEnum   = in_array($planSlug, ['starter','pro','enterprise'], true) ? $planSlug : 'starter';

        $db->prepare("INSERT INTO cabinets (name, slug, email, phone, city, status, plan, max_users, max_storage_mb, trial_ends_at, created_at) VALUES (?, ?, ?, ?, ?, 'trial', ?, ?, ?, DATE_ADD(CURDATE(), INTERVAL ? DAY), NOW())")
            ->execute([$name, $slug, $email, $phone, $city, $planEnum, $maxUsers, $maxStorage, $trialDays]);
        $cabinetId = $db->lastInsertId();

        // Créer la ligne d'abonnement si un plan valide existe
        if ($planRow) {
            $db->prepare("INSERT INTO subscriptions (cabinet_id, plan_id, status, starts_at, ends_at, amount, payment_method) VALUES (?, ?, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? DAY), ?, 'trial')")
                ->execute([$cabinetId, $planRow['id'], $trialDays, $planRow['price_monthly']]);
        }

        // Create default year
        $db->prepare("INSERT INTO years (cabinet_id, label, start_date, end_date, is_active) VALUES (?, ?, ?, ?, 1)")
            ->execute([$cabinetId, date('Y'), date('Y') . '-01-01', date('Y') . '-12-31']);

        // Create admin user
        $hash = password_hash($adminPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare("INSERT INTO users (cabinet_id, role_id, first_name, last_name, email, password, status) VALUES (?, 2, ?, ?, ?, ?, 'active')")
            ->execute([$cabinetId, $adminFirstName ?: 'Admin', $adminLastName ?: $name, $adminEmail, $hash]);

        // Create default natures
        $natures = [
            ['Tenue comptable', 'TC', '#2475b0'],
            ['Audit & Commissariat', 'AC', '#6e2f8a'],
            ['Conseil fiscal', 'CF', '#2a9d6b'],
            ['Social & Paie', 'SP', '#e08b09'],
        ];
        foreach ($natures as $n) {
            $db->prepare("INSERT INTO natures (cabinet_id, name, code, color) VALUES (?, ?, ?, ?)")
                ->execute([$cabinetId, $n[0], $n[1], $n[2]]);
        }

        // Create default task types
        $ttypes = [
            ['Saisie comptable', 'SAISIE', 2],
            ['Déclaration TVA', 'TVA', 1.5],
            ['Bilan', 'BILAN', 8],
            ['Liasse fiscale', 'LIASSE', 4],
            ['Révision', 'REV', 3],
        ];
        foreach ($ttypes as $t) {
            $db->prepare("INSERT INTO task_types (cabinet_id, name, code, default_hours) VALUES (?, ?, ?, ?)")
                ->execute([$cabinetId, $t[0], $t[1], $t[2]]);
        }

        // Créer les dossiers de fichiers du cabinet (par slug)
        $this->createCabinetFolders($slug);

        Audit::log('cabinet_created', 'cabinet', $cabinetId, null, ['name' => $name, 'slug' => $slug]);

        // Construire l'URL de connexion pour le cabinet
        $loginUrl = Tenant::loginUrlFor($slug);

        flash('success', 'Cabinet "' . $name . '" créé avec succès. URL de connexion : ' . $loginUrl);
        redirect('/platform/cabinets');
    }

    /**
     * Crée l'arborescence de dossiers pour un nouveau cabinet.
     * Structure : public/uploads/<slug>/{ged,factures,avatars,...}/
     */
    private function createCabinetFolders(string $slug): void
    {
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug));
        if ($slug === '') return;

        $base = defined('UPLOAD_PATH') ? UPLOAD_PATH : (defined('PUBLIC_PATH') ? PUBLIC_PATH . '/uploads' : null);
        if (!$base) return;

        $subFolders = ['ged', 'factures', 'devis', 'signatures', 'avatars', 'logos', 'exports'];
        $root = $base . '/' . $slug;

        if (!is_dir($root)) {
            if (!@mkdir($root, 0755, true) && !is_dir($root)) {
                error_log('[PlatformController] Impossible de créer le dossier cabinet : ' . $root . ' (vérifier les permissions serveur)');
            }
        }
        foreach ($subFolders as $sub) {
            $path = $root . '/' . $sub;
            if (!is_dir($path)) {
                if (!@mkdir($path, 0755, true) && !is_dir($path)) {
                    error_log('[PlatformController] Impossible de créer le sous-dossier cabinet : ' . $path . ' (vérifier les permissions serveur)');
                }
            }
        }

        // Fichier index.html pour empêcher le listage si Options -Indexes absent
        @file_put_contents($root . '/index.html', '');
    }

    public function updateCabinet(): void
    {
        $id = inputInt('id');
        $name = trim(input('name', ''));
        $email = trim(input('email', ''));
        $plan = input('plan', 'starter');
        $status = input('status', 'active');

        $db = Database::getInstance();
        $db->prepare("UPDATE cabinets SET name = ?, email = ?, plan = ?, status = ?, updated_at = NOW() WHERE id = ?")
            ->execute([$name, $email, $plan, $status, $id]);

        Audit::log('cabinet_updated', 'cabinet', $id);
        flash('success', 'Cabinet mis à jour.');
        redirect('/platform/cabinets');
    }

    public function suspendCabinet(): void
    {
        $id = inputInt('id');
        $db = Database::getInstance();
        $db->prepare("UPDATE cabinets SET status = 'suspended' WHERE id = ?")->execute([$id]);
        Audit::log('cabinet_suspended', 'cabinet', $id);
        flash('success', 'Cabinet suspendu.');
        redirect('/platform/cabinets');
    }

    public function activateCabinet(): void
    {
        $id = inputInt('id');
        $db = Database::getInstance();
        $db->prepare("UPDATE cabinets SET status = 'active' WHERE id = ?")->execute([$id]);
        Audit::log('cabinet_activated', 'cabinet', $id);
        flash('success', 'Cabinet activé.');
        redirect('/platform/cabinets');
    }

    public function accessCabinet(): void
    {
        $id = inputInt('id');
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$id]);
        $cabinet = $stmt->fetch();

        if (!$cabinet) {
            flash('error', 'Cabinet introuvable.');
            redirect('/platform/cabinets');
        }

        // Find cabinet admin
        $stmt = $db->prepare("SELECT u.*, r.name as role_name, r.label as role_label FROM users u JOIN roles r ON u.role_id = r.id WHERE u.cabinet_id = ? AND r.name = 'cabinet_admin' AND u.status = 'active' LIMIT 1");
        $stmt->execute([$id]);
        $admin = $stmt->fetch();

        if (!$admin) {
            flash('error', 'Aucun administrateur actif trouvé pour ce cabinet.');
            redirect('/platform/cabinets');
        }

        // === Mémoriser l'identité super-admin AVANT le basculement ===
        // pour pouvoir revenir en arrière sans relogin
        $_SESSION['shadow_origin'] = [
            'user'        => $_SESSION['user'] ?? null,
            'cabinet'     => $_SESSION['cabinet'] ?? null,
            'permissions' => $_SESSION['permissions'] ?? [],
            'started_at'  => time(),
        ];

        // === Trace côté plateforme AVANT activation du shadow mode ===
        // (pour conserver la preuve de l'intervention dans l'audit super-admin)
        Audit::logPlatform('cabinet_access_start', 'cabinet', $id, [
            'cabinet_name' => $cabinet['name'],
            'cabinet_slug' => $cabinet['slug'],
            'admin_email'  => $admin['email'],
        ]);

        // Login as cabinet admin
        unset($admin['password'], $admin['password_reset_token']);
        $_SESSION['user'] = $admin;
        $_SESSION['user']['is_super_admin'] = 1; // Keep super admin access
        $_SESSION['cabinet'] = $cabinet;

        // Load permissions
        $stmt = $db->prepare("SELECT CONCAT(p.module, '.', p.action) FROM role_permissions rp JOIN permissions p ON rp.permission_id = p.id WHERE rp.role_id = ?");
        $stmt->execute([$admin['role_id']]);
        $_SESSION['permissions'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // === ACTIVATION SHADOW MODE ===
        // À partir d'ici, Audit::log() sera silencieusement bypassé
        $_SESSION['shadow_mode'] = true;

        // Rediriger vers le sous-domaine du cabinet (multi-tenant)
        // La session est partagée grâce au cookie sur .app.wibida.com (cf. bootstrap.php)
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $cabinetUrl = $protocol . '://' . $cabinet['slug'] . '.' . Tenant::mainDomain() . '/dashboard';
        header('Location: ' . $cabinetUrl);
        exit;
    }

    /**
     * Bascule en mode shadow vers un UTILISATEUR SPÉCIFIQUE d'un cabinet.
     * Différence avec accessCabinet() qui prend l'admin par défaut :
     * ici on choisit précisément quel collaborateur impersonner.
     *
     * URL : /platform/cabinets/access-as?cabinet_id=X&user_id=Y
     */
    public function accessCabinetAs(): void
    {
        $cabinetId = inputInt('cabinet_id', 0);
        $userId    = inputInt('user_id', 0);

        if ($cabinetId <= 0 || $userId <= 0) {
            flash('error', 'Paramètres manquants.');
            redirect('/platform/cabinets');
        }

        $db = Database::getInstance();

        // Charger le cabinet
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch();
        if (!$cabinet) {
            flash('error', 'Cabinet introuvable.');
            redirect('/platform/cabinets');
        }

        // Charger l'utilisateur cible (avec contrainte d'appartenance au cabinet)
        $stmt = $db->prepare("
            SELECT u.*, r.name AS role_name, r.label AS role_label
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE u.id = ?
              AND u.cabinet_id = ?
              AND u.deleted_at IS NULL
              AND u.status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$userId, $cabinetId]);
        $targetUser = $stmt->fetch();

        if (!$targetUser) {
            flash('error', 'Utilisateur introuvable, inactif ou non rattaché à ce cabinet.');
            redirect('/platform/cabinets/utilisateurs?id=' . $cabinetId);
        }

        if (empty($targetUser['role_id'])) {
            flash('error', 'Cet utilisateur n\'a pas de rôle attribué — impersonation impossible.');
            redirect('/platform/cabinets/utilisateurs?id=' . $cabinetId);
        }

        // === Sauvegarde session super-admin originale ===
        $_SESSION['shadow_origin'] = [
            'user'        => $_SESSION['user'] ?? null,
            'cabinet'     => $_SESSION['cabinet'] ?? null,
            'permissions' => $_SESSION['permissions'] ?? [],
            'started_at'  => time(),
        ];

        // === Trace côté plateforme ===
        $targetName = trim(($targetUser['first_name'] ?? '') . ' ' . ($targetUser['last_name'] ?? '')) ?: ($targetUser['email'] ?? 'inconnu');
        Audit::logPlatform('cabinet_access_as_user', 'user', (int)$targetUser['id'], [
            'cabinet_id'    => $cabinetId,
            'cabinet_name'  => $cabinet['name'],
            'cabinet_slug'  => $cabinet['slug'],
            'target_email'  => $targetUser['email'],
            'target_name'   => $targetName,
            'target_role'   => $targetUser['role_name'] ?? 'unknown',
        ]);

        // Bascule de session
        unset($targetUser['password'], $targetUser['password_reset_token']);
        $_SESSION['user'] = $targetUser;
        $_SESSION['user']['is_super_admin'] = 1; // Conserve les droits super-admin
        $_SESSION['cabinet'] = $cabinet;

        // Charger les permissions du rôle cible
        $stmt = $db->prepare("
            SELECT CONCAT(p.module, '.', p.action)
            FROM role_permissions rp
            JOIN permissions p ON rp.permission_id = p.id
            WHERE rp.role_id = ?
        ");
        $stmt->execute([$targetUser['role_id']]);
        $_SESSION['permissions'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Activation shadow mode
        $_SESSION['shadow_mode'] = true;

        // Redirection vers le sous-domaine cabinet
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $cabinetUrl = $protocol . '://' . $cabinet['slug'] . '.' . Tenant::mainDomain() . '/dashboard';
        header('Location: ' . $cabinetUrl);
        exit;
    }

    /**
     * Sortie du mode shadow : restaure la session super-admin originale
     * et redirige vers la plateforme. Appelable depuis n'importe quel
     * sous-domaine.
     */
    public function exitShadowMode(): void
    {
        $cabinetId = null;
        $cabinetSlug = null;

        if (!empty($_SESSION['cabinet']['id'])) {
            $cabinetId = (int)$_SESSION['cabinet']['id'];
            $cabinetSlug = (string)($_SESSION['cabinet']['slug'] ?? '');
        }

        // Désactive le shadow mode AVANT de logger pour que l'événement de sortie
        // soit bien enregistré dans la trace plateforme
        unset($_SESSION['shadow_mode']);

        // Restaurer la session super-admin si snapshot disponible
        if (!empty($_SESSION['shadow_origin']['user'])) {
            $duration = time() - (int)($_SESSION['shadow_origin']['started_at'] ?? time());

            Audit::logPlatform('cabinet_access_end', 'cabinet', $cabinetId, [
                'duration_seconds' => $duration,
                'cabinet_slug'     => $cabinetSlug,
            ]);

            $_SESSION['user']        = $_SESSION['shadow_origin']['user'];
            $_SESSION['cabinet']     = $_SESSION['shadow_origin']['cabinet'];
            $_SESSION['permissions'] = $_SESSION['shadow_origin']['permissions'];
            unset($_SESSION['shadow_origin']);
        }

        // Rediriger vers la plateforme (domaine principal)
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $platformUrl = $protocol . '://' . Tenant::mainDomain() . '/platform/cabinets';
        header('Location: ' . $platformUrl);
        exit;
    }

    public function activity(): void
    {
        $db = Database::getInstance();
        $logs = $db->query("SELECT al.*, u.first_name, u.last_name, u.email, c.name as cabinet_name FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id LEFT JOIN cabinets c ON al.cabinet_id = c.id ORDER BY al.created_at DESC LIMIT 100")->fetchAll();

        $pageTitle = 'Journal d\'activité';
        $currentUri = '/platform/activity';

        ob_start();
        include APP_PATH . '/Views/platform/activity.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    // =================================================================
    // =============   GESTION DES PLANS D'ABONNEMENT   ================
    // =================================================================

    /**
     * Liste des plans (actifs et inactifs) + cabinets rattachés à chacun.
     */
    /**
     * Page Plans Pro — onglets : liste / comparateur / stats / historique.
     * Lots 1+2+3 : liste enrichie, comparateur, stats, audit complet.
     */
    public function plans(): void
    {
        $tab = input('tab', 'list');

        $plans         = PlanService::all(true);
        $globalStats   = PlanService::globalStats();
        $statusBreak   = PlanService::statusBreakdown();
        $catalog       = PlanService::moduleCatalog();
        $quotas        = PlanService::QUOTAS;
        $colors        = PlanService::COLORS;
        $badges        = PlanService::BADGES;

        // Onglet Comparateur (Lot 2)
        $comparisonMatrix = null;
        if ($tab === 'compare') {
            $activePlans = array_values(array_filter($plans, fn($p) => !empty($p['is_active'])));
            $comparisonMatrix = PlanComparison::buildMatrix($activePlans, $catalog, $quotas);
        }

        // Onglet Stats (Lot 2)
        $monthlyTrend     = null;
        $conversionRates  = null;
        $mrrByPlan        = null;
        $planMovements    = [];
        if ($tab === 'stats') {
            $monthlyTrend    = PlanComparison::monthlyTrend(12);
            $conversionRates = PlanComparison::conversionRates();
            $mrrByPlan       = PlanComparison::mrrByPlan();
            $planMovements   = PlanComparison::planMovements(60, 15);
        }

        // Onglet Historique (Lot 3) — full audit avec filtres
        $auditFilter = [
            'plan_id'    => inputInt('audit_plan_id', 0),
            'event_type' => trim((string)input('audit_event', '')),
            'days'       => inputInt('audit_days', 30),
        ];
        $auditRows = [];
        if ($tab === 'history') {
            $auditRows = self::filteredAudit($auditFilter);
        }
        $recentAudit = PlanService::recentAudit(20); // Pour mini-aperçu sur tous les onglets

        $cabinetsByPlan = [];
        foreach ($plans as $p) {
            $cabinetsByPlan[$p['slug']] = PlanService::cabinetsForPlan((string)$p['slug'], 50);
        }

        $allCabinets = Database::getInstance()->query("
            SELECT id, name, email, status, plan, created_at
            FROM cabinets WHERE deleted_at IS NULL ORDER BY name ASC
        ")->fetchAll();

        $availableFeatures = self::availableFeatures();

        $pageTitle  = 'Plans & Abonnements';
        $currentUri = '/platform/plans';

        ob_start();
        include APP_PATH . '/Views/platform/plans.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * Récupère l'audit avec filtres (utilisé par onglet Historique).
     */
    private static function filteredAudit(array $filter): array
    {
        $db = Database::getInstance();
        $where  = ["1=1"];
        $params = [];

        if (!empty($filter['plan_id'])) {
            $where[] = "a.plan_id = ?";
            $params[] = (int)$filter['plan_id'];
        }
        if (!empty($filter['event_type'])) {
            $where[] = "a.event_type = ?";
            $params[] = (string)$filter['event_type'];
        }
        $days = max(1, (int)($filter['days'] ?? 30));
        $where[] = "a.created_at >= DATE_SUB(NOW(), INTERVAL " . $days . " DAY)";

        try {
            $sql = "SELECT a.*, sp.name AS plan_name, sp.slug AS plan_slug,
                           u.email AS user_email,
                           CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS user_name
                    FROM subscription_plans_audit a
                    LEFT JOIN subscription_plans sp ON sp.id = a.plan_id
                    LEFT JOIN users u ON u.id = a.triggered_by
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY a.created_at DESC LIMIT 200";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Réordonne les plans (drag-and-drop AJAX).
     */
    public function reorderPlans(): void
    {
        header('Content-Type: application/json');
        $user = currentUser();
        $userId = $user ? (int)($user['id'] ?? 0) : null;

        $orderJson = input('order', '');
        $orderedIds = json_decode((string)$orderJson, true);
        if (!is_array($orderedIds) || empty($orderedIds)) {
            echo json_encode(['ok' => false, 'error' => 'Format invalide']);
            return;
        }
        // Sanitiser : que des entiers
        $orderedIds = array_map('intval', $orderedIds);

        PlanService::reorder($orderedIds, $userId);
        Audit::log('plans_reordered', 'subscription_plan', 0, null, ['order' => $orderedIds]);

        echo json_encode(['ok' => true, 'count' => count($orderedIds)]);
    }

    /**
     * Export PDF du comparateur de plans.
     */
    public function exportComparisonPDF(): void
    {
        $plans   = PlanService::all(true);
        $catalog = PlanService::moduleCatalog();
        $quotas  = PlanService::QUOTAS;
        $brand   = 'CabExpert';

        Audit::log('plans_exported', 'subscription_plan', 0, null, ['format' => 'pdf']);
        PlanComparisonPDF::render($plans, $catalog, $quotas, $brand);
    }

    /**
     * Créer un nouveau plan (version Pro avec quotas + sub_features + meta).
     */
    public function storePlan(): void
    {
        $user = currentUser();
        $userId = $user ? (int)($user['id'] ?? 0) : null;

        $name = trim(input('name', ''));
        if ($name === '') {
            flash('error', 'Le nom du plan est obligatoire.');
            redirect('/platform/plans');
        }

        $rawFeatures    = $this->collectFeatures();
        $rawSubFeatures = $this->collectSubFeatures();

        $data = [
            'name'                => $name,
            'slug'                => trim(input('slug', '')) ?: $name,
            'description'         => trim(input('description', '')),
            'price_monthly'       => inputFloat('price_monthly', 0),
            'price_yearly'        => inputFloat('price_yearly', 0),
            'max_users'           => inputInt('max_users', 5),
            'max_storage_mb'      => inputInt('max_storage_mb', 1000),
            'max_clients'         => inputInt('max_clients', 100),
            'max_invoices_month'  => inputInt('max_invoices_month', 200),
            'max_emails_month'    => inputInt('max_emails_month', 1000),
            'max_ai_extractions'  => inputInt('max_ai_extractions', 50),
            'trial_days'          => inputInt('trial_days', 0),
            'features'            => $rawFeatures,
            'sub_features'        => $rawSubFeatures,
            'badge'               => trim(input('badge', '')),
            'color'               => trim(input('color', 'navy')),
            'display_order'       => inputInt('display_order', 99),
            'is_public'           => input('is_public') ? 1 : 0,
            'is_active'           => input('is_active') ? 1 : 0,
        ];

        $id = PlanService::create($data, $userId);
        if (!$id) {
            flash('error', 'Le slug "' . PlanService::sanitizeSlug($data['slug']) . '" est déjà utilisé.');
            redirect('/platform/plans');
        }

        Audit::log('plan_created', 'subscription_plan', $id, null, ['name' => $name]);
        flash('success', 'Plan « ' . $name . ' » créé avec succès.');
        redirect('/platform/plans');
    }

    /**
     * Mettre à jour un plan existant (version Pro).
     */
    public function updatePlan(): void
    {
        $user = currentUser();
        $userId = $user ? (int)($user['id'] ?? 0) : null;

        $id = inputInt('id');
        $name = trim(input('name', ''));
        if ($id <= 0 || $name === '') {
            flash('error', 'Données invalides.');
            redirect('/platform/plans');
        }
        $current = PlanService::find($id);
        if (!$current) {
            flash('error', 'Plan introuvable.');
            redirect('/platform/plans');
        }

        $rawFeatures    = $this->collectFeatures();
        $rawSubFeatures = $this->collectSubFeatures();

        $data = [
            'name'                => $name,
            'description'         => trim(input('description', '')),
            'price_monthly'       => inputFloat('price_monthly', 0),
            'price_yearly'        => inputFloat('price_yearly', 0),
            'max_users'           => inputInt('max_users', 5),
            'max_storage_mb'      => inputInt('max_storage_mb', 1000),
            'max_clients'         => inputInt('max_clients', 100),
            'max_invoices_month'  => inputInt('max_invoices_month', 200),
            'max_emails_month'    => inputInt('max_emails_month', 1000),
            'max_ai_extractions'  => inputInt('max_ai_extractions', 50),
            'trial_days'          => inputInt('trial_days', 0),
            'features'            => $rawFeatures,
            'sub_features'        => $rawSubFeatures,
            'badge'               => trim(input('badge', '')),
            'color'               => trim(input('color', 'navy')),
            'display_order'       => inputInt('display_order', $current['display_order']),
            'is_public'           => input('is_public') ? 1 : 0,
            'is_active'           => input('is_active') ? 1 : 0,
        ];

        PlanService::update($id, $data, $userId);

        // Propager max_users/max_storage_mb aux cabinets rattachés (rétrocompat schéma)
        $db = Database::getInstance();
        $db->prepare("UPDATE cabinets SET max_users = ?, max_storage_mb = ? WHERE plan = ? AND deleted_at IS NULL")
           ->execute([$data['max_users'], $data['max_storage_mb'], $current['slug']]);

        Audit::log('plan_updated', 'subscription_plan', $id);
        flash('success', 'Plan « ' . $name . ' » mis à jour.');
        redirect('/platform/plans');
    }

    /**
     * Supprime ou désactive un plan selon les rattachements.
     */
    public function deletePlan(): void
    {
        $user = currentUser();
        $userId = $user ? (int)($user['id'] ?? 0) : null;

        $id = inputInt('id');
        if ($id <= 0) {
            flash('error', 'Plan invalide.');
            redirect('/platform/plans');
        }

        $result = PlanService::delete($id, $userId);
        if (!empty($result['deleted'])) {
            Audit::log('plan_deleted', 'subscription_plan', $id);
            flash('success', 'Plan supprimé définitivement.');
        } elseif (!empty($result['deactivated'])) {
            Audit::log('plan_deactivated', 'subscription_plan', $id);
            flash('success', 'Plan désactivé (' . (int)($result['cabinets_count'] ?? 0) . ' cabinet(s) rattaché(s) — suppression bloquée).');
        } else {
            flash('error', $result['message'] ?? 'Suppression impossible.');
        }
        redirect('/platform/plans');
    }

    /**
     * Bascule actif/inactif d'un plan (action rapide).
     */
    public function togglePlanActive(): void
    {
        $user = currentUser();
        $userId = $user ? (int)($user['id'] ?? 0) : null;

        $id = inputInt('id');
        if ($id <= 0 || !PlanService::toggleActive($id, $userId)) {
            flash('error', 'Plan introuvable.');
        } else {
            Audit::log('plan_toggled', 'subscription_plan', $id);
            flash('success', 'Statut du plan mis à jour.');
        }
        redirect('/platform/plans');
    }

    /**
     * Duplique un plan (action rapide).
     */
    public function duplicatePlan(): void
    {
        $user = currentUser();
        $userId = $user ? (int)($user['id'] ?? 0) : null;

        $id = inputInt('id');
        $newId = PlanService::duplicate($id, $userId);
        if (!$newId) {
            flash('error', 'Duplication impossible.');
        } else {
            Audit::log('plan_duplicated', 'subscription_plan', $newId);
            flash('success', 'Plan dupliqué — version inactive et privée par défaut, à éditer.');
        }
        redirect('/platform/plans');
    }

    /**
     * Rattacher un cabinet à un plan.
     * - met à jour cabinets.plan / max_users / max_storage_mb
     * - clôture les subscriptions actives existantes
     * - crée une nouvelle subscription active
     */
    public function assignPlan(): void
    {
        $cabinetId = inputInt('cabinet_id');
        $planId    = inputInt('plan_id');

        if ($cabinetId <= 0 || $planId <= 0) {
            flash('error', 'Paramètres invalides.');
            redirect('/platform/plans');
        }

        $db = Database::getInstance();

        $stmt = $db->prepare("SELECT * FROM subscription_plans WHERE id = ? AND is_active = 1");
        $stmt->execute([$planId]);
        $plan = $stmt->fetch();

        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch();

        if (!$plan || !$cabinet) {
            flash('error', 'Cabinet ou plan introuvable.');
            redirect('/platform/plans');
        }

        // cabinets.plan est un ENUM('starter','pro','enterprise')
        $planEnum = in_array($plan['slug'], ['starter','pro','enterprise'], true) ? $plan['slug'] : 'starter';

        // Rattachement = abonnement payant (plus en trial)
        $db->prepare("UPDATE cabinets SET plan = ?, max_users = ?, max_storage_mb = ?, status = 'active', subscription_ends_at = DATE_ADD(CURDATE(), INTERVAL 1 YEAR), updated_at = NOW() WHERE id = ?")
            ->execute([$planEnum, $plan['max_users'], $plan['max_storage_mb'], $cabinetId]);

        // Clôturer les subscriptions actives
        $db->prepare("UPDATE subscriptions SET status = 'cancelled', updated_at = NOW() WHERE cabinet_id = ? AND status = 'active'")
            ->execute([$cabinetId]);

        // Créer une nouvelle subscription active
        $db->prepare("INSERT INTO subscriptions (cabinet_id, plan_id, status, starts_at, ends_at, amount, payment_method, created_at, updated_at) VALUES (?, ?, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), ?, 'manual', NOW(), NOW())")
            ->execute([$cabinetId, $plan['id'], $plan['price_monthly']]);

        // Invalider le cache du helper CabinetPlan si le cabinet concerné est celui en session
        if (class_exists('CabinetPlan')) {
            CabinetPlan::clearCache();
        }

        Audit::log('plan_assigned', 'cabinet', $cabinetId, null, [
            'plan_id'   => $plan['id'],
            'plan_name' => $plan['name'],
        ]);

        flash('success', 'Cabinet "' . $cabinet['name'] . '" rattaché au plan "' . $plan['name'] . '".');
        redirect('/platform/plans');
    }

    /**
     * Prolonger la période d'essai d'un cabinet.
     * (Accessible depuis la page /platform/cabinets — non routé par défaut ici,
     *  mais utilisable via une route à ajouter si besoin.)
     */
    public function extendTrial(): void
    {
        $cabinetId = inputInt('cabinet_id');
        $days      = inputInt('days', 14);

        if ($cabinetId <= 0 || $days < 1 || $days > 365) {
            flash('error', 'Paramètres invalides.');
            redirect('/platform/cabinets');
        }

        $db = Database::getInstance();

        // Partir de la date existante si encore future, sinon d'aujourd'hui
        $db->prepare("
            UPDATE cabinets
            SET status = 'trial',
                trial_ends_at = DATE_ADD(
                    GREATEST(COALESCE(trial_ends_at, CURDATE()), CURDATE()),
                    INTERVAL ? DAY
                ),
                updated_at = NOW()
            WHERE id = ?
        ")->execute([$days, $cabinetId]);

        if (class_exists('CabinetPlan')) {
            CabinetPlan::clearCache();
        }

        Audit::log('trial_extended', 'cabinet', $cabinetId, null, ['days' => $days]);
        flash('success', 'Période d\'essai prolongée de ' . $days . ' jour(s).');
        redirect('/platform/cabinets');
    }

    /**
     * Renouveler l'abonnement d'un cabinet (après paiement par exemple).
     */
    public function renewSubscription(): void
    {
        $cabinetId = inputInt('cabinet_id');
        $months    = inputInt('months', 12);

        if ($cabinetId <= 0 || $months < 1 || $months > 60) {
            flash('error', 'Paramètres invalides.');
            redirect('/platform/cabinets');
        }

        $db = Database::getInstance();

        $db->prepare("
            UPDATE cabinets
            SET status = 'active',
                subscription_ends_at = DATE_ADD(
                    GREATEST(COALESCE(subscription_ends_at, CURDATE()), CURDATE()),
                    INTERVAL ? MONTH
                ),
                updated_at = NOW()
            WHERE id = ?
        ")->execute([$months, $cabinetId]);

        if (class_exists('CabinetPlan')) {
            CabinetPlan::clearCache();
        }

        Audit::log('subscription_renewed', 'cabinet', $cabinetId, null, ['months' => $months]);
        flash('success', 'Abonnement renouvelé pour ' . $months . ' mois.');
        redirect('/platform/cabinets');
    }

    // -----------------------------------------------------------------
    //  Helpers privés pour les plans
    // -----------------------------------------------------------------

    /**
     * Récupère les features cochées depuis $_POST['features'].
     * Lot 1 Pro : utilise CabinetModuleCatalog si dispo, sinon fallback sur availableFeatures().
     * Retourne ['slug' => bool] pour chaque module top-level.
     */
    private function collectFeatures(): array
    {
        $submitted = $_POST['features'] ?? [];
        if (!is_array($submitted)) $submitted = [];

        $result = [];
        if (class_exists('CabinetModuleCatalog')) {
            foreach (CabinetModuleCatalog::all() as $slug => $m) {
                $result[$slug] = in_array($slug, $submitted, true);
            }
        } else {
            foreach (self::availableFeatures() as $slug => $label) {
                $result[$slug] = in_array($slug, $submitted, true);
            }
        }
        return $result;
    }

    /**
     * Récupère les sous-modules cochés depuis $_POST['sub_features'].
     * Format attendu : tableau de clés du type "module.submodule".
     * Retourne ['module.submodule' => true/false].
     */
    private function collectSubFeatures(): array
    {
        $submitted = $_POST['sub_features'] ?? [];
        if (!is_array($submitted)) $submitted = [];

        $result = [];
        if (class_exists('CabinetModuleCatalog')) {
            foreach (CabinetModuleCatalog::all() as $modSlug => $m) {
                foreach ((array)($m['submodules'] ?? []) as $subKey => $sub) {
                    $result[$subKey] = in_array($subKey, $submitted, true);
                }
            }
        }
        return $result;
    }

    /**
     * Décode le JSON des features en tableau associatif exploitable par la vue.
     */
    private function decodeFeatures($json): array
    {
        if (is_array($json)) {
            $decoded = $json;
        } elseif (is_string($json) && $json !== '') {
            $decoded = json_decode($json, true) ?: [];
        } else {
            $decoded = [];
        }

        $result = [];
        foreach (self::availableFeatures() as $slug => $label) {
            $result[$slug] = !empty($decoded[$slug]);
        }
        return $result;
    }


    // ========================================================================
    // CONFIGURATION IA (clé Anthropic, modèle, activation)
    // ========================================================================

    /**
     * Page de configuration IA (super-admin seulement).
     */
    public function aiSettings(): void
    {
        $this->requireSuperAdmin();
        $db = Database::getInstance();

        $settings = [];
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE cabinet_id = 0 AND `group` = 'ai'");
        $stmt->execute();
        foreach ($stmt->fetchAll() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        // Masquer la clé pour affichage (afficher ****XXXX)
        $apiKey = $settings['anthropic_api_key'] ?? '';
        $apiKeyMasked = $apiKey ? (str_repeat('*', max(0, strlen($apiKey) - 6)) . substr($apiKey, -6)) : '';

        $aiEnabled = ($settings['ai_enabled'] ?? '0') === '1';
        $model = $settings['ai_model'] ?? 'claude-haiku-4-5-20251001';
        $usageCount = (int)($settings['ai_usage_count'] ?? 0);
        $usageMonth = $settings['ai_usage_month'] ?? date('Y-m');

        $pageTitle = 'Configuration IA';
        $currentUri = '/platform/ai-settings';
        ob_start();
        include APP_PATH . '/Views/platform/ai-settings.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * Sauvegarde de la configuration IA.
     */
    public function saveAiSettings(): void
    {
        $this->requireSuperAdmin();

        $apiKey = trim(input('anthropic_api_key', ''));
        $model = trim(input('ai_model', 'claude-haiku-4-5-20251001'));
        $aiEnabled = input('ai_enabled') === '1' ? '1' : '0';

        // Si la clé commence par "***" on ne la modifie pas (masquée à l'écran)
        if (strpos($apiKey, '*') !== 0 && $apiKey !== '') {
            AiExtractor::setSetting('anthropic_api_key', $apiKey, 'string', 'ai');
        }

        AiExtractor::setSetting('ai_model', $model, 'string', 'ai');
        AiExtractor::setSetting('ai_enabled', $aiEnabled, 'bool', 'ai');

        Audit::log('ai_settings_updated', 'settings', 0, null, [
            'ai_enabled' => $aiEnabled,
            'model' => $model,
        ]);

        flash('success', '✅ Configuration IA enregistrée.');
        redirect('/platform/ai-settings');
    }

    /**
     * Test de la clé API.
     */
    public function testAiKey(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        $apiKey = trim(input('anthropic_api_key', ''));
        // Si clé masquée, utiliser la vraie clé stockée
        if (empty($apiKey) || strpos($apiKey, '*') === 0) {
            $apiKey = AiExtractor::getApiKey();
        }

        $result = AiExtractor::testApiKey($apiKey);
        jsonResponse($result);
    }

    /**
     * Page de monitoring usage IA (super admin).
     * GET /platform/ai-usage
     */
    public function aiUsage(): void
    {
        $this->requireSuperAdmin();

        // Stats globales plateforme
        $platformStats = AiQuotaManager::getPlatformStats();

        // Logs récents (50 derniers, tous cabinets)
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT l.*, c.name AS cabinet_name,
                       CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) AS user_name
                FROM ai_extraction_logs l
                JOIN cabinets c ON c.id = l.cabinet_id
                LEFT JOIN users u ON u.id = l.user_id
                ORDER BY l.id DESC
                LIMIT 50
            ");
            $stmt->execute();
            $recentLogs = $stmt->fetchAll();
        } catch (Throwable $e) {
            $recentLogs = [];
        }

        // Tendance globale 6 mois
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $mStart = date('Y-m-01', strtotime("-$i months"));
            $mEnd = date('Y-m-t 23:59:59', strtotime("-$i months"));
            try {
                $stmt = $db->prepare("
                    SELECT COUNT(*) AS nb, COALESCE(SUM(cost_eur), 0) AS cost
                    FROM ai_extraction_logs
                    WHERE success = 1 AND created_at BETWEEN ? AND ?
                ");
                $stmt->execute([$mStart, $mEnd]);
                $row = $stmt->fetch() ?: ['nb' => 0, 'cost' => 0];
            } catch (Throwable $e) {
                $row = ['nb' => 0, 'cost' => 0];
            }
            $moisFr = ['', 'Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
            $monthly[] = [
                'short' => $moisFr[(int)date('n', strtotime($mStart))] ?? '',
                'count' => (int)$row['nb'],
                'cost'  => (float)$row['cost'],
            ];
        }

        $pageTitle = '🤖 Monitoring IA';
        $currentUri = '/platform/ai-usage';
        ob_start();
        include APP_PATH . '/Views/platform/ai-usage.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    private function requireSuperAdmin(): void
    {
        $user = currentUser();
        if (!$user || !($user['is_super_admin'] ?? 0)) {
            http_response_code(403);
            die('Accès refusé.');
        }
    }

    /**
     * GET /platform/ai-debug?id=X
     * Page debug : affiche raw_response d'un log d'extraction.
     */
    public function aiDebug(): void
    {
        $this->requireSuperAdmin();

        $logId = inputInt('id', 0);
        $db = Database::getInstance();

        if ($logId > 0) {
            $stmt = $db->prepare("
                SELECT l.*, c.name AS cabinet_name,
                       CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) AS user_name
                FROM ai_extraction_logs l
                JOIN cabinets c ON c.id = l.cabinet_id
                LEFT JOIN users u ON u.id = l.user_id
                WHERE l.id = ?
            ");
            $stmt->execute([$logId]);
            $log = $stmt->fetch();
        } else {
            $log = null;
        }

        // Liste des 20 derniers logs (avec ou sans raw)
        $stmt = $db->prepare("
            SELECT l.id, l.created_at, l.cabinet_id, l.section, l.file_name,
                   l.success, l.entries_count, l.confidence, l.tokens_out,
                   c.name AS cabinet_name,
                   (l.raw_response IS NOT NULL) AS has_raw
            FROM ai_extraction_logs l
            JOIN cabinets c ON c.id = l.cabinet_id
            ORDER BY l.id DESC
            LIMIT 20
        ");
        $stmt->execute();
        $logs = $stmt->fetchAll();

        $pageTitle = '🐛 Debug IA';
        $currentUri = '/platform/ai-debug';
        ob_start();
        include APP_PATH . '/Views/platform/ai-debug.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }


    // ========================================================================
    // PARAMÈTRES PLATEFORME (7 onglets)
    // ========================================================================

    /**
     * Page principale /platform/settings avec onglets.
     */
    public function settings(): void
    {
        $this->requireSuperAdmin();

        $tab = input('tab', 'quotas');
        $allowedTabs = ['branding', 'smtp', 'notifications', 'ai', 'quotas', 'backups', 'maintenance', 'security'];
        if (!in_array($tab, $allowedTabs)) $tab = 'quotas';

        // Préparer les données communes
        $data = [
            'tab' => $tab,
            'branding' => PlatformSettings::getGroup('branding'),
            'smtp' => PlatformSettings::getGroup('smtp'),
            'notifications' => PlatformSettings::getGroup('notifications'),
            'ai' => PlatformSettings::getGroup('ai'),
            'quotas_cfg' => PlatformSettings::getGroup('quotas'),
            'backups' => PlatformSettings::getGroup('backups'),
            'maintenance' => PlatformSettings::getGroup('maintenance'),
            'security' => PlatformSettings::getGroup('security'),
        ];

        // Pour l'onglet quotas : charger usage AVEC PAGINATION
        if ($tab === 'quotas') {
            // Paramètres pagination
            $perPage = 10;
            $search = trim(input('q', ''));

            // Compter total puis construire pagination
            $totalCabinets = QuotaManager::countAllCabinets($search);
            $data['quotas_pagination'] = Paginator::build($totalCabinets, $perPage, $search, null, ['tab' => 'quotas']);

            // Totaux plateforme : toujours sur TOUS les cabinets (pas de pagination)
            $data['platform_totals'] = QuotaManager::platformTotals();

            // Liste paginée
            $data['cabinets_usage'] = QuotaManager::forAllCabinets(
                $data['quotas_pagination']['limit'],
                $data['quotas_pagination']['offset'],
                $search
            );
            $data['quotas_total_count'] = $totalCabinets;
            $data['quotas_search'] = $search;
        }

        // Pour l'onglet backups : historique depuis la table backups (tous cabinets)
        if ($tab === 'backups') {
            $db = Database::getInstance();

            // Paramètres pagination pour l'historique récent
            $perPage = 15;
            $search = trim(input('q', ''));

            // Compter total (avec filtre éventuel)
            $countSql = "SELECT COUNT(*) FROM backups b
                         LEFT JOIN cabinets c ON c.id = b.cabinet_id
                         WHERE b.cabinet_id IS NOT NULL";
            $countParams = [];
            if ($search !== '') {
                $countSql .= " AND (c.name LIKE ? OR b.filename LIKE ? OR b.label LIKE ?)";
                $countParams = ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%'];
            }
            $countStmt = $db->prepare($countSql);
            $countStmt->execute($countParams);
            $totalBackups = (int)$countStmt->fetchColumn();

            $data['backups_pagination'] = Paginator::build($totalBackups, $perPage, $search, null, ['tab' => 'backups']);
            $data['backups_search'] = $search;
            $data['backups_total_count'] = $totalBackups;

            // Charger la page
            $sql = "SELECT b.*, c.name AS cabinet_name
                    FROM backups b
                    LEFT JOIN cabinets c ON c.id = b.cabinet_id
                    WHERE b.cabinet_id IS NOT NULL";
            $params = [];
            if ($search !== '') {
                $sql .= " AND (c.name LIKE ? OR b.filename LIKE ? OR b.label LIKE ?)";
                $params = ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%'];
            }
            $sql .= " ORDER BY b.created_at DESC LIMIT " . (int)$data['backups_pagination']['limit']
                  . " OFFSET " . (int)$data['backups_pagination']['offset'];

            $bhStmt = $db->prepare($sql);
            $bhStmt->execute($params);
            $data['backup_history'] = $bhStmt->fetchAll();

            // Backups GLOBAUX (cabinet_id IS NULL)
            $data['global_backups'] = class_exists('GlobalBackupEngine')
                ? GlobalBackupEngine::listBackups(10)
                : [];

            // Liste des cabinets pour le sélecteur de restauration
            $data['cabinets_list'] = $db->query("SELECT id, name, slug FROM cabinets WHERE deleted_at IS NULL ORDER BY name")->fetchAll();

            // Backups COMPLETS (BDD + fichiers, type='files')
            $data['full_backups'] = class_exists('FilesBackupEngine')
                ? FilesBackupEngine::listBackups(null, 15)
                : [];

            // Configuration CLOUD (kDrive WebDAV) + masquer password
            $data['cloud'] = PlatformSettings::getGroup('cloud');
            $cloudPass = $data['cloud']['cloud_password'] ?? '';
            $data['cloud']['cloud_password_masked'] = $cloudPass ? str_repeat('•', min(strlen($cloudPass), 12)) : '';
            $data['cloud_configured'] = class_exists('CloudUploader') && CloudUploader::isConfigured();

            // Charger la cron_key et construire l'URL de base pour les crons
            $appConfig = require CONFIG_PATH . '/app.php';
            $data['cron_key'] = $appConfig['cron_key'] ?? '';
            $scheme = (($_SERVER['HTTPS'] ?? '') === 'on') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'app.wibida.com';
            // Forcer le domaine principal (pas un sous-domaine cabinet)
            if (strpos($host, '.') !== false) {
                $parts = explode('.', $host);
                if (count($parts) > 2) {
                    // Garde les 2 derniers segments (domaine principal)
                    $host = implode('.', array_slice($parts, -2));
                    // Préfixer "app." si l'URL canonique est app.<domain>
                    $host = 'app.' . $host;
                }
            }
            $data['cron_base_url'] = $scheme . '://' . $host;
        }

        // Masquer la clé IA et le password SMTP pour affichage
        $iaKey = $data['ai']['anthropic_api_key'] ?? '';
        $data['ai']['anthropic_api_key_masked'] = $iaKey ? (str_repeat('*', max(0, strlen($iaKey) - 6)) . substr($iaKey, -6)) : '';

        $smtpPass = $data['smtp']['smtp_password'] ?? '';
        $data['smtp']['smtp_password_masked'] = $smtpPass ? str_repeat('•', min(strlen($smtpPass), 12)) : '';

        $pageTitle = 'Paramètres plateforme';
        $currentUri = '/platform/settings';
        extract($data);
        ob_start();
        include APP_PATH . '/Views/platform/settings.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * Sauvegarde SETTINGS BRANDING.
     */
    public function saveBranding(): void
    {
        $this->requireSuperAdmin();

        // Champs simples
        $simpleFields = ['app_name', 'app_tagline', 'support_email', 'support_phone'];
        foreach ($simpleFields as $f) {
            $v = trim(input($f, ''));
            PlatformSettings::set($f, $v, 'string', 'branding');
        }

        // Couleurs : valider format hex avant de sauvegarder (sinon ignorer = revenir au défaut)
        foreach (['primary_color', 'accent_color'] as $f) {
            $v = trim(input($f, ''));
            // Si c'est un hex valide, sauvegarder. Sinon vider (= utiliser défaut)
            if (PlatformSettings::isValidHexColor($v)) {
                PlatformSettings::set($f, strtolower($v), 'string', 'branding');
            } else {
                PlatformSettings::set($f, '', 'string', 'branding');
            }
        }

        // Logo : 2 cas — upload de fichier OU URL textuelle
        $logoUrl = trim(input('app_logo_url', ''));

        // Si un fichier a été uploadé, le traiter en priorité
        if (!empty($_FILES['app_logo_file']['tmp_name']) && $_FILES['app_logo_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['app_logo_file'];

            // Validation
            $allowedMimes = ['image/png', 'image/jpeg', 'image/gif', 'image/svg+xml', 'image/webp'];
            $mime = mime_content_type($file['tmp_name']);
            if (!in_array($mime, $allowedMimes, true)) {
                flash('error', '❌ Format de logo non supporté. Utilisez PNG, JPG, GIF, SVG ou WebP.');
                redirect('/platform/settings?tab=branding');
            }
            if ($file['size'] > 2 * 1024 * 1024) { // 2 Mo max
                flash('error', '❌ Logo trop volumineux. Maximum 2 Mo.');
                redirect('/platform/settings?tab=branding');
            }

            // Préparer dossier de destination
            $destDir = (defined('PUBLIC_PATH') ? PUBLIC_PATH : dirname(APP_PATH) . '/public') . '/uploads/branding';
            if (!is_dir($destDir) && !@mkdir($destDir, 0755, true) && !is_dir($destDir)) {
                error_log('[PlatformController] Impossible de créer le dossier branding : ' . $destDir . ' (vérifier les permissions serveur)');
            }

            // Extension
            $extMap = [
                'image/png' => 'png',
                'image/jpeg' => 'jpg',
                'image/gif' => 'gif',
                'image/svg+xml' => 'svg',
                'image/webp' => 'webp',
            ];
            $ext = $extMap[$mime] ?? 'png';
            $filename = 'logo_' . time() . '.' . $ext;
            $destPath = $destDir . '/' . $filename;

            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                @chmod($destPath, 0644);
                $logoUrl = '/uploads/branding/' . $filename;
            } else {
                flash('error', '❌ Erreur lors de l\'enregistrement du logo.');
                redirect('/platform/settings?tab=branding');
            }
        }

        PlatformSettings::set('app_logo_url', $logoUrl, 'string', 'branding');

        Audit::log('platform_branding_updated', 'settings', 0);
        flash('success', '🎨 Branding mis à jour. Rafraîchissez la page (F5) pour voir les changements.');
        redirect('/platform/settings?tab=branding');
    }

    /**
     * Sauvegarde SETTINGS SMTP.
     */
    public function saveSmtp(): void
    {
        $this->requireSuperAdmin();

        $smtpEnabled = input('smtp_enabled') === '1' ? '1' : '0';
        PlatformSettings::set('smtp_enabled', $smtpEnabled, 'bool', 'smtp');
        PlatformSettings::set('smtp_host', trim(input('smtp_host', '')), 'string', 'smtp');
        PlatformSettings::set('smtp_port', (int)input('smtp_port', 465), 'int', 'smtp');
        PlatformSettings::set('smtp_encryption', input('smtp_encryption', 'ssl'), 'string', 'smtp');
        PlatformSettings::set('smtp_username', trim(input('smtp_username', '')), 'string', 'smtp');
        PlatformSettings::set('smtp_from_email', trim(input('smtp_from_email', '')), 'string', 'smtp');
        PlatformSettings::set('smtp_from_name', trim(input('smtp_from_name', '')), 'string', 'smtp');

        // Password : ne pas remplacer si masqué
        $password = input('smtp_password', '');
        if (!empty($password) && strpos($password, '•') === false) {
            PlatformSettings::set('smtp_password', $password, 'string', 'smtp');
        }

        Audit::log('platform_smtp_updated', 'settings', 0);
        flash('success', '✉️ Configuration SMTP enregistrée.');
        redirect('/platform/settings?tab=smtp');
    }

    /**
     * Test SMTP : envoie un email au super-admin connecté.
     */
    public function testSmtp(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        $email = trim(input('test_email', ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['success' => false, 'error' => 'Adresse email invalide.'], 400);
        }

        $result = Mailer::test($email);
        jsonResponse($result);
    }

    /**
     * Sauvegarde SETTINGS NOTIFICATIONS.
     */
    public function saveNotifications(): void
    {
        $this->requireSuperAdmin();

        $enabled = input('notif_email_enabled') === '1' ? '1' : '0';
        PlatformSettings::set('notif_email_enabled', $enabled, 'bool', 'notifications');

        // Events (checkboxes multiples)
        $events = [
            'document_uploaded', 'saisie_submitted', 'saisie_validated', 'saisie_rejected',
            'period_deadline', 'user_invited', 'quota_exceeded'
        ];
        $eventsJson = [];
        foreach ($events as $ev) {
            $eventsJson[$ev] = input('event_' . $ev) === '1';
        }
        PlatformSettings::set('notif_email_events', json_encode($eventsJson), 'json', 'notifications');

        $digest = input('notif_digest_frequency', 'realtime');
        if (!in_array($digest, ['realtime', 'hourly', 'daily'])) $digest = 'realtime';
        PlatformSettings::set('notif_digest_frequency', $digest, 'string', 'notifications');

        Audit::log('platform_notifications_updated', 'settings', 0);
        flash('success', '🔔 Règles de notifications enregistrées.');
        redirect('/platform/settings?tab=notifications');
    }

    /**
     * Sauvegarde SETTINGS QUOTAS.
     */
    public function saveQuotas(): void
    {
        $this->requireSuperAdmin();

        $warn = max(0, min(100, (int)input('quota_warning_threshold', 80)));
        $crit = max(0, min(200, (int)input('quota_critical_threshold', 100)));
        $action = input('quota_exceeded_action', 'warn');
        if (!in_array($action, ['warn', 'block', 'notify'])) $action = 'warn';

        PlatformSettings::set('quota_warning_threshold', $warn, 'int', 'quotas');
        PlatformSettings::set('quota_critical_threshold', $crit, 'int', 'quotas');
        PlatformSettings::set('quota_exceeded_action', $action, 'string', 'quotas');

        Audit::log('platform_quotas_updated', 'settings', 0);
        flash('success', '📊 Paramètres quotas enregistrés.');
        redirect('/platform/settings?tab=quotas');
    }

    /**
     * Sauvegarde SETTINGS BACKUPS.
     */
    public function saveBackups(): void
    {
        $this->requireSuperAdmin();

        $enabled = input('auto_backup_enabled') === '1' ? '1' : '0';
        $freq = input('backup_frequency', 'daily');
        if (!in_array($freq, ['daily', 'weekly', 'manual'])) $freq = 'daily';
        $retention = max(1, min(365, (int)input('backup_retention_days', 30)));
        $storage = input('backup_storage', 'local');
        if (!in_array($storage, ['local', 's3', 'ftp'])) $storage = 'local';

        PlatformSettings::set('auto_backup_enabled', $enabled, 'bool', 'backups');
        PlatformSettings::set('backup_frequency', $freq, 'string', 'backups');
        PlatformSettings::set('backup_retention_days', $retention, 'int', 'backups');
        PlatformSettings::set('backup_storage', $storage, 'string', 'backups');

        Audit::log('platform_backups_updated', 'settings', 0);
        flash('success', '💾 Paramètres backup enregistrés.');
        redirect('/platform/settings?tab=backups');
    }

    /**
     * Lancer un backup manuel.
     */
    public function runBackup(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        if (!class_exists('BackupEngine')) {
            jsonResponse(['success' => false, 'error' => 'BackupEngine non disponible.'], 500);
        }

        $db = Database::getInstance();
        $userId = Auth::id();
        $startTime = microtime(true);

        try {
            // Lancer un backup pour TOUS les cabinets actifs
            $cabinets = $db->query("SELECT id, name FROM cabinets WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
            $engine = new BackupEngine();

            $totalSize = 0;
            $okCount = 0;
            $failCount = 0;
            $errors = [];
            $cabinetsResults = [];

            foreach ($cabinets as $cab) {
                try {
                    $result = $engine->runForCabinet((int)$cab['id'], $userId, 'Backup global super-admin');
                    if (!empty($result['success']) || !empty($result['ok'])) {
                        $okCount++;
                        $size = (int)($result['size_bytes'] ?? $result['file_size'] ?? $result['size'] ?? 0);
                        $totalSize += $size;
                        $cabinetsResults[] = ['name' => $cab['name'], 'ok' => true, 'size' => $size];
                    } else {
                        $failCount++;
                        $err = $result['error'] ?? 'inconnu';
                        $errors[] = $cab['name'] . ' : ' . $err;
                        $cabinetsResults[] = ['name' => $cab['name'], 'ok' => false, 'error' => $err];
                    }
                } catch (Throwable $e) {
                    $failCount++;
                    $errors[] = $cab['name'] . ' : ' . $e->getMessage();
                    $cabinetsResults[] = ['name' => $cab['name'], 'ok' => false, 'error' => $e->getMessage()];
                }
            }

            $duration = round(microtime(true) - $startTime);

            // Mémoriser dans settings la dernière exécution globale
            PlatformSettings::set('backup_last_run', date('Y-m-d H:i:s'), 'string', 'backups');

            // Audit log
            Audit::log('platform_backup_run', 'backups', 0, null, [
                'ok' => $okCount, 'fail' => $failCount, 'total_size' => $totalSize,
            ]);

            jsonResponse([
                'success' => $failCount === 0,
                'duration' => $duration,
                'size' => $totalSize,
                'cabinets_ok' => $okCount,
                'cabinets_fail' => $failCount,
                'errors' => $errors,
                'cabinets_results' => $cabinetsResults,
                'message' => "✅ Backup global terminé : $okCount cabinet(s) OK"
                           . ($failCount > 0 ? ", $failCount échec(s)" : '')
                           . " · " . self::formatBytes($totalSize) . " total · {$duration}s",
            ]);

        } catch (Throwable $e) {
            jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Lancer une sauvegarde GLOBALE de toute l'application en un seul fichier.
     */
    public function runGlobalBackup(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        if (!class_exists('GlobalBackupEngine')) {
            jsonResponse(['success' => false, 'error' => 'GlobalBackupEngine non disponible.'], 500);
        }

        // Augmenter les limites pour les gros backups
        @set_time_limit(600);
        @ini_set('memory_limit', '512M');

        $userId = Auth::id();

        try {
            $engine = new GlobalBackupEngine();
            $result = $engine->run($userId, 'Backup global manuel super-admin');

            if (!empty($result['success'])) {
                Audit::log('platform_global_backup', 'backups', 0, null, [
                    'tables' => $result['tables_count'],
                    'rows' => $result['rows_count'],
                    'size' => $result['size'],
                    'duration' => $result['duration'],
                ]);

                jsonResponse([
                    'success' => true,
                    'filename' => $result['filename'],
                    'size' => $result['size'],
                    'size_formatted' => self::formatBytes($result['size']),
                    'tables_count' => $result['tables_count'],
                    'rows_count' => $result['rows_count'],
                    'duration' => $result['duration'],
                    'message' => "✅ Backup global terminé : {$result['tables_count']} tables, {$result['rows_count']} lignes, "
                                . self::formatBytes($result['size']) . " · {$result['duration']}s",
                ]);
            } else {
                jsonResponse(['success' => false, 'error' => $result['error'] ?? 'Erreur inconnue'], 500);
            }
        } catch (Throwable $e) {
            jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Télécharger un backup global.
     */
    public function downloadGlobalBackup(): void
    {
        $this->requireSuperAdmin();

        $id = (int)input('id', 0);
        if ($id <= 0) {
            http_response_code(400);
            die('ID invalide');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM backups WHERE id = ? AND cabinet_id IS NULL");
        $stmt->execute([$id]);
        $backup = $stmt->fetch();

        if (!$backup) {
            http_response_code(404);
            die('Backup introuvable');
        }

        $filePath = GlobalBackupEngine::fullPath($backup['file_path']);
        if (!file_exists($filePath)) {
            http_response_code(404);
            die('Fichier introuvable sur le serveur : ' . htmlspecialchars($backup['file_path']));
        }

        Audit::log('platform_global_backup_download', 'backups', $id);

        // Headers de téléchargement
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache');

        readfile($filePath);
        exit;
    }

    /**
     * Vérifier l'intégrité d'un backup global (sans le restaurer).
     * Décompresse en mémoire et analyse le contenu.
     */
    public function verifyGlobalBackup(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        $id = (int)input('id', 0);
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'ID invalide'], 400);
        }

        @set_time_limit(120);
        @ini_set('memory_limit', '512M');

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM backups WHERE id = ? AND cabinet_id IS NULL");
        $stmt->execute([$id]);
        $backup = $stmt->fetch();

        if (!$backup) {
            jsonResponse(['success' => false, 'error' => 'Backup introuvable'], 404);
        }

        $filePath = GlobalBackupEngine::fullPath($backup['file_path']);
        if (!file_exists($filePath)) {
            jsonResponse(['success' => false, 'error' => 'Fichier introuvable : ' . $backup['file_path']], 404);
        }

        $startTime = microtime(true);

        try {
            // Lire le fichier (décompression .gz si nécessaire)
            if (str_ends_with($filePath, '.gz')) {
                if (!function_exists('gzdecode')) {
                    jsonResponse(['success' => false, 'error' => 'Extension PHP zlib manquante.'], 500);
                }
                $rawContent = file_get_contents($filePath);
                if ($rawContent === false) {
                    jsonResponse(['success' => false, 'error' => 'Impossible de lire le fichier.'], 500);
                }
                $sql = gzdecode($rawContent);
                if ($sql === false) {
                    jsonResponse(['success' => false, 'error' => 'Décompression .gz échouée — fichier corrompu ?'], 500);
                }
                $rawSize = strlen($rawContent);
                $uncompressedSize = strlen($sql);
            } else {
                $sql = file_get_contents($filePath);
                $rawSize = strlen($sql);
                $uncompressedSize = $rawSize;
            }

            if (empty($sql)) {
                jsonResponse(['success' => false, 'error' => 'Fichier vide.'], 500);
            }

            // === ANALYSE DU CONTENU ===
            $checks = [];
            $warnings = [];
            $errors = [];

            // 1. Header présent
            $hasHeader = (strpos($sql, '-- Sauvegarde GLOBALE') !== false)
                      || (strpos($sql, 'CabExpert') !== false)
                      || (strpos($sql, 'Sauvegarde') !== false);
            $checks['header'] = [
                'label' => 'En-tête de fichier valide',
                'ok' => $hasHeader,
            ];
            if (!$hasHeader) $warnings[] = "L'en-tête du fichier ne correspond pas au format attendu.";

            // 2. Footer présent
            $hasFooter = (strpos($sql, '-- FIN du backup') !== false)
                      || (strpos($sql, 'FOREIGN_KEY_CHECKS=1') !== false);
            $checks['footer'] = [
                'label' => 'Footer présent (fichier complet)',
                'ok' => $hasFooter,
            ];
            if (!$hasFooter) $errors[] = "❌ Footer manquant — le fichier est probablement TRONQUÉ. Backup INVALIDE !";

            // 3. Compter les CREATE TABLE
            $createCount = preg_match_all('/^\s*CREATE\s+TABLE\s+`/im', $sql);
            $checks['create_table'] = [
                'label' => "$createCount CREATE TABLE détectés",
                'ok' => $createCount >= 50, // attendu : 62
                'count' => $createCount,
            ];
            if ($createCount < 50) $warnings[] = "Seulement $createCount tables créées (attendu ~62).";

            // 4. Compter les INSERT INTO
            $insertCount = preg_match_all('/^\s*INSERT\s+INTO\s+`/im', $sql);
            $checks['insert'] = [
                'label' => number_format($insertCount, 0, ',', ' ') . " INSERT INTO détectés",
                'ok' => $insertCount > 0,
                'count' => $insertCount,
            ];
            if ($insertCount === 0) $errors[] = "❌ Aucune donnée trouvée — backup VIDE.";

            // 5. Tables critiques présentes
            $criticalTables = ['cabinets', 'users', 'roles', 'clients', 'dossiers', 'subscription_plans'];
            $missingCritical = [];
            $foundCritical = [];
            foreach ($criticalTables as $tbl) {
                if (preg_match('/CREATE\s+TABLE\s+`' . preg_quote($tbl, '/') . '`/i', $sql)) {
                    $foundCritical[] = $tbl;
                } else {
                    $missingCritical[] = $tbl;
                }
            }
            $checks['critical_tables'] = [
                'label' => count($foundCritical) . '/' . count($criticalTables) . ' tables critiques présentes',
                'ok' => empty($missingCritical),
                'found' => $foundCritical,
                'missing' => $missingCritical,
            ];
            if (!empty($missingCritical)) {
                $errors[] = "❌ Tables critiques MANQUANTES : " . implode(', ', $missingCritical);
            }

            // 6. Compter les lignes par table critique (échantillon)
            $tableStats = [];
            foreach ($foundCritical as $tbl) {
                $count = preg_match_all('/INSERT\s+INTO\s+`' . preg_quote($tbl, '/') . '`/i', $sql);
                $tableStats[$tbl] = $count;
            }

            // 7. Vérification SQL valide (structure basique)
            $hasSetForeign = strpos($sql, 'SET FOREIGN_KEY_CHECKS=0') !== false;
            $checks['sql_structure'] = [
                'label' => 'Structure SQL standard (FOREIGN_KEY_CHECKS)',
                'ok' => $hasSetForeign,
            ];

            $duration = round(microtime(true) - $startTime, 1);
            $compressionRatio = $rawSize > 0 ? round($uncompressedSize / $rawSize, 1) : 0;

            // Score global
            $totalChecks = count($checks);
            $passedChecks = count(array_filter($checks, fn($c) => $c['ok']));
            $score = round(($passedChecks / $totalChecks) * 100);

            $globalStatus = empty($errors) ? (empty($warnings) ? 'success' : 'warning') : 'error';

            jsonResponse([
                'success' => true,
                'global_status' => $globalStatus,
                'score' => $score,
                'checks' => $checks,
                'warnings' => $warnings,
                'errors' => $errors,
                'stats' => [
                    'compressed_size' => $rawSize,
                    'compressed_size_formatted' => self::formatBytes($rawSize),
                    'uncompressed_size' => $uncompressedSize,
                    'uncompressed_size_formatted' => self::formatBytes($uncompressedSize),
                    'compression_ratio' => $compressionRatio,
                    'tables_count' => $createCount,
                    'inserts_count' => $insertCount,
                    'duration' => $duration,
                ],
                'table_stats' => $tableStats,
                'message' => match($globalStatus) {
                    'success' => "✅ Backup VALIDE et restaurable.",
                    'warning' => "⚠️ Backup probablement OK avec quelques avertissements.",
                    'error' => "❌ Backup INVALIDE — restauration risquée.",
                    default => 'Vérification terminée.',
                },
            ]);

        } catch (Throwable $e) {
            jsonResponse(['success' => false, 'error' => 'Exception : ' . $e->getMessage()], 500);
        }
    }

    /**
     * Supprimer un backup global.
     */
    public function deleteGlobalBackup(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        $id = (int)input('id', 0);
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'ID invalide'], 400);
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM backups WHERE id = ? AND cabinet_id IS NULL");
        $stmt->execute([$id]);
        $backup = $stmt->fetch();

        if (!$backup) {
            jsonResponse(['success' => false, 'error' => 'Backup introuvable'], 404);
        }

        // Supprimer le fichier physique
        $filePath = GlobalBackupEngine::fullPath($backup['file_path']);
        if (file_exists($filePath)) {
            @unlink($filePath);
        }

        // Supprimer en BDD
        $db->prepare("DELETE FROM backups WHERE id = ?")->execute([$id]);

        Audit::log('platform_global_backup_delete', 'backups', $id);
        jsonResponse(['success' => true]);
    }

    // ========================================================================
    // RESTAURATION — Modes global et par cabinet, avec sécurité maximale
    // ========================================================================

    /**
     * Restauration GLOBALE (toute la plateforme).
     * Sécurité : exige mot de passe super-admin + crée backup avant.
     */
    public function restoreGlobal(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        @set_time_limit(900); // 15 min
        @ini_set('memory_limit', '1024M');

        $userId = Auth::id();
        $backupId = (int)input('backup_id', 0);
        $password = input('password', '');

        if ($backupId <= 0) {
            jsonResponse(['success' => false, 'error' => 'Backup ID invalide'], 400);
        }
        if (empty($password)) {
            jsonResponse(['success' => false, 'error' => 'Mot de passe requis pour restaurer'], 400);
        }

        // Vérifier mot de passe super-admin
        if (!$this->verifyAdminPassword($userId, $password)) {
            // Audit même les tentatives échouées
            Audit::log('platform_restore_password_failed', 'backups', $backupId);
            jsonResponse(['success' => false, 'error' => '❌ Mot de passe incorrect. Vérifiez votre mot de passe super-admin.'], 401);
        }

        // Lancer la restauration
        if (!class_exists('RestoreEngine')) {
            jsonResponse(['success' => false, 'error' => 'RestoreEngine non disponible.'], 500);
        }

        $engine = new RestoreEngine();
        $result = $engine->restoreGlobal($backupId, $userId);

        if (!empty($result['success'])) {
            jsonResponse([
                'success' => true,
                'pre_backup_id' => $result['pre_backup_id'],
                'pre_backup_filename' => $result['pre_backup_filename'],
                'tables_restored' => $result['tables_restored'],
                'statements' => $result['statements'],
                'errors_count' => $result['errors_count'],
                'duration' => $result['duration'],
                'verify' => $result['verify'],
                'log' => $result['log'],
                'message' => "✅ Restauration globale réussie : {$result['statements']} requêtes en {$result['duration']}s",
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'error' => $result['error'] ?? 'Erreur inconnue',
                'log' => $result['log'] ?? [],
                'pre_backup_id' => $result['pre_backup_id'] ?? null,
            ], 500);
        }
    }

    /**
     * Restauration d'UN cabinet uniquement.
     */
    public function restoreCabinet(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        @set_time_limit(600); // 10 min
        @ini_set('memory_limit', '512M');

        $userId = Auth::id();
        $backupId = (int)input('backup_id', 0);
        $password = input('password', '');

        if ($backupId <= 0) {
            jsonResponse(['success' => false, 'error' => 'Backup ID invalide'], 400);
        }
        if (empty($password)) {
            jsonResponse(['success' => false, 'error' => 'Mot de passe requis pour restaurer'], 400);
        }

        if (!$this->verifyAdminPassword($userId, $password)) {
            Audit::log('cabinet_restore_password_failed', 'backups', $backupId);
            jsonResponse(['success' => false, 'error' => '❌ Mot de passe incorrect.'], 401);
        }

        if (!class_exists('RestoreEngine')) {
            jsonResponse(['success' => false, 'error' => 'RestoreEngine non disponible.'], 500);
        }

        $engine = new RestoreEngine();
        $result = $engine->restoreCabinet($backupId, $userId);

        if (!empty($result['success'])) {
            jsonResponse([
                'success' => true,
                'cabinet_id' => $result['cabinet_id'],
                'cabinet_name' => $result['cabinet_name'],
                'pre_backup_id' => $result['pre_backup_id'],
                'pre_backup_filename' => $result['pre_backup_filename'],
                'deleted_rows' => $result['deleted_rows'],
                'statements' => $result['statements'],
                'errors_count' => $result['errors_count'],
                'duration' => $result['duration'],
                'verify' => $result['verify'],
                'log' => $result['log'],
                'message' => "✅ Restauration du cabinet '{$result['cabinet_name']}' réussie en {$result['duration']}s",
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'error' => $result['error'] ?? 'Erreur inconnue',
                'log' => $result['log'] ?? [],
                'pre_backup_id' => $result['pre_backup_id'] ?? null,
            ], 500);
        }
    }

    /**
     * Vérifie le mot de passe d'un super-admin.
     */
    private function verifyAdminPassword(int $userId, string $password): bool
    {
        if (empty($password)) return false;

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT password FROM users WHERE id = ? AND is_super_admin = 1");
            $stmt->execute([$userId]);
            $hash = $stmt->fetchColumn();
            if (!$hash) return false;

            return password_verify($password, $hash);
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Liste tous les backups (globaux + par cabinet) avec métadonnées pour restauration.
     */
    public function listBackupsForRestore(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        try {
            $db = Database::getInstance();
            $cabinetId = (int)input('cabinet_id', 0);

            if ($cabinetId === -1) {
                // -1 = uniquement les backups globaux
                $stmt = $db->prepare("
                    SELECT id, label, filename, COALESCE(file_size, size) AS size, created_at, type
                    FROM backups WHERE cabinet_id IS NULL
                    ORDER BY created_at DESC LIMIT 50
                ");
                $stmt->execute();
            } elseif ($cabinetId > 0) {
                // Backups d'un cabinet précis
                $stmt = $db->prepare("
                    SELECT id, label, filename, COALESCE(file_size, size) AS size, created_at, type
                    FROM backups WHERE cabinet_id = ?
                    ORDER BY created_at DESC LIMIT 50
                ");
                $stmt->execute([$cabinetId]);
            } else {
                // Tous
                $stmt = $db->query("
                    SELECT b.id, b.label, b.filename, COALESCE(b.file_size, b.size) AS size, b.created_at, b.type, b.cabinet_id, c.name AS cabinet_name
                    FROM backups b LEFT JOIN cabinets c ON c.id = b.cabinet_id
                    ORDER BY b.created_at DESC LIMIT 100
                ");
            }

            $backups = $stmt->fetchAll();
            // Formater les tailles
            foreach ($backups as &$b) {
                $b['size_formatted'] = self::formatBytes((int)($b['size'] ?? 0));
            }
            jsonResponse(['success' => true, 'backups' => $backups]);
        } catch (Throwable $e) {
            jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // ========================================================================
    // BACKUP COMPLET (BDD + FICHIERS) — type 'files'
    // ========================================================================

    /**
     * Lance un backup complet de la plateforme (BDD + tous uploads).
     */
    public function runFullBackup(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        if (!class_exists('FilesBackupEngine')) {
            jsonResponse(['success' => false, 'error' => 'FilesBackupEngine non disponible.'], 500);
        }
        if (!class_exists('PharData')) {
            jsonResponse(['success' => false, 'error' => 'Extension PHP "phar" requise pour les backups complets.'], 500);
        }

        @set_time_limit(1200); // 20 min
        @ini_set('memory_limit', '1024M');

        $userId = Auth::id();
        $cabinetId = (int)input('cabinet_id', 0);

        $engine = new FilesBackupEngine();
        $result = $cabinetId > 0
            ? $engine->runForCabinet($cabinetId, $userId, 'Backup complet manuel super-admin')
            : $engine->runFullPlatform($userId, 'Backup complet plateforme manuel');

        if (!empty($result['success'])) {
            Audit::log('platform_full_backup', 'backups', 0, null, [
                'cabinet_id' => $cabinetId ?: null,
                'files' => $result['files_count'],
                'size' => $result['size'],
                'duration' => $result['duration'],
            ]);

            jsonResponse([
                'success' => true,
                'filename' => $result['filename'],
                'size' => $result['size'],
                'size_formatted' => self::formatBytes($result['size']),
                'files_count' => $result['files_count'],
                'uploads_size' => $result['uploads_size'] ?? 0,
                'uploads_size_formatted' => self::formatBytes($result['uploads_size'] ?? 0),
                'duration' => $result['duration'],
                'cabinet_name' => $result['cabinet_name'] ?? null,
                'message' => "✅ Backup complet : {$result['files_count']} fichiers, " . self::formatBytes($result['size']) . ", {$result['duration']}s",
            ]);
        } else {
            jsonResponse(['success' => false, 'error' => $result['error'] ?? 'Erreur'], 500);
        }
    }

    /**
     * Télécharger un backup complet.
     */
    public function downloadFullBackup(): void
    {
        $this->requireSuperAdmin();

        $id = (int)input('id', 0);
        if ($id <= 0) { http_response_code(400); die('ID invalide'); }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM backups WHERE id = ? AND type = 'files'");
        $stmt->execute([$id]);
        $backup = $stmt->fetch();
        if (!$backup) { http_response_code(404); die('Backup introuvable'); }

        $filePath = FilesBackupEngine::fullPath($backup['file_path']);
        if (!file_exists($filePath)) { http_response_code(404); die('Fichier introuvable'); }

        Audit::log('platform_full_backup_download', 'backups', $id);

        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache');
        readfile($filePath);
        exit;
    }

    /**
     * Restauration depuis un backup complet (BDD + fichiers).
     * Mot de passe super-admin obligatoire.
     */
    public function restoreFullBackup(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        @set_time_limit(1800); // 30 min
        @ini_set('memory_limit', '1024M');

        $userId = Auth::id();
        $backupId = (int)input('backup_id', 0);
        $password = input('password', '');

        if ($backupId <= 0) jsonResponse(['success' => false, 'error' => 'Backup ID invalide'], 400);
        if (empty($password)) jsonResponse(['success' => false, 'error' => 'Mot de passe requis'], 400);

        if (!$this->verifyAdminPassword($userId, $password)) {
            Audit::log('platform_full_restore_password_failed', 'backups', $backupId);
            jsonResponse(['success' => false, 'error' => '❌ Mot de passe incorrect.'], 401);
        }

        if (!class_exists('RestoreEngine') || !class_exists('FilesBackupEngine')) {
            jsonResponse(['success' => false, 'error' => 'Engines non disponibles.'], 500);
        }

        // Déterminer si global ou cabinet à partir du backup
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT cabinet_id FROM backups WHERE id = ?");
        $stmt->execute([$backupId]);
        $row = $stmt->fetch();
        $isGlobal = empty($row['cabinet_id']);

        $engine = new RestoreEngine();
        $result = $engine->restoreFullBackup($backupId, $userId, $isGlobal);

        if (!empty($result['success'])) {
            jsonResponse([
                'success' => true,
                'pre_backup_id' => $result['pre_backup_id'] ?? null,
                'pre_backup_filename' => $result['pre_backup_filename'] ?? null,
                'sql_statements' => $result['sql_statements'] ?? 0,
                'sql_errors' => $result['sql_errors'] ?? 0,
                'files_restored' => $result['files_restored'] ?? 0,
                'duration' => $result['duration'] ?? 0,
                'log' => $result['log'] ?? [],
                'message' => "✅ Restauration complète : " . ($result['sql_statements'] ?? 0) . " requêtes SQL, " . ($result['files_restored'] ?? 0) . " fichiers, " . ($result['duration'] ?? 0) . "s",
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'error' => $result['error'] ?? 'Erreur',
                'log' => $result['log'] ?? [],
                'pre_backup_id' => $result['pre_backup_id'] ?? null,
            ], 500);
        }
    }

    // ========================================================================
    // CLOUD BACKUP — Configuration et actions WebDAV (kDrive Infomaniak)
    // ========================================================================

    /**
     * Sauvegarder la configuration cloud.
     */
    public function saveCloud(): void
    {
        $this->requireSuperAdmin();

        $enabled = input('cloud_enabled') === '1' ? '1' : '0';
        $autoUpload = input('cloud_auto_upload') === '1' ? '1' : '0';
        $keepLocal = input('cloud_keep_local') === '1' ? '1' : '0';

        PlatformSettings::set('cloud_enabled', $enabled, 'bool', 'cloud');
        PlatformSettings::set('cloud_provider', input('cloud_provider', 'kdrive'), 'string', 'cloud');
        PlatformSettings::set('cloud_webdav_url', trim(input('cloud_webdav_url', '')), 'string', 'cloud');
        PlatformSettings::set('cloud_username', trim(input('cloud_username', '')), 'string', 'cloud');
        PlatformSettings::set('cloud_remote_folder', trim(input('cloud_remote_folder', '/Backups-CabExpert')), 'string', 'cloud');
        PlatformSettings::set('cloud_auto_upload', $autoUpload, 'bool', 'cloud');
        PlatformSettings::set('cloud_keep_local', $keepLocal, 'bool', 'cloud');

        // Password : ne pas remplacer si masqué (•••••)
        $password = input('cloud_password', '');
        if (!empty($password) && strpos($password, '•') === false) {
            PlatformSettings::set('cloud_password', $password, 'string', 'cloud');
        }

        Audit::log('platform_cloud_config_updated', 'settings', 0);
        flash('success', '☁️ Configuration cloud enregistrée.');
        redirect('/platform/settings?tab=backups');
    }

    /**
     * Tester la connexion cloud (WebDAV).
     */
    public function testCloud(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        if (!class_exists('CloudUploader')) {
            jsonResponse(['success' => false, 'error' => 'CloudUploader non disponible.'], 500);
        }

        $result = CloudUploader::test();
        jsonResponse($result);
    }

    /**
     * Upload manuel d'un backup vers le cloud.
     */
    public function uploadBackupToCloud(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        if (!class_exists('CloudUploader')) {
            jsonResponse(['success' => false, 'error' => 'CloudUploader non disponible.'], 500);
        }
        if (!CloudUploader::isConfigured()) {
            jsonResponse(['success' => false, 'error' => 'Cloud non configuré. Configurez la connexion d\'abord.'], 400);
        }

        @set_time_limit(1800);
        @ini_set('memory_limit', '512M');

        $id = (int)input('id', 0);
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'ID invalide'], 400);
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM backups WHERE id = ?");
        $stmt->execute([$id]);
        $backup = $stmt->fetch();
        if (!$backup) {
            jsonResponse(['success' => false, 'error' => 'Backup introuvable'], 404);
        }

        // Résoudre le chemin local
        $base = defined('STORAGE_PATH') ? STORAGE_PATH . '/backups' : dirname(APP_PATH) . '/storage/backups';
        $localPath = $base . '/' . ltrim((string)$backup['file_path'], '/');

        if (!file_exists($localPath)) {
            jsonResponse(['success' => false, 'error' => 'Fichier local introuvable : ' . $backup['file_path']], 404);
        }

        $result = CloudUploader::upload($localPath, $backup['filename']);

        if ($result['success']) {
            CloudUploader::markUploaded($id, $result['remote_path']);
            Audit::log('platform_backup_cloud_upload', 'backups', $id, null, [
                'remote_path' => $result['remote_path'],
                'size' => $result['size'],
                'duration' => $result['duration'],
            ]);
            jsonResponse([
                'success' => true,
                'remote_path' => $result['remote_path'],
                'duration' => $result['duration'],
                'size' => $result['size'],
                'message' => "✅ Upload réussi : " . self::formatBytes($result['size']) . " en {$result['duration']}s",
            ]);
        } else {
            CloudUploader::markError($id, $result['error'] ?? 'inconnu');
            jsonResponse(['success' => false, 'error' => $result['error']], 500);
        }
    }

    /**
     * Lister les fichiers actuellement présents sur le cloud.
     */
    public function listCloudFiles(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        if (!class_exists('CloudUploader')) {
            jsonResponse(['success' => false, 'error' => 'CloudUploader non disponible.'], 500);
        }

        $result = CloudUploader::listRemoteFiles();
        jsonResponse($result);
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) return $bytes . ' o';
        if ($bytes < 1024 * 1024) return round($bytes / 1024, 1) . ' Ko';
        if ($bytes < 1024 * 1024 * 1024) return round($bytes / (1024 * 1024), 2) . ' Mo';
        return round($bytes / (1024 * 1024 * 1024), 2) . ' Go';
    }

    /**
     * Sauvegarde SETTINGS MAINTENANCE.
     */
    public function saveMaintenance(): void
    {
        $this->requireSuperAdmin();

        $mm = input('maintenance_mode') === '1' ? '1' : '0';
        PlatformSettings::set('maintenance_mode', $mm, 'bool', 'maintenance');
        PlatformSettings::set('maintenance_message', trim(input('maintenance_message', '')), 'string', 'maintenance');

        $gb = input('global_banner_enabled') === '1' ? '1' : '0';
        PlatformSettings::set('global_banner_enabled', $gb, 'bool', 'maintenance');
        PlatformSettings::set('global_banner_message', trim(input('global_banner_message', '')), 'string', 'maintenance');
        $gbType = input('global_banner_type', 'info');
        if (!in_array($gbType, ['info', 'warning', 'success', 'danger'])) $gbType = 'info';
        PlatformSettings::set('global_banner_type', $gbType, 'string', 'maintenance');

        Audit::log('platform_maintenance_updated', 'settings', 0, null, ['mode' => $mm, 'banner' => $gb]);
        flash('success', '🚧 Paramètres maintenance enregistrés.');
        redirect('/platform/settings?tab=maintenance');
    }

    /**
     * Sauvegarde SETTINGS SÉCURITÉ.
     */
    public function saveSecurity(): void
    {
        $this->requireSuperAdmin();

        $fields = [
            'password_min_length' => ['int', 4, 32],
            'password_require_uppercase' => ['bool'],
            'password_require_number' => ['bool'],
            'password_require_special' => ['bool'],
            'session_timeout_minutes' => ['int', 10, 1440],
            'max_login_attempts' => ['int', 3, 20],
            'lockout_duration_minutes' => ['int', 1, 1440],
            'require_2fa_admin' => ['bool'],
        ];

        foreach ($fields as $key => $spec) {
            $type = $spec[0];
            if ($type === 'bool') {
                $val = input($key) === '1' ? '1' : '0';
                PlatformSettings::set($key, $val, 'bool', 'security');
            } else {
                $val = (int)input($key, 0);
                if (isset($spec[1])) $val = max($spec[1], $val);
                if (isset($spec[2])) $val = min($spec[2], $val);
                PlatformSettings::set($key, $val, 'int', 'security');
            }
        }

        Audit::log('platform_security_updated', 'settings', 0);
        flash('success', '🔒 Paramètres sécurité enregistrés.');
        redirect('/platform/settings?tab=security');
    }

    /**
     * Raccourci : pré-remplir Infomaniak SMTP.
     */
    public function presetSmtpInfomaniak(): void
    {
        $this->requireSuperAdmin();
        PlatformSettings::set('smtp_host', 'mail.infomaniak.com', 'string', 'smtp');
        PlatformSettings::set('smtp_port', 465, 'int', 'smtp');
        PlatformSettings::set('smtp_encryption', 'ssl', 'string', 'smtp');
        flash('success', '🇨🇭 Préréglage Infomaniak appliqué — complétez username/password.');
        redirect('/platform/settings?tab=smtp');
    }

    // ========================================================================
    // PAGE DE TEST CENTRALISÉE — vérifier chaque paramétrage en 1 clic
    // ========================================================================
    public function settingsTest(): void
    {
        $this->requireSuperAdmin();

        $appName = PlatformSettings::appName();
        $smtpOk = PlatformSettings::smtpConfigured();
        $aiOk = PlatformSettings::getBool('ai_enabled');
        $maintenance = PlatformSettings::isMaintenanceMode();
        $banner = PlatformSettings::globalBanner();
        $totals = QuotaManager::platformTotals();
        $passwordPolicy = PlatformSettings::passwordPolicy();
        $passwordDesc = class_exists('PasswordPolicy') ? PasswordPolicy::describe() : 'Politique non installée';

        $pageTitle = 'Test des paramétrages';
        $currentUri = '/platform/settings/test';
        ob_start();
        include APP_PATH . '/Views/platform/settings-test.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * Endpoint AJAX pour tester un setting spécifique.
     */
    public function settingsTestAction(): void
    {
        $this->requireSuperAdmin();
        header('Content-Type: application/json');

        $action = input('action', '');

        switch ($action) {
            case 'smtp':
                $email = trim(input('email', ''));
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    jsonResponse(['success' => false, 'error' => 'Email invalide.']);
                }
                $r = Mailer::test($email);
                jsonResponse($r);

            case 'banner_30s':
                // Active le bandeau 30 sec puis remet à OFF (via une astuce timestamp)
                PlatformSettings::set('global_banner_enabled', '1', 'bool', 'maintenance');
                PlatformSettings::set('global_banner_message', '🧪 Test bandeau global — disparaîtra dans 30 secondes', 'string', 'maintenance');
                PlatformSettings::set('global_banner_type', 'info', 'string', 'maintenance');
                jsonResponse(['success' => true, 'message' => 'Bandeau activé. Rafraîchissez n\'importe quelle page pour le voir. Désactivez-le manuellement après test (tab Maintenance).']);

            case 'maintenance_30s':
                PlatformSettings::set('maintenance_mode', '1', 'bool', 'maintenance');
                jsonResponse(['success' => true, 'message' => '🚧 Maintenance activée. Connectez-vous en tant que client (autre navigateur/incognito) pour voir la page de maintenance. Désactivez via tab Maintenance.']);

            case 'password_test':
                $pwd = input('password', '');
                $errors = class_exists('PasswordPolicy') ? PasswordPolicy::validate($pwd) : [];
                if (empty($errors)) {
                    jsonResponse(['success' => true, 'message' => '✅ Mot de passe conforme à la politique.']);
                } else {
                    jsonResponse(['success' => false, 'error' => '❌ Non conforme : ' . implode(' / ', $errors)]);
                }

            case 'send_test_notif':
                $email = trim(input('email', ''));
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    jsonResponse(['success' => false, 'error' => 'Email invalide.']);
                }
                if (!PlatformSettings::smtpConfigured()) {
                    jsonResponse(['success' => false, 'error' => 'SMTP non configuré.']);
                }
                $appName = PlatformSettings::appName();
                $html = '<div style="font-family:Arial;padding:20px;max-width:600px;margin:0 auto;">'
                      . '<div style="background:#1a2d4a;color:#fff;padding:24px;text-align:center;border-radius:12px 12px 0 0;">'
                      . '<h2 style="color:#fff;margin:0;">🧪 Test notification email</h2></div>'
                      . '<div style="background:#fff;padding:30px;border:1px solid #ddd;border-top:0;border-radius:0 0 12px 12px;">'
                      . '<p>Ceci est un test des notifications email envoyées par <strong>' . htmlspecialchars($appName) . '</strong>.</p>'
                      . '<p>Si vous recevez ce message, les emails de notification fonctionneront correctement quand un client soumettra une saisie ou déposera un document.</p>'
                      . '<p style="color:#888;font-size:.85rem;margin-top:24px;">Date : ' . date('d/m/Y H:i:s') . '</p>'
                      . '</div></div>';
                $r = Mailer::send($email, '[Test] Notification ' . $appName, $html);
                jsonResponse($r);

            default:
                jsonResponse(['success' => false, 'error' => 'Action inconnue.']);
        }
    }

    // ============================================================
    // SUPER ADMIN — Page de gestion des tâches planifiées (cron)
    // ============================================================

    /**
     * Page d'administration des cron jobs (super admin uniquement).
     * Affiche les URLs à configurer dans Infomaniak + l'historique global des runs.
     * GET /platform/cron
     */
    public function cron(): void
    {
        $db = Database::getInstance();

        // Lecture clé cron
        $appConfig = require CONFIG_PATH . '/app.php';
        $cronKey = (string)($appConfig['cron_key'] ?? '');

        // URL principale (sans sous-domaine cabinet — domaine principal pour les crons)
        $mainHost = preg_replace('/^[^.]+\./', '', $_SERVER['HTTP_HOST'] ?? 'app.wibida.com');
        // Si on est déjà sur le domaine principal (sans sous-domaine cabinet) on garde tel quel
        if (substr_count($_SERVER['HTTP_HOST'] ?? '', '.') < 2) {
            $mainHost = $_SERVER['HTTP_HOST'] ?? 'app.wibida.com';
        }
        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
                 . '://' . $mainHost;

        $cronJobs = [
            [
                'name'        => 'Auto-génération des périodes',
                'job_name'    => 'auto-periods',
                'icon'        => '🔄',
                'description' => 'Crée automatiquement les périodes TVA, Bilan, Social pour tous les dossiers actifs au début de chaque mois (multi-cabinets).',
                'url'         => $baseUrl . '/cron/auto-periods?key=' . $cronKey,
                'frequency'   => '1er du mois à 02:00',
                'critical'    => true,
            ],
            [
                'name'        => 'Factures récurrentes',
                'job_name'    => 'recurring',
                'icon'        => '🔁',
                'description' => 'Génère les factures récurrentes mensuelles dont la date d\'émission est arrivée (multi-cabinets).',
                'url'         => $baseUrl . '/cron/recurring?key=' . $cronKey,
                'frequency'   => 'Quotidien à 03:00',
                'critical'    => true,
            ],
            [
                'name'        => 'Rappels & notifications agenda',
                'job_name'    => 'rappels',
                'icon'        => '🔔',
                'description' => 'Envoie les rappels d\'événements et échéances configurés dans tous les cabinets.',
                'url'         => $baseUrl . '/cron/rappels?key=' . $cronKey,
                'frequency'   => 'Quotidien à 08:00',
                'critical'    => false,
            ],
            [
                'name'        => 'Sauvegardes automatiques',
                'job_name'    => 'sauvegardes',
                'icon'        => '💾',
                'description' => 'Crée une sauvegarde de la base de données et l\'archive selon la rétention configurée.',
                'url'         => $baseUrl . '/cron/sauvegardes?key=' . $cronKey,
                'frequency'   => 'Quotidien à 04:00',
                'critical'    => false,
            ],
        ];

        // Filtre cabinet (dropdown)
        $filterCabinetId = inputInt('cabinet_id');
        $filterJobName   = trim((string)input('job', ''));

        // Liste des cabinets pour le dropdown
        $cabinets = $db->query("SELECT id, name FROM cabinets WHERE deleted_at IS NULL ORDER BY name")->fetchAll();

        // Historique des runs (vue inter-cabinets — table cron_runs peut être absente)
        $recentRuns = [];
        $tableMissing = false;
        try {
            $where = ['1=1'];
            $params = [];
            if ($filterCabinetId > 0) {
                $where[] = '(cr.cabinet_id = ? OR cr.cabinet_id IS NULL)';
                $params[] = $filterCabinetId;
            }
            if ($filterJobName !== '') {
                $where[] = 'cr.job_name = ?';
                $params[] = $filterJobName;
            }
            $whereClause = implode(' AND ', $where);

            $sql = "SELECT cr.id, cr.job_name, cr.cabinet_id, cr.started_at, cr.finished_at,
                           cr.duration_ms, cr.status, cr.items_processed, cr.items_created,
                           cr.items_skipped, cr.errors_count, cr.result_summary, cr.triggered_by,
                           c.name AS cabinet_name
                    FROM cron_runs cr
                    LEFT JOIN cabinets c ON c.id = cr.cabinet_id
                    WHERE $whereClause
                    ORDER BY cr.started_at DESC LIMIT 50";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $recentRuns = $stmt->fetchAll() ?: [];
        } catch (Throwable $e) {
            $tableMissing = true;
        }

        // Stats globales (dernier run de chaque job, et dernière exécution réussie auto-periods ce mois)
        $globalStats = ['runs_30d' => 0, 'last_auto_periods' => null, 'errors_count_7d' => 0];
        if (!$tableMissing) {
            try {
                $globalStats['runs_30d'] = (int)$db->query("SELECT COUNT(*) FROM cron_runs WHERE started_at > DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
                $globalStats['errors_count_7d'] = (int)$db->query("SELECT COUNT(*) FROM cron_runs WHERE status IN ('error','partial') AND started_at > DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
                $stmt = $db->query("SELECT started_at, status, items_created FROM cron_runs WHERE job_name = 'auto-periods' AND cabinet_id IS NULL ORDER BY started_at DESC LIMIT 1");
                $globalStats['last_auto_periods'] = $stmt->fetch() ?: null;
            } catch (Throwable $e) { /* ignore */ }
        }

        $pageTitle = '🕒 Tâches planifiées (cron)';
        $currentUri = '/platform/cron';

        ob_start();
        include APP_PATH . '/Views/platform/cron.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * POST /platform/settings/pagination
     * Sauvegarde la préférence de pagination par défaut (super-admin).
     */
    public function savePagination(): void
    {
        if (!Auth::isSuperAdmin()) {
            http_response_code(403);
            jsonResponse(['error' => 'Forbidden'], 403);
        }
        Csrf::validate();

        $perPage = inputInt('per_page', 25);
        $perPage = max(10, min(200, $perPage));

        // Stocker en session pour ce super-admin
        $_SESSION['user']['pref_per_page'] = $perPage;

        // Optionnel : persister en DB
        try {
            $db = Database::getInstance();
            $userId = (int)($_SESSION['user']['id'] ?? 0);
            if ($userId > 0) {
                $stmt = $db->prepare("INSERT INTO settings (cabinet_id, key_name, value) VALUES (NULL, ?, ?)
                                      ON DUPLICATE KEY UPDATE value = VALUES(value)");
                $stmt->execute(['platform.pagination.user_' . $userId, (string)$perPage]);
            }
        } catch (\Throwable $e) {
            // Skip si table settings indisponible
        }

        if (function_exists('isAjax') && isAjax()) {
            jsonResponse(['ok' => true, 'per_page' => $perPage]);
        }
        flash('success', "Pagination réglée à {$perPage} lignes.");
        redirect($_SERVER['HTTP_REFERER'] ?? '/platform');
    }

}
