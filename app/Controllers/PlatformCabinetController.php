<?php
/**
 * CabExpert — Super admin : fiche cabinet détaillée (à onglets).
 *
 * Routes :
 *   GET  /platform/cabinets/{id}                  → onglet par défaut (profil)
 *   GET  /platform/cabinets/{id}/profile          → profil
 *   GET  /platform/cabinets/{id}/modules          → modules & sous-modules (Lot 2)
 *   GET  /platform/cabinets/{id}/quotas           → quotas & usage (Lot 3)
 *   GET  /platform/cabinets/{id}/abonnement       → abonnement & timeline (Lot 4)
 *   GET  /platform/cabinets/{id}/notifications    → notifs super admin (Lot 5)
 *   GET  /platform/cabinets/{id}/activite         → activité & sessions (Lot 5)
 *   GET  /platform/cabinets/{id}/sante            → santé & diagnostic (Lot 6)
 *
 * Ce contrôleur gère le routing vers chaque onglet et les actions associées.
 * Le Lot 1 fournit la coquille fonctionnelle (profil + modules basiques).
 * Les autres onglets seront enrichis dans les lots suivants.
 */

class PlatformCabinetController
{
    /**
     * Vérifie l'accès super admin et charge le cabinet ciblé.
     */
    private function loadCabinet(int $id): array
    {
        if (!Auth::isSuperAdmin()) {
            redirect('/platform/login');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$id]);
        $cabinet = $stmt->fetch();
        if (!$cabinet) {
            flash('error', 'Cabinet introuvable.');
            redirect('/platform/cabinets');
        }
        return $cabinet;
    }

    /**
     * Calcule les badges contextuels (haut de page) communs à tous les onglets.
     */
    private function computeContextStats(array $cabinet): array
    {
        $db = Database::getInstance();
        $cabinetId = (int)$cabinet['id'];

        $userCount = 0;
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $userCount = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        $clientCount = 0;
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $clientCount = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        $lastLogin = null;
        try {
            $stmt = $db->prepare("SELECT MAX(last_login_at) FROM users WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $lastLogin = $stmt->fetchColumn();
        } catch (\Throwable $e) {}

        return [
            'user_count'   => $userCount,
            'client_count' => $clientCount,
            'last_login'   => $lastLogin ?: null,
        ];
    }

    private function render(string $viewPath, array $vars): void
    {
        extract($vars, EXTR_SKIP);
        $pageTitle = $vars['pageTitle'] ?? 'Cabinet';
        $currentUri = $_SERVER['REQUEST_URI'] ?? '';
        ob_start();
        include APP_PATH . '/Views/platform/cabinet/' . $viewPath;
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * GET /platform/cabinets/{id}  ou  /platform/cabinets/show?id=X
     */
    public function show(): void
    {
        $id = inputInt('id', 0);
        if ($id <= 0) {
            flash('error', 'ID cabinet manquant.');
            redirect('/platform/cabinets');
        }
        $this->profile();
    }

    /**
     * Onglet 1 : Profil du cabinet
     */
    public function profile(): void
    {
        $id      = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);
        $stats   = $this->computeContextStats($cabinet);

        $this->render('profile.php', [
            'cabinet'    => $cabinet,
            'stats'      => $stats,
            'activeTab'  => 'profile',
            'pageTitle'  => 'Cabinet : ' . $cabinet['name'],
        ]);
    }

    /**
     * GET /platform/cabinets/utilisateurs?id=X
     * Liste des utilisateurs du cabinet avec bouton "Se connecter"
     * (mode shadow par utilisateur).
     */
    public function utilisateurs(): void
    {
        $id      = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);
        $stats   = $this->computeContextStats($cabinet);

        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT u.id, u.first_name, u.last_name, u.email, u.phone,
                       u.status, u.last_login_at, u.created_at, u.role_id,
                       r.name AS role_name, r.label AS role_label
                FROM users u
                LEFT JOIN roles r ON r.id = u.role_id
                WHERE u.cabinet_id = ? AND u.deleted_at IS NULL
                ORDER BY
                    CASE r.name
                        WHEN 'cabinet_admin' THEN 1
                        WHEN 'expert'        THEN 2
                        WHEN 'senior'        THEN 3
                        WHEN 'collaborateur' THEN 4
                        WHEN 'accueil'       THEN 5
                        WHEN 'secretaire'    THEN 6
                        WHEN 'client'        THEN 7
                        ELSE 99
                    END,
                    u.last_login_at DESC,
                    u.created_at DESC
            ");
            $stmt->execute([$id]);
            $users = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $users = [];
        }

        $this->render('utilisateurs.php', [
            'cabinet'    => $cabinet,
            'stats'      => $stats,
            'activeTab'  => 'utilisateurs',
            'users'      => $users,
            'pageTitle'  => 'Cabinet : ' . $cabinet['name'] . ' — Utilisateurs',
        ]);
    }

    /**
     * POST /platform/cabinets/save-profile
     */
    public function saveProfile(): void
    {
        $id = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);

        $name           = trim(input('name', ''));
        $email          = trim(input('email', ''));
        $phone          = trim(input('phone', ''));
        $city           = trim(input('city', ''));
        $address        = trim(input('address', ''));
        $ice            = trim(input('ice', ''));
        $rc             = trim(input('rc', ''));
        $internal_notes = trim(input('internal_notes', ''));

        if ($name === '' || $email === '') {
            flash('error', 'Nom et email obligatoires.');
            redirect("/platform/cabinets/profile?id={$id}");
        }

        try {
            $db = Database::getInstance();
            $db->prepare("UPDATE cabinets SET name = ?, email = ?, phone = ?, city = ?, address = ?, ice = ?, rc = ?, internal_notes = ?, updated_at = NOW() WHERE id = ?")
                ->execute([$name, $email, $phone, $city, $address, $ice, $rc, $internal_notes, $id]);
            Audit::log('cabinet_profile_updated', 'cabinet', $id, null, [
                'name' => $name, 'email' => $email,
            ], $id);
            flash('success', '✅ Profil cabinet mis à jour.');
        } catch (\Throwable $e) {
            error_log('[PlatformCabinetController] saveProfile: ' . $e->getMessage());
            flash('error', 'Erreur enregistrement : ' . $e->getMessage());
        }
        redirect("/platform/cabinets/profile?id={$id}");
    }

    /**
     * Onglet 2 : Modules & sous-modules — coquille pour Lot 1.
     * Le contenu interactif arrive au Lot 2.
     */
    public function modules(): void
    {
        $id      = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);
        $stats   = $this->computeContextStats($cabinet);

        $effective    = CabinetOverrideService::effectiveFeatures($id);
        $overrides    = CabinetOverrideService::loadOverrides($id);
        $planFeatures = CabinetOverrideService::loadPlanFeatures($id);

        $this->render('modules.php', [
            'cabinet'      => $cabinet,
            'stats'        => $stats,
            'activeTab'    => 'modules',
            'effective'    => $effective,
            'overrides'    => $overrides,
            'planFeatures' => $planFeatures,
            'catalog'      => CabinetModuleCatalog::byCategory(),
            'pageTitle'    => 'Modules : ' . $cabinet['name'],
        ]);
    }

    /**
     * POST /platform/cabinets/modules/toggle
     * Action AJAX : toggle d'un module ou sous-module.
     * Ce endpoint est en place dès le Lot 1 — Lot 2 ajoutera l'UI riche.
     */
    public function toggleModule(): void
    {
        $id  = inputInt('cabinet_id', 0);
        $key = trim(input('key', ''));
        $action = input('action', 'toggle'); // toggle | enable | disable | reset

        $cabinet = $this->loadCabinet($id);

        if ($key === '' || !in_array($key, CabinetModuleCatalog::allKeys(), true)) {
            jsonResponse(['ok' => false, 'error' => 'Clé invalide.'], 400);
            return;
        }

        $userId = Auth::id();
        $reason = trim(input('reason', '')) ?: null;

        $value = null;
        switch ($action) {
            case 'enable':  $value = true; break;
            case 'disable': $value = false; break;
            case 'reset':   $value = null; break;
            case 'toggle':
            default:
                $effective = CabinetOverrideService::effectiveFeatures($id);
                $value = !($effective[$key] ?? false);
                break;
        }

        $ok = CabinetOverrideService::setOverride($id, $key, $value, $userId, $reason);
        if (!$ok) {
            jsonResponse(['ok' => false, 'error' => 'Échec enregistrement.'], 500);
            return;
        }

        $effective = CabinetOverrideService::effectiveFeatures($id);
        jsonResponse([
            'ok'        => true,
            'key'       => $key,
            'value'     => $value,
            'effective' => $effective[$key] ?? false,
            'overrides' => CabinetOverrideService::loadOverrides($id),
        ]);
    }

    /**
     * POST /platform/cabinets/modules/reset-all
     */
    public function resetAllModules(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        $userId = Auth::id();
        $ok = CabinetOverrideService::resetAllOverrides($id, $userId);
        if ($ok) {
            flash('success', '✅ Tous les overrides ont été réinitialisés. Le cabinet utilise maintenant les modules du plan.');
        } else {
            flash('error', 'Erreur lors de la réinitialisation.');
        }
        redirect("/platform/cabinets/modules?id={$id}");
    }

    /**
     * POST /platform/cabinets/modules/bulk
     * Action groupée sur plusieurs modules/sous-modules.
     * Body : { cabinet_id, keys[]=mod1,mod2,...,  action=enable|disable|reset }
     */
    public function bulkToggleModules(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        $action = input('action', '');
        $rawKeys = $_POST['keys'] ?? [];
        if (!is_array($rawKeys)) $rawKeys = [];

        $allKeys = CabinetModuleCatalog::allKeys();
        $keys = array_values(array_filter($rawKeys, fn($k) => is_string($k) && in_array($k, $allKeys, true)));

        if (empty($keys)) {
            jsonResponse(['ok' => false, 'error' => 'Aucune clé sélectionnée.'], 400);
            return;
        }
        if (!in_array($action, ['enable','disable','reset'], true)) {
            jsonResponse(['ok' => false, 'error' => 'Action invalide.'], 400);
            return;
        }

        $value = match($action) {
            'enable'  => true,
            'disable' => false,
            'reset'   => null,
        };

        $userId = Auth::id();
        $count = 0;
        $errors = 0;
        foreach ($keys as $k) {
            if (CabinetOverrideService::setOverride($id, $k, $value, $userId, 'bulk_action')) {
                $count++;
            } else {
                $errors++;
            }
        }

        $effective = CabinetOverrideService::effectiveFeatures($id);
        jsonResponse([
            'ok'        => true,
            'count'     => $count,
            'errors'    => $errors,
            'effective' => $effective,
            'overrides' => CabinetOverrideService::loadOverrides($id),
        ]);
    }

    /**
     * GET /platform/cabinets/modules/compare?id=X
     * Retourne JSON pour le panneau comparateur "Plan vs Effectif".
     */
    public function compareModules(): void
    {
        $id = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);

        $planFeatures = CabinetOverrideService::loadPlanFeatures($id);
        $overrides    = CabinetOverrideService::loadOverrides($id);
        $effective    = CabinetOverrideService::effectiveFeatures($id);

        $catalog = CabinetModuleCatalog::all();
        $rows = [];
        foreach ($catalog as $modSlug => $mod) {
            $planActive = !empty($planFeatures[$modSlug]);
            $effActive  = !empty($effective[$modSlug]);
            $hasOverride = array_key_exists($modSlug, $overrides);
            $rows[] = [
                'key'           => $modSlug,
                'label'         => $mod['icon'] . ' ' . $mod['label'],
                'category'      => $mod['category'] ?? 'Autre',
                'is_submodule'  => false,
                'plan_active'   => $planActive,
                'effective'     => $effActive,
                'has_override'  => $hasOverride,
                'override_value'=> $hasOverride ? (bool)$overrides[$modSlug] : null,
            ];
            foreach ($mod['submodules'] ?? [] as $subKey => $sub) {
                $effSub = !empty($effective[$subKey]);
                $hasOv  = array_key_exists($subKey, $overrides);
                $rows[] = [
                    'key'           => $subKey,
                    'label'         => '↳ ' . $sub['label'],
                    'category'      => $mod['category'] ?? 'Autre',
                    'is_submodule'  => true,
                    'parent'        => $modSlug,
                    'plan_active'   => $planActive, // sous-module hérite du plan parent
                    'effective'     => $effSub,
                    'has_override'  => $hasOv,
                    'override_value'=> $hasOv ? (bool)$overrides[$subKey] : null,
                ];
            }
        }

        // Stats résumé
        $totalModules     = count($catalog);
        $activeInPlan     = array_sum(array_map(fn($k) => !empty($planFeatures[$k]) ? 1 : 0, array_keys($catalog)));
        $activeEffective  = array_sum(array_map(fn($k) => !empty($effective[$k]) ? 1 : 0, array_keys($catalog)));
        $addedOverrides   = 0;
        $removedOverrides = 0;
        foreach ($overrides as $k => $v) {
            // ne compter que les modules niveau 1 pour le résumé
            if (str_contains($k, '.')) continue;
            $planActive = !empty($planFeatures[$k]);
            if ($v && !$planActive) $addedOverrides++;
            if (!$v && $planActive) $removedOverrides++;
        }

        jsonResponse([
            'ok'      => true,
            'cabinet' => [
                'id'   => $id,
                'name' => $cabinet['name'],
                'plan' => $cabinet['plan'] ?? 'starter',
            ],
            'summary' => [
                'total_modules'      => $totalModules,
                'active_in_plan'     => $activeInPlan,
                'active_effective'   => $activeEffective,
                'added_overrides'    => $addedOverrides,
                'removed_overrides'  => $removedOverrides,
                'total_overrides'    => count($overrides),
            ],
            'rows' => $rows,
        ]);
    }

    // =========================================================================
    //  ONGLETS placeholders pour les lots suivants
    // =========================================================================

    public function quotas(): void
    {
        $id      = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);
        $stats   = $this->computeContextStats($cabinet);

        $usage   = CabinetOverrideService::currentUsage($id);
        $quotas  = CabinetOverrideService::effectiveQuotas($id);

        // Détermine quels quotas viennent du plan vs override
        $rawOverrides = [];
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT quotas_override FROM cabinets WHERE id = ?");
            $stmt->execute([$id]);
            $json = $stmt->fetchColumn();
            if (is_string($json) && $json !== '') {
                $arr = json_decode($json, true);
                if (is_array($arr)) $rawOverrides = $arr;
            }
        } catch (\Throwable $e) {}

        // Tendance mensuelle
        $monthlyTrend = [];
        if (class_exists('UsageSnapshot')) {
            $monthlyTrend = UsageSnapshot::monthlyTrend($id, 12);
        }

        $this->render('quotas.php', [
            'cabinet'      => $cabinet,
            'stats'        => $stats,
            'activeTab'    => 'quotas',
            'usage'        => $usage,
            'quotas'       => $quotas,
            'rawOverrides' => $rawOverrides,
            'quotaCatalog' => CabinetModuleCatalog::quotaDefaults(),
            'monthlyTrend' => $monthlyTrend,
            'pageTitle'    => 'Quotas : ' . $cabinet['name'],
        ]);
    }

    /**
     * POST /platform/cabinets/quotas/save
     * Met à jour un override de quota (ou retourne au plan si valeur vide).
     */
    public function saveQuota(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        $key = trim(input('key', ''));
        $rawValue = input('value', '');
        $valid = array_keys(CabinetModuleCatalog::quotaDefaults());

        if (!in_array($key, $valid, true)) {
            jsonResponse(['ok' => false, 'error' => 'Clé quota invalide.'], 400);
            return;
        }

        $value = null;
        if ($rawValue !== '' && $rawValue !== null) {
            $value = max(0, (int)$rawValue);
        }

        $ok = CabinetOverrideService::setQuotaOverride($id, $key, $value);
        if (!$ok) {
            jsonResponse(['ok' => false, 'error' => 'Échec enregistrement.'], 500);
            return;
        }

        Audit::log('quota_override_set', 'cabinet', $id, null, [
            'key' => $key, 'value' => $value,
        ], $id);

        jsonResponse([
            'ok'      => true,
            'key'     => $key,
            'value'   => $value,
            'usage'   => CabinetOverrideService::currentUsage($id),
            'quotas'  => CabinetOverrideService::effectiveQuotas($id),
        ]);
    }

    /**
     * POST /platform/cabinets/quotas/reset-all
     */
    public function resetAllQuotas(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        try {
            $db = Database::getInstance();
            $db->prepare("UPDATE cabinets SET quotas_override = NULL, updated_at = NOW() WHERE id = ?")
                ->execute([$id]);
            Audit::log('quotas_override_reset', 'cabinet', $id, null, null, $id);
            flash('success', '✅ Tous les overrides de quotas ont été réinitialisés.');
        } catch (\Throwable $e) {
            flash('error', 'Erreur : ' . $e->getMessage());
        }
        redirect("/platform/cabinets/quotas?id={$id}");
    }

    /**
     * POST /platform/cabinets/quotas/snapshot
     * Force la prise d'un snapshot d'usage immédiat (utile pour debug ou démo).
     */
    public function takeSnapshot(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        if (class_exists('UsageSnapshot')) {
            $ok = UsageSnapshot::record($id);
            if ($ok) {
                flash('success', '✅ Snapshot d\'usage enregistré.');
            } else {
                flash('error', 'Erreur lors du snapshot (voir /platform/errors).');
            }
        }
        redirect("/platform/cabinets/quotas?id={$id}");
    }

    public function abonnement(): void
    {
        $id      = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);
        $stats   = $this->computeContextStats($cabinet);

        $currentPlan = SubscriptionService::getPlanBySlug((string)($cabinet['plan'] ?? ''));
        $availablePlans = SubscriptionService::activePlans();
        $timeline = SubscriptionService::timeline($id, 50);
        $mrr = SubscriptionService::cabinetMRR($id);

        // Calculer la durée restante
        $status = (string)($cabinet['status'] ?? '');
        $endDate = null;
        if ($status === 'trial' && !empty($cabinet['trial_ends_at'])) {
            $endDate = $cabinet['trial_ends_at'];
        } elseif ($status === 'active' && !empty($cabinet['subscription_ends_at'])) {
            $endDate = $cabinet['subscription_ends_at'];
        }
        $daysRemaining = null;
        if ($endDate) {
            $daysRemaining = (int)floor((strtotime($endDate) - strtotime('today')) / 86400);
        }

        $this->render('abonnement.php', [
            'cabinet'        => $cabinet,
            'stats'          => $stats,
            'activeTab'      => 'abonnement',
            'currentPlan'    => $currentPlan,
            'availablePlans' => $availablePlans,
            'timeline'       => $timeline,
            'mrr'            => $mrr,
            'arr'            => $mrr * 12,
            'endDate'        => $endDate,
            'daysRemaining'  => $daysRemaining,
            'pageTitle'      => 'Abonnement : ' . $cabinet['name'],
        ]);
    }

    /**
     * POST /platform/cabinets/abonnement/change-plan
     */
    public function changePlan(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        $newSlug = trim(input('plan_slug', ''));
        $endDate = trim(input('end_date', ''));
        $notes   = trim(input('notes', '')) ?: null;

        if ($newSlug === '') {
            flash('error', 'Plan non sélectionné.');
            redirect("/platform/cabinets/abonnement?id={$id}");
        }

        $endDateTs = $endDate ? strtotime($endDate) : null;
        if ($endDate && !$endDateTs) {
            flash('error', 'Date de fin invalide.');
            redirect("/platform/cabinets/abonnement?id={$id}");
        }

        $res = SubscriptionService::changePlan($id, $newSlug, $endDateTs, Auth::id(), $notes);
        if ($res['ok']) {
            $msg = "✅ Plan changé pour <strong>{$newSlug}</strong>, valable jusqu'au {$res['new_end_date']}.";
            if (($res['enum_used'] ?? '') !== $newSlug) {
                $msg .= " <em>(Note: stocké en enum '{$res['enum_used']}' car cabinets.plan est un ENUM strict starter/pro/enterprise)</em>";
            }
            flash('success', $msg);
        } else {
            flash('error', '❌ ' . ($res['error'] ?? 'Erreur inconnue'));
        }
        redirect("/platform/cabinets/abonnement?id={$id}");
    }

    /**
     * POST /platform/cabinets/abonnement/extend
     */
    public function extendSubscription(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        $days = inputInt('days', 0);
        $notes = trim(input('notes', '')) ?: null;

        $res = SubscriptionService::extendBy($id, $days, Auth::id(), $notes);
        if ($res['ok']) {
            $label = $res['event'] === 'trial_extended' ? 'Période d\'essai prolongée' : 'Abonnement prolongé';
            flash('success', "✅ {$label} de {$days} jours, jusqu'au {$res['new_end_date']}.");
        } else {
            flash('error', '❌ ' . ($res['error'] ?? 'Erreur'));
        }
        redirect("/platform/cabinets/abonnement?id={$id}");
    }

    /**
     * POST /platform/cabinets/abonnement/suspend
     */
    public function suspendSubscription(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);
        $reason = trim(input('reason', '')) ?: null;

        $res = SubscriptionService::suspend($id, Auth::id(), $reason);
        if ($res['ok']) {
            flash('warning', '⚠️ Cabinet suspendu. Les utilisateurs ne pourront plus se connecter.');
        } else {
            flash('error', '❌ ' . ($res['error'] ?? 'Erreur'));
        }
        redirect("/platform/cabinets/abonnement?id={$id}");
    }

    /**
     * POST /platform/cabinets/abonnement/reactivate
     */
    public function reactivateSubscription(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);
        $notes = trim(input('notes', '')) ?: null;

        $res = SubscriptionService::reactivate($id, Auth::id(), $notes);
        if ($res['ok']) {
            flash('success', "✅ Cabinet réactivé jusqu'au {$res['new_end_date']}.");
        } else {
            flash('error', '❌ ' . ($res['error'] ?? 'Erreur'));
        }
        redirect("/platform/cabinets/abonnement?id={$id}");
    }

    /**
     * POST /platform/cabinets/abonnement/cancel
     */
    public function cancelSubscription(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);
        $reason = trim(input('reason', '')) ?: null;

        $res = SubscriptionService::cancel($id, Auth::id(), $reason);
        if ($res['ok']) {
            flash('warning', '⚠️ Abonnement résilié. Le cabinet apparaît maintenant comme expiré.');
        } else {
            flash('error', '❌ ' . ($res['error'] ?? 'Erreur'));
        }
        redirect("/platform/cabinets/abonnement?id={$id}");
    }

    /**
     * POST /platform/cabinets/abonnement/mark-billed
     */
    public function markBilled(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);
        $amount = inputFloat('amount', 0);
        $notes  = trim(input('notes', '')) ?: null;

        if ($amount <= 0) {
            flash('error', 'Montant invalide.');
            redirect("/platform/cabinets/abonnement?id={$id}");
        }

        $res = SubscriptionService::markBilled($id, $amount, Auth::id(), $notes);
        if ($res['ok']) {
            flash('success', '✅ Facturation manuelle enregistrée (' . number_format($amount, 2, ',', ' ') . ' MAD).');
        } else {
            flash('error', '❌ ' . ($res['error'] ?? 'Erreur'));
        }
        redirect("/platform/cabinets/abonnement?id={$id}");
    }

    public function notifications(): void
    {
        $id      = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);
        $stats   = $this->computeContextStats($cabinet);

        $config  = CabinetNotificationConfig::load($id);

        $this->render('notifications.php', [
            'cabinet'       => $cabinet,
            'stats'         => $stats,
            'activeTab'     => 'notifications',
            'config'        => $config,
            'triggerLabels' => CabinetNotificationConfig::triggerLabels(),
            'pageTitle'     => 'Notifications : ' . $cabinet['name'],
        ]);
    }

    /**
     * POST /platform/cabinets/notifications/save
     */
    public function saveNotificationConfig(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        $triggers = $_POST['triggers'] ?? [];
        if (!is_array($triggers)) $triggers = [];

        $config = [
            'channels' => [
                'email'         => trim((string)input('email', '')),
                'slack_webhook' => trim((string)input('slack_webhook', '')),
                'in_app'        => !empty(input('in_app')),
            ],
            'triggers' => [],
        ];
        foreach (array_keys(CabinetNotificationConfig::defaults()['triggers']) as $key) {
            $config['triggers'][$key] = !empty($triggers[$key]);
        }

        $ok = CabinetNotificationConfig::save($id, $config);
        if ($ok) {
            Audit::log('notification_config_updated', 'cabinet', $id, null, ['triggers_active' => count(array_filter($config['triggers']))], $id);
            flash('success', '✅ Configuration des notifications enregistrée.');
        } else {
            flash('error', 'Erreur lors de l\'enregistrement.');
        }
        redirect("/platform/cabinets/notifications?id={$id}");
    }

    /**
     * POST /platform/cabinets/notifications/test
     * Envoie une notif de test pour valider la config.
     */
    public function testNotification(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        // On force le trigger "test" en activant tout temporairement
        $config = CabinetNotificationConfig::load($id);
        $hasChannel = !empty($config['channels']['email'])
                   || !empty($config['channels']['slack_webhook'])
                   || !empty($config['channels']['in_app']);

        if (!$hasChannel) {
            flash('warning', 'Aucun canal configuré. Active au moins l\'in-app, ou renseigne email/Slack.');
            redirect("/platform/cabinets/notifications?id={$id}");
        }

        // Dispatch direct (on bypass isEnabled qui regarde les triggers)
        // → on imite ce que fait dispatch() mais sans le test du trigger
        $title = "🧪 Test notification — {$cabinet['name']}";
        $body  = 'Ceci est un test des canaux notifications super admin pour ce cabinet. Si vous recevez ce message, la configuration fonctionne.';
        $link  = "/platform/cabinets/notifications?id={$id}";

        // In-app
        if (!empty($config['channels']['in_app']) && class_exists('Notification')) {
            try {
                $db = Database::getInstance();
                $admins = $db->query("SELECT id FROM users WHERE is_super_admin = 1 AND status = 'active' AND deleted_at IS NULL")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($admins as $aid) {
                    Notification::create([
                        'user_id'    => (int)$aid,
                        'cabinet_id' => null,
                        'type'       => 'info',
                        'title'      => $title,
                        'message'    => $body,
                        'link'       => $link,
                    ]);
                }
            } catch (\Throwable $e) {}
        }

        // Email
        $emails = trim((string)$config['channels']['email']);
        if ($emails !== '' && class_exists('Mailer')) {
            foreach (array_filter(array_map('trim', explode(',', $emails))) as $email) {
                try { Mailer::send($email, $title, "<p>{$body}</p>"); } catch (\Throwable $e) {}
            }
        }

        // Slack
        $webhook = trim((string)$config['channels']['slack_webhook']);
        if ($webhook !== '' && filter_var($webhook, FILTER_VALIDATE_URL)) {
            $payload = ['text' => "*{$title}*\n{$body}"];
            $ch = curl_init($webhook);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
            ]);
            curl_exec($ch); curl_close($ch);
        }

        flash('success', '✅ Notifications de test envoyées sur tous les canaux configurés.');
        redirect("/platform/cabinets/notifications?id={$id}");
    }

    public function activite(): void
    {
        $id      = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);
        $stats   = $this->computeContextStats($cabinet);

        $logins      = CabinetActivity::recentLogins($id, 20);
        $actions     = CabinetActivity::recentActions($id, 50);
        $errors      = CabinetActivity::recentErrors($id, 15);
        $errorStats  = CabinetActivity::errorStats7d($id);
        $emailStats  = CabinetActivity::emailStats30d($id);

        $this->render('activite.php', [
            'cabinet'     => $cabinet,
            'stats'       => $stats,
            'activeTab'   => 'activite',
            'logins'      => $logins,
            'actions'     => $actions,
            'errors'      => $errors,
            'errorStats'  => $errorStats,
            'emailStats'  => $emailStats,
            'pageTitle'   => 'Activité : ' . $cabinet['name'],
        ]);
    }

    public function sante(): void
    {
        $id      = inputInt('id', 0);
        $cabinet = $this->loadCabinet($id);
        $stats   = $this->computeContextStats($cabinet);

        $health      = CabinetActivity::healthScore($id);
        $summary     = CabinetActivity::healthSummary($id);
        $usage       = CabinetOverrideService::currentUsage($id);
        $quotas      = CabinetOverrideService::effectiveQuotas($id);
        $errorStats  = CabinetActivity::errorStats7d($id);
        $emailStats  = CabinetActivity::emailStats30d($id);

        // Cron runs récents (table existante)
        $cronRuns = [];
        try {
            $db = Database::getInstance();
            $stmt = $db->query("SELECT * FROM cron_runs ORDER BY started_at DESC LIMIT 10");
            $cronRuns = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {}

        $this->render('sante.php', [
            'cabinet'     => $cabinet,
            'stats'       => $stats,
            'activeTab'   => 'sante',
            'health'      => $health,
            'summary'     => $summary,
            'usage'       => $usage,
            'quotas'      => $quotas,
            'errorStats'  => $errorStats,
            'emailStats'  => $emailStats,
            'cronRuns'    => $cronRuns,
            'pageTitle'   => 'Santé : ' . $cabinet['name'],
        ]);
    }

    /**
     * POST /platform/cabinets/sante/clear-cache
     */
    public function clearCache(): void
    {
        $id = inputInt('cabinet_id', 0);
        $cabinet = $this->loadCabinet($id);

        if (class_exists('CabinetPlan')) {
            CabinetPlan::clearCache();
        }
        flash('success', '✅ Cache CabinetPlan invalidé pour ce cabinet.');
        redirect("/platform/cabinets/sante?id={$id}");
    }

    /**
     * GET /platform/cabinets/debug?id=X
     * Mode diagnostic : affiche étape par étape ce qui se passe pour identifier les bugs.
     * À retirer une fois le Lot 1 stable.
     */
    public function debug(): void
    {
        if (!Auth::isSuperAdmin()) {
            redirect('/platform/login');
        }

        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Debug</title>';
        echo '<style>body{font-family:system-ui,monospace;max-width:1000px;margin:30px auto;padding:20px;background:#0f1c4f;color:#e2e8f0;}';
        echo '.ok{color:#4ade80;}.err{color:#f87171;}.warn{color:#fbbf24;}h2{color:#fbbf24;border-bottom:1px solid #334;padding-bottom:6px;}';
        echo 'pre{background:#1a2755;padding:12px;border-radius:6px;overflow-x:auto;font-size:.85rem;}</style></head><body>';
        echo '<h1>🔬 Debug Lot 1 — fiche cabinet</h1>';

        $id = inputInt('id', 0);
        echo "<p>ID demandé : <strong>$id</strong></p>";

        // Étape 1 — chargement cabinet
        echo '<h2>1. Chargement cabinet</h2>';
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $cabinet = $stmt->fetch();
            if (!$cabinet) {
                echo "<p class='err'>❌ Cabinet ID=$id introuvable en base.</p>";
            } else {
                echo "<p class='ok'>✅ Cabinet trouvé : <strong>" . htmlspecialchars((string)$cabinet['name']) . "</strong></p>";
                echo '<pre>' . htmlspecialchars(print_r(array_keys($cabinet), true)) . '</pre>';
            }
        } catch (\Throwable $e) {
            echo "<p class='err'>❌ Exception : " . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
            return;
        }

        if (!isset($cabinet) || !$cabinet) {
            echo '</body></html>';
            return;
        }

        // Étape 2 — colonnes Lot 1
        echo '<h2>2. Colonnes ajoutées par sql/cabinet_admin_lot1.sql</h2>';
        $lot1Cols = ['features_override','quotas_override','notification_settings','internal_notes'];
        foreach ($lot1Cols as $col) {
            $present = array_key_exists($col, $cabinet);
            $cls = $present ? 'ok' : 'err';
            $icon = $present ? '✅' : '❌';
            echo "<p class='$cls'>$icon Colonne <code>$col</code> : " . ($present ? 'présente' : '<strong>MANQUANTE — exécuter le SQL</strong>') . '</p>';
        }

        // Étape 3 — tables Lot 1
        echo '<h2>3. Tables ajoutées par sql/cabinet_admin_lot1.sql</h2>';
        foreach (['cabinet_module_overrides', 'subscription_history'] as $tbl) {
            try {
                $db->query("SELECT 1 FROM `$tbl` LIMIT 1");
                echo "<p class='ok'>✅ Table <code>$tbl</code> existe</p>";
            } catch (\Throwable $e) {
                echo "<p class='err'>❌ Table <code>$tbl</code> : " . htmlspecialchars($e->getMessage()) . '</p>';
            }
        }

        // Étape 4 — helpers chargés
        echo '<h2>4. Helpers chargés</h2>';
        foreach (['CabinetModuleCatalog', 'CabinetOverrideService', 'CabinetPlan', 'Tenant', 'Audit'] as $cls) {
            $exists = class_exists($cls);
            $css = $exists ? 'ok' : 'err';
            $icon = $exists ? '✅' : '❌';
            echo "<p class='$css'>$icon Classe <code>$cls</code> : " . ($exists ? 'chargée' : 'MANQUANTE') . '</p>';
        }

        // Étape 5 — appel des méthodes critiques
        echo '<h2>5. Appel CabinetOverrideService::loadOverrides</h2>';
        try {
            $ov = CabinetOverrideService::loadOverrides($id);
            echo "<p class='ok'>✅ loadOverrides OK</p><pre>" . htmlspecialchars(json_encode($ov, JSON_PRETTY_PRINT)) . '</pre>';
        } catch (\Throwable $e) {
            echo "<p class='err'>❌ Exception : " . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        }

        echo '<h2>6. Appel CabinetOverrideService::effectiveFeatures</h2>';
        try {
            $eff = CabinetOverrideService::effectiveFeatures($id);
            echo "<p class='ok'>✅ effectiveFeatures OK (" . count($eff) . ' clés)</p>';
        } catch (\Throwable $e) {
            echo "<p class='err'>❌ Exception : " . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        }

        echo '<h2>7. Appel computeContextStats</h2>';
        try {
            $stats = $this->computeContextStats($cabinet);
            echo "<p class='ok'>✅ stats : " . htmlspecialchars(json_encode($stats)) . '</p>';
        } catch (\Throwable $e) {
            echo "<p class='err'>❌ Exception : " . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        }

        echo '<h2>8. Render vue profile.php</h2>';
        try {
            ob_start();
            $vars = [
                'cabinet'   => $cabinet,
                'stats'     => $stats ?? [],
                'activeTab' => 'profile',
            ];
            extract($vars, EXTR_SKIP);
            $currentUri = '/platform/cabinets/profile';
            include APP_PATH . '/Views/platform/cabinet/profile.php';
            $rendered = ob_get_clean();
            echo "<p class='ok'>✅ profile.php rendu (" . strlen($rendered) . ' octets)</p>';
        } catch (\Throwable $e) {
            ob_end_clean();
            echo "<p class='err'>❌ Exception RENDU PROFILE : " . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<p>Fichier : ' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . '</p>';
            echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        }

        echo '<hr><p><a href="/platform/cabinets" style="color:#fbbf24;">← Retour à la liste</a></p>';
        echo '</body></html>';
    }
}
