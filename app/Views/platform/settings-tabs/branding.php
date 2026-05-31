<!-- Tab BRANDING -->
<h2>🏢 Branding de la plateforme</h2>
<div class="panel-subtitle">Personnalisation du nom, logo et couleurs de l'application.</div>

<form method="POST" action="/platform/settings/branding" enctype="multipart/form-data">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

    <div class="form-row">
        <div>
            <div class="form-label">Nom de l'application *</div>
            <div class="form-help">Affiché dans le titre, sidebar et emails</div>
        </div>
        <div class="form-control">
            <input type="text" name="app_name" value="<?= e($branding['app_name'] ?? 'CabExpert') ?>" required>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Slogan / Description</div>
            <div class="form-help">Affiché sur la page de login</div>
        </div>
        <div class="form-control">
            <input type="text" name="app_tagline" value="<?= e($branding['app_tagline'] ?? '') ?>" placeholder="Ex: La plateforme des cabinets comptables marocains">
        </div>
    </div>

    <!-- Logo : upload fichier OU URL -->
    <div class="form-row">
        <div>
            <div class="form-label">Logo</div>
            <div class="form-help">Upload de fichier OU URL externe</div>
        </div>
        <div class="form-control">
            <?php $currentLogo = $branding['app_logo_url'] ?? ''; ?>
            <?php if (!empty($currentLogo)): ?>
            <div style="background:#eaf0f0;border-radius:10px;padding:14px;margin-bottom:12px;text-align:center;">
                <div style="font-size:.78rem;color:#666;margin-bottom:8px;">Logo actuel :</div>
                <img src="<?= e($currentLogo) ?>" alt="Logo actuel" style="max-height:60px;max-width:200px;object-fit:contain;background:#fff;padding:6px;border-radius:6px;">
                <div style="font-size:.7rem;color:#888;margin-top:6px;font-family:monospace;"><?= e($currentLogo) ?></div>
            </div>
            <?php endif; ?>

            <div style="background:#fff;border:2px dashed #ccc;border-radius:10px;padding:16px;margin-bottom:10px;">
                <label style="font-size:.85rem;font-weight:600;color:#155059;display:block;margin-bottom:6px;">📤 Uploader un fichier (recommandé)</label>
                <input type="file" name="app_logo_file" accept="image/png,image/jpeg,image/gif,image/svg+xml,image/webp" style="font-size:.85rem;">
                <div style="font-size:.72rem;color:#666;margin-top:6px;">PNG, JPG, GIF, SVG ou WebP — max 2 Mo. Recommandé : 200×60 px (paysage), fond transparent.</div>
            </div>

            <div style="background:#eaf0f0;padding:12px;border-radius:6px;">
                <label style="font-size:.8rem;font-weight:600;color:#155059;display:block;margin-bottom:4px;">🌐 OU saisir une URL externe</label>
                <input type="text" name="app_logo_url" value="<?= e($currentLogo) ?>" placeholder="/uploads/branding/logo.png ou https://...">
                <div style="font-size:.72rem;color:#666;margin-top:4px;">Si vous uploadez un fichier ci-dessus, ce champ sera ignoré.</div>
            </div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Couleur principale</div>
            <div class="form-help">Sidebar, header, navigation. <strong>Défaut :</strong> <code>#0b2b2f</code> (bleu marine)</div>
        </div>
        <div class="form-control">
            <div class="form-inline" style="gap:10px;align-items:center;">
                <?php $pc = $branding['primary_color'] ?? ''; if (!preg_match('/^#[0-9a-fA-F]{6}$/', $pc)) $pc = '#0b2b2f'; ?>
                <input type="color" name="primary_color" id="primary_color" value="<?= e($pc) ?>" style="width:60px;height:38px;cursor:pointer;border:1px solid #ddd;border-radius:6px;" oninput="updateColorPreview('primary')">
                <input type="text" id="primary_color_text" value="<?= e($pc) ?>" pattern="^#[0-9a-fA-F]{6}$" style="width:90px;font-family:monospace;font-size:.85rem;padding:8px;" oninput="updateColorPreview('primary', true)">
                <button type="button" onclick="resetColor('primary')" style="background:#fff;color:#666;border:1px solid #ddd;padding:6px 12px;border-radius:6px;font-size:.78rem;cursor:pointer;" title="Réinitialiser au défaut">↺ Défaut</button>
                <div id="primary_preview" style="width:80px;height:38px;border-radius:6px;background:<?= e($pc) ?>;border:1px solid rgba(0,0,0,.1);"></div>
            </div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Couleur d'accent</div>
            <div class="form-help">Boutons principaux, éléments actifs. <strong>Défaut :</strong> <code>#e0a82e</code> (doré)</div>
        </div>
        <div class="form-control">
            <div class="form-inline" style="gap:10px;align-items:center;">
                <?php $ac = $branding['accent_color'] ?? ''; if (!preg_match('/^#[0-9a-fA-F]{6}$/', $ac)) $ac = '#e0a82e'; ?>
                <input type="color" name="accent_color" id="accent_color" value="<?= e($ac) ?>" style="width:60px;height:38px;cursor:pointer;border:1px solid #ddd;border-radius:6px;" oninput="updateColorPreview('accent')">
                <input type="text" id="accent_color_text" value="<?= e($ac) ?>" pattern="^#[0-9a-fA-F]{6}$" style="width:90px;font-family:monospace;font-size:.85rem;padding:8px;" oninput="updateColorPreview('accent', true)">
                <button type="button" onclick="resetColor('accent')" style="background:#fff;color:#666;border:1px solid #ddd;padding:6px 12px;border-radius:6px;font-size:.78rem;cursor:pointer;" title="Réinitialiser au défaut">↺ Défaut</button>
                <div id="accent_preview" style="width:80px;height:38px;border-radius:6px;background:<?= e($ac) ?>;border:1px solid rgba(0,0,0,.1);"></div>
            </div>
        </div>
    </div>

    <!-- Preview combinée des 2 couleurs -->
    <div class="form-row">
        <div>
            <div class="form-label">Aperçu</div>
            <div class="form-help">Visuel rapide</div>
        </div>
        <div class="form-control">
            <div id="branding_preview" style="border-radius:10px;overflow:hidden;border:1px solid #ddd;max-width:520px;">
                <!-- Mini sidebar simulée -->
                <div style="display:flex;height:120px;">
                    <div id="preview_sidebar" style="width:140px;background:<?= e($pc) ?>;color:#fff;padding:14px;font-size:.78rem;display:flex;flex-direction:column;justify-content:space-between;">
                        <div style="font-weight:700;font-size:.85rem;color:<?= e($ac) ?>;"><?= e($branding['app_name'] ?? 'CabExpert') ?></div>
                        <div style="opacity:.7;">📊 Dashboard<br>🏢 Cabinets<br>👥 Clients</div>
                    </div>
                    <div style="flex:1;background:#f4f7f7;padding:14px;display:flex;flex-direction:column;gap:8px;">
                        <div style="font-size:.75rem;color:#666;">Boutons :</div>
                        <button id="preview_btn_primary" type="button" style="background:<?= e($pc) ?>;color:#fff;border:0;padding:7px 14px;border-radius:6px;font-size:.78rem;font-weight:600;cursor:default;align-self:flex-start;">Primaire</button>
                        <button id="preview_btn_accent" type="button" style="background:<?= e($ac) ?>;color:#fff;border:0;padding:7px 14px;border-radius:6px;font-size:.78rem;font-weight:600;cursor:default;align-self:flex-start;">Accent</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bouton reset GLOBAL -->
    <div class="form-row">
        <div>
            <div class="form-label"></div>
        </div>
        <div class="form-control">
            <button type="button" onclick="resetAllColors()" style="background:#fdf3dd;color:#c98a1e;border:1px solid #f2c14e;padding:9px 18px;border-radius:6px;font-size:.85rem;font-weight:600;cursor:pointer;">
                ↺ Réinitialiser TOUTES les couleurs aux défauts
            </button>
            <div style="font-size:.75rem;color:#666;margin-top:4px;">Restaure le bleu marine et le doré d'origine.</div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Email de support</div>
            <div class="form-help">Affiché dans le footer et emails automatiques</div>
        </div>
        <div class="form-control">
            <input type="email" name="support_email" value="<?= e($branding['support_email'] ?? '') ?>" placeholder="support@cabexpert.com">
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Téléphone de support</div>
            <div class="form-help">Optionnel</div>
        </div>
        <div class="form-control">
            <input type="text" name="support_phone" value="<?= e($branding['support_phone'] ?? '') ?>" placeholder="+212 5 22 00 00 00">
        </div>
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-save">💾 Enregistrer branding</button>
    </div>
</form>

<div class="alert-info" style="margin-top:24px;">
    💡 <strong>Important après modification :</strong>
    <ul style="margin:6px 0 0 0;padding-left:22px;font-size:.88rem;">
        <li><strong>Nom et logo</strong> : changements visibles immédiatement après <kbd>F5</kbd></li>
        <li><strong>Couleurs</strong> : appliquées globalement à toute l'application (sidebar, boutons, éléments actifs)</li>
        <li><strong>Logo uploadé</strong> : stocké dans <code>/public/uploads/branding/</code></li>
    </ul>
</div>

<script>
// Couleurs par défaut (doivent matcher PlatformSettings::DEFAULT_*_COLOR)
const DEFAULT_PRIMARY = '#0b2b2f';
const DEFAULT_ACCENT  = '#e0a82e';

function updateColorPreview(type, fromText) {
    const colorInput = document.getElementById(type + '_color');
    const textInput = document.getElementById(type + '_color_text');
    const preview = document.getElementById(type + '_preview');

    if (fromText) {
        // Utilisateur tape dans le champ texte
        const val = textInput.value.trim();
        if (/^#[0-9a-fA-F]{6}$/.test(val)) {
            colorInput.value = val;
        } else {
            return; // ne pas mettre à jour si invalide
        }
    } else {
        // Utilisateur clique sur le picker
        textInput.value = colorInput.value;
    }

    const newColor = colorInput.value;
    preview.style.background = newColor;

    // Mettre à jour le preview combiné
    if (type === 'primary') {
        document.getElementById('preview_sidebar').style.background = newColor;
        document.getElementById('preview_btn_primary').style.background = newColor;
    } else {
        document.getElementById('preview_btn_accent').style.background = newColor;
        // Le nom dans la sidebar utilise l'accent
        const brandText = document.querySelector('#preview_sidebar > div:first-child');
        if (brandText) brandText.style.color = newColor;
    }
}

function resetColor(type) {
    const defaultVal = type === 'primary' ? DEFAULT_PRIMARY : DEFAULT_ACCENT;
    document.getElementById(type + '_color').value = defaultVal;
    document.getElementById(type + '_color_text').value = defaultVal;
    updateColorPreview(type);
}

function resetAllColors() {
    if (!confirm('↺ Réinitialiser les 2 couleurs aux valeurs par défaut ?\n\nPrimaire : #0b2b2f (bleu marine)\nAccent : #e0a82e (doré)\n\nNote : il faut ensuite cliquer Enregistrer pour confirmer.')) return;
    resetColor('primary');
    resetColor('accent');
}
</script>
