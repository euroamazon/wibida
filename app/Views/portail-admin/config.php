<div style="padding:25px;max-width:1000px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:25px;">
        <a href="/portail-admin" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour aux dossiers</a>
        <h1 style="font-size:1.6rem;color:var(--navy);margin:8px 0 6px 0;">
            ⚙️ Configuration — <?= e($dossier['ref']) ?> · <?= e($dossier['label']) ?>
        </h1>
        <p style="color:var(--text-light);margin:0;font-size:.9rem;">
            Client : <strong><?= e($dossier['client_name'] ?? 'N/A') ?></strong>
        </p>
    </div>

    <!-- Formulaire configuration -->
    <form method="POST" action="/portail-admin/config/save" style="background:#fff;border-radius:10px;padding:25px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:20px;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="dossier_id" value="<?= (int)$dossier['id'] ?>">

        <!-- Section TVA -->
        <div style="margin-bottom:25px;">
            <h2 style="font-size:1.05rem;color:var(--navy);margin:0 0 12px 0;padding-bottom:8px;border-bottom:2px solid var(--gold);">
                💰 TVA
            </h2>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div>
                    <label style="display:block;font-weight:600;color:var(--navy);font-size:.88rem;margin-bottom:8px;">Périodicité TVA</label>
                    <select name="tva_frequency" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                        <option value="monthly"   <?= ($config['tva_frequency'] ?? '') === 'monthly'   ? 'selected' : '' ?>>📅 Mensuelle (CA &gt; 2 MDH)</option>
                        <option value="quarterly" <?= ($config['tva_frequency'] ?? '') === 'quarterly' ? 'selected' : '' ?>>📆 Trimestrielle (CA 1-2 MDH)</option>
                        <option value="none"       <?= ($config['tva_frequency'] ?? '') === 'none'       ? 'selected' : '' ?>>❌ Pas de TVA (régime spécial)</option>
                    </select>
                </div>

                <div>
                    <label style="display:block;font-weight:600;color:var(--navy);font-size:.88rem;margin-bottom:8px;">Jours après fin période</label>
                    <input type="number" name="deadline_day_after" value="<?= (int)($config['deadline_day_after'] ?? 15) ?>"
                           min="1" max="60" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                    <div style="font-size:.72rem;color:var(--text-light);margin-top:4px;">
                        Ex: 15 = deadline le 15 du mois suivant (standard Maroc)
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Bilan + Social + Stocks -->
        <div style="margin-bottom:25px;">
            <h2 style="font-size:1.05rem;color:var(--navy);margin:0 0 12px 0;padding-bottom:8px;border-bottom:2px solid var(--gold);">
                📊 Autres volets
            </h2>

            <div style="display:grid;grid-template-columns:repeat(3, 1fr);gap:15px;">
                <label style="display:flex;align-items:center;gap:10px;padding:12px;background:#f4f7f7;border-radius:10px;cursor:pointer;border:2px solid <?= !empty($config['has_bilan']) ? 'var(--success)' : 'transparent' ?>;">
                    <input type="checkbox" name="has_bilan" value="1" <?= !empty($config['has_bilan']) ? 'checked' : '' ?> style="width:18px;height:18px;">
                    <div>
                        <div style="font-weight:600;color:var(--navy);font-size:.9rem;">📊 Bilan annuel</div>
                        <div style="font-size:.75rem;color:var(--text-light);">Comptes annuels</div>
                    </div>
                </label>

                <label style="display:flex;align-items:center;gap:10px;padding:12px;background:#f4f7f7;border-radius:10px;cursor:pointer;border:2px solid <?= !empty($config['has_social']) ? 'var(--success)' : 'transparent' ?>;">
                    <input type="checkbox" name="has_social" value="1" <?= !empty($config['has_social']) ? 'checked' : '' ?> style="width:18px;height:18px;">
                    <div>
                        <div style="font-weight:600;color:var(--navy);font-size:.9rem;">👥 Social / Paie</div>
                        <div style="font-size:.75rem;color:var(--text-light);">Si salariés</div>
                    </div>
                </label>

                <label style="display:flex;align-items:center;gap:10px;padding:12px;background:#f4f7f7;border-radius:10px;cursor:pointer;border:2px solid <?= !empty($config['has_stocks']) ? 'var(--success)' : 'transparent' ?>;">
                    <input type="checkbox" name="has_stocks" value="1" <?= !empty($config['has_stocks']) ? 'checked' : '' ?> style="width:18px;height:18px;">
                    <div>
                        <div style="font-weight:600;color:var(--navy);font-size:.9rem;">📦 Stocks</div>
                        <div style="font-size:.75rem;color:var(--text-light);">Activité avec stock</div>
                    </div>
                </label>
            </div>
        </div>

        <!-- Secteur + Auto -->
        <div style="margin-bottom:25px;display:grid;grid-template-columns:1fr 1fr;gap:20px;">
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.88rem;margin-bottom:8px;">Secteur d'activité</label>
                <select name="sector" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                    <option value="">— Non spécifié —</option>
                    <?php foreach (['commerce' => 'Commerce', 'services' => 'Services', 'btp' => 'BTP / Bâtiment', 'industrie' => 'Industrie', 'sante' => 'Santé', 'transport' => 'Transport', 'it' => 'Informatique / Tech', 'restauration' => 'Restauration', 'immobilier' => 'Immobilier', 'autre' => 'Autre'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= ($config['sector'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
                <div style="font-size:.72rem;color:var(--text-light);margin-top:4px;">
                    Utile pour suggérer les catégories pertinentes
                </div>
            </div>

            <div>
                <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;background:#f4f7f7;border-radius:10px;cursor:pointer;border:2px solid <?= !empty($config['auto_create_periods']) ? 'var(--success)' : 'transparent' ?>;margin-top:24px;">
                    <input type="checkbox" name="auto_create_periods" value="1" <?= !empty($config['auto_create_periods']) ? 'checked' : '' ?> style="width:18px;height:18px;">
                    <div>
                        <div style="font-weight:600;color:var(--navy);font-size:.88rem;">🔄 Créer les périodes automatiquement</div>
                        <div style="font-size:.72rem;color:var(--text-light);">Ouvre chaque mois/trimestre/année sans intervention</div>
                    </div>
                </label>
            </div>
        </div>

        <!-- Actions -->
        <div style="display:flex;justify-content:flex-end;gap:10px;border-top:1px solid #eaf0f0;padding-top:20px;">
            <a href="/portail-admin" style="padding:10px 20px;background:#eaf0f0;color:#555;text-decoration:none;border-radius:6px;font-size:.9rem;">Annuler</a>
            <button type="submit" style="padding:10px 24px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">
                💾 Enregistrer la configuration
            </button>
        </div>
    </form>

    <!-- Aperçu catégories applicables -->
    <div style="background:#fff;border-radius:10px;padding:25px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <h2 style="font-size:1.05rem;color:var(--navy);margin:0 0 15px 0;padding-bottom:8px;border-bottom:2px solid var(--gold);">
            📑 Catégories qui seront demandées
        </h2>

        <?php if (empty($categoriesByVolet)): ?>
            <p style="color:var(--text-light);">Aucune catégorie disponible.</p>
        <?php else: ?>
            <?php foreach ($categoriesByVolet as $volet => $sections): ?>
                <?php
                $voletLabel = match($volet) {
                    'tva' => '💰 TVA', 'bilan' => '📊 Bilan', 'social' => '👥 Social',
                    'juridique' => '⚖️ Juridique', 'fiscal' => '🏛️ Fiscal', default => $volet
                };
                ?>
                <div style="margin-bottom:18px;">
                    <div style="font-weight:600;color:var(--navy);margin-bottom:8px;"><?= $voletLabel ?></div>
                    <?php foreach ($sections as $section => $cats): ?>
                        <div style="margin-left:15px;margin-bottom:8px;">
                            <div style="font-size:.82rem;color:var(--text-light);font-weight:500;margin-bottom:4px;"><?= e($section) ?></div>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                <?php foreach ($cats as $cat): ?>
                                <span style="background:#eaf0f0;color:var(--navy);padding:4px 10px;border-radius:14px;font-size:.78rem;">
                                    <?= $cat['icon'] ?> <?= e($cat['label']) ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div style="margin-top:15px;padding-top:15px;border-top:1px solid #eaf0f0;text-align:right;">
            <a href="/portail-admin/categories?client_id=<?= (int)($dossier['client_id'] ?? 0) ?>"
               style="font-size:.85rem;color:var(--navy);">
                ➕ Ajouter une catégorie spécifique à ce client →
            </a>
        </div>
    </div>

</div>
