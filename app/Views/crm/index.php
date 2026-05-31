<!-- CRM - Prospects -->
<?php
// Liste des étapes du pipeline (utilisée dans les sélecteurs de statut des modales).
$pipelineStatuses = [
    'nouveau'     => 'Prospect',
    'contacte'    => 'Contact',
    'qualifie'    => 'Qualifié',
    'proposition' => 'Négociation',
    'gagne'       => 'Gagné',
];
?>

<!-- Breadcrumb -->
<div class="bc"><a href="/mes-taches">&#127968;</a><span class="sep">/</span><span class="cur">CRM &ndash; Prospects</span></div>

<!-- View switcher (nouveau megabundle v3) -->
<div style="display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap; align-items:center;">
    <a href="/crm?view=list" style="background:#155059; color:#fff; padding:8px 16px; border-radius:6px; text-decoration:none; font-size:.88rem; font-weight:600;">📋 Vue liste</a>
    <a href="/crm?view=kanban" style="background:#fff; color:#155059; border:1px solid #155059; padding:8px 16px; border-radius:6px; text-decoration:none; font-size:.88rem; font-weight:500;">🎯 Vue kanban</a>
    <div style="flex:1;"></div>
</div>

<!-- Stat Cards -->
<div class="stats4">
    <div class="scard c-gold">
        <div class="sval"><?= $stats['prospects'] ?? 0 ?></div>
        <div class="slbl">Prospects</div>
    </div>
    <div class="scard c-info">
        <div class="sval"><?= $stats['en_negociation'] ?? 0 ?></div>
        <div class="slbl">En négociation</div>
    </div>
    <div class="scard c-warn">
        <div class="sval"><?= $stats['devis_envoyes'] ?? 0 ?></div>
        <div class="slbl">Devis envoyés</div>
    </div>
    <div class="scard c-ok">
        <div class="sval"><?= isset($stats['ca_potentiel']) ? formatMoney($stats['ca_potentiel']) : '0' ?></div>
        <div class="slbl">CA potentiel</div>
    </div>
</div>

<!-- Prospects Table -->
<div class="card card-flush">
    <div class="ch">
        <span class="ctitle">Tous les prospects (<?= isset($pagination) ? (int)$pagination->total : count($prospects ?? []) ?>)</span>
        <?php if (userCan('crm', 'create')): ?>
        <button class="btn btn-navy" data-modal="m-prospect">+ Nouveau prospect</button>
        <?php endif; ?>
    </div>

    <!-- Filtres / Recherche -->
    <form method="GET" action="/crm" style="display:flex;gap:8px;align-items:center;padding:12px 18px;border-bottom:1px solid #eaf0f0;flex-wrap:wrap;">
        <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="🔍 Société, contact, email, téléphone..." style="flex:1;min-width:240px;padding:7px 11px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
        <select name="status" style="padding:7px 11px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
            <option value="">Tous les statuts</option>
            <option value="nouveau" <?= ($status ?? '') === 'nouveau' ? 'selected' : '' ?>>Nouveau</option>
            <option value="contacte" <?= ($status ?? '') === 'contacte' ? 'selected' : '' ?>>Contacté</option>
            <option value="qualifie" <?= ($status ?? '') === 'qualifie' ? 'selected' : '' ?>>Qualifié</option>
            <option value="proposition" <?= ($status ?? '') === 'proposition' ? 'selected' : '' ?>>Proposition</option>
            <option value="gagne" <?= ($status ?? '') === 'gagne' ? 'selected' : '' ?>>Gagné</option>
            <option value="perdu" <?= ($status ?? '') === 'perdu' ? 'selected' : '' ?>>Perdu</option>
        </select>
        <button type="submit" class="btn btn-sm btn-navy">Filtrer</button>
        <?php if (!empty($search) || !empty($status)): ?>
        <a href="/crm" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($prospects)): ?>
    <div class="empty-state"><div class="icon">&#127919;</div><p>Aucun prospect trouvé</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Entreprise</th>
                <th>Contact</th>
                <th>Étape</th>
                <th>Valeur</th>
                <th>Source</th>
                <th>Dernière activité</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($prospects as $p): ?>
        <tr>
            <td><strong><?= e($p['company'] ?? '-') ?></strong></td>
            <td><?= e($p['name'] ?? '-') ?></td>
            <td><?= statusBadge($p['status'] ?? 'nouveau') ?></td>
            <td><?= !empty($p['estimated_value']) && $p['estimated_value'] > 0 ? formatMoney($p['estimated_value']) : '-' ?></td>
            <td><?= e($p['source'] ?? '-') ?></td>
            <td><?= formatDate($p['updated_at'] ?? $p['created_at'] ?? '') ?></td>
            <td class="table-actions">
                <button class="btn btn-sm btn-out" data-modal="m-edit-list-<?= $p['id'] ?>">Modifier</button>
                <?php if (userCan('crm', 'delete')): ?>
                <form method="POST" action="/crm/delete" style="display:inline" data-confirm="Supprimer ce prospect ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button class="btn btn-sm btn-danger">Suppr.</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/crm') ?>
    <?php endif; ?>
</div>

<!-- Edit modals for list view -->
<?php foreach ($prospects as $p): ?>
<div class="moverlay" id="m-edit-list-<?= $p['id'] ?>">
<div class="modal">
    <div class="mh"><h3>Modifier le prospect</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/crm/update">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= $p['id'] ?>">
        <div class="form-row">
            <div class="fg"><label>Société</label><input type="text" name="company" value="<?= e($p['company'] ?? '') ?>"></div>
            <div class="fg"><label>Nom du contact</label><input type="text" name="name" value="<?= e($p['name'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Email</label><input type="email" name="email" value="<?= e($p['email'] ?? '') ?>"></div>
            <div class="fg"><label>Téléphone</label><input type="text" name="phone" value="<?= e($p['phone'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Statut</label>
                <select name="status">
                    <?php foreach ($pipelineStatuses as $sk => $sl): ?>
                    <option value="<?= $sk ?>" <?= ($p['status'] ?? '') === $sk ? 'selected' : '' ?>><?= $sl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>Assigné à</label>
                <select name="assigned_to">
                    <option value="">Non assigné</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= ($p['assigned_to'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Source</label><input type="text" name="source" value="<?= e($p['source'] ?? '') ?>"></div>
            <div class="fg"><label>CA estimé</label><input type="number" step="0.01" name="estimated_value" value="<?= e($p['estimated_value'] ?? '0') ?>"></div>
        </div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="3"><?= e($p['notes'] ?? '') ?></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
    </div>
    </form>
</div>
</div>
<?php endforeach; ?>

<!-- Modal Nouveau Prospect -->
<div class="moverlay" id="m-prospect">
<div class="modal">
    <div class="mh"><h3>Nouveau prospect</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/crm/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="form-row">
            <div class="fg"><label>Société</label><input type="text" name="company" placeholder="Nom de la société"></div>
            <div class="fg"><label>Nom du contact</label><input type="text" name="name" placeholder="Nom et prénom"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Email</label><input type="email" name="email" placeholder="email@exemple.com"></div>
            <div class="fg"><label>Téléphone</label><input type="text" name="phone" placeholder="+212 6XX XXX XXX"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Source</label>
                <select name="source">
                    <option value="">Sélectionner</option>
                    <option value="site_web">Site web</option>
                    <option value="recommandation">Recommandation</option>
                    <option value="reseau">Réseau professionnel</option>
                    <option value="salon">Salon / Événement</option>
                    <option value="demarchage">Démarchage</option>
                    <option value="autre">Autre</option>
                </select>
            </div>
            <div class="fg"><label>Assigné à</label>
                <select name="assigned_to">
                    <option value="">Non assigné</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="fg"><label>CA estimé (MAD)</label><input type="number" step="0.01" name="estimated_value" value="0"></div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="3" placeholder="Notes sur le prospect..."></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Créer</button>
    </div>
    </form>
</div>
</div>
