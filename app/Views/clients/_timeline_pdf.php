<?php
/**
 * Vue PDF : timeline d'un client (généré via mPDF).
 * Variables : $client, $cabinet, $grouped, $stats, $events, $periodLabel, $generatedAt
 */
$totalEvents = count($events ?? []);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Activité du client — <?= e($client['name']) ?></title>
<style>
    body {
        font-family: dejavusans, sans-serif;
        font-size: 9pt;
        color: #103c42;
        margin: 0;
    }
    .pdf-header {
        border-bottom: 2px solid #155059;
        padding-bottom: 10px;
        margin-bottom: 18px;
    }
    .pdf-header h1 {
        margin: 0 0 4px 0;
        font-size: 16pt;
        color: #155059;
    }
    .pdf-header .subtitle {
        font-size: 9pt;
        color: #7e9094;
    }
    .pdf-meta {
        background: #f4f7f7;
        border-left: 3px solid #e0a82e;
        padding: 8px 12px;
        margin-bottom: 16px;
        font-size: 9pt;
    }
    .pdf-meta strong { color: #155059; }
    .stats-row {
        margin: 12px 0;
        font-size: 9pt;
    }
    .stat-item {
        display: inline-block;
        margin-right: 14px;
        padding: 3px 8px;
        background: #eaf0f0;
        border-radius:6px;
    }
    .stat-item strong { color: #155059; }
    .day-block {
        margin-bottom: 18px;
        page-break-inside: avoid;
    }
    .day-title {
        background: #155059;
        color: #fff;
        padding: 6px 10px;
        font-size: 9.5pt;
        font-weight: bold;
        margin-bottom: 6px;
        border-radius:6px;
    }
    .day-counter {
        font-weight: normal;
        font-size: 8pt;
        color: #e0a82e;
        float: right;
    }
    .event {
        padding: 7px 10px 7px 10px;
        border-bottom: 1px solid #dde6e6;
        page-break-inside: avoid;
    }
    .event-row {
        width: 100%;
    }
    .event-icon-cell {
        width: 30px;
        font-size: 11pt;
        vertical-align: top;
    }
    .event-content-cell {
        vertical-align: top;
        padding-right: 8px;
    }
    .event-time-cell {
        width: 70px;
        text-align: right;
        font-size: 8pt;
        color: #9aa9ab;
        font-family: monospace;
        vertical-align: top;
    }
    .event-title {
        color: #155059;
        font-weight: bold;
        font-size: 9.5pt;
    }
    .event-desc {
        color: #7e9094;
        font-size: 8pt;
        margin-top: 2px;
    }
    .event-actor {
        color: #9aa9ab;
        font-size: 7.5pt;
        margin-top: 1px;
    }
    .footer-note {
        margin-top: 24px;
        padding-top: 10px;
        border-top: 1px solid #dde6e6;
        font-size: 8pt;
        color: #9aa9ab;
        text-align: center;
    }
    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #9aa9ab;
        font-style: italic;
    }
</style>
</head>
<body>

<!-- En-tête -->
<div class="pdf-header">
    <h1>📅 Activité du client — <?= e($client['name']) ?></h1>
    <div class="subtitle">
        Référence : <strong><?= e($client['ref'] ?? '') ?></strong>
        <?php if (!empty($client['ice'])): ?> · ICE : <?= e($client['ice']) ?><?php endif; ?>
    </div>
</div>

<!-- Métadonnées -->
<div class="pdf-meta">
    <strong>Cabinet :</strong> <?= e($cabinet['name'] ?? 'CabExpert') ?>
    &nbsp;·&nbsp;
    <strong>Période :</strong> <?= e($periodLabel) ?> derniers
    &nbsp;·&nbsp;
    <strong>Total :</strong> <?= (int)$totalEvents ?> événement<?= $totalEvents > 1 ? 's' : '' ?>
    &nbsp;·&nbsp;
    <strong>Généré :</strong> <?= e($generatedAt) ?>
</div>

<!-- Stats -->
<?php if (!empty($stats) && $totalEvents > 0): ?>
<div class="stats-row">
    <?php
    $statsConfig = [
        'invoices'   => '💰 Factures',
        'payments'   => '💸 Paiements',
        'documents'  => '📄 Documents',
        'emails'     => '📧 Emails',
        'dossiers'   => '📁 Dossiers',
        'production' => '⚙️ Production',
    ];
    foreach ($statsConfig as $key => $label):
        $count = (int)($stats[$key] ?? 0);
        if ($count === 0) continue;
    ?>
    <span class="stat-item"><?= $label ?> : <strong><?= $count ?></strong></span>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Timeline -->
<?php if ($totalEvents === 0): ?>
<div class="empty-state">
    Aucune activité enregistrée sur cette période.
</div>
<?php else: ?>
    <?php foreach ($grouped as $dayLabel => $dayEvents): ?>
    <div class="day-block">
        <div class="day-title">
            <?= e($dayLabel) ?>
            <span class="day-counter"><?= count($dayEvents) ?> événement<?= count($dayEvents) > 1 ? 's' : '' ?></span>
        </div>

        <?php foreach ($dayEvents as $e):
            $time = substr((string)$e['date'], 11, 5);
        ?>
        <div class="event">
            <table class="event-row" cellspacing="0" cellpadding="0">
                <tr>
                    <td class="event-icon-cell"><?= $e['icon'] ?></td>
                    <td class="event-content-cell">
                        <div class="event-title"><?= e($e['title']) ?></div>
                        <?php if (!empty($e['description'])): ?>
                        <div class="event-desc"><?= e($e['description']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($e['actor'])): ?>
                        <div class="event-actor">par <?= e($e['actor']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="event-time-cell"><?= e($time) ?></td>
                </tr>
            </table>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="footer-note">
    Document généré automatiquement par CabExpert le <?= e($generatedAt) ?> · Cabinet <?= e($cabinet['name'] ?? '') ?>
</div>

</body>
</html>
