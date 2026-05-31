<div style="padding:25px;max-width:1400px;margin:0 auto;">

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:25px;flex-wrap:wrap;gap:15px;">
        <div>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">👥 Clients</h1>
            <p style="color:var(--text-light);margin:0;font-size:.9rem;">
                Gérez votre portefeuille client : coordonnées, ICE, RC, accès portail.
            </p>
        </div>
        <a href="/clients/form" style="padding:10px 18px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:.9rem;">
            ➕ Nouveau client
        </a>
    </div>

    <!-- Stats -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:15px;margin-bottom:20px;">
        <div style="background:#fff;border-radius:10px;padding:15px 18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.72rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:5px;">Total clients</div>
            <div style="font-size:1.6rem;font-weight:700;color:var(--navy);"><?= $stats['total'] ?></div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:15px 18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.72rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:5px;">Actifs</div>
            <div style="font-size:1.6rem;font-weight:700;color:var(--success);"><?= $stats['active'] ?></div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:15px 18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.72rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:5px;">Inactifs</div>
            <div style="font-size:1.6rem;font-weight:700;color:#888;"><?= $stats['inactive'] ?></div>
        </div>
    </div>

    <!-- Filtres / Recherche -->
    <form method="GET" action="/clients" style="background:#fff;border-radius:10px;padding:12px 18px;margin-bottom:20px;box-shadow:0 2px 6px rgba(0,0,0,.04);display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <input type="text" name="search" value="<?= e($search ?? '') ?>"
               placeholder="🔍 Rechercher par nom, ICE, RC, email..."
               style="flex:1;min-width:250px;padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;">

        <select name="status" style="padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;">
            <option value="all"      <?= ($status ?? '') === 'all' ? 'selected' : '' ?>>Tous les statuts</option>
            <option value="active"   <?= ($status ?? '') === 'active' ? 'selected' : '' ?>>Actifs uniquement</option>
            <option value="inactive" <?= ($status ?? '') === 'inactive' ? 'selected' : '' ?>>Inactifs uniquement</option>
        </select>

        <button type="submit" style="padding:8px 16px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.85rem;font-weight:500;cursor:pointer;">Filtrer</button>

        <?php if (!empty($search) || ($status ?? '') !== 'active'): ?>
        <a href="/clients" style="padding:8px 12px;color:var(--text-light);text-decoration:none;font-size:.85rem;">↺ Réinitialiser</a>
        <?php endif; ?>
    </form>

    <!-- Tableau des clients -->
    <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <?php if (empty($clients)): ?>
            <div style="padding:60px 20px;text-align:center;color:var(--text-light);">
                <div style="font-size:3rem;margin-bottom:10px;">👥</div>
                <h3 style="color:var(--navy);margin-bottom:10px;">
                    <?= !empty($search) ? 'Aucun résultat pour cette recherche' : 'Aucun client pour le moment' ?>
                </h3>
                <?php if (empty($search)): ?>
                <p>Commencez par créer votre premier client.</p>
                <a href="/clients/form" style="display:inline-block;margin-top:15px;padding:10px 20px;background:var(--gold);color:var(--navy);text-decoration:none;border-radius:6px;font-weight:600;">
                    ➕ Créer un client
                </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#f4f7f7;">
                    <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.8rem;color:var(--text-light);">Référence</th>
                    <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.8rem;color:var(--text-light);">Nom / Contact</th>
                    <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.8rem;color:var(--text-light);">ICE / RC</th>
                    <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.8rem;color:var(--text-light);">Email / Téléphone</th>
                    <th style="padding:10px 16px;text-align:center;font-weight:600;font-size:.8rem;color:var(--text-light);">Dossiers</th>
                    <th style="padding:10px 16px;text-align:center;font-weight:600;font-size:.8rem;color:var(--text-light);">Portail</th>
                    <th style="padding:10px 16px;text-align:right;font-weight:600;font-size:.8rem;color:var(--text-light);">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                <tr style="border-top:1px solid #eaf0f0;">
                    <td style="padding:12px 16px;">
                        <div style="font-family:monospace;font-size:.78rem;color:var(--text-light);"><?= e($c['ref']) ?></div>
                    </td>
                    <td style="padding:12px 16px;">
                        <div style="font-weight:600;color:var(--navy);font-size:.9rem;">
                            <?= $c['type'] === 'personne_physique' ? '👤' : '🏢' ?>
                            <?= e($c['name']) ?>
                        </div>
                        <?php if (!empty($c['contact_name']) && $c['type'] === 'personne_morale'): ?>
                        <div style="color:var(--text-light);font-size:.75rem;">Contact : <?= e($c['contact_name']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px 16px;font-size:.8rem;">
                        <?php if (!empty($c['ice'])): ?><div>ICE : <?= e($c['ice']) ?></div><?php endif; ?>
                        <?php if (!empty($c['rc'])): ?><div style="color:var(--text-light);">RC : <?= e($c['rc']) ?></div><?php endif; ?>
                    </td>
                    <td style="padding:12px 16px;font-size:.8rem;">
                        <?php if (!empty($c['email'])): ?><div><?= e($c['email']) ?></div><?php endif; ?>
                        <?php if (!empty($c['phone'])): ?><div style="color:var(--text-light);"><?= e($c['phone']) ?></div><?php endif; ?>
                    </td>
                    <td style="padding:12px 16px;text-align:center;">
                        <span style="background:#e6f1f9;color:#2d7fb8;padding:3px 10px;border-radius:10px;font-size:.75rem;font-weight:500;">
                            <?= $c['dossier_count'] ?>
                        </span>
                    </td>
                    <td style="padding:12px 16px;text-align:center;">
                        <?php if ($c['has_portal_user'] > 0): ?>
                            <span style="background:#e6f6ef;color:#1f9d6b;padding:3px 10px;border-radius:10px;font-size:.72rem;">✓ Compte actif</span>
                        <?php elseif (!empty($c['email'])): ?>
                            <span style="background:#fdf3dd;color:#c98a1e;padding:3px 10px;border-radius:10px;font-size:.72rem;">⏳ À créer</span>
                        <?php else: ?>
                            <span style="color:#aaa;font-size:.72rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px 16px;text-align:right;white-space:nowrap;">
                        <a href="/clients/show?id=<?= $c['id'] ?>" style="padding:5px 10px;background:#eaf0f0;color:var(--navy);text-decoration:none;border-radius:6px;font-size:.75rem;margin-right:4px;">
                            👁 Voir
                        </a>
                        <a href="/clients/form?id=<?= $c['id'] ?>" style="padding:5px 10px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-size:.75rem;">
                            ✏️ Éditer
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination (rendu unifié via Pagination::render) -->
        <?= $pagination->render('/clients') ?>

        <?php endif; ?>
    </div>
</div>
