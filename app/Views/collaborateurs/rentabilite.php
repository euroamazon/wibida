<?php
/**
 * Vue : rentabilité par collaborateur.
 * Variables : $totals, $ranking, $topEffective, $bottomEffective, $months, $source
 */
$flash = getFlash();

$totalHours = (float)$totals['total_hours'];
$totalBillable = (float)$totals['total_billable'];
$billablePct = (float)$totals['billable_pct'];
$totalCost = (float)$totals['total_cost'];
$totalRevenue = (float)$totals['total_revenue'];
$totalMargin = (float)$totals['total_margin'];
$marginPct = (float)$totals['margin_pct'];
$nbCollabs = (int)$totals['nb_collaborators'];
$nbWithoutRate = (int)$totals['nb_without_rate'];
$avgScore = (float)$totals['avg_score'];

// Helper couleur score
$scoreColor = function ($score) {
    if ($score >= 60) return '#1f9d6b';
    if ($score >= 40) return '#e0a82e';
    if ($score >= 20) return '#c98a1e';
    return '#e0564a';
};

$marginColor = function ($pct) {
    if ($pct >= 30) return '#1f9d6b';
    if ($pct >= 10) return '#e0a82e';
    if ($pct >= 0) return '#c98a1e';
    return '#e0564a';
};

$periodLabels = [3=>'3 mois', 6=>'6 mois', 12=>'12 mois', 24=>'2 ans', 36=>'3 ans'];
$sourceLabels = ['facturation'=>'📤 Facturation','paiements'=>'💵 Paiements'];
?>

<div style="padding:24px;max-width:1400px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;">
        <h1 style="font-size:1.7rem;color:var(--navy);margin:0 0 4px 0;">👥 Rentabilité par collaborateur</h1>
        <p style="color:#7e9094;margin:0;font-size:.92rem;">
            Performance individuelle : qui rapporte vs qui coûte. Les revenus sont attribués au pro-rata du temps passé.
        </p>
    </div>

    <?php if ($flash): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:<?= $flash['type']==='success'?'#e6f6ef':'#fce9e7' ?>;color:<?= $flash['type']==='success'?'#1f9d6b':'#b8392f' ?>;font-size:.88rem;">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Avertissement taux manquants -->
    <?php if ($nbWithoutRate > 0): ?>
    <div style="background:#fdf3dd;border:1px solid #f2c14e;border-radius:10px;padding:14px 18px;margin-bottom:18px;color:#c98a1e;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            ⚠️ <strong><?= (int)$nbWithoutRate ?> collaborateur<?= $nbWithoutRate > 1 ? 's' : '' ?> sans taux horaire défini.</strong>
            Leurs coûts ne sont pas pris en compte.
        </div>
        <a href="/parametrage/taux-horaires" style="background:#c98a1e;color:#fff;padding:7px 14px;border-radius:6px;text-decoration:none;font-size:.82rem;font-weight:600;">
            ⚙️ Configurer →
        </a>
    </div>
    <?php endif; ?>

    <!-- Filtres -->
    <form method="GET" action="/collaborateurs/rentabilite" style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:8px;">
            <label style="font-size:.85rem;color:#7e9094;font-weight:600;">📅 Période :</label>
            <select name="months" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.85rem;background:#fff;">
                <?php foreach ($periodLabels as $val => $label): ?>
                <option value="<?= $val ?>" <?= $months === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
            <label style="font-size:.85rem;color:#7e9094;font-weight:600;">💰 Source :</label>
            <select name="source" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.85rem;background:#fff;">
                <?php foreach ($sourceLabels as $val => $label): ?>
                <option value="<?= $val ?>" <?= $source === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="margin-left:auto;display:flex;gap:8px;">
            <a href="/collaborateurs/rentabilite/export?months=<?= (int)$months ?>&source=<?= e($source) ?>"
               style="background:#1f9d6b;color:#fff;padding:8px 14px;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;">
                📥 Export CSV
            </a>
        </div>
    </form>

    <!-- 4 KPIs équipe -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;">

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #155059;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">⏱ Heures équipe</div>
            <div style="font-size:1.7rem;font-weight:800;color:#155059;margin-top:4px;line-height:1;">
                <?= number_format($totalHours, 0, ',', ' ') ?>h
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;">
                <?= $nbCollabs ?> collab<?= $nbCollabs > 1 ? 's' : '' ?> · <?= number_format($billablePct, 0, ',', ' ') ?>% factur.
            </div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #e0a82e;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">💸 Coûts équipe</div>
            <div style="font-size:1.7rem;font-weight:800;color:#e0a82e;margin-top:4px;line-height:1;">
                <?= number_format($totalCost, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;">MAD · masse salariale</div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #22808f;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">💰 Revenus équipe</div>
            <div style="font-size:1.7rem;font-weight:800;color:#22808f;margin-top:4px;line-height:1;">
                <?= number_format($totalRevenue, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;">MAD · attribués</div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid <?= $marginColor($marginPct) ?>;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📈 Marge équipe</div>
            <div style="font-size:1.7rem;font-weight:800;color:<?= $marginColor($marginPct) ?>;margin-top:4px;line-height:1;">
                <?= number_format($totalMargin, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;">
                MAD · <?= number_format($marginPct, 1, ',', ' ') ?>% · Score moy <?= $avgScore ?>
            </div>
        </div>
    </div>

    <!-- Empty state -->
    <?php if (empty($ranking)): ?>
    <div style="background:#fff;border-radius:10px;padding:50px 30px;text-align:center;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <div style="font-size:3rem;margin-bottom:14px;">👥</div>
        <h3 style="margin:0 0 8px;color:var(--navy);">Aucune activité sur cette période</h3>
        <p style="margin:0;color:#7e9094;font-size:.9rem;">
            Aucun collaborateur n'a saisi de temps ni généré de revenus.
        </p>
    </div>
    <?php else: ?>

    <!-- 2 colonnes : Top efficaces / Attention requise -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:22px;">

        <!-- Top 3 efficaces -->
        <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">🏆 Top 3 efficaces</h3>

            <?php if (empty($topEffective) || $topEffective[0]['efficiency_score'] === 0): ?>
            <div style="text-align:center;padding:24px 10px;color:#9aa9ab;">
                <p style="margin:0;font-size:.86rem;">Aucun collaborateur efficace sur cette période.</p>
            </div>
            <?php else:
                $maxScore = (int)$topEffective[0]['efficiency_score'];
                if ($maxScore <= 0) $maxScore = 1;
                $medals = ['🥇', '🥈', '🥉'];
            ?>
            <div style="display:flex;flex-direction:column;gap:11px;">
                <?php foreach ($topEffective as $idx => $r):
                    if ($r['efficiency_score'] === 0) continue;
                    $pct = ($r['efficiency_score'] / $maxScore) * 100;
                    $color = $scoreColor($r['efficiency_score']);
                ?>
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px;gap:8px;">
                        <span style="color:var(--navy);font-weight:600;font-size:.88rem;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <?= $medals[$idx] ?? ($idx + 1 . '.') ?>
                            <?= e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: '—') ?>
                            <small style="color:#9aa9ab;font-weight:400;">· <?= e($r['role_label']) ?></small>
                        </span>
                        <span style="color:<?= $color ?>;font-weight:800;font-size:.95rem;flex-shrink:0;">
                            Score <?= (int)$r['efficiency_score'] ?>
                        </span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.75rem;color:#7e9094;margin-bottom:4px;">
                        <span><?= number_format($r['billable_hours'], 0, ',', ' ') ?>h fact / <?= number_format($r['total_hours'], 0, ',', ' ') ?>h total</span>
                        <span style="color:<?= $marginColor($r['margin_pct']) ?>;font-weight:600;"><?= number_format($r['margin_pct'], 0, ',', ' ') ?>% marge</span>
                    </div>
                    <div style="height:6px;background:#eaf0f0;border-radius:6px;overflow:hidden;">
                        <div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,<?= $color ?>,<?= $color ?>cc);border-radius:6px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Attention requise -->
        <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">⚠️ Attention requise</h3>

            <?php
            // Filtrer ceux avec score < 40 et au moins quelques heures
            $needsAttention = array_filter($bottomEffective, fn($r) => $r['efficiency_score'] < 40 && $r['total_hours'] > 5);
            ?>

            <?php if (empty($needsAttention)): ?>
            <div style="text-align:center;padding:24px 10px;color:#9aa9ab;">
                <div style="font-size:1.5rem;margin-bottom:4px;">✅</div>
                <p style="margin:0;font-size:.86rem;">Toute l'équipe est performante !</p>
            </div>
            <?php else:
                $worstScore = (int)$needsAttention[0]['efficiency_score'];
                if ($worstScore <= 0) $worstScore = 1;
            ?>
            <div style="display:flex;flex-direction:column;gap:11px;">
                <?php foreach ($needsAttention as $idx => $r):
                    $color = $scoreColor($r['efficiency_score']);
                    $pct = $r['efficiency_score'] > 0 ? ($r['efficiency_score'] / 40) * 100 : 5;
                ?>
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px;gap:8px;">
                        <span style="color:var(--navy);font-weight:600;font-size:.88rem;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            🔴 <?= e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: '—') ?>
                            <small style="color:#9aa9ab;font-weight:400;">· <?= e($r['role_label']) ?></small>
                        </span>
                        <span style="color:<?= $color ?>;font-weight:800;font-size:.95rem;flex-shrink:0;">
                            Score <?= (int)$r['efficiency_score'] ?>
                        </span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.75rem;color:#7e9094;margin-bottom:4px;">
                        <span><?= number_format($r['billable_pct'], 0, ',', ' ') ?>% facturable</span>
                        <span style="color:<?= $marginColor($r['margin_pct']) ?>;font-weight:600;"><?= number_format($r['margin_pct'], 0, ',', ' ') ?>% marge</span>
                    </div>
                    <div style="height:6px;background:#eaf0f0;border-radius:6px;overflow:hidden;">
                        <div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,<?= $color ?>,<?= $color ?>cc);border-radius:6px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tableau classement complet -->
    <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden;">
        <div style="padding:14px 22px;background:#f4f7f7;border-bottom:2px solid #dde6e6;display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                📋 Classement complet — <?= count($ranking) ?> collab<?= count($ranking) > 1 ? 's' : '' ?>
            </h3>
            <span style="font-size:.78rem;color:#7e9094;">Trié par score d'efficacité</span>
        </div>

        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.86rem;">
                <thead style="background:#f4f7f7;border-bottom:2px solid #dde6e6;">
                    <tr>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">#</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Collaborateur</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Rôle</th>
                        <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Heures</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Bill %</th>
                        <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Coût</th>
                        <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Revenus</th>
                        <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Marge</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Marge %</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Score</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Clients</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ranking as $idx => $r):
                        $sc = (int)$r['efficiency_score'];
                        $color = $scoreColor($sc);
                        $bg = '';
                        if ($sc >= 60) $bg = '#e6f6ef';
                        elseif ($sc < 30 && $r['total_hours'] > 5) $bg = '#fce9e7';
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;<?= $bg ? 'background:'.$bg.';' : '' ?>">
                        <td style="padding:9px 12px;color:#9aa9ab;font-weight:700;">#<?= $idx + 1 ?></td>
                        <td style="padding:9px 12px;color:var(--navy);font-weight:600;">
                            <?= e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: '—') ?>
                            <?php if (!$r['has_rate']): ?>
                            <span style="color:#c98a1e;font-size:.74rem;margin-left:6px;" title="Taux horaire non défini">⚠️</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:9px 12px;color:#7e9094;font-size:.82rem;"><?= e($r['role_label'] ?? '—') ?></td>
                        <td style="padding:9px 12px;text-align:right;color:#7e9094;">
                            <?= number_format($r['total_hours'], 1, ',', ' ') ?>h
                        </td>
                        <td style="padding:9px 12px;text-align:center;color:<?= $r['billable_pct'] >= 70 ? '#1f9d6b' : ($r['billable_pct'] >= 50 ? '#e0a82e' : '#e0564a') ?>;font-weight:600;">
                            <?= number_format($r['billable_pct'], 0, ',', ' ') ?>%
                        </td>
                        <td style="padding:9px 12px;text-align:right;color:#e0a82e;font-weight:600;">
                            <?= number_format($r['total_cost'], 0, ',', ' ') ?>
                        </td>
                        <td style="padding:9px 12px;text-align:right;color:#22808f;font-weight:600;">
                            <?= number_format($r['revenue'], 0, ',', ' ') ?>
                        </td>
                        <td style="padding:9px 12px;text-align:right;color:<?= $marginColor($r['margin_pct']) ?>;font-weight:800;">
                            <?= number_format($r['margin'], 0, ',', ' ') ?>
                        </td>
                        <td style="padding:9px 12px;text-align:center;">
                            <span style="background:<?= $marginColor($r['margin_pct']) ?>15;color:<?= $marginColor($r['margin_pct']) ?>;padding:3px 8px;border-radius:10px;font-size:.76rem;font-weight:700;">
                                <?= number_format($r['margin_pct'], 0, ',', ' ') ?>%
                            </span>
                        </td>
                        <td style="padding:9px 12px;text-align:center;">
                            <span style="background:<?= $color ?>;color:#fff;padding:3px 10px;border-radius:10px;font-size:.78rem;font-weight:800;display:inline-block;min-width:32px;">
                                <?= (int)$sc ?>
                            </span>
                        </td>
                        <td style="padding:9px 12px;text-align:center;color:#9aa9ab;">
                            <?= (int)$r['nb_clients'] ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot style="background:#f4f7f7;border-top:2px solid #dde6e6;">
                    <tr>
                        <td colspan="3" style="padding:10px 12px;font-weight:700;color:var(--navy);">TOTAL</td>
                        <td style="padding:10px 12px;text-align:right;font-weight:700;color:var(--navy);">
                            <?= number_format($totalHours, 1, ',', ' ') ?>h
                        </td>
                        <td style="padding:10px 12px;text-align:center;font-weight:700;">
                            <?= number_format($billablePct, 0, ',', ' ') ?>%
                        </td>
                        <td style="padding:10px 12px;text-align:right;font-weight:700;color:#e0a82e;">
                            <?= number_format($totalCost, 0, ',', ' ') ?>
                        </td>
                        <td style="padding:10px 12px;text-align:right;font-weight:700;color:#22808f;">
                            <?= number_format($totalRevenue, 0, ',', ' ') ?>
                        </td>
                        <td style="padding:10px 12px;text-align:right;font-weight:800;color:<?= $marginColor($marginPct) ?>;">
                            <?= number_format($totalMargin, 0, ',', ' ') ?>
                        </td>
                        <td style="padding:10px 12px;text-align:center;font-weight:800;color:<?= $marginColor($marginPct) ?>;">
                            <?= number_format($marginPct, 1, ',', ' ') ?>%
                        </td>
                        <td style="padding:10px 12px;text-align:center;font-weight:800;color:<?= $scoreColor($avgScore) ?>;">
                            <?= round($avgScore) ?>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Légende -->
    <div style="margin-top:14px;background:#f4f7f7;border-radius:10px;padding:12px 16px;font-size:.78rem;color:#7e9094;">
        <div style="margin-bottom:6px;"><strong>Score d'efficacité :</strong> (% billable × % marge) / 100. Plus c'est haut, mieux c'est.</div>
        <div style="display:flex;gap:18px;flex-wrap:wrap;">
            <span><span style="display:inline-block;width:10px;height:10px;background:#1f9d6b;border-radius:50%;margin-right:5px;vertical-align:middle;"></span>Score ≥ 60 (excellent)</span>
            <span><span style="display:inline-block;width:10px;height:10px;background:#e0a82e;border-radius:50%;margin-right:5px;vertical-align:middle;"></span>Score 40-60 (bon)</span>
            <span><span style="display:inline-block;width:10px;height:10px;background:#c98a1e;border-radius:50%;margin-right:5px;vertical-align:middle;"></span>Score 20-40 (à améliorer)</span>
            <span><span style="display:inline-block;width:10px;height:10px;background:#e0564a;border-radius:50%;margin-right:5px;vertical-align:middle;"></span>Score < 20 (critique)</span>
        </div>
    </div>

    <?php endif; ?>

</div>

<style>
@media (max-width: 900px) {
    div[style*="grid-template-columns:repeat(4,1fr)"] {
        grid-template-columns: repeat(2,1fr) !important;
    }
    div[style*="grid-template-columns:1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
@media (max-width: 600px) {
    div[style*="grid-template-columns:repeat(4,1fr)"] {
        grid-template-columns: 1fr !important;
    }
}
</style>
