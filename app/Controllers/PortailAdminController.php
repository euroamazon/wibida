<?php
/**
 * PortailAdminController — Gestion du portail client côté cabinet.
 *
 * Permet à l'admin/expert de :
 *   - Voir tous les clients avec leur statut de production documentaire
 *   - Configurer les fréquences TVA, Bilan, Social par dossier
 *   - Gérer les catégories de documents (globales + spécifiques clients)
 *   - Ouvrir/fermer manuellement des périodes
 */
class PortailAdminController
{
    private function checkAccess(): void
    {
        $user = currentUser();
        if (empty($user)) redirect('/login');
        if (!empty($user['is_super_admin'])) return;

        $category = class_exists('DashboardAccess')
            ? DashboardAccess::mapRoleToCategory($user['role_name'] ?? '')
            : ($user['role_name'] ?? '');

        if (!in_array($category, ['cabinet_admin', 'expert', 'senior'])) {
            flash('error', 'Accès réservé aux administrateurs, experts et seniors du cabinet.');
            redirect('/dashboard');
        }
    }

    /**
     * Vue d'ensemble : liste des dossiers avec statut production.
     */
    public function index(): void
    {
        $this->checkAccess();

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Filtres
        $search = trim(input('search', ''));
        $tvaFrequency = input('tva_frequency', '');

        // Construire la clause WHERE
        $where = ['d.cabinet_id = ?', 'd.deleted_at IS NULL'];
        $params = [$cabinetId];

        if ($search !== '') {
            $where[] = '(d.ref LIKE ? OR d.label LIKE ? OR c.name LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if ($tvaFrequency !== '' && in_array($tvaFrequency, ['monthly', 'quarterly', 'none'], true)) {
            $where[] = 'cfg.tva_frequency = ?';
            $params[] = $tvaFrequency;
        }

        $whereSql = implode(' AND ', $where);

        // Compter pour la pagination
        $countStmt = $db->prepare("
            SELECT COUNT(*)
            FROM dossiers d
            LEFT JOIN clients c ON d.client_id = c.id
            LEFT JOIN dossier_document_config cfg ON cfg.dossier_id = d.id
            WHERE $whereSql
        ");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Pagination — 25/page (perf : chaque dossier déclenche plusieurs sous-requêtes)
        $pagination = new Pagination($total);

        // Liste paginée des dossiers
        $stmt = $db->prepare("
            SELECT
                d.id, d.ref, d.label, d.client_id,
                c.name AS client_name, c.email AS client_email,
                cfg.tva_frequency, cfg.has_bilan, cfg.has_social, cfg.sector
            FROM dossiers d
            LEFT JOIN clients c ON d.client_id = c.id
            LEFT JOIN dossier_document_config cfg ON cfg.dossier_id = d.id
            WHERE $whereSql
            ORDER BY d.ref
            LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}
        ");
        $stmt->execute($params);
        $dossiers = $stmt->fetchAll();

        // Pour chaque dossier de la page, calculer sa progression sur la période courante
        $thisYear = (int)date('Y');
        $thisMonth = (int)date('n');

        foreach ($dossiers as &$d) {
            // S'assurer que la config existe
            if (empty($d['tva_frequency'])) {
                DocumentManager::getConfig((int)$d['id']);
                $d['tva_frequency'] = 'monthly';
                $d['has_bilan'] = 1;
            }

            // Auto-créer les périodes manquantes si option activée
            try {
                DocumentManager::autoOpenPeriods((int)$d['id']);
            } catch (Throwable $e) { /* skip */ }

            // Récupérer la période TVA courante (si applicable)
            $d['current_period'] = null;
            $d['progress'] = null;
            if ($d['tva_frequency'] !== 'none') {
                $currentMonth = ($d['tva_frequency'] === 'quarterly')
                    ? ((int)ceil($thisMonth / 3)) * 3
                    : $thisMonth;

                $pStmt = $db->prepare("
                    SELECT * FROM document_periods
                    WHERE dossier_id = ? AND volet = 'tva' AND year = ?
                      AND (month = ? OR (quarter = ? AND month IS NULL))
                    ORDER BY id DESC LIMIT 1
                ");
                $pStmt->execute([$d['id'], $thisYear, $currentMonth, ceil($thisMonth / 3)]);
                $period = $pStmt->fetch();

                if ($period) {
                    $d['current_period'] = $period;
                    $d['progress'] = DocumentManager::getPeriodProgress((int)$period['id']);
                }
            }
        }
        unset($d);

        // Statistiques GLOBALES (calculées sur tous les dossiers, pas juste la page)
        $statsStmt = $db->prepare("
            SELECT
                COUNT(*) AS total_dossiers,
                SUM(CASE WHEN cfg.tva_frequency != 'none' AND cfg.tva_frequency IS NOT NULL THEN 1 ELSE 0 END) AS with_tva,
                SUM(CASE WHEN cfg.has_bilan = 1 THEN 1 ELSE 0 END) AS with_bilan,
                SUM(CASE WHEN cfg.has_social = 1 THEN 1 ELSE 0 END) AS with_social
            FROM dossiers d
            LEFT JOIN dossier_document_config cfg ON cfg.dossier_id = d.id
            WHERE d.cabinet_id = ? AND d.deleted_at IS NULL
        ");
        $statsStmt->execute([$cabinetId]);
        $statsRow = $statsStmt->fetch() ?: [];
        $stats = [
            'total_dossiers' => (int)($statsRow['total_dossiers'] ?? 0),
            'with_tva'       => (int)($statsRow['with_tva'] ?? 0),
            'with_bilan'     => (int)($statsRow['with_bilan'] ?? 0),
            'with_social'    => (int)($statsRow['with_social'] ?? 0),
        ];

        $pageTitle = 'Gestion portail client';
        ob_start();
        include APP_PATH . '/Views/portail-admin/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Configuration d'un dossier (fréquence TVA, bilan, social, secteur).
     */
    public function config(): void
    {
        $this->checkAccess();
        $dossierId = inputInt('dossier_id');
        if ($dossierId <= 0) {
            flash('error', 'Dossier invalide.');
            redirect('/portail-admin');
        }
        if (!Tenant::owns('dossiers', $dossierId)) {
            flash('error', 'Accès refusé.');
            redirect('/portail-admin');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT d.*, c.name AS client_name FROM dossiers d LEFT JOIN clients c ON d.client_id = c.id WHERE d.id = ?");
        $stmt->execute([$dossierId]);
        $dossier = $stmt->fetch();

        $config = DocumentManager::getConfig($dossierId);

        // Catégories applicables
        $categories = DocumentManager::getCategoriesForDossier($dossierId);
        $categoriesByVolet = [];
        foreach ($categories as $cat) {
            $categoriesByVolet[$cat['volet']][$cat['section']][] = $cat;
        }

        $pageTitle = 'Configuration — ' . ($dossier['label'] ?? 'Dossier');
        ob_start();
        include APP_PATH . '/Views/portail-admin/config.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Enregistre la config d'un dossier.
     */
    public function saveConfig(): void
    {
        $this->checkAccess();
        $dossierId = inputInt('dossier_id');
        if ($dossierId <= 0 || !Tenant::owns('dossiers', $dossierId)) {
            flash('error', 'Dossier invalide.');
            redirect('/portail-admin');
        }

        $data = [
            'tva_frequency'       => input('tva_frequency', 'monthly'),
            'has_bilan'           => input('has_bilan') ? 1 : 0,
            'has_social'          => input('has_social') ? 1 : 0,
            'has_stocks'          => input('has_stocks') ? 1 : 0,
            'sector'              => input('sector', ''),
            'deadline_day_after'  => inputInt('deadline_day_after', 15),
            'auto_create_periods' => input('auto_create_periods') ? 1 : 0,
        ];

        DocumentManager::updateConfig($dossierId, $data);

        // Si activé, créer les périodes manquantes tout de suite
        if ($data['auto_create_periods']) {
            DocumentManager::autoOpenPeriods($dossierId);
        }

        Audit::log('dossier_doc_config_saved', 'dossier', $dossierId, null, $data);
        flash('success', '✅ Configuration enregistrée.');
        redirect('/portail-admin/config?dossier_id=' . $dossierId);
    }

    /**
     * Gestion des catégories (liste + ajout).
     */
    public function categories(): void
    {
        $this->checkAccess();

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Filtre optionnel par dossier (catégories spécifiques)
        $clientId = inputInt('client_id') ?: null;

        $sql = "SELECT dc.*, c.name AS client_name
                FROM document_categories dc
                LEFT JOIN clients c ON dc.client_id = c.id
                WHERE dc.cabinet_id = ? AND dc.deleted_at IS NULL";
        $params = [$cabinetId];
        if ($clientId) {
            $sql .= " AND dc.client_id = ?";
            $params[] = $clientId;
        }
        $sql .= " ORDER BY dc.volet, dc.sort_order, dc.label";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $categories = $stmt->fetchAll();

        // Grouper par volet puis section
        $grouped = [];
        foreach ($categories as $cat) {
            $grouped[$cat['volet']][$cat['section'] ?? 'Autres'][] = $cat;
        }

        // Liste clients pour menu déroulant
        $clientsStmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY name");
        $clientsStmt->execute([$cabinetId]);
        $clients = $clientsStmt->fetchAll();

        $pageTitle = 'Catégories de documents';
        ob_start();
        include APP_PATH . '/Views/portail-admin/categories.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Ajouter une nouvelle catégorie (globale ou spécifique client).
     */
    public function addCategory(): void
    {
        $this->checkAccess();

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $code = trim(input('code', ''));
        $label = trim(input('label', ''));
        $section = trim(input('section', 'Autres'));
        $volet = input('volet', 'tva');
        $icon = input('icon', '📄');
        $clientId = inputInt('client_id') ?: null;

        if (empty($code) || empty($label)) {
            flash('error', 'Code et libellé obligatoires.');
            redirect('/portail-admin/categories');
        }

        // Sanitize code (alphanum + underscore)
        $code = preg_replace('/[^a-z0-9_]/', '_', strtolower($code));

        $db->prepare("INSERT INTO document_categories
                      (cabinet_id, code, label, section, volet, icon, client_id, is_system, is_active, sort_order)
                      VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1, 500)")
            ->execute([$cabinetId, $code, $label, $section, $volet, $icon, $clientId]);

        Audit::log('document_category_added', 'document_category', $db->lastInsertId(), null, ['code' => $code]);
        flash('success', '✅ Catégorie « ' . $label . ' » ajoutée.');
        redirect('/portail-admin/categories' . ($clientId ? '?client_id=' . $clientId : ''));
    }

    /**
     * Activer/désactiver une catégorie.
     */
    public function toggleCategory(): void
    {
        $this->checkAccess();

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        $stmt = $db->prepare("SELECT * FROM document_categories WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        $cat = $stmt->fetch();

        if (!$cat) {
            flash('error', 'Catégorie introuvable.');
            redirect('/portail-admin/categories');
        }

        $newState = (int)$cat['is_active'] === 1 ? 0 : 1;
        $db->prepare("UPDATE document_categories SET is_active = ? WHERE id = ?")
            ->execute([$newState, $id]);

        Audit::log('document_category_toggled', 'document_category', $id, null, ['is_active' => $newState]);
        flash('success', 'Catégorie ' . ($newState ? 'activée' : 'désactivée') . '.');
        redirect('/portail-admin/categories' . (!empty($cat['client_id']) ? '?client_id=' . $cat['client_id'] : ''));
    }
}
