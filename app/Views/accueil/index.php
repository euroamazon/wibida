<!-- Accueil - Reception -->
<div class="grid-4 mb-20">
    <div class="card stat-card"><div class="stat-value"><?= $visitorCount ?></div><div class="stat-label">Visiteurs aujourd'hui</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $appointmentCount ?></div><div class="stat-label">Rendez-vous</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $callCount ?></div><div class="stat-label">Appels</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $mailCount ?></div><div class="stat-label">Courriers</div></div>
</div>

<div class="flex-between mb-20">
    <div class="btn-group">
        <button class="btn btn-gold" data-modal="m-visitor">+ Visiteur</button>
        <button class="btn btn-out" data-modal="m-appointment">+ RDV</button>
        <button class="btn btn-out" data-modal="m-call">+ Appel</button>
        <button class="btn btn-out" data-modal="m-mail">+ Courrier</button>
    </div>
</div>

<div class="grid-2">
    <!-- Visiteurs -->
    <div class="card">
        <div class="card-header"><h3>Visiteurs du jour (<?= count($visitors) ?>)</h3></div>
        <?php if (empty($visitors)): ?>
        <div class="empty-state"><p>Aucun visiteur</p></div>
        <?php else: ?>
        <table>
            <thead><tr><th>Nom</th><th>Soci&eacute;t&eacute;</th><th>Objet</th><th>Heure</th></tr></thead>
            <tbody>
            <?php foreach ($visitors as $v): ?>
            <tr>
                <td><strong><?= e($v['name']) ?></strong></td>
                <td><?= e($v['company'] ?? '-') ?></td>
                <td><?= e($v['purpose'] ?? '-') ?></td>
                <td><?= date('H:i', strtotime($v['check_in'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- RDV -->
    <div class="card">
        <div class="card-header"><h3>Rendez-vous (<?= count($appointments) ?>)</h3></div>
        <?php if (empty($appointments)): ?>
        <div class="empty-state"><p>Aucun rendez-vous</p></div>
        <?php else: ?>
        <table>
            <thead><tr><th>Titre</th><th>Client</th><th>Avec</th><th>Heure</th></tr></thead>
            <tbody>
            <?php foreach ($appointments as $a): ?>
            <tr>
                <td><strong><?= e($a['title']) ?></strong></td>
                <td><?= e($a['client_name'] ?? '-') ?></td>
                <td><?= e(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?></td>
                <td><?= date('H:i', strtotime($a['date'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Appels -->
    <div class="card">
        <div class="card-header"><h3>Appels (<?= count($calls) ?>)</h3></div>
        <?php if (empty($calls)): ?>
        <div class="empty-state"><p>Aucun appel</p></div>
        <?php else: ?>
        <table>
            <thead><tr><th>Appelant</th><th>Direction</th><th>Sujet</th><th>Heure</th></tr></thead>
            <tbody>
            <?php foreach ($calls as $cl): ?>
            <tr>
                <td><strong><?= e($cl['caller_name']) ?></strong></td>
                <td><span class="badge bg-<?= ($cl['direction'] ?? '') === 'incoming' ? 'info' : 'warn' ?>"><?= ($cl['direction'] ?? '') === 'incoming' ? 'Entrant' : 'Sortant' ?></span></td>
                <td><?= e($cl['subject'] ?? '-') ?></td>
                <td><?= date('H:i', strtotime($cl['call_date'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Courrier -->
    <div class="card">
        <div class="card-header"><h3>Courrier r&eacute;cent (<?= count($mails) ?>)</h3></div>
        <?php if (empty($mails)): ?>
        <div class="empty-state"><p>Aucun courrier</p></div>
        <?php else: ?>
        <table>
            <thead><tr><th>Type</th><th>Objet</th><th>Exp./Dest.</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($mails as $ml): ?>
            <tr>
                <td><span class="badge bg-<?= ($ml['type'] ?? '') === 'incoming' ? 'info' : 'warn' ?>"><?= ($ml['type'] ?? '') === 'incoming' ? 'Entrant' : 'Sortant' ?></span></td>
                <td><strong><?= e($ml['subject']) ?></strong></td>
                <td><?= e(($ml['type'] ?? '') === 'incoming' ? ($ml['sender'] ?? '-') : ($ml['recipient'] ?? '-')) ?></td>
                <td><?= formatDate($ml['date'] ?? null) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Visiteur -->
<div class="moverlay" id="m-visitor">
<div class="modal">
    <div class="mh"><h3>Enregistrer un visiteur</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/accueil/visitors/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Nom *</label><input type="text" name="name" required></div>
        <div class="form-row">
            <div class="fg"><label>Soci&eacute;t&eacute;</label><input type="text" name="company"></div>
            <div class="fg"><label>T&eacute;l&eacute;phone</label><input type="text" name="phone"></div>
        </div>
        <div class="fg"><label>Objet de la visite</label><input type="text" name="purpose"></div>
        <div class="fg"><label>Personne &agrave; voir</label>
            <select name="host_user_id">
                <option value="">Sélectionner</option>
                <?php foreach ($users ?? [] as $u): ?>
                <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
    </div>
    </form>
</div>
</div>

<!-- Modal RDV -->
<div class="moverlay" id="m-appointment">
<div class="modal">
    <div class="mh"><h3>Nouveau rendez-vous</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/accueil/appointments/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Titre *</label><input type="text" name="title" required></div>
        <div class="form-row">
            <div class="fg"><label>Date *</label><input type="date" name="date" required></div>
            <div class="fg"><label>Heure début</label><input type="time" name="time_start"></div>
            <div class="fg"><label>Heure fin</label><input type="time" name="time_end"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Client</label>
                <select name="client_id">
                    <option value="">Aucun</option>
                </select>
            </div>
            <div class="fg"><label>Avec</label>
                <select name="user_id">
                    <option value="">Aucun</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>

<!-- Modal Appel -->
<div class="moverlay" id="m-call">
<div class="modal">
    <div class="mh"><h3>Enregistrer un appel</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/accueil/calls/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Nom de l'appelant *</label><input type="text" name="caller_name" required></div>
        <div class="form-row">
            <div class="fg"><label>T&eacute;l&eacute;phone</label><input type="text" name="caller_phone"></div>
            <div class="fg"><label>Direction</label>
                <select name="direction">
                    <option value="incoming">Entrant</option>
                    <option value="outgoing">Sortant</option>
                </select>
            </div>
        </div>
        <div class="fg"><label>Sujet</label><input type="text" name="subject"></div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
    </div>
    </form>
</div>
</div>

<!-- Modal Courrier -->
<div class="moverlay" id="m-mail">
<div class="modal">
    <div class="mh"><h3>Enregistrer un courrier</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/accueil/mail/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="form-row">
            <div class="fg"><label>Type</label>
                <select name="type">
                    <option value="incoming">Entrant</option>
                    <option value="outgoing">Sortant</option>
                </select>
            </div>
            <div class="fg"><label>Date</label><input type="date" name="date" value="<?= date('Y-m-d') ?>"></div>
        </div>
        <div class="fg"><label>Objet *</label><input type="text" name="subject" required></div>
        <div class="form-row">
            <div class="fg"><label>Exp&eacute;diteur</label><input type="text" name="sender"></div>
            <div class="fg"><label>Destinataire</label><input type="text" name="recipient"></div>
        </div>
        <div class="fg"><label>N&deg; r&eacute;f&eacute;rence</label><input type="text" name="reference"></div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
    </div>
    </form>
</div>
</div>
