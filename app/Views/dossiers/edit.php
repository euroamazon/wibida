<div style="padding:25px;max-width:900px;margin:0 auto;">

    <a href="/dossiers/show?id=<?= (int)$dossier['id'] ?>" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour au dossier</a>

    <h1 style="font-size:1.5rem;color:var(--navy);margin:10px 0 20px 0;">
        ✏️ Modifier — <?= e($dossier['ref']) ?> · <?= e($dossier['label']) ?>
    </h1>

    <form method="POST" action="/dossiers/update" style="background:#fff;border-radius:10px;padding:25px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= (int)$dossier['id'] ?>">

        <!-- Référence (lecture seule) -->
        <div style="margin-bottom:15px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Référence</label>
            <div style="padding:10px;background:#eaf0f0;border-radius:6px;font-family:monospace;color:var(--text-light);">
                <?= e($dossier['ref']) ?>
                <span style="font-size:.72rem;">(non modifiable)</span>
            </div>
        </div>

        <!-- Intitulé -->
        <div style="margin-bottom:20px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Intitulé du dossier *</label>
            <input type="text" name="label" required value="<?= e($dossier['label']) ?>"
                   style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.95rem;">
        </div>

        <!-- Client + Responsable -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:20px;">
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Client *</label>
                <select name="client_id" required style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($clients as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (int)$dossier['client_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Responsable</label>
                <select name="responsable_id" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                    <option value="">— Aucun —</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= (int)($dossier['responsable_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>>
                        <?= e($u['first_name'] . ' ' . $u['last_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Secteur + Statut -->
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:15px;margin-bottom:20px;">
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Secteur d'activité</label>
                <input type="text" name="sector" value="<?= e($dossier['sector'] ?? '') ?>"
                       placeholder="Ex: Commerce, BTP, Services..."
                       style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
            </div>
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Statut</label>
                <select name="status" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                    <?php foreach (['actif' => '🟢 Actif', 'en_cours' => '🟡 En cours', 'en_attente' => '⏸ En attente', 'termine' => '✅ Terminé', 'archive' => '🗄 Archivé'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= ($dossier['status'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Notes -->
        <div style="margin-bottom:25px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Notes internes</label>
            <textarea name="notes" rows="4"
                      placeholder="Informations complémentaires sur ce dossier..."
                      style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;resize:vertical;"><?= e($dossier['notes'] ?? '') ?></textarea>
        </div>

        <!-- ============================================================ -->
        <!-- FORFAITS DE FACTURATION -->
        <!-- ============================================================ -->
        <div style="margin-bottom:25px;padding:18px 20px;background:linear-gradient(135deg,#fdf3dd 0%,#fdf3dd 100%);border-left:4px solid #e0a82e;border-radius:6px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;flex-wrap:wrap;gap:8px;">
                <div>
                    <h3 style="margin:0 0 4px;color:var(--navy);font-size:1rem;">💰 Forfaits de facturation</h3>
                    <p style="margin:0;color:#666;font-size:.78rem;">
                        Montants HT pré-remplis lors de la génération de facture depuis une période production validée.
                        Laissez à <strong>0</strong> pour saisir au cas par cas.
                    </p>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;">
                <!-- Forfait TVA -->
                <div>
                    <label style="display:block;font-weight:600;color:var(--navy);font-size:.82rem;margin-bottom:5px;">
                        💸 TVA (par déclaration)
                    </label>
                    <div style="position:relative;">
                        <input type="number" name="forfait_tva" step="0.01" min="0"
                               value="<?= e((string)($dossier['forfait_tva'] ?? '0')) ?>"
                               style="width:100%;padding:9px 50px 9px 10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;text-align:right;">
                        <span style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#888;font-size:.8rem;font-weight:600;">MAD</span>
                    </div>
                    <small style="color:#888;font-size:.7rem;display:block;margin-top:3px;">Mensuel ou trimestriel</small>
                </div>

                <!-- Forfait Bilan -->
                <div>
                    <label style="display:block;font-weight:600;color:var(--navy);font-size:.82rem;margin-bottom:5px;">
                        📊 Bilan (annuel)
                    </label>
                    <div style="position:relative;">
                        <input type="number" name="forfait_bilan" step="0.01" min="0"
                               value="<?= e((string)($dossier['forfait_bilan'] ?? '0')) ?>"
                               style="width:100%;padding:9px 50px 9px 10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;text-align:right;">
                        <span style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#888;font-size:.8rem;font-weight:600;">MAD</span>
                    </div>
                    <small style="color:#888;font-size:.7rem;display:block;margin-top:3px;">Établissement bilan annuel</small>
                </div>

                <!-- Forfait Social -->
                <div>
                    <label style="display:block;font-weight:600;color:var(--navy);font-size:.82rem;margin-bottom:5px;">
                        👥 Social (par période)
                    </label>
                    <div style="position:relative;">
                        <input type="number" name="forfait_social" step="0.01" min="0"
                               value="<?= e((string)($dossier['forfait_social'] ?? '0')) ?>"
                               style="width:100%;padding:9px 50px 9px 10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;text-align:right;">
                        <span style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#888;font-size:.8rem;font-weight:600;">MAD</span>
                    </div>
                    <small style="color:#888;font-size:.7rem;display:block;margin-top:3px;">Paie, CNSS, déclarations</small>
                </div>

                <!-- Forfait Autre -->
                <div>
                    <label style="display:block;font-weight:600;color:var(--navy);font-size:.82rem;margin-bottom:5px;">
                        📁 Autre (par défaut)
                    </label>
                    <div style="position:relative;">
                        <input type="number" name="forfait_autre" step="0.01" min="0"
                               value="<?= e((string)($dossier['forfait_autre'] ?? '0')) ?>"
                               style="width:100%;padding:9px 50px 9px 10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;text-align:right;">
                        <span style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#888;font-size:.8rem;font-weight:600;">MAD</span>
                    </div>
                    <small style="color:#888;font-size:.7rem;display:block;margin-top:3px;">Conseil, audit, mission ponctuelle</small>
                </div>

                <!-- Taux TVA appliqué -->
                <div>
                    <label style="display:block;font-weight:600;color:var(--navy);font-size:.82rem;margin-bottom:5px;">
                        📐 Taux TVA appliqué
                    </label>
                    <div style="position:relative;">
                        <input type="number" name="forfait_tva_rate" step="0.01" min="0" max="100"
                               value="<?= e((string)($dossier['forfait_tva_rate'] ?? '20')) ?>"
                               style="width:100%;padding:9px 50px 9px 10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;text-align:right;">
                        <span style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#888;font-size:.8rem;font-weight:600;">%</span>
                    </div>
                    <small style="color:#888;font-size:.7rem;display:block;margin-top:3px;">20% standard au Maroc</small>
                </div>
            </div>

            <div style="margin-top:14px;padding:10px 14px;background:#fff;border-radius:6px;border-left:3px solid #2d7fb8;">
                <small style="color:#155059;font-size:.78rem;line-height:1.5;">
                    💡 <strong>Comment ça marche :</strong> quand un collaborateur valide une période de production (ex: TVA Janvier 2026),
                    il pourra générer la facture en 1 clic avec le forfait correspondant pré-rempli.
                    Le montant reste modifiable avant validation.
                </small>
            </div>
        </div>

        <!-- Actions -->
        <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid #eaf0f0;padding-top:20px;">
            <a href="/dossiers/show?id=<?= (int)$dossier['id'] ?>" style="padding:10px 20px;background:#eaf0f0;color:#555;text-decoration:none;border-radius:6px;font-size:.9rem;">Annuler</a>
            <button type="submit" style="padding:10px 28px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">
                💾 Enregistrer les modifications
            </button>
        </div>
    </form>
</div>

<!-- ============================================================ -->
<!-- CHANTIER 2 — CONFIGURATION FISCALE (formulaire séparé) -->
<!-- ============================================================ -->
<div id="fiscal-config" style="background:#fff;border-radius:10px;padding:25px;margin:20px 0;box-shadow:0 2px 8px rgba(0,0,0,.06);">
    <div style="margin-bottom:18px;">
        <h2 style="margin:0 0 6px;color:var(--navy);font-size:1.15rem;">⚙️ Configuration fiscale</h2>
        <p style="margin:0;color:#666;font-size:.85rem;">
            Détermine quelles périodes sont créées automatiquement chaque mois pour ce dossier
            (TVA, Bilan, Social) et avec quelles dates limites.
        </p>
    </div>

    <form method="POST" action="/dossiers/update-config">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= (int)$dossier['id'] ?>">

        <!-- Activation auto-génération -->
        <div style="margin-bottom:20px;padding:14px 18px;background:<?= !empty($config['auto_create_periods']) ? '#e6f6ef' : '#fce9e7' ?>;border-left:4px solid <?= !empty($config['auto_create_periods']) ? '#1f9d6b' : '#e0564a' ?>;border-radius:6px;">
            <label style="display:flex;align-items:center;gap:12px;cursor:pointer;">
                <input type="checkbox" name="auto_create_periods" value="1" <?= !empty($config['auto_create_periods']) ? 'checked' : '' ?>
                       style="width:18px;height:18px;cursor:pointer;flex-shrink:0;">
                <div>
                    <div style="font-weight:700;color:var(--navy);font-size:.95rem;">
                        Auto-génération des périodes activée
                    </div>
                    <div style="color:#666;font-size:.8rem;margin-top:2px;">
                        Si activée, les périodes (TVA, Bilan, Social) seront créées automatiquement chaque mois
                        selon la configuration ci-dessous.
                    </div>
                </div>
            </label>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;margin-bottom:20px;">
            <!-- TVA -->
            <div style="padding:14px;border:1px solid #dde6e6;border-radius:10px;background:#f4f7f7;">
                <label style="display:block;font-weight:700;color:#155059;font-size:.85rem;margin-bottom:8px;">
                    💰 Fréquence TVA
                </label>
                <select name="tva_frequency" style="width:100%;padding:9px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;background:#fff;" id="tva_freq_input">
                    <option value="monthly"   <?= ($config['tva_frequency'] ?? 'monthly') === 'monthly'   ? 'selected' : '' ?>>📅 Mensuelle (standard)</option>
                    <option value="quarterly" <?= ($config['tva_frequency'] ?? '') === 'quarterly' ? 'selected' : '' ?>>📆 Trimestrielle</option>
                    <option value="none"      <?= ($config['tva_frequency'] ?? '') === 'none'      ? 'selected' : '' ?>>— Pas de TVA</option>
                </select>
                <small style="color:#888;font-size:.74rem;display:block;margin-top:5px;">
                    La plupart des PME au Maroc sont en TVA mensuelle.
                </small>

                <!-- Premier mois (utile uniquement en trimestriel) -->
                <div id="tva_first_month_block" style="margin-top:10px;<?= ($config['tva_frequency'] ?? '') !== 'quarterly' ? 'display:none;' : '' ?>">
                    <label style="display:block;font-weight:600;color:#444;font-size:.78rem;margin-bottom:4px;">
                        Premier mois du cycle trimestriel
                    </label>
                    <select name="tva_first_month" style="width:100%;padding:7px 9px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;background:#fff;">
                        <option value="1" <?= (int)($config['tva_first_month'] ?? 1) === 1 ? 'selected' : '' ?>>Janvier (T1=Jan-Mar)</option>
                        <option value="2" <?= (int)($config['tva_first_month'] ?? 1) === 2 ? 'selected' : '' ?>>Février (T1=Fév-Avr)</option>
                        <option value="3" <?= (int)($config['tva_first_month'] ?? 1) === 3 ? 'selected' : '' ?>>Mars (T1=Mars-Mai)</option>
                    </select>
                </div>
            </div>

            <!-- Bilan / Social / Stocks -->
            <div style="padding:14px;border:1px solid #dde6e6;border-radius:10px;background:#f4f7f7;">
                <label style="display:block;font-weight:700;color:#e0a82e;font-size:.85rem;margin-bottom:10px;">
                    📦 Volets actifs
                </label>
                <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;cursor:pointer;font-size:.86rem;">
                    <input type="checkbox" name="has_bilan" value="1" <?= !empty($config['has_bilan']) ? 'checked' : '' ?> style="width:16px;height:16px;cursor:pointer;">
                    <span>📊 <strong>Bilan annuel</strong> (déclaration résultats)</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;cursor:pointer;font-size:.86rem;">
                    <input type="checkbox" name="has_social" value="1" <?= !empty($config['has_social']) ? 'checked' : '' ?> style="width:16px;height:16px;cursor:pointer;">
                    <span>👥 <strong>Social mensuel</strong> (paie, CNSS)</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.86rem;">
                    <input type="checkbox" name="has_stocks" value="1" <?= !empty($config['has_stocks']) ? 'checked' : '' ?> style="width:16px;height:16px;cursor:pointer;">
                    <span>📚 <strong>Inventaire stocks</strong> (annuel)</span>
                </label>
            </div>

            <!-- Deadline -->
            <div style="padding:14px;border:1px solid #dde6e6;border-radius:10px;background:#f4f7f7;">
                <label style="display:block;font-weight:700;color:#1f9d6b;font-size:.85rem;margin-bottom:8px;">
                    ⏰ Délai limite (J+ jours)
                </label>
                <div style="position:relative;">
                    <input type="number" name="deadline_day_after" min="1" max="31"
                           value="<?= (int)($config['deadline_day_after'] ?? 15) ?>"
                           style="width:100%;padding:9px 80px 9px 12px;border:1px solid #ddd;border-radius:6px;font-size:.95rem;text-align:center;font-weight:600;">
                    <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#888;font-size:.78rem;font-weight:600;">jours après</span>
                </div>
                <small style="color:#888;font-size:.74rem;display:block;margin-top:5px;line-height:1.4;">
                    Date limite = 1<sup>er</sup> du mois suivant + N jours.
                    <br>📌 <strong>TVA</strong> ≈ 20 · <strong>CNSS</strong> ≈ 10
                </small>
            </div>
        </div>

        <!-- Bouton -->
        <div style="display:flex;justify-content:flex-end;gap:10px;border-top:1px solid #eaf0f0;padding-top:16px;">
            <button type="submit" style="padding:10px 22px;background:linear-gradient(135deg,#155059 0%,#155059 100%);color:#fff;border:0;border-radius:6px;font-size:.92rem;font-weight:600;cursor:pointer;">
                ⚙️ Enregistrer la configuration fiscale
            </button>
        </div>
    </form>
</div>

<script>
// Afficher/masquer le bloc "premier mois" selon TVA mensuel/trimestriel
(function() {
    const tvaSelect = document.getElementById('tva_freq_input');
    const firstMonthBlock = document.getElementById('tva_first_month_block');
    if (!tvaSelect || !firstMonthBlock) return;
    tvaSelect.addEventListener('change', function() {
        firstMonthBlock.style.display = this.value === 'quarterly' ? 'block' : 'none';
    });
})();
</script>

