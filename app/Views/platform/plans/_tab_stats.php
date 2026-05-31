<?php
/** Partial : Onglet Statistiques.
 *  Variables : $monthlyTrend, $conversionRates, $mrrByPlan, $planMovements, $colors */

if (empty($mrrByPlan) || empty($mrrByPlan['plans'])): ?>
<div class="pp-empty-tab">
    <div class="icn">📊</div>
    <h3>Pas encore de données</h3>
    <p>Les statistiques apparaîtront dès que des cabinets seront rattachés à des plans actifs.</p>
</div>
<?php return; endif; ?>

<!-- Bloc principal : MRR par plan + tendance mensuelle -->
<div class="pp-stats-grid">

    <!-- Évolution mensuelle -->
    <div class="pp-stats-card">
        <h3>📈 Acquisitions par mois et par plan — 12 derniers mois</h3>
        <?php
          $totalAllMonth = 0;
          foreach (($monthlyTrend['data'] ?? []) as $byPlan) $totalAllMonth += array_sum($byPlan);

          if ($totalAllMonth === 0): ?>
        <div style="padding:30px 0;text-align:center;color:#9aa9ab;">
            Aucune acquisition sur les 12 derniers mois.
        </div>
        <?php else:
            // Trouver max pour proportionner
            $maxMonth = 0;
            foreach (($monthlyTrend['data'] ?? []) as $byPlan) $maxMonth = max($maxMonth, array_sum($byPlan));
            $maxMonth = max(1, $maxMonth);
        ?>
        <div class="stacked-bar-chart">
            <?php foreach ($monthlyTrend['months'] as $ym => $label):
                $bucket = $monthlyTrend['data'][$ym] ?? [];
                $totalMonth = array_sum($bucket);
                $heightPct = ($totalMonth / $maxMonth) * 100;
            ?>
            <div class="stacked-bar-wrap">
                <div class="tip">
                    <strong><?= e($label) ?></strong> : <?= $totalMonth ?> acquisition(s)
                    <?php foreach ($bucket as $pid => $nb): if ($nb <= 0) continue;
                        $pname = '';
                        foreach ($monthlyTrend['plans'] as $pp) if ((int)$pp['id'] === (int)$pid) { $pname = $pp['name']; break; }
                    ?>
                    <br>· <?= e($pname) ?> : <?= $nb ?>
                    <?php endforeach; ?>
                </div>
                <div class="stack" style="height:<?= $heightPct ?>%;">
                    <?php foreach ($monthlyTrend['plans'] as $pp):
                        $pid = (int)$pp['id'];
                        $nb = (int)($bucket[$pid] ?? 0);
                        if ($nb <= 0) continue;
                        $segPct = $totalMonth > 0 ? ($nb / $totalMonth * 100) : 0;
                        $cHex = $colors[$pp['color']]['hex'] ?? '#155059';
                    ?>
                    <div class="seg" style="height:<?= $segPct ?>%;background:<?= e($cHex) ?>;"></div>
                    <?php endforeach; ?>
                </div>
                <div class="lbl"><?= e($label) ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Légende -->
        <div style="display:flex;gap:14px;flex-wrap:wrap;justify-content:center;margin-top:12px;font-size:.78rem;">
            <?php foreach ($monthlyTrend['plans'] as $pp):
                $cHex = $colors[$pp['color']]['hex'] ?? '#155059';
            ?>
            <span style="display:flex;align-items:center;gap:5px;color:#5a6b6e;">
                <span style="width:12px;height:12px;border-radius:50%;background:<?= e($cHex) ?>;"></span>
                <?= e($pp['name']) ?>
            </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- MRR par plan -->
    <div class="pp-stats-card">
        <h3>💰 MRR par plan</h3>
        <?php foreach ($mrrByPlan['plans'] as $p):
            $cHex = $colors[$p['color']]['hex'] ?? '#155059';
        ?>
        <div class="pp-mrr-row">
            <span class="name">
                <span class="dot" style="background:<?= e($cHex) ?>;"></span>
                <?= e($p['name']) ?>
                <small style="color:#9aa9ab;font-weight:500;font-size:.7rem;">(<?= (int)$p['active'] ?> actifs)</small>
            </span>
            <span class="pct"><?= number_format($p['pct'], 1, ',', ' ') ?>%</span>
            <span class="val"><?= e(formatMoney((float)$p['mrr'])) ?></span>
        </div>
        <?php endforeach; ?>

        <div style="margin-top:12px;padding-top:10px;border-top:2px solid #eaf0f0;display:flex;justify-content:space-between;align-items:center;">
            <strong style="color:#0b2b2f;">Total MRR</strong>
            <strong style="color:#1f9d6b;font-size:1.1rem;"><?= e(formatMoney($mrrByPlan['total'])) ?></strong>
        </div>
        <div style="margin-top:6px;text-align:right;font-size:.78rem;color:#7e9094;">
            ARR : <?= e(formatMoney($mrrByPlan['total'] * 12)) ?>
        </div>
    </div>
</div>

<!-- Conversion par plan -->
<div class="pp-stats-card" style="margin-bottom:18px;">
    <h3>🎯 Taux de conversion par plan</h3>
    <p style="font-size:.82rem;color:#7e9094;margin:0 0 12px;">
        Pourcentage de cabinets en statut <strong>actif</strong> sur le total rattaché à chaque plan.
    </p>
    <?php if (empty($conversionRates)): ?>
    <div style="padding:20px 0;text-align:center;color:#9aa9ab;">Aucune donnée disponible.</div>
    <?php else: foreach ($conversionRates as $cr):
        $convCls = $cr['conversion_pct'] >= 70 ? 'good' : ($cr['conversion_pct'] >= 40 ? 'warn' : 'bad');
    ?>
    <div class="pp-conv-row">
        <div>
            <div class="name"><?= e($cr['name']) ?></div>
            <div class="meta">
                <?= (int)$cr['total'] ?> total ·
                ✅ <?= (int)$cr['active'] ?> actifs ·
                ⏳ <?= (int)$cr['trial'] ?> essais ·
                <?php if ($cr['lost'] > 0): ?>❌ <?= (int)$cr['lost'] ?> perdus<?php endif; ?>
            </div>
        </div>
        <div class="conv-val <?= e($convCls) ?>">
            <?= number_format($cr['conversion_pct'], 1, ',', ' ') ?>%
            <?php if ($cr['churn_pct'] > 0): ?>
            <span class="sub" style="color:#e0564a;">churn : <?= number_format($cr['churn_pct'], 1, ',', ' ') ?>%</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>

<!-- Mouvements de plans (upgrades/downgrades 60j) -->
<?php if (!empty($planMovements)): ?>
<div class="pp-stats-card">
    <h3>🔀 Changements de plan — 60 derniers jours</h3>
    <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
        <thead style="background:#f4f7f7;">
            <tr>
                <th style="text-align:left;padding:8px 10px;color:#5a6b6e;font-size:.72rem;text-transform:uppercase;">Date</th>
                <th style="text-align:left;padding:8px 10px;color:#5a6b6e;font-size:.72rem;text-transform:uppercase;">Cabinet</th>
                <th style="text-align:left;padding:8px 10px;color:#5a6b6e;font-size:.72rem;text-transform:uppercase;">Changement</th>
                <th style="text-align:right;padding:8px 10px;color:#5a6b6e;font-size:.72rem;text-transform:uppercase;">Auteur</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($planMovements as $mv): ?>
            <tr style="border-bottom:1px solid #eaf0f0;">
                <td style="padding:7px 10px;color:#7e9094;font-size:.78rem;"><?= e(formatDateTime($mv['created_at'])) ?></td>
                <td style="padding:7px 10px;font-weight:600;color:#155059;">
                    <a href="/platform/cabinets/profile?id=<?= (int)$mv['cabinet_id'] ?>" style="color:#155059;text-decoration:none;">
                        <?= e((string)$mv['cabinet_name']) ?>
                    </a>
                </td>
                <td style="padding:7px 10px;">
                    <?php if (!empty($mv['previous_plan']) && !empty($mv['new_plan'])): ?>
                    <span style="color:#9aa9ab;text-decoration:line-through;"><?= e((string)$mv['previous_plan']) ?></span>
                    →
                    <strong style="color:#1f9d6b;"><?= e((string)$mv['new_plan']) ?></strong>
                    <?php endif; ?>
                </td>
                <td style="padding:7px 10px;text-align:right;font-size:.78rem;color:#7e9094;">
                    <?= e(trim((string)$mv['triggered_by_name']) ?: (string)($mv['triggered_by_email'] ?? '🤖 auto')) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
