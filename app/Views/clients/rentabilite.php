<?php
/**
 * CabExpert — Vue cabinet : rentabilité par client.
 * Variables : $totals, $ranking, $topProfitable, $topDeficit, $usersWithoutRate, $months, $source
 */
$flash = getFlash();

// Lecture sécurisée (defaults si helper a échoué côté controller)
$totalRevenue   = (float)($totals['total_revenue']   ?? 0);
$totalCost      = (float)($totals['total_cost']      ?? 0);
$totalMargin    = (float)($totals['total_margin']    ?? 0);
$marginPct      = (float)($totals['margin_pct']      ?? 0);
$totalHours     = (float)($totals['total_hours']     ?? 0);
$totalClients   = (int)  ($totals['total_clients']   ?? 0);
$profitableNb   = (int)  ($totals['profitable_clients'] ?? 0);
$deficitNb      = (int)  ($totals['deficit_clients'] ?? 0);
$periodFrom     = (string)($totals['period_from']    ?? date('Y-m-d', strtotime("-{$months} months")));
$periodTo       = (string)($totals['period_to']      ?? date('Y-m-d'));

$marginColor = function ($pct) {
    if ($pct >= 30) return '#1f9d6b';
    if ($pct >= 10) return '#e0a82e';
    if ($pct >= 0)  return '#c98a1e';
    return '#e0564a';
};

$periodLabels = [3=>'3 mois', 6=>'6 mois', 12=>'12 mois', 24=>'2 ans', 36=>'3 ans'];
$sourceLabels = ['facturation' => '📤 Facturation', 'paiements' => '💵 Paiements'];

// Construction querystring pour conserver filtres (export CSV / changement période)
$qs = function (array $overrides = []) use ($months, $source) {
    $params = array_merge(['months' => $months, 'source' => $source], $overrides);
    return '?' . http_build_query($params);
};
?>

<div style="max-width:1300px;margin:0 auto;padding:18px 22px;">

    <?php if ($flash): ?>
    <div style="margin-bottom:14px;padding:11px 16px;border-radius:10px;font-size:.9rem;
                background:<?= $flash['type']==='error' ? '#fce9e7' : ($flash['type']==='success' ? '#e6f6ef' : '#fdf3dd') ?>;
                color:<?= $flash['type']==='error' ? '#c0392b' : ($flash['type']==='success' ? '#15663f' : '#c98a1e') ?>;
                border:1px solid <?= $flash['type']==='error' ? '#fce9e7' : ($flash['type']==='success' ? '#e6f6ef' : '#f2c14e') ?>;">
        <?= e((string)$flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Header + filtres -->
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
        <div>
            <h1 style="margin:0;color:var(--navy);font-size:1.55rem;font-weight:700;">📊 Rentabilité par client</h1>
            <p style="margin:4px 0 0;color:#7e9094;font-size:.88rem;">
                Période : <?= e(formatDate($periodFrom)) ?> → <?= e(formatDate($periodTo)) ?> ·
                Source : <?= e($sourceLabels[$source] ?? $source) ?>
            </p>
        </div>
        <form method="get" action="/clients/rentabilite" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <select name="months" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #b6c4c4;border-radius:10px;font-size:.88rem;">
                <?php foreach ($periodLabels as $m => $lbl): ?>
                    <option value="<?= $m ?>" <?= $months==$m?'selected':'' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="source" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #b6c4c4;border-radius:10px;font-size:.88rem;">
                <?php foreach ($sourceLabels as $key => $lbl): ?>
                    <option value="<?= e($key) ?>" <?= $source===$key?'selected':'' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <a href="/clients/rentabilite/export<?= $qs() ?>"
               style="padding:7px 12px;background:#1f9d6b;color:#fff;text-decoration:none;border-radius:10px;font-size:.86rem;font-weight:600;">
                📥 Export CSV
            </a>
            <a href="/rapports-rentabilite"
               style="padding:7px 12px;background:#155059;color:#fff;text-decoration:none;border-radius:10px;font-size:.86rem;font-weight:600;">
                📑 Rapport PDF
            </a>
        </form>
    </div>

    <?php if ($usersWithoutRate === -1): ?>
    <div style="margin-bottom:16px;padding:13px 16px;border-radius:10px;background:#fce9e7;color:#c0392b;border:1px solid #fce9e7;font-size:.88rem;">
        ⚠️ <strong>Migration SQL manquante.</strong> La colonne <code>users.taux_horaire_cout</code> n'existe pas.
        Exécutez <code>rentabilite_lot1.sql</code> avant que les calculs ne soient corrects.
    </div>
    <?php elseif ($usersWithoutRate > 0): ?>
    <div style="margin-bottom:16px;padding:13px 16px;border-radius:10px;background:#fdf3dd;color:#c98a1e;border:1px solid #f2c14e;font-size:.88rem;">
        ℹ️ <?= (int)$usersWithoutRate ?> collaborateur(s) sans taux horaire défini.
        <a href="/parametrage/taux-horaires" style="color:#c98a1e;font-weight:600;">Configurer maintenant →</a>
    </div>
    <?php endif; ?>

    <!-- 4 KPIs -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:22px;">

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <div style="font-size:.78rem;color:#7e9094;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px;">💰 Revenus</div>
            <div style="font-size:1.5rem;font-weight:700;color:#155059;"><?= e(formatMoney($totalRevenue)) ?></div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:4px;"><?= $totalClients ?> client(s) actif(s)</div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <div style="font-size:.78rem;color:#7e9094;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px;">📉 Coûts (heures)</div>
            <div style="font-size:1.5rem;font-weight:700;color:#5a6b6e;"><?= e(formatMoney($totalCost)) ?></div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:4px;"><?= number_format($totalHours, 1, ',', ' ') ?> h saisies</div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <div style="font-size:.78rem;color:#7e9094;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px;">📊 Marge</div>
            <div style="font-size:1.5rem;font-weight:700;color:<?= $marginColor($marginPct) ?>;"><?= e(formatMoney($totalMargin)) ?></div>
            <div style="font-size:.82rem;color:<?= $marginColor($marginPct) ?>;margin-top:4px;font-weight:600;">
                <?= number_format($marginPct, 1, ',', ' ') ?> %
            </div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <div style="font-size:.78rem;color:#7e9094;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px;">⚖️ Répartition</div>
            <div style="font-size:1.5rem;font-weight:700;color:#155059;">
                <span style="color:#1f9d6b;"><?= $profitableNb ?></span>
                <span style="color:#b6c4c4;font-size:1.1rem;"> / </span>
                <span style="color:#e0564a;"><?= $deficitNb ?></span>
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:4px;">Rentables / Déficitaires</div>
        </div>
    </div>

    <!-- Top 5 rentables / Top 5 déficitaires -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:22px;">

        <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">🚀 Top 5 rentables</h3>
            <?php if (empty($topProfitable)): ?>
                <p style="color:#9aa9ab;font-size:.86rem;text-align:center;padding:24px 0;">Aucune donnée sur la période.</p>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:9px;">
                    <?php foreach ($topProfitable as $idx => $r):
                        $cm = (float)($r['margin_pct'] ?? 0);
                    ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 11px;border-radius:10px;background:#f4f7f7;">
                        <div style="flex:1;min-width:0;">
                            <a href="/clients/<?= (int)$r['client_id'] ?>#rentabilite" style="color:#155059;font-weight:600;font-size:.9rem;text-decoration:none;">
                                <?= ($idx+1) ?>. <?= e((string)($r['client_name'] ?? 'Client #' . $r['client_id'])) ?>
                            </a>
                            <div style="font-size:.76rem;color:#7e9094;"><?= e(formatMoney((float)($r['revenue'] ?? 0))) ?> revenus</div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-weight:700;color:<?= $marginColor($cm) ?>;font-size:.95rem;"><?= number_format($cm,1,',',' ') ?> %</div>
                            <div style="font-size:.74rem;color:#9aa9ab;"><?= e(formatMoney((float)($r['margin'] ?? 0))) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">⚠️ Top 5 déficitaires</h3>
            <?php if (empty($topDeficit)): ?>
                <div style="text-align:center;padding:24px 10px;color:#9aa9ab;">
                    <div style="font-size:1.5rem;margin-bottom:4px;">✅</div>
                    <p style="margin:0;font-size:.86rem;">Aucun client déficitaire !</p>
                </div>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:9px;">
                    <?php foreach ($topDeficit as $idx => $r):
                        $cm = (float)($r['margin_pct'] ?? 0);
                    ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 11px;border-radius:10px;background:#fce9e7;">
                        <div style="flex:1;min-width:0;">
                            <a href="/clients/<?= (int)$r['client_id'] ?>#rentabilite" style="color:#c0392b;font-weight:600;font-size:.9rem;text-decoration:none;">
                                <?= ($idx+1) ?>. <?= e((string)($r['client_name'] ?? 'Client #' . $r['client_id'])) ?>
                            </a>
                            <div style="font-size:.76rem;color:#7e9094;"><?= e(formatMoney((float)($r['revenue'] ?? 0))) ?> revenus · <?= number_format((float)($r['total_hours'] ?? 0),1,',',' ') ?> h</div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-weight:700;color:#e0564a;font-size:.95rem;"><?= number_format($cm,1,',',' ') ?> %</div>
                            <div style="font-size:.74rem;color:#9aa9ab;"><?= e(formatMoney((float)($r['margin'] ?? 0))) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tableau classement complet -->
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">📋 Classement complet (<?= count($ranking) ?> client(s))</h3>

        <?php if (empty($ranking)): ?>
            <p style="text-align:center;color:#9aa9ab;padding:30px 0;font-size:.9rem;">
                Aucun client n'a de données sur la période sélectionnée.<br>
                Vérifiez que les heures sont saisies et que les factures sont bien rattachées aux clients.
            </p>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.86rem;">
                <thead>
                    <tr style="background:#eaf0f0;color:#5a6b6e;text-align:left;">
                        <th style="padding:10px 12px;font-weight:600;">#</th>
                        <th style="padding:10px 12px;font-weight:600;">Client</th>
                        <th style="padding:10px 12px;font-weight:600;text-align:right;">Heures</th>
                        <th style="padding:10px 12px;font-weight:600;text-align:right;">Coût</th>
                        <th style="padding:10px 12px;font-weight:600;text-align:right;">Revenus</th>
                        <th style="padding:10px 12px;font-weight:600;text-align:right;">Marge</th>
                        <th style="padding:10px 12px;font-weight:600;text-align:right;">Marge %</th>
                        <th style="padding:10px 12px;font-weight:600;text-align:center;"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ranking as $idx => $r):
                        $cm = (float)($r['margin_pct'] ?? 0);
                        $rev = (float)($r['revenue'] ?? 0);
                        $cost = (float)($r['cost'] ?? 0);
                        $marg = (float)($r['margin'] ?? 0);
                        $hrs = (float)($r['total_hours'] ?? 0);
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;">
                        <td style="padding:10px 12px;color:#9aa9ab;"><?= ($idx+1) ?></td>
                        <td style="padding:10px 12px;font-weight:600;color:#155059;">
                            <?= e((string)($r['client_name'] ?? 'Client #' . $r['client_id'])) ?>
                        </td>
                        <td style="padding:10px 12px;text-align:right;color:#5a6b6e;"><?= number_format($hrs,1,',',' ') ?> h</td>
                        <td style="padding:10px 12px;text-align:right;color:#7e9094;"><?= e(formatMoney($cost)) ?></td>
                        <td style="padding:10px 12px;text-align:right;color:#155059;font-weight:600;"><?= e(formatMoney($rev)) ?></td>
                        <td style="padding:10px 12px;text-align:right;font-weight:600;color:<?= $marginColor($cm) ?>;"><?= e(formatMoney($marg)) ?></td>
                        <td style="padding:10px 12px;text-align:right;font-weight:700;color:<?= $marginColor($cm) ?>;"><?= number_format($cm,1,',',' ') ?> %</td>
                        <td style="padding:10px 12px;text-align:center;">
                            <a href="/clients/<?= (int)$r['client_id'] ?>#rentabilite"
                               style="color:#155059;text-decoration:none;font-size:.82rem;font-weight:600;">
                                Voir →
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>
