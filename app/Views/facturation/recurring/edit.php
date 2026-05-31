<!-- Édition modèle récurrent -->
<?php
$isCreate = $isCreate ?? false;
$model = $model ?? [];
$items = $items ?? [];
$generatedInvoices = $generatedInvoices ?? [];
?>

<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/facturation">Facturation</a><span class="sep">/</span>
    <a href="/facturation/recurring">Récurrences</a><span class="sep">/</span>
    <span class="cur"><?= $isCreate ? 'Nouveau modèle' : e($model['name'] ?? 'Modèle') ?></span>
</div>

<div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
    <form method="POST" action="/facturation/recurring/store">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <?php if (!$isCreate): ?>
        <input type="hidden" name="id" value="<?= (int)$model['id'] ?>">
        <?php endif; ?>

        <h2 style="margin:0 0 18px;color:var(--navy);font-size:1.4rem;">
            <?= $isCreate ? '➕ Nouveau modèle récurrent' : '🔄 ' . e($model['name']) ?>
        </h2>

        <h4 style="color:var(--navy);">📋 Informations</h4>
        <div class="form-row">
            <div class="fg">
                <label>Nom du modèle <span class="req">*</span></label>
                <input type="text" name="name" required value="<?= e($model['name'] ?? '') ?>"
                       placeholder="Ex: Honoraires mensuels Client X">
            </div>
            <div class="fg">
                <label>Client <span class="req">*</span></label>
                <select name="client_id" id="rec-client" required>
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($clients ?? [] as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)($model['client_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="fg">
                <label>Dossier (optionnel)</label>
                <select name="dossier_id"
                        data-cascade-parent="rec-client"
                        data-cascade-relation="clients_dossiers"
                        data-cascade-allow-empty="1"
                        data-cascade-empty-label="— Aucun —"
                        data-cascade-placeholder="— Choisir un client d'abord —"
                        data-cascade-current="<?= (int)($model['dossier_id'] ?? 0) ?>">
                    <option value="">— Choisir un client d'abord —</option>
                </select>
            </div>
            <div class="fg">
                <label>Objet (apparaît sur la facture)</label>
                <input type="text" name="object_text" value="<?= e($model['object_text'] ?? '') ?>"
                       placeholder="Ex: Prestation de service mensuelle">
            </div>
        </div>

        <h4 style="margin-top:20px;color:var(--navy);">📅 Récurrence</h4>
        <div class="form-row">
            <div class="fg">
                <label>Fréquence <span class="req">*</span></label>
                <select name="frequency">
                    <?php
                    $frequencies = [
                        'weekly'     => 'Hebdomadaire',
                        'monthly'    => 'Mensuelle',
                        'quarterly'  => 'Trimestrielle',
                        'semestrial' => 'Semestrielle',
                        'yearly'     => 'Annuelle',
                    ];
                    $currentFreq = $model['frequency'] ?? 'monthly';
                    foreach ($frequencies as $val => $label):
                    ?>
                    <option value="<?= $val ?>" <?= $currentFreq === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Tous les...</label>
                <input type="number" name="interval_value" min="1" max="12"
                       value="<?= (int)($model['interval_value'] ?? 1) ?>">
                <div class="help-text" style="font-size:.78rem;color:#888;">
                    1 = à chaque période. 2 = tous les 2 (ex: bi-mensuel)
                </div>
            </div>
            <div class="fg">
                <label>Jour fixe (optionnel)</label>
                <select name="day_of_month">
                    <option value="">Selon date prochaine</option>
                    <option value="0" <?= ($model['day_of_month'] ?? null) === 0 ? 'selected' : '' ?>>Dernier jour du mois</option>
                    <?php for ($d = 1; $d <= 31; $d++): ?>
                    <option value="<?= $d ?>" <?= ((int)($model['day_of_month'] ?? -1) === $d) ? 'selected' : '' ?>>
                        <?= $d ?> du mois
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="fg">
                <label>Prochaine génération <span class="req">*</span></label>
                <input type="date" name="next_run_date" required
                       value="<?= e($model['next_run_date'] ?? date('Y-m-d', strtotime('+1 month'))) ?>">
            </div>
            <div class="fg">
                <label>Date de fin (optionnel)</label>
                <input type="date" name="end_date" value="<?= e($model['end_date'] ?? '') ?>">
                <div class="help-text" style="font-size:.78rem;color:#888;">Désactivation auto à cette date</div>
            </div>
            <div class="fg">
                <label>Délai paiement (jours)</label>
                <input type="number" name="payment_terms_days" min="0" max="365"
                       value="<?= (int)($model['payment_terms_days'] ?? 30) ?>">
            </div>
        </div>

        <h4 style="margin-top:20px;color:var(--navy);">📦 Lignes du modèle</h4>
        <div id="rec-items">
            <?php
            $itemsToShow = !empty($items) ? $items : [['description' => '', 'quantity' => 1, 'unit' => 'unité', 'unit_price' => 0, 'discount_percent' => 0, 'tva_rate' => 20]];
            foreach ($itemsToShow as $i => $item):
            ?>
            <div class="item-row" style="display:grid;grid-template-columns:3fr 0.6fr 0.7fr 1fr 0.7fr 0.7fr auto;gap:6px;align-items:center;margin-bottom:6px;">
                <input type="text" name="item_description[]" placeholder="Description" required
                       value="<?= e($item['description'] ?? '') ?>">
                <input type="number" step="0.01" name="item_quantity[]" placeholder="Qté" required
                       value="<?= (float)($item['quantity'] ?? 1) ?>">
                <select name="item_unit[]">
                    <?php foreach (['unité', 'heure', 'jour', 'mois', 'forfait', 'page'] as $u): ?>
                    <option value="<?= $u ?>" <?= ($item['unit'] ?? 'unité') === $u ? 'selected' : '' ?>><?= $u ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="number" step="0.01" name="item_unit_price[]" placeholder="P.U. HT" required
                       value="<?= (float)($item['unit_price'] ?? 0) ?>">
                <input type="number" step="0.01" name="item_discount_percent[]" placeholder="Remise %"
                       value="<?= (float)($item['discount_percent'] ?? 0) ?>">
                <select name="item_tva_rate[]">
                    <?php foreach ([0, 7, 10, 14, 20] as $tva): ?>
                    <option value="<?= $tva ?>" <?= (int)($item['tva_rate'] ?? 20) === $tva ? 'selected' : '' ?>><?= $tva ?>%</option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-xs btn-out" onclick="removeRecRow(this)">×</button>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-sm btn-out" onclick="addRecRow()">+ Ajouter une ligne</button>

        <h4 style="margin-top:20px;color:var(--navy);">💼 Options fiscales</h4>
        <div class="form-row">
            <div class="fg">
                <label>Type remise globale</label>
                <select name="discount_type">
                    <option value="">Aucune</option>
                    <option value="percent" <?= ($model['discount_type'] ?? '') === 'percent' ? 'selected' : '' ?>>%</option>
                    <option value="amount" <?= ($model['discount_type'] ?? '') === 'amount' ? 'selected' : '' ?>>Montant fixe</option>
                </select>
            </div>
            <div class="fg">
                <label>Valeur remise</label>
                <input type="number" step="0.01" name="discount_value" value="<?= (float)($model['discount_value'] ?? 0) ?>">
            </div>
            <div class="fg">
                <label>
                    <input type="checkbox" name="ras_enabled" value="1" <?= !empty($model['ras_enabled']) ? 'checked' : '' ?>>
                    Appliquer RAS
                </label>
                <select name="ras_rate">
                    <option value="5" <?= (float)($model['ras_rate'] ?? 0) == 5 ? 'selected' : '' ?>>5%</option>
                    <option value="10" <?= (float)($model['ras_rate'] ?? 10) == 10 ? 'selected' : '' ?>>10%</option>
                    <option value="20" <?= (float)($model['ras_rate'] ?? 0) == 20 ? 'selected' : '' ?>>20%</option>
                </select>
            </div>
        </div>

        <h4 style="margin-top:20px;color:var(--navy);">⚙️ Automatisation</h4>
        <div class="form-row">
            <div class="fg">
                <label>
                    <input type="checkbox" name="auto_lock" value="1" <?= !empty($model['auto_lock']) ? 'checked' : '' ?>>
                    🔒 Verrouiller la facture immédiatement
                </label>
                <div class="help-text" style="font-size:.78rem;color:#888;">Statut "envoyée" au lieu de "brouillon"</div>
            </div>
            <div class="fg">
                <label>
                    <input type="checkbox" name="auto_send_email" value="1" <?= !empty($model['auto_send_email']) ? 'checked' : '' ?>>
                    📧 Envoyer par email automatiquement
                </label>
                <div class="help-text" style="font-size:.78rem;color:#888;">Utilise le template "Envoi facture"</div>
            </div>
            <div class="fg">
                <label>
                    <input type="checkbox" name="is_active" value="1" <?= ($model['is_active'] ?? 1) == 1 ? 'checked' : '' ?>>
                    ✅ Modèle actif
                </label>
                <div class="help-text" style="font-size:.78rem;color:#888;">Décochez pour mettre en pause</div>
            </div>
        </div>

        <div class="fg" style="margin-top:15px;">
            <label>Notes (apparaissent sur la facture)</label>
            <textarea name="notes" rows="2"><?= e($model['notes'] ?? '') ?></textarea>
        </div>

        <div style="margin-top:20px;display:flex;gap:8px;">
            <button type="submit" class="btn btn-gold">💾 Enregistrer</button>
            <a href="/facturation/recurring" class="btn btn-out">Annuler</a>
            <?php if (!$isCreate): ?>
            <form method="POST" action="/facturation/recurring/generate-now" style="display:inline;margin-left:auto;"
                  onsubmit="return confirm('Générer immédiatement une facture depuis ce modèle ?');">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$model['id'] ?>">
                <button type="submit" class="btn btn-navy">⚡ Générer maintenant</button>
            </form>
            <form method="POST" action="/facturation/recurring/delete" style="display:inline;"
                  onsubmit="return confirm('Supprimer ce modèle ? (les factures déjà générées sont conservées)');">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$model['id'] ?>">
                <button type="submit" class="btn btn-out" style="color:#e0564a;border-color:#e0564a;">🗑 Supprimer</button>
            </form>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if (!$isCreate && !empty($generatedInvoices)): ?>
<div style="background:#fff;border-radius:10px;padding:18px;margin-top:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
    <h3 style="margin:0 0 12px;color:var(--navy);font-size:1rem;">📋 Factures générées (<?= count($generatedInvoices) ?>)</h3>
    <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
        <thead>
            <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                <th style="text-align:left;padding:8px 6px;">Référence</th>
                <th style="text-align:left;padding:8px 6px;">Date</th>
                <th style="text-align:right;padding:8px 6px;">Montant</th>
                <th style="text-align:left;padding:8px 6px;">Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($generatedInvoices as $inv): ?>
            <tr style="border-bottom:1px solid #eaf0f0;">
                <td style="padding:8px 6px;"><a href="/facturation/show?id=<?= (int)$inv['id'] ?>" style="color:var(--navy);font-weight:600;"><?= e($inv['ref']) ?></a></td>
                <td style="padding:8px 6px;"><?= formatDate($inv['date_emission']) ?></td>
                <td style="padding:8px 6px;text-align:right;font-weight:600;"><?= formatMoney($inv['total_net']) ?></td>
                <td style="padding:8px 6px;"><?= e($inv['status']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<script>
function addRecRow() {
    const c = document.getElementById('rec-items');
    const tpl = c.firstElementChild.cloneNode(true);
    tpl.querySelectorAll('input').forEach(inp => inp.value = '');
    tpl.querySelector('input[name="item_quantity[]"]').value = '1';
    tpl.querySelector('input[name="item_discount_percent[]"]').value = '0';
    tpl.querySelectorAll('select').forEach(sel => sel.selectedIndex = 0);
    // Remettre TVA 20% par défaut
    const tvaSel = tpl.querySelector('select[name="item_tva_rate[]"]');
    tvaSel.value = '20';
    c.appendChild(tpl);
}

function removeRecRow(btn) {
    const row = btn.closest('.item-row');
    const c = row.parentElement;
    if (c.children.length > 1) {
        row.remove();
    } else {
        row.querySelectorAll('input').forEach(inp => {
            if (inp.name === 'item_quantity[]') inp.value = '1';
            else if (inp.name === 'item_discount_percent[]') inp.value = '0';
            else inp.value = '';
        });
    }
}
</script>
