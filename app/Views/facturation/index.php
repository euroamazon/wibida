<!-- Facturation V1 - Conformité Maroc -->
<?php $tab = $tab ?? input('tab', 'factures'); ?>

<style>
/* Style local pour les modales facturation (lignes dynamiques) */
#m-facture .modal-lg, #m-devis .modal-lg { max-width: 1100px; }
.item-row input,
.item-row select {
    width: 100%; padding: 7px 9px; border: 1px solid var(--border);
    border-radius: var(--r); font-size: .85rem; font-family: 'Plus Jakarta Sans', sans-serif;
    background: white;
}
.item-row input:focus, .item-row select:focus {
    border-color: var(--gold); outline: none;
    box-shadow: 0 0 0 2px rgba(224,168,46,.15);
}
.modal h4 {
    margin: 18px 0 8px; color: var(--navy); font-size: .95rem;
    padding-bottom: 4px; border-bottom: 1px solid var(--border);
}
.modal .mb { padding: 18px 22px; }
</style>

<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span><span class="cur">Facturation</span>
</div>

<!-- Stats -->
<div class="inv-stats">
    <div class="scard c-gold"><div class="sval"><?= formatMoney($totals['total'] ?? 0) ?></div><div class="slbl">CA Total</div></div>
    <div class="scard c-ok"><div class="sval"><?= formatMoney($totals['paid'] ?? 0) ?></div><div class="slbl">Payé</div></div>
    <div class="scard c-warn"><div class="sval"><?= formatMoney($totals['pending'] ?? 0) ?></div><div class="slbl">En attente</div></div>
    <div class="scard c-bad"><div class="sval"><?= formatMoney($totals['overdue'] ?? 0) ?></div><div class="slbl">En retard</div></div>
</div>

<!-- Tabs -->
<div class="ptabs">
    <button class="ptab <?= $tab === 'factures' ? 'on' : '' ?>" onclick="location.href='/facturation/factures'">Factures</button>
    <button class="ptab <?= $tab === 'devis' ? 'on' : '' ?>" onclick="location.href='/facturation/devis'">Devis</button>
    <button class="ptab <?= $tab === 'paiements' ? 'on' : '' ?>" onclick="location.href='/facturation/paiements'">Paiements</button>
    <button class="ptab <?= $tab === 'relances' ? 'on' : '' ?>" onclick="location.href='/facturation/relances'">Relances</button>
    <button class="ptab" onclick="location.href='/facturation/recurring'">🔄 Récurrences</button>
    <button class="ptab" onclick="location.href='/facturation/kpi'">📊 KPI</button>
    <button class="ptab" onclick="location.href='/facturation/pipeline'">🎯 Pipeline</button>
    <button class="ptab" onclick="location.href='/facturation/export'">📤 Export</button>
</div>

<?php if ($tab === 'factures'): ?>
<!-- ================= FACTURES ================= -->
<form method="GET" action="/facturation/factures" class="fbar">
    <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="Référence, client, objet..." class="finput">
    <select name="status" class="fsel">
        <option value="">Tous les statuts</option>
        <option value="brouillon" <?= ($status ?? '') === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
        <option value="envoyee" <?= ($status ?? '') === 'envoyee' ? 'selected' : '' ?>>Envoyée</option>
        <option value="payee" <?= ($status ?? '') === 'payee' ? 'selected' : '' ?>>Payée</option>
        <option value="partielle" <?= ($status ?? '') === 'partielle' ? 'selected' : '' ?>>Partielle</option>
        <option value="impayee" <?= ($status ?? '') === 'impayee' ? 'selected' : '' ?>>Impayée</option>
        <option value="annulee" <?= ($status ?? '') === 'annulee' ? 'selected' : '' ?>>Annulée</option>
    </select>
    <select name="type" class="fsel">
        <option value="">Tous les types</option>
        <option value="facture" <?= ($type ?? '') === 'facture' ? 'selected' : '' ?>>Factures</option>
        <option value="avoir" <?= ($type ?? '') === 'avoir' ? 'selected' : '' ?>>Avoirs</option>
    </select>
    <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
    <?php if (!empty($search) || !empty($status) || !empty($type)): ?>
    <a href="/facturation?tab=factures" class="btn btn-sm btn-out">Reset</a>
    <?php endif; ?>
    <a href="/facturation/export?type=factures" class="btn btn-sm btn-out">📥 Export CSV</a>
    <?php if (userCan('facturation', 'create')): ?>
    <button type="button" class="btn btn-navy" style="margin-left:auto;" data-modal="m-facture">+ Nouvelle facture</button>
    <?php endif; ?>
</form>

<div class="card-flush">
    <?php if (empty($factures ?? [])): ?>
    <div class="empty-state"><p>Aucune facture</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Référence</th>
                <th>Type</th>
                <th>Client</th>
                <th>Objet</th>
                <th>Date</th>
                <th>Échéance</th>
                <th class="text-right">Net à payer</th>
                <th class="text-right">Payé</th>
                <th>Statut</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($factures as $f): ?>
            <?php
                $isAvoir = $f['type'] === 'avoir';
                $isOverdue = !$isAvoir && in_array($f['status'], ['envoyee','impayee','partielle']) && !empty($f['date_echeance']) && strtotime($f['date_echeance']) < time();
            ?>
            <tr>
                <td>
                    <a href="/facturation/show?id=<?= (int)$f['id'] ?>" style="font-weight:600;color:var(--navy);"><?= e($f['ref']) ?></a>
                    <?php if (!empty($f['locked_at'])): ?><span title="Verrouillée">🔒</span><?php endif; ?>
                </td>
                <td>
                    <?php if ($isAvoir): ?>
                    <span style="background:#f6e3ee;color:#a8447a;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">AVOIR</span>
                    <?php if (!empty($f['credit_origin_ref'])): ?>
                    <div style="font-size:.7rem;color:#888;margin-top:2px;">↩ <?= e($f['credit_origin_ref']) ?></div>
                    <?php endif; ?>
                    <?php else: ?>
                    <span style="color:#666;font-size:.85rem;">Facture</span>
                    <?php endif; ?>
                </td>
                <td><?= e($f['client_name'] ?? '-') ?></td>
                <td style="color:#555;font-size:.85rem;"><?= e(mb_strimwidth($f['object_text'] ?? '', 0, 40, '…')) ?></td>
                <td><?= formatDate($f['date_emission']) ?></td>
                <td>
                    <?= $f['date_echeance'] ? formatDate($f['date_echeance']) : '-' ?>
                    <?php if ($isOverdue): ?><div style="color:#e0564a;font-size:.75rem;">⚠ En retard</div><?php endif; ?>
                </td>
                <td class="text-right" style="font-weight:600;<?= $isAvoir ? 'color:#a8447a;' : '' ?>"><?= formatMoney($f['total_net']) ?></td>
                <td class="text-right" style="color:#15663f;"><?= formatMoney($f['amount_paid']) ?></td>
                <td>
                    <?php
                    $statusInfo = [
                        'brouillon' => ['Brouillon', '#666', '#eaf0f0'],
                        'envoyee'   => ['Envoyée', '#c98a1e', '#fdf3dd'],
                        'payee'     => ['Payée', '#15663f', '#e6f6ef'],
                        'partielle' => ['Partielle', '#155059', '#e6f1f9'],
                        'impayee'   => ['Impayée', '#b8392f', '#fce9e7'],
                        'annulee'   => ['Annulée', '#999', '#eaf0f0'],
                    ];
                    $st = $statusInfo[$f['status']] ?? ['?', '#666', '#eaf0f0'];
                    ?>
                    <span style="background:<?= $st[2] ?>;color:<?= $st[1] ?>;padding:3px 8px;border-radius:6px;font-size:.75rem;font-weight:600;"><?= $st[0] ?></span>
                </td>
                <td>
                    <a href="/facturation/show?id=<?= (int)$f['id'] ?>" class="btn btn-xs btn-out">Voir</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?= (isset($pagination) && is_object($pagination)) ? $pagination->render() : '' ?>

<!-- Modale Nouvelle facture -->
<?php if (userCan('facturation', 'create')): ?>
<div class="moverlay" id="m-facture">
    <div class="modal modal-lg">
        <div class="mh">
            <h3>Nouvelle facture</h3>
            <button class="close">×</button>
        </div>
        <form method="POST" action="/facturation/factures/store">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="type" value="facture">
            <div class="mb">

                <div class="form-row">
                    <div class="fg">
                        <label>Client <span style="color:#e0564a;">*</span></label>
                        <select name="client_id" id="fac-client" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($clients ?? [] as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Dossier (optionnel)</label>
                        <select name="dossier_id"
                                data-cascade-parent="fac-client"
                                data-cascade-relation="clients_dossiers"
                                data-cascade-allow-empty="1"
                                data-cascade-empty-label="— Aucun —"
                                data-cascade-placeholder="— Choisir un client d'abord —">
                            <option value="">— Choisir un client d'abord —</option>
                        </select>
                    </div>
                </div>

                <div class="form-row-3">
                    <div class="fg">
                        <label>Date émission</label>
                        <input type="date" name="date_emission" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="fg">
                        <label>Date échéance (laisser vide pour calcul auto)</label>
                        <input type="date" name="date_echeance">
                    </div>
                    <div class="fg">
                        <label>Mode de paiement</label>
                        <select name="payment_method_used" id="fac-payment-method">
                            <option value="">— Non spécifié —</option>
                            <option value="virement">Virement bancaire</option>
                            <option value="cheque">Chèque</option>
                            <option value="especes">Espèces</option>
                            <option value="carte">Carte bancaire</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="fg" style="flex:2;">
                        <label>Objet (apparaît sur la facture)</label>
                        <input type="text" name="object_text" placeholder="Ex: Honoraires comptables T1 2026">
                    </div>
                </div>

                <!-- Lignes dynamiques -->
                <h4 style="margin:15px 0 8px;color:var(--navy);">Lignes</h4>
                <div id="fac-items">
                    <div class="item-row" style="display:grid;grid-template-columns:3fr 0.6fr 0.7fr 1fr 0.7fr 0.7fr 1fr auto;gap:6px;align-items:center;margin-bottom:6px;">
                        <input type="text" name="item_description[]" placeholder="Description" required>
                        <input type="number" step="0.01" name="item_quantity[]" placeholder="Qté" value="1" required class="qty">
                        <select name="item_unit[]">
                            <option value="unité">unité</option>
                            <option value="heure">heure</option>
                            <option value="jour">jour</option>
                            <option value="mois">mois</option>
                            <option value="forfait">forfait</option>
                            <option value="page">page</option>
                            <option value="ligne">ligne</option>
                        </select>
                        <input type="number" step="0.01" name="item_unit_price[]" placeholder="P.U. HT" required class="price">
                        <input type="number" step="0.01" name="item_discount_percent[]" placeholder="Remise %" value="0" class="discount">
                        <select name="item_tva_rate[]" class="tva">
                            <option value="0">0%</option>
                            <option value="7">7%</option>
                            <option value="10">10%</option>
                            <option value="14">14%</option>
                            <option value="20" selected>20%</option>
                        </select>
                        <span class="line-total" style="text-align:right;font-weight:600;color:var(--navy);">0,00</span>
                        <button type="button" class="btn btn-xs btn-out" onclick="removeItemRow(this)" title="Supprimer">×</button>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-out" onclick="addItemRow('fac-items')">+ Ajouter une ligne</button>

                <!-- Options globales -->
                <h4 style="margin:18px 0 8px;color:var(--navy);">Remise globale & options</h4>
                <div class="form-row-3">
                    <div class="fg">
                        <label>Type remise</label>
                        <select name="discount_type">
                            <option value="">Aucune remise</option>
                            <option value="percent">Pourcentage (%)</option>
                            <option value="amount">Montant fixe (MAD)</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Valeur remise</label>
                        <input type="number" step="0.01" name="discount_value" value="0">
                    </div>
                    <div class="fg">
                        <label>
                            <input type="checkbox" name="ras_enabled" id="fac-ras-enabled" value="1">
                            Appliquer Retenue à la Source
                        </label>
                        <select name="ras_rate" id="fac-ras-rate" disabled>
                            <option value="5">5%</option>
                            <option value="10" selected>10%</option>
                            <option value="20">20%</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="fg">
                        <label>Statut initial</label>
                        <select name="status">
                            <option value="brouillon">Brouillon (modifiable)</option>
                            <option value="envoyee">Envoyée (verrouillée immédiatement)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="fg" style="flex:1;">
                        <label>Notes</label>
                        <textarea name="notes" rows="2" placeholder="Notes internes ou commentaires sur la facture..."></textarea>
                    </div>
                </div>

                <!-- Aperçu live des totaux -->
                <div style="background:#f4f7f7;border-radius:6px;padding:12px;margin-top:12px;">
                    <h4 style="margin:0 0 8px;color:var(--navy);font-size:.95rem;">Aperçu</h4>
                    <table style="width:100%;font-size:.88rem;" id="fac-preview">
                        <tr><td>Total HT</td><td style="text-align:right;font-weight:600;" id="prev-ht">0,00 MAD</td></tr>
                        <tr><td>TVA</td><td style="text-align:right;font-weight:600;" id="prev-tva">0,00 MAD</td></tr>
                        <tr><td>Total TTC</td><td style="text-align:right;font-weight:bold;color:var(--navy);" id="prev-ttc">0,00 MAD</td></tr>
                    </table>
                </div>

            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">Créer la facture</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php elseif ($tab === 'devis'): ?>
<!-- ================= DEVIS ================= -->
<form method="GET" action="/facturation/devis" class="fbar">
    <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="Référence, client, objet..." class="finput">
    <select name="status" class="fsel">
        <option value="">Tous les statuts</option>
        <option value="brouillon" <?= ($status ?? '') === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
        <option value="envoye" <?= ($status ?? '') === 'envoye' ? 'selected' : '' ?>>Envoyé</option>
        <option value="accepte" <?= ($status ?? '') === 'accepte' ? 'selected' : '' ?>>Accepté</option>
        <option value="refuse" <?= ($status ?? '') === 'refuse' ? 'selected' : '' ?>>Refusé</option>
        <option value="expire" <?= ($status ?? '') === 'expire' ? 'selected' : '' ?>>Expiré</option>
    </select>
    <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
    <?php if (!empty($search) || !empty($status)): ?>
    <a href="/facturation?tab=devis" class="btn btn-sm btn-out">Reset</a>
    <?php endif; ?>
    <a href="/facturation/export?type=devis" class="btn btn-sm btn-out">📥 Export CSV</a>
    <?php if (userCan('facturation', 'create')): ?>
    <button type="button" class="btn btn-navy" style="margin-left:auto;" data-modal="m-devis">+ Nouveau devis</button>
    <?php endif; ?>
</form>

<div class="card-flush">
    <?php if (empty($devisList ?? [])): ?>
    <div class="empty-state"><p>Aucun devis</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Référence</th>
                <th>Client</th>
                <th>Objet</th>
                <th>Date</th>
                <th>Validité</th>
                <th class="text-right">Total TTC</th>
                <th>Statut</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($devisList as $d): ?>
            <tr>
                <td><a href="/facturation/show-quote?id=<?= (int)$d['id'] ?>" style="font-weight:600;color:var(--navy);"><?= e($d['ref']) ?></a></td>
                <td><?= e($d['client_name'] ?? '-') ?></td>
                <td style="color:#555;font-size:.85rem;"><?= e(mb_strimwidth($d['object_text'] ?? '', 0, 40, '…')) ?></td>
                <td><?= formatDate($d['date_emission']) ?></td>
                <td><?= $d['date_validite'] ? formatDate($d['date_validite']) : '-' ?></td>
                <td class="text-right" style="font-weight:600;"><?= formatMoney($d['total_ttc']) ?></td>
                <td>
                    <?php
                    $qstatus = [
                        'brouillon' => ['Brouillon', '#666', '#eaf0f0'],
                        'envoye'    => ['Envoyé', '#c98a1e', '#fdf3dd'],
                        'accepte'   => ['Accepté', '#15663f', '#e6f6ef'],
                        'refuse'    => ['Refusé', '#b8392f', '#fce9e7'],
                        'expire'    => ['Expiré', '#999', '#eaf0f0'],
                    ];
                    $qs = $qstatus[$d['status']] ?? ['?', '#666', '#eaf0f0'];
                    ?>
                    <span style="background:<?= $qs[2] ?>;color:<?= $qs[1] ?>;padding:3px 8px;border-radius:6px;font-size:.75rem;font-weight:600;"><?= $qs[0] ?></span>
                    <?php if (!empty($d['converted_invoice_ref'])): ?>
                    <div style="font-size:.7rem;color:#15663f;margin-top:2px;">↪ <?= e($d['converted_invoice_ref']) ?></div>
                    <?php endif; ?>
                </td>
                <td><a href="/facturation/show-quote?id=<?= (int)$d['id'] ?>" class="btn btn-xs btn-out">Voir</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?= (isset($pagination) && is_object($pagination)) ? $pagination->render() : '' ?>

<!-- Modale Nouveau devis -->
<?php if (userCan('facturation', 'create')): ?>
<div class="moverlay" id="m-devis">
    <div class="modal modal-lg">
        <div class="mh">
            <h3>Nouveau devis</h3>
            <button class="close">×</button>
        </div>
        <form method="POST" action="/facturation/devis/store">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <div class="mb">
                <div class="form-row">
                    <div class="fg">
                        <label>Client <span style="color:#e0564a;">*</span></label>
                        <select name="client_id" id="devis-client" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($clients ?? [] as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Dossier (optionnel)</label>
                        <select name="dossier_id"
                                data-cascade-parent="devis-client"
                                data-cascade-relation="clients_dossiers"
                                data-cascade-allow-empty="1"
                                data-cascade-empty-label="— Aucun —"
                                data-cascade-placeholder="— Choisir un client d'abord —">
                            <option value="">— Choisir un client d'abord —</option>
                        </select>
                    </div>
                </div>

                <div class="form-row-3">
                    <div class="fg">
                        <label>Date émission</label>
                        <input type="date" name="date_emission" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="fg">
                        <label>Date validité</label>
                        <input type="date" name="date_validite" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                    </div>
                    <div class="fg">
                        <label>Objet</label>
                        <input type="text" name="object_text" placeholder="Ex: Devis pour mission de conseil">
                    </div>
                </div>

                <h4 style="margin:15px 0 8px;color:var(--navy);">Lignes</h4>
                <div id="dev-items">
                    <div class="item-row" style="display:grid;grid-template-columns:3fr 0.6fr 0.7fr 1fr 0.7fr 0.7fr 1fr auto;gap:6px;align-items:center;margin-bottom:6px;">
                        <input type="text" name="item_description[]" placeholder="Description" required>
                        <input type="number" step="0.01" name="item_quantity[]" placeholder="Qté" value="1" required class="qty">
                        <select name="item_unit[]">
                            <option value="unité">unité</option>
                            <option value="heure">heure</option>
                            <option value="jour">jour</option>
                            <option value="mois">mois</option>
                            <option value="forfait">forfait</option>
                        </select>
                        <input type="number" step="0.01" name="item_unit_price[]" placeholder="P.U. HT" required class="price">
                        <input type="number" step="0.01" name="item_discount_percent[]" placeholder="Remise %" value="0" class="discount">
                        <select name="item_tva_rate[]" class="tva">
                            <option value="0">0%</option>
                            <option value="7">7%</option>
                            <option value="10">10%</option>
                            <option value="14">14%</option>
                            <option value="20" selected>20%</option>
                        </select>
                        <span class="line-total" style="text-align:right;font-weight:600;color:var(--navy);">0,00</span>
                        <button type="button" class="btn btn-xs btn-out" onclick="removeItemRow(this)" title="Supprimer">×</button>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-out" onclick="addItemRow('dev-items')">+ Ajouter une ligne</button>

                <h4 style="margin:18px 0 8px;color:var(--navy);">Remise globale</h4>
                <div class="form-row">
                    <div class="fg">
                        <label>Type</label>
                        <select name="discount_type">
                            <option value="">Aucune</option>
                            <option value="percent">Pourcentage (%)</option>
                            <option value="amount">Montant fixe (MAD)</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Valeur</label>
                        <input type="number" step="0.01" name="discount_value" value="0">
                    </div>
                </div>

                <div class="form-row">
                    <div class="fg" style="flex:1;">
                        <label>Notes</label>
                        <textarea name="notes" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">Créer le devis</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php elseif ($tab === 'paiements'): ?>
<!-- ================= PAIEMENTS ================= -->
<form method="GET" action="/facturation/paiements" class="fbar">
    <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="Référence, client..." class="finput">
    <select name="method" class="fsel">
        <option value="">Tous modes</option>
        <option value="virement" <?= ($mode ?? '') === 'virement' ? 'selected' : '' ?>>Virement</option>
        <option value="cheque" <?= ($mode ?? '') === 'cheque' ? 'selected' : '' ?>>Chèque</option>
        <option value="especes" <?= ($mode ?? '') === 'especes' ? 'selected' : '' ?>>Espèces</option>
        <option value="carte" <?= ($mode ?? '') === 'carte' ? 'selected' : '' ?>>Carte</option>
    </select>
    <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
    <?php if (!empty($search) || !empty($mode)): ?>
    <a href="/facturation?tab=paiements" class="btn btn-sm btn-out">Reset</a>
    <?php endif; ?>
    <?php if (userCan('facturation', 'create')): ?>
    <button type="button" class="btn btn-navy" style="margin-left:auto;" data-modal="m-paiement">+ Enregistrer paiement</button>
    <?php endif; ?>
</form>

<div class="card-flush">
    <?php if (empty($paiements ?? [])): ?>
    <div class="empty-state"><p>Aucun paiement</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr><th>Date</th><th>Facture</th><th>Client</th><th>Mode</th><th>Référence</th><th class="text-right">Montant</th></tr>
        </thead>
        <tbody>
            <?php foreach ($paiements as $p): ?>
            <tr>
                <td><?= formatDate($p['date']) ?></td>
                <td><a href="/facturation/show?id=<?= (int)$p['invoice_id'] ?>"><?= e($p['invoice_ref']) ?></a></td>
                <td><?= e($p['client_name'] ?? '-') ?></td>
                <td style="text-transform:capitalize;"><?= e($p['method']) ?></td>
                <td><?= e($p['reference'] ?? '-') ?></td>
                <td class="text-right" style="font-weight:600;color:#15663f;"><?= formatMoney($p['amount']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?= (isset($pagination) && is_object($pagination)) ? $pagination->render() : '' ?>

<?php if (userCan('facturation', 'create')): ?>
<div class="moverlay" id="m-paiement">
    <div class="modal">
        <div class="mh"><h3>Enregistrer un paiement</h3><button class="close">×</button></div>
        <form method="POST" action="/facturation/paiements/store">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <div class="mb">
                <div class="form-row">
                    <div class="fg" style="flex:1;">
                        <label>Facture <span style="color:#e0564a;">*</span></label>
                        <select name="invoice_id" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($invoicesForPayment ?? [] as $inv): ?>
                            <option value="<?= (int)$inv['id'] ?>" <?= input('invoice_id') == $inv['id'] ? 'selected' : '' ?>>
                                <?= e($inv['ref']) ?> — Reste : <?= formatMoney(((float)($inv['total_net'] ?: $inv['total_ttc'])) - (float)$inv['amount_paid']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row-3">
                    <div class="fg">
                        <label>Date <span style="color:#e0564a;">*</span></label>
                        <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="fg">
                        <label>Montant (MAD) <span style="color:#e0564a;">*</span></label>
                        <input type="number" step="0.01" name="amount" required>
                    </div>
                    <div class="fg">
                        <label>Mode <span style="color:#e0564a;">*</span></label>
                        <select name="method" required>
                            <option value="virement">Virement</option>
                            <option value="cheque">Chèque</option>
                            <option value="especes">Espèces</option>
                            <option value="carte">Carte</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label>Référence (n° chèque, virement…)</label>
                        <input type="text" name="reference">
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg" style="flex:1;">
                        <label>Notes</label>
                        <textarea name="notes" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php elseif ($tab === 'relances'): ?>
<!-- ================= RELANCES ================= -->
<div class="fbar">
    <span style="color:#888;">Historique des relances clients</span>
    <?php if (userCan('facturation', 'create')): ?>
    <button type="button" class="btn btn-navy" style="margin-left:auto;" data-modal="m-relance">+ Nouvelle relance</button>
    <?php endif; ?>
</div>

<div class="card-flush">
    <?php if (empty($relances ?? [])): ?>
    <div class="empty-state"><p>Aucune relance enregistrée</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr><th>Date</th><th>Facture</th><th>Client</th><th>Type</th><th>Message</th></tr>
        </thead>
        <tbody>
            <?php foreach ($relances as $r): ?>
            <tr>
                <td><?= formatDate($r['date_sent']) ?></td>
                <td><a href="/facturation/show?id=<?= (int)$r['invoice_id'] ?>"><?= e($r['invoice_ref']) ?></a></td>
                <td><?= e($r['client_name'] ?? '-') ?></td>
                <td style="text-transform:capitalize;"><?= e($r['type']) ?></td>
                <td style="color:#555;font-size:.85rem;"><?= e(mb_strimwidth($r['message'] ?? '', 0, 80, '…')) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?= (isset($pagination) && is_object($pagination)) ? $pagination->render() : '' ?>

<?php if (userCan('facturation', 'create')): ?>
<div class="moverlay" id="m-relance">
    <div class="modal">
        <div class="mh"><h3>Nouvelle relance</h3><button class="close">×</button></div>
        <form method="POST" action="/facturation/relances/store">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <div class="mb">
                <div class="form-row">
                    <div class="fg" style="flex:1;">
                        <label>Facture <span style="color:#e0564a;">*</span></label>
                        <select name="invoice_id" required>
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($unpaidInvoices ?? [] as $inv): ?>
                            <option value="<?= (int)$inv['id'] ?>"><?= e($inv['ref']) ?> — <?= e($inv['client_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label>Date</label>
                        <input type="date" name="date_sent" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="fg">
                        <label>Type</label>
                        <select name="type">
                            <option value="email">Email</option>
                            <option value="telephone">Téléphone</option>
                            <option value="courrier">Courrier</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg" style="flex:1;">
                        <label>Message / Notes</label>
                        <textarea name="message" rows="4"></textarea>
                    </div>
                </div>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php endif; ?>

<!-- ============================================================
     JS : ajout/suppression lignes + calcul live
============================================================ -->
<script>
function addItemRow(containerId) {
    const c = document.getElementById(containerId);
    const tpl = c.firstElementChild.cloneNode(true);
    tpl.querySelectorAll('input').forEach(inp => {
        if (inp.classList.contains('qty')) inp.value = '1';
        else if (inp.classList.contains('discount')) inp.value = '0';
        else inp.value = '';
    });
    tpl.querySelectorAll('select').forEach(sel => sel.selectedIndex = sel.classList.contains('tva') ? 4 : 0);
    tpl.querySelector('.line-total').textContent = '0,00';
    c.appendChild(tpl);
    bindRowEvents(tpl);
    updatePreview();
}

function removeItemRow(btn) {
    const row = btn.closest('.item-row');
    const c = row.parentElement;
    if (c.children.length > 1) {
        row.remove();
        updatePreview();
    } else {
        // Vider la ligne mais ne pas la supprimer
        row.querySelectorAll('input').forEach(inp => {
            if (inp.classList.contains('qty')) inp.value = '1';
            else if (inp.classList.contains('discount')) inp.value = '0';
            else inp.value = '';
        });
        row.querySelector('.line-total').textContent = '0,00';
        updatePreview();
    }
}

function bindRowEvents(row) {
    row.querySelectorAll('input, select').forEach(el => {
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });
}

function fmt(n) { return n.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' MAD'; }

function updatePreview() {
    const containers = ['fac-items', 'dev-items'];
    containers.forEach(id => {
        const c = document.getElementById(id);
        if (!c) return;
        let totalHt = 0, totalTva = 0;
        c.querySelectorAll('.item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.qty').value) || 0;
            const price = parseFloat(row.querySelector('.price').value) || 0;
            const disc = parseFloat(row.querySelector('.discount').value) || 0;
            const tva = parseFloat(row.querySelector('.tva').value) || 0;
            const lineHtBrut = qty * price;
            const lineHt = lineHtBrut * (1 - disc / 100);
            const lineTva = lineHt * tva / 100;
            row.querySelector('.line-total').textContent = lineHt.toFixed(2).replace('.', ',');
            totalHt += lineHt;
            totalTva += lineTva;
        });
        // Remise globale
        const form = c.closest('form');
        const discountType = form.querySelector('[name="discount_type"]').value;
        const discountValue = parseFloat(form.querySelector('[name="discount_value"]').value) || 0;
        let totalHtFinal = totalHt;
        if (discountType === 'percent' && discountValue > 0) {
            totalHtFinal = totalHt * (1 - discountValue / 100);
            totalTva = totalTva * (totalHtFinal / Math.max(totalHt, 0.01));
        } else if (discountType === 'amount' && discountValue > 0) {
            totalHtFinal = Math.max(0, totalHt - discountValue);
            totalTva = totalTva * (totalHtFinal / Math.max(totalHt, 0.01));
        }
        const totalTtc = totalHtFinal + totalTva;
        // Update preview if exists
        if (id === 'fac-items') {
            const ht = document.getElementById('prev-ht');
            const tva = document.getElementById('prev-tva');
            const ttc = document.getElementById('prev-ttc');
            if (ht) ht.textContent = fmt(totalHtFinal);
            if (tva) tva.textContent = fmt(totalTva);
            if (ttc) ttc.textContent = fmt(totalTtc);
        }
    });
}

// Toggle RAS
document.addEventListener('DOMContentLoaded', () => {
    const rasEnabled = document.getElementById('fac-ras-enabled');
    const rasRate = document.getElementById('fac-ras-rate');
    if (rasEnabled && rasRate) {
        rasEnabled.addEventListener('change', () => {
            rasRate.disabled = !rasEnabled.checked;
        });
    }

    // Bind events on existing rows
    document.querySelectorAll('.item-row').forEach(bindRowEvents);

    // Bind global discount fields
    document.querySelectorAll('[name="discount_type"], [name="discount_value"]').forEach(el => {
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });

    updatePreview();
});
</script>
