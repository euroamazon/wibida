<div style="padding:25px;max-width:1200px;margin:0 auto;">

    <a href="/clients" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour à la liste</a>

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:15px;margin:10px 0 25px 0;">
        <div>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">
                <?= $client['type'] === 'personne_physique' ? '👤' : '🏢' ?>
                <?= e($client['name']) ?>
                <?php if ($client['status'] === 'inactive'): ?>
                    <span style="background:#eaf0f0;color:#888;padding:3px 10px;border-radius:14px;font-size:.7rem;vertical-align:middle;">Inactif</span>
                <?php endif; ?>
            </h1>
            <p style="color:var(--text-light);margin:0;font-size:.88rem;">
                <span style="font-family:monospace;"><?= e($client['ref']) ?></span>
                <?php if (!empty($client['sector'])): ?> · <?= e($client['sector']) ?><?php endif; ?>
            </p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if (!empty($objectiveProgress)): ?>
            <a href="#section-objectif" style="padding:8px 16px;background:#fff;color:#155059;border:1px solid #b6c4c4;text-decoration:none;border-radius:6px;font-size:.85rem;font-weight:500;">
                🎯 Voir objectif
            </a>
            <?php endif; ?>
            <?php if (!empty($rentabilite)): ?>
            <a href="#section-rentabilite" style="padding:8px 16px;background:#fff;color:#1f9d6b;border:1px solid #8fe0bb;text-decoration:none;border-radius:6px;font-size:.85rem;font-weight:500;">
                💰 Voir rentabilité
            </a>
            <?php endif; ?>
            <a href="/clients/form?id=<?= (int)$client['id'] ?>" style="padding:8px 16px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-size:.85rem;font-weight:500;">
                ✏️ Modifier
            </a>
        </div>
    </div>

    <!-- Grid : fiche + portail -->
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:20px;">

        <!-- Bloc Fiche -->
        <div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h2 style="font-size:1.05rem;color:var(--navy);margin:0 0 15px 0;padding-bottom:8px;border-bottom:2px solid var(--gold);">📋 Informations</h2>

            <?php
            $rows = [
                'ICE'           => $client['ice'] ?? '',
                'RC'            => $client['rc'] ?? '',
                'Contact'       => $client['contact_name'] ?? '',
                'Email'         => $client['email'] ?? '',
                'Téléphone'     => $client['phone'] ?? '',
                'Adresse'       => $client['address'] ?? '',
                'Ville'         => $client['city'] ?? '',
            ];
            ?>
            <table style="width:100%;border-collapse:collapse;">
                <?php foreach ($rows as $label => $value): ?>
                    <?php if (!empty($value)): ?>
                    <tr style="border-bottom:1px solid #eaf0f0;">
                        <td style="padding:8px 0;color:var(--text-light);font-size:.82rem;width:130px;vertical-align:top;"><?= e($label) ?></td>
                        <td style="padding:8px 0;color:var(--navy);font-size:.88rem;"><?= e($value) ?></td>
                    </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </table>

            <?php if (!empty($client['notes'])): ?>
            <div style="margin-top:15px;padding-top:15px;border-top:1px solid #eaf0f0;">
                <div style="font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:5px;">📝 Notes</div>
                <div style="color:var(--text-light);font-size:.85rem;white-space:pre-wrap;"><?= e($client['notes']) ?></div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Bloc Accès Portail -->
        <div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h2 style="font-size:1.05rem;color:var(--navy);margin:0 0 15px 0;padding-bottom:8px;border-bottom:2px solid var(--gold);">🌐 Portail client</h2>

            <?php if ($portalUser): ?>
                <!-- Compte actif -->
                <div style="background:#e6f6ef;color:#15663f;padding:12px;border-radius:10px;margin-bottom:12px;">
                    <div style="font-weight:600;margin-bottom:4px;">✅ Compte portail actif</div>
                    <div style="font-size:.82rem;">
                        <strong>Email :</strong> <?= e($portalUser['email']) ?><br>
                        <strong>Rôle :</strong> <?= e($portalUser['role_label'] ?? 'Client') ?><br>
                        <strong>Statut :</strong> <?= e($portalUser['status']) ?>
                    </div>
                </div>

                <a href="/parametrage/users" style="display:block;text-align:center;padding:8px;background:#eaf0f0;color:var(--navy);text-decoration:none;border-radius:6px;font-size:.82rem;">
                    Gérer les comptes utilisateurs
                </a>

            <?php elseif (!empty($client['email'])): ?>
                <!-- Pas de compte → proposer de créer -->
                <div style="background:#fdf3dd;color:#c98a1e;padding:12px;border-radius:10px;margin-bottom:12px;">
                    <div style="font-weight:600;margin-bottom:4px;">⏳ Aucun compte portail</div>
                    <div style="font-size:.82rem;">
                        Ce client n'a pas encore accès au portail.
                        Créez un compte pour qu'il puisse déposer ses documents.
                    </div>
                </div>

                <form method="POST" action="/clients/create-portal" data-confirm="Créer un compte portail pour <?= e($client['email']) ?> ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= (int)$client['id'] ?>">
                    <button type="submit" style="width:100%;padding:10px;background:var(--gold);color:var(--navy);border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.88rem;">
                        ➕ Créer le compte portail
                    </button>
                </form>
                <p style="font-size:.72rem;color:var(--text-light);text-align:center;margin-top:8px;">
                    Un mot de passe temporaire sera généré
                </p>

            <?php else: ?>
                <!-- Pas d'email -->
                <div style="background:#fce9e7;color:#e0564a;padding:12px;border-radius:10px;">
                    <div style="font-weight:600;margin-bottom:4px;">❌ Email manquant</div>
                    <div style="font-size:.82rem;">
                        Pour créer un accès portail, ce client doit d'abord avoir un email renseigné.
                    </div>
                </div>
                <a href="/clients/form?id=<?= (int)$client['id'] ?>" style="display:block;margin-top:10px;text-align:center;padding:8px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-size:.82rem;">
                    ✏️ Ajouter un email
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Dossiers -->
    <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:20px;">
        <div style="padding:12px 20px;border-bottom:1px solid #eaf0f0;display:flex;justify-content:space-between;align-items:center;">
            <h2 style="margin:0;font-size:1.05rem;color:var(--navy);">📁 Dossiers (<?= count($dossiers) ?>)</h2>
            <a href="/dossiers" style="padding:6px 12px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-size:.78rem;">➕ Nouveau dossier</a>
        </div>
        <?php if (empty($dossiers)): ?>
            <div style="padding:30px;text-align:center;color:var(--text-light);font-size:.88rem;">
                Aucun dossier pour ce client.
            </div>
        <?php else: ?>
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#f4f7f7;">
                    <th style="padding:8px 16px;text-align:left;font-size:.78rem;color:var(--text-light);font-weight:600;">Référence</th>
                    <th style="padding:8px 16px;text-align:left;font-size:.78rem;color:var(--text-light);font-weight:600;">Intitulé</th>
                    <th style="padding:8px 16px;text-align:left;font-size:.78rem;color:var(--text-light);font-weight:600;">Statut</th>
                    <th style="padding:8px 16px;text-align:right;font-size:.78rem;color:var(--text-light);font-weight:600;"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dossiers as $d): ?>
                <tr style="border-top:1px solid #eaf0f0;">
                    <td style="padding:10px 16px;font-family:monospace;font-size:.82rem;"><?= e($d['ref']) ?></td>
                    <td style="padding:10px 16px;font-size:.85rem;"><?= e($d['label']) ?></td>
                    <td style="padding:10px 16px;"><span style="background:#e6f1f9;color:#2d7fb8;padding:2px 8px;border-radius:10px;font-size:.72rem;"><?= e($d['status'] ?? '') ?></span></td>
                    <td style="padding:10px 16px;text-align:right;">
                        <a href="/dossiers/show?id=<?= (int)$d['id'] ?>" style="color:var(--navy);font-size:.8rem;">Voir →</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Factures récentes -->
    <?php if (!empty($factures)): ?>
    <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <div style="padding:12px 20px;border-bottom:1px solid #eaf0f0;">
            <h2 style="margin:0;font-size:1.05rem;color:var(--navy);">💰 Factures récentes</h2>
        </div>
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#f4f7f7;">
                    <th style="padding:8px 16px;text-align:left;font-size:.78rem;color:var(--text-light);font-weight:600;">Référence</th>
                    <th style="padding:8px 16px;text-align:left;font-size:.78rem;color:var(--text-light);font-weight:600;">Dossier</th>
                    <th style="padding:8px 16px;text-align:right;font-size:.78rem;color:var(--text-light);font-weight:600;">Montant TTC</th>
                    <th style="padding:8px 16px;text-align:left;font-size:.78rem;color:var(--text-light);font-weight:600;">Date</th>
                    <th style="padding:8px 16px;text-align:center;font-size:.78rem;color:var(--text-light);font-weight:600;">Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($factures as $f): ?>
                <tr style="border-top:1px solid #eaf0f0;">
                    <td style="padding:10px 16px;font-family:monospace;font-size:.82rem;"><?= e($f['ref']) ?></td>
                    <td style="padding:10px 16px;font-size:.82rem;"><?= e($f['dossier_ref'] ?? '—') ?></td>
                    <td style="padding:10px 16px;text-align:right;font-size:.85rem;font-weight:600;"><?= formatMoney($f['total_ttc']) ?></td>
                    <td style="padding:10px 16px;font-size:.82rem;color:var(--text-light);"><?= formatDate($f['date_emission']) ?></td>
                    <td style="padding:10px 16px;text-align:center;"><span style="background:#e6f1f9;color:#2d7fb8;padding:2px 8px;border-radius:10px;font-size:.7rem;"><?= e($f['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php
    // Lot 2 Chantier 9 — Section Objectif (avant Rentabilité pour visibilité)
    if (!empty($objectiveProgress)) {
        include __DIR__ . '/_objectif_section.php';
    }
    // Lot 3 Chantier 8 — Section Rentabilité
    if (!empty($rentabilite)) {
        include __DIR__ . '/_rentabilite_section.php';
    }
    ?>

</div>
