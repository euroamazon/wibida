<?php
/**
 * Page d'édition des templates email — Version enrichie v3.
 *
 * Affiche les 16 types de templates groupés en 5 sections :
 *   - 💰 Facturation (6 templates)
 *   - 🌐 Portail client (2)
 *   - ⚖️ Fiscal (3)
 *   - 🔐 Sécurité & onboarding (4)
 *   - 📋 Workflow équipe (1)
 *
 * Variables : $templates (templates du cabinet, indexées par type)
 */

require_once APP_PATH . '/Helpers/EmailTemplateRegistry.php';

$activeType = input('type', 'invoice_send');
$catalog = EmailTemplateRegistry::all();
$bySection = EmailTemplateRegistry::bySection();

// Type actif
if (!isset($catalog[$activeType])) {
    $activeType = 'invoice_send';
}
$activeDef = $catalog[$activeType];
$activeTemplate = $templates[$activeType] ?? null;

// Si pas de template en BDD, utiliser les défauts
$defaults = EmailTemplateRegistry::defaults($activeType);
$currentSubject = $activeTemplate['subject'] ?? $defaults['subject'];
$currentBody = $activeTemplate['body'] ?? $defaults['body'];
$isActive = $activeTemplate['is_active'] ?? 1;

// Variables disponibles pour ce type
$variables = EmailTemplateRegistry::variablesFor($activeType);
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>

<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/parametrage">Paramètres</a><span class="sep">/</span>
    <span class="cur">Templates email</span>
</div>

<!-- Header -->
<div style="background:linear-gradient(135deg,#155059 0%,#22808f 100%); color:#fff; padding:18px 24px; border-radius:14px; margin-bottom:20px;">
    <h1 style="margin:0 0 4px 0; font-size:1.3rem;">📧 Templates email</h1>
    <p style="margin:0; opacity:.85; font-size:.88rem;">
        Personnalisez les <?= count($catalog) ?> emails envoyés automatiquement par votre cabinet.
        Utilisez les variables <code style="background:rgba(255,255,255,.15); padding:1px 6px; border-radius:6px;">{{cabinet.name}}</code>, <code style="background:rgba(255,255,255,.15); padding:1px 6px; border-radius:6px;">{{client.name}}</code>, etc.
    </p>
</div>

<div style="display:grid; grid-template-columns: 280px 1fr; gap:18px;">

    <!-- Sidebar avec sections -->
    <div style="background:#fff; border-radius:14px; padding:14px 12px; box-shadow:0 1px 3px rgba(0,0,0,.06); height:fit-content; position:sticky; top:90px;">
        <?php foreach ($bySection as $sectionKey => $section):
            if (empty($section['types'])) continue;
        ?>
        <div style="margin-bottom:14px;">
            <div style="font-size:.72rem; color:#7e9094; text-transform:uppercase; letter-spacing:.5px; font-weight:700; margin:0 0 6px 8px; padding-bottom:4px; border-bottom:1px solid #f3f4f6;">
                <?= $h($section['meta']['label']) ?>
            </div>
            <?php foreach ($section['types'] as $type => $def):
                $isCurrent = $type === $activeType;
                $hasDb = isset($templates[$type]);
                $color = $isCurrent ? '#155059' : '#54686b';
                $bg = $isCurrent ? '#e6f1f9' : 'transparent';
            ?>
            <a href="?type=<?= $h($type) ?>" style="display:flex; align-items:center; gap:8px; padding:7px 10px; text-decoration:none; color:<?= $color ?>; background:<?= $bg ?>; border-radius:6px; font-size:.82rem; font-weight:<?= $isCurrent ? '600' : '500' ?>; margin-bottom:2px; transition:.15s;">
                <span style="flex-shrink:0;"><?= $h($def['icon']) ?></span>
                <span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= $h($def['label']) ?></span>
                <?php if ($hasDb): ?>
                    <span style="width:6px; height:6px; background:#1f9d6b; border-radius:50%; flex-shrink:0;" title="Personnalisé"></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <div style="background:#f4f7f7; padding:8px 10px; border-radius:6px; font-size:.7rem; color:#7e9094; line-height:1.5;">
            <span style="display:inline-block; width:6px; height:6px; background:#1f9d6b; border-radius:50%; margin-right:4px;"></span>
            Template personnalisé en base
        </div>
    </div>

    <!-- Editor -->
    <div>
        <!-- Info template actif -->
        <div style="background:#fff; border-radius:14px; padding:18px 22px; box-shadow:0 1px 3px rgba(0,0,0,.06); margin-bottom:14px;">
            <div style="display:flex; justify-content:space-between; align-items:start; gap:12px; flex-wrap:wrap;">
                <div style="flex:1; min-width:200px;">
                    <h2 style="margin:0 0 4px 0; color:#155059; font-size:1.15rem;">
                        <?= $h($activeDef['icon']) ?> <?= $h($activeDef['label']) ?>
                    </h2>
                    <p style="margin:0; color:#7e9094; font-size:.85rem; line-height:1.5;"><?= $h($activeDef['description']) ?></p>
                </div>
                <?php if (!empty($activeDef['has_fallback'])): ?>
                <span style="background:#fdf3dd; color:#c98a1e; padding:4px 12px; border-radius:14px; font-size:.72rem; font-weight:600; white-space:nowrap;">🛡️ Filet de sécurité actif</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Formulaire d'édition -->
        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:14px;">

            <!-- Edit form -->
            <div style="background:#fff; border-radius:14px; padding:20px 22px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
                <form method="POST" action="/parametrage/email-templates/save">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="type" value="<?= $h($activeType) ?>">

                    <div class="fg" style="margin-bottom:14px;">
                        <label style="display:block; margin-bottom:4px; font-weight:600; color:#155059; font-size:.85rem;">📝 Sujet de l'email</label>
                        <input type="text" name="subject" value="<?= $h($currentSubject) ?>"
                               style="width:100%; padding:9px 12px; border:1px solid #c4d0d0; border-radius:6px; font-size:.92rem; font-family:monospace; box-sizing:border-box;"
                               required>
                    </div>

                    <div class="fg" style="margin-bottom:14px;">
                        <label style="display:block; margin-bottom:4px; font-weight:600; color:#155059; font-size:.85rem;">✉️ Corps du message</label>
                        <textarea name="body" rows="14"
                                  style="width:100%; padding:10px 12px; border:1px solid #c4d0d0; border-radius:6px; font-family:monospace; font-size:.85rem; line-height:1.55; box-sizing:border-box; resize:vertical;"
                                  required><?= $h($currentBody) ?></textarea>
                        <small style="color:#7e9094; font-size:.78rem;">Les sauts de ligne sont préservés. HTML basique autorisé.</small>
                    </div>

                    <div class="fg" style="margin-bottom:16px;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:.88rem;">
                            <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>>
                            <span>Template actif (envoi automatique activé)</span>
                        </label>
                    </div>

                    <div style="display:flex; gap:8px; justify-content:flex-end; flex-wrap:wrap;">
                        <?php if (isset($templates[$activeType])): ?>
                        <form method="POST" action="/parametrage/email-templates/reset" style="display:inline;" onsubmit="return confirm('Réinitialiser ce template aux valeurs par défaut ?');">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="type" value="<?= $h($activeType) ?>">
                            <button type="submit" class="btn btn-out" style="font-size:.85rem;">🔄 Réinitialiser</button>
                        </form>
                        <?php endif; ?>
                        <button type="button" class="btn btn-out" onclick="previewTemplate()" style="font-size:.85rem;">👁️ Aperçu</button>
                        <button type="submit" class="btn btn-navy" style="font-size:.88rem;">💾 Enregistrer</button>
                    </div>
                </form>
            </div>

            <!-- Variables disponibles -->
            <div style="background:#fff; border-radius:14px; padding:18px 20px; box-shadow:0 1px 3px rgba(0,0,0,.06); height:fit-content;">
                <h3 style="margin:0 0 12px 0; color:#155059; font-size:.95rem;">🔤 Variables disponibles</h3>
                <p style="font-size:.78rem; color:#7e9094; margin:0 0 12px 0;">Cliquez pour copier.</p>

                <div style="max-height:430px; overflow-y:auto;">
                    <?php foreach ($variables as $varName => $varLabel): ?>
                    <div onclick="copyVar('{{<?= $h($varName) ?>}}')" style="padding:6px 8px; border-radius:6px; cursor:pointer; margin-bottom:3px; font-size:.78rem; transition:.15s;" onmouseover="this.style.background='#e6f1f9'" onmouseout="this.style.background='transparent'">
                        <code style="color:#155059; font-weight:600;">{{<?= $h($varName) ?>}}</code>
                        <div style="color:#9aa9ab; font-size:.72rem; margin-top:2px;"><?= $h($varLabel) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Preview area -->
        <div id="preview-area" style="display:none; background:#fff; border-radius:14px; padding:20px 22px; box-shadow:0 1px 3px rgba(0,0,0,.06); margin-top:14px;">
            <h3 style="margin:0 0 12px 0; color:#155059;">👁️ Aperçu de l'email</h3>
            <div style="border:1px solid #dde6e6; border-radius:10px; padding:14px; background:#f4f7f7;">
                <div style="font-size:.72rem; color:#7e9094; text-transform:uppercase; font-weight:600; margin-bottom:4px;">Sujet</div>
                <div id="preview-subject" style="font-weight:600; color:#103c42; margin-bottom:14px;"></div>

                <div style="font-size:.72rem; color:#7e9094; text-transform:uppercase; font-weight:600; margin-bottom:4px;">Corps du message</div>
                <div id="preview-body" style="white-space:pre-wrap; color:#103c42; font-size:.9rem; line-height:1.5;"></div>
            </div>
            <p style="font-size:.78rem; color:#9aa9ab; margin-top:8px;">⚠️ Les variables ne sont pas remplacées dans l'aperçu (besoin de données réelles).</p>
        </div>
    </div>
</div>

<script>
function copyVar(text) {
    navigator.clipboard.writeText(text).then(function() {
        // Toast simple
        var t = document.createElement('div');
        t.textContent = '✓ Copié : ' + text;
        t.style.cssText = 'position:fixed;bottom:24px;right:24px;background:#1f9d6b;color:#fff;padding:10px 18px;border-radius:10px;z-index:9999;font-size:.88rem;box-shadow:0 4px 12px rgba(0,0,0,.15);';
        document.body.appendChild(t);
        setTimeout(function() { t.remove(); }, 1500);
    });
}

function previewTemplate() {
    var area = document.getElementById('preview-area');
    document.getElementById('preview-subject').textContent = document.querySelector('input[name="subject"]').value;
    document.getElementById('preview-body').textContent = document.querySelector('textarea[name="body"]').value;
    area.style.display = 'block';
    area.scrollIntoView({behavior: 'smooth'});
}
</script>
