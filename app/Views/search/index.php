<?php
// Construire la liste des types cochés pour pré-cocher les cases
$checkedTypes = $typesFilter ? array_filter(array_map('trim', explode(',', $typesFilter))) : [];
$allChecked = empty($checkedTypes);
?>
<div style="padding:25px;max-width:1100px;margin:0 auto;">

    <!-- En-tête -->
    <div style="margin-bottom:25px;">
        <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">🔍 Recherche globale</h1>
        <p style="color:var(--text-light);margin:0;font-size:.9rem;">
            Recherche dans dossiers, clients, missions, tâches, factures, documents, prospects et utilisateurs.
        </p>
    </div>

    <!-- Formulaire -->
    <form method="GET" action="/search" style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.05);margin-bottom:20px;">
        <div style="display:flex;gap:10px;margin-bottom:15px;">
            <input
                type="text"
                name="q"
                value="<?= e($query) ?>"
                placeholder="Taper au moins 2 caractères : numéro ICE, nom client, référence facture, email..."
                style="flex:1;padding:12px 15px;border:2px solid var(--border);border-radius:6px;font-size:.95rem;"
                autofocus
            >
            <button type="submit" style="padding:12px 30px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;">
                Rechercher
            </button>
        </div>

        <!-- Filtres par type -->
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <label style="font-size:.85rem;color:var(--text-light);margin-right:8px;align-self:center;">Chercher dans :</label>
            <?php foreach ($searchableTypes as $type => $meta): ?>
                <?php $isChecked = $allChecked || in_array($type, $checkedTypes, true); ?>
                <label style="cursor:pointer;padding:6px 12px;border:1px solid <?= $isChecked ? $meta['color'] : 'var(--border)' ?>;
                              background:<?= $isChecked ? $meta['color'] . '15' : '#f4f7f7' ?>;
                              color:<?= $isChecked ? $meta['color'] : 'var(--text-light)' ?>;
                              border-radius:18px;font-size:.8rem;display:inline-flex;align-items:center;gap:5px;user-select:none;">
                    <input type="checkbox" name="types[]" value="<?= e($type) ?>"
                           <?= $isChecked ? 'checked' : '' ?>
                           style="margin:0;accent-color:<?= $meta['color'] ?>;"
                           onchange="this.form.submit()">
                    <?= $meta['icon'] ?> <?= e($meta['label']) ?>
                </label>
            <?php endforeach; ?>
        </div>
    </form>

    <?php if ($query === ''): ?>

        <!-- Pas de recherche -->
        <div style="background:#eaf0f0;border-radius:10px;padding:40px;text-align:center;color:var(--text-light);">
            <div style="font-size:3rem;margin-bottom:10px;">🔎</div>
            <p>Commencez par saisir au moins 2 caractères pour lancer la recherche.</p>
            <p style="font-size:.85rem;margin-top:15px;">
                Astuce : vous pouvez chercher par numéro ICE, téléphone, email, référence, etc.
            </p>
        </div>

    <?php elseif (mb_strlen($query) < 2): ?>

        <div style="background:#fdf3dd;border:1px solid #e08b09;border-radius:10px;padding:15px;color:#c98a1e;">
            ⚠️ La recherche nécessite au moins 2 caractères.
        </div>

    <?php elseif ($totalCount === 0): ?>

        <div style="background:#fff;border-radius:10px;padding:40px;text-align:center;">
            <div style="font-size:3rem;margin-bottom:15px;">🤷</div>
            <h3 style="color:var(--navy);margin:0 0 10px 0;">Aucun résultat trouvé</h3>
            <p style="color:var(--text-light);margin:0;">
                Aucun élément ne correspond à « <strong><?= e($query) ?></strong> ».
            </p>
            <p style="color:var(--text-light);font-size:.85rem;margin-top:10px;">
                Essayez avec moins de caractères, ou vérifiez l'orthographe.
            </p>
        </div>

    <?php else: ?>

        <!-- En-tête résumé -->
        <div style="background:#fff;border-radius:10px;padding:15px 20px;margin-bottom:20px;
                    display:flex;justify-content:space-between;align-items:center;
                    box-shadow:0 2px 8px rgba(0,0,0,.05);">
            <div>
                <strong style="color:var(--navy);"><?= $totalCount ?></strong>
                <span style="color:var(--text-light);">
                    <?= $totalCount > 1 ? 'résultats trouvés pour' : 'résultat trouvé pour' ?>
                </span>
                <strong>« <?= e($query) ?> »</strong>
            </div>
            <div style="font-size:.85rem;color:var(--text-light);">
                <?php
                $summary = [];
                foreach ($resultsByType as $type => $rows) {
                    if (count($rows)) {
                        $summary[] = count($rows) . ' ' . mb_strtolower($searchableTypes[$type]['label']);
                    }
                }
                echo e(implode(' · ', $summary));
                ?>
            </div>
        </div>

        <!-- Résultats par type -->
        <?php foreach ($resultsByType as $type => $rows): ?>
            <?php if (empty($rows)) continue; ?>
            <?php $meta = $searchableTypes[$type]; ?>

            <div style="background:#fff;border-radius:10px;margin-bottom:20px;overflow:hidden;
                        box-shadow:0 2px 8px rgba(0,0,0,.05);border-left:4px solid <?= $meta['color'] ?>;">

                <!-- Header du groupe -->
                <div style="padding:12px 20px;background:<?= $meta['color'] ?>08;border-bottom:1px solid var(--border);">
                    <span style="font-size:1.1rem;"><?= $meta['icon'] ?></span>
                    <strong style="color:<?= $meta['color'] ?>;margin-left:5px;"><?= e($meta['label']) ?></strong>
                    <span style="color:var(--text-light);font-size:.85rem;margin-left:5px;">
                        (<?= count($rows) ?>)
                    </span>
                </div>

                <!-- Lignes résultats -->
                <?php foreach ($rows as $r): ?>
                    <a href="<?= e($r['_url']) ?>"
                       style="display:block;padding:12px 20px;border-bottom:1px solid #eaf0f0;
                              text-decoration:none;color:var(--navy);transition:background .15s;"
                       onmouseover="this.style.background='#f4f7f7'"
                       onmouseout="this.style.background='#fff'">
                        <div style="font-weight:600;margin-bottom:3px;">
                            <?= e($r['_title']) ?>
                        </div>
                        <?php if (!empty($r['_subtitle'])): ?>
                            <div style="font-size:.8rem;color:var(--text-light);">
                                <?= e($r['_subtitle']) ?>
                            </div>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>

                <?php if (count($rows) === 10): ?>
                    <div style="padding:10px 20px;background:#f4f7f7;font-size:.8rem;color:var(--text-light);text-align:center;">
                        Affichage des 10 premiers résultats · affinez la recherche pour plus de précision
                    </div>
                <?php endif; ?>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<script>
// Décocher toutes les autres cases si l'utilisateur en coche une spécifique
// (ou re-cocher tout si aucune n'est cochée)
document.querySelectorAll('input[name="types[]"]').forEach(cb => {
    cb.addEventListener('change', function() {
        const checked = document.querySelectorAll('input[name="types[]"]:checked');
        if (checked.length === 0) {
            // Si aucune case : re-cocher toutes pour avoir "tous types"
            document.querySelectorAll('input[name="types[]"]').forEach(c => c.checked = true);
        }
    });
});
</script>
