<?php
/**
 * Formulaire de génération de facture depuis une période production validée.
 * Variables : $prefill (issu de ProductionToInvoice::buildPrefill), $client
 */
$forfaitDefined = $prefill['forfait_amount'] > 0;
?>
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/production">⚙️ Production</a><span class="sep">/</span>
    <span class="cur">Facturer la période</span>
</div>

<div style="background:#fff;border-radius:10px;padding:22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
    <div style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;">
        <div style="font-size:2.4rem;flex-shrink:0;">💰</div>
        <div style="flex:1;min-width:280px;">
            <h1 style="margin:0 0 4px;color:var(--navy);font-size:1.4rem;">Facturer la période</h1>
            <p style="margin:0;color:var(--text-light);font-size:.88rem;">
                Génération automatique d'une facture <strong>en brouillon</strong> depuis la période production validée.
                Vous pourrez l'envoyer au client après vérification.
            </p>
        </div>
    </div>
</div>

<?php if (!$forfaitDefined): ?>
<div style="background:#fdf3dd;border-left:4px solid #e0a82e;padding:14px 18px;border-radius:6px;margin-bottom:18px;font-size:.88rem;color:#c98a1e;">
    ⚠️ <strong>Aucun forfait configuré sur ce dossier.</strong>
    Vous pouvez saisir le montant manuellement ci-dessous,
    ou <a href="/dossiers/edit?id=<?= (int)$prefill['dossier_id'] ?>" style="color:#c98a1e;text-decoration:underline;">
    configurer les forfaits du dossier</a> pour automatiser à l'avenir.
</div>
<?php endif; ?>

<form method="POST" action="/production/invoice-create" autocomplete="off">
<input type="hidden" name="_token" value="<?= Csrf::token() ?>">
<input type="hidden" name="session_id" value="<?= (int)$prefill['session_id'] ?>">

<div class="two-col" style="align-items:flex-start;gap:18px;">

<!-- ============================================================ -->
<!-- COLONNE GAUCHE : Récap période + Client -->
<!-- ============================================================ -->
<div>

<!-- Récap période -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:14px;">
    <h2 style="margin:0 0 10px;color:var(--navy);font-size:1rem;">📋 Période de production</h2>
    <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
        <tr>
            <td style="padding:6px 0;color:#666;width:40%;">Période</td>
            <td style="padding:6px 0;font-weight:600;color:var(--navy);"><?= e($prefill['period_label']) ?></td>
        </tr>
        <tr style="border-top:1px solid #eaf0f0;">
            <td style="padding:6px 0;color:#666;">Volet</td>
            <td style="padding:6px 0;">
                <?php
                $voletLabels = ['tva' => '💰 TVA', 'bilan' => '📊 Bilan', 'social' => '👥 Social', 'autre' => '📁 Autre'];
                echo e($voletLabels[$prefill['volet']] ?? $prefill['volet']);
                ?>
            </td>
        </tr>
        <tr style="border-top:1px solid #eaf0f0;">
            <td style="padding:6px 0;color:#666;">Dossier</td>
            <td style="padding:6px 0;">
                <strong><?= e($prefill['dossier_ref']) ?></strong>
                <br><small style="color:#888;"><?= e($prefill['dossier_label']) ?></small>
            </td>
        </tr>
        <tr style="border-top:1px solid #eaf0f0;">
            <td style="padding:6px 0;color:#666;">Statut</td>
            <td style="padding:6px 0;">
                <span style="background:#e6f6ef;color:#15663f;padding:3px 10px;border-radius:10px;font-size:.74rem;font-weight:700;">
                    ✅ Validée
                </span>
            </td>
        </tr>
    </table>
</div>

<!-- Récap client -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
    <h2 style="margin:0 0 10px;color:var(--navy);font-size:1rem;">👤 Client destinataire</h2>
    <div style="font-size:.88rem;line-height:1.6;">
        <strong style="color:var(--navy);font-size:1rem;"><?= e($client['name'] ?? $prefill['client_name']) ?></strong>
        <?php if (!empty($client['address'])): ?>
        <br><span style="color:#666;"><?= e($client['address']) ?></span>
        <?php endif; ?>
        <?php if (!empty($client['city'])): ?>
        <br><span style="color:#666;"><?= e($client['city']) ?></span>
        <?php endif; ?>
        <?php if (!empty($client['ice'])): ?>
        <br><span style="color:#888;font-size:.78rem;">ICE : <?= e($client['ice']) ?></span>
        <?php endif; ?>
    </div>
</div>

</div>

<!-- ============================================================ -->
<!-- COLONNE DROITE : Formulaire facture -->
<!-- ============================================================ -->
<div>

<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
    <h2 style="margin:0 0 14px;color:var(--navy);font-size:1rem;">📝 Détails de la facture</h2>

    <!-- Objet -->
    <div style="margin-bottom:14px;">
        <label style="display:block;font-weight:600;color:#444;font-size:.82rem;margin-bottom:5px;">
            Objet de la facture *
        </label>
        <input type="text" name="object_text" required
               value="<?= e($prefill['object_text']) ?>"
               style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
        <small style="color:#888;font-size:.74rem;display:block;margin-top:3px;">
            Apparaîtra en haut de la facture. Modifiable.
        </small>
    </div>

    <!-- Description (ligne d'item) -->
    <div style="margin-bottom:14px;">
        <label style="display:block;font-weight:600;color:#444;font-size:.82rem;margin-bottom:5px;">
            Description de la prestation *
        </label>
        <input type="text" name="description" required
               value="<?= e($prefill['description_line']) ?>"
               style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
        <small style="color:#888;font-size:.74rem;display:block;margin-top:3px;">
            Texte affiché dans la ligne d'item du tableau.
        </small>
    </div>

    <!-- Montant + Taux TVA -->
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:12px;margin-bottom:14px;">
        <div>
            <label style="display:block;font-weight:600;color:#444;font-size:.82rem;margin-bottom:5px;">
                Montant HT * <?= $forfaitDefined ? '<span style="color:#1f9d6b;font-weight:500;">(forfait du dossier pré-rempli)</span>' : '<span style="color:#e0564a;font-weight:500;">(à saisir)</span>' ?>
            </label>
            <div style="position:relative;">
                <input type="number" name="unit_price" required step="0.01" min="0.01"
                       value="<?= e((string)$prefill['forfait_amount']) ?>"
                       id="unit_price_input"
                       style="width:100%;padding:10px 50px 10px 12px;border:1px solid <?= $forfaitDefined ? '#8fe0bb' : '#f0a59d' ?>;background:<?= $forfaitDefined ? '#e6f6ef' : '#fce9e7' ?>;border-radius:6px;font-size:1rem;font-weight:600;text-align:right;">
                <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#888;font-size:.85rem;font-weight:600;">MAD</span>
            </div>
        </div>
        <div>
            <label style="display:block;font-weight:600;color:#444;font-size:.82rem;margin-bottom:5px;">
                TVA
            </label>
            <div style="position:relative;">
                <input type="number" name="tva_rate" step="0.01" min="0" max="100"
                       value="<?= e((string)$prefill['tva_rate']) ?>"
                       id="tva_rate_input"
                       style="width:100%;padding:10px 30px 10px 12px;border:1px solid #ddd;border-radius:6px;font-size:1rem;text-align:right;">
                <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#888;font-size:.85rem;font-weight:600;">%</span>
            </div>
        </div>
    </div>

    <!-- Récap calcul (live) -->
    <div style="background:linear-gradient(135deg,#e6f1f9 0%,#e6f1f9 100%);border-radius:10px;padding:14px 16px;margin:18px 0 14px;">
        <div style="font-size:.78rem;text-transform:uppercase;letter-spacing:1.5px;color:#155059;font-weight:700;margin-bottom:8px;">
            Aperçu calcul
        </div>
        <table style="width:100%;font-size:.92rem;">
            <tr>
                <td style="padding:4px 0;color:#3e5255;">Total HT</td>
                <td style="padding:4px 0;text-align:right;font-weight:600;color:var(--navy);" id="recap_ht"><?= number_format($prefill['forfait_amount'], 2, ',', ' ') ?> MAD</td>
            </tr>
            <tr style="border-top:1px solid #e6f1f9;">
                <td style="padding:4px 0;color:#3e5255;">TVA</td>
                <td style="padding:4px 0;text-align:right;font-weight:600;color:var(--navy);" id="recap_tva"><?= number_format($prefill['forfait_amount'] * $prefill['tva_rate'] / 100, 2, ',', ' ') ?> MAD</td>
            </tr>
            <tr style="border-top:2px solid #155059;">
                <td style="padding:8px 0 4px;color:#155059;font-weight:700;font-size:1rem;">Total TTC</td>
                <td style="padding:8px 0 4px;text-align:right;font-weight:800;color:#155059;font-size:1.1rem;" id="recap_ttc"><?= number_format($prefill['forfait_amount'] * (1 + $prefill['tva_rate'] / 100), 2, ',', ' ') ?> MAD</td>
            </tr>
        </table>
    </div>

    <!-- Info -->
    <div style="background:#f3f4f6;border-radius:6px;padding:10px 14px;font-size:.78rem;color:#3e5255;line-height:1.5;">
        💡 La facture sera créée <strong>en brouillon</strong>.
        Vous pourrez la modifier, l'envoyer au client par email, ou la télécharger en PDF depuis l'écran suivant.
    </div>
</div>

</div>

</div>

<!-- Actions -->
<div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-top:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
    <a href="/production" style="padding:10px 16px;background:#fff;color:var(--navy);text-decoration:none;border:1px solid #ddd;border-radius:6px;font-size:.88rem;">
        ← Annuler
    </a>
    <button type="submit" style="padding:11px 26px;background:linear-gradient(135deg,#155059 0%,#155059 100%);color:#fff;border:0;border-radius:6px;font-size:.92rem;font-weight:600;cursor:pointer;">
        💰 Générer la facture brouillon
    </button>
</div>

</form>

<script>
// Recalcul live du récap selon montant HT et taux TVA
(function() {
    const htInput = document.getElementById('unit_price_input');
    const tvaInput = document.getElementById('tva_rate_input');
    const recapHt = document.getElementById('recap_ht');
    const recapTva = document.getElementById('recap_tva');
    const recapTtc = document.getElementById('recap_ttc');

    function fmt(n) {
        return n.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MAD';
    }

    function recalc() {
        const ht = parseFloat(htInput.value) || 0;
        const tvaRate = parseFloat(tvaInput.value) || 0;
        const tva = ht * tvaRate / 100;
        const ttc = ht + tva;
        recapHt.textContent = fmt(ht);
        recapTva.textContent = fmt(tva);
        recapTtc.textContent = fmt(ttc);
    }

    htInput.addEventListener('input', recalc);
    tvaInput.addEventListener('input', recalc);
})();
</script>
