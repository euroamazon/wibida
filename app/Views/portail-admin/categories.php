<div style="padding:25px;max-width:1200px;margin:0 auto;">

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:25px;flex-wrap:wrap;gap:15px;">
        <div>
            <a href="/portail-admin" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour aux dossiers</a>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:8px 0 6px 0;">📑 Catégories de documents</h1>
            <p style="color:var(--text-light);margin:0;font-size:.9rem;">
                <?php if ($clientId): ?>
                    Catégories spécifiques au client sélectionné (s'ajoutent aux catégories globales).
                <?php else: ?>
                    Catalogue complet des catégories de documents que vous demandez à vos clients.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Filtre client -->
    <form method="GET" action="/portail-admin/categories" style="background:#fff;border-radius:10px;padding:15px 20px;margin-bottom:20px;box-shadow:0 2px 6px rgba(0,0,0,.04);display:flex;align-items:center;gap:12px;">
        <label style="font-size:.88rem;color:var(--navy);font-weight:500;">Filtrer par client :</label>
        <select name="client_id" onchange="this.form.submit()" style="flex:1;padding:8px 10px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;">
            <option value="">🌐 Catégories globales (tous clients)</option>
            <?php foreach ($clients as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $clientId == $c['id'] ? 'selected' : '' ?>>🏢 <?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" style="padding:8px 16px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.85rem;cursor:pointer;">Filtrer</button>
    </form>

    <!-- Formulaire ajout catégorie -->
    <details style="background:#fff;border-radius:10px;padding:15px 20px;margin-bottom:20px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
        <summary style="cursor:pointer;font-weight:600;color:var(--navy);padding:5px 0;">➕ Ajouter une nouvelle catégorie</summary>
        <form method="POST" action="/portail-admin/categories/add" style="margin-top:15px;">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <?php if ($clientId): ?>
                <input type="hidden" name="client_id" value="<?= (int)$clientId ?>">
                <div style="background:#e6f1f9;padding:10px;border-radius:6px;margin-bottom:15px;font-size:.85rem;color:#155059;">
                    ℹ️ Cette catégorie sera spécifique au client sélectionné.
                </div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 2fr 1fr 1fr;gap:10px;margin-bottom:12px;">
                <div>
                    <label style="display:block;font-size:.78rem;color:var(--text-light);margin-bottom:4px;">Code (unique)</label>
                    <input type="text" name="code" required placeholder="ex: situations_btp" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
                </div>
                <div>
                    <label style="display:block;font-size:.78rem;color:var(--text-light);margin-bottom:4px;">Libellé affiché *</label>
                    <input type="text" name="label" required placeholder="ex: Situations de travaux" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
                </div>
                <div>
                    <label style="display:block;font-size:.78rem;color:var(--text-light);margin-bottom:4px;">Section</label>
                    <input type="text" name="section" placeholder="ex: Ventes" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
                </div>
                <div>
                    <label style="display:block;font-size:.78rem;color:var(--text-light);margin-bottom:4px;">Icône</label>
                    <input type="text" name="icon" maxlength="2" value="📄" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;text-align:center;">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr auto;gap:10px;align-items:end;">
                <div>
                    <label style="display:block;font-size:.78rem;color:var(--text-light);margin-bottom:4px;">Volet</label>
                    <select name="volet" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
                        <option value="tva">💰 TVA</option>
                        <option value="bilan">📊 Bilan</option>
                        <option value="social">👥 Social</option>
                        <option value="juridique">⚖️ Juridique</option>
                        <option value="fiscal">🏛️ Fiscal</option>
                        <option value="autre">📎 Autre</option>
                    </select>
                </div>
                <button type="submit" style="padding:10px 20px;background:var(--gold);color:var(--navy);border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">
                    ✓ Ajouter
                </button>
            </div>
        </form>
    </details>

    <!-- Tableau des catégories -->
    <?php if (empty($grouped)): ?>
        <div style="background:#fff;border-radius:10px;padding:40px;text-align:center;color:var(--text-light);box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:2.5rem;margin-bottom:10px;">📑</div>
            <p>Aucune catégorie <?= $clientId ? 'spécifique pour ce client' : '' ?>.</p>
        </div>
    <?php else: ?>
        <?php foreach ($grouped as $volet => $sections): ?>
            <?php
            $voletLabel = match($volet) {
                'tva' => '💰 TVA', 'bilan' => '📊 Bilan', 'social' => '👥 Social',
                'juridique' => '⚖️ Juridique', 'fiscal' => '🏛️ Fiscal', default => ucfirst($volet)
            };
            ?>
            <div style="background:#fff;border-radius:10px;margin-bottom:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden;">
                <div style="padding:12px 20px;background:var(--navy);color:#fff;font-weight:600;"><?= $voletLabel ?></div>

                <?php foreach ($sections as $section => $cats): ?>
                <div style="padding:10px 20px;border-top:1px solid #eaf0f0;">
                    <div style="font-weight:600;color:var(--text-light);font-size:.8rem;margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px;"><?= e($section) ?></div>

                    <?php foreach ($cats as $cat): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-top:1px solid #f4f7f7;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span style="font-size:1.2rem;"><?= $cat['icon'] ?></span>
                            <div>
                                <div style="font-weight:500;color:var(--navy);font-size:.9rem;">
                                    <?= e($cat['label']) ?>
                                    <?php if ($cat['is_system']): ?>
                                        <span style="background:#eaf0f0;color:#888;padding:1px 6px;border-radius:10px;font-size:.65rem;margin-left:4px;">Système</span>
                                    <?php else: ?>
                                        <span style="background:#e6f6ef;color:#1f9d6b;padding:1px 6px;border-radius:10px;font-size:.65rem;margin-left:4px;">Personnalisé</span>
                                    <?php endif; ?>
                                    <?php if (!empty($cat['client_name'])): ?>
                                        <span style="background:#e6f1f9;color:#2d7fb8;padding:1px 6px;border-radius:10px;font-size:.65rem;margin-left:4px;">Client : <?= e($cat['client_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="color:var(--text-light);font-size:.75rem;"><code><?= e($cat['code']) ?></code><?php if (!empty($cat['description'])): ?> · <?= e($cat['description']) ?><?php endif; ?></div>
                            </div>
                        </div>

                        <form method="POST" action="/portail-admin/categories/toggle" style="margin:0;">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <button type="submit" style="padding:4px 10px;background:<?= $cat['is_active'] ? '#e6f6ef' : '#fce9e7' ?>;color:<?= $cat['is_active'] ? '#1f9d6b' : '#e0564a' ?>;border:0;border-radius:14px;font-size:.72rem;cursor:pointer;font-weight:500;">
                                <?= $cat['is_active'] ? '✓ Active' : '✕ Inactive' ?>
                            </button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>
