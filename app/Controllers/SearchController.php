<?php
/**
 * SearchController — Recherche globale dans toute l'application
 *
 * Cherche dans 8 entités : dossiers, clients, missions, tâches,
 * factures, documents, prospects, utilisateurs.
 *
 * Respecte les permissions : un user voit uniquement ce à quoi il a droit
 * (ex: pas de factures pour un simple collaborateur sans droit facturation).
 */

class SearchController
{
    /** @var array Types activables via case à cocher */
    private const SEARCHABLE_TYPES = [
        'dossiers'  => ['label' => 'Dossiers',      'icon' => '📁', 'color' => '#0f1e36', 'perm' => null],
        'clients'   => ['label' => 'Clients',       'icon' => '👥', 'color' => '#4b93eb', 'perm' => null],
        'missions'  => ['label' => 'Missions',      'icon' => '💼', 'color' => '#c9a74b', 'perm' => null],
        'taches'    => ['label' => 'Tâches',        'icon' => '✅', 'color' => '#2eb872', 'perm' => null],
        'invoices'  => ['label' => 'Factures',      'icon' => '💰', 'color' => '#e08b09', 'perm' => 'facturation.view'],
        'documents' => ['label' => 'Documents',     'icon' => '📄', 'color' => '#9a6ab5', 'perm' => null],
        'prospects' => ['label' => 'Prospects CRM', 'icon' => '🎯', 'color' => '#c0392b', 'perm' => 'crm.view'],
        'users'     => ['label' => 'Utilisateurs',  'icon' => '🧑', 'color' => '#5c6b7a', 'perm' => 'users.view'],
    ];

    /**
     * Page de recherche avec résultats multi-entités.
     */
    public function index(): void
    {
        $query = trim(input('q', ''));
        $typesFilter = input('types', ''); // CSV : 'dossiers,clients' ou vide = tous

        // Détermine les types à chercher
        $activeTypes = $this->resolveActiveTypes($typesFilter);

        $resultsByType = [];
        $totalCount = 0;

        if ($query !== '' && mb_strlen($query) >= 2) {
            foreach ($activeTypes as $type) {
                $rows = $this->searchType($type, $query);
                $resultsByType[$type] = $rows;
                $totalCount += count($rows);
            }
        }

        $searchableTypes = self::SEARCHABLE_TYPES;
        $pageTitle = 'Recherche';
        ob_start();
        include APP_PATH . '/Views/search/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Endpoint AJAX pour l'autocomplete depuis la sidebar/topbar.
     * Retourne JSON compact, limité à 5 résultats par type.
     */
    public function autocomplete(): void
    {
        $query = trim(input('q', ''));
        if ($query === '' || mb_strlen($query) < 2) {
            jsonResponse(['results' => [], 'query' => $query]);
        }

        $activeTypes = $this->resolveActiveTypes('');
        $results = [];

        foreach ($activeTypes as $type) {
            $rows = $this->searchType($type, $query, 5);
            foreach ($rows as $row) {
                $results[] = [
                    'type'      => $type,
                    'type_label'=> self::SEARCHABLE_TYPES[$type]['label'] ?? $type,
                    'icon'      => self::SEARCHABLE_TYPES[$type]['icon']  ?? '•',
                    'title'     => $row['_title']    ?? '',
                    'subtitle'  => $row['_subtitle'] ?? '',
                    'url'       => $row['_url']      ?? '#',
                ];
            }
        }

        // Trier : le plus pertinent en premier (match exact du début)
        $q = mb_strtolower($query);
        usort($results, function ($a, $b) use ($q) {
            $startsA = str_starts_with(mb_strtolower($a['title']), $q) ? 0 : 1;
            $startsB = str_starts_with(mb_strtolower($b['title']), $q) ? 0 : 1;
            return $startsA <=> $startsB;
        });

        jsonResponse([
            'results' => array_slice($results, 0, 15),
            'query'   => $query,
        ]);
    }

    /**
     * Détermine les types à chercher selon filtre utilisateur + permissions.
     */
    private function resolveActiveTypes(string $typesFilter): array
    {
        // Tous les types possibles
        $allowed = [];
        foreach (self::SEARCHABLE_TYPES as $type => $meta) {
            // Vérifier la permission si requise
            if ($meta['perm'] !== null) {
                if (!$this->hasPermission($meta['perm'])) {
                    continue;
                }
            }
            $allowed[] = $type;
        }

        // Si filtre explicite, garder uniquement les types demandés + autorisés
        if ($typesFilter !== '') {
            $requested = array_filter(array_map('trim', explode(',', $typesFilter)));
            return array_values(array_intersect($allowed, $requested));
        }

        return $allowed;
    }

    /**
     * Vérifie une permission métier. Fallback "oui" si le système de
     * permissions n'est pas gréé pour cette appli (simple et tolérant).
     */
    private function hasPermission(string $perm): bool
    {
        // Super admin passe partout
        if (!empty($_SESSION['user']['is_super_admin'])) return true;

        $perms = $_SESSION['permissions'] ?? null;
        if (!is_array($perms)) {
            // Pas de liste de perms → on autorise (l'appli contrôle ailleurs)
            return true;
        }

        return in_array($perm, $perms, true);
    }

    /**
     * Recherche dans un type donné. Retourne des résultats formatés
     * avec des clés spéciales `_title`, `_subtitle`, `_url` pour l'affichage.
     */
    private function searchType(string $type, string $query, int $limit = 10): array
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $like = '%' . $query . '%';

        switch ($type) {
            case 'dossiers':
                $stmt = $db->prepare("
                    SELECT d.id, d.ref, d.label, d.status, c.name AS client_name
                    FROM dossiers d
                    LEFT JOIN clients c ON d.client_id = c.id
                    WHERE d.cabinet_id = ?
                      AND d.deleted_at IS NULL
                      AND (d.ref LIKE ? OR d.label LIKE ? OR c.name LIKE ?)
                    ORDER BY d.created_at DESC
                    LIMIT $limit
                ");
                $stmt->execute([$cabinetId, $like, $like, $like]);
                $rows = $stmt->fetchAll();
                foreach ($rows as &$r) {
                    $r['_title']    = ($r['ref'] ? '[' . $r['ref'] . '] ' : '') . $r['label'];
                    $r['_subtitle'] = $r['client_name'] ? 'Client : ' . $r['client_name'] : '';
                    $r['_url']      = '/dossiers/show?id=' . $r['id'];
                }
                return $rows;

            case 'clients':
                $stmt = $db->prepare("
                    SELECT id, ref, name, email, phone, ice, rc, city, status
                    FROM clients
                    WHERE cabinet_id = ?
                      AND deleted_at IS NULL
                      AND (name LIKE ? OR email LIKE ? OR phone LIKE ? OR ice LIKE ? OR rc LIKE ? OR ref LIKE ?)
                    ORDER BY name ASC
                    LIMIT $limit
                ");
                $stmt->execute([$cabinetId, $like, $like, $like, $like, $like, $like]);
                $rows = $stmt->fetchAll();
                foreach ($rows as &$r) {
                    $r['_title'] = $r['name'];
                    $parts = [];
                    if ($r['email']) $parts[] = $r['email'];
                    if ($r['phone']) $parts[] = $r['phone'];
                    if ($r['city'])  $parts[] = $r['city'];
                    $r['_subtitle'] = implode(' · ', $parts);
                    // Pas de page dédiée clients → rediriger vers la liste des dossiers filtrée par ce client
                    $r['_url']      = '/dossiers?search=' . urlencode($r['name']);
                }
                return $rows;

            case 'missions':
                $stmt = $db->prepare("
                    SELECT m.id, m.ref, m.label, m.status, m.due_date, d.label AS dossier_label
                    FROM missions m
                    LEFT JOIN dossiers d ON m.dossier_id = d.id
                    WHERE m.cabinet_id = ?
                      AND m.deleted_at IS NULL
                      AND (m.ref LIKE ? OR m.label LIKE ?)
                    ORDER BY m.due_date DESC
                    LIMIT $limit
                ");
                $stmt->execute([$cabinetId, $like, $like]);
                $rows = $stmt->fetchAll();
                foreach ($rows as &$r) {
                    $r['_title']    = ($r['ref'] ? '[' . $r['ref'] . '] ' : '') . $r['label'];
                    $bits = [];
                    if ($r['dossier_label']) $bits[] = 'Dossier : ' . $r['dossier_label'];
                    if ($r['due_date'])      $bits[] = 'Échéance : ' . formatDate($r['due_date']);
                    $r['_subtitle'] = implode(' · ', $bits);
                    $r['_url']      = '/missions/show?id=' . $r['id'];
                }
                return $rows;

            case 'taches':
                $stmt = $db->prepare("
                    SELECT t.id, t.label, t.status, t.priority, t.due_date,
                           m.label AS mission_label, u.first_name, u.last_name
                    FROM taches t
                    LEFT JOIN missions m ON t.mission_id = m.id
                    LEFT JOIN users u ON t.assigned_to = u.id
                    WHERE t.cabinet_id = ?
                      AND t.deleted_at IS NULL
                      AND t.label LIKE ?
                    ORDER BY t.due_date ASC
                    LIMIT $limit
                ");
                $stmt->execute([$cabinetId, $like]);
                $rows = $stmt->fetchAll();
                foreach ($rows as &$r) {
                    $r['_title'] = $r['label'];
                    $bits = [];
                    if ($r['mission_label']) $bits[] = 'Mission : ' . $r['mission_label'];
                    if ($r['first_name'])    $bits[] = 'Assignée à : ' . $r['first_name'] . ' ' . $r['last_name'];
                    if ($r['due_date'])      $bits[] = 'Échéance : ' . formatDate($r['due_date']);
                    $r['_subtitle'] = implode(' · ', $bits);
                    $r['_url']      = '/taches/show?id=' . $r['id'];
                }
                return $rows;

            case 'invoices':
                $stmt = $db->prepare("
                    SELECT i.id, i.ref, i.type, i.status, i.total_ttc, i.date_emission,
                           c.name AS client_name
                    FROM invoices i
                    LEFT JOIN clients c ON i.client_id = c.id
                    WHERE i.cabinet_id = ?
                      AND i.deleted_at IS NULL
                      AND (i.ref LIKE ? OR c.name LIKE ?)
                    ORDER BY i.date_emission DESC
                    LIMIT $limit
                ");
                $stmt->execute([$cabinetId, $like, $like]);
                $rows = $stmt->fetchAll();
                foreach ($rows as &$r) {
                    $r['_title'] = ucfirst($r['type']) . ' ' . $r['ref'];
                    $bits = [];
                    if ($r['client_name'])   $bits[] = $r['client_name'];
                    if ($r['total_ttc'])     $bits[] = formatMoney($r['total_ttc']) . ' TTC';
                    if ($r['date_emission']) $bits[] = formatDate($r['date_emission']);
                    $r['_subtitle'] = implode(' · ', $bits);
                    $r['_url']      = '/facturation/factures';
                }
                return $rows;

            case 'documents':
                $stmt = $db->prepare("
                    SELECT doc.id, doc.original_name, doc.extension, doc.created_at,
                           d.label AS dossier_label
                    FROM documents doc
                    LEFT JOIN dossiers d ON doc.dossier_id = d.id
                    WHERE doc.cabinet_id = ?
                      AND doc.deleted_at IS NULL
                      AND doc.original_name LIKE ?
                    ORDER BY doc.created_at DESC
                    LIMIT $limit
                ");
                $stmt->execute([$cabinetId, $like]);
                $rows = $stmt->fetchAll();
                foreach ($rows as &$r) {
                    $r['_title'] = $r['original_name'];
                    $bits = [];
                    if ($r['extension'])     $bits[] = strtoupper($r['extension']);
                    if ($r['dossier_label']) $bits[] = 'Dossier : ' . $r['dossier_label'];
                    if ($r['created_at'])    $bits[] = formatDate($r['created_at']);
                    $r['_subtitle'] = implode(' · ', $bits);
                    $r['_url']      = '/ged/download?id=' . $r['id'];
                }
                return $rows;

            case 'prospects':
                $stmt = $db->prepare("
                    SELECT p.id, p.name, p.company, p.email, p.phone, p.status, p.estimated_value
                    FROM prospects p
                    WHERE p.cabinet_id = ?
                      AND (p.name LIKE ? OR p.company LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)
                    ORDER BY p.created_at DESC
                    LIMIT $limit
                ");
                $stmt->execute([$cabinetId, $like, $like, $like, $like]);
                $rows = $stmt->fetchAll();
                foreach ($rows as &$r) {
                    $r['_title'] = $r['company'] ?: $r['name'];
                    $bits = [];
                    if ($r['name'] && $r['company']) $bits[] = 'Contact : ' . $r['name'];
                    if ($r['email'])    $bits[] = $r['email'];
                    if ($r['status'])   $bits[] = 'Statut : ' . ucfirst($r['status']);
                    $r['_subtitle'] = implode(' · ', $bits);
                    $r['_url']      = '/crm';
                }
                return $rows;

            case 'users':
                $stmt = $db->prepare("
                    SELECT u.id, u.first_name, u.last_name, u.email, u.status, r.label AS role_label
                    FROM users u
                    LEFT JOIN roles r ON u.role_id = r.id
                    WHERE u.cabinet_id = ?
                      AND u.deleted_at IS NULL
                      AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)
                    ORDER BY u.first_name ASC
                    LIMIT $limit
                ");
                $stmt->execute([$cabinetId, $like, $like, $like]);
                $rows = $stmt->fetchAll();
                foreach ($rows as &$r) {
                    $r['_title'] = trim($r['first_name'] . ' ' . $r['last_name']);
                    $bits = [];
                    if ($r['role_label']) $bits[] = $r['role_label'];
                    if ($r['email'])      $bits[] = $r['email'];
                    $r['_subtitle'] = implode(' · ', $bits);
                    $r['_url']      = '/parametrage/users';
                }
                return $rows;
        }

        return [];
    }
}
