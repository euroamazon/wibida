<!-- Platform Cabinets -->
<div class="flex-between mb-20">
    <div class="filters">
        <form method="GET" action="/platform/cabinets" style="display:flex;gap:10px;align-items:center;">
            <input type="text" name="search" placeholder="Rechercher..." value="<?= e($search) ?>">
            <select name="status">
                <option value="">Tous les statuts</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Actif</option>
                <option value="trial" <?= $status === 'trial' ? 'selected' : '' ?>>Essai</option>
                <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspendu</option>
            </select>
            <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
        </form>
    </div>
    <button class="btn btn-gold" data-modal="m-new-cabinet">+ Nouveau cabinet</button>
</div>

<div class="cabinets-grid">
    <?php foreach ($cabinets as $cab): ?>
    <div class="cabinet-card" style="border-left-color:<?= $cab['status'] === 'active' ? 'var(--success)' : ($cab['status'] === 'trial' ? 'var(--warn)' : 'var(--danger)') ?>;">
        <div class="flex-between">
            <h4><?= e($cab['name']) ?></h4>
            <?= statusBadge($cab['status']) ?>
        </div>
        <div class="meta">
            <?= e($cab['email']) ?><br>
            <?= e($cab['city'] ?? '') ?> · Plan <?= e(ucfirst($cab['plan'])) ?> · <?= $cab['user_count'] ?> utilisateurs<br>
            Créé le <?= formatDate($cab['created_at']) ?>
        </div>
        <div style="margin:8px 0;padding:6px 10px;background:#fdf3dd;border-radius:6px;font-size:.8rem;">
            🔗 URL :
            <?php $loginUrl = Tenant::loginUrlFor($cab['slug']); ?>
            <a href="<?= e($loginUrl) ?>" target="_blank" style="color:var(--navy);text-decoration:none;font-weight:500;">
                <?= e($loginUrl) ?>
            </a>
            <button type="button"
                    onclick="navigator.clipboard.writeText('<?= e($loginUrl) ?>');this.textContent='✓ Copié';"
                    style="margin-left:6px;padding:2px 6px;font-size:.7rem;cursor:pointer;border:1px solid var(--border);background:#fff;border-radius:6px;">
                Copier
            </button>
        </div>
        <div class="actions">
            <a href="/platform/cabinets/profile?id=<?= $cab['id'] ?>" class="btn btn-sm btn-out" style="background:#155059;color:#fff;border-color:#155059;">⚙️ Détails</a>
            <a href="/platform/cabinets/access?id=<?= $cab['id'] ?>" class="btn btn-sm btn-navy">Accéder</a>
            <?php if ($cab['status'] !== 'suspended'): ?>
            <form method="POST" action="/platform/cabinets/suspend" style="display:inline;">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= $cab['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Suspendre ce cabinet ?')">Suspendre</button>
            </form>
            <?php else: ?>
            <form method="POST" action="/platform/cabinets/activate" style="display:inline;">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= $cab['id'] ?>">
                <button type="submit" class="btn btn-sm btn-success">Activer</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if (empty($cabinets)): ?>
<div class="empty-state"><div class="icon">🏢</div><p>Aucun cabinet trouvé</p></div>
<?php endif; ?>

<!-- Modal New Cabinet -->
<div class="moverlay" id="m-new-cabinet">
<div class="modal modal-lg">
    <div class="mh"><h3>Nouveau Cabinet</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/platform/cabinets/create">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="form-row">
            <div class="fg"><label>Nom du cabinet *</label><input type="text" name="name" required></div>
            <div class="fg"><label>Email *</label><input type="email" name="email" required></div>
        </div>
        <div class="form-row-3">
            <div class="fg"><label>Téléphone</label><input type="text" name="phone"></div>
            <div class="fg"><label>Ville</label><input type="text" name="city"></div>
            <div class="fg"><label>Plan</label>
                <select name="plan">
                    <?php foreach ($plans as $p): ?>
                    <option value="<?= e($p['slug']) ?>"><?= e($p['name']) ?> (<?= formatMoney($p['price_monthly']) ?>/mois)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <hr style="margin:15px 0;border-color:var(--border);">
        <h4 style="margin-bottom:10px;">Administrateur du cabinet</h4>
        <div class="form-row">
            <div class="fg"><label>Prénom</label><input type="text" name="admin_first_name" value="Admin"></div>
            <div class="fg"><label>Nom</label><input type="text" name="admin_last_name"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Email admin *</label><input type="email" name="admin_email" required></div>
            <div class="fg"><label>Mot de passe *</label><input type="password" name="admin_password" required minlength="8"></div>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Créer le cabinet</button>
    </div>
    </form>
</div>
</div>
