<!-- Rentabilite -->
<?php
// Compute derived values for summary cards
$rentData = $dossiers ?? [];
$totalHonoraires = (float)($totalRevenue ?? 0);
$totalHeures = (float)($totalHours ?? 0);
$costPerHour = 50; // Estimated cost per hour

// Calculate rentability per dossier (sur TOUTE la collection — pour totaux et graphiques)
foreach ($rentData as &$d) {
    $hours = (float)($d['total_hours'] ?? 0);
    $revenue = (float)($d['revenue'] ?? 0);
    $d['cost'] = $hours * $costPerHour;
    $d['margin'] = $revenue - $d['cost'];
    // Guard sûr : cost doit être > 0 pour faire la division
    if ($d['cost'] > 0) {
        $d['rentabilite'] = ($d['margin'] / $d['cost']) * 100;
    } else {
        $d['rentabilite'] = $revenue > 0 ? 100 : 0;
    }
}
unset($d);

// Moyenne rentabilité (guard count > 0)
$avgRentabilite = 0;
if (count($rentData) > 0) {
    $sumRent = array_sum(array_column($rentData, 'rentabilite'));
    $avgRentabilite = $sumRent / count($rentData);
}

// Slicer le rentData APRES calculs (pour ne pas casser totaux et graphiques)
$rentDataPaginated = !empty($paginationDossiers)
    ? array_slice($rentData, $paginationDossiers->offset(), $paginationDossiers->perPage)
    : $rentData;

$nonRentables = count(array_filter($rentData, fn($d) => ($d['rentabilite'] ?? 0) < 0));
?>

<div class="bc">
    <a href="/mes-taches">&#x1F3E0;</a><span class="sep">/</span><span class="cur">Rentabilit&eacute;</span>
</div>

<!-- Filter -->
<div class="flex-between mb-20">
    <form method="GET" action="/rentabilite" class="fbar">
        <select name="year_id" class="fsel">
            <option value="">Tous les exercices</option>
            <?php foreach ($years as $y): ?>
            <option value="<?= $y['id'] ?>" <?= ($yearId ?? 0) == $y['id'] ? 'selected' : '' ?>><?= e($y['label']) ?> <?= $y['is_active'] ? '(actif)' : '' ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
    </form>
</div>

<!-- Summary Cards -->
<div class="rent-summary">
    <div class="scard c-gold">
        <div class="sval"><?= formatMoney($totalHonoraires) ?></div>
        <div class="slbl">Honoraires factur&eacute;s</div>
    </div>
    <div class="scard c-info">
        <div class="sval"><?= number_format($totalHeures, 1) ?>h</div>
        <div class="slbl">Temps total pass&eacute;</div>
    </div>
    <div class="scard <?= $avgRentabilite >= 0 ? 'c-ok' : 'c-bad' ?>">
        <div class="sval <?= $avgRentabilite >= 0 ? 'rent-positive' : 'rent-negative' ?>"><?= number_format($avgRentabilite, 1) ?>%</div>
        <div class="slbl">Rentabilit&eacute; moyenne</div>
    </div>
    <div class="scard c-bad">
        <div class="sval"><?= $nonRentables ?></div>
        <div class="slbl">Dossiers non rentables</div>
    </div>
</div>

<!-- Analysis Table -->
<div class="card-flush" id="section-dossiers">
    <div class="card-header"><h3>Analyse par dossier</h3></div>
    <?php if (empty($rentData)): ?>
    <div class="empty-state"><p>Aucun dossier</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Dossier</th>
                <th>Honoraires</th>
                <th>Heures</th>
                <th>Co&ucirc;t estim&eacute;</th>
                <th>Marge</th>
                <th>Rentabilit&eacute;</th>
                <th>Tendance</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rentDataPaginated as $d): ?>
        <tr>
            <td>
                <a href="/dossiers/show?id=<?= $d['id'] ?>"><strong><?= e($d['ref']) ?></strong> – <?= e($d['label']) ?></a>
                <?php if (!empty($d['client_name'])): ?>
                <br><small class="text-muted"><?= e($d['client_name']) ?></small>
                <?php endif; ?>
            </td>
            <td><strong><?= formatMoney($d['revenue'] ?? 0) ?></strong></td>
            <td><?= number_format($d['total_hours'] ?? 0, 1) ?>h</td>
            <td><?= formatMoney($d['cost']) ?></td>
            <td class="<?= $d['margin'] >= 0 ? 'rent-positive' : 'rent-negative' ?>">
                <?= $d['margin'] >= 0 ? '+' : '' ?><?= formatMoney($d['margin']) ?>
            </td>
            <td>
                <?php
                $rentPct = $d['rentabilite'];
                $rentColor = $rentPct >= 20 ? 'success' : ($rentPct >= 0 ? 'warn' : 'danger');
                ?>
                <span class="badge bg-<?= $rentColor ?>"><?= number_format($rentPct, 1) ?>%</span>
            </td>
            <td>
                <?php if ($rentPct >= 20): ?>
                    <span class="rent-positive">&#x25B2;</span>
                <?php elseif ($rentPct >= 0): ?>
                    <span class="text-muted">&#x25AC;</span>
                <?php else: ?>
                    <span class="rent-negative">&#x25BC;</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (!empty($paginationDossiers)): ?>
        <div style="padding:0 16px;">
            <?= $paginationDossiers->render('/rentabilite') ?>
        </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
