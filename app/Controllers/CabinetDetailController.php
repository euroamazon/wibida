<?php
/**
 * CabExpert — Super Admin : Fiche cabinet détaillée (Lot 1 / Fondations)
 *
 * 7 onglets :
 *   /platform/cabinets/show?id=X       → Profil + notes internes
 *   /platform/cabinets/modules?id=X    → Modules & sous-modules (Lot 2)
 *   /platform/cabinets/quotas?id=X     → Quotas & usage (Lot 3)
 *   /platform/cabinets/abonnement?id=X → Timeline abonnement (Lot 4)
 *   /platform/cabinets/notifs?id=X     → Notifications par cabinet (Lot 5)
 *   /platform/cabinets/usage?id=X      → Métriques usage (Lot 5)
 *   /platform/cabinets/activity?id=X   → Activité & santé (Lot 6)
 *
 * Lot 1 livre la coquille (toutes les routes, layout commun avec onglets,
 * onglet Profil pleinement fonctionnel). Les autres onglets affichent
 * un placeholder "Disponible dans le lot N".
 */

class CabinetDetailController
{
    /**
     * Garde-fou super admin + chargement cabinet.
     */
    private function loadCabinet(): array
    {
        if (!Auth::isSuperAdmin()) {
            redirect('/platform/login');
        }
        $id = inputInt('id', 0);
        if ($id <= 0) {
            flash('error', 'Identifiant cabinet manquant.');
            redirect('/platform/cabinets');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT c.*, sp.name AS plan_name, sp.price_monthly, sp.price_yearly, sp.features AS plan_features
            FROM cabinets c
            LEFT JOIN subscription_plans sp ON sp.slug = c.plan
            WHERE c.id = ? AND c.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $cabinet = $stmt->fetch();

        if (!$cabinet) {
            flash('error', 'Cabinet introuvable ou supprimé.');
            redirect('/platform/cabinets');
        }
        return $cabinet;
    }

    /**
     * Calcule les compteurs d'usage pour la barre de stats en haut de fiche.
     */
    private function quickStats(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stats = [
            'users_active'   => 0,
            'clients_active' => 0,
            'storage_mb'     => 0,
            'invoices_total' => 0,
            'last_login'     => null,
        ];

        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL AND COALESCE(is_super_admin,0)=0");
            $stmt->execute([$cabinetId]);
            $stats['users_active'] = (int)$stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COUNT(*) FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $stats['clients_active'] = (int)$stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COUNT(*) FROM invoices WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $stats['invoices_total'] = (int)$stmt->fetchColumn();

            // Storage : somme des tailles déclarées dans documents si la colonne existe
            try {
                $stmt = $db->prepare("SELECT COALESCE(SUM(size_bytes),0)/1024/1024 FROM documents WHERE cabinet_id = ? AND deleted_at IS NULL");
                $stmt->execute([$cabinetId]);
                $stats['storage_mb'] = round((float)$stmt->fetchColumn(), 1);
            } catch (Throwable $e) {
                $stats['storage_mb'] = 0;
            }

            // Dernier login
            try {
                $stmt = $db->prepare("SELECT MAX(last_login_at) FROM users WHERE cabinet_id = ? AND deleted_at IS NULL");
                $stmt->execute([$cabinetId]);
                $stats['last_login'] = $stmt->fetchColumn() ?: null;
            } catch (Throwable $e) {
                $stats['last_login'] = null;
            }
        } catch (Throwable $e) {
            error_log('[CabinetDetailController] quickStats failed: ' . $e->getMessage());
        }

        return $stats;
    }

    // ============================================================
    // ONGLET 1 — PROFIL (livré dans le Lot 1)
    // ============================================================

    public function show(): void
    {
        $cabinet     = $this->loadCabinet();
        $stats       = $this->quickStats((int)$cabinet['id']);
        $activeTab   = 'profile';
        $pageTitle   = 'Cabinet : ' . $cabinet['name'];
        $currentUri  = '/platform/cabinets/show';

        ob_start();
        include APP_PATH . '/Views/platform/cabinet/profile.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    /**
     * POST /platform/cabinets/save-profile
     * Maj des infos de base + notes internes.
     */
    public function saveProfile(): void
    {
        Csrf::validate();
        if (!Auth::isSuperAdmin()) redirect('/platform/login');

        $id    = inputInt('id', 0);
        $name  = trim(input('name', ''));
        $email = trim(input('email', ''));
        $phone = trim(input('phone', ''));
        $city  = trim(input('city', ''));
        $notes = trim(input('internal_notes', ''));

        if ($id <= 0 || $name === '') {
            flash('error', 'Données invalides.');
            redirect('/platform/cabinets');
        }

        $db = Database::getInstance();
        $db->prepare("
            UPDATE cabinets
            SET name = ?, email = ?, phone = ?, city = ?, internal_notes = ?, updated_at = NOW()
            WHERE id = ?
        ")->execute([$name, $email, $phone, $city, $notes !== '' ? $notes : null, $id]);

        Audit::log('cabinet_profile_updated', 'cabinet', $id, null, [
            'name' => $name, 'email' => $email,
        ], $id);

        flash('success', '✅ Profil cabinet mis à jour.');
        redirect('/platform/cabinets/show?id=' . $id);
    }

    // ============================================================
    // ONGLETS 2-7 — Coquille (placeholder, livrés dans Lots 2-6)
    // ============================================================

    public function modules(): void
    {
        $cabinet    = $this->loadCabinet();
        $stats      = $this->quickStats((int)$cabinet['id']);
        $activeTab  = 'modules';
        $pageTitle  = 'Modules : ' . $cabinet['name'];
        $currentUri = '/platform/cabinets/modules';

        // En Lot 1 : placeholder. Le contenu réel arrive en Lot 2.
        $placeholderTitle  = '🧩 Modules & sous-modules';
        $placeholderLot    = 'Lot 2 — Onglet Modules & Sous-modules';
        $placeholderDesc   = 'Cet onglet permettra d\'activer/désactiver chaque module et sous-module en surcharge du plan.';

        ob_start();
        include APP_PATH . '/Views/platform/cabinet/_placeholder.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    public function quotas(): void
    {
        $cabinet    = $this->loadCabinet();
        $stats      = $this->quickStats((int)$cabinet['id']);
        $activeTab  = 'quotas';
        $pageTitle  = 'Quotas : ' . $cabinet['name'];
        $currentUri = '/platform/cabinets/quotas';

        $placeholderTitle = '📊 Quotas & Usage';
        $placeholderLot   = 'Lot 3 — Onglet Quotas';
        $placeholderDesc  = 'Limites override par cabinet (utilisateurs, stockage, factures/mois) + graphiques de consommation.';

        ob_start();
        include APP_PATH . '/Views/platform/cabinet/_placeholder.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    public function abonnement(): void
    {
        $cabinet    = $this->loadCabinet();
        $stats      = $this->quickStats((int)$cabinet['id']);
        $activeTab  = 'abonnement';
        $pageTitle  = 'Abonnement : ' . $cabinet['name'];
        $currentUri = '/platform/cabinets/abonnement';

        $placeholderTitle = '💳 Abonnement & Facturation';
        $placeholderLot   = 'Lot 4 — Onglet Abonnement';
        $placeholderDesc  = 'Timeline complète des changements de plan, prolongations trial, suspensions, MRR/ARR par cabinet.';

        ob_start();
        include APP_PATH . '/Views/platform/cabinet/_placeholder.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    public function notifs(): void
    {
        $cabinet    = $this->loadCabinet();
        $stats      = $this->quickStats((int)$cabinet['id']);
        $activeTab  = 'notifs';
        $pageTitle  = 'Notifications : ' . $cabinet['name'];
        $currentUri = '/platform/cabinets/notifs';

        $placeholderTitle = '🔔 Notifications super admin';
        $placeholderLot   = 'Lot 5 — Onglet Notifications';
        $placeholderDesc  = 'Triggers personnalisés (quota dépassé, paiement échoué, trial expirant) via email/Slack/webhook.';

        ob_start();
        include APP_PATH . '/Views/platform/cabinet/_placeholder.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    public function usage(): void
    {
        $cabinet    = $this->loadCabinet();
        $stats      = $this->quickStats((int)$cabinet['id']);
        $activeTab  = 'usage';
        $pageTitle  = 'Usage : ' . $cabinet['name'];
        $currentUri = '/platform/cabinets/usage';

        $placeholderTitle = '📈 Métriques d\'usage';
        $placeholderLot   = 'Lot 5 — Onglet Usage';
        $placeholderDesc  = 'Consommation détaillée : graphes 12 mois (users actifs, storage, factures, IA, exports).';

        ob_start();
        include APP_PATH . '/Views/platform/cabinet/_placeholder.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }

    public function activity(): void
    {
        $cabinet    = $this->loadCabinet();
        $stats      = $this->quickStats((int)$cabinet['id']);
        $activeTab  = 'activity';
        $pageTitle  = 'Activité : ' . $cabinet['name'];
        $currentUri = '/platform/cabinets/activity';

        $placeholderTitle = '🕒 Activité & Santé';
        $placeholderLot   = 'Lot 6 — Onglet Santé & Diagnostic';
        $placeholderDesc  = 'Derniers logins, dernières actions admin, erreurs PHP 7j, état des cron, alertes.';

        ob_start();
        include APP_PATH . '/Views/platform/cabinet/_placeholder.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/platform.php';
    }
}
