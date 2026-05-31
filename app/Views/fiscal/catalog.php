<?php
/**
 * Vue : Catalogue référentiel des obligations fiscales.
 * Variables : $catalog (groupé par catégorie)
 */

$categoryColors = TaxObligationService::CATEGORIES;
$frequencies = TaxObligationService::FREQUENCIES;
?>

<style>
.cat-wrap { max-width: 1200px; margin: 0 auto; }
.cat-header {
    background: linear-gradient(135deg, #0b2b2f 0%, #155059 100%);
    color: #fff; padding: 20px 26px; border-radius: 14px;
    margin-bottom: 18px; box-shadow: 0 4px 14px rgba(15,28,79,.18);
}
.cat-header h1 { margin: 0 0 4px; color: #fff; font-size: 1.5rem; }
.cat-header .sub { font-size: .85rem; opacity: .85; }

.cat-toc {
    background: #fff; border-radius: 10px; padding: 12px 16px;
    margin-bottom: 16px; box-shadow: 0 2px 6px rgba(0,0,0,.05);
    display: flex; flex-wrap: wrap; gap: 8px; align-items: center;
}
.cat-toc strong { font-size: .85rem; color: #5a6b6e; margin-right: 6px; }
.cat-toc a {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 5px 11px; background: #eaf0f0;
    border-radius: 14px; text-decoration: none;
    font-size: .8rem; font-weight: 600; color: #155059;
    transition: all .15s;
}
.cat-toc a:hover { background: #155059; color: #fff; transform: translateY(-1px); }

.cat-section {
    background: #fff; border-radius:14px; padding: 18px 22px;
    margin-bottom: 14px; box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.cat-section-head {
    display: flex; justify-content: space-between; align-items: center;
    padding-bottom: 12px; border-bottom: 2px solid #eaf0f0; margin-bottom: 12px;
    flex-wrap: wrap; gap: 8px;
}
.cat-section-head h2 {
    margin: 0; font-size: 1.1rem; font-weight: 700;
    color: var(--c, #155059);
    display: flex; align-items: center; gap: 8px;
}
.cat-section-head .count {
    background: var(--c, #155059); color: #fff;
    padding: 2px 10px; border-radius:14px;
    font-size: .72rem; font-weight: 700;
}

.cat-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 12px;
}
.cat-item {
    background: #f4f7f7; border: 1px solid #dde6e6;
    border-radius:10px; padding: 12px 14px;
    transition: all .15s;
    border-left: 4px solid var(--c, #155059);
}
.cat-item:hover {
    transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,.06);
    background: #fff;
}
.cat-item-head {
    display: flex; gap: 8px; align-items: flex-start; margin-bottom: 8px;
}
.cat-item-icn { font-size: 1.4rem; flex-shrink: 0; }
.cat-item-name {
    font-weight: 700; color: #0b2b2f;
    font-size: .92rem; line-height: 1.3;
    flex: 1;
}
.cat-item-code {
    font-family: monospace; font-size: .68rem;
    background: rgba(0,0,0,.06); color: #5a6b6e;
    padding: 1px 6px; border-radius:6px;
    flex-shrink: 0;
}
.cat-item-desc {
    font-size: .78rem; color: #7e9094; line-height: 1.4;
    margin-bottom: 8px;
}
.cat-item-meta {
    display: flex; flex-wrap: wrap; gap: 6px;
    padding-top: 8px; border-top: 1px solid #dde6e6;
}
.cat-item-meta .pill {
    display: inline-flex; align-items: center; gap: 4px;
    background: #fff; border: 1px solid #dde6e6;
    padding: 2px 8px; border-radius:14px;
    font-size: .7rem; color: #5a6b6e; font-weight: 600;
}
.cat-item-meta .pill.freq { background: #e6f1f9; color: #155059; border-color: #e6f1f9; }
.cat-item-meta .pill.due { background: #fdf3dd; color: #c98a1e; border-color: #f2c14e; }
.cat-item-meta .pill.alert { background: #e6f6ef; color: #15663f; border-color: #e6f6ef; }
</style>

<div class="cat-wrap">

<div class="cat-header">
    <h1>📚 Catalogue des obligations fiscales</h1>
    <div class="sub">Référentiel complet des déclarations applicables au Maroc · <?= array_sum(array_map('count', $catalog)) ?> obligations recensées</div>
</div>

<!-- Table of contents -->
<div class="cat-toc">
    <strong>📑 Catégories :</strong>
    <?php foreach ($catalog as $catKey => $obls):
        $cat = $categoryColors[$catKey] ?? ['icon' => '📋', 'color' => '#155059', 'label' => $catKey];
    ?>
    <a href="#cat-<?= e($catKey) ?>" style="border-left:3px solid <?= e($cat['color']) ?>;">
        <?= e($cat['icon']) ?> <?= e($cat['label']) ?> (<?= count($obls) ?>)
    </a>
    <?php endforeach; ?>
</div>

<?php foreach ($catalog as $catKey => $obls):
    $cat = $categoryColors[$catKey] ?? ['icon' => '📋', 'color' => '#155059', 'label' => $catKey];
?>
<div class="cat-section" id="cat-<?= e($catKey) ?>" style="--c:<?= e($cat['color']) ?>;">
    <div class="cat-section-head">
        <h2><?= e($cat['icon']) ?> <?= e($cat['label']) ?></h2>
        <span class="count"><?= count($obls) ?> obligation<?= count($obls) > 1 ? 's' : '' ?></span>
    </div>

    <div class="cat-grid">
        <?php foreach ($obls as $o):
            $color = $o['color'] ?? $cat['color'];
            $freqLabel = $frequencies[$o['frequency']] ?? $o['frequency'];
            $dueDay = (int)($o['due_day'] ?? 0);
            $dueDescription = '';
            if ($o['frequency'] === 'monthly' && $dueDay > 0) {
                $dueDescription = "Avant le {$dueDay} du mois suivant";
            } elseif ($o['frequency'] === 'monthly' && $dueDay === 0) {
                $dueDescription = "Avant fin du mois suivant";
            } elseif ($o['frequency'] === 'quarterly') {
                $dueDescription = "Avant le {$dueDay} du mois suivant la fin du trimestre";
            } elseif ($o['frequency'] === 'annual') {
                $dueDescription = "Annuelle";
            }
        ?>
        <div class="cat-item" style="--c:<?= e($color) ?>;">
            <div class="cat-item-head">
                <span class="cat-item-icn"><?= e($o['icon'] ?? '📋') ?></span>
                <span class="cat-item-name"><?= e($o['name']) ?></span>
                <span class="cat-item-code"><?= e($o['code']) ?></span>
            </div>
            <?php if (!empty($o['description'])): ?>
            <div class="cat-item-desc"><?= e($o['description']) ?></div>
            <?php endif; ?>
            <div class="cat-item-meta">
                <span class="pill freq">📅 <?= e($freqLabel) ?></span>
                <?php if ($dueDescription): ?>
                <span class="pill due">⏰ <?= e($dueDescription) ?></span>
                <?php endif; ?>
                <span class="pill alert">🔔 Alerte J-<?= (int)$o['default_lead_days'] ?></span>
                <?php if (empty($o['is_active'])): ?>
                <span class="pill" style="background:#fce9e7;color:#c0392b;">Inactif</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>

<div style="margin-top:14px;padding:12px 16px;background:#e6f6ef;border-left:4px solid #1f9d6b;border-radius:6px;font-size:.85rem;color:#15663f;">
    💡 Ce catalogue est <strong>commun à tous les cabinets</strong>. Pour appliquer une obligation à un client,
    utilise <a href="/fiscal/clients" style="color:#15663f;font-weight:700;">Vue par client</a>.
</div>

</div>
