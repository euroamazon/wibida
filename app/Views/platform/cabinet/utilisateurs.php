<?php
/**
 * Onglet Utilisateurs — fiche cabinet (super admin).
 *
 * Variables :
 *  $cabinet, $stats, $activeTab
 *  $users : liste des utilisateurs du cabinet (hydratée par le controller)
 *
 * Permet au super-admin de basculer en mode shadow sur n'importe quel
 * utilisateur du cabinet, pas seulement le cabinet_admin.
 */

$cabId = (int)$cabinet['id'];

// Couleurs par rôle
$roleColors = [
    'cabinet_admin' => ['bg' => '#155059', 'fg' => '#fff',     'icon' => '👑'],
    'expert'        => ['bg' => '#7a5bd6', 'fg' => '#fff',     'icon' => '🎓'],
    'senior'        => ['bg' => '#2d7fb8', 'fg' => '#fff',     'icon' => '🎯'],
    'collaborateur' => ['bg' => '#22808f', 'fg' => '#fff',     'icon' => '👤'],
    'accueil'       => ['bg' => '#c98a1e', 'fg' => '#fff',     'icon' => '🏢'],
    'secretaire'    => ['bg' => '#a8447a', 'fg' => '#fff',     'icon' => '📋'],
    'client'        => ['bg' => '#1f9d6b', 'fg' => '#fff',     'icon' => '🌐'],
];

$statusColors = [
    'active'    => ['bg' => '#e6f6ef', 'fg' => '#15663f', 'label' => 'Actif'],
    'inactive'  => ['bg' => '#fce9e7', 'fg' => '#c0392b', 'label' => 'Inactif'],
    'pending'   => ['bg' => '#fdf3dd', 'fg' => '#c98a1e', 'label' => 'En attente'],
    'suspended' => ['bg' => '#fce9e7', 'fg' => '#c0392b', 'label' => 'Suspendu'],
];

// Stats par rôle
$byRole = [];
foreach ($users as $u) {
    $r = (string)($u['role_name'] ?? 'unknown');
    if (!isset($byRole[$r])) $byRole[$r] = 0;
    $byRole[$r]++;
}

// Compteurs pour KPIs
$totalUsers = count($users);
$activeUsers = 0;
$everConnected = 0;
$last7d = 0;
foreach ($users as $u) {
    if (($u['status'] ?? '') === 'active') $activeUsers++;
    if (!empty($u['last_login_at'])) $everConnected++;
    if (!empty($u['last_login_at']) && strtotime((string)$u['last_login_at']) >= strtotime('-7 days')) $last7d++;
}

// Recherche / filtre
$search = trim((string)input('search', ''));
$roleFilter = trim((string)input('role', ''));
?>

<?php include __DIR__ . '/_header.php'; ?>

<style>
.users-kpis {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 12px; margin-bottom: 18px;
}
.users-kpi {
    background: #fff; border-radius: 10px;
    padding: 14px 16px;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
    border-left: 4px solid var(--c, #155059);
}
.users-kpi .lbl { font-size: .72rem; color: #7e9094; text-transform: uppercase; font-weight: 700; letter-spacing: .04em; }
.users-kpi .val { font-size: 1.6rem; font-weight: 700; color: #0b2b2f; line-height: 1.1; margin-top: 2px; }
.users-kpi .sub { font-size: .72rem; color: #9aa9ab; margin-top: 3px; }

.users-toolbar {
    background: #fff; border-radius: 10px; padding: 12px 16px;
    margin-bottom: 14px; display: flex; gap: 10px; flex-wrap: wrap;
    align-items: center;
    box-shadow: 0 1px 3px rgba(0,0,0,.05);
}
.users-toolbar input, .users-toolbar select {
    padding: 7px 12px; border: 1px solid #b6c4c4; border-radius: 6px; font-size: .85rem;
}
.users-toolbar input { min-width: 220px; }

.users-card {
    background: #fff; border-radius:14px;
    padding: 0; overflow: hidden;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
}
.users-table { width: 100%; border-collapse: collapse; }
.users-table th {
    background: #f4f7f7; padding: 11px 14px; text-align: left;
    font-size: .72rem; color: #5a6b6e; text-transform: uppercase;
    font-weight: 700; letter-spacing: .03em;
    border-bottom: 1px solid #dde6e6;
}
.users-table td {
    padding: 12px 14px; border-bottom: 1px solid #eaf0f0; font-size: .88rem;
    vertical-align: middle;
}
.users-table tr:hover td { background: #f4f7f7; }
.users-table tr:last-child td { border-bottom: 0; }

.user-cell { display: flex; align-items: center; gap: 10px; min-width: 0; }
.user-avatar {
    width: 38px; height: 38px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .85rem; flex-shrink: 0;
}
.user-info { min-width: 0; }
.user-info .nm { font-weight: 700; color: #0b2b2f; line-height: 1.2; }
.user-info .em { font-size: .76rem; color: #7e9094; word-break: break-word; }

.role-badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 3px 10px; border-radius:14px;
    font-size: .72rem; font-weight: 700;
}
.status-badge {
    display: inline-block; padding: 3px 10px; border-radius:14px;
    font-size: .7rem; font-weight: 700; letter-spacing: .02em;
}

.btn-shadow {
    display: inline-flex; align-items: center; gap: 5px;
    background: linear-gradient(135deg, #7a5bd6 0%, #5a3a8c 100%);
    color: #fff; border: 0;
    padding: 7px 13px; border-radius: 6px;
    font-size: .8rem; font-weight: 600; cursor: pointer;
    text-decoration: none; transition: all .15s;
    box-shadow: 0 2px 6px rgba(124,58,237,.25);
}
.btn-shadow:hover { transform: translateY(-1px); box-shadow: 0 4px 10px rgba(124,58,237,.4); }
.btn-shadow:disabled,
.btn-shadow.disabled {
    background: #b6c4c4; color: #9aa9ab;
    cursor: not-allowed; box-shadow: none;
    transform: none;
}

.users-empty { padding: 40px 20px; text-align: center; color: #9aa9ab; }
.users-empty .icn { font-size: 2.5rem; opacity: .5; margin-bottom: 8px; }

/* Bandeau d'avertissement */
.shadow-warn {
    background: linear-gradient(135deg, #fdf3dd 0%, #f2c14e 100%);
    border-left: 4px solid #c98a1e;
    padding: 10px 14px; border-radius: 6px;
    margin-bottom: 14px; font-size: .85rem; color: #c98a1e;
    display: flex; gap: 8px; align-items: center;
}
</style>

<div class="shadow-warn">
    <span style="font-size:1.2rem;">🛡️</span>
    <div>
        <strong>Mode Shadow disponible.</strong>
        Tu peux te connecter directement en tant que n'importe quel utilisateur de ce cabinet.
        Tes actions seront <strong>invisibles dans le journal d'activité du cabinet</strong>, mais tracées côté plateforme.
    </div>
</div>

<!-- KPIs -->
<div class="users-kpis">
    <div class="users-kpi" style="--c:#155059;">
        <div class="lbl">👥 Total utilisateurs</div>
        <div class="val"><?= $totalUsers ?></div>
        <div class="sub"><?= $activeUsers ?> actifs · <?= ($totalUsers - $activeUsers) ?> autres</div>
    </div>
    <div class="users-kpi" style="--c:#1f9d6b;">
        <div class="lbl">🔐 Connexions (7j)</div>
        <div class="val"><?= $last7d ?></div>
        <div class="sub">utilisateurs actifs</div>
    </div>
    <div class="users-kpi" style="--c:#9a78e0;">
        <div class="lbl">✅ Déjà connectés</div>
        <div class="val"><?= $everConnected ?></div>
        <div class="sub">sur <?= $totalUsers ?> au total</div>
    </div>
    <div class="users-kpi" style="--c:#e0a82e;">
        <div class="lbl">🎭 Rôles distincts</div>
        <div class="val"><?= count($byRole) ?></div>
        <div class="sub"><?= implode(' · ', array_keys($byRole)) ?: '—' ?></div>
    </div>
</div>

<!-- Toolbar -->
<form method="GET" class="users-toolbar">
    <input type="hidden" name="id" value="<?= $cabId ?>">
    <input type="text" name="search" value="<?= e($search) ?>" placeholder="🔍 Rechercher (nom, email)..." autofocus>
    <select name="role">
        <option value="">— Tous les rôles —</option>
        <?php foreach ($byRole as $rn => $cnt):
            $rcfg = $roleColors[$rn] ?? null;
            $rIcon = $rcfg['icon'] ?? '👤';
        ?>
        <option value="<?= e($rn) ?>" <?= $roleFilter === $rn ? 'selected' : '' ?>>
            <?= $rIcon ?> <?= e(ucfirst(str_replace('_', ' ', $rn))) ?> (<?= $cnt ?>)
        </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-navy" style="padding:7px 14px;">Filtrer</button>
    <?php if ($search || $roleFilter): ?>
    <a href="/platform/cabinets/utilisateurs?id=<?= $cabId ?>" class="btn btn-out" style="padding:7px 14px;">✕ Reset</a>
    <?php endif; ?>
</form>

<!-- Filtrage côté affichage -->
<?php
$displayed = array_filter($users, function($u) use ($search, $roleFilter) {
    if ($search !== '') {
        $haystack = strtolower(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '') . ' ' . ($u['email'] ?? ''));
        if (!str_contains($haystack, strtolower($search))) return false;
    }
    if ($roleFilter !== '') {
        if (($u['role_name'] ?? '') !== $roleFilter) return false;
    }
    return true;
});
?>

<!-- Liste -->
<div class="users-card">
    <?php if (empty($displayed)): ?>
    <div class="users-empty">
        <div class="icn">👥</div>
        <?php if ($search || $roleFilter): ?>
        <div><strong>Aucun résultat</strong> pour ces filtres.</div>
        <?php else: ?>
        <div><strong>Aucun utilisateur</strong> dans ce cabinet.</div>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <table class="users-table">
        <thead>
            <tr>
                <th style="width:36%;">Utilisateur</th>
                <th>Rôle</th>
                <th>Statut</th>
                <th>Dernière connexion</th>
                <th style="text-align:right;">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($displayed as $u):
            $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: ($u['email'] ?? '—');
            $initials = '';
            if (!empty($u['first_name'])) $initials .= mb_strtoupper(mb_substr((string)$u['first_name'], 0, 1));
            if (!empty($u['last_name'])) $initials .= mb_strtoupper(mb_substr((string)$u['last_name'], 0, 1));
            if ($initials === '') $initials = mb_strtoupper(mb_substr((string)($u['email'] ?? '?'), 0, 1));

            $roleName = (string)($u['role_name'] ?? '');
            $rcfg = $roleColors[$roleName] ?? ['bg' => '#7e9094', 'fg' => '#fff', 'icon' => '👤'];
            $roleLabel = (string)($u['role_label'] ?? ucfirst(str_replace('_', ' ', $roleName)));

            $statusName = (string)($u['status'] ?? 'active');
            $scfg = $statusColors[$statusName] ?? ['bg' => '#eaf0f0', 'fg' => '#5a6b6e', 'label' => ucfirst($statusName)];

            $isActive = $statusName === 'active';
            $hasNoRole = empty($u['role_id']);
            $canImpersonate = $isActive && !$hasNoRole;
        ?>
        <tr>
            <td>
                <div class="user-cell">
                    <div class="user-avatar" style="background:<?= e($rcfg['bg']) ?>;color:<?= e($rcfg['fg']) ?>;"><?= e($initials) ?></div>
                    <div class="user-info">
                        <div class="nm"><?= e($name) ?></div>
                        <div class="em"><?= e((string)($u['email'] ?? '—')) ?></div>
                    </div>
                </div>
            </td>
            <td>
                <span class="role-badge" style="background:<?= e($rcfg['bg']) ?>;color:<?= e($rcfg['fg']) ?>;">
                    <?= e($rcfg['icon']) ?> <?= e($roleLabel) ?>
                </span>
            </td>
            <td>
                <span class="status-badge" style="background:<?= e($scfg['bg']) ?>;color:<?= e($scfg['fg']) ?>;">
                    <?= e($scfg['label']) ?>
                </span>
            </td>
            <td>
                <?php if (!empty($u['last_login_at'])): ?>
                <span style="color:#5a6b6e;"><?= e(formatDateTime($u['last_login_at'])) ?></span>
                <?php else: ?>
                <span style="color:#b6c4c4;font-style:italic;">Jamais</span>
                <?php endif; ?>
            </td>
            <td style="text-align:right;">
                <?php if ($canImpersonate): ?>
                <a href="/platform/cabinets/access-as?cabinet_id=<?= $cabId ?>&user_id=<?= (int)$u['id'] ?>"
                   class="btn-shadow"
                   onclick="return confirm('Se connecter en mode shadow comme :\n\n<?= e(addslashes($name)) ?> (<?= e($roleLabel) ?>)\n\nTes actions seront invisibles dans le journal de ce cabinet.\n\nContinuer ?');">
                   🛡️ Se connecter
                </a>
                <?php else: ?>
                <button class="btn-shadow disabled" disabled
                        title="<?= $hasNoRole ? 'Aucun rôle attribué' : 'Compte inactif' ?>">
                    🚫 Indisponible
                </button>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php if (count($displayed) > 0 && count($displayed) !== $totalUsers): ?>
<div style="margin-top:10px;font-size:.78rem;color:#9aa9ab;text-align:center;">
    <?= count($displayed) ?> utilisateur(s) affiché(s) sur <?= $totalUsers ?> total.
</div>
<?php endif; ?>
