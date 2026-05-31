<?php
/**
 * Vue : statistiques IA du cabinet.
 * Variables : $stats, $cacheStats, $aiEnabled, $aiModel, $cabinetId
 */
$used = (int)$stats['used_month'];
$quota = (int)$stats['quota_month'];
$unlimited = !empty($stats['unlimited']);
$pct = (float)$stats['pct'];
$remaining = (int)$stats['remaining'];
$totalCalls = (int)$stats['total_calls'];
$nbFailed = (int)$stats['nb_failed'];
$successRate = (float)$stats['success_rate'];
$costMonth = (float)$stats['cost_month_eur'];
$avgConf = (float)$stats['avg_confidence'];
$avgTime = (int)$stats['avg_time_ms'];
$topUsers = $stats['top_users'] ?? [];
$lastExtractions = $stats['last_extractions'] ?? [];
$monthly = $stats['monthly_trend'] ?? [];

$nbCacheEntries = (int)$cacheStats['nb_entries'];
$totalHits = (int)$cacheStats['total_hits'];
// Économies estimées : on prend ~0.025€ par cache hit (coût moyen extraction)
$savedEur = $totalHits * 0.025;

$quotaColor = $unlimited ? '#1f9d6b' : ($pct >= 90 ? '#e0564a' : ($pct >= 80 ? '#c98a1e' : ($pct >= 50 ? '#e0a82e' : '#1f9d6b')));
$flash = getFlash();
?>

<div style="padding:24px;max-width:1300px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <a href="/parametrage" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Paramétrage</a>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:8px 0 4px 0;">📊 Statistiques IA</h1>
            <p style="color:#7e9094;margin:0;font-size:.92rem;">
                Suivi de l'utilisation des extractions IA pour ce cabinet.
            </p>
        </div>
        <a href="/cabinet/ai" style="background:linear-gradient(135deg,#155059,#155059);color:#fff;padding:9px 18px;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;">
            🤖 Faire une extraction
        </a>
    </div>

    <?php if ($flash): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:<?= $flash['type']==='success'?'#e6f6ef':'#fce9e7' ?>;color:<?= $flash['type']==='success'?'#1f9d6b':'#b8392f' ?>;font-size:.88rem;">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Top KPIs -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;">

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid <?= $quotaColor ?>;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📊 Utilisation mois</div>
            <div style="font-size:1.8rem;font-weight:800;color:<?= $quotaColor ?>;margin-top:4px;line-height:1;">
                <?php if ($unlimited): ?>
                <?= $used ?> <span style="font-size:.7rem;color:#9aa9ab;font-weight:500;">/ ∞</span>
                <?php else: ?>
                <?= $used ?> <span style="font-size:.7rem;color:#9aa9ab;font-weight:500;">/ <?= $quota ?></span>
                <?php endif; ?>
            </div>
            <?php if (!$unlimited && $quota > 0): ?>
            <div style="margin-top:6px;height:5px;background:#eaf0f0;border-radius:6px;overflow:hidden;">
                <div style="height:100%;width:<?= min(100, $pct) ?>%;background:<?= $quotaColor ?>;"></div>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:3px;">
                <?= $pct ?>% utilisé · <?= $remaining ?> restantes
            </div>
            <?php else: ?>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:6px;">Plan illimité</div>
            <?php endif; ?>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #e0a82e;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">💰 Coût ce mois</div>
            <div style="font-size:1.8rem;font-weight:800;color:#e0a82e;margin-top:4px;line-height:1;">
                <?= number_format($costMonth, 2, ',', ' ') ?>€
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:6px;">
                <?= $used > 0 ? '~' . number_format(($costMonth / max(1, $used)) * 100, 1, ',', ' ') . ' centimes / extraction' : 'Aucune extraction' ?>
            </div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid <?= $successRate >= 90 ? '#1f9d6b' : ($successRate >= 70 ? '#e0a82e' : '#e0564a') ?>;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">✓ Taux de succès</div>
            <div style="font-size:1.8rem;font-weight:800;color:<?= $successRate >= 90 ? '#1f9d6b' : ($successRate >= 70 ? '#e0a82e' : '#e0564a') ?>;margin-top:4px;line-height:1;">
                <?= $totalCalls > 0 ? $successRate . '%' : '—' ?>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:6px;">
                <?= $totalCalls ?> appels · <?= $nbFailed ?> échec<?= $nbFailed > 1 ? 's' : '' ?>
            </div>
        </div>

        <div style="background:#fff;border-radius:10px;padding:16px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-top:4px solid #22808f;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">🎯 Confiance moyenne</div>
            <div style="font-size:1.8rem;font-weight:800;color:#22808f;margin-top:4px;line-height:1;">
                <?= $avgConf > 0 ? number_format($avgConf, 1, ',', ' ') . '%' : '—' ?>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:6px;">
                Temps moyen : <?= number_format($avgTime, 0, ',', ' ') ?>ms
            </div>
        </div>
    </div>

    <!-- Cache info bar -->
    <?php if ($nbCacheEntries > 0): ?>
    <div style="background:linear-gradient(135deg,#1f9d6b 0%,#1f9d6b 100%);color:#fff;border-radius:10px;padding:14px 18px;margin-bottom:22px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <div style="font-weight:700;font-size:.95rem;">💾 Cache extraction actif</div>
            <div style="font-size:.78rem;opacity:.9;margin-top:2px;">
                <?= $nbCacheEntries ?> fichier<?= $nbCacheEntries > 1 ? 's' : '' ?> en cache · 
                <?= $totalHits ?> réutilisation<?= $totalHits > 1 ? 's' : '' ?> ·
                <strong>~<?= number_format($savedEur, 2, ',', ' ') ?>€ économisés</strong>
            </div>
        </div>
        <span style="background:rgba(255,255,255,.2);padding:4px 12px;border-radius:14px;font-size:.78rem;font-weight:600;">
            🟢 Activé
        </span>
    </div>
    <?php endif; ?>

    <!-- 2 colonnes : Évolution + Top users -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:22px;">

        <!-- Évolution mensuelle -->
        <?php
        $maxCount = !empty($monthly) ? max(array_column($monthly, 'count')) : 0;
        if ($maxCount <= 0) $maxCount = 1;
        ?>
        <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">📈 Évolution mensuelle (6 mois)</h3>

            <?php if (empty($monthly) || array_sum(array_column($monthly, 'count')) === 0): ?>
            <div style="text-align:center;padding:30px 10px;color:#9aa9ab;">
                <div style="font-size:2rem;margin-bottom:6px;">📊</div>
                <p style="margin:0;font-size:.86rem;">Aucune extraction sur 6 mois.</p>
            </div>
            <?php else: ?>
            <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:8px;height:140px;padding:0 4px;">
                <?php foreach ($monthly as $idx => $m):
                    $h = $m['count'] > 0 ? max(8, ($m['count'] / $maxCount) * 110) : 4;
                    $isCurrent = $idx === count($monthly) - 1;
                ?>
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:5px;">
                    <div style="font-size:.78rem;color:var(--navy);font-weight:700;<?= $m['count'] === 0 ? 'opacity:.4;' : '' ?>">
                        <?= (int)$m['count'] ?>
                    </div>
                    <div style="width:100%;max-width:42px;height:<?= round($h, 1) ?>px;background:linear-gradient(180deg,<?= $isCurrent ? '#e0a82e' : '#155059' ?> 0%,<?= $isCurrent ? '#f2c14e' : '#155059' ?> 100%);border-radius:6px 4px 0 0;"></div>
                    <div style="font-size:.72rem;color:#9aa9ab;font-weight:500;"><?= e($m['short']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Top utilisateurs -->
        <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">👥 Top utilisateurs (mois)</h3>

            <?php if (empty($topUsers)): ?>
            <div style="text-align:center;padding:30px 10px;color:#9aa9ab;">
                <div style="font-size:2rem;margin-bottom:6px;">👤</div>
                <p style="margin:0;font-size:.86rem;">Aucune extraction enregistrée ce mois.</p>
            </div>
            <?php else:
                $maxUserCount = (int)$topUsers[0]['nb_extractions'];
                if ($maxUserCount <= 0) $maxUserCount = 1;
                $medals = ['🥇', '🥈', '🥉', '4.', '5.'];
            ?>
            <div style="display:flex;flex-direction:column;gap:9px;">
                <?php foreach ($topUsers as $idx => $u):
                    $nb = (int)$u['nb_extractions'];
                    $conf = (float)$u['avg_conf'];
                    $userPct = ($nb / $maxUserCount) * 100;
                    $confColor = $conf >= 85 ? '#1f9d6b' : ($conf >= 60 ? '#e0a82e' : '#e0564a');
                ?>
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                        <span style="color:var(--navy);font-weight:600;font-size:.86rem;">
                            <?= $medals[$idx] ?? ($idx + 1 . '.') ?>
                            <?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: '—') ?>
                        </span>
                        <span style="color:#155059;font-weight:700;font-size:.84rem;">
                            <?= $nb ?>
                            <?php if ($conf > 0): ?>
                            <span style="color:<?= $confColor ?>;font-size:.72rem;margin-left:4px;">(<?= round($conf) ?>%)</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div style="height:6px;background:#eaf0f0;border-radius:6px;overflow:hidden;">
                        <div style="height:100%;width:<?= $userPct ?>%;background:#155059;border-radius:6px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Dernières extractions -->
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;font-weight:700;">📋 10 dernières extractions</h3>

        <?php if (empty($lastExtractions)): ?>
        <div style="text-align:center;padding:30px 10px;color:#9aa9ab;">
            <p style="margin:0;font-size:.86rem;">Aucune extraction enregistrée.</p>
        </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.84rem;">
                <thead style="background:#f4f7f7;border-bottom:2px solid #dde6e6;">
                    <tr>
                        <th style="padding:9px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Date</th>
                        <th style="padding:9px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Utilisateur</th>
                        <th style="padding:9px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Section</th>
                        <th style="padding:9px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Fichier</th>
                        <th style="padding:9px 10px;text-align:center;font-weight:700;color:#5a6b6e;">Statut</th>
                        <th style="padding:9px 10px;text-align:center;font-weight:700;color:#5a6b6e;">Confiance</th>
                        <th style="padding:9px 10px;text-align:right;font-weight:700;color:#5a6b6e;">Coût</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lastExtractions as $l):
                        $success = (int)$l['success'] === 1;
                        $fromCache = !empty($l['from_cache']);
                        $conf = isset($l['confidence']) ? (int)$l['confidence'] : null;
                        $confColor = $conf === null ? '#9aa9ab' : ($conf >= 85 ? '#1f9d6b' : ($conf >= 60 ? '#e0a82e' : '#e0564a'));
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;<?= !$success ? 'background:#fce9e7;' : '' ?>">
                        <td style="padding:8px 10px;color:#7e9094;white-space:nowrap;">
                            <?= e(date('d/m H:i', strtotime($l['created_at']))) ?>
                        </td>
                        <td style="padding:8px 10px;color:#155059;font-weight:600;">
                            <?= e(trim($l['user_name'] ?? '') ?: '—') ?>
                        </td>
                        <td style="padding:8px 10px;color:#7e9094;"><?= e($l['section'] ?? '—') ?></td>
                        <td style="padding:8px 10px;color:#7e9094;font-size:.78rem;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= e($l['file_name'] ?? '') ?>">
                            <?= e($l['file_name'] ?? '—') ?>
                        </td>
                        <td style="padding:8px 10px;text-align:center;">
                            <?php if ($fromCache): ?>
                                <span style="color:#1f9d6b;font-weight:700;" title="Résultat depuis cache (gratuit)">💾</span>
                            <?php elseif ($success): ?>
                                <span style="color:#1f9d6b;font-weight:700;">✓</span>
                            <?php else: ?>
                                <span style="color:#e0564a;font-weight:700;" title="<?= e($l['error_message'] ?? '') ?>">✗</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:8px 10px;text-align:center;color:<?= $confColor ?>;font-weight:700;">
                            <?= $conf !== null ? $conf . '%' : '—' ?>
                        </td>
                        <td style="padding:8px 10px;text-align:right;color:#e0a82e;">
                            <?php if ($fromCache): ?>
                                <span style="color:#1f9d6b;font-weight:700;">gratuit</span>
                            <?php elseif (isset($l['cost_eur'])): ?>
                                <?= number_format((float)$l['cost_eur'], 4, ',', ' ') ?>€
                            <?php else: ?>
                                —
                            <?php endif; ?>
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
    div[style*="grid-template-columns:1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>
