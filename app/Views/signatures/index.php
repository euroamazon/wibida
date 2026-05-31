<!-- Demandes de signature (suivi manuel - pas signature électronique cryptographique) -->
<div class="bc">
    <a href="/mes-taches">&#127968;</a><span class="sep">/</span><span class="cur">Demandes de signature</span>
</div>

<!-- ⚠️ BANDEAU D'INFORMATION -->
<div style="background:#fdf3dd;border-left:4px solid #e0a82e;border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.88rem;line-height:1.5;">
    <strong style="color:#c98a1e;">ℹ️ À propos de ce module</strong><br>
    <span style="color:#555;">
        Cette fonctionnalité est un <strong>outil de suivi des demandes de signature</strong> : elle permet de tracer
        à qui vous avez demandé une signature et d'en connaître le statut (en attente, signé, refusé, expiré).
        <br><br>
        <strong>Ce n'est PAS une signature électronique qualifiée</strong> au sens légal (ex: eIDAS).
        Les documents signés n'ont pas de valeur probante juridique automatique.
        Pour une signature ayant valeur juridique, utilisez un prestataire certifié
        (Barid eSign, Yousign, DocuSign, etc.).
    </span>
</div>

<div class="stats4">
    <div class="scard c-gold">
        <div class="sval"><?= ($stats['total'] ?? 0) ?></div>
        <div class="slbl">Total demandes</div>
    </div>
    <div class="scard c-ok">
        <div class="sval"><?= ($stats['signe'] ?? 0) ?></div>
        <div class="slbl">Signées</div>
    </div>
    <div class="scard c-warn">
        <div class="sval"><?= ($stats['en_attente'] ?? 0) ?></div>
        <div class="slbl">En attente</div>
    </div>
    <div class="scard c-bad">
        <div class="sval"><?= ($stats['expire'] ?? 0) ?></div>
        <div class="slbl">Expirées</div>
    </div>
</div>

<div class="fbar">
    <form method="GET" action="/signatures" class="fsel" style="display:flex;gap:10px;align-items:center;">
        <select name="status" onchange="this.form.submit()">
            <option value="">Tous les statuts</option>
            <option value="en_attente" <?= $status === 'en_attente' ? 'selected' : '' ?>>En attente</option>
            <option value="signe" <?= $status === 'signe' ? 'selected' : '' ?>>Signée</option>
            <option value="refuse" <?= $status === 'refuse' ? 'selected' : '' ?>>Refusée</option>
            <option value="expire" <?= $status === 'expire' ? 'selected' : '' ?>>Expirée</option>
        </select>
        <?php if (!empty($status)): ?>
        <a href="/signatures" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
        <?php endif; ?>
    </form>
    <?php if (userCan('signatures', 'create')): ?>
    <button class="btn btn-navy" data-modal="m-signature" style="margin-left:auto;">+ Nouvelle demande</button>
    <?php endif; ?>
</div>

<div class="card-flush">
    <?php if (empty($signatures)): ?>
    <div class="empty-state"><div class="icon">&#9997;</div><p>Aucune demande de signature</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Document</th>
                <th>Demandeur</th>
                <th>Signataire</th>
                <th>Envoyée le</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($signatures as $sig): ?>
            <tr>
                <td>
                    <strong><?= e($sig['document_name'] ?? 'Document supprimé') ?></strong>
                    <?php if (!empty($sig['document_ext'])): ?>
                    <br><small style="color:#888">.<?= e($sig['document_ext']) ?></small>
                    <?php endif; ?>
                </td>
                <td><?= e(($sig['req_first'] ?? '') . ' ' . ($sig['req_last'] ?? '')) ?></td>
                <td><?= e(($sig['signer_first'] ?? '') . ' ' . ($sig['signer_last'] ?? '')) ?></td>
                <td><?= formatDate($sig['created_at']) ?></td>
                <td>
                    <?php
                    $statusClass = match($sig['status']) {
                        'signe' => 'sig-signed',
                        'en_attente' => 'sig-pending',
                        'refuse' => 'sig-rejected',
                        'expire' => 'sig-rejected',
                        default => 'sig-pending',
                    };
                    $statusLabel = match($sig['status']) {
                        'signe' => 'Signée',
                        'en_attente' => 'En attente',
                        'refuse' => 'Refusée',
                        'expire' => 'Expirée',
                        default => e($sig['status']),
                    };
                    ?>
                    <span class="sig-status <?= $statusClass ?>"><?= $statusLabel ?></span>
                </td>
                <td class="table-actions">
                    <?php if ($sig['status'] === 'en_attente'): ?>
                        <form method="POST" action="/signatures/update" style="display:inline" data-confirm="Marquer comme signée ?">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= $sig['id'] ?>">
                            <input type="hidden" name="action" value="signe">
                            <button class="btn btn-sm btn-success" title="Marquer comme signée">✓ Signée</button>
                        </form>
                        <form method="POST" action="/signatures/update" style="display:inline" data-confirm="Marquer comme refusée ?">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= $sig['id'] ?>">
                            <input type="hidden" name="action" value="refuse">
                            <button class="btn btn-sm btn-danger" title="Marquer comme refusée">✗ Refusée</button>
                        </form>
                        <?php if (userCan('signatures', 'edit')): ?>
                        <form method="POST" action="/signatures/update" style="display:inline" data-confirm="Marquer comme expirée ?">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= $sig['id'] ?>">
                            <input type="hidden" name="action" value="expire">
                            <button class="btn btn-sm btn-out" title="Expirer">⏳ Expirer</button>
                        </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/signatures') ?>
    <?php endif; ?>
</div>

<!-- Modal Nouvelle demande -->
<div class="moverlay" id="m-signature">
<div class="modal">
    <div class="mh"><h3>Nouvelle demande de signature</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/signatures/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <!-- Rappel en haut du modal -->
        <div style="background:#eaf0f0;border-radius:6px;padding:10px;margin-bottom:15px;font-size:.82rem;color:#555;">
            💡 Cette demande crée un <strong>suivi interne</strong>. Le signataire doit manuellement
            aller sur cette page pour marquer le document comme « signé ».
        </div>

        <div class="fg">
            <label>Document *</label>
            <select name="document_id" required>
                <option value="">Sélectionner un document</option>
                <?php foreach ($documents as $doc): ?>
                <option value="<?= $doc['id'] ?>"><?= e($doc['original_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="fg">
            <label>Signataire *</label>
            <select name="signer_id" required>
                <option value="">Sélectionner un signataire</option>
                <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="fg">
            <label>Date limite</label>
            <input type="date" name="expires_at">
        </div>
        <div class="fg">
            <label>Message pour le signataire</label>
            <textarea name="notes" rows="3" placeholder="Merci de bien vouloir signer ce document..."></textarea>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Créer la demande</button>
    </div>
    </form>
</div>
</div>
