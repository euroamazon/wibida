<!-- Statistiques cabinet -->
<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <span class="cur">Statistiques</span>
</div>

<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$money = fn($v) => number_format((float)$v, 2, ',', ' ');
$num = fn($v) => number_format((float)$v, 0, ',', ' ');
$pct = fn($v) => number_format((float)$v, 1, ',', ' ') . '%';
?>

<div style="max-width:1300px; margin:0 auto;">

    <!-- Header avec gradient + year selector -->
    <div style="background:linear-gradient(135deg,#155059 0%,#22808f 100%); color:#fff; padding:22px 28px; border-radius:14px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
        <div>
            <h1 style="margin:0 0 4px 0; font-size:1.5rem;">📊 Statistiques cabinet</h1>
            <p style="margin:0; opacity:.85; font-size:.92rem;">Pilotage et performance analytique</p>
        </div>
        <div style="display:flex; gap:8px; align-items:center;">
            <form method="GET" action="/statistiques" style="display:flex; gap:6px; align-items:center;">
                <input type="hidden" name="tab" value="<?= $h($tab) ?>">
                <label style="color:rgba(255,255,255,.85); font-size:.85rem;">Année :</label>
                <select name="year" onchange="this.form.submit()" style="padding:7px 12px; border:0; border-radius:6px; font-weight:600; color:#155059; cursor:pointer;">
                    <?php foreach ($availableYears as $y): ?>
                        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="/statistiques/export-pdf?year=<?= $year ?>" target="_blank" style="background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.3); color:#fff; padding:7px 14px; border-radius:6px; text-decoration:none; font-size:.85rem; font-weight:500;">📄 PDF</a>
        </div>
    </div>

    <!-- Onglets -->
    <div style="display:flex; gap:0; margin-bottom:20px; border-bottom:2px solid #dde6e6; overflow-x:auto; -webkit-overflow-scrolling:touch;">
        <?php
        $tabs = [
            'performance'    => ['📈 Performance', '#155059'],
            'collaborateurs' => ['👥 Collaborateurs', '#1f9d6b'],
            'missions'       => ['💼 Missions', '#e0a82e'],
            'clients'        => ['🎯 Clients', '#7a5bd6'],
            'objectifs'      => ['🎖️ Objectifs', '#e0564a'],
        ];
        foreach ($tabs as $key => [$label, $color]):
            $active = $tab === $key;
        ?>
            <a href="?tab=<?= $key ?>&year=<?= $year ?>"
               style="padding:12px 18px; text-decoration:none; font-weight:600; font-size:.92rem; color:<?= $active ? $color : '#7e9094' ?>; border-bottom:3px solid <?= $active ? $color : 'transparent' ?>; margin-bottom:-2px; white-space:nowrap; transition:.15s;">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'performance'): ?>
    <!-- =============================================================== -->
    <!-- ONGLET PERFORMANCE                                                -->
    <!-- =============================================================== -->

    <!-- 4 KPIs principaux -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px,1fr)); gap:14px; margin-bottom:24px;">

        <!-- CA -->
        <div style="background:#fff; border-radius:14px; padding:18px 22px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-top:4px solid #155059;">
            <div style="color:#7e9094; font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.5px;">Chiffre d'affaires TTC</div>
            <div style="font-size:1.7rem; font-weight:700; color:#155059; margin:6px 0 4px 0;"><?= $money($perf['ca_ttc']) ?> <span style="font-size:.85rem; font-weight:500; color:#7e9094;">MAD</span></div>
            <?php if ($perf['ca_prev'] > 0): ?>
                <?php $varColor = $perf['variation_ca_pct'] >= 0 ? '#1f9d6b' : '#e0564a'; ?>
                <div style="font-size:.82rem; color:<?= $varColor ?>;">
                    <?= $perf['variation_ca_pct'] >= 0 ? '↑' : '↓' ?> <?= number_format(abs($perf['variation_ca_pct']), 1, ',', ' ') ?>% vs <?= $year - 1 ?>
                </div>
            <?php else: ?>
                <div style="font-size:.82rem; color:#9aa9ab;">Première année</div>
            <?php endif; ?>
        </div>

        <!-- Recouvrement -->
        <div style="background:#fff; border-radius:14px; padding:18px 22px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-top:4px solid #1f9d6b;">
            <div style="color:#7e9094; font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.5px;">Taux de recouvrement</div>
            <div style="font-size:1.7rem; font-weight:700; color:#1f9d6b; margin:6px 0 4px 0;"><?= $pct($perf['taux_recouvrement']) ?></div>
            <div style="font-size:.82rem; color:#7e9094;"><?= $money($perf['encaisse']) ?> encaissés</div>
        </div>

        <!-- Nouveaux clients -->
        <div style="background:#fff; border-radius:14px; padding:18px 22px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-top:4px solid #e0a82e;">
            <div style="color:#7e9094; font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.5px;">Nouveaux clients</div>
            <div style="font-size:1.7rem; font-weight:700; color:#e0a82e; margin:6px 0 4px 0;"><?= $perf['new_clients'] ?></div>
            <div style="font-size:.82rem; color:#7e9094;"><?= $perf['total_clients'] ?> total · <?= $perf['new_clients_prev'] ?> l'an dernier</div>
        </div>

        <!-- Heures facturables -->
        <div style="background:#fff; border-radius:14px; padding:18px 22px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-top:4px solid #7a5bd6;">
            <div style="color:#7e9094; font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.5px;">Heures facturables</div>
            <div style="font-size:1.7rem; font-weight:700; color:#7a5bd6; margin:6px 0 4px 0;"><?= $num($perf['billable_hours']) ?>h</div>
            <div style="font-size:.82rem; color:#7e9094;"><?= $pct($perf['taux_facturable']) ?> taux facturable</div>
        </div>
    </div>

    <!-- Graphique CA mensuel -->
    <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06); margin-bottom:20px;">
        <h2 style="margin:0 0 16px 0; color:#155059; font-size:1.1rem;">📈 Évolution du chiffre d'affaires <?= $year ?></h2>
        <?php
        $maxCa = max($caMensuel) ?: 1;
        $months = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
        ?>
        <div style="display:flex; gap:8px; align-items:flex-end; height:200px; padding:10px 0;">
            <?php for ($m = 1; $m <= 12; $m++): ?>
                <?php $ca = $caMensuel[$m] ?? 0; $h_bar = $maxCa > 0 ? ($ca / $maxCa) * 100 : 0; ?>
                <div style="flex:1; display:flex; flex-direction:column; align-items:center; gap:6px; height:100%;">
                    <div style="flex:1; width:100%; display:flex; align-items:flex-end;">
                        <div style="width:100%; background:linear-gradient(180deg, #22808f, #155059); border-radius:6px 4px 0 0; min-height:2px; height:<?= $h_bar ?>%; position:relative; transition:.2s;" title="<?= $months[$m-1] ?> <?= $year ?>: <?= $money($ca) ?> MAD">
                            <?php if ($ca > $maxCa * 0.2): ?>
                            <div style="position:absolute; top:-18px; left:0; right:0; text-align:center; font-size:.65rem; font-weight:600; color:#155059; white-space:nowrap;">
                                <?php if ($ca >= 1000000): ?>
                                    <?= number_format($ca/1000000, 1, ',', '') ?>M
                                <?php elseif ($ca >= 1000): ?>
                                    <?= number_format($ca/1000, 0) ?>K
                                <?php else: ?>
                                    <?= number_format($ca, 0) ?>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="font-size:.7rem; color:#7e9094; font-weight:500;"><?= $months[$m-1] ?></div>
                </div>
            <?php endfor; ?>
        </div>
        <div style="display:flex; justify-content:space-between; margin-top:12px; padding-top:12px; border-top:1px solid #dde6e6; font-size:.85rem; color:#7e9094;">
            <span>Moyenne mensuelle : <strong style="color:#155059;"><?= $money(array_sum($caMensuel) / 12) ?> MAD</strong></span>
            <span>Total annuel : <strong style="color:#155059;"><?= $money(array_sum($caMensuel)) ?> MAD</strong></span>
        </div>
    </div>

    <!-- Objectifs progression (résumé compact) -->
    <?php if (!empty($objectifs)): ?>
    <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 style="margin:0; color:#155059; font-size:1.1rem;">🎖️ Progression des objectifs <?= $year ?></h2>
            <a href="?tab=objectifs&year=<?= $year ?>" style="color:#155059; font-size:.85rem; text-decoration:none;">Voir tous →</a>
        </div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px,1fr)); gap:14px;">
            <?php foreach ($objectifs as $obj):
                $color = match($obj['status']) {
                    'achieved' => '#1f9d6b',
                    'on_track' => '#2d7fb8',
                    'in_progress' => '#e0a82e',
                    'behind' => '#e0564a',
                    default => '#7e9094',
                };
                $statusLabel = match($obj['status']) {
                    'achieved' => '✅ Atteint',
                    'on_track' => '🟢 Sur la bonne voie',
                    'in_progress' => '🟡 En cours',
                    'behind' => '🔴 En retard',
                    default => '',
                };
                $unitDisplay = $obj['unit'] === 'MAD' ? 'MAD' : ($obj['unit'] === 'percent' ? '%' : '');
            ?>
            <div style="border:1px solid #dde6e6; border-radius:10px; padding:14px;">
                <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                    <strong style="font-size:.9rem; color:#103c42;"><?= $h($obj['description'] ?? $obj['type']) ?></strong>
                    <span style="font-size:.7rem; color:<?= $color ?>; font-weight:600;"><?= $statusLabel ?></span>
                </div>
                <div style="font-size:.82rem; color:#7e9094; margin-bottom:6px;">
                    <strong style="color:<?= $color ?>; font-size:1rem;"><?= $num($obj['current']) ?></strong>
                    <?= $unitDisplay ?> /
                    <?= $num($obj['target']) ?> <?= $unitDisplay ?>
                </div>
                <div style="background:#f3f4f6; height:6px; border-radius:6px; overflow:hidden;">
                    <div style="background:<?= $color ?>; height:100%; width:<?= min(100, $obj['progress_pct']) ?>%; transition:.3s;"></div>
                </div>
                <div style="font-size:.75rem; color:#9aa9ab; margin-top:4px; text-align:right;"><?= $pct($obj['progress_pct']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php elseif ($tab === 'collaborateurs'): ?>
    <!-- =============================================================== -->
    <!-- ONGLET COLLABORATEURS                                             -->
    <!-- =============================================================== -->

    <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06); margin-bottom:20px;">
        <h2 style="margin:0 0 16px 0; color:#155059; font-size:1.1rem;">👥 Performance par collaborateur (<?= $year ?>)</h2>

        <?php if (empty($collaborateurs)): ?>
            <p style="color:#9aa9ab; text-align:center; padding:30px;">Aucun collaborateur trouvé.</p>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:#f4f7f7; border-bottom:2px solid #dde6e6;">
                    <th style="padding:12px; text-align:left; font-size:.85rem; color:#54686b;">Collaborateur</th>
                    <th style="padding:12px; text-align:right; font-size:.85rem; color:#54686b;">Heures total</th>
                    <th style="padding:12px; text-align:right; font-size:.85rem; color:#54686b;">Facturables</th>
                    <th style="padding:12px; text-align:right; font-size:.85rem; color:#54686b;">Taux fact.</th>
                    <th style="padding:12px; text-align:right; font-size:.85rem; color:#54686b;">Missions</th>
                    <th style="padding:12px; text-align:right; font-size:.85rem; color:#54686b;">Coût total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($collaborateurs as $c):
                    $initials = strtoupper(substr($c['first_name'], 0, 1) . substr($c['last_name'], 0, 1));
                ?>
                <tr style="border-bottom:1px solid #f3f4f6;">
                    <td style="padding:12px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <?php if (!empty($c['avatar'])): ?>
                                <img src="<?= $h($c['avatar']) ?>" alt="" style="width:32px; height:32px; border-radius:50%; object-fit:cover;">
                            <?php else: ?>
                                <div style="width:32px; height:32px; border-radius:50%; background:linear-gradient(135deg,#155059,#22808f); color:#fff; display:flex; align-items:center; justify-content:center; font-size:.75rem; font-weight:600;"><?= $h($initials) ?></div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:600; color:#103c42;"><?= $h($c['first_name']) ?> <?= $h($c['last_name']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="padding:12px; text-align:right; font-variant-numeric:tabular-nums;"><strong><?= $num($c['heures_total']) ?>h</strong></td>
                    <td style="padding:12px; text-align:right; font-variant-numeric:tabular-nums; color:#1f9d6b;"><?= $num($c['heures_facturables']) ?>h</td>
                    <td style="padding:12px; text-align:right;">
                        <?php $tfColor = $c['taux_facturable_pct'] >= 70 ? '#1f9d6b' : ($c['taux_facturable_pct'] >= 50 ? '#e0a82e' : '#e0564a'); ?>
                        <span style="background:<?= $tfColor ?>20; color:<?= $tfColor ?>; padding:3px 8px; border-radius:10px; font-size:.78rem; font-weight:600;"><?= $pct($c['taux_facturable_pct']) ?></span>
                    </td>
                    <td style="padding:12px; text-align:right; color:#7e9094;"><?= $c['nb_missions'] ?></td>
                    <td style="padding:12px; text-align:right; font-variant-numeric:tabular-nums; color:#7e9094;"><?= $money($c['cout_total']) ?> MAD</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Charge récente -->
    <?php if (!empty($chargeRecent)): ?>
    <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <h2 style="margin:0 0 16px 0; color:#155059; font-size:1.1rem;">📊 Charge des 3 derniers mois</h2>
        <?php
        $allMax = max(array_map(fn($u) => max($u['m1'], $u['m2'], $u['m3']), $chargeRecent));
        $allMax = $allMax ?: 1;
        $currMonth = (int)date('n');
        $prev1 = $currMonth - 1; if ($prev1 < 1) $prev1 += 12;
        $prev2 = $currMonth - 2; if ($prev2 < 1) $prev2 += 12;
        $monthsLabel = ['', 'Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
        ?>
        <div style="display:flex; gap:10px; margin-bottom:14px; font-size:.78rem;">
            <div style="display:flex; align-items:center; gap:6px;"><span style="width:12px; height:12px; background:#2d7fb8; border-radius:6px;"></span> <?= $monthsLabel[$prev2] ?></div>
            <div style="display:flex; align-items:center; gap:6px;"><span style="width:12px; height:12px; background:#1f9d6b; border-radius:6px;"></span> <?= $monthsLabel[$prev1] ?></div>
            <div style="display:flex; align-items:center; gap:6px;"><span style="width:12px; height:12px; background:#e0a82e; border-radius:6px;"></span> <?= $monthsLabel[$currMonth] ?> (en cours)</div>
        </div>
        <?php foreach ($chargeRecent as $u): ?>
            <div style="margin-bottom:14px;">
                <div style="display:flex; justify-content:space-between; margin-bottom:4px; font-size:.85rem;">
                    <span><strong><?= $h($u['first_name']) ?> <?= $h($u['last_name']) ?></strong></span>
                    <span style="color:#7e9094; font-variant-numeric:tabular-nums;"><?= $num($u['m1'] + $u['m2'] + $u['m3']) ?>h cumul</span>
                </div>
                <div style="display:flex; gap:4px; align-items:flex-end; height:40px;">
                    <div style="flex:1; background:#2d7fb8; height:<?= ($u['m1'] / $allMax) * 100 ?>%; border-radius:6px; transition:.2s;" title="<?= $monthsLabel[$prev2] ?>: <?= $u['m1'] ?>h"></div>
                    <div style="flex:1; background:#1f9d6b; height:<?= ($u['m2'] / $allMax) * 100 ?>%; border-radius:6px;" title="<?= $monthsLabel[$prev1] ?>: <?= $u['m2'] ?>h"></div>
                    <div style="flex:1; background:#e0a82e; height:<?= ($u['m3'] / $allMax) * 100 ?>%; border-radius:6px;" title="<?= $monthsLabel[$currMonth] ?>: <?= $u['m3'] ?>h"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php elseif ($tab === 'missions'): ?>
    <!-- =============================================================== -->
    <!-- ONGLET MISSIONS                                                   -->
    <!-- =============================================================== -->

    <?php if (empty($missions['top']) && empty($missions['flop'])): ?>
        <div style="background:#fff; border-radius:14px; padding:40px; text-align:center; box-shadow:0 1px 3px rgba(0,0,0,.06);">
            <div style="font-size:3rem; margin-bottom:10px;">💼</div>
            <p style="color:#7e9094;">Aucune mission avec timesheets pour cette année.</p>
        </div>
    <?php else: ?>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(450px,1fr)); gap:18px;">
        <!-- Top 10 missions rentables -->
        <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-top:4px solid #1f9d6b;">
            <h2 style="margin:0 0 16px 0; color:#1f9d6b; font-size:1.1rem;">🏆 Top 10 missions rentables</h2>
            <?php if (empty($missions['top'])): ?>
                <p style="color:#9aa9ab; text-align:center; padding:20px;">Aucune donnée</p>
            <?php else: ?>
            <?php foreach ($missions['top'] as $m): ?>
            <div style="padding:12px 0; border-bottom:1px solid #f3f4f6;">
                <div style="display:flex; justify-content:space-between; align-items:start; gap:10px; margin-bottom:4px;">
                    <div style="flex:1; min-width:0;">
                        <div style="font-weight:600; color:#103c42; font-size:.92rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= $h($m['label']) ?></div>
                        <div style="color:#7e9094; font-size:.78rem;"><?= $h($m['client_name'] ?? '—') ?></div>
                    </div>
                    <div style="text-align:right; flex-shrink:0;">
                        <div style="background:#e6f6ef; color:#15663f; padding:3px 10px; border-radius:14px; font-size:.78rem; font-weight:600;"><?= $pct($m['rentabilite_pct']) ?></div>
                        <div style="font-size:.72rem; color:#7e9094; margin-top:2px;"><?= $money($m['marge']) ?> MAD</div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Flop 10 missions peu rentables -->
        <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-top:4px solid #e0564a;">
            <h2 style="margin:0 0 16px 0; color:#e0564a; font-size:1.1rem;">⚠️ Missions peu rentables</h2>
            <?php if (empty($missions['flop'])): ?>
                <p style="color:#9aa9ab; text-align:center; padding:20px;">Aucune donnée</p>
            <?php else: ?>
            <?php foreach ($missions['flop'] as $m): ?>
            <div style="padding:12px 0; border-bottom:1px solid #f3f4f6;">
                <div style="display:flex; justify-content:space-between; align-items:start; gap:10px; margin-bottom:4px;">
                    <div style="flex:1; min-width:0;">
                        <div style="font-weight:600; color:#103c42; font-size:.92rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= $h($m['label']) ?></div>
                        <div style="color:#7e9094; font-size:.78rem;"><?= $h($m['client_name'] ?? '—') ?></div>
                    </div>
                    <div style="text-align:right; flex-shrink:0;">
                        <?php $bg = $m['rentabilite_pct'] < 0 ? '#fce9e7' : '#fdf3dd'; $tc = $m['rentabilite_pct'] < 0 ? '#c0392b' : '#c98a1e'; ?>
                        <div style="background:<?= $bg ?>; color:<?= $tc ?>; padding:3px 10px; border-radius:14px; font-size:.78rem; font-weight:600;"><?= $pct($m['rentabilite_pct']) ?></div>
                        <div style="font-size:.72rem; color:#7e9094; margin-top:2px;"><?= $money($m['marge']) ?> MAD</div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div style="margin-top:18px; padding:14px 18px; background:#fdf3dd; border-left:4px solid #e0a82e; border-radius:10px; font-size:.85rem; color:#c98a1e;">
        💡 <strong>Total analysé :</strong> <?= $missions['total'] ?> mission(s) avec timesheets. Rentabilité = (CA généré − coût des heures) / CA généré.
    </div>

    <?php endif; ?>

    <?php elseif ($tab === 'clients'): ?>
    <!-- =============================================================== -->
    <!-- ONGLET CLIENTS                                                    -->
    <!-- =============================================================== -->

    <div style="display:grid; grid-template-columns:1fr; gap:18px;">
        <!-- Top clients -->
        <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-top:4px solid #1f9d6b;">
            <h2 style="margin:0 0 16px 0; color:#155059; font-size:1.1rem;">🏆 Top 10 clients par CA <?= $year ?></h2>
            <?php if (empty($topClients)): ?>
                <p style="color:#9aa9ab; text-align:center; padding:20px;">Aucune donnée client cette année.</p>
            <?php else: ?>
            <?php $maxCa = max(array_column($topClients, 'ca_ttc')); foreach ($topClients as $i => $c): ?>
            <div style="padding:12px 0; border-bottom:1px solid #f3f4f6;">
                <div style="display:flex; align-items:center; gap:14px;">
                    <div style="font-size:1.2rem; font-weight:700; color:#155059; min-width:30px;">#<?= $i + 1 ?></div>
                    <div style="flex:1; min-width:0;">
                        <div style="font-weight:600; color:#103c42;"><?= $h($c['name']) ?></div>
                        <div style="font-size:.78rem; color:#7e9094;"><?= (int)$c['nb_factures'] ?> facture(s) · taux paiement <?= $pct($c['taux_paiement']) ?></div>
                        <div style="background:#dde6e6; height:6px; border-radius:6px; margin-top:6px; overflow:hidden;">
                            <div style="background:#155059; height:100%; width:<?= round(($c['ca_ttc'] / $maxCa) * 100, 1) ?>%; transition:.3s;"></div>
                        </div>
                    </div>
                    <div style="text-align:right; flex-shrink:0;">
                        <div style="font-weight:700; color:#155059;"><?= $money($c['ca_ttc']) ?></div>
                        <div style="font-size:.72rem; color:#7e9094;">MAD TTC</div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Clients en perte -->
        <div style="background:#fff; border-radius:14px; padding:22px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-top:4px solid #e0564a;">
            <h2 style="margin:0 0 16px 0; color:#e0564a; font-size:1.1rem;">⚠️ Clients silencieux (>6 mois sans facture)</h2>
            <?php if (empty($clientsEnPerte)): ?>
                <p style="color:#9aa9ab; text-align:center; padding:20px;">✨ Tous les clients sont actifs récemment</p>
            <?php else: ?>
            <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#fce9e7; border-bottom:2px solid #fce9e7;">
                        <th style="padding:10px; text-align:left; font-size:.82rem; color:#c0392b;">Client</th>
                        <th style="padding:10px; text-align:right; font-size:.82rem; color:#c0392b;">Dernière facture</th>
                        <th style="padding:10px; text-align:right; font-size:.82rem; color:#c0392b;">Jours</th>
                        <th style="padding:10px; text-align:right; font-size:.82rem; color:#c0392b;">CA historique</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientsEnPerte as $c): ?>
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:10px;">
                            <div style="font-weight:600;"><?= $h($c['name']) ?></div>
                            <?php if ($c['email']): ?>
                                <div style="font-size:.75rem; color:#7e9094;"><?= $h($c['email']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="padding:10px; text-align:right; font-size:.85rem;"><?= $c['last_invoice_date'] ? date('d/m/Y', strtotime($c['last_invoice_date'])) : '—' ?></td>
                        <td style="padding:10px; text-align:right;"><span style="background:#fce9e7; color:#c0392b; padding:3px 8px; border-radius:10px; font-size:.78rem; font-weight:600;"><?= (int)$c['days_since'] ?> j</span></td>
                        <td style="padding:10px; text-align:right; font-variant-numeric:tabular-nums; color:#7e9094; font-size:.85rem;"><?= $money($c['ca_total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php elseif ($tab === 'objectifs'): ?>
    <!-- =============================================================== -->
    <!-- ONGLET OBJECTIFS                                                  -->
    <!-- =============================================================== -->

    <?php $isAdmin = Auth::isCabinetAdmin() || Auth::hasRole('admin'); ?>

    <div style="background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h2 style="margin:0; color:#155059; font-size:1.1rem;">🎖️ Objectifs <?= $year ?></h2>
            <?php if ($isAdmin): ?>
                <button onclick="document.getElementById('objectifs-form').style.display='block'; this.style.display='none';" style="background:#155059; color:#fff; border:0; padding:8px 16px; border-radius:6px; cursor:pointer; font-size:.85rem;">
                    ✏️ Modifier les objectifs
                </button>
            <?php endif; ?>
        </div>

        <?php if (empty($objectifs)): ?>
            <div style="text-align:center; padding:40px;">
                <div style="font-size:3rem; margin-bottom:10px;">🎯</div>
                <p style="color:#7e9094; margin-bottom:20px;">Aucun objectif défini pour <?= $year ?>.</p>
                <?php if ($isAdmin): ?>
                    <button onclick="document.getElementById('objectifs-form').style.display='block';" style="background:#155059; color:#fff; border:0; padding:10px 20px; border-radius:6px; cursor:pointer;">
                        Définir des objectifs
                    </button>
                <?php endif; ?>
            </div>
        <?php else: ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px,1fr)); gap:16px;">
            <?php foreach ($objectifs as $obj):
                $color = match($obj['status']) {
                    'achieved' => '#1f9d6b',
                    'on_track' => '#2d7fb8',
                    'in_progress' => '#e0a82e',
                    'behind' => '#e0564a',
                    default => '#7e9094',
                };
                $statusLabel = match($obj['status']) {
                    'achieved' => '✅ Atteint',
                    'on_track' => '🟢 Sur la bonne voie',
                    'in_progress' => '🟡 En cours',
                    'behind' => '🔴 En retard',
                    default => '',
                };
                $unitDisplay = $obj['unit'] === 'MAD' ? 'MAD' : ($obj['unit'] === 'percent' ? '%' : '');
            ?>
            <div style="border:1px solid #dde6e6; border-radius:10px; padding:18px; border-top:4px solid <?= $color ?>;">
                <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                    <strong style="font-size:.92rem; color:#103c42;"><?= $h($obj['description'] ?? $obj['type']) ?></strong>
                    <span style="font-size:.7rem; color:<?= $color ?>; font-weight:600;"><?= $statusLabel ?></span>
                </div>
                <div style="font-size:1.8rem; font-weight:700; color:<?= $color ?>; line-height:1;"><?= $num($obj['current']) ?> <span style="font-size:.85rem; font-weight:500; color:#7e9094;"><?= $unitDisplay ?></span></div>
                <div style="font-size:.85rem; color:#7e9094; margin:6px 0 12px 0;">Objectif : <strong><?= $num($obj['target']) ?> <?= $unitDisplay ?></strong></div>
                <div style="background:#f3f4f6; height:8px; border-radius:6px; overflow:hidden;">
                    <div style="background:<?= $color ?>; height:100%; width:<?= min(100, $obj['progress_pct']) ?>%; transition:.3s;"></div>
                </div>
                <div style="font-size:.8rem; color:<?= $color ?>; margin-top:6px; text-align:right; font-weight:600;"><?= $pct($obj['progress_pct']) ?> réalisé</div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Formulaire édition (caché par défaut) -->
    <?php if ($isAdmin): ?>
    <div id="objectifs-form" style="display:none; background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,.06); margin-top:18px;">
        <h2 style="margin:0 0 16px 0; color:#155059; font-size:1.1rem;">✏️ Modifier les objectifs <?= $year ?></h2>
        <form method="POST" action="/statistiques/objectifs/save">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="year" value="<?= $year ?>">

            <?php
            $defaults = [
                'ca_annuel'        => ['CA annuel (MAD)',       'MAD',     2000000],
                'nouveaux_clients' => ['Nouveaux clients',      'unite',   25],
                'missions'         => ['Missions',              'unite',   150],
                'recouvrement'     => ['Recouvrement minimum (%)','percent', 95],
                'rentabilite_min'  => ['Rentabilité minimum (%)','percent', 25],
            ];

            $existing = [];
            foreach ($objectifs as $o) $existing[$o['type']] = $o;
            ?>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px,1fr)); gap:14px; margin-bottom:18px;">
                <?php foreach ($defaults as $key => [$label, $unit, $default]):
                    $currentTarget = $existing[$key]['target'] ?? $default;
                    $currentDesc = $existing[$key]['description'] ?? $label;
                ?>
                <div>
                    <label style="display:block; margin-bottom:4px; font-weight:600; font-size:.85rem; color:#103c42;"><?= $h($label) ?></label>
                    <input type="number" step="0.01" name="target_<?= $key ?>" value="<?= $h($currentTarget) ?>" style="width:100%; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.95rem;">
                    <input type="text" name="desc_<?= $key ?>" value="<?= $h($currentDesc) ?>" placeholder="Description" style="width:100%; padding:6px 8px; border:1px solid #dde6e6; border-radius:6px; margin-top:4px; font-size:.78rem;">
                </div>
                <?php endforeach; ?>
            </div>

            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('objectifs-form').style.display='none';" style="padding:9px 18px; background:#dde6e6; color:#103c42; border:0; border-radius:6px; cursor:pointer; font-weight:500;">Annuler</button>
                <button type="submit" style="padding:9px 18px; background:#155059; color:#fff; border:0; border-radius:6px; cursor:pointer; font-weight:600;">💾 Enregistrer</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php endif; ?>

</div>
