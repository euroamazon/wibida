<!-- Roles & permissions list -->
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/parametrage/settings">Paramétrage</a><span class="sep">/</span>
    <span class="cur">Rôles & Permissions</span>
</div>

<!-- Header -->
<div style="background:linear-gradient(135deg,#155059 0%,#22808f 100%); color:#fff; padding:20px 26px; border-radius:14px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
    <div>
        <h1 style="margin:0 0 4px 0; font-size:1.4rem;">🔐 Rôles & Permissions</h1>
        <p style="margin:0; opacity:.85; font-size:.88rem;"><?= count($roles) ?> rôles · <?= count($perms) ?> permissions disponibles</p>
    </div>
    <div style="display:flex; gap:8px;">
        <a href="/parametrage/audit" style="background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.3); color:#fff; padding:7px 14px; border-radius:6px; text-decoration:none; font-size:.85rem;">📋 Journal d'audit</a>
        <button class="btn btn-gold" data-modal="m-new-role" style="font-size:.85rem;">+ Nouveau rôle</button>
    </div>
</div>

<!-- Liste des rôles -->
<div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
    <h2 style="margin:0 0 16px 0; color:#155059; font-size:1.1rem;">Rôles définis</h2>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px,1fr)); gap:14px;">
        <?php foreach ($roles as $role):
            $rolePerms = $matrix[(int)$role['id']] ?? [];
            $permCount = count($rolePerms);
            $userCount = $userCounts[(int)$role['id']] ?? 0;
            $isSystem = (int)$role['is_system'] === 1;
        ?>
        <div style="border:1px solid #dde6e6; border-radius:10px; padding:16px; background:#f4f7f7;">
            <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:10px;">
                <div>
                    <h3 style="margin:0; color:#103c42; font-size:1rem;"><?= $h($role['label']) ?></h3>
                    <code style="font-size:.72rem; color:#7e9094;"><?= $h($role['name']) ?></code>
                </div>
                <?php if ($isSystem): ?>
                    <span style="background:#e6f1f9; color:#155059; padding:2px 8px; border-radius:10px; font-size:.7rem; font-weight:600;">🔒 Système</span>
                <?php else: ?>
                    <span style="background:#fdf3dd; color:#c98a1e; padding:2px 8px; border-radius:10px; font-size:.7rem; font-weight:600;">✏️ Custom</span>
                <?php endif; ?>
            </div>

            <?php if (!empty($role['description'])): ?>
                <p style="font-size:.82rem; color:#7e9094; margin:0 0 12px 0;"><?= $h($role['description']) ?></p>
            <?php endif; ?>

            <!-- Stats -->
            <div style="display:flex; gap:8px; margin-bottom:14px;">
                <div style="flex:1; background:#e6f1f9; padding:8px 10px; border-radius:6px; text-align:center;">
                    <div style="font-size:1.2rem; font-weight:700; color:#155059;"><?= $permCount ?></div>
                    <div style="font-size:.7rem; color:#7e9094;">permissions</div>
                </div>
                <div style="flex:1; background:#e6f6ef; padding:8px 10px; border-radius:6px; text-align:center;">
                    <div style="font-size:1.2rem; font-weight:700; color:#1f9d6b;"><?= $userCount ?></div>
                    <div style="font-size:.7rem; color:#7e9094;">utilisateurs</div>
                </div>
            </div>

            <!-- Actions -->
            <div style="display:flex; gap:6px;">
                <a href="/parametrage/roles/edit?id=<?= (int)$role['id'] ?>" class="btn btn-out" style="flex:1; font-size:.82rem; text-align:center; text-decoration:none; padding:6px 12px;">⚙️ Permissions</a>
                <?php if (!$isSystem): ?>
                <form method="POST" action="/parametrage/roles/delete" onsubmit="return confirm('Supprimer ce rôle ?');" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= (int)$role['id'] ?>">
                    <button type="submit" class="btn btn-out" style="font-size:.82rem; padding:6px 10px; color:#e0564a;">🗑️</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Matrice compacte (vue d'ensemble) -->
<div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06); margin-top:18px;">
    <h2 style="margin:0 0 14px 0; color:#155059; font-size:1.05rem;">📋 Matrice résumée</h2>
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:.82rem;">
            <thead>
                <tr style="background:#f4f7f7; border-bottom:2px solid #dde6e6;">
                    <th style="padding:8px 12px; text-align:left; color:#54686b; position:sticky; left:0; background:#f4f7f7;">Module</th>
                    <?php foreach ($roles as $role): ?>
                        <th style="padding:8px 6px; text-align:center; color:#54686b; white-space:nowrap; min-width:90px;"><?= $h($role['label']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($permsByModule as $module => $modulePerms):
                    $moduleLabel = ucfirst($module);
                ?>
                <tr style="border-bottom:1px solid #f3f4f6;">
                    <td style="padding:8px 12px; font-weight:600; color:#155059; position:sticky; left:0; background:#fff;"><?= $h($moduleLabel) ?> <span style="color:#9aa9ab; font-weight:400; font-size:.72rem;">(<?= count($modulePerms) ?>)</span></td>
                    <?php foreach ($roles as $role):
                        $roleId = (int)$role['id'];
                        $modulePermIds = array_column($modulePerms, 'id');
                        $granted = 0;
                        foreach ($modulePermIds as $pid) {
                            if (isset($matrix[$roleId][(int)$pid])) $granted++;
                        }
                        $total = count($modulePermIds);
                        $pct = $total > 0 ? ($granted / $total) * 100 : 0;
                        $color = $pct === 100 ? '#1f9d6b' : ($pct >= 50 ? '#e0a82e' : ($pct > 0 ? '#2d7fb8' : '#dde6e6'));
                    ?>
                    <td style="padding:8px 6px; text-align:center;">
                        <span style="background:<?= $color ?>; color:#fff; padding:3px 8px; border-radius:10px; font-size:.7rem; font-weight:600; min-width:48px; display:inline-block;">
                            <?= $granted ?>/<?= $total ?>
                        </span>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal nouveau rôle -->
<div class="moverlay" id="m-new-role">
    <div class="modal">
        <div class="mh">
            <h3>+ Nouveau rôle personnalisé</h3>
            <button class="close" data-close-modal type="button">&times;</button>
        </div>
        <form method="POST" action="/parametrage/roles/store">
            <div class="mb">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <div class="fg">
                    <label>Nom technique * (snake_case)</label>
                    <input type="text" name="name" required placeholder="ex: superviseur" pattern="[a-z0-9_]+">
                    <small style="color:#7e9094;">Identifiant unique, en minuscules avec _</small>
                </div>
                <div class="fg">
                    <label>Libellé affiché *</label>
                    <input type="text" name="label" required placeholder="ex: Superviseur des comptes">
                </div>
                <div class="fg">
                    <label>Description</label>
                    <textarea name="description" rows="3"></textarea>
                </div>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">Créer</button>
            </div>
        </form>
    </div>
</div>
