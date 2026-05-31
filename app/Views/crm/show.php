<!-- Fiche prospect -->
<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$money = fn($v) => number_format((float)$v, 0, ',', ' ');
$currentStatus = $prospect['status'] ?? 'nouveau';
$statusMeta = $statuses[$currentStatus] ?? ['label' => $currentStatus, 'color' => '#7e9094'];
?>

<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/crm">CRM</a><span class="sep">/</span>
    <a href="/crm?view=kanban">Pipeline</a><span class="sep">/</span>
    <span class="cur"><?= $h($prospect['company'] ?: $prospect['name']) ?></span>
</div>

<div style="display:grid; grid-template-columns: 1fr 1.5fr; gap:18px; margin-bottom:18px;">

    <!-- Carte info prospect -->
    <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <!-- Header -->
        <div style="display:flex; justify-content:space-between; align-items:start; gap:12px; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid #dde6e6;">
            <div>
                <h1 style="margin:0 0 6px 0; font-size:1.2rem; color:#155059;"><?= $h($prospect['company'] ?: $prospect['name']) ?></h1>
                <?php if ($prospect['company'] && $prospect['name']): ?>
                    <p style="margin:0; color:#7e9094; font-size:.88rem;">Contact : <?= $h($prospect['name']) ?></p>
                <?php endif; ?>
            </div>
            <span style="background:<?= $h($statusMeta['color']) ?>; color:#fff; padding:5px 12px; border-radius:14px; font-size:.78rem; font-weight:600; white-space:nowrap;">
                <?= $h($statusMeta['label']) ?>
            </span>
        </div>

        <!-- Coordonnées -->
        <div style="margin-bottom:14px;">
            <?php if ($prospect['email']): ?>
                <div style="margin-bottom:6px;"><span style="color:#9aa9ab; font-size:.78rem;">📧</span> <a href="mailto:<?= $h($prospect['email']) ?>" style="color:#155059; text-decoration:none;"><?= $h($prospect['email']) ?></a></div>
            <?php endif; ?>
            <?php if ($prospect['phone']): ?>
                <div style="margin-bottom:6px;"><span style="color:#9aa9ab; font-size:.78rem;">📞</span> <a href="tel:<?= $h($prospect['phone']) ?>" style="color:#155059; text-decoration:none;"><?= $h($prospect['phone']) ?></a></div>
            <?php endif; ?>
            <?php if ($prospect['source']): ?>
                <div style="margin-bottom:6px;"><span style="color:#9aa9ab; font-size:.78rem;">🌍</span> Source : <strong><?= $h($prospect['source']) ?></strong></div>
            <?php endif; ?>
            <?php if (!empty($prospect['assigned_first'])): ?>
                <div><span style="color:#9aa9ab; font-size:.78rem;">👤</span> Commercial : <strong><?= $h($prospect['assigned_first']) ?> <?= $h($prospect['assigned_last']) ?></strong></div>
            <?php endif; ?>
        </div>

        <!-- CA estimé -->
        <?php if ($prospect['estimated_value']): ?>
        <div style="background:#fdf3dd; border-left:3px solid #e0a82e; padding:10px 14px; border-radius:6px; margin-bottom:14px;">
            <div style="font-size:.7rem; color:#c98a1e; text-transform:uppercase; font-weight:600;">CA estimé</div>
            <div style="font-size:1.5rem; font-weight:700; color:#e0a82e;"><?= $money($prospect['estimated_value']) ?> MAD</div>
        </div>
        <?php endif; ?>

        <!-- Prochaine action -->
        <?php if ($prospect['next_action_date']):
            $isLate = strtotime($prospect['next_action_date']) < strtotime('today');
        ?>
        <div style="background:<?= $isLate ? '#fce9e7' : '#e6f1f9' ?>; border-left:3px solid <?= $isLate ? '#e0564a' : '#2d7fb8' ?>; padding:10px 14px; border-radius:6px; margin-bottom:14px;">
            <div style="font-size:.7rem; color:<?= $isLate ? '#c0392b' : '#155059' ?>; text-transform:uppercase; font-weight:600;">
                <?= $isLate ? '⚠️ Action en retard' : '📅 Prochaine action' ?>
            </div>
            <div style="font-size:.95rem; font-weight:600; color:<?= $isLate ? '#c0392b' : '#155059' ?>;">
                <?= date('d/m/Y', strtotime($prospect['next_action_date'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Notes -->
        <?php if ($prospect['notes']): ?>
        <div style="margin-bottom:14px;">
            <div style="font-size:.78rem; color:#7e9094; font-weight:600; margin-bottom:4px;">📝 Notes</div>
            <div style="background:#f4f7f7; padding:10px; border-radius:6px; font-size:.85rem; white-space:pre-wrap;"><?= $h($prospect['notes']) ?></div>
        </div>
        <?php endif; ?>

        <!-- Actions -->
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:18px; padding-top:14px; border-top:1px solid #dde6e6;">
            <?php if (userCan('crm', 'edit')): ?>
                <button class="btn btn-out" data-modal="m-edit-prospect" style="flex:1; font-size:.85rem;">✏️ Modifier</button>
            <?php endif; ?>
            <?php if ($currentStatus !== 'gagne' && $currentStatus !== 'perdu' && userCan('clients', 'create')): ?>
                <button class="btn btn-gold" data-modal="m-convert" style="flex:1; font-size:.85rem;">🎉 Convertir en client</button>
            <?php endif; ?>
        </div>

        <div style="font-size:.72rem; color:#9aa9ab; text-align:center; margin-top:14px;">
            Créé le <?= date('d/m/Y', strtotime($prospect['created_at'])) ?> ·
            Modifié <?= timeAgo($prospect['updated_at'] ?? $prospect['created_at']) ?>
        </div>
    </div>

    <!-- Timeline + formulaire d'ajout -->
    <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <h2 style="margin:0 0 16px 0; color:#155059; font-size:1.05rem;">📜 Timeline des interactions</h2>

        <!-- Form ajout interaction (toujours visible) -->
        <?php if (userCan('crm', 'edit')): ?>
        <form method="POST" action="/crm/interaction/add" style="background:#f4f7f7; padding:14px; border-radius:10px; margin-bottom:18px;">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="prospect_id" value="<?= (int)$prospect['id'] ?>">

            <div style="display:flex; gap:8px; margin-bottom:8px; flex-wrap:wrap;">
                <select name="type" style="padding:6px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                    <option value="note">📝 Note</option>
                    <option value="call">📞 Appel</option>
                    <option value="email">✉️ Email</option>
                    <option value="meeting">🤝 Rendez-vous</option>
                </select>
                <input type="text" name="subject" placeholder="Sujet (optionnel)" style="flex:1; min-width:200px; padding:6px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
            </div>
            <textarea name="content" placeholder="Détails de l'interaction…" rows="2" style="width:100%; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem; resize:vertical; box-sizing:border-box; margin-bottom:8px;"></textarea>
            <div style="display:flex; gap:8px; align-items:center;">
                <input type="datetime-local" name="interaction_date" value="<?= date('Y-m-d\TH:i') ?>" style="padding:6px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.82rem;">
                <button type="submit" class="btn btn-navy" style="font-size:.85rem; flex:1;">➕ Ajouter</button>
            </div>
        </form>
        <?php endif; ?>

        <!-- Timeline items -->
        <?php if (empty($timeline)): ?>
            <div style="text-align:center; padding:40px 20px; color:#9aa9ab;">
                <div style="font-size:2rem; margin-bottom:8px;">📭</div>
                <p>Aucune interaction enregistrée.</p>
                <p style="font-size:.85rem;">Commencez par ajouter une note ou un appel ci-dessus.</p>
            </div>
        <?php else: ?>
            <div style="position:relative; padding-left:24px;">
                <!-- Ligne verticale -->
                <div style="position:absolute; left:7px; top:6px; bottom:6px; width:2px; background:#dde6e6;"></div>

                <?php foreach ($timeline as $item): ?>
                <div style="position:relative; margin-bottom:18px;">
                    <!-- Dot -->
                    <div style="position:absolute; left:-22px; top:0; width:16px; height:16px; background:<?= $h($item['color']) ?>; border-radius:50%; border:3px solid #fff; box-shadow:0 0 0 1px <?= $h($item['color']) ?>;"></div>
                    <!-- Card -->
                    <div style="background:#f4f7f7; border-radius:10px; padding:12px 14px; border-left:3px solid <?= $h($item['color']) ?>;">
                        <div style="display:flex; justify-content:space-between; align-items:start; gap:10px; margin-bottom:4px; flex-wrap:wrap;">
                            <div>
                                <span style="font-weight:600; color:#103c42; font-size:.88rem;"><?= $h($item['icon']) ?> <?= $h($item['title']) ?></span>
                                <?php if ($item['author']): ?>
                                    <span style="color:#7e9094; font-size:.78rem;">par <?= $h($item['author']) ?></span>
                                <?php endif; ?>
                            </div>
                            <span style="color:#9aa9ab; font-size:.72rem; white-space:nowrap;"><?= $h(date('d/m/Y H:i', strtotime($item['date']))) ?></span>
                        </div>
                        <?php if (!empty($item['content'])): ?>
                            <div style="color:#54686b; font-size:.85rem; line-height:1.5; white-space:pre-wrap;"><?= $h($item['content']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal modifier -->
<?php if (userCan('crm', 'edit')): ?>
<div class="moverlay" id="m-edit-prospect">
    <div class="modal modal-lg">
        <div class="mh">
            <h3>✏️ Modifier le prospect</h3>
            <button class="close" data-close-modal type="button">&times;</button>
        </div>
        <form method="POST" action="/crm/update">
            <div class="mb">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$prospect['id'] ?>">

                <div class="form-row">
                    <div class="fg">
                        <label>Société</label>
                        <input type="text" name="company" value="<?= $h($prospect['company']) ?>">
                    </div>
                    <div class="fg">
                        <label>Contact</label>
                        <input type="text" name="name" value="<?= $h($prospect['name']) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= $h($prospect['email']) ?>">
                    </div>
                    <div class="fg">
                        <label>Téléphone</label>
                        <input type="text" name="phone" value="<?= $h($prospect['phone']) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label>Source</label>
                        <input type="text" name="source" value="<?= $h($prospect['source']) ?>">
                    </div>
                    <div class="fg">
                        <label>CA estimé</label>
                        <input type="number" step="0.01" name="estimated_value" value="<?= $h($prospect['estimated_value']) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label>Statut</label>
                        <select name="status">
                            <?php foreach ($statuses as $key => $meta): ?>
                                <option value="<?= $h($key) ?>" <?= $currentStatus === $key ? 'selected' : '' ?>><?= $h($meta['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Commercial</label>
                        <select name="assigned_to">
                            <option value="">— Non assigné —</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int)$u['id'] ?>" <?= ((int)$prospect['assigned_to'] === (int)$u['id']) ? 'selected' : '' ?>><?= $h($u['first_name']) ?> <?= $h($u['last_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="fg">
                    <label>Notes</label>
                    <textarea name="notes" rows="3"><?= $h($prospect['notes']) ?></textarea>
                </div>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">💾 Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal conversion -->
<?php if ($currentStatus !== 'gagne' && $currentStatus !== 'perdu' && userCan('clients', 'create')): ?>
<div class="moverlay" id="m-convert">
    <div class="modal">
        <div class="mh">
            <h3>🎉 Convertir en client</h3>
            <button class="close" data-close-modal type="button">&times;</button>
        </div>
        <form method="POST" action="/crm/convert">
            <div class="mb">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$prospect['id'] ?>">

                <div style="background:#e6f6ef; border-left:3px solid #1f9d6b; padding:12px 14px; border-radius:6px; margin-bottom:14px;">
                    <strong style="color:#15663f;">Action irréversible</strong>
                    <p style="margin:6px 0 0 0; font-size:.85rem; color:#15663f;">Le prospect <strong><?= $h($prospect['company'] ?: $prospect['name']) ?></strong> sera converti en client et son statut passera à "Gagné".</p>
                </div>

                <p style="font-size:.88rem; color:#54686b;">
                    Un nouveau client sera créé avec :
                </p>
                <ul style="font-size:.85rem; color:#54686b; padding-left:20px;">
                    <li>Nom : <strong><?= $h($prospect['company'] ?: $prospect['name']) ?></strong></li>
                    <li>Email : <?= $h($prospect['email'] ?: '—') ?></li>
                    <li>Téléphone : <?= $h($prospect['phone'] ?: '—') ?></li>
                </ul>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-gold">🎉 Confirmer la conversion</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
