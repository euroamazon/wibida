<?php
/** Partial : Onglet Comparateur.
 *  Variables : $comparisonMatrix, $colors */

if (empty($comparisonMatrix) || empty($comparisonMatrix['plans'])): ?>
<div class="pp-empty-tab">
    <div class="icn">🔍</div>
    <h3>Aucun plan actif à comparer</h3>
    <p>Active au moins 2 plans pour pouvoir les comparer côte à côte.</p>
</div>
<?php return; endif; ?>

<?php
$cmpPlans = $comparisonMatrix['plans'];
$cmpRows  = $comparisonMatrix['rows'];
?>

<div class="pp-cmp-toolbar">
    <strong style="color:#155059;font-size:.95rem;">🔍 Comparateur — <?= count($cmpPlans) ?> plans actifs</strong>
    <label>
        <input type="checkbox" id="cmp-hide-equal">
        Masquer les lignes identiques
    </label>
    <label>
        <input type="checkbox" id="cmp-modules-only">
        N'afficher que les modules
    </label>
    <a href="/platform/plans/export-pdf" target="_blank" class="btn btn-out btn-sm" style="margin-left:auto;">📄 Exporter en PDF</a>
</div>

<div class="pp-cmp-table-wrap">
<table class="pp-cmp-table">
    <thead>
        <tr>
            <th class="lbl"></th>
            <?php foreach ($cmpPlans as $p):
                $colorHex = $colors[$p['color']]['hex'] ?? '#155059';
            ?>
            <th class="plan-col" style="background:<?= e($colorHex) ?>;">
                <?php if (!empty($p['badge'])): ?>
                    <div class="badge-mini"><?= e($p['badge']) ?></div>
                <?php endif; ?>
                <div class="name"><?= e($p['name']) ?></div>
                <div class="price"><?= e(formatMoney((float)$p['price_monthly'])) ?></div>
                <div class="yearly">/ mois</div>
            </th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($cmpRows as $row):
        $type = $row['type'] ?? 'value';
        if ($type === 'section'): ?>
            <tr class="section" data-cmp-type="section">
                <td colspan="<?= count($cmpPlans) + 1 ?>"><?= e((string)$row['label']) ?></td>
            </tr>
        <?php
            continue;
        endif;

        $isDiff = PlanComparison::hasDiff($row);
        $rowClass = ($type === 'submodule') ? 'submodule' : '';
        if ($isDiff) $rowClass .= ' diff-row';
        else $rowClass .= ' same-row';
    ?>
        <tr class="<?= e(trim($rowClass)) ?>" data-cmp-type="<?= e($type) ?>">
            <td class="lbl">
                <?php if (!empty($row['icon'])): ?><?= e($row['icon']) ?> <?php endif; ?>
                <?= e((string)$row['label']) ?>
            </td>
            <?php foreach ($cmpPlans as $p):
                $val = $row['values'][(int)$p['id']] ?? null;
                if (!$val) { echo '<td class="val">—</td>'; continue; }
            ?>
                <td class="val">
                    <?php if (in_array($type, ['module','submodule'], true)): ?>
                        <?php if ($val['active']): ?>
                            <span class="ok">✓</span>
                        <?php else: ?>
                            <span class="ko">✕</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <?= e((string)$val['display']) ?>
                    <?php endif; ?>
                </td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<div style="margin-top:14px;font-size:.8rem;color:#7e9094;text-align:center;">
    🔆 Les lignes en jaune mettent en évidence les <strong>différences</strong> entre plans.
</div>
