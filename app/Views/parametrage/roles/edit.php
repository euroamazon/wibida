<!-- Edit role permissions -->
<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$isSystem = (int)$role['is_system'] === 1;
?>

<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/parametrage/roles">Rôles</a><span class="sep">/</span>
    <span class="cur"><?= $h($role['label']) ?></span>
</div>

<!-- Header -->
<div style="background:linear-gradient(135deg,#155059 0%,#22808f 100%); color:#fff; padding:20px 26px; border-radius:14px; margin-bottom:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
        <div>
            <h1 style="margin:0 0 4px 0; font-size:1.4rem;">⚙️ Permissions : <?= $h($role['label']) ?></h1>
            <p style="margin:0; opacity:.85; font-size:.88rem;">
                <code style="background:rgba(255,255,255,.15); padding:2px 8px; border-radius:6px;"><?= $h($role['name']) ?></code>
                <?php if ($isSystem): ?>
                    <span style="background:#f2c14e; color:#103c42; padding:2px 8px; border-radius:10px; font-size:.7rem; font-weight:600; margin-left:8px;">🔒 Rôle système</span>
                <?php endif; ?>
            </p>
            <?php if (!empty($role['description'])): ?>
                <p style="margin:6px 0 0 0; opacity:.8; font-size:.85rem;"><?= $h($role['description']) ?></p>
            <?php endif; ?>
        </div>
        <a href="/parametrage/roles" style="background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.3); color:#fff; padding:7px 14px; border-radius:6px; text-decoration:none; font-size:.85rem;">← Retour</a>
    </div>
</div>

<form method="POST" action="/parametrage/roles/save-permissions">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
    <input type="hidden" name="role_id" value="<?= (int)$role['id'] ?>">

    <!-- Controls -->
    <div style="background:#fff; padding:12px 18px; border-radius:10px; margin-bottom:16px; display:flex; gap:10px; align-items:center; flex-wrap:wrap; box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <span style="font-weight:600; color:#155059;"><?= count($rolePerms) ?> / <?= count($perms) ?> permissions actives</span>
        <div style="flex:1;"></div>
        <button type="button" onclick="checkAll(true)" class="btn btn-out btn-sm">✓ Tout cocher</button>
        <button type="button" onclick="checkAll(false)" class="btn btn-out btn-sm">✕ Tout décocher</button>
    </div>

    <!-- Matrice par module -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px,1fr)); gap:14px;">
        <?php foreach ($permsByModule as $module => $modulePerms):
            $moduleLabel = ucfirst($module);
            $modulePermIds = array_column($modulePerms, 'id');
            $granted = 0;
            foreach ($modulePermIds as $pid) {
                if (isset($rolePermsSet[(int)$pid])) $granted++;
            }
            $total = count($modulePermIds);
            $pct = $total > 0 ? ($granted / $total) * 100 : 0;
            $color = $pct === 100 ? '#1f9d6b' : ($pct >= 50 ? '#e0a82e' : ($pct > 0 ? '#2d7fb8' : '#9aa9ab'));
        ?>
        <div style="background:#fff; border-radius:10px; padding:16px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-top:3px solid <?= $color ?>;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #dde6e6;">
                <h3 style="margin:0; color:#155059; font-size:.95rem; text-transform:capitalize;">📦 <?= $h($moduleLabel) ?></h3>
                <span class="module-count" data-module="<?= $h($module) ?>" style="background:<?= $color ?>20; color:<?= $color ?>; padding:3px 10px; border-radius:10px; font-size:.75rem; font-weight:600;">
                    <span class="checked"><?= $granted ?></span>/<?= $total ?>
                </span>
            </div>
            <div>
                <label style="display:flex; align-items:center; cursor:pointer; margin-bottom:8px; font-size:.82rem; color:#7e9094;">
                    <input type="checkbox" onclick="toggleModule(this, '<?= $h($module) ?>')" style="margin-right:8px;" <?= $granted === $total ? 'checked' : '' ?>>
                    Tout sélectionner
                </label>
                <?php foreach ($modulePerms as $p): ?>
                <label style="display:flex; align-items:center; cursor:pointer; padding:6px 0; font-size:.85rem;">
                    <input type="checkbox" name="permissions[]" value="<?= (int)$p['id'] ?>"
                           data-module="<?= $h($module) ?>"
                           class="perm-cb"
                           <?= isset($rolePermsSet[(int)$p['id']]) ? 'checked' : '' ?>
                           style="margin-right:10px;">
                    <span style="color:#103c42;"><?= $h($p['label']) ?></span>
                    <code style="margin-left:auto; color:#9aa9ab; font-size:.7rem; padding-left:10px;"><?= $h($p['action']) ?></code>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Submit -->
    <div style="position:sticky; bottom:0; background:#fff; padding:14px 18px; margin-top:18px; border-radius:10px; box-shadow:0 -2px 10px rgba(0,0,0,.08); display:flex; gap:10px; justify-content:flex-end; align-items:center;">
        <span style="margin-right:auto; color:#7e9094; font-size:.85rem;">⚠️ Les modifications affectent tous les utilisateurs avec ce rôle</span>
        <a href="/parametrage/roles" class="btn btn-out">Annuler</a>
        <button type="submit" class="btn btn-navy">💾 Enregistrer les permissions</button>
    </div>
</form>

<script>
function checkAll(check) {
    document.querySelectorAll('.perm-cb').forEach(function(cb) {
        cb.checked = check;
    });
    updateAllCounts();
}

function toggleModule(checkbox, module) {
    var check = checkbox.checked;
    document.querySelectorAll('.perm-cb[data-module="' + module + '"]').forEach(function(cb) {
        cb.checked = check;
    });
    updateModuleCount(module);
}

function updateModuleCount(module) {
    var checked = document.querySelectorAll('.perm-cb[data-module="' + module + '"]:checked').length;
    var el = document.querySelector('.module-count[data-module="' + module + '"] .checked');
    if (el) el.textContent = checked;
}

function updateAllCounts() {
    document.querySelectorAll('.module-count').forEach(function(el) {
        updateModuleCount(el.dataset.module);
    });
}

// Update counts on individual checkbox click
document.querySelectorAll('.perm-cb').forEach(function(cb) {
    cb.addEventListener('change', function() {
        updateModuleCount(this.dataset.module);
    });
});
</script>
