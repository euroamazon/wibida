<?php
/** Partial : Onglet Historique des changements.
 *  Variables : $auditFilter, $auditRows, $plans */

// Map événement → icône + couleur
$eventMeta = [
    'created'      => ['icon' => '🆕', 'lbl' => 'Création'],
    'updated'      => ['icon' => '✏️', 'lbl' => 'Modification'],
    'duplicated'   => ['icon' => '📋', 'lbl' => 'Duplication'],
    'activated'    => ['icon' => '▶️', 'lbl' => 'Activation'],
    'deactivated'  => ['icon' => '⏸️', 'lbl' => 'Désactivation'],
    'deleted'      => ['icon' => '🗑️', 'lbl' => 'Suppression'],
    'reordered'    => ['icon' => '🔃', 'lbl' => 'Réorganisation'],
];
?>

<form method="GET" class="pp-history-filters">
    <input type="hidden" name="tab" value="history">

    <div class="fg">
        <label>Plan</label>
        <select name="audit_plan_id">
            <option value="0">— Tous les plans —</option>
            <?php foreach ($plans as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= (int)$auditFilter['plan_id'] === (int)$p['id'] ? 'selected' : '' ?>>
                <?= e($p['name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="fg">
        <label>Type d'événement</label>
        <select name="audit_event">
            <option value="">— Tous les types —</option>
            <?php foreach ($eventMeta as $key => $meta): ?>
            <option value="<?= e($key) ?>" <?= $auditFilter['event_type'] === $key ? 'selected' : '' ?>>
                <?= e($meta['icon']) ?> <?= e($meta['lbl']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="fg">
        <label>Période</label>
        <select name="audit_days">
            <option value="7"   <?= (int)$auditFilter['days'] === 7   ? 'selected' : '' ?>>7 derniers jours</option>
            <option value="30"  <?= (int)$auditFilter['days'] === 30  ? 'selected' : '' ?>>30 derniers jours</option>
            <option value="90"  <?= (int)$auditFilter['days'] === 90  ? 'selected' : '' ?>>90 derniers jours</option>
            <option value="365" <?= (int)$auditFilter['days'] === 365 ? 'selected' : '' ?>>1 an</option>
        </select>
    </div>

    <div class="fg" style="flex:0 0 auto;">
        <label>&nbsp;</label>
        <button type="submit" class="btn btn-navy" style="padding:6px 14px;">🔍 Filtrer</button>
    </div>
</form>

<div class="pp-timeline">
    <?php if (empty($auditRows)): ?>
    <div style="padding:40px 0;text-align:center;color:#9aa9ab;">
        <div style="font-size:2.5rem;opacity:.5;margin-bottom:8px;">📭</div>
        <div>Aucun événement sur la période sélectionnée.</div>
        <div style="font-size:.78rem;margin-top:4px;">Essaie d'élargir la période ou de retirer les filtres.</div>
    </div>
    <?php else:
        $totalRows = count($auditRows);
        echo '<div style="font-size:.85rem;color:#7e9094;margin-bottom:14px;">';
        echo $totalRows . ' événement' . ($totalRows > 1 ? 's' : '') . ' trouvé' . ($totalRows > 1 ? 's' : '') . '.';
        echo '</div>';

        foreach ($auditRows as $a):
            $event = (string)$a['event_type'];
            $meta = $eventMeta[$event] ?? ['icon' => '📌', 'lbl' => ucfirst(str_replace('_',' ', $event))];
            $userName = trim((string)($a['user_name'] ?? ''));
            $by = $userName !== '' ? $userName : ((string)($a['user_email'] ?? '') ?: '🤖 automatique');
    ?>
    <div class="pp-timeline-row <?= e($event) ?>">
        <div class="icn"><?= e($meta['icon']) ?></div>
        <div class="meta">
            <div class="top">
                <span class="lbl">
                    <?= e($meta['lbl']) ?>
                    <?php if (!empty($a['plan_name'])): ?>
                    — <a href="?tab=history&audit_plan_id=<?= (int)$a['plan_id'] ?>&audit_days=<?= (int)$auditFilter['days'] ?>"
                          style="color:#155059;text-decoration:none;">
                        <?= e((string)$a['plan_name']) ?>
                    </a>
                    <?php endif; ?>
                </span>
                <span class="when"><?= e(formatDateTime($a['created_at'])) ?></span>
            </div>
            <div class="desc">
                <?php if (!empty($a['field_changed'])): ?>
                Champ <code><?= e((string)$a['field_changed']) ?></code> :
                <?php
                    $old = (string)($a['old_value'] ?? '');
                    $new = (string)($a['new_value'] ?? '');
                ?>
                <?php if ($old !== ''): ?><span class="diff-old"><?= e(mb_substr($old, 0, 60)) ?></span><?php endif; ?>
                <?php if ($old !== '' && $new !== ''): ?> → <?php endif; ?>
                <?php if ($new !== ''): ?><span class="diff-new"><?= e(mb_substr($new, 0, 60)) ?></span><?php endif; ?>
                <?php elseif (!empty($a['notes'])): ?>
                <?= e((string)$a['notes']) ?>
                <?php elseif (!empty($a['new_value'])): ?>
                <code><?= e(mb_substr((string)$a['new_value'], 0, 60)) ?></code>
                <?php endif; ?>
                <span style="color:#9aa9ab;margin-left:8px;">— par 👤 <?= e($by) ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>

<?php if (count($auditRows) >= 200): ?>
<div style="margin-top:10px;font-size:.78rem;color:#9aa9ab;text-align:center;">
    Affichage limité à 200 événements. Affine les filtres pour voir des plages plus anciennes.
</div>
<?php endif; ?>
