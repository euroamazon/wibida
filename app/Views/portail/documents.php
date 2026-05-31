<!-- Portail Client - Mes documents -->
<div class="flex-between mb-20">
    <div>
        <a href="/portail" class="btn btn-sm btn-out">&larr; Retour au tableau de bord</a>
    </div>
    <div class="btn-group">
        <button class="btn btn-gold" data-modal="m-client-upload">+ Envoyer un document</button>
    </div>
</div>

<div class="card">
    <?php if (empty($documents)): ?>
    <div class="empty-state"><div class="icon">&#128196;</div><p>Aucun document trouvé</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Nom du fichier</th>
                <th>Dossier</th>
                <th>Catégorie</th>
                <th>Taille</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($documents as $doc): ?>
        <tr>
            <td>
                <strong><?= e($doc['original_name']) ?></strong>
                <?php if (!empty($doc['description'])): ?>
                <br><small style="color:#888"><?= e($doc['description']) ?></small>
                <?php endif; ?>
            </td>
            <td><?= e(($doc['dossier_ref'] ?? '') . ' - ' . ($doc['dossier_label'] ?? '')) ?></td>
            <td><?= e(ucfirst($doc['category'] ?? '-')) ?></td>
            <td>
                <?php
                $size = (int)($doc['file_size'] ?? 0);
                if ($size >= 1048576) echo round($size / 1048576, 1) . ' MB';
                elseif ($size >= 1024) echo round($size / 1024, 1) . ' KB';
                else echo $size . ' B';
                ?>
            </td>
            <td><?= formatDate($doc['created_at'] ?? '') ?></td>
            <td class="table-actions">
                <a href="/ged/download?id=<?= $doc['id'] ?>" class="btn btn-sm btn-out" title="Télécharger">&#11015; Télécharger</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/portail/documents') ?>
    <?php endif; ?>
</div>

<!-- Modal Upload Client -->
<div class="moverlay" id="m-client-upload">
<div class="modal">
    <div class="mh"><h3>Envoyer un document</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/portail/documents/upload" enctype="multipart/form-data">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg">
            <label>Fichier *</label>
            <input type="file" name="document" required>
            <small style="color:#888">Formats acceptés : PDF, DOC, XLS, JPG, PNG, ZIP, etc. (max 10 MB)</small>
        </div>
        <div class="fg">
            <label>Dossier</label>
            <select name="dossier_id">
                <option value="">Sélectionner un dossier</option>
                <?php foreach ($dossiers as $d): ?>
                <option value="<?= $d['id'] ?>"><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="fg">
            <label>Description</label>
            <textarea name="description" rows="3" placeholder="Décrivez le document..."></textarea>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Envoyer</button>
    </div>
    </form>
</div>
</div>
