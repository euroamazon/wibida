<!-- Armoires documentaires : navigation Client > Année > Volet > Documents -->
<?php
$voletLabels = [
    'tva' => 'TVA / Comptable', 'social' => 'Social / Paie', 'fiscal' => 'Fiscal',
    'bilan' => 'Bilan / États', 'juridique' => 'Juridique', 'autre' => 'Autres',
];
$voletIcons = [
    'tva' => '&#128202;', 'social' => '&#128100;', 'fiscal' => '&#127963;',
    'bilan' => '&#128200;', 'juridique' => '&#9878;', 'autre' => '&#128193;',
];
function armoireFileIcon(string $ext): string {
    $m = [
        'pdf'=>'&#128196;','doc'=>'&#128462;','docx'=>'&#128462;','xls'=>'&#128202;','xlsx'=>'&#128202;',
        'csv'=>'&#128202;','jpg'=>'&#128247;','jpeg'=>'&#128247;','png'=>'&#128247;','gif'=>'&#128247;','zip'=>'&#128230;',
    ];
    return $m[$ext] ?? '&#128196;';
}
?>

<style>
.arm-bc { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:18px; font-size:.88rem; }
.arm-bc a { color:var(--petrol-500,#22808f); text-decoration:none; font-weight:600; }
.arm-bc a:hover { text-decoration:underline; }
.arm-bc .sep { color:var(--muted,#7e9094); }
.arm-bc .cur { color:var(--text,#16282b); font-weight:700; }
.arm-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:16px; }
.arm-card {
    background:#fff; border:1px solid var(--border,#dde6e6); border-radius:14px; padding:20px;
    cursor:pointer; transition:transform .18s, box-shadow .18s, border-color .18s; text-decoration:none; display:block;
}
.arm-card:hover { transform:translateY(-3px); box-shadow:0 8px 24px rgba(11,43,47,.10); border-color:var(--teal-400,#34a6b3); }
.arm-card .ico { font-size:2.2rem; margin-bottom:10px; }
.arm-card .name { font-weight:700; color:var(--petrol-900,#0b2b2f); font-size:.95rem; margin-bottom:3px; word-break:break-word; }
.arm-card .count { font-size:.78rem; color:var(--muted,#7e9094); }
.arm-empty { text-align:center; padding:50px 20px; color:var(--muted,#7e9094); }
.arm-empty .ico { font-size:3rem; opacity:.4; margin-bottom:12px; }
.arm-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; }
.arm-header h2 { font-family:'Fraunces',serif; color:var(--petrol-900,#0b2b2f); font-size:1.4rem; margin:0; }
.arm-doc-row { display:flex; align-items:center; gap:12px; padding:12px 14px; background:#fff; border:1px solid var(--border,#dde6e6); border-radius:10px; margin-bottom:8px; }
.arm-doc-row .d-ico { font-size:1.4rem; }
.arm-doc-row .d-name { flex:1; font-weight:600; font-size:.88rem; }
.arm-doc-row .d-meta { font-size:.76rem; color:var(--muted,#7e9094); }
</style>

<div class="arm-header">
    <h2>&#128193; Armoires documentaires</h2>
    <a href="/ged" class="btn btn-out btn-sm">&#8592; Vue liste classique</a>
</div>

<!-- Fil d'Ariane -->
<div class="arm-bc">
    <a href="/ged/armoires">&#127968; Toutes les armoires</a>
    <?php foreach (($breadcrumb ?? []) as $i => $bc): ?>
        <span class="sep">/</span>
        <?php if (isset($bc['client_id']) && isset($bc['year'])): ?>
            <a href="/ged/armoires?client_id=<?= (int)$bc['client_id'] ?>&year=<?= (int)$bc['year'] ?>"><?= e($bc['label']) ?></a>
        <?php elseif (isset($bc['client_id'])): ?>
            <a href="/ged/armoires?client_id=<?= (int)$bc['client_id'] ?>"><?= e($bc['label']) ?></a>
        <?php else: ?>
            <span class="cur"><?= e($bc['label']) ?></span>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<?php if (($level ?? 'clients') === 'clients'): ?>
    <!-- NIVEAU 1 : CLIENTS -->
    <?php if (empty($items)): ?>
        <div class="arm-empty"><div class="ico">&#128193;</div><p>Aucun document classé par client pour l'instant.<br>Importez et classez des documents pour voir vos armoires se remplir.</p></div>
    <?php else: ?>
        <div class="arm-grid">
            <?php foreach ($items as $c): ?>
            <a class="arm-card" href="/ged/armoires?client_id=<?= (int)$c['id'] ?>">
                <div class="ico">&#127970;</div>
                <div class="name"><?= e($c['name']) ?></div>
                <div class="count"><?= (int)$c['cnt'] ?> document<?= $c['cnt'] > 1 ? 's' : '' ?></div>
            </a>
            <?php endforeach; ?>
            <?php if (!empty($unassigned)): ?>
            <a class="arm-card" href="/ged?type=&year=" style="border-style:dashed;">
                <div class="ico">&#10067;</div>
                <div class="name">Non rattachés</div>
                <div class="count"><?= (int)$unassigned ?> document<?= $unassigned > 1 ? 's' : '' ?> sans client</div>
            </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

<?php elseif ($level === 'years'): ?>
    <!-- NIVEAU 2 : ANNÉES -->
    <?php if (empty($items)): ?>
        <div class="arm-empty"><div class="ico">&#128197;</div><p>Aucune année trouvée.</p></div>
    <?php else: ?>
        <div class="arm-grid">
            <?php foreach ($items as $y): ?>
            <a class="arm-card" href="/ged/armoires?client_id=<?= (int)($_GET['client_id'] ?? 0) ?>&year=<?= (int)$y['yr'] ?>">
                <div class="ico">&#128197;</div>
                <div class="name"><?= e((string)$y['yr']) ?></div>
                <div class="count"><?= (int)$y['cnt'] ?> document<?= $y['cnt'] > 1 ? 's' : '' ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php elseif ($level === 'volets'): ?>
    <!-- NIVEAU 3 : VOLETS -->
    <?php if (empty($items)): ?>
        <div class="arm-empty"><div class="ico">&#128193;</div><p>Aucun document pour cette année.</p></div>
    <?php else: ?>
        <div class="arm-grid">
            <?php foreach ($items as $v): ?>
            <?php $vk = $v['vlt'] ?: 'autre'; ?>
            <a class="arm-card" href="/ged/armoires?client_id=<?= (int)($_GET['client_id'] ?? 0) ?>&year=<?= (int)($_GET['year'] ?? 0) ?>&volet=<?= e($vk) ?>">
                <div class="ico"><?= $voletIcons[$vk] ?? '&#128193;' ?></div>
                <div class="name"><?= e($voletLabels[$vk] ?? ucfirst($vk)) ?></div>
                <div class="count"><?= (int)$v['cnt'] ?> document<?= $v['cnt'] > 1 ? 's' : '' ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- NIVEAU 4 : DOCUMENTS -->
    <?php if (empty($items)): ?>
        <div class="arm-empty"><div class="ico">&#128196;</div><p>Aucun document dans ce volet.</p></div>
    <?php else: ?>
        <?php foreach ($items as $doc): ?>
        <div class="arm-doc-row">
            <span class="d-ico"><?= armoireFileIcon($doc['extension'] ?? '') ?></span>
            <div style="flex:1">
                <div class="d-name"><?= e($doc['original_name']) ?></div>
                <div class="d-meta">
                    <?php if (!empty($doc['detected_type']) && class_exists('GedClassifier')): ?>
                        <?= e(GedClassifier::typeLabel($doc['detected_type'])) ?> ·
                    <?php endif; ?>
                    <?= formatDate($doc['created_at'] ?? '') ?>
                    <?php if (!empty($doc['ai_confidence'])): ?> · confiance <?= (int)$doc['ai_confidence'] ?>%<?php endif; ?>
                </div>
            </div>
            <?php if (in_array($doc['extension'] ?? '', ['pdf','jpg','jpeg','png','gif'])): ?>
            <a href="/ged/preview?id=<?= (int)$doc['id'] ?>" target="_blank" class="btn btn-sm btn-out" title="Aperçu">&#128065;</a>
            <?php endif; ?>
            <a href="/ged/download?id=<?= (int)$doc['id'] ?>" class="btn btn-sm btn-out" title="Télécharger">&#11015;</a>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>
