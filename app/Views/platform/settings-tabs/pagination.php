<?php
/**
 * Settings tab : Pagination globale.
 * Inclus depuis /platform/settings.php quand $tab === 'pagination'
 */
$defaultPerPage = PlatformSettings::getInt('default_per_page', 25);
?>

<h2>📄 Pagination globale</h2>
<p class="panel-subtitle">
    Définit le nombre de lignes affichées par défaut sur toutes les pages listées (clients, dossiers, factures, etc.).
    Les utilisateurs peuvent surcharger ce choix via le dropdown "Lignes" présent sur chaque page.
</p>

<form method="POST" action="/platform/settings/pagination" autocomplete="off">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

    <div class="form-row">
        <div>
            <div class="form-label">Nombre de lignes par défaut</div>
            <div class="form-help">
                Valeur appliquée tant qu'un utilisateur n'a pas choisi sa propre préférence via le dropdown.
                Les valeurs autorisées dans le dropdown utilisateur sont fixées à <strong>10, 25, 50, 100</strong>.
            </div>
        </div>
        <div class="form-control">
            <select name="default_per_page" required>
                <?php foreach ([10, 15, 20, 25, 30, 50, 75, 100] as $opt): ?>
                <option value="<?= $opt ?>" <?= ((int)$defaultPerPage === $opt) ? 'selected' : '' ?>>
                    <?= $opt ?> lignes par page
                </option>
                <?php endforeach; ?>
            </select>
            <div class="form-help" style="margin-top:8px;">
                💡 Recommandé : <strong>25 lignes</strong> (équilibre entre densité et performance).
            </div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Réinitialiser tous les utilisateurs</div>
            <div class="form-help">
                Efface les préférences mémorisées en session pour tous les utilisateurs.
                À la prochaine connexion, ils utiliseront à nouveau la valeur par défaut ci-dessus.
            </div>
        </div>
        <div class="form-control">
            <label class="toggle-switch" style="display:inline-flex;cursor:pointer;">
                <input type="checkbox" name="reset_user_prefs" value="1">
                <span><strong>Réinitialiser à la sauvegarde</strong>
                    <div class="toggle-desc">Coche cette case puis "Enregistrer" pour purger les préférences personnelles.</div>
                </span>
            </label>
        </div>
    </div>

    <div class="alert-info" style="margin-top:18px;">
        ℹ️ Le changement s'applique <strong>immédiatement</strong> sur toute l'application : clients, dossiers, missions,
        tâches, factures, devis, paiements, relances, CRM, RH, GED, etc.
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-save">💾 Enregistrer</button>
    </div>
</form>
