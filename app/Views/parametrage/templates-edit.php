<?php
/**
 * Édition d'un template personnalisé.
 * Variables : $template (row complet de invoice_templates)
 */
?>
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/parametrage/templates">Templates</a><span class="sep">/</span>
    <span class="cur">Édition : <?= e($template['name']) ?></span>
</div>

<div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
    <h1 style="margin:0 0 6px;color:var(--navy);font-size:1.3rem;">✏️ Modifier le template</h1>
    <p style="margin:0;color:var(--text-light);font-size:.85rem;">
        Personnalisez les couleurs, les mentions légales et les conditions selon votre charte.
    </p>
</div>

<form method="POST" action="/parametrage/templates/update" autocomplete="off">
<input type="hidden" name="_token" value="<?= Csrf::token() ?>">
<input type="hidden" name="id" value="<?= (int)$template['id'] ?>">

<div class="two-col" style="align-items:flex-start;">

<!-- ============================================================ -->
<!-- COLONNE GAUCHE : IDENTITÉ + COULEURS + AFFICHAGE -->
<!-- ============================================================ -->
<div>

<!-- Identité -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
    <h2 style="margin:0 0 12px;color:var(--navy);font-size:1.05rem;">📝 Identité</h2>

    <label style="display:block;font-size:.78rem;font-weight:600;color:#444;margin-bottom:4px;">Nom du template *</label>
    <input type="text" name="name" required value="<?= e($template['name']) ?>" maxlength="128"
           style="width:100%;padding:8px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;margin-bottom:12px;">

    <label style="display:block;font-size:.78rem;font-weight:600;color:#444;margin-bottom:4px;">Description (optionnelle)</label>
    <input type="text" name="description" value="<?= e($template['description'] ?? '') ?>" maxlength="255"
           style="width:100%;padding:8px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
</div>

<!-- Couleurs (Lot 3) -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
    <h2 style="margin:0 0 12px;color:var(--navy);font-size:1.05rem;">🎨 Couleurs</h2>
    <p style="font-size:.78rem;color:var(--text-light);margin:0 0 12px;">
        Choisissez vos couleurs de marque. Elles seront appliquées partout dans le template.
    </p>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">

        <!-- Couleur primaire -->
        <div>
            <label style="display:block;font-size:.78rem;font-weight:600;color:#444;margin-bottom:4px;">
                Couleur principale
            </label>
            <div style="display:flex;gap:6px;align-items:center;">
                <input type="color" name="primary_color" id="primary_color"
                       value="<?= e($template['primary_color'] ?? '#155059') ?>"
                       onchange="document.getElementById('primary_hex').value = this.value;"
                       style="width:48px;height:38px;border:1px solid #ddd;border-radius:6px;padding:2px;cursor:pointer;">
                <input type="text" id="primary_hex" pattern="^#[0-9a-fA-F]{6}$"
                       value="<?= e($template['primary_color'] ?? '#155059') ?>"
                       onchange="document.getElementById('primary_color').value = this.value;"
                       style="flex:1;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:monospace;">
            </div>
            <div style="font-size:.7rem;color:var(--text-light);margin-top:4px;">Bandeaux, titres, totaux</div>
        </div>

        <!-- Couleur secondaire -->
        <div>
            <label style="display:block;font-size:.78rem;font-weight:600;color:#444;margin-bottom:4px;">
                Couleur d'accent
            </label>
            <div style="display:flex;gap:6px;align-items:center;">
                <input type="color" name="secondary_color" id="secondary_color"
                       value="<?= e($template['secondary_color'] ?? '#e0a82e') ?>"
                       onchange="document.getElementById('secondary_hex').value = this.value;"
                       style="width:48px;height:38px;border:1px solid #ddd;border-radius:6px;padding:2px;cursor:pointer;">
                <input type="text" id="secondary_hex" pattern="^#[0-9a-fA-F]{6}$"
                       value="<?= e($template['secondary_color'] ?? '#e0a82e') ?>"
                       onchange="document.getElementById('secondary_color').value = this.value;"
                       style="flex:1;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:monospace;">
            </div>
            <div style="font-size:.7rem;color:var(--text-light);margin-top:4px;">Liserés, accents, montants</div>
        </div>
    </div>

    <!-- Couleur du texte -->
    <div style="margin-top:12px;">
        <label style="display:block;font-size:.78rem;font-weight:600;color:#444;margin-bottom:4px;">
            Couleur du texte
        </label>
        <div style="display:flex;gap:6px;align-items:center;max-width:50%;">
            <input type="color" name="text_color" id="text_color"
                   value="<?= e($template['text_color'] ?? '#16282b') ?>"
                   onchange="document.getElementById('text_hex').value = this.value;"
                   style="width:48px;height:38px;border:1px solid #ddd;border-radius:6px;padding:2px;cursor:pointer;">
            <input type="text" id="text_hex" pattern="^#[0-9a-fA-F]{6}$"
                   value="<?= e($template['text_color'] ?? '#16282b') ?>"
                   onchange="document.getElementById('text_color').value = this.value;"
                   style="flex:1;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:monospace;">
        </div>
    </div>

    <!-- Suggestions de palettes -->
    <div style="margin-top:14px;padding-top:12px;border-top:1px solid #eee;">
        <div style="font-size:.78rem;font-weight:600;color:#444;margin-bottom:8px;">💡 Palettes suggérées</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php
            $palettes = [
                ['name' => 'CabExpert', 'p' => '#155059', 's' => '#e0a82e'],
                ['name' => 'Corporate bleu', 'p' => '#155059', 's' => '#f2c14e'],
                ['name' => 'Professionnel vert', 'p' => '#15663f', 's' => '#e0a82e'],
                ['name' => 'Élégant violet', 'p' => '#5a3a8c', 's' => '#c75da0'],
                ['name' => 'Sombre rouge', 'p' => '#0b2b2f', 's' => '#e0564a'],
                ['name' => 'Doux turquoise', 'p' => '#0b2b2f', 's' => '#34a6b3'],
            ];
            foreach ($palettes as $p): ?>
            <button type="button"
                    onclick="document.getElementById('primary_color').value='<?= $p['p'] ?>';document.getElementById('primary_hex').value='<?= $p['p'] ?>';document.getElementById('secondary_color').value='<?= $p['s'] ?>';document.getElementById('secondary_hex').value='<?= $p['s'] ?>';"
                    title="<?= e($p['name']) ?>"
                    style="display:flex;gap:0;border:1px solid #ddd;border-radius:6px;padding:0;cursor:pointer;background:#fff;overflow:hidden;">
                <span style="width:24px;height:24px;background:<?= $p['p'] ?>;display:block;"></span>
                <span style="width:24px;height:24px;background:<?= $p['s'] ?>;display:block;"></span>
            </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Options d'affichage -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
    <h2 style="margin:0 0 12px;color:var(--navy);font-size:1.05rem;">⚙️ Options d'affichage</h2>

    <?php
    $checkboxes = [
        'show_logo'              => ['Afficher le logo cabinet',         'Affiche le logo dans l\'en-tête'],
        'show_quantity_column'   => ['Colonne Quantité',                  'Affiche la colonne Qté dans le tableau'],
        'show_unit_column'       => ['Colonne Prix unitaire',             'Affiche la colonne P.U. HT'],
        'show_discount_column'   => ['Colonne Remise',                    'Affiche la colonne Remise par ligne'],
        'show_tva_column'        => ['Colonne TVA',                       'Affiche le taux de TVA par ligne'],
        'show_amount_in_words'   => ['Montant en lettres',                'Affiche le total écrit en toutes lettres (mention légale Maroc)'],
        'show_signature_block'   => ['Bloc de signature',                 'Cadres "Signature émetteur / Reçu et accepté"'],
        'show_qr_code'           => ['QR code',                           'Réservé pour usage futur'],
    ];
    foreach ($checkboxes as $key => [$label, $desc]):
        $checked = !empty($template[$key]);
    ?>
    <label style="display:flex;align-items:flex-start;gap:10px;padding:8px;cursor:pointer;border-radius:6px;<?= $checked ? 'background:#e6f6ef;' : '' ?>">
        <input type="checkbox" name="<?= e($key) ?>" value="1" <?= $checked ? 'checked' : '' ?>
               style="width:18px;height:18px;margin-top:1px;cursor:pointer;flex-shrink:0;">
        <div style="flex:1;">
            <div style="font-size:.85rem;font-weight:500;color:var(--navy);"><?= e($label) ?></div>
            <div style="font-size:.72rem;color:var(--text-light);"><?= e($desc) ?></div>
        </div>
    </label>
    <?php endforeach; ?>
</div>

</div>

<!-- ============================================================ -->
<!-- COLONNE DROITE : MENTIONS LÉGALES + CONDITIONS + HEADER/FOOTER (Lot 6) -->
<!-- ============================================================ -->
<div>

<!-- Mentions légales -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
    <h2 style="margin:0 0 8px;color:var(--navy);font-size:1.05rem;">⚖️ Mentions légales</h2>
    <p style="font-size:.78rem;color:var(--text-light);margin:0 0 10px;">
        Apparaît en bas de chaque facture/devis. Si vide, les mentions sont générées automatiquement
        à partir des champs de votre cabinet (ICE, RC, IF, etc.).
    </p>

    <div style="background:#fdf3dd;border-left:3px solid #e0a82e;padding:8px 12px;font-size:.74rem;color:#c98a1e;border-radius:6px;margin-bottom:10px;">
        💡 <strong>Variables disponibles</strong> : <code>{ICE}</code>, <code>{RC}</code>, <code>{IF}</code>, <code>{PATENTE}</code>, <code>{CNSS}</code>, <code>{CABINET_NAME}</code>
        <br>Elles seront remplacées par les valeurs réelles de votre cabinet.
    </div>

    <textarea name="legal_mentions" rows="5"
              placeholder="Exemple : ICE : {ICE} · RC : {RC} · IF : {IF} · Patente : {PATENTE} · CNSS : {CNSS}"
              style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:inherit;resize:vertical;"><?= e($template['legal_mentions'] ?? '') ?></textarea>
</div>

<!-- Conditions de paiement (factures) -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
    <h2 style="margin:0 0 8px;color:var(--navy);font-size:1.05rem;">💳 Conditions de paiement (factures)</h2>
    <p style="font-size:.78rem;color:var(--text-light);margin:0 0 10px;">
        Bloc affiché sur les <strong>factures</strong> uniquement.
    </p>
    <textarea name="payment_terms" rows="4"
              placeholder="Exemple : Paiement à 30 jours par virement bancaire. Toute facture non réglée à l'échéance fera l'objet d'un rappel..."
              style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:inherit;resize:vertical;"><?= e($template['payment_terms'] ?? '') ?></textarea>
</div>

<!-- Conditions d'acceptation (devis) -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
    <h2 style="margin:0 0 8px;color:var(--navy);font-size:1.05rem;">📋 Conditions d'acceptation (devis)</h2>
    <p style="font-size:.78rem;color:var(--text-light);margin:0 0 10px;">
        Bloc affiché sur les <strong>devis</strong> uniquement.
    </p>
    <textarea name="quote_terms" rows="4"
              placeholder="Exemple : Devis valable 30 jours. Bon pour accord après signature et retour de ce document. Acompte de 30% à la commande..."
              style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:inherit;resize:vertical;"><?= e($template['quote_terms'] ?? '') ?></textarea>
</div>

<!-- Texte libre header / footer -->
<!-- ============================================================ -->
<!-- BLOC HEADER MODE — v3.2.1 (fix radio buttons) -->
<!-- ============================================================ -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:14px;">
    <h2 style="margin:0 0 6px;color:var(--navy);font-size:1.05rem;">🏷️ Affichage de l'entête</h2>
    <p style="margin:0 0 14px;color:var(--text-light);font-size:.85rem;">
        Choisissez comment afficher votre identité visuelle en haut du document.
    </p>

    <?php
    $currentMode = $template['header_mode'] ?? 'logo_and_name';
    $headerModes = [
        'logo_and_name' => ['icon' => '🖼️📝', 'label' => 'Logo + Nom', 'desc' => 'Logo en haut + nom du cabinet + slogan'],
        'logo_only'     => ['icon' => '🖼️',    'label' => 'Logo seul', 'desc' => 'Uniquement le logo (sans nom)'],
        'name_only'     => ['icon' => '📝',    'label' => 'Nom seul',  'desc' => 'Nom + slogan (sans logo)'],
        'none'          => ['icon' => '🚫',    'label' => 'Aucun',     'desc' => 'Rien dans le header (minimaliste)'],
    ];
    ?>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin-bottom:16px;">
        <?php foreach ($headerModes as $modeKey => $modeInfo):
            $isActive = $currentMode === $modeKey;
        ?>
        <label class="header-mode-card" data-mode="<?= e($modeKey) ?>"
               style="cursor:pointer;border:2px solid <?= $isActive ? 'var(--navy)' : '#dde6e6' ?>;border-radius:10px;padding:14px 12px;background:<?= $isActive ? '#e6f1f9' : '#fff' ?>;display:block;text-align:center;transition:all .15s;user-select:none;">
            <input type="radio" name="header_mode" value="<?= e($modeKey) ?>" <?= $isActive ? 'checked' : '' ?>
                   style="margin:0 auto 8px;display:block;cursor:pointer;width:18px;height:18px;">
            <div style="font-size:1.8rem;line-height:1;margin-bottom:6px;"><?= $modeInfo['icon'] ?></div>
            <div style="font-weight:600;color:var(--navy);font-size:.88rem;margin-bottom:3px;"><?= e($modeInfo['label']) ?></div>
            <div style="font-size:.72rem;color:#7e9094;line-height:1.4;"><?= e($modeInfo['desc']) ?></div>
        </label>
        <?php endforeach; ?>
    </div>

    <!-- JS pour mettre à jour le visuel (bordure + fond) -->
    <script>
    (function() {
        var cards = document.querySelectorAll('.header-mode-card');
        cards.forEach(function(card) {
            card.addEventListener('click', function() {
                // Activer le radio dedans (au cas où)
                var input = card.querySelector('input[type="radio"]');
                if (input) input.checked = true;
                // Reset visuel sur tous
                cards.forEach(function(c) {
                    c.style.borderColor = '#dde6e6';
                    c.style.background = '#fff';
                });
                // Activer le visuel sur celui cliqué
                card.style.borderColor = '#155059';
                card.style.background = '#e6f1f9';
            });
        });
        // Aussi déclenché quand on clique directement le radio
        document.querySelectorAll('input[name="header_mode"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                cards.forEach(function(c) {
                    var isActive = c.querySelector('input[name="header_mode"]').checked;
                    c.style.borderColor = isActive ? '#155059' : '#dde6e6';
                    c.style.background = isActive ? '#e6f1f9' : '#fff';
                });
            });
        });
    })();
    </script>

    <!-- Slogan personnalisable -->
    <label style="display:block;font-size:.85rem;font-weight:600;color:#444;margin:0 0 4px;">📢 Slogan / Tagline</label>
    <p style="font-size:.72rem;color:var(--text-light);margin:0 0 6px;">Affiché sous le nom du cabinet (modes "Logo + Nom" et "Nom seul"). Laissez vide pour ne rien afficher.</p>
    <input type="text" name="header_tagline" value="<?= e($template['header_tagline'] ?? 'Expertise comptable') ?>" maxlength="200"
           placeholder="Ex: Expertise comptable, Conseil & Audit, Votre partenaire financier..."
           style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;box-sizing:border-box;">
</div>

<!-- ============================================================ -->
<!-- BLOC TITRE DU DOCUMENT (v3.3) -->
<!-- ============================================================ -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:14px;">
    <h2 style="margin:0 0 6px;color:var(--navy);font-size:1.05rem;">📝 Titre du document</h2>
    <p style="margin:0 0 14px;color:var(--text-light);font-size:.85rem;">
        Personnalisez le titre affiché en haut du document (uniquement pour les factures, pas pour les devis/avoirs).
        Exemples : <strong>FACTURE</strong> (par défaut), <strong>NOTE D'HONORAIRES</strong> (experts-comptables, avocats, médecins, notaires), <strong>ÉTAT D'HONORAIRES</strong>, etc.
    </p>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div>
            <label style="display:block;font-size:.85rem;font-weight:600;color:#444;margin:0 0 4px;">🇫🇷 Titre français</label>
            <p style="font-size:.72rem;color:var(--text-light);margin:0 0 6px;">Laissez vide pour utiliser "FACTURE" par défaut.</p>
            <input type="text" name="document_title" value="<?= e($template['document_title'] ?? '') ?>" maxlength="100"
                   placeholder="FACTURE"
                   style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;font-weight:600;letter-spacing:1px;box-sizing:border-box;text-transform:uppercase;">
        </div>
        <div>
            <label style="display:block;font-size:.85rem;font-weight:600;color:#444;margin:0 0 4px;">🇲🇦 Titre arabe (bilingue)</label>
            <p style="font-size:.72rem;color:var(--text-light);margin:0 0 6px;">Laissez vide pour utiliser "فاتورة" par défaut.</p>
            <input type="text" name="document_title_ar" value="<?= e($template['document_title_ar'] ?? '') ?>" maxlength="100"
                   placeholder="فاتورة" dir="rtl"
                   style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;font-weight:600;box-sizing:border-box;">
        </div>
    </div>

    <!-- Suggestions rapides -->
    <div style="margin-top:12px;padding:10px 12px;background:#f4f7f7;border-radius:6px;font-size:.78rem;color:#7e9094;">
        💡 <strong>Suggestions courantes au Maroc :</strong>
        <button type="button" onclick="setDocTitle('FACTURE', 'فاتورة')" style="margin:0 4px;padding:3px 8px;background:#fff;border:1px solid #c4d0d0;border-radius:6px;cursor:pointer;font-size:.75rem;">FACTURE</button>
        <button type="button" onclick="setDocTitle(&quot;NOTE D'HONORAIRES&quot;, 'أتعاب')" style="margin:0 4px;padding:3px 8px;background:#fff;border:1px solid #c4d0d0;border-radius:6px;cursor:pointer;font-size:.75rem;">NOTE D'HONORAIRES</button>
        <button type="button" onclick="setDocTitle(&quot;ÉTAT D'HONORAIRES&quot;, 'كشف أتعاب')" style="margin:0 4px;padding:3px 8px;background:#fff;border:1px solid #c4d0d0;border-radius:6px;cursor:pointer;font-size:.75rem;">ÉTAT D'HONORAIRES</button>
        <button type="button" onclick="setDocTitle('MÉMOIRE', 'مذكرة')" style="margin:0 4px;padding:3px 8px;background:#fff;border:1px solid #c4d0d0;border-radius:6px;cursor:pointer;font-size:.75rem;">MÉMOIRE</button>
    </div>

    <script>
    function setDocTitle(fr, ar) {
        var f = document.querySelector('input[name="document_title"]');
        var a = document.querySelector('input[name="document_title_ar"]');
        if (f) f.value = fr;
        if (a) a.value = ar;
    }
    </script>
</div>

<!-- ============================================================ -->
<!-- BLOC TEXTES LIBRES (existant) -->
<!-- ============================================================ -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
    <h2 style="margin:0 0 8px;color:var(--navy);font-size:1.05rem;">📑 Textes libres</h2>

    <label style="display:block;font-size:.78rem;font-weight:600;color:#444;margin:0 0 4px;">En-tête additionnel</label>
    <p style="font-size:.7rem;color:var(--text-light);margin:0 0 6px;">Affiché au-dessus du logo (optionnel).</p>
    <textarea name="header_text" rows="2"
              style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:inherit;resize:vertical;margin-bottom:12px;"><?= e($template['header_text'] ?? '') ?></textarea>

    <label style="display:block;font-size:.78rem;font-weight:600;color:#444;margin:0 0 4px;">Pied de page additionnel</label>
    <p style="font-size:.7rem;color:var(--text-light);margin:0 0 6px;">Si rempli, remplace les conditions de paiement/acceptation par défaut.</p>
    <textarea name="footer_text" rows="2"
              style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:inherit;resize:vertical;"><?= e($template['footer_text'] ?? '') ?></textarea>
</div>

</div>

</div>

<!-- ============================================================ -->
<!-- BARRE D'ACTIONS -->
<!-- ============================================================ -->
<div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-top:18px;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
    <a href="/parametrage/templates" style="padding:9px 16px;background:#fff;color:var(--navy);text-decoration:none;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
        ← Annuler
    </a>

    <div style="display:flex;gap:10px;">
        <a href="/parametrage/templates/preview?code=<?= e($template['code']) ?>&amp;doc_type=invoice" target="_blank"
           style="padding:9px 16px;background:#e6f1f9;color:#155059;text-decoration:none;border:1px solid #cfe6f5;border-radius:6px;font-size:.85rem;">
            👁 Aperçu facture
        </a>
        <a href="/parametrage/templates/preview?code=<?= e($template['code']) ?>&amp;doc_type=quote" target="_blank"
           style="padding:9px 16px;background:#e6f1f9;color:#155059;text-decoration:none;border:1px solid #cfe6f5;border-radius:6px;font-size:.85rem;">
            👁 Aperçu devis
        </a>
        <button type="submit" style="padding:9px 22px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.88rem;font-weight:600;cursor:pointer;">
            💾 Enregistrer
        </button>
    </div>
</div>

</form>

<div class="alert-info" style="background:#e6f1f9;border-left:4px solid #2d7fb8;padding:14px 16px;margin-top:18px;border-radius:6px;font-size:.82rem;color:#155059;">
    💡 <strong>Astuce :</strong> Modifiez vos paramètres puis utilisez les boutons <strong>"Aperçu"</strong> pour vérifier le rendu
    avant d'enregistrer. <strong>Enregistrez</strong> ensuite pour appliquer les changements à toutes vos futures factures et devis qui utilisent ce template.
</div>
