<?php
/** Partial : Onglet Notifications.
 *  Variables : $cabinet, $notifications */

$typeIcons = [
    'info'    => ['icn' => 'ℹ️', 'cls' => 'login'],
    'success' => ['icn' => '✅', 'cls' => 'create'],
    'warning' => ['icn' => '⚠️', 'cls' => 'update'],
    'error'   => ['icn' => '🚨', 'cls' => 'delete'],
];

// Stats rapides
$total = count($notifications);
$unread = 0;
$byType = ['info' => 0, 'success' => 0, 'warning' => 0, 'error' => 0];
foreach ($notifications as $n) {
    if (empty($n['is_read'])) $unread++;
    $type = (string)($n['type'] ?? 'info');
    if (isset($byType[$type])) $byType[$type]++;
}
?>

<!-- KPIs notif -->
<div class="cp3-grid-3" style="margin-bottom:14px;">
    <div class="cp3-kpi" style="--c:#155059;">
        <span class="kpi-icn">🔔</span>
        <div class="kpi-lbl">Total</div>
        <div class="kpi-val"><?= $total ?></div>
        <div class="kpi-sub">notifications</div>
    </div>
    <div class="cp3-kpi" style="--c:<?= $unread > 0 ? '#e0564a' : '#1f9d6b' ?>;">
        <span class="kpi-icn"><?= $unread > 0 ? '◯' : '✓' ?></span>
        <div class="kpi-lbl">Non lues</div>
        <div class="kpi-val"><?= $unread ?></div>
        <div class="kpi-sub"><?= $total > 0 ? round($unread * 100 / $total) : 0 ?>% du total</div>
    </div>
    <div class="cp3-kpi" style="--c:#e0a82e;">
        <span class="kpi-icn">⚠️</span>
        <div class="kpi-lbl">Avertissements</div>
        <div class="kpi-val"><?= $byType['warning'] + $byType['error'] ?></div>
        <div class="kpi-sub"><?= $byType['warning'] ?> warning · <?= $byType['error'] ?> error</div>
    </div>
</div>

<div class="cp3-card">
    <div class="cp3-card-head">
        <h3>🔔 Notifications envoyées <span class="sub">— 50 plus récentes</span></h3>
    </div>

    <?php if (empty($notifications)): ?>
    <div class="cp3-empty">
        <div class="icn">🔔</div>
        <div class="ttl">Aucune notification</div>
        <div class="sub">Aucune notification n'a été envoyée à ce cabinet.</div>
    </div>
    <?php else: foreach ($notifications as $n):
        $type = (string)($n['type'] ?? 'info');
        $tm = $typeIcons[$type] ?? $typeIcons['info'];
        $unreadStyle = empty($n['is_read']) ? 'background:#fdf3dd;' : '';
    ?>
    <div class="cp3-timeline-row <?= e($tm['cls']) ?>" style="<?= e($unreadStyle) ?>">
        <div class="icn"><?= e($tm['icn']) ?></div>
        <div class="meta">
            <div class="top">
                <span class="lbl">
                    <?= e((string)($n['title'] ?? 'Notification')) ?>
                    <?php if (empty($n['is_read'])): ?>
                    <span style="display:inline-block;width:7px;height:7px;background:#e0564a;border-radius:50%;margin-left:4px;vertical-align:middle;"></span>
                    <?php endif; ?>
                </span>
                <span class="when"><?= e(formatDateTime($n['created_at'])) ?></span>
            </div>
            <?php if (!empty($n['message'])): ?>
            <div class="desc"><?= e((string)$n['message']) ?></div>
            <?php endif; ?>
            <div class="desc" style="margin-top:4px;color:#9aa9ab;font-size:.75rem;">
                Pour : <?= e(trim((string)($n['user_name'] ?? '')) ?: (string)($n['user_email'] ?? '')) ?: '<em>Tous</em>' ?>
                · État : <?= empty($n['is_read']) ? '◯ Non lue' : '✓ Lue' ?>
                <?php if (!empty($n['link'])): ?>
                · <a href="<?= e((string)$n['link']) ?>" style="color:#155059;">Lien ↗</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>
