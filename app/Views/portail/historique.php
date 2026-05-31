<!-- Portail : historique -->
<div class="bc">
    <a href="/portail">🏠</a><span class="sep">/</span>
    <a href="/portail">Mon portail</a><span class="sep">/</span>
    <span class="cur">Historique</span>
</div>

<div style="margin-bottom:20px;">
    <h1 style="font-size:1.5rem;color:var(--navy);margin:0 0 4px 0;">📚 Historique des déclarations</h1>
    <p style="color:var(--text-light);margin:0;font-size:.88rem;">
        Toutes vos périodes de déclaration (TVA, Bilan, Social), ordonnées de la plus récente à la plus ancienne.
    </p>
</div>

<?php if (empty($periods)): ?>
    <div class="card" style="padding:40px;text-align:center;">
        <div style="font-size:3rem;margin-bottom:10px;">📭</div>
        <h3 style="color:var(--navy);">Aucune période enregistrée</h3>
        <p style="color:var(--text-light);">Votre historique est vide pour le moment.</p>
    </div>
<?php else: ?>

<div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.05);">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f4f7f7;">
                <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.8rem;color:var(--text-light);">Période</th>
                <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.8rem;color:var(--text-light);">Dossier</th>
                <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.8rem;color:var(--text-light);">Échéance</th>
                <th style="padding:10px 16px;text-align:center;font-weight:600;font-size:.8rem;color:var(--text-light);">Avancement</th>
                <th style="padding:10px 16px;text-align:center;font-weight:600;font-size:.8rem;color:var(--text-light);">Statut</th>
                <th style="padding:10px 16px;text-align:right;font-weight:600;font-size:.8rem;color:var(--text-light);">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($periods as $p):
                $pct = $p['progress']['percentage'];
                $statusLabel = match($p['status']) {
                    'open'       => ['🟡 Ouvert', '#fdf3dd', '#c98a1e'],
                    'collecting' => ['🔵 En collecte', '#e6f1f9', '#2d7fb8'],
                    'complete'   => ['🟢 Complet', '#e6f6ef', '#1f9d6b'],
                    'validated'  => ['✅ Validé', '#e6f6ef', '#15663f'],
                    'closed'     => ['🔒 Clôturé', '#eaf0f0', '#555'],
                    default      => [$p['status'], '#eaf0f0', '#555'],
                };
            ?>
            <tr style="border-top:1px solid #eaf0f0;">
                <td style="padding:12px 16px;">
                    <?php $voletIcon = match($p['volet']) { 'tva' => '💰', 'bilan' => '📊', 'social' => '👥', default => '📄' }; ?>
                    <span style="font-weight:600;color:var(--navy);"><?= $voletIcon ?> <?= e($p['label']) ?></span>
                </td>
                <td style="padding:12px 16px;">
                    <div style="font-size:.85rem;color:var(--navy);"><?= e($p['dossier_ref']) ?></div>
                    <div style="font-size:.75rem;color:var(--text-light);"><?= e($p['dossier_label']) ?></div>
                </td>
                <td style="padding:12px 16px;font-size:.85rem;color:var(--text-light);">
                    <?= !empty($p['deadline']) ? formatDate($p['deadline']) : '—' ?>
                </td>
                <td style="padding:12px 16px;text-align:center;">
                    <div style="display:inline-flex;flex-direction:column;align-items:center;gap:3px;">
                        <div style="width:80px;height:6px;background:#eee;border-radius:6px;overflow:hidden;">
                            <div style="width:<?= $pct ?>%;height:100%;background:<?= $pct >= 100 ? 'var(--success)' : 'var(--gold)' ?>;"></div>
                        </div>
                        <div style="font-size:.72rem;color:var(--text-light);">
                            <?= $p['progress']['received'] ?>/<?= $p['progress']['total'] ?> (<?= $pct ?>%)
                        </div>
                    </div>
                </td>
                <td style="padding:12px 16px;text-align:center;">
                    <span style="background:<?= $statusLabel[1] ?>;color:<?= $statusLabel[2] ?>;padding:3px 10px;border-radius:10px;font-size:.72rem;font-weight:500;white-space:nowrap;">
                        <?= $statusLabel[0] ?>
                    </span>
                </td>
                <td style="padding:12px 16px;text-align:right;">
                    <a href="/portail/depot?period_id=<?= (int)$p['id'] ?>" style="padding:4px 10px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-size:.75rem;">
                        Voir
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div style="background:#eaf0f0;border-radius:10px;padding:12px 16px;margin-top:15px;font-size:.82rem;color:var(--text-light);">
    Affichage des 50 dernières périodes. Contactez votre cabinet pour consulter plus ancien.
</div>

<?php endif; ?>
