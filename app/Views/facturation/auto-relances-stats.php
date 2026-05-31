<?php
/**
 * Vue : statistiques détaillées des auto-relances.
 * Variables : $stats, $cabinetId
 */
$period = (int)$stats['period_days'];
$periodOptions = [30 => '30 jours', 90 => '90 jours', 180 => '6 mois', 365 => '1 an'];

$levelLabels = [
    1 => ['icon' => '🟢', 'label' => 'J+7',   'color' => '#1f9d6b'],
    2 => ['icon' => '🟡', 'label' => 'J+15',  'color' => '#e0a82e'],
    3 => ['icon' => '🟠', 'label' => 'J+30',  'color' => '#c98a1e'],
    4 => ['icon' => '🔴', 'label' => 'J+45',  'color' => '#e0564a'],
];

// Helper inline pour barre de progression
$progressBar = function (float $pct, string $color) {
    $pct = max(0, min(100, $pct));
    return '<div style="height:8px;background:#eaf0f0;border-radius:6px;overflow:hidden;">'
         . '<div style="height:100%;width:' . $pct . '%;background:' . $color . ';border-radius:6px;"></div>'
         . '</div>';
};
?>

<div style="padding:24px;max-width:1300px;margin:0 auto;">

    <!-- Breadcrumb + titre -->
    <div style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <a href="/facturation/auto-relances-queue" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Queue auto-relances</a>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:8px 0 4px 0;">📊 Statistiques auto-relances</h1>
            <p style="color:#7e9094;margin:0;font-size:.92rem;">Performance des relances envoyées sur les <?= $period ?> derniers jours.</p>
        </div>

        <!-- Sélecteur période -->
        <form method="GET" action="/facturation/auto-relances-stats">
            <select name="days" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;background:#fff;">
                <?php foreach ($periodOptions as $val => $label): ?>
                <option value="<?= $val ?>" <?= $period === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- ============================================================ -->
    <!-- TOP CARDS — KPIs principaux -->
    <!-- ============================================================ -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;">

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #155059;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📤 Total envoyées</div>
            <div style="font-size:2rem;font-weight:800;color:var(--navy);margin-top:4px;line-height:1;">
                <?= (int)$stats['by_level']['total'] ?>
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;">relances sur la période</div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #22808f;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">👁 Taux d'ouverture</div>
            <div style="font-size:2rem;font-weight:800;color:#22808f;margin-top:4px;line-height:1;">
                <?= number_format($stats['open_rate'], 1, ',', ' ') ?>%
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;"><?= (int)$stats['email_opened'] ?> / <?= (int)$stats['email_total'] ?> ouverts</div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid <?= $stats['conversion_rate'] >= 40 ? '#1f9d6b' : ($stats['conversion_rate'] >= 20 ? '#e0a82e' : '#e0564a') ?>;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">💰 Taux conversion</div>
            <div style="font-size:2rem;font-weight:800;color:<?= $stats['conversion_rate'] >= 40 ? '#1f9d6b' : ($stats['conversion_rate'] >= 20 ? '#e0a82e' : '#e0564a') ?>;margin-top:4px;line-height:1;">
                <?= number_format($stats['conversion_rate'], 1, ',', ' ') ?>%
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;"><?= (int)$stats['nb_converties'] ?> / <?= (int)$stats['nb_relancees'] ?> payées sous 14j</div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid <?= $stats['fail_rate'] > 5 ? '#e0564a' : '#1f9d6b' ?>;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">⚠️ Taux d'échec</div>
            <div style="font-size:2rem;font-weight:800;color:<?= $stats['fail_rate'] > 5 ? '#e0564a' : '#1f9d6b' ?>;margin-top:4px;line-height:1;">
                <?= number_format($stats['fail_rate'], 1, ',', ' ') ?>%
            </div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:6px;"><?= (int)$stats['email_failed'] ?> emails échoués</div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 2 COLONNES : Répartition par niveau + Top clients -->
    <!-- ============================================================ -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:22px;">

        <!-- ============ Répartition par niveau ============ -->
        <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">📊 Répartition par niveau</h3>

            <?php if ((int)$stats['by_level']['total'] === 0): ?>
            <div style="text-align:center;padding:30px 10px;color:#9aa9ab;">
                <div style="font-size:2rem;margin-bottom:6px;">📭</div>
                <p style="margin:0;font-size:.88rem;">Aucune relance envoyée sur cette période.</p>
            </div>
            <?php else:
                $totalLevels = max(1, (int)$stats['by_level']['total']);
            ?>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <?php for ($lvl = 1; $lvl <= 4; $lvl++):
                    $cfg = $levelLabels[$lvl];
                    $count = (int)$stats['by_level'][(string)$lvl];
                    $pct = round(($count / $totalLevels) * 100, 1);
                ?>
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:5px;">
                        <span style="font-size:.86rem;color:var(--navy);font-weight:600;">
                            <?= $cfg['icon'] ?> <?= e($cfg['label']) ?>
                        </span>
                        <span style="font-size:.85rem;color:<?= e($cfg['color']) ?>;font-weight:700;">
                            <?= $count ?> <span style="color:#9aa9ab;font-weight:400;">(<?= $pct ?>%)</span>
                        </span>
                    </div>
                    <?= $progressBar($pct, $cfg['color']) ?>
                </div>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ============ Top clients relancés ============ -->
        <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">⚠️ Top clients relancés</h3>

            <?php if (empty($stats['top_clients'])): ?>
            <div style="text-align:center;padding:30px 10px;color:#9aa9ab;">
                <div style="font-size:2rem;margin-bottom:6px;">✓</div>
                <p style="margin:0;font-size:.88rem;">Aucun client n'a été relancé sur cette période.</p>
            </div>
            <?php else:
                $maxRelances = !empty($stats['top_clients']) ? (int)$stats['top_clients'][0]['nb_relances'] : 1;
                if ($maxRelances <= 0) $maxRelances = 1;
            ?>
            <div style="display:flex;flex-direction:column;gap:9px;">
                <?php foreach ($stats['top_clients'] as $c):
                    $nb = (int)$c['nb_relances'];
                    $nbLvl4 = (int)($c['nb_lvl4'] ?? 0);
                    $pct = ($nb / $maxRelances) * 100;
                ?>
                <div style="display:flex;align-items:center;gap:10px;padding:6px 4px;">
                    <a href="/clients/show?id=<?= (int)$c['id'] ?>" style="flex:1;min-width:0;text-decoration:none;color:inherit;">
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px;gap:8px;">
                            <span style="color:var(--navy);font-weight:600;font-size:.86rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?= e($c['name']) ?>
                            </span>
                            <span style="color:<?= $nbLvl4 > 0 ? '#e0564a' : '#7e9094' ?>;font-weight:700;font-size:.84rem;flex-shrink:0;">
                                <?= $nb ?> relance<?= $nb > 1 ? 's' : '' ?>
                                <?php if ($nbLvl4 > 0): ?>
                                <span style="background:#fce9e7;color:#b8392f;padding:1px 6px;border-radius:10px;font-size:.7rem;margin-left:4px;">🔴 <?= $nbLvl4 ?></span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <?= $progressBar($pct, $nbLvl4 > 0 ? '#e0564a' : '#22808f') ?>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- ÉVOLUTION MENSUELLE -->
    <!-- ============================================================ -->
    <?php if (!empty($stats['monthly'])):
        $maxMonthly = max(array_column($stats['monthly'], 'count'));
        if ($maxMonthly <= 0) $maxMonthly = 1;
    ?>
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:22px;">
        <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">📈 Évolution mensuelle (6 derniers mois)</h3>

        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:8px;height:160px;padding:0 4px;">
            <?php foreach ($stats['monthly'] as $m):
                $h = $m['count'] > 0 ? max(8, ($m['count'] / $maxMonthly) * 130) : 4;
                $isCurrent = end($stats['monthly'])['short'] === $m['short'];
            ?>
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;">
                <div style="font-size:.78rem;color:var(--navy);font-weight:700;<?= $m['count'] === 0 ? 'opacity:.4;' : '' ?>">
                    <?= (int)$m['count'] ?>
                </div>
                <div style="width:100%;max-width:50px;height:<?= round($h, 1) ?>px;background:linear-gradient(180deg,<?= $isCurrent ? '#e0a82e' : '#155059' ?> 0%,<?= $isCurrent ? '#f2c14e' : '#155059' ?> 100%);border-radius:6px 4px 0 0;"></div>
                <div style="font-size:.74rem;color:#9aa9ab;font-weight:500;"><?= e($m['short']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================ -->
    <!-- INSIGHTS / RECOMMANDATIONS -->
    <!-- ============================================================ -->
    <?php
    $insights = [];
    if ($stats['fail_rate'] > 10) {
        $insights[] = ['type' => 'error',
            'msg' => '⚠️ <strong>Taux d\'échec élevé (' . $stats['fail_rate'] . '%)</strong> — Plusieurs emails clients sont invalides. Vérifie les adresses email dans les fiches clients concernées.'];
    }
    if ($stats['conversion_rate'] >= 50) {
        $insights[] = ['type' => 'success',
            'msg' => '🎯 <strong>Excellent taux de conversion (' . $stats['conversion_rate'] . '%)</strong> — Tes relances sont très efficaces, plus de la moitié des clients paient sous 14 jours.'];
    } elseif ($stats['conversion_rate'] > 0 && $stats['conversion_rate'] < 20 && $stats['nb_relancees'] > 5) {
        $insights[] = ['type' => 'warning',
            'msg' => '💡 <strong>Taux de conversion faible (' . $stats['conversion_rate'] . '%)</strong> — Pense à revoir le ton des templates ou ajuster les délais. Un appel téléphonique en complément peut aider.'];
    }
    if ($stats['open_rate'] < 30 && $stats['email_total'] > 10) {
        $insights[] = ['type' => 'warning',
            'msg' => '👁 <strong>Taux d\'ouverture faible (' . $stats['open_rate'] . '%)</strong> — Le sujet de tes emails pourrait être plus accrocheur. Évite les majuscules excessives qui peuvent déclencher les filtres anti-spam.'];
    }
    if ($stats['by_level']['4'] > 5) {
        $insights[] = ['type' => 'error',
            'msg' => '🚨 <strong>' . (int)$stats['by_level']['4'] . ' relances niveau 4 envoyées</strong> — Ces clients sont à risque de contentieux. Envisage des actions concrètes (mise en demeure recommandée, recouvrement amiable).'];
    }
    if (empty($insights)) {
        $insights[] = ['type' => 'info', 'msg' => 'ℹ️ Pas d\'alerte particulière sur cette période. Tes relances suivent leur cours.'];
    }

    $insightColors = [
        'error'   => ['#fce9e7', '#b8392f'],
        'warning' => ['#fdf3dd', '#c98a1e'],
        'success' => ['#e6f6ef', '#1f9d6b'],
        'info'    => ['#e6f1f9', '#155059'],
    ];
    ?>
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">💡 Recommandations</h3>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <?php foreach ($insights as $ins):
                [$bg, $color] = $insightColors[$ins['type']] ?? $insightColors['info'];
            ?>
            <div style="background:<?= $bg ?>;color:<?= $color ?>;padding:10px 14px;border-radius:6px;font-size:.86rem;line-height:1.5;">
                <?= $ins['msg'] /* HTML safe (généré par nous, pas user input) */ ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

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
</style>
