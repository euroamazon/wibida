<div style="padding:25px;max-width:1300px;margin:0 auto;">

    <!-- En-tête -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:25px;flex-wrap:wrap;gap:15px;">
        <div>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">🎛️ Permissions du tableau de bord</h1>
            <p style="color:var(--text-light);margin:0;font-size:.9rem;max-width:800px;">
                Contrôlez qui voit quoi dans le dashboard et sur la page Rentabilité.
                Les informations marquées <strong style="color:#e0564a;">INFO SENSIBLE</strong>
                (CA, factures, rentabilité) doivent être limitées aux personnes autorisées.
            </p>
        </div>
        <form method="POST" action="/parametrage/dashboard-permissions/reset"
              data-confirm="Réinitialiser toutes les permissions aux valeurs par défaut ?">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <button type="submit" style="padding:8px 14px;background:#eaf0f0;color:#555;border:1px solid #ddd;border-radius:6px;font-size:.85rem;cursor:pointer;">
                ↺ Valeurs par défaut
            </button>
        </form>
    </div>

    <!-- Info banner -->
    <div style="background:#fdf3dd;border-left:4px solid #e0a82e;border-radius:6px;padding:12px 16px;margin-bottom:25px;font-size:.88rem;line-height:1.5;">
        <strong style="color:#c98a1e;">💡 Comment ça marche ?</strong><br>
        <span style="color:#555;">
            Cochez la case dans chaque cellule pour <strong>autoriser</strong> un rôle à voir ce widget.
            Les <strong>Administrateurs Cabinet</strong> ont toujours accès à tout (verrou 🔒).
            Pour les collaborateurs juniors, même si un widget est activé, les données affichées sont
            <strong>automatiquement filtrées</strong> (ex: ses propres tâches, ses propres heures).
        </span>
    </div>

    <!-- Formulaire principal -->
    <form method="POST" action="/parametrage/dashboard-permissions/save">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <!-- En-tête tableau -->
            <table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr style="background:var(--navy);color:#fff;">
                        <th style="padding:14px 18px;text-align:left;font-weight:600;font-size:.9rem;min-width:280px;">
                            Widget du dashboard
                        </th>
                        <?php foreach ($roles as $roleName => $roleMeta): ?>
                        <th style="padding:14px 10px;text-align:center;font-weight:600;font-size:.85rem;min-width:130px;">
                            <?= e($roleMeta['label']) ?>
                            <?php if (!empty($roleMeta['locked'])): ?>
                                <div style="font-size:.7rem;opacity:.8;margin-top:2px;">🔒 Verrouillé</div>
                            <?php else: ?>
                                <div style="font-size:.7rem;opacity:.6;margin-top:2px;"><?= e($roleMeta['desc']) ?></div>
                            <?php endif; ?>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($widgets as $widgetCode => $widgetMeta):
                        $isSensitive = strpos($widgetMeta['desc'], 'INFO SENSIBLE') !== false;
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;<?= $isSensitive ? 'background:#f4f7f7;' : '' ?>">
                        <!-- Description widget -->
                        <td style="padding:14px 18px;vertical-align:top;">
                            <div style="font-weight:600;color:var(--navy);margin-bottom:3px;">
                                <span style="font-size:1.1rem;margin-right:6px;"><?= $widgetMeta['icon'] ?></span>
                                <?= e($widgetMeta['label']) ?>
                            </div>
                            <div style="font-size:.78rem;color:var(--text-light);line-height:1.4;">
                                <?= preg_replace('/(INFO SENSIBLE)/', '<strong style="color:#e0564a;">$1</strong>', e($widgetMeta['desc'])) ?>
                            </div>
                        </td>

                        <!-- Cellules par rôle -->
                        <?php foreach ($roles as $roleName => $roleMeta):
                            $currentValue = $perms[$widgetCode][$roleName] ?? false;
                            $locked = !empty($roleMeta['locked']);
                        ?>
                        <td style="padding:14px 10px;text-align:center;vertical-align:middle;">
                            <?php if ($locked): ?>
                                <!-- Verrouillé : toujours actif, non modifiable -->
                                <div style="display:inline-block;position:relative;">
                                    <span style="display:inline-block;width:44px;height:24px;background:var(--navy);border-radius:18px;position:relative;">
                                        <span style="position:absolute;top:3px;right:3px;width:18px;height:18px;background:#fff;border-radius:50%;"></span>
                                    </span>
                                    <div style="font-size:.65rem;color:var(--text-light);margin-top:3px;">🔒 Auto</div>
                                </div>
                            <?php else: ?>
                                <label style="position:relative;display:inline-block;width:44px;height:24px;cursor:pointer;">
                                    <input type="checkbox"
                                           name="perms[<?= e($widgetCode) ?>][<?= e($roleName) ?>]"
                                           value="1"
                                           <?= $currentValue ? 'checked' : '' ?>
                                           class="toggle-switch"
                                           style="opacity:0;width:0;height:0;">
                                    <span class="toggle-track" data-checked="<?= $currentValue ? '1' : '0' ?>"
                                          style="position:absolute;top:0;left:0;right:0;bottom:0;
                                                 background:<?= $currentValue ? '#1f9d6b' : '#ccc' ?>;
                                                 transition:.2s;border-radius:18px;"></span>
                                    <span class="toggle-thumb"
                                          style="position:absolute;top:3px;left:<?= $currentValue ? '23px' : '3px' ?>;
                                                 width:18px;height:18px;background:#fff;border-radius:50%;
                                                 transition:.2s;"></span>
                                </label>
                            <?php endif; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Barre d'action sticky en bas -->
        <div style="position:sticky;bottom:20px;margin-top:20px;background:#fff;padding:15px 20px;border-radius:10px;
                    box-shadow:0 4px 12px rgba(0,0,0,.1);display:flex;justify-content:space-between;align-items:center;gap:15px;">
            <span style="font-size:.85rem;color:var(--text-light);">
                💾 N'oubliez pas de sauvegarder pour appliquer vos changements.
            </span>
            <button type="submit" style="padding:10px 24px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">
                ✓ Enregistrer les permissions
            </button>
        </div>
    </form>

    <!-- Légende -->
    <div style="background:#eaf0f0;border-radius:10px;padding:15px 20px;margin-top:20px;font-size:.85rem;color:var(--text-light);">
        <strong style="color:var(--navy);">📋 Rappel des rôles CabExpert :</strong>
        <ul style="margin:8px 0;padding-left:20px;">
            <li><strong>Administrateur Cabinet</strong> : gère le cabinet (toujours tout accès)</li>
            <li><strong>Expert-Comptable</strong> : direction opérationnelle, associé</li>
            <li><strong>Collaborateur Senior</strong> : manage une équipe de collaborateurs</li>
            <li><strong>Collaborateur</strong> : collaborateur junior, traite ses missions assignées</li>
            <li><strong>Accueil / RH / Secrétaire</strong> : personnel administratif (pas d'accès production comptable)</li>
        </ul>
    </div>
</div>

<!-- JS pour le feedback visuel des switches -->
<script>
document.addEventListener('change', function(e) {
    if (!e.target.classList.contains('toggle-switch')) return;
    const label = e.target.closest('label');
    if (!label) return;
    const track = label.querySelector('.toggle-track');
    const thumb = label.querySelector('.toggle-thumb');
    if (e.target.checked) {
        track.style.background = '#1f9d6b';
        thumb.style.left = '23px';
    } else {
        track.style.background = '#ccc';
        thumb.style.left = '3px';
    }
});
</script>
