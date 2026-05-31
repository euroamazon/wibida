<!-- Tab MAINTENANCE -->
<h2>🚧 Maintenance et messages globaux</h2>
<div class="panel-subtitle">Mode maintenance pour faire des updates, et bandeau d'annonce visible par tous.</div>

<form method="POST" action="/platform/settings/maintenance">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

    <h3 style="margin:0 0 10px 0;font-size:1rem;color:var(--navy);">🚧 Mode maintenance</h3>

    <?php if (($maintenance['maintenance_mode'] ?? '0') === '1'): ?>
    <div class="alert-warning">
        🚨 <strong>Mode maintenance ACTIF</strong> — Les utilisateurs ne peuvent pas se connecter (sauf super-admins).
    </div>
    <?php endif; ?>

    <div class="form-row">
        <div>
            <div class="form-label">Activer mode maintenance</div>
            <div class="form-help">Bloque l'accès à tous les utilisateurs sauf super-admins</div>
        </div>
        <div class="form-control">
            <label class="toggle-switch" style="background:<?= ($maintenance['maintenance_mode'] ?? '0') === '1' ? '#fdf3dd' : '#f4f7f7' ?>;">
                <input type="checkbox" name="maintenance_mode" value="1" <?= ($maintenance['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>>
                <span><strong>Activer la maintenance</strong></span>
            </label>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Message de maintenance</div>
            <div class="form-help">Affiché à la place de l'application</div>
        </div>
        <div class="form-control">
            <textarea name="maintenance_message" rows="3" style="width:100%;"><?= e($maintenance['maintenance_message'] ?? '') ?></textarea>
        </div>
    </div>

    <h3 style="margin:30px 0 10px 0;font-size:1rem;color:var(--navy);">📣 Bandeau d'annonce global</h3>
    <p style="font-size:.82rem;color:var(--text-light);margin:0 0 14px 0;">Visible par tous les utilisateurs même hors maintenance (ex: "Mise à jour prévue ce dimanche à 22h").</p>

    <div class="form-row">
        <div>
            <div class="form-label">Activer le bandeau</div>
            <div class="form-help">Affiché en haut de toutes les pages</div>
        </div>
        <div class="form-control">
            <label class="toggle-switch">
                <input type="checkbox" name="global_banner_enabled" value="1" <?= ($maintenance['global_banner_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                <span><strong>Afficher le bandeau</strong></span>
            </label>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Message</div>
            <div class="form-help">Texte affiché (supporte HTML simple)</div>
        </div>
        <div class="form-control">
            <textarea name="global_banner_message" rows="2" style="width:100%;"><?= e($maintenance['global_banner_message'] ?? '') ?></textarea>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Type du bandeau</div>
            <div class="form-help">Détermine la couleur</div>
        </div>
        <div class="form-control">
            <select name="global_banner_type" style="max-width:300px;">
                <option value="info"    <?= ($maintenance['global_banner_type'] ?? '') === 'info'    ? 'selected' : '' ?>>ℹ️ Info (bleu)</option>
                <option value="success" <?= ($maintenance['global_banner_type'] ?? '') === 'success' ? 'selected' : '' ?>>✅ Succès (vert)</option>
                <option value="warning" <?= ($maintenance['global_banner_type'] ?? '') === 'warning' ? 'selected' : '' ?>>⚠️ Avertissement (orange)</option>
                <option value="danger"  <?= ($maintenance['global_banner_type'] ?? '') === 'danger'  ? 'selected' : '' ?>>🚨 Danger (rouge)</option>
            </select>
        </div>
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-save">💾 Enregistrer</button>
    </div>
</form>
