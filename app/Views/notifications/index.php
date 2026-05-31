<!-- Notifications -->
<div class="flex-between mb-20">
    <div>
        <span style="color:#888"><?= $unreadCount ?> notification<?= $unreadCount > 1 ? 's' : '' ?> non lue<?= $unreadCount > 1 ? 's' : '' ?></span>
    </div>
    <div class="btn-group">
        <?php if ($unreadCount > 0): ?>
        <form method="POST" action="/notifications/read-all" style="display:inline">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <button class="btn btn-sm btn-out">&#9989; Tout marquer comme lu</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Filtres + recherche -->
<form method="GET" action="/notifications" style="display:flex;gap:8px;align-items:center;margin-bottom:18px;flex-wrap:wrap;">
    <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="🔍 Rechercher dans les notifications..." style="padding:7px 11px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;min-width:240px;">
    <select name="filter" style="padding:7px 11px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
        <option value="all" <?= ($filter ?? 'all') === 'all' ? 'selected' : '' ?>>Toutes</option>
        <option value="unread" <?= ($filter ?? '') === 'unread' ? 'selected' : '' ?>>Non lues uniquement</option>
        <option value="read" <?= ($filter ?? '') === 'read' ? 'selected' : '' ?>>Lues uniquement</option>
    </select>
    <button type="submit" class="btn btn-sm btn-navy">Filtrer</button>
    <?php if (!empty($search) || (($filter ?? 'all') !== 'all')): ?>
    <a href="/notifications" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
    <?php endif; ?>
</form>

<div class="card">
    <?php if (empty($notifications)): ?>
    <div class="empty-state"><div class="icon">&#128276;</div><p>Aucune notification</p></div>
    <?php else: ?>
    <div class="notification-list">
        <?php foreach ($notifications as $notif): ?>
        <?php $isUnread = empty($notif['is_read']); ?>
        <div class="notification-item" style="display:flex;align-items:flex-start;gap:15px;padding:15px 20px;border-bottom:1px solid #eee;<?= $isUnread ? 'background:#e6f1f9;' : '' ?>">
            <div style="flex-shrink:0;margin-top:3px">
                <?php
                $typeIcons = [
                    'signature' => '&#9997;',
                    'mission' => '&#128203;',
                    'tache' => '&#9745;',
                    'document' => '&#128196;',
                    'message' => '&#128172;',
                    'system' => '&#9881;',
                ];
                $icon = $typeIcons[$notif['type'] ?? ''] ?? '&#128276;';
                ?>
                <span style="font-size:1.4em"><?= $icon ?></span>
            </div>
            <div style="flex:1;min-width:0">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
                    <strong style="<?= $isUnread ? 'color:#0b2b2f' : 'color:#555' ?>"><?= e($notif['title'] ?? 'Notification') ?></strong>
                    <?php if ($isUnread): ?>
                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#3498db"></span>
                    <?php endif; ?>
                </div>
                <p style="margin:0 0 6px 0;color:#666;font-size:0.9em"><?= e($notif['message'] ?? '') ?></p>
                <div style="display:flex;align-items:center;gap:15px">
                    <small style="color:#999"><?= formatDateTime($notif['created_at'] ?? '') ?></small>
                    <?php if (!empty($notif['link'])): ?>
                    <a href="<?= e($notif['link']) ?>" class="btn btn-sm btn-out" style="font-size:0.75em">Voir</a>
                    <?php endif; ?>
                    <?php if ($isUnread): ?>
                    <form method="POST" action="/notifications/read" style="display:inline">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="id" value="<?= $notif['id'] ?>">
                        <button class="btn btn-sm btn-out" style="font-size:0.75em">Marquer comme lu</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?= $pagination->render('/notifications') ?>
    <?php endif; ?>
</div>
