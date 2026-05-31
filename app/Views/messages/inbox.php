<div style="padding:25px;max-width:1200px;margin:0 auto;">

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:25px;flex-wrap:wrap;gap:15px;">
        <div>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">💬 Messagerie</h1>
            <p style="color:var(--text-light);margin:0;font-size:.9rem;">
                Conversations organisées par client — style Gmail.
            </p>
        </div>
        <a href="/messages/compose" style="padding:10px 18px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:.9rem;">
            ✏️ Nouveau message
        </a>
    </div>

    <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">

        <!-- Onglets -->
        <div style="display:flex;border-bottom:1px solid #eaf0f0;">
            <a href="/messages?filter=all<?= $filterClientId ? '&client_id=' . $filterClientId : '' ?>" style="padding:12px 20px;text-decoration:none;color:<?= ($filter ?? 'all') === 'all' ? 'var(--navy)' : 'var(--text-light)' ?>;font-weight:<?= ($filter ?? 'all') === 'all' ? '600' : '400' ?>;border-bottom:3px solid <?= ($filter ?? 'all') === 'all' ? 'var(--gold)' : 'transparent' ?>;font-size:.9rem;">
                📥 Conversations
            </a>
            <a href="/messages?filter=unread<?= $filterClientId ? '&client_id=' . $filterClientId : '' ?>" style="padding:12px 20px;text-decoration:none;color:<?= ($filter ?? '') === 'unread' ? 'var(--navy)' : 'var(--text-light)' ?>;font-weight:<?= ($filter ?? '') === 'unread' ? '600' : '400' ?>;border-bottom:3px solid <?= ($filter ?? '') === 'unread' ? 'var(--gold)' : 'transparent' ?>;font-size:.9rem;">
                🔔 Non lus <?php if ($unreadCount > 0): ?><span style="background:var(--danger);color:#fff;border-radius:10px;padding:1px 7px;font-size:.7rem;margin-left:5px;"><?= $unreadCount ?></span><?php endif; ?>
            </a>
            <a href="/messages?filter=sent<?= $filterClientId ? '&client_id=' . $filterClientId : '' ?>" style="padding:12px 20px;text-decoration:none;color:<?= ($filter ?? '') === 'sent' ? 'var(--navy)' : 'var(--text-light)' ?>;font-weight:<?= ($filter ?? '') === 'sent' ? '600' : '400' ?>;border-bottom:3px solid <?= ($filter ?? '') === 'sent' ? 'var(--gold)' : 'transparent' ?>;font-size:.9rem;">
                📤 Envoyés <span style="color:var(--text-light);font-weight:400;">(<?= $totalSent ?>)</span>
            </a>
        </div>

        <!-- Filtres : recherche + client -->
        <form method="GET" action="/messages" style="padding:10px 20px;border-bottom:1px solid #eaf0f0;background:#f4f7f7;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <input type="hidden" name="filter" value="<?= e($filter ?? 'all') ?>">

            <!-- Sélecteur client -->
            <?php if (!empty($clientsWithConvos)): ?>
            <select name="client_id" onchange="this.form.submit()" style="padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;background:#fff;">
                <option value="">🏢 Tous les clients</option>
                <?php foreach ($clientsWithConvos as $cid => $cname): ?>
                <option value="<?= $cid ?>" <?= $filterClientId == $cid ? 'selected' : '' ?>>
                    🏢 <?= e($cname) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <input type="text" name="search" value="<?= e($search ?? '') ?>"
                   placeholder="🔍 Rechercher..."
                   style="flex:1;min-width:200px;padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
            <button type="submit" style="padding:8px 16px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.85rem;cursor:pointer;">Rechercher</button>

            <?php if (!empty($search) || $filterClientId): ?>
            <a href="/messages?filter=<?= e($filter ?? 'all') ?>" style="padding:8px 12px;color:var(--text-light);text-decoration:none;font-size:.82rem;">↺ Tout effacer</a>
            <?php endif; ?>
        </form>

        <!-- Liste des conversations groupées -->
        <?php if (empty($threads)): ?>
            <div style="padding:50px 20px;text-align:center;color:var(--text-light);">
                <div style="font-size:3rem;margin-bottom:10px;">📭</div>
                <h3 style="color:var(--navy);margin-bottom:10px;">
                    <?php if (($filter ?? '') === 'sent'): ?>
                        Aucun message envoyé
                    <?php elseif (($filter ?? '') === 'unread'): ?>
                        Tout est lu ! 🎉
                    <?php elseif ($filterClientId): ?>
                        Aucune conversation avec ce client
                    <?php else: ?>
                        Boîte vide
                    <?php endif; ?>
                </h3>
            </div>
        <?php else: ?>
            <div>
                <?php foreach ($threadsByClient as $group): ?>

                <!-- En-tête groupe client -->
                <div style="padding:12px 20px;background:linear-gradient(to right, #f4f7f7, #fff);border-bottom:2px solid var(--gold);display:flex;justify-content:space-between;align-items:center;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <span style="font-size:1.1rem;">🏢</span>
                        <strong style="color:var(--navy);font-size:.95rem;"><?= e($group['label']) ?></strong>
                        <span style="background:#eaf0f0;color:#555;padding:2px 10px;border-radius:10px;font-size:.7rem;font-weight:500;">
                            <?= count($group['threads']) ?> conversation<?= count($group['threads']) > 1 ? 's' : '' ?>
                        </span>
                        <?php if ($group['unread_sum'] > 0): ?>
                        <span style="background:var(--danger);color:#fff;padding:2px 10px;border-radius:10px;font-size:.7rem;font-weight:600;">
                            <?= $group['unread_sum'] ?> non lu<?= $group['unread_sum'] > 1 ? 's' : '' ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($group['client_id']): ?>
                    <div style="display:flex;gap:10px;">
                        <a href="/messages?client_id=<?= (int)$group['client_id'] ?>" style="font-size:.75rem;color:var(--navy);text-decoration:none;background:#fff;padding:4px 10px;border-radius:14px;border:1px solid #ddd;">
                            🎯 Filtrer
                        </a>
                        <a href="/clients/show?id=<?= (int)$group['client_id'] ?>" style="font-size:.75rem;color:var(--text-light);text-decoration:none;">
                            Fiche client →
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Threads de ce client -->
                <?php foreach ($group['threads'] as $t):
                    $isUnread = $t['has_unread'];
                    $lastMsg = $t['last_msg'];
                    $name = $t['other_name'] ?: '(inconnu)';
                    $count = $t['count'];
                ?>
                <a href="/messages/show?id=<?= (int)$lastMsg['id'] ?>"
                   style="display:block;padding:12px 20px 12px 40px;border-bottom:1px solid #eaf0f0;text-decoration:none;color:inherit;background:<?= $isUnread ? '#e6f1f9' : '#fff' ?>;transition:background .1s;"
                   onmouseover="this.style.background='#f4f7f7'"
                   onmouseout="this.style.background='<?= $isUnread ? '#e6f1f9' : '#fff' ?>'">

                    <div style="display:flex;align-items:center;gap:12px;">
                        <!-- Avatar -->
                        <div style="width:36px;height:36px;background:<?= $isUnread ? 'var(--gold)' : '#dde6e6' ?>;color:<?= $isUnread ? 'var(--navy)' : '#666' ?>;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0;">
                            <?php
                            $parts = explode(' ', trim($name));
                            $initial1 = !empty($parts[0]) ? strtoupper(substr($parts[0], 0, 1)) : '';
                            $initial2 = !empty($parts[1]) ? strtoupper(substr($parts[1], 0, 1)) : '';
                            echo $initial1 . $initial2 ?: '??';
                            ?>
                        </div>

                        <!-- Contenu -->
                        <div style="flex:1;min-width:0;">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:2px;">
                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                    <?php if ($isUnread): ?>
                                        <span style="width:7px;height:7px;background:var(--gold);border-radius:50%;display:inline-block;"></span>
                                    <?php endif; ?>
                                    <strong style="color:<?= $isUnread ? 'var(--navy)' : '#555' ?>;font-size:.88rem;font-weight:<?= $isUnread ? '700' : '500' ?>;">
                                        <?= e($name) ?>
                                    </strong>
                                    <?php if ($count > 1): ?>
                                        <span style="background:#eaf0f0;color:#555;padding:1px 7px;border-radius:10px;font-size:.67rem;font-weight:500;">
                                            💬 <?= $count ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($t['unread_count'] > 0): ?>
                                        <span style="background:var(--danger);color:#fff;padding:1px 7px;border-radius:10px;font-size:.67rem;font-weight:600;">
                                            <?= $t['unread_count'] ?> non lu<?= $t['unread_count'] > 1 ? 's' : '' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span style="font-size:.7rem;color:var(--text-light);white-space:nowrap;">
                                    <?= formatDateTime($t['latest_at']) ?>
                                </span>
                            </div>
                            <div style="font-size:.85rem;color:var(--navy);font-weight:<?= $isUnread ? '600' : '400' ?>;margin-bottom:2px;">
                                <?= $lastMsg['subject'] ? e($lastMsg['subject']) : '<em style="color:var(--text-light);">(sans sujet)</em>' ?>
                            </div>
                            <div style="font-size:.8rem;color:var(--text-light);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?php
                                if ((int)$lastMsg['sender_id'] === Auth::id()) {
                                    echo '<span style="color:#888;">Vous : </span>';
                                }
                                $preview = substr(strip_tags($lastMsg['body']), 0, 120);
                                echo e($preview) . (strlen($lastMsg['body']) > 120 ? '...' : '');
                                ?>
                            </div>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>

                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?= $pagination->render('/messages') ?>
    </div>

</div>
