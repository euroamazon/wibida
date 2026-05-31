<?php
/**
 * Vue : monitoring IA plateforme.
 * Variables : $platformStats, $recentLogs, $monthly
 */
$totalMonth = (int)$platformStats['month_total'];
$successMonth = (int)$platformStats['month_success'];
$costMonth = (float)$platformStats['month_cost_eur'];
$cabinetsActifs = (int)$platformStats['cabinets_actifs'];
$topCabinets = $platformStats['top_cabinets'] ?? [];

$successRate = $totalMonth > 0 ? round(($successMonth / $totalMonth) * 100, 1) : 0;
$avgCostPerCall = $successMonth > 0 ? round($costMonth / $successMonth, 4) : 0;
?>

<div style="padding:24px;max-width:1300px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;">
        <h1 style="font-size:1.6rem;color:#155059;margin:0 0 4px 0;">🤖 Monitoring IA — Plateforme</h1>
        <p style="color:#7e9094;margin:0;font-size:.92rem;">
            Suivi de l'utilisation des extractions IA sur l'ensemble des cabinets.
        </p>
    </div>

    <!-- Top KPIs -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;">

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #155059;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📤 Extractions ce mois</div>
            <div style="font-size:2rem;font-weight:800;color:#155059;margin-top:4px;line-height:1;">
                <?= number_format($successMonth, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;">
                <?= $totalMonth ?> appels (<?= $successRate ?>% succès)
            </div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #e0a82e;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">💰 Coût ce mois</div>
            <div style="font-size:2rem;font-weight:800;color:#e0a82e;margin-top:4px;line-height:1;">
                <?= number_format($costMonth, 2, ',', ' ') ?>€
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;">
                ~<?= number_format($avgCostPerCall * 100, 1, ',', ' ') ?> centimes / extraction
            </div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #22808f;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">🏢 Cabinets actifs</div>
            <div style="font-size:2rem;font-weight:800;color:#22808f;margin-top:4px;line-height:1;">
                <?= $cabinetsActifs ?>
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;">utilisent l'IA ce mois</div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid <?= $successRate >= 90 ? '#1f9d6b' : ($successRate >= 70 ? '#e0a82e' : '#e0564a') ?>;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">✓ Taux de succès</div>
            <div style="font-size:2rem;font-weight:800;color:<?= $successRate >= 90 ? '#1f9d6b' : ($successRate >= 70 ? '#e0a82e' : '#e0564a') ?>;margin-top:4px;line-height:1;">
                <?= $successRate ?>%
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;">
                <?= $totalMonth - $successMonth ?> échecs sur <?= $totalMonth ?>
            </div>
        </div>
    </div>

    <!-- Évolution 6 mois -->
    <?php
    $maxCount = max(array_column($monthly, 'count'));
    if ($maxCount <= 0) $maxCount = 1;
    ?>
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:22px;">
        <h3 style="margin:0 0 14px;color:#155059;font-size:1.05rem;font-weight:700;">📈 Évolution mensuelle (6 derniers mois)</h3>

        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:8px;height:160px;padding:0 4px;">
            <?php foreach ($monthly as $idx => $m):
                $h = $m['count'] > 0 ? max(8, ($m['count'] / $maxCount) * 130) : 4;
                $isCurrent = $idx === count($monthly) - 1;
            ?>
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;">
                <div style="font-size:.74rem;color:#155059;font-weight:700;<?= $m['count'] === 0 ? 'opacity:.4;' : '' ?>">
                    <?= number_format((int)$m['count'], 0, ',', ' ') ?>
                </div>
                <?php if ($m['cost'] > 0): ?>
                <div style="font-size:.66rem;color:#9aa9ab;">
                    <?= number_format((float)$m['cost'], 2, ',', ' ') ?>€
                </div>
                <?php endif; ?>
                <div style="width:100%;max-width:50px;height:<?= round($h, 1) ?>px;background:linear-gradient(180deg,<?= $isCurrent ? '#e0a82e' : '#155059' ?> 0%,<?= $isCurrent ? '#f2c14e' : '#155059' ?> 100%);border-radius:6px 4px 0 0;"></div>
                <div style="font-size:.74rem;color:#9aa9ab;font-weight:500;"><?= e($m['short']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Top cabinets consommateurs -->
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:22px;">
        <h3 style="margin:0 0 14px;color:#155059;font-size:1.05rem;font-weight:700;">🏆 Top 10 cabinets consommateurs (ce mois)</h3>

        <?php if (empty($topCabinets)): ?>
        <div style="text-align:center;padding:30px 10px;color:#9aa9ab;">
            <div style="font-size:2rem;margin-bottom:6px;">📭</div>
            <p style="margin:0;font-size:.88rem;">Aucune extraction enregistrée ce mois.</p>
        </div>
        <?php else:
            $maxCalls = (int)$topCabinets[0]['nb_success'];
            if ($maxCalls <= 0) $maxCalls = 1;
        ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.86rem;">
                <thead style="background:#f4f7f7;border-bottom:2px solid #dde6e6;">
                    <tr>
                        <th style="padding:9px 12px;text-align:left;font-weight:700;color:#5a6b6e;">#</th>
                        <th style="padding:9px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Cabinet</th>
                        <th style="padding:9px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Plan</th>
                        <th style="padding:9px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Quota</th>
                        <th style="padding:9px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Utilisé</th>
                        <th style="padding:9px 12px;text-align:right;font-weight:700;color:#5a6b6e;">% Quota</th>
                        <th style="padding:9px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Coût</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topCabinets as $idx => $c):
                        $nbSuccess = (int)$c['nb_success'];
                        $quota = (int)$c['ai_quota_monthly'];
                        $unlimited = $quota === 0;
                        $pct = $unlimited ? 0 : ($quota > 0 ? round(($nbSuccess / $quota) * 100, 1) : 0);
                        $pctColor = $pct >= 90 ? '#e0564a' : ($pct >= 80 ? '#c98a1e' : ($pct >= 50 ? '#e0a82e' : '#1f9d6b'));
                        $planColors = ['starter' => '#9aa9ab', 'pro' => '#22808f', 'enterprise' => '#e0a82e'];
                        $planColor = $planColors[$c['plan'] ?? 'starter'] ?? '#9aa9ab';
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;">
                        <td style="padding:9px 12px;color:#9aa9ab;font-weight:700;">#<?= $idx + 1 ?></td>
                        <td style="padding:9px 12px;">
                            <a href="/platform/cabinets/edit?id=<?= (int)$c['id'] ?>" style="color:#155059;text-decoration:none;font-weight:600;">
                                <?= e($c['name']) ?>
                            </a>
                        </td>
                        <td style="padding:9px 12px;text-align:center;">
                            <span style="background:<?= $planColor ?>20;color:<?= $planColor ?>;padding:2px 8px;border-radius:10px;font-size:.74rem;font-weight:700;text-transform:uppercase;">
                                <?= e($c['plan'] ?? 'starter') ?>
                            </span>
                        </td>
                        <td style="padding:9px 12px;text-align:right;color:#7e9094;font-size:.82rem;">
                            <?= $unlimited ? '∞' : number_format($quota, 0, ',', ' ') ?>
                        </td>
                        <td style="padding:9px 12px;text-align:right;font-weight:700;color:#155059;">
                            <?= number_format($nbSuccess, 0, ',', ' ') ?>
                        </td>
                        <td style="padding:9px 12px;text-align:right;">
                            <?php if ($unlimited): ?>
                                <span style="color:#9aa9ab;font-size:.78rem;">illimité</span>
                            <?php else: ?>
                                <span style="background:<?= $pctColor ?>15;color:<?= $pctColor ?>;padding:2px 8px;border-radius:10px;font-size:.78rem;font-weight:700;">
                                    <?= $pct ?>%
                                </span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:9px 12px;text-align:right;color:#e0a82e;font-weight:700;">
                            <?= number_format((float)$c['cost'], 3, ',', ' ') ?>€
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Logs récents -->
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <h3 style="margin:0 0 14px;color:#155059;font-size:1.05rem;font-weight:700;">📋 50 dernières extractions</h3>

        <?php if (empty($recentLogs)): ?>
        <div style="text-align:center;padding:30px 10px;color:#9aa9ab;">
            <p style="margin:0;font-size:.88rem;">Aucun log d'extraction.</p>
        </div>
        <?php else: ?>
        <div style="overflow-x:auto;max-height:600px;overflow-y:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.82rem;">
                <thead style="background:#f4f7f7;position:sticky;top:0;border-bottom:2px solid #dde6e6;">
                    <tr>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Date</th>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Cabinet</th>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">User</th>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Source</th>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Section</th>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Fichier</th>
                        <th style="padding:8px 10px;text-align:center;font-weight:700;color:#5a6b6e;">Statut</th>
                        <th style="padding:8px 10px;text-align:center;font-weight:700;color:#5a6b6e;">Confiance</th>
                        <th style="padding:8px 10px;text-align:right;font-weight:700;color:#5a6b6e;">Coût</th>
                        <th style="padding:8px 10px;text-align:right;font-weight:700;color:#5a6b6e;">Temps</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentLogs as $l):
                        $success = (int)$l['success'] === 1;
                        $conf = isset($l['confidence']) ? (int)$l['confidence'] : null;
                        $confColor = $conf === null ? '#9aa9ab' : ($conf >= 85 ? '#1f9d6b' : ($conf >= 60 ? '#e0a82e' : '#e0564a'));
                        $sourceColors = ['cabinet' => '#22808f', 'portal' => '#7a5bd6', 'api' => '#9aa9ab'];
                        $srcColor = $sourceColors[$l['source'] ?? 'cabinet'] ?? '#9aa9ab';
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;<?= !$success ? 'background:#fce9e7;' : '' ?>">
                        <td style="padding:7px 10px;color:#7e9094;white-space:nowrap;">
                            <?= e(date('d/m H:i', strtotime($l['created_at']))) ?>
                        </td>
                        <td style="padding:7px 10px;color:#155059;font-weight:600;"><?= e($l['cabinet_name'] ?? '—') ?></td>
                        <td style="padding:7px 10px;color:#7e9094;"><?= e(trim($l['user_name'] ?? '') ?: '—') ?></td>
                        <td style="padding:7px 10px;">
                            <span style="background:<?= $srcColor ?>15;color:<?= $srcColor ?>;padding:2px 7px;border-radius:6px;font-size:.7rem;font-weight:700;text-transform:uppercase;">
                                <?= e($l['source'] ?? '—') ?>
                            </span>
                        </td>
                        <td style="padding:7px 10px;color:#7e9094;"><?= e($l['section'] ?? '—') ?></td>
                        <td style="padding:7px 10px;color:#7e9094;font-size:.78rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= e($l['file_name'] ?? '') ?>">
                            <?= e($l['file_name'] ?? '—') ?>
                        </td>
                        <td style="padding:7px 10px;text-align:center;">
                            <?php if ($success): ?>
                                <span style="color:#1f9d6b;font-weight:700;">✓</span>
                            <?php else: ?>
                                <span style="color:#e0564a;font-weight:700;" title="<?= e($l['error_message'] ?? '') ?>">✗</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:7px 10px;text-align:center;color:<?= $confColor ?>;font-weight:700;">
                            <?= $conf !== null ? $conf . '%' : '—' ?>
                        </td>
                        <td style="padding:7px 10px;text-align:right;color:#e0a82e;">
                            <?= isset($l['cost_eur']) ? number_format((float)$l['cost_eur'], 4, ',', ' ') . '€' : '—' ?>
                        </td>
                        <td style="padding:7px 10px;text-align:right;color:#9aa9ab;font-size:.78rem;">
                            <?= isset($l['response_time_ms']) ? number_format((int)$l['response_time_ms'], 0, ',', ' ') . 'ms' : '—' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<style>
@media (max-width: 900px) {
    div[style*="grid-template-columns:repeat(4,1fr)"] {
        grid-template-columns: repeat(2,1fr) !important;
    }
}
@media (max-width: 600px) {
    div[style*="grid-template-columns:repeat(4,1fr)"] {
        grid-template-columns: 1fr !important;
    }
}
</style>
