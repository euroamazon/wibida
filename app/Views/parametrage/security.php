<?php
/**
 * Page sécurité cabinet — politique 2FA et liste users.
 *
 * Variables :
 *   $cabinet : infos cabinet
 *   $policy  : 'optional' | 'admins_only' | 'all_users'
 *   $users   : liste avec statut 2FA
 */

$cabinetName = $cabinet['name'] ?? 'Cabinet';
$counts = ['total' => 0, '2fa_active' => 0, 'mandatory' => 0, 'compliant' => 0];
foreach ($users as $u) {
    $counts['total']++;
    if (!empty($u['two_factor_enabled'])) $counts['2fa_active']++;
}

// Détecter combien sont concernés par la policy
$targetRoles = TwoFactorPolicy::targetRoles($policy);
foreach ($users as $u) {
    if (in_array($u['role_name'], $targetRoles, true)) {
        $counts['mandatory']++;
        if (!empty($u['two_factor_enabled'])) $counts['compliant']++;
    }
}
?>

<style>
.sec-container { max-width: 1100px; margin: 0 auto; }

.sec-header {
    background: linear-gradient(135deg, var(--navy, #155059) 0%, #22808f 100%);
    color: #fff;
    padding: 28px 32px;
    border-radius:14px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 20px;
}
.sec-header .icon { font-size: 3rem; }
.sec-header h1 { margin: 0; font-family: 'Fraunces', serif; font-size: 1.6rem; }
.sec-header .desc { margin-top: 4px; opacity: .85; font-size: .95rem; }

.sec-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.sec-stat {
    background: #fff;
    border: 1px solid #dde6e6;
    border-radius: 10px;
    padding: 18px 20px;
    border-left: 4px solid var(--gold, #e0a82e);
}
.sec-stat .label { font-size: .78rem; color: #7e9094; text-transform: uppercase; letter-spacing: .5px; }
.sec-stat .value { font-size: 1.8rem; color: var(--navy, #155059); font-weight: 700; margin-top: 4px; }
.sec-stat .sub { font-size: .8rem; color: #9aa9ab; margin-top: 2px; }
.sec-stat.compliant { border-left-color: #1f9d6b; }
.sec-stat.compliant .value { color: #1f9d6b; }
.sec-stat.warning { border-left-color: #e0a82e; }
.sec-stat.warning .value { color: #c98a1e; }

.sec-card {
    background: #fff;
    border: 1px solid #dde6e6;
    border-radius: 10px;
    padding: 24px 28px;
    margin-bottom: 20px;
}
.sec-card h2 { margin: 0 0 4px 0; color: var(--navy, #155059); font-size: 1.15rem; }
.sec-card .desc { color: #7e9094; font-size: .9rem; margin-bottom: 18px; }

/* Policy radio cards */
.policy-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 14px;
    margin: 18px 0;
}
.policy-option {
    border: 2px solid #dde6e6;
    border-radius: 10px;
    padding: 18px;
    cursor: pointer;
    transition: all .15s;
    position: relative;
}
.policy-option:hover { border-color: #b6c4c4; background: #f4f7f7; }
.policy-option input[type=radio] { position: absolute; opacity: 0; }
.policy-option.selected {
    border-color: var(--navy, #155059);
    background: #e6f1f9;
}
.policy-option.selected::before {
    content: '✓';
    position: absolute;
    top: 12px; right: 12px;
    width: 24px; height: 24px;
    background: var(--navy, #155059);
    color: #fff; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700;
}
.policy-option .po-icon { font-size: 1.6rem; margin-bottom: 8px; }
.policy-option .po-title { font-weight: 600; color: var(--navy, #155059); margin-bottom: 4px; }
.policy-option .po-desc { font-size: .82rem; color: #7e9094; line-height: 1.5; }
.policy-option .po-affected { font-size: .76rem; color: #e0a82e; margin-top: 8px; font-weight: 500; }

/* Users table */
.users-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 14px;
}
.users-table th {
    background: #f4f7f7;
    padding: 11px 14px;
    text-align: left;
    font-size: .82rem;
    color: #54686b;
    border-bottom: 1px solid #dde6e6;
    text-transform: uppercase;
    letter-spacing: .5px;
}
.users-table td {
    padding: 12px 14px;
    border-bottom: 1px solid #f3f4f6;
    font-size: .92rem;
}
.users-table tr:hover td { background: #f4f7f7; }

.user-cell { display: flex; align-items: center; gap: 10px; }
.user-avatar-mini {
    width: 32px; height: 32px; border-radius: 50%;
    background: var(--gold, #e0a82e); color: var(--navy, #155059);
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .72rem; flex-shrink: 0;
}
.user-name { font-weight: 500; color: #103c42; }
.user-email { font-size: .78rem; color: #7e9094; }

.badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 9px; border-radius:14px; font-size: .75rem; font-weight: 500;
}
.badge.green { background: #e6f6ef; color: #15663f; }
.badge.red { background: #fce9e7; color: #c0392b; }
.badge.orange { background: #fdf3dd; color: #c98a1e; }
.badge.gray { background: #f3f4f6; color: #7e9094; }
.badge.blue { background: #e6f1f9; color: #155059; }

.btn-small {
    padding: 6px 12px; font-size: .82rem; border-radius: 6px;
    border: 1px solid #c4d0d0; background: #fff; color: #54686b;
    cursor: pointer; text-decoration: none; display: inline-block;
}
.btn-small:hover { background: #f3f4f6; }
</style>

<div class="sec-container">

    <div class="sec-header">
        <div class="icon">🛡️</div>
        <div>
            <h1>Sécurité du cabinet</h1>
            <div class="desc"><?= e($cabinetName) ?> — Politique 2FA et gestion des accès sécurisés</div>
        </div>
    </div>

    <!-- Stats -->
    <div class="sec-stats">
        <div class="sec-stat">
            <div class="label">Utilisateurs</div>
            <div class="value"><?= $counts['total'] ?></div>
            <div class="sub">staff du cabinet</div>
        </div>
        <div class="sec-stat <?= $counts['2fa_active'] > 0 ? 'compliant' : 'warning' ?>">
            <div class="label">2FA active</div>
            <div class="value"><?= $counts['2fa_active'] ?> / <?= $counts['total'] ?></div>
            <div class="sub"><?= $counts['total'] > 0 ? round(($counts['2fa_active'] / $counts['total']) * 100) : 0 ?>% des users</div>
        </div>
        <?php if ($policy !== 'optional'): ?>
        <div class="sec-stat <?= $counts['compliant'] === $counts['mandatory'] ? 'compliant' : 'warning' ?>">
            <div class="label">Conformité politique</div>
            <div class="value"><?= $counts['compliant'] ?> / <?= $counts['mandatory'] ?></div>
            <div class="sub"><?= $counts['compliant'] === $counts['mandatory'] ? '✅ tous conformes' : '⚠️ ' . ($counts['mandatory'] - $counts['compliant']) . ' à régulariser' ?></div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Politique -->
    <div class="sec-card">
        <h2>📋 Politique 2FA du cabinet</h2>
        <div class="desc">Définit qui doit obligatoirement activer la double authentification.</div>

        <form method="POST" action="/parametrage/security/policy">
            <?php if (class_exists('Csrf')): ?>
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <?php endif; ?>

            <div class="policy-options">
                <label class="policy-option <?= $policy === 'optional' ? 'selected' : '' ?>" onclick="selectPolicy(this, 'optional')">
                    <input type="radio" name="policy" value="optional" <?= $policy === 'optional' ? 'checked' : '' ?>>
                    <div class="po-icon">🔓</div>
                    <div class="po-title">Optionnelle</div>
                    <div class="po-desc">Chaque utilisateur décide librement d'activer la 2FA depuis son profil. Recommandé pour les petits cabinets.</div>
                    <div class="po-affected">Aucun utilisateur forcé</div>
                </label>

                <label class="policy-option <?= $policy === 'admins_only' ? 'selected' : '' ?>" onclick="selectPolicy(this, 'admins_only')">
                    <input type="radio" name="policy" value="admins_only" <?= $policy === 'admins_only' ? 'checked' : '' ?>>
                    <div class="po-icon">👑</div>
                    <div class="po-title">Admins uniquement</div>
                    <div class="po-desc">Forcée pour les cabinet_admin et experts. Les autres rôles restent libres. Bon équilibre sécurité/simplicité.</div>
                    <div class="po-affected">cabinet_admin · expert</div>
                </label>

                <label class="policy-option <?= $policy === 'all_users' ? 'selected' : '' ?>" onclick="selectPolicy(this, 'all_users')">
                    <input type="radio" name="policy" value="all_users" <?= $policy === 'all_users' ? 'checked' : '' ?>>
                    <div class="po-icon">🏢</div>
                    <div class="po-title">Tous les utilisateurs</div>
                    <div class="po-desc">Forcée pour tout le staff (sauf user-clients). Recommandé pour cabinets soumis à des normes strictes (RGPD, ISO 27001).</div>
                    <div class="po-affected">Tout le staff</div>
                </label>
            </div>

            <button type="submit" class="btn btn-navy" style="margin-top:8px;">💾 Enregistrer la politique</button>
        </form>
    </div>

    <!-- Liste users -->
    <div class="sec-card">
        <h2>👥 Statut 2FA par utilisateur</h2>
        <div class="desc">Vue d'ensemble du staff du cabinet.</div>

        <table class="users-table">
            <thead>
                <tr>
                    <th>Utilisateur</th>
                    <th>Rôle</th>
                    <th>2FA TOTP</th>
                    <th>Email fallback</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u):
                    $initials = strtoupper(substr($u['first_name'], 0, 1) . substr($u['last_name'], 0, 1));
                    $isMandatory = in_array($u['role_name'], $targetRoles, true);
                    $is2faActive = !empty($u['two_factor_enabled']);
                    $isEmailActive = !empty($u['email_2fa_enabled']);
                ?>
                <tr>
                    <td>
                        <div class="user-cell">
                            <div class="user-avatar-mini"><?= e($initials) ?></div>
                            <div>
                                <div class="user-name"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></div>
                                <div class="user-email"><?= e($u['email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge gray"><?= e($u['role_label'] ?? $u['role_name']) ?></span>
                    </td>
                    <td>
                        <?php if ($is2faActive): ?>
                        <span class="badge green">✅ Active</span>
                        <?php else: ?>
                        <span class="badge red">❌ Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($isEmailActive): ?>
                        <span class="badge blue">📧 Activée</span>
                        <?php else: ?>
                        <span class="badge gray">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($isMandatory && !$is2faActive): ?>
                        <span class="badge orange">⚠️ Non conforme</span>
                        <?php elseif ($isMandatory && $is2faActive): ?>
                        <span class="badge green">✅ Conforme</span>
                        <?php elseif (!$isMandatory && $is2faActive): ?>
                        <span class="badge green">✅ Sécurisé</span>
                        <?php else: ?>
                        <span class="badge gray">Optionnel</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<script>
function selectPolicy(el, value) {
    document.querySelectorAll('.policy-option').forEach(o => o.classList.remove('selected'));
    el.classList.add('selected');
    el.querySelector('input[type=radio]').checked = true;
}
</script>
