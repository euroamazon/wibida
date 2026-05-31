<!-- Pieces comptables -->
<div class="bc">
    <a href="/mes-taches">&#127968;</a><span class="sep">/</span><span class="cur">Pi&egrave;ces comptables</span>
</div>

<div class="stats4">
    <div class="scard c-gold">
        <div class="sval"><?= ($stats['facture_achat'] ?? 0) ?></div>
        <div class="slbl">Factures achat</div>
    </div>
    <div class="scard c-ok">
        <div class="sval"><?= ($stats['facture_vente'] ?? 0) ?></div>
        <div class="slbl">Factures vente</div>
    </div>
    <div class="scard c-info">
        <div class="sval"><?= ($stats['releve_bancaire'] ?? 0) ?></div>
        <div class="slbl">Relev&eacute;s bancaires</div>
    </div>
    <div class="scard c-warn">
        <div class="sval"><?= ($stats['justificatif'] ?? 0) ?></div>
        <div class="slbl">Justificatifs</div>
    </div>
</div>

<div style="display:flex;gap:0;margin-bottom:16px;border-bottom:2px solid var(--border);">
    <a href="/pieces?tab=facture_achat" class="ptab <?= $tab === 'facture_achat' ? 'on' : '' ?>">&#129682; Factures achat</a>
    <a href="/pieces?tab=facture_vente" class="ptab <?= $tab === 'facture_vente' ? 'on' : '' ?>">&#128196; Factures vente</a>
    <a href="/pieces?tab=releve_bancaire" class="ptab <?= $tab === 'releve_bancaire' ? 'on' : '' ?>">&#127974; Relev&eacute;s bancaires</a>
    <a href="/pieces?tab=justificatif" class="ptab <?= $tab === 'justificatif' ? 'on' : '' ?>">&#128206; Justificatifs</a>
</div>

<div class="fbar">
    <?php if (userCan('pieces', 'create')): ?>
    <button class="btn btn-gold" style="margin-left:auto;" data-modal="m-piece">+ Ajouter une pi&egrave;ce</button>
    <?php endif; ?>
</div>

<div class="card-flush">
    <?php if (empty($pieces)): ?>
    <div class="empty-state"><div class="icon">&#128196;</div><p>Aucune pi&egrave;ce comptable</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>N&deg;</th>
                <th>Fournisseur/Client</th>
                <th>Date</th>
                <th>Montant</th>
                <th>Dossier</th>
                <th>Statut OCR</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($pieces as $p): ?>
        <tr>
            <td><strong><?= e($p['ref']) ?></strong></td>
            <td><?= e($p['client_name'] ?? '-') ?></td>
            <td><?= formatDate($p['piece_date'] ?? null) ?></td>
            <td><strong><?= formatMoney($p['amount'] ?? 0) ?></strong></td>
            <td><a href="/dossiers/show?id=<?= $p['dossier_id'] ?>"><?= e(($p['dossier_ref'] ?? '') . ' - ' . ($p['dossier_label'] ?? '')) ?></a></td>
            <td><?= statusBadge($p['status']) ?></td>
            <td class="table-actions">
                <?php if (userCan('pieces', 'edit')): ?>
                <button class="btn btn-sm btn-out" data-modal="m-upd-piece-<?= $p['id'] ?>">MAJ</button>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/pieces?tab=' . urlencode($tab)) ?>
    <?php endif; ?>
</div>

<!-- Update modals -->
<?php foreach ($pieces as $p): ?>
<div class="moverlay" id="m-upd-piece-<?= $p['id'] ?>">
<div class="modal">
    <div class="mh"><h3><?= e($p['ref']) ?> - <?= e($p['label']) ?></h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/pieces/update">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= $p['id'] ?>">
        <div class="fg"><label>Statut</label>
            <select name="status">
                <option value="a_traiter" <?= ($p['status'] ?? '') === 'a_traiter' ? 'selected' : '' ?>>A traiter</option>
                <option value="traitee" <?= ($p['status'] ?? '') === 'traitee' ? 'selected' : '' ?>>Trait&eacute;e</option>
                <option value="validee" <?= ($p['status'] ?? '') === 'validee' ? 'selected' : '' ?>>Valid&eacute;e</option>
                <option value="rejetee" <?= ($p['status'] ?? '') === 'rejetee' ? 'selected' : '' ?>>Rejet&eacute;e</option>
            </select>
        </div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="2"><?= e($p['notes'] ?? '') ?></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
    </div>
    </form>
</div>
</div>
<?php endforeach; ?>

<!-- Modal Nouvelle Piece -->
<div class="moverlay" id="m-piece">
<div class="modal">
    <div class="mh"><h3>Nouvelle pi&egrave;ce comptable</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/pieces/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Libell&eacute; *</label><input type="text" name="label" required></div>
        <div class="fg"><label>Dossier *</label>
            <select name="dossier_id" required>
                <option value="">S&eacute;lectionner</option>
                <?php foreach ($dossiers as $d): ?>
                <option value="<?= $d['id'] ?>"><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <div class="fg"><label>Type</label>
                <select name="type">
                    <option value="facture_achat">Facture achat</option>
                    <option value="facture_vente">Facture vente</option>
                    <option value="releve_bancaire">Relev&eacute; bancaire</option>
                    <option value="justificatif">Justificatif</option>
                    <option value="bulletin_paie">Bulletin de paie</option>
                    <option value="note_frais">Note de frais</option>
                    <option value="autre">Autre</option>
                </select>
            </div>
            <div class="fg"><label>Date pi&egrave;ce</label><input type="date" name="piece_date" value="<?= date('Y-m-d') ?>"></div>
        </div>
        <div class="fg"><label>Montant (MAD)</label><input type="number" name="amount" step="0.01" value="0"></div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
