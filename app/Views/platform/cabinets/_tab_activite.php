<?php
/** Partial : Onglet Activité.
 *  Variables : $cabinet, $sparkline, $activityLogs, $activityFilter, $allUsers */

// Types d'événements connus
$eventTypes = [
    ''         => '— Tous les types —',
    'login'    => '🔐 Connexion',
    'create'   => '🆕 Création',
    'update'   => '✏️ Modification',
    'delete'   => '🗑️ Suppression',
    'export'   => '📤 Export',
    'import'   => '📥 Import',
];

// Map d'icônes pour timeline
$actionIcon = function($action) {
    $action = strtolower((string)$action);
    if (str_contains($action, 'login')) return ['icn' => '🔐', 'cls' => 'login'];
    if (str_contains($action, 'create')) return ['icn' => '🆕', 'cls' => 'create'];
    if (str_contains($action, 'update') || str_contains($action, 'edit')) return ['icn' => '✏️', 'cls' => 'update'];
    if (str_contains($action, 'delete')) return ['icn' => '🗑️', 'cls' => 'delete'];
    if (str_contains($action, 'export')) return ['icn' => '📤', 'cls' => 'login'];
    if (str_contains($action, 'logout')) return ['icn' => '🚪', 'cls' => 'login'];
    return ['icn' => '📌', 'cls' => ''];
};
?>

<!-- Sparkline 30 jours -->
<?php if ($sparkline && !empty($sparkline)):
    $maxBar = max(1, max($sparkline));
?>
<div class="cp3-card" style="margin-bottom:14px;">
    <div class="cp3-card-head">
        <h3>📈 Activité — 30 derniers jours</h3>
        <span style="font-size:.78rem;color:#7e9094;">Total : <strong style="color:#155059;"><?= array_sum($sparkline) ?></strong> événements</span>
    </div>
    <div class="cp3-spark">
        <?php foreach ($sparkline as $day => $count):
            $h = ($count / $maxBar) * 100;
        ?>
        <div class="bar" style="height:<?= max(2, $h) ?>%;" data-tip="<?= e(date('d/m', strtotime($day))) ?> : <?= $count ?> évt"></div>
        <?php endforeach; ?>
    </div>
    <div style="display:flex;justify-content:space-between;margin-top:8px;font-size:.7rem;color:#9aa9ab;">
        <span><?= e(date('d/m', strtotime(array_key_first($sparkline)))) ?></span>
        <span>Aujourd'hui</span>
    </div>
</div>
<?php endif; ?>

<!-- Filtres -->
<form method="GET" class="cp3-filters">
    <input type="hidden" name="id" value="<?= (int)$cabinet['id'] ?>">

    <div class="fg">
        <label>Type</label>
        <select name="act_type">
            <?php foreach ($eventTypes as $tk => $tlabel): ?>
            <option value="<?= e($tk) ?>" <?= $activityFilter['type'] === $tk ? 'selected' : '' ?>><?= e($tlabel) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="fg">
        <label>Utilisateur</label>
        <select name="act_user">
            <option value="0">— Tous —</option>
            <?php foreach ($allUsers as $u):
                $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: $u['email'];
            ?>
            <option value="<?= (int)$u['id'] ?>" <?= (int)$activityFilter['user_id'] === (int)$u['id'] ? 'selected' : '' ?>>
                <?= e($name) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="fg">
        <label>Période</label>
        <select name="act_days">
            <option value="7"   <?= (int)$activityFilter['days'] === 7   ? 'selected' : '' ?>>7 derniers jours</option>
            <option value="30"  <?= (int)$activityFilter['days'] === 30  ? 'selected' : '' ?>>30 derniers jours</option>
            <option value="90"  <?= (int)$activityFilter['days'] === 90  ? 'selected' : '' ?>>90 derniers jours</option>
            <option value="365" <?= (int)$activityFilter['days'] === 365 ? 'selected' : '' ?>>1 an</option>
        </select>
    </div>

    <div class="fg" style="flex:0 0 auto;min-width:auto;">
        <label>&nbsp;</label>
        <button type="submit" class="cp3-btn gold">🔍 Filtrer</button>
    </div>
</form>

<!-- Timeline -->
<div class="cp3-card">
    <div class="cp3-card-head">
        <h3>🕐 Journal d'activité</h3>
        <span style="font-size:.78rem;color:#7e9094;">
            <?= count($activityLogs) ?> événement(s) trouvé(s)
        </span>
    </div>

    <?php if (empty($activityLogs)): ?>
    <div class="cp3-empty">
        <div class="icn">📭</div>
        <div class="ttl">Aucun événement</div>
        <div class="sub">Essaie d'élargir la période ou de retirer les filtres.</div>
    </div>
    <?php else: foreach ($activityLogs as $log):
        $userName = trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?: ($log['email'] ?? '🤖 système');
        $aIcn = $actionIcon($log['action'] ?? '');
    ?>
    <div class="cp3-timeline-row <?= e($aIcn['cls']) ?>">
        <div class="icn"><?= e($aIcn['icn']) ?></div>
        <div class="meta">
            <div class="top">
                <span class="lbl"><?= e((string)$log['action']) ?></span>
                <span class="when"><?= e(formatDateTime($log['created_at'])) ?></span>
            </div>
            <div class="desc">
                Par <strong>👤 <?= e($userName) ?></strong>
                <?php if (!empty($log['entity_type'])): ?>
                · <code><?= e((string)$log['entity_type']) ?>#<?= (int)($log['entity_id'] ?? 0) ?></code>
                <?php endif; ?>
                <?php if (!empty($log['ip_address'])): ?>
                · IP : <?= e((string)$log['ip_address']) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; endif; ?>

    <?php if (count($activityLogs) >= 200): ?>
    <div style="margin-top:14px;font-size:.78rem;color:#9aa9ab;text-align:center;padding:8px;background:#f4f7f7;border-radius:6px;">
        Affichage limité à 200 événements. Affine les filtres pour voir des plages plus anciennes.
    </div>
    <?php endif; ?>
</div>
