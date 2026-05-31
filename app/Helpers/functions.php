<?php
/**
 * CabExpert Platform v4 - Global Helper Functions
 */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function back(): void
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '/';
    redirect($referer);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function currentCabinetId(): ?int
{
    if (isset($_SESSION['api_cabinet_id'])) {
        return (int)$_SESSION['api_cabinet_id'];
    }
    return isset($_SESSION['user']['cabinet_id']) ? (int)$_SESSION['user']['cabinet_id'] : null;
}

function currentUserId(): ?int
{
    return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
}

function userCan(string $module, string $action = 'view'): bool
{
    $user = currentUser();
    if (!$user) return false;
    if ($user['is_super_admin']) return true;
    if ($user['role_name'] === 'cabinet_admin') return true;

    $permissions = $_SESSION['permissions'] ?? [];
    return in_array($module . '.' . $action, $permissions);
}

function requirePermission(string $module, string $action = 'view'): void
{
    if (!userCan($module, $action)) {
        http_response_code(403);
        include APP_PATH . '/Views/errors/403.php';
        exit;
    }
}

function input(string $key, $default = null)
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        return $_POST[$key] ?? $default;
    }
    return $_GET[$key] ?? $default;
}

function inputInt(string $key, int $default = 0): int
{
    return (int)(input($key, $default));
}

function inputFloat(string $key, float $default = 0.0): float
{
    return (float)(input($key, $default));
}

function formatDate(?string $date): string
{
    if (!$date) return '-';
    return date('d/m/Y', strtotime($date));
}

function formatDateTime(?string $datetime): string
{
    if (!$datetime) return '-';
    return date('d/m/Y H:i', strtotime($datetime));
}

function formatMoney($amount, string $currency = 'MAD'): string
{
    return number_format((float)$amount, 2, ',', ' ') . ' ' . $currency;
}

function statusBadge(string $status): string
{
    $colors = [
        'actif' => 'success', 'active' => 'success', 'payee' => 'success', 'termine' => 'success',
        'approuve' => 'success', 'signe' => 'success', 'gagne' => 'success', 'confirme' => 'success',
        'en_cours' => 'info', 'envoyee' => 'info', 'en_revue' => 'info', 'contacte' => 'info',
        'en_attente' => 'warn', 'brouillon' => 'warn', 'a_faire' => 'warn', 'partielle' => 'warn',
        'nouveau' => 'warn', 'non_demarre' => 'warn', 'trial' => 'warn', 'planifie' => 'warn',
        'en_retard' => 'danger', 'impayee' => 'danger', 'suspendu' => 'danger', 'suspended' => 'danger',
        'bloque' => 'danger', 'refuse' => 'danger', 'perdu' => 'danger', 'expire' => 'danger',
        'annule' => 'muted', 'annulee' => 'muted', 'cloture' => 'muted', 'inactive' => 'muted',
    ];
    $color = $colors[$status] ?? 'info';
    $label = str_replace('_', ' ', ucfirst($status));
    return '<span class="badge bg-' . $color . '">' . e($label) . '</span>';
}

function progressBar(int $value): string
{
    $color = $value >= 75 ? 'success' : ($value >= 50 ? 'info' : ($value >= 25 ? 'warn' : 'danger'));
    return '<div class="progress-bar"><div class="progress-fill bg-' . $color . '" style="width:' . $value . '%"></div><span>' . $value . '%</span></div>';
}

function generateRef(string $prefix, int $id): string
{
    return $prefix . '-' . str_pad($id, 4, '0', STR_PAD_LEFT);
}

function activityIcon(string $action): string
{
    $icons = [
        'create' => '➕', 'store' => '➕', 'insert' => '➕',
        'update' => '✏️', 'edit' => '✏️',
        'delete' => '🗑️', 'remove' => '🗑️',
        'login' => '🔐', 'logout' => '🚪',
        'upload' => '📤', 'download' => '📥',
        'send' => '📧', 'approve' => '✅', 'reject' => '❌',
    ];
    foreach ($icons as $key => $icon) {
        if (stripos($action, $key) !== false) return $icon;
    }
    return '📋';
}

function activityIconBg(string $action): string
{
    $colors = [
        'create' => 'rgba(42,157,107,.12)', 'store' => 'rgba(42,157,107,.12)',
        'update' => 'rgba(36,117,176,.12)', 'edit' => 'rgba(36,117,176,.12)',
        'delete' => 'rgba(192,57,43,.12)', 'remove' => 'rgba(192,57,43,.12)',
        'login' => 'rgba(201,168,76,.12)',
        'approve' => 'rgba(42,157,107,.12)', 'reject' => 'rgba(192,57,43,.12)',
    ];
    foreach ($colors as $key => $color) {
        if (stripos($action, $key) !== false) return $color;
    }
    return 'rgba(15,30,54,.08)';
}

function timeAgo(string $datetime): string
{
    $now = new DateTime();
    $date = new DateTime($datetime);
    $diff = $now->diff($date);

    if ($diff->days === 0) {
        if ($diff->h === 0) {
            return $diff->i <= 1 ? "À l'instant" : "Il y a {$diff->i} min";
        }
        return "Il y a {$diff->h}h";
    }
    if ($diff->days === 1) return 'Hier';
    if ($diff->days < 7) return "Il y a {$diff->days}j";
    return formatDate($datetime);
}

function generateToken(int $length = 64): string
{
    return bin2hex(random_bytes($length / 2));
}

function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function isAjax(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function view(string $template, array $data = []): void
{
    extract($data);
    $flash = getFlash();
    include APP_PATH . '/Views/' . str_replace('.', '/', $template) . '.php';
}

function partial(string $template, array $data = []): void
{
    extract($data);
    include APP_PATH . '/Views/' . str_replace('.', '/', $template) . '.php';
}

function activeYear(): ?array
{
    $cabinetId = currentCabinetId();
    if (!$cabinetId) return null;
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM years WHERE cabinet_id = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$cabinetId]);
    return $stmt->fetch() ?: null;
}

function buildNavMenu(): array
{
    $user = currentUser();
    if (!$user) return [];

    $role = $user['role_name'] ?? 'collaborateur';

    // Support alias: 'admin' => 'cabinet_admin'
    if ($role === 'admin') {
        $role = 'cabinet_admin';
    }

    $menus = [
        'cabinet_admin' => [
            'Pilotage' => [
                ['icon' => '📈', 'label' => 'Tableau de bord',     'url' => '/dashboard',           'id' => 'dashboard'],
                ['icon' => '📊', 'label' => 'Statistiques', 'url' => '/statistiques', 'id' => 'statistiques'],
                ['icon' => '📋', 'label' => 'Mes tâches',          'url' => '/mes-taches',          'id' => 'mes-taches'],
                ['icon' => '📊', 'label' => 'Suivi des travaux',   'url' => '/suivi',               'id' => 'suivi'],
                ['icon' => '👥', 'label' => 'Affectation',         'url' => '/affectation',         'id' => 'affectation'],
                ['icon' => '🩺', 'label' => 'Santé du cabinet',    'url' => '/dashboard-sante',     'id' => 'dashboard-sante'],
            ],
            'Contacts' => [
                ['icon' => '👥', 'label' => 'Clients',             'url' => '/clients',             'id' => 'clients'],
                ['icon' => '🎯', 'label' => 'CRM Prospects',       'url' => '/crm',                 'id' => 'crm'],
                ['icon' => '💬', 'label' => 'Messages',            'url' => '/messages',            'id' => 'messages'],
                ['icon' => '🔔', 'label' => 'Notifications',       'url' => '/notifications',       'id' => 'notifications'],
            ],
            'Production' => [
                ['icon' => '📁', 'label' => 'Dossiers clients',    'url' => '/dossiers',            'id' => 'dossiers'],
                ['icon' => '⚙️', 'label' => 'Production',          'url' => '/production',          'id' => 'production'],
                ['icon' => '📥', 'label' => 'Saisies clients',     'url' => '/saisies-clients',     'id' => 'saisies-clients'],
            ],
            'Temps' => [
                ['icon' => '⏱', 'label' => 'Gestion des temps',   'url' => '/timesheet',           'id' => 'timesheet'],
            ],
            'Facturation' => [
                ['icon' => '💶', 'label' => 'Tableau de bord',     'url' => '/facturation',                          'id' => 'facturation'],
                ['icon' => '📄', 'label' => 'Factures',            'url' => '/facturation/factures',                 'id' => 'facturation-factures'],
                ['icon' => '📋', 'label' => 'Devis',               'url' => '/facturation/devis',                    'id' => 'facturation-devis'],
                ['icon' => '💸', 'label' => 'Paiements',           'url' => '/facturation/paiements',                'id' => 'facturation-paiements'],
                ['icon' => '🚨', 'label' => 'Relances',            'url' => '/facturation/relances',                 'id' => 'facturation-relances'],
                ['icon' => '🔁', 'label' => 'Récurrences',         'url' => '/facturation/recurring',                'id' => 'facturation-recurring'],
                ['icon' => '📤', 'label' => 'Queue auto-relances', 'url' => '/facturation/auto-relances-queue',      'id' => 'auto-relances-queue'],
                ['icon' => '📊', 'label' => 'KPI',                 'url' => '/facturation/kpi',                      'id' => 'facturation-kpi'],
            ],
            'Fiscal' => [
                ['icon' => '🏛️', 'label' => 'Tableau de bord',     'url' => '/fiscal',           'id' => 'fiscal'],
                ['icon' => '📚', 'label' => 'Catalogue',           'url' => '/fiscal/catalog',   'id' => 'fiscal-catalog'],
                ['icon' => '👥', 'label' => 'Clients',             'url' => '/fiscal/clients',   'id' => 'fiscal-clients'],
                ['icon' => '📅', 'label' => 'Calendrier',          'url' => '/fiscal/calendar',  'id' => 'fiscal-calendar'],
                ['icon' => '📋', 'label' => 'Échéances',           'url' => '/fiscal/list',      'id' => 'fiscal-list'],
                ['icon' => '📑', 'label' => 'Rapports',            'url' => '/fiscal/reports',   'id' => 'fiscal-reports'],
            ],
            'Documents' => [
                ['icon' => '🗂', 'label' => 'GED',                 'url' => '/ged',              'id' => 'ged'],
                ['icon' => '📄', 'label' => 'Pièces comptables',   'url' => '/pieces',           'id' => 'pieces'],
                ['icon' => '📨', 'label' => 'Demandes de pièces',  'url' => '/demande-pieces',   'id' => 'demande-pieces'],
                ['icon' => '✍', 'label' => 'Signatures',          'url' => '/signatures',       'id' => 'signatures'],
                ['icon' => '✅', 'label' => 'Workflow validation', 'url' => '/workflow',         'id' => 'workflow'],
            ],
            'Assistant IA' => [
                ['icon' => '🤖', 'label' => 'Extracteur de pièces','url' => '/cabinet/ai',       'id' => 'cabinet-ai'],
                ['icon' => '📜', 'label' => 'Historique IA',       'url' => '/cabinet/ai/jobs',  'id' => 'cabinet-ai-jobs'],
            ],
            'Portail Client' => [
                ['icon' => '🌐', 'label' => 'Gestion portail',     'url' => '/portail-admin',    'id' => 'portail-admin'],
            ],
            'Analytique' => [
                ['icon' => '💰', 'label' => 'Rentabilité clients',     'url' => '/clients/rentabilite',          'id' => 'rentabilite'],
                ['icon' => '👥', 'label' => 'Rentabilité collabs',     'url' => '/collaborateurs/rentabilite',   'id' => 'rentabilite-collabs'],
                ['icon' => '🎯', 'label' => 'Objectifs commerciaux',   'url' => '/clients/objectifs',            'id' => 'objectifs'],
                ['icon' => '📑', 'label' => 'Rapports PDF',            'url' => '/rapports-rentabilite',         'id' => 'rapports-rentabilite'],
            ],
            'RH' => [
                ['icon' => '👥', 'label' => 'Collaborateurs',      'url' => '/rh',          'id' => 'rh'],
                ['icon' => '🏖️', 'label' => 'Congés',              'url' => '/rh/conges',   'id' => 'conges'],
                ['icon' => '⚡', 'label' => 'Rappels auto',         'url' => '/rappels',     'id' => 'rappels'],
            ],
            'Paramétrage' => [
                ['icon' => '👤', 'label' => 'Utilisateurs',        'url' => '/parametrage/users',                  'id' => 'users'],
                ['icon' => '🎛', 'label' => 'Permissions dashboard','url' => '/parametrage/dashboard-permissions',  'id' => 'dashboard-permissions'],
                ['icon' => '🏷', 'label' => 'Types de missions',   'url' => '/parametrage/natures',                'id' => 'natures'],
                ['icon' => '📝', 'label' => 'Types de tâches',     'url' => '/parametrage/task-types',             'id' => 'task-types'],
                ['icon' => '🏢', 'label' => 'Multi-agences',       'url' => '/agences',                            'id' => 'agences'],
                ['icon' => '📆', 'label' => 'Années fiscales',     'url' => '/annees',                             'id' => 'annees'],
                ['icon' => '💰', 'label' => 'Taux horaires',       'url' => '/parametrage/taux-horaires',          'id' => 'taux-horaires'],
                ['icon' => '🔔', 'label' => 'Auto-relances',       'url' => '/parametrage/auto-relances',          'id' => 'auto-relances'],
                ['icon' => '📈', 'label' => 'Notifs rentabilité',  'url' => '/parametrage/notifs-rentabilite',     'id' => 'notifs-rentabilite'],
                ['icon' => '📄', 'label' => 'Templates PDF',       'url' => '/parametrage/templates',              'id' => 'templates'],
                ['icon' => '✉️', 'label' => 'Templates email',     'url' => '/parametrage/email-templates',        'id' => 'email-templates'],
                ['icon' => '📊', 'label' => 'Stats IA',            'url' => '/parametrage/ai-usage',               'id' => 'ai-usage'],
                ['icon' => '🔐', 'label' => 'Rôles & Permissions','url' => '/parametrage/roles',  'id' => 'roles'],
                ['icon' => '📋', 'label' => 'Journal d\'audit',    'url' => '/parametrage/audit',  'id' => 'audit'],
                ['icon' => '⚙', 'label' => 'Paramètres',          'url' => '/parametrage/settings',               'id' => 'settings'],
            ],
            'Administration' => [
                ['icon' => '📤', 'label' => 'Exports',             'url' => '/exports',         'id' => 'exports'],
                ['icon' => '💾', 'label' => 'Sauvegardes',         'url' => '/sauvegardes',     'id' => 'sauvegardes'],
                ['icon' => '🔌', 'label' => 'API & Intégrations',  'url' => '/api-management',  'id' => 'api'],
            ],
        ],
        'expert' => [
            'Pilotage' => [
                ['icon' => '📈', 'label' => 'Tableau de bord',     'url' => '/dashboard',          'id' => 'dashboard'],
                ['icon' => '📋', 'label' => 'Mes tâches',          'url' => '/mes-taches',         'id' => 'mes-taches'],
                ['icon' => '📊', 'label' => 'Suivi des travaux',   'url' => '/suivi',              'id' => 'suivi'],
                ['icon' => '👥', 'label' => 'Affectation',         'url' => '/affectation',        'id' => 'affectation'],
            ],
            'Contacts' => [
                ['icon' => '👥', 'label' => 'Clients',             'url' => '/clients',            'id' => 'clients'],
                ['icon' => '💬', 'label' => 'Messages',            'url' => '/messages',           'id' => 'messages'],
                ['icon' => '🔔', 'label' => 'Notifications',       'url' => '/notifications',      'id' => 'notifications'],
            ],
            'Production' => [
                ['icon' => '📁', 'label' => 'Dossiers clients',    'url' => '/dossiers',           'id' => 'dossiers'],
                ['icon' => '⚙️', 'label' => 'Production',          'url' => '/production',         'id' => 'production'],
                ['icon' => '📥', 'label' => 'Saisies clients',     'url' => '/saisies-clients',    'id' => 'saisies-clients'],
            ],
            'Temps' => [
                ['icon' => '⏱', 'label' => 'Gestion des temps',   'url' => '/timesheet',          'id' => 'timesheet'],
            ],
            'Facturation' => [
                ['icon' => '💶', 'label' => 'Tableau de bord',     'url' => '/facturation',                       'id' => 'facturation'],
                ['icon' => '📄', 'label' => 'Factures',            'url' => '/facturation/factures',              'id' => 'facturation-factures'],
                ['icon' => '🚨', 'label' => 'Relances',            'url' => '/facturation/relances',              'id' => 'facturation-relances'],
                ['icon' => '📤', 'label' => 'Queue auto-relances', 'url' => '/facturation/auto-relances-queue',   'id' => 'auto-relances-queue'],
            ],
            'Fiscal' => [
                ['icon' => '🏛️', 'label' => 'Tableau de bord',     'url' => '/fiscal',           'id' => 'fiscal'],
                ['icon' => '📅', 'label' => 'Calendrier',          'url' => '/fiscal/calendar',  'id' => 'fiscal-calendar'],
                ['icon' => '📋', 'label' => 'Échéances',           'url' => '/fiscal/list',      'id' => 'fiscal-list'],
            ],
            'Documents' => [
                ['icon' => '🗂', 'label' => 'GED',                 'url' => '/ged',              'id' => 'ged'],
                ['icon' => '✍', 'label' => 'Signatures',          'url' => '/signatures',       'id' => 'signatures'],
            ],
            'Assistant IA' => [
                ['icon' => '🤖', 'label' => 'Extracteur de pièces','url' => '/cabinet/ai',       'id' => 'cabinet-ai'],
                ['icon' => '📜', 'label' => 'Historique IA',       'url' => '/cabinet/ai/jobs',  'id' => 'cabinet-ai-jobs'],
            ],
            'Analytique' => [
                ['icon' => '💰', 'label' => 'Rentabilité clients',     'url' => '/clients/rentabilite',         'id' => 'rentabilite'],
                ['icon' => '👥', 'label' => 'Rentabilité collabs',     'url' => '/collaborateurs/rentabilite',  'id' => 'rentabilite-collabs'],
                ['icon' => '🎯', 'label' => 'Objectifs commerciaux',   'url' => '/clients/objectifs',           'id' => 'objectifs'],
                ['icon' => '📑', 'label' => 'Rapports PDF',            'url' => '/rapports-rentabilite',        'id' => 'rapports-rentabilite'],
            ],
        ],
        'senior' => [
            'Pilotage' => [
                ['icon' => '📈', 'label' => 'Tableau de bord',     'url' => '/dashboard',          'id' => 'dashboard'],
                ['icon' => '📋', 'label' => 'Mes tâches',          'url' => '/mes-taches',         'id' => 'mes-taches'],
                ['icon' => '📊', 'label' => 'Suivi des travaux',   'url' => '/suivi',              'id' => 'suivi'],
            ],
            'Contacts' => [
                ['icon' => '👥', 'label' => 'Clients',             'url' => '/clients',            'id' => 'clients'],
                ['icon' => '💬', 'label' => 'Messages',            'url' => '/messages',           'id' => 'messages'],
                ['icon' => '🔔', 'label' => 'Notifications',       'url' => '/notifications',      'id' => 'notifications'],
            ],
            'Production' => [
                ['icon' => '📁', 'label' => 'Dossiers clients',    'url' => '/dossiers',           'id' => 'dossiers'],
                ['icon' => '⚙️', 'label' => 'Production',          'url' => '/production',         'id' => 'production'],
                ['icon' => '📥', 'label' => 'Saisies clients',     'url' => '/saisies-clients',    'id' => 'saisies-clients'],
            ],
            'Temps' => [
                ['icon' => '⏱', 'label' => 'Gestion des temps',   'url' => '/timesheet',          'id' => 'timesheet'],
            ],
            'Fiscal' => [
                ['icon' => '🏛️', 'label' => 'Tableau de bord',     'url' => '/fiscal',           'id' => 'fiscal'],
                ['icon' => '📅', 'label' => 'Calendrier',          'url' => '/fiscal/calendar',  'id' => 'fiscal-calendar'],
                ['icon' => '📋', 'label' => 'Échéances',           'url' => '/fiscal/list',      'id' => 'fiscal-list'],
            ],
            'Documents' => [
                ['icon' => '🗂', 'label' => 'GED',                 'url' => '/ged',              'id' => 'ged'],
            ],
            'Assistant IA' => [
                ['icon' => '🤖', 'label' => 'Extracteur de pièces','url' => '/cabinet/ai',       'id' => 'cabinet-ai'],
                ['icon' => '📜', 'label' => 'Historique IA',       'url' => '/cabinet/ai/jobs',  'id' => 'cabinet-ai-jobs'],
            ],
            'Analytique' => [
                ['icon' => '💰', 'label' => 'Rentabilité clients',     'url' => '/clients/rentabilite',  'id' => 'rentabilite'],
                ['icon' => '🎯', 'label' => 'Objectifs commerciaux',   'url' => '/clients/objectifs',    'id' => 'objectifs'],
                ['icon' => '📑', 'label' => 'Rapports PDF',            'url' => '/rapports-rentabilite', 'id' => 'rapports-rentabilite'],
            ],
        ],
        'collaborateur' => [
            'Pilotage' => [
                ['icon' => '📈', 'label' => 'Tableau de bord',     'url' => '/dashboard',          'id' => 'dashboard'],
                ['icon' => '📋', 'label' => 'Mes tâches',          'url' => '/mes-taches',         'id' => 'mes-taches'],
            ],
            'Production' => [
                ['icon' => '📁', 'label' => 'Dossiers clients',    'url' => '/dossiers',           'id' => 'dossiers'],
                ['icon' => '⚙️', 'label' => 'Production',          'url' => '/production',         'id' => 'production'],
                ['icon' => '📥', 'label' => 'Saisies clients',     'url' => '/saisies-clients',    'id' => 'saisies-clients'],
            ],
            'Temps' => [
                ['icon' => '⏱', 'label' => 'Gestion des temps',   'url' => '/timesheet',          'id' => 'timesheet'],
            ],
            'Fiscal' => [
                ['icon' => '📅', 'label' => 'Calendrier',          'url' => '/fiscal/calendar',  'id' => 'fiscal-calendar'],
                ['icon' => '📋', 'label' => 'Échéances',           'url' => '/fiscal/list',      'id' => 'fiscal-list'],
            ],
            'Documents' => [
                ['icon' => '🗂', 'label' => 'GED',                 'url' => '/ged',              'id' => 'ged'],
            ],
            'Assistant IA' => [
                ['icon' => '🤖', 'label' => 'Extracteur de pièces','url' => '/cabinet/ai',       'id' => 'cabinet-ai'],
            ],
        ],
        'accueil' => [
            'Accueil' => [
                ['icon' => '🏢', 'label' => 'Tableau accueil',     'url' => '/accueil',          'id' => 'accueil'],
                ['icon' => '📁', 'label' => 'Dossiers',            'url' => '/dossiers',         'id' => 'dossiers'],
                ['icon' => '🔔', 'label' => 'Notifications',       'url' => '/notifications',    'id' => 'notifications'],
            ],
        ],
        'secretaire' => [
            'Secrétariat' => [
                ['icon' => '📋', 'label' => 'Tableau secrétaire',  'url' => '/secretaire',       'id' => 'secretaire'],
                ['icon' => '📁', 'label' => 'Dossiers',            'url' => '/dossiers',         'id' => 'dossiers'],
                ['icon' => '🔔', 'label' => 'Notifications',       'url' => '/notifications',    'id' => 'notifications'],
            ],
            'Documents' => [
                ['icon' => '🗂', 'label' => 'GED',                 'url' => '/ged',              'id' => 'ged'],
                ['icon' => '📄', 'label' => 'Pièces',              'url' => '/pieces',           'id' => 'pieces'],
            ],
            'Agenda' => [
                ['icon' => '📅', 'label' => 'Calendrier',          'url' => '/calendrier',       'id' => 'calendrier'],
            ],
        ],
        'client' => [
            'Mon espace' => [
                ['icon' => '🏠', 'label' => 'Accueil',             'url' => '/portail',                'id' => 'portail'],
                ['icon' => '📊', 'label' => 'Mes missions',        'url' => '/portail/missions',       'id' => 'portail-missions'],
                ['icon' => '📚', 'label' => 'Historique',          'url' => '/portail/historique',     'id' => 'portail-historique'],
                ['icon' => '📁', 'label' => 'Mes documents',       'url' => '/portail/documents',      'id' => 'portail-docs'],
                ['icon' => '💬', 'label' => 'Messages',            'url' => '/portail/messages',       'id' => 'portail-messages'],
            ],
        ],
        'rh' => [
            'Pilotage' => [
                ['icon' => '📈', 'label' => 'Tableau de bord',     'url' => '/dashboard',         'id' => 'dashboard'],
                ['icon' => '🔔', 'label' => 'Notifications',       'url' => '/notifications',     'id' => 'notifications'],
            ],
            'Ressources Humaines' => [
                ['icon' => '👥', 'label' => 'Collaborateurs',      'url' => '/rh',                'id' => 'rh'],
                ['icon' => '🏖️', 'label' => 'Congés',              'url' => '/rh/conges',         'id' => 'conges'],
            ],
        ],
    ];

    $menu = $menus[$role] ?? $menus['collaborateur'];

    // 🔒 Filtrage dynamique : masquer "Rentabilité" si l'utilisateur n'a pas la permission
    if (class_exists('DashboardAccess') && !DashboardAccess::can('rentabilite_page', $user)) {
        foreach ($menu as $section => &$items) {
            $items = array_values(array_filter($items, fn($item) => ($item['id'] ?? '') !== 'rentabilite'));
        }
        unset($items);
        // Retirer les sections vides
        $menu = array_filter($menu, fn($items) => !empty($items));
    }

    return $menu;
}
