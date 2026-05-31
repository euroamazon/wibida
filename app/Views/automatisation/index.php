<!-- Automatisation -->
<div class="flex-between mb-20">
    <h3><?= count($templates) ?> automatisation(s)</h3>
    <?php if (userCan('automatisation', 'create')): ?>
    <button class="btn btn-gold" data-modal="m-auto">+ Nouvelle automatisation</button>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (empty($templates)): ?>
    <div class="empty-state"><p>Aucune automatisation configur&eacute;e</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Nom</th><th>D&eacute;clencheur</th><th>Action</th><th>Cr&eacute;&eacute; par</th><th>Actif</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($templates as $t): ?>
        <tr>
            <td><strong><?= e($t['name']) ?></strong></td>
            <td><span class="badge bg-info"><?= e($t['trigger_event'] ?? '-') ?></span></td>
            <td><span class="badge bg-warn"><?= e($t['action_type'] ?? '-') ?></span></td>
            <td><?= e(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? '')) ?></td>
            <td>
                <form method="POST" action="/automatisation/toggle" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <button class="btn btn-sm <?= $t['is_active'] ? 'btn-gold' : 'btn-out' ?>"><?= $t['is_active'] ? 'Actif' : 'Inactif' ?></button>
                </form>
            </td>
            <td class="text-muted"><?= e($t['description'] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Modal Nouvelle Automatisation -->
<div class="moverlay" id="m-auto">
<div class="modal">
    <div class="mh"><h3>Nouvelle automatisation</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/automatisation/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Nom *</label><input type="text" name="name" required></div>
        <div class="form-row">
            <div class="fg"><label>D&eacute;clencheur *</label>
                <select name="trigger_event" required>
                    <option value="">S&eacute;lectionner</option>
                    <option value="mission_created">Mission cr&eacute;&eacute;e</option>
                    <option value="task_completed">T&acirc;che termin&eacute;e</option>
                    <option value="invoice_overdue">Facture en retard</option>
                    <option value="document_uploaded">Document ajout&eacute;</option>
                    <option value="deadline_approaching">D&eacute;lai approche</option>
                </select>
            </div>
            <div class="fg"><label>Action *</label>
                <select name="action_type" required>
                    <option value="">S&eacute;lectionner</option>
                    <option value="send_email">Envoyer email</option>
                    <option value="create_task">Cr&eacute;er t&acirc;che</option>
                    <option value="send_notification">Notification</option>
                    <option value="update_status">Mettre &agrave; jour statut</option>
                </select>
            </div>
        </div>
        <div class="fg"><label>Configuration action (JSON)</label><textarea name="action_config" rows="2" placeholder='{"to":"email@example.com"}'></textarea></div>
        <div class="fg"><label>Conditions (JSON)</label><textarea name="conditions" rows="2" placeholder='{"status":"en_cours"}'></textarea></div>
        <div class="fg"><label>Description</label><textarea name="description" rows="2"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
