<div style="padding:25px;max-width:1200px;margin:0 auto;">

    <div class="bc">
        <a href="/portail">🏠</a><span class="sep">/</span>
        <a href="/portail">Mon portail</a><span class="sep">/</span>
        <span class="cur">Messagerie</span>
    </div>

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin:15px 0 25px 0;flex-wrap:wrap;gap:15px;">
        <div>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">💬 Messagerie cabinet</h1>
            <p style="color:var(--text-light);margin:0;font-size:.9rem;">
                🏢 Échangez avec l'équipe de votre cabinet comptable.
            </p>
        </div>
        <a href="/portail/messages/compose" style="padding:10px 18px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:.9rem;">
            ✏️ Nouveau message
        </a>
    </div>

    <!-- Flash -->
    <?php $_flash = getFlash(); ?>
    <?php if ($_flash && $_flash['type'] === 'success'): ?>
    <div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#15663f;"><?= e($_flash['message']) ?></div>
    <?php elseif ($_flash && $_flash['type'] === 'error'): ?>
    <div style="background:#fce9e7;border-left:4px solid var(--danger);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#e0564a;"><?= e($_flash['message']) ?></div>
    <?php endif; ?>

    <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">

        <!-- Onglets -->
        <div style="display:flex;border-bottom:1px solid #eaf0f0;">
            <a href="/portail/messages?filter=active" style="padding:12px 20px;text-decoration:none;color:<?= ($filter ?? 'active') === 'active' ? 'var(--navy)' : 'var(--text-light)' ?>;font-weight:<?= ($filter ?? 'active') === 'active' ? '600' : '400' ?>;border-bottom:3px solid <?= ($filter ?? 'active') === 'active' ? 'var(--gold)' : 'transparent' ?>;font-size:.9rem;">
                📥 Conversations <span style="color:var(--text-light);font-weight:400;">(<?= $totalActive ?>)</span>
            </a>
            <a href="/portail/messages?filter=unread" style="padding:12px 20px;text-decoration:none;color:<?= ($filter ?? '') === 'unread' ? 'var(--navy)' : 'var(--text-light)' ?>;font-weight:<?= ($filter ?? '') === 'unread' ? '600' : '400' ?>;border-bottom:3px solid <?= ($filter ?? '') === 'unread' ? 'var(--gold)' : 'transparent' ?>;font-size:.9rem;">
                🔔 Non lus <?php if ($unreadCount > 0): ?><span style="background:var(--danger);color:#fff;border-radius:10px;padding:1px 7px;font-size:.7rem;margin-left:5px;"><?= $unreadCount ?></span><?php endif; ?>
            </a>
            <a href="/portail/messages?filter=archived" style="padding:12px 20px;text-decoration:none;color:<?= ($filter ?? '') === 'archived' ? 'var(--navy)' : 'var(--text-light)' ?>;font-weight:<?= ($filter ?? '') === 'archived' ? '600' : '400' ?>;border-bottom:3px solid <?= ($filter ?? '') === 'archived' ? 'var(--gold)' : 'transparent' ?>;font-size:.9rem;">
                📦 Archives <span style="color:var(--text-light);font-weight:400;">(<?= $totalArchived ?>)</span>
            </a>
        </div>

        <!-- Recherche -->
        <form method="GET" action="/portail/messages" style="padding:10px 20px;border-bottom:1px solid #eaf0f0;background:#f4f7f7;display:flex;gap:10px;">
            <input type="hidden" name="filter" value="<?= e($filter ?? 'active') ?>">
            <input type="text" name="search" value="<?= e($search ?? '') ?>"
                   placeholder="🔍 Rechercher dans les conversations..."
                   style="flex:1;padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;">
            <button type="submit" style="padding:8px 16px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.85rem;cursor:pointer;">Rechercher</button>
            <?php if (!empty($search)): ?>
            <a href="/portail/messages?filter=<?= e($filter ?? 'active') ?>" style="padding:8px 12px;color:var(--text-light);text-decoration:none;font-size:.85rem;">↺</a>
            <?php endif; ?>
        </form>

        <!-- Liste -->
        <?php if (empty($threads)): ?>
            <div style="padding:50px 20px;text-align:center;color:var(--text-light);">
                <div style="font-size:3rem;margin-bottom:10px;"><?= $filter === 'archived' ? '📦' : '💬' ?></div>
                <h3 style="color:var(--navy);margin-bottom:10px;">
                    <?php if ($filter === 'archived'): ?>
                        Aucune conversation archivée
                    <?php elseif ($filter === 'unread'): ?>
                        Tout est lu ! 🎉
                    <?php else: ?>
                        Aucune conversation
                    <?php endif; ?>
                </h3>
                <?php if ($filter === 'active'): ?>
                <p style="font-size:.88rem;margin-bottom:15px;">Commencez par écrire un message à votre cabinet.</p>
                <a href="/portail/messages/compose" style="display:inline-block;padding:10px 20px;background:var(--gold);color:var(--navy);text-decoration:none;border-radius:6px;font-weight:600;">✏️ Nouveau message</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div>
                <?php foreach ($threads as $t):
                    $isUnread = $t['has_unread'];
                    $lastMsg = $t['last_msg'];
                    $count = $t['count'];
                    $isFromMe = ((int)$lastMsg['sender_id'] === Auth::id());
                    // Nom à afficher : "Cabinet" si ce n'est pas moi, ou le nom du sender du dernier message
                    $displayName = $isFromMe ? 'Votre cabinet' :
                        trim(($lastMsg['sender_first'] ?? '') . ' ' . ($lastMsg['sender_last'] ?? ''));
                    if (empty(trim($displayName))) $displayName = 'Équipe cabinet';
                ?>
                <a href="/portail/messages/show?id=<?= (int)$lastMsg['id'] ?>"
                   style="display:block;padding:15px 20px;border-bottom:1px solid #eaf0f0;text-decoration:none;color:inherit;background:<?= $isUnread ? '#e6f1f9' : '#fff' ?>;transition:background .1s;"
                   onmouseover="this.style.background='#f4f7f7'"
                   onmouseout="this.style.background='<?= $isUnread ? '#e6f1f9' : '#fff' ?>'">

                    <div style="display:flex;align-items:center;gap:12px;">
                        <!-- Avatar Cabinet -->
                        <div style="width:40px;height:40px;background:<?= $isUnread ? 'var(--gold)' : '#dde6e6' ?>;color:<?= $isUnread ? 'var(--navy)' : '#666' ?>;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.95rem;flex-shrink:0;">
                            🏢
                        </div>

                        <!-- Contenu -->
                        <div style="flex:1;min-width:0;">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:3px;">
                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                    <?php if ($isUnread): ?>
                                        <span style="width:8px;height:8px;background:var(--gold);border-radius:50%;display:inline-block;"></span>
                                    <?php endif; ?>
                                    <strong style="color:<?= $isUnread ? 'var(--navy)' : '#555' ?>;font-size:.92rem;font-weight:<?= $isUnread ? '700' : '500' ?>;">
                                        <?= e($displayName) ?>
                                    </strong>
                                    <?php if ($count > 1): ?>
                                        <span style="background:#eaf0f0;color:#555;padding:1px 8px;border-radius:10px;font-size:.68rem;font-weight:500;">
                                            💬 <?= $count ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($t['unread_count'] > 0): ?>
                                        <span style="background:var(--danger);color:#fff;padding:1px 8px;border-radius:10px;font-size:.68rem;font-weight:600;">
                                            <?= $t['unread_count'] ?> non lu<?= $t['unread_count'] > 1 ? 's' : '' ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($t['is_archived']): ?>
                                        <span style="background:#eaf0f0;color:#888;padding:1px 8px;border-radius:10px;font-size:.68rem;">📦 Archivée</span>
                                    <?php endif; ?>
                                </div>
                                <span style="font-size:.72rem;color:var(--text-light);white-space:nowrap;">
                                    <?= formatDateTime($t['latest_at']) ?>
                                </span>
                            </div>
                            <div style="font-size:.88rem;color:var(--navy);font-weight:<?= $isUnread ? '600' : '400' ?>;margin-bottom:3px;">
                                <?= $lastMsg['subject'] ? e($lastMsg['subject']) : '<em style="color:var(--text-light);">(sans sujet)</em>' ?>
                            </div>
                            <div style="font-size:.82rem;color:var(--text-light);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?php
                                if ($isFromMe) echo '<span style="color:#888;">Vous : </span>';
                                $preview = substr(strip_tags($lastMsg['body']), 0, 100);
                                echo e($preview) . (strlen($lastMsg['body']) > 100 ? '...' : '');
                                ?>
                            </div>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Info -->
    <div style="background:#e6f1f9;border-left:4px solid #2d7fb8;border-radius:6px;padding:10px 14px;margin-top:15px;font-size:.8rem;color:#155059;">
        💡 <strong>Astuce :</strong> Vos messages sont reçus par toute l'équipe de votre cabinet.
        Vous pouvez archiver les conversations terminées pour garder votre boîte organisée.
    </div>

</div>
