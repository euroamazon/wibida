<?php
/** Partial : Onglet Quotas.
 *  Variables : $cabinet, $quotas, $recentDocs */

$formatSize = function($bytes) {
    if ($bytes < 1024) return $bytes . ' o';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' Ko';
    if ($bytes < 1073741824) return round($bytes / 1048576, 1) . ' Mo';
    return round($bytes / 1073741824, 2) . ' Go';
};

// Icône par mime type
$mimeIcon = function($mime) {
    $mime = strtolower((string)$mime);
    if (str_contains($mime, 'pdf')) return '📕';
    if (str_contains($mime, 'image')) return '🖼️';
    if (str_contains($mime, 'word') || str_contains($mime, 'document')) return '📄';
    if (str_contains($mime, 'sheet') || str_contains($mime, 'excel')) return '📊';
    if (str_contains($mime, 'zip') || str_contains($mime, 'rar')) return '🗜️';
    if (str_contains($mime, 'video')) return '🎬';
    if (str_contains($mime, 'audio')) return '🎵';
    return '📎';
};
?>

<?php if (!$quotas || !is_array($quotas) || empty($quotas['users'])): ?>
<div class="cp3-card cp3-empty">
    <div class="icn">📊</div>
    <div class="ttl">Données de quotas indisponibles</div>
    <div class="sub">Le helper QuotaManager n'est peut-être pas chargé ou ce cabinet n'a pas encore d'abonnement actif.</div>
</div>
<?php return; endif; ?>

<!-- Statut global -->
<?php if (!empty($quotas['overall_status']) && $quotas['overall_status'] !== 'ok'): ?>
<div style="padding:12px 16px;border-radius:10px;margin-bottom:14px;display:flex;align-items:center;gap:10px;
    background:<?= $quotas['overall_status'] === 'exceeded' ? '#fce9e7' : '#fdf3dd' ?>;
    color:<?= $quotas['overall_status'] === 'exceeded' ? '#c0392b' : '#c98a1e' ?>;
    border-left:4px solid <?= $quotas['overall_status'] === 'exceeded' ? '#e0564a' : '#e0a82e' ?>;">
    <span style="font-size:1.3rem;"><?= $quotas['overall_status'] === 'exceeded' ? '🚨' : '⚠️' ?></span>
    <div>
        <strong><?= $quotas['overall_status'] === 'exceeded' ? 'Quota dépassé' : 'Attention' ?></strong>
        — Utilisation maximum à <strong><?= (int)($quotas['max_percent'] ?? 0) ?>%</strong>
    </div>
</div>
<?php endif; ?>

<div class="cp3-grid-2">
    <!-- Quotas détaillés -->
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3>📊 Consommation des ressources</h3>
            <span style="font-size:.78rem;color:#7e9094;">Plan : <strong><?= e((string)($quotas['plan_name'] ?? '—')) ?></strong></span>
        </div>

        <?php
        $quotaCards = [
            ['label' => '👥 Utilisateurs',  'used' => $quotas['users']['current'] ?? 0,     'limit' => $quotas['users']['max'] ?? 0,        'percent' => $quotas['users']['percent']    ?? null, 'unit' => ''],
            ['label' => '💾 Stockage',      'used' => $quotas['storage']['current_mb'] ?? 0,'limit' => $quotas['storage']['max_mb'] ?? 0,   'percent' => $quotas['storage']['percent']  ?? null, 'unit' => 'Mo'],
            ['label' => '🏢 Clients',       'used' => $quotas['clients']['current'] ?? 0,   'limit' => null, 'percent' => null, 'unit' => ''],
            ['label' => '📂 Dossiers',      'used' => $quotas['dossiers']['current'] ?? 0,  'limit' => null, 'percent' => null, 'unit' => ''],
            ['label' => '📄 Documents',     'used' => $quotas['documents']['current'] ?? 0, 'limit' => null, 'percent' => null, 'unit' => ''],
            ['label' => '🗓️ Périodes',     'used' => $quotas['periods']['current'] ?? 0,    'limit' => null, 'percent' => null, 'unit' => ''],
        ];
        ?>
        <div class="cp3-quotas-grid">
            <?php foreach ($quotaCards as $q):
                $pct = $q['percent'];
                $cls = 'ok'; if ($pct !== null) $cls = $pct >= 100 ? 'crit' : ($pct >= 80 ? 'warn' : 'ok');
                $usedLbl = number_format((float)$q['used'], 0, ',', ' ') . ($q['unit'] ? ' ' . $q['unit'] : '');
                $limitLbl = $q['limit'] ? number_format((float)$q['limit'], 0, ',', ' ') . ($q['unit'] ? ' ' . $q['unit'] : '') : '∞';
            ?>
            <div class="cp3-quota <?= e($cls) ?>">
                <div class="qlbl"><?= e($q['label']) ?></div>
                <div class="qval"><?= e($usedLbl) ?> / <?= e($limitLbl) ?></div>
                <?php if ($pct !== null): ?>
                <div class="qbar"><div class="fill" style="width:<?= min(100, (float)$pct) ?>%;"></div></div>
                <div class="qpct"><?= number_format((float)$pct, 1, ',', ' ') ?>%</div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Documents récents -->
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3>📄 Documents récents</h3>
        </div>
        <?php if (empty($recentDocs)): ?>
        <div class="cp3-empty"><div class="icn">📄</div><div class="ttl">Aucun document</div><div class="sub">Aucun fichier uploadé pour le moment.</div></div>
        <?php else: foreach ($recentDocs as $doc):
            $uploader = trim(($doc['first_name'] ?? '') . ' ' . ($doc['last_name'] ?? '')) ?: ($doc['email'] ?? '—');
        ?>
        <div class="cp3-doc-row">
            <div class="doc-icn"><?= e($mimeIcon($doc['mime_type'] ?? '')) ?></div>
            <div class="info">
                <div class="name"><?= e((string)($doc['name'] ?? 'Sans nom')) ?></div>
                <div class="meta">
                    <?= e(formatDateTime($doc['created_at'])) ?> · par <?= e($uploader) ?>
                </div>
            </div>
            <div class="size"><?= e($formatSize((int)($doc['file_size'] ?? 0))) ?></div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>
