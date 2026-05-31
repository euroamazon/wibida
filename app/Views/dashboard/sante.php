<?php
/**
 * Dashboard Santé Cabinet — Vue principale.
 * Variables disponibles : $cashflow, $outstanding, $overdue, $pending, $health
 */

// Helper local pour formater MAD
$fmt = function (float $amount): string {
    return number_format($amount, 0, ',', ' ') . ' MAD';
};
$fmtKMad = function (float $amount): string {
    if (abs($amount) >= 1000000) {
        return number_format($amount / 1000000, 2, ',', ' ') . ' M MAD';
    }
    if (abs($amount) >= 10000) {
        return number_format($amount / 1000, 1, ',', ' ') . ' k MAD';
    }
    return number_format($amount, 0, ',', ' ') . ' MAD';
};
?>

<div style="padding:24px;max-width:1400px;margin:0 auto;">

    <!-- ============================================================ -->
    <!-- HERO : Score global de santé -->
    <!-- ============================================================ -->
    <div style="background:linear-gradient(135deg,#155059 0%,#155059 100%);border-radius:14px;padding:28px 32px;color:#fff;margin-bottom:22px;box-shadow:0 4px 20px rgba(21,80,89,.18);">
        <div style="display:grid;grid-template-columns:auto 1fr;gap:32px;align-items:center;">

            <!-- Score circulaire -->
            <div style="position:relative;width:140px;height:140px;flex-shrink:0;">
                <svg viewBox="0 0 120 120" style="width:140px;height:140px;transform:rotate(-90deg);">
                    <circle cx="60" cy="60" r="52" fill="none" stroke="rgba(255,255,255,.15)" stroke-width="10"/>
                    <circle cx="60" cy="60" r="52" fill="none" stroke="<?= e($health['color']) ?>" stroke-width="10"
                            stroke-linecap="round"
                            stroke-dasharray="<?= round(326.7 * ($health['score'] / 100), 1) ?> 326.7"/>
                </svg>
                <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;">
                    <div style="font-size:2.4rem;font-weight:800;line-height:1;"><?= (int)$health['score'] ?></div>
                    <div style="font-size:.72rem;color:rgba(255,255,255,.7);letter-spacing:1.5px;margin-top:2px;">/ 100</div>
                </div>
            </div>

            <!-- Titre + alertes -->
            <div>
                <h1 style="margin:0 0 4px;font-size:1.75rem;color:#fff;font-weight:700;">
                    🩺 Santé du cabinet
                </h1>
                <p style="margin:0 0 14px;color:rgba(255,255,255,.8);font-size:.92rem;">
                    Vue stratégique pour le pilotage du cabinet
                </p>

                <div style="display:inline-flex;align-items:center;gap:10px;background:rgba(255,255,255,.1);padding:6px 14px;border-radius:18px;border:1px solid rgba(255,255,255,.2);">
                    <span style="font-size:1rem;"><?= e($health['label']) ?></span>
                </div>

                <?php if (!empty($health['alerts'])): ?>
                <div style="margin-top:14px;display:flex;flex-direction:column;gap:6px;">
                    <?php foreach ($health['alerts'] as $alert): ?>
                    <div style="background:rgba(220,38,38,.15);border-left:3px solid #fce9e7;padding:7px 12px;border-radius:6px;font-size:.84rem;color:#fce9e7;">
                        ⚠️ <?= e($alert) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div style="margin-top:14px;background:rgba(34,197,94,.15);border-left:3px solid #8fe0bb;padding:7px 12px;border-radius:6px;font-size:.84rem;color:#e6f6ef;display:inline-block;">
                    ✓ Aucune alerte critique pour le moment
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 4 CARDS KPIs CRITIQUES — Grille 2x2 / responsive -->
    <!-- ============================================================ -->
    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:18px;margin-bottom:22px;">

        <!-- ============ KPI 1 — TRÉSORERIE ============ -->
        <a href="/facturation/paiements" style="text-decoration:none;color:inherit;">
        <div style="background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.06);border-top:4px solid #1f9d6b;transition:transform .15s,box-shadow .15s;height:100%;box-sizing:border-box;"
             onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(0,0,0,.1)';"
             onmouseout="this.style.transform='';this.style.boxShadow='0 2px 8px rgba(0,0,0,.06)';">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;">
                <div>
                    <div style="font-size:.78rem;color:#666;text-transform:uppercase;letter-spacing:1.2px;font-weight:600;margin-bottom:4px;">
                        💸 Trésorerie
                    </div>
                    <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                        Encaissé en <?= e($cashflow['month_label']) ?>
                    </h3>
                </div>
                <?php if ($cashflow['variation_pct'] !== 0):
                    $isUp = $cashflow['variation_pct'] > 0;
                    $varColor = $isUp ? '#1f9d6b' : '#e0564a';
                    $varBg = $isUp ? '#e6f6ef' : '#fce9e7';
                    $arrow = $isUp ? '↑' : '↓';
                ?>
                <span style="background:<?= $varBg ?>;color:<?= $varColor ?>;padding:5px 11px;border-radius:14px;font-size:.78rem;font-weight:700;flex-shrink:0;">
                    <?= $arrow ?> <?= abs($cashflow['variation_pct']) ?>%
                </span>
                <?php endif; ?>
            </div>

            <div style="font-size:2rem;font-weight:800;color:#1f9d6b;line-height:1;margin-bottom:8px;">
                <?= e($fmtKMad($cashflow['encaisse_mtd'])) ?>
            </div>

            <?php
            // Mini sparkline 6 mois (Lot 2)
            if (!empty($cashflowTrend) && count($cashflowTrend) > 1):
                $maxAmount = max(array_column($cashflowTrend, 'amount')) ?: 1;
                $points = [];
                $width = 180; $height = 32;
                $stepX = $width / (count($cashflowTrend) - 1);
                foreach ($cashflowTrend as $idx => $pt) {
                    $x = round($idx * $stepX, 1);
                    $y = round($height - ($pt['amount'] / $maxAmount) * ($height - 4) - 2, 1);
                    $points[] = "$x,$y";
                }
                $polylinePoints = implode(' ', $points);
                // Pour le polygon area = ferme le tracé
                $areaPoints = $polylinePoints . ' ' . $width . ',' . $height . ' 0,' . $height;
            ?>
            <div style="margin:8px 0 0 0;display:flex;align-items:center;gap:8px;">
                <svg viewBox="0 0 <?= $width ?> <?= $height ?>" style="width:100%;height:32px;flex:1;" preserveAspectRatio="none">
                    <polygon points="<?= e($areaPoints) ?>" fill="#1f9d6b" fill-opacity="0.12" />
                    <polyline points="<?= e($polylinePoints) ?>" fill="none" stroke="#1f9d6b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    <?php
                    // Cercle sur le dernier point
                    $lastPt = explode(',', end($points));
                    ?>
                    <circle cx="<?= e($lastPt[0]) ?>" cy="<?= e($lastPt[1]) ?>" r="2.5" fill="#1f9d6b" />
                </svg>
                <span style="font-size:.7rem;color:#9aa9ab;flex-shrink:0;font-weight:500;">6 mois</span>
            </div>
            <?php endif; ?>

            <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#7e9094;padding-top:12px;border-top:1px solid #eaf0f0;margin-top:12px;">
                <span>Facturé : <strong style="color:var(--navy);"><?= e($fmtKMad($cashflow['facture_mtd'])) ?></strong></span>
                <span><?= e($cashflow['prev_label']) ?> : <strong style="color:var(--navy);"><?= e($fmtKMad($cashflow['encaisse_prev'])) ?></strong></span>
            </div>
        </div>
        </a>

        <!-- ============ KPI 2 — ENCOURS IMPAYÉS ============ -->
        <a href="/facturation/factures?status=impayee" style="text-decoration:none;color:inherit;">
        <div style="background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.06);border-top:4px solid <?= $outstanding['dso_days'] > 30 ? '#e0564a' : ($outstanding['dso_days'] > 0 ? '#c98a1e' : '#1f9d6b') ?>;transition:transform .15s,box-shadow .15s;height:100%;box-sizing:border-box;"
             onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(0,0,0,.1)';"
             onmouseout="this.style.transform='';this.style.boxShadow='0 2px 8px rgba(0,0,0,.06)';">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;">
                <div>
                    <div style="font-size:.78rem;color:#666;text-transform:uppercase;letter-spacing:1.2px;font-weight:600;margin-bottom:4px;">
                        🧾 Encours impayés
                    </div>
                    <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                        Total à recouvrer
                    </h3>
                </div>
                <span style="background:#fdf3dd;color:#c98a1e;padding:5px 11px;border-radius:14px;font-size:.78rem;font-weight:700;flex-shrink:0;">
                    <?= (int)$outstanding['count'] ?> facture<?= $outstanding['count'] > 1 ? 's' : '' ?>
                </span>
            </div>

            <div style="font-size:2rem;font-weight:800;color:#155059;line-height:1;margin-bottom:8px;">
                <?= e($fmtKMad($outstanding['total_amount'])) ?>
            </div>

            <div style="font-size:.82rem;color:#7e9094;margin-bottom:12px;">
                DSO : <strong style="color:<?= $outstanding['dso_days'] > 30 ? '#e0564a' : '#1f9d6b' ?>;"><?= (int)$outstanding['dso_days'] ?> jour<?= $outstanding['dso_days'] > 1 ? 's' : '' ?></strong> de retard moyen
            </div>

            <!-- Mini breakdown bars -->
            <?php if (!empty($outstanding['breakdown'])):
                $totalNb = array_sum(array_column($outstanding['breakdown'], 'nb'));
            ?>
            <div style="display:flex;height:8px;border-radius:6px;overflow:hidden;background:#eaf0f0;margin-top:8px;">
                <?php foreach ($outstanding['breakdown'] as $key => $b):
                    if ($b['nb'] === 0 || $totalNb === 0) continue;
                    $pct = ($b['nb'] / $totalNb) * 100;
                ?>
                <div style="background:<?= e($b['color']) ?>;width:<?= round($pct, 1) ?>%;" title="<?= e($b['label']) ?> : <?= $b['nb'] ?>"></div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:.7rem;color:#9aa9ab;margin-top:6px;">
                <span>Non échues</span>
                <span>&gt; 90 jours</span>
            </div>
            <?php endif; ?>
        </div>
        </a>

        <!-- ============ KPI 3 — PÉRIODES EN RETARD ============ -->
        <a href="/production" style="text-decoration:none;color:inherit;">
        <div style="background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.06);border-top:4px solid <?= $overdue['overdue_count'] > 0 ? '#e0564a' : ($overdue['soon_count'] > 0 ? '#c98a1e' : '#1f9d6b') ?>;transition:transform .15s,box-shadow .15s;height:100%;box-sizing:border-box;"
             onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(0,0,0,.1)';"
             onmouseout="this.style.transform='';this.style.boxShadow='0 2px 8px rgba(0,0,0,.06)';">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;">
                <div>
                    <div style="font-size:.78rem;color:#666;text-transform:uppercase;letter-spacing:1.2px;font-weight:600;margin-bottom:4px;">
                        ⏰ Échéances production
                    </div>
                    <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                        Périodes en retard
                    </h3>
                </div>
                <?php if ($overdue['overdue_count'] > 0): ?>
                <span style="background:#fce9e7;color:#b8392f;padding:5px 11px;border-radius:14px;font-size:.78rem;font-weight:700;flex-shrink:0;">
                    🚨 Risque CGI
                </span>
                <?php endif; ?>
            </div>

            <div style="display:flex;gap:24px;margin-bottom:8px;">
                <div>
                    <div style="font-size:2rem;font-weight:800;color:<?= $overdue['overdue_count'] > 0 ? '#e0564a' : '#1f9d6b' ?>;line-height:1;">
                        <?= (int)$overdue['overdue_count'] ?>
                    </div>
                    <div style="font-size:.74rem;color:#9aa9ab;text-transform:uppercase;letter-spacing:1px;margin-top:4px;">en retard</div>
                </div>
                <div>
                    <div style="font-size:2rem;font-weight:800;color:#c98a1e;line-height:1;">
                        <?= (int)$overdue['soon_count'] ?>
                    </div>
                    <div style="font-size:.74rem;color:#9aa9ab;text-transform:uppercase;letter-spacing:1px;margin-top:4px;">≤ 7 jours</div>
                </div>
            </div>

            <?php if (!empty($overdue['overdue_top5'])): ?>
            <div style="margin-top:12px;padding-top:12px;border-top:1px solid #eaf0f0;font-size:.78rem;color:#7e9094;">
                <div style="font-weight:600;color:#b8392f;margin-bottom:4px;">⚠️ Plus en retard :</div>
                <?php foreach (array_slice($overdue['overdue_top5'], 0, 2) as $p): ?>
                <div style="display:flex;justify-content:space-between;padding:2px 0;">
                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:65%;"><?= e($p['label']) ?> · <?= e($p['client_name']) ?></span>
                    <strong style="color:#e0564a;flex-shrink:0;"><?= (int)$p['days_late'] ?> j</strong>
                </div>
                <?php endforeach; ?>
            </div>
            <?php elseif ($overdue['soon_count'] === 0): ?>
            <div style="margin-top:12px;padding-top:12px;border-top:1px solid #eaf0f0;font-size:.82rem;color:#1f9d6b;">
                ✓ Toutes les échéances sont sous contrôle
            </div>
            <?php endif; ?>
        </div>
        </a>

        <!-- ============ KPI 4 — SAISIES EN ATTENTE ============ -->
        <a href="/saisies-clients" style="text-decoration:none;color:inherit;">
        <div style="background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.06);border-top:4px solid <?= $pending['count'] > 10 ? '#c98a1e' : '#22808f' ?>;transition:transform .15s,box-shadow .15s;height:100%;box-sizing:border-box;"
             onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(0,0,0,.1)';"
             onmouseout="this.style.transform='';this.style.boxShadow='0 2px 8px rgba(0,0,0,.06)';">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;">
                <div>
                    <div style="font-size:.78rem;color:#666;text-transform:uppercase;letter-spacing:1.2px;font-weight:600;margin-bottom:4px;">
                        📥 Saisies clients
                    </div>
                    <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                        En attente de validation
                    </h3>
                </div>
                <?php if ($pending['oldest_days'] > 7): ?>
                <span style="background:#fdf3dd;color:#c98a1e;padding:5px 11px;border-radius:14px;font-size:.78rem;font-weight:700;flex-shrink:0;">
                    📌 +<?= (int)$pending['oldest_days'] ?> jours
                </span>
                <?php endif; ?>
            </div>

            <div style="font-size:2rem;font-weight:800;color:#22808f;line-height:1;margin-bottom:8px;">
                <?= (int)$pending['count'] ?>
            </div>

            <div style="font-size:.82rem;color:#7e9094;margin-bottom:12px;">
                <?= $pending['count'] > 0 ? 'Saisies envoyées par les clients à valider' : 'Aucune saisie en attente' ?>
            </div>

            <?php if (!empty($pending['top_dossiers'])): ?>
            <div style="margin-top:12px;padding-top:12px;border-top:1px solid #eaf0f0;font-size:.78rem;color:#7e9094;">
                <div style="font-weight:600;color:#22808f;margin-bottom:4px;">📋 Plus anciennes :</div>
                <?php foreach (array_slice($pending['top_dossiers'], 0, 2) as $d): ?>
                <div style="display:flex;justify-content:space-between;padding:2px 0;">
                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:70%;"><?= e($d['ref']) ?> · <?= e($d['client_name']) ?></span>
                    <strong style="color:<?= ((int)$d['oldest_days']) > 7 ? '#e0564a' : '#7e9094' ?>;flex-shrink:0;"><?= (int)$d['oldest_days'] ?> j</strong>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        </a>

    </div>

    <!-- ============================================================ -->
    <!-- LOT 3 IA — Widget compact IA (si IA active) -->
    <!-- ============================================================ -->
    <?php
    $aiWidgetData = null;
    try {
        if (class_exists('AiExtractor') && AiExtractor::isEnabled() && class_exists('AiQuotaManager')) {
            $aiCabId = currentCabinetId();
            if ($aiCabId) {
                $aiCheck = AiQuotaManager::checkAndReserve($aiCabId, Auth::id());
                $aiUsed = (int)($aiCheck['used'] ?? 0);
                $aiQuota = (int)($aiCheck['quota'] ?? 0);
                $aiUnlimited = !empty($aiCheck['unlimited']);
                $aiPct = $aiUnlimited ? 0 : ($aiCheck['pct_used'] ?? 0);
                $aiWidgetData = [
                    'used' => $aiUsed,
                    'quota' => $aiQuota,
                    'unlimited' => $aiUnlimited,
                    'pct' => $aiPct,
                    'remaining' => (int)($aiCheck['remaining'] ?? 0),
                ];
            }
        }
    } catch (Throwable $e) {
        $aiWidgetData = null;
    }

    if ($aiWidgetData):
        $aiColor = $aiWidgetData['unlimited'] ? '#1f9d6b' : ($aiWidgetData['pct'] >= 90 ? '#e0564a' : ($aiWidgetData['pct'] >= 80 ? '#c98a1e' : ($aiWidgetData['pct'] >= 50 ? '#e0a82e' : '#1f9d6b')));
    ?>
    <a href="/cabinet/ai" style="text-decoration:none;color:inherit;display:block;margin-bottom:18px;">
    <div style="background:linear-gradient(135deg,#155059 0%,#155059 100%);color:#fff;border-radius:14px;padding:14px 20px;box-shadow:0 2px 8px rgba(0,0,0,.06);transition:transform .15s,box-shadow .15s;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;"
         onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(0,0,0,.15)';"
         onmouseout="this.style.transform='';this.style.boxShadow='0 2px 8px rgba(0,0,0,.06)';">
        <div style="display:flex;align-items:center;gap:14px;">
            <div style="font-size:2rem;line-height:1;">🤖</div>
            <div>
                <div style="font-size:.95rem;font-weight:700;line-height:1.2;">Assistant IA</div>
                <div style="font-size:.78rem;opacity:.85;margin-top:2px;">Extraction automatique de factures et pièces</div>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
            <div style="text-align:right;">
                <div style="font-size:1.4rem;font-weight:800;line-height:1;color:<?= $aiColor === '#1f9d6b' ? '#8fe0bb' : ($aiColor === '#e0564a' ? '#f0a59d' : ($aiColor === '#c98a1e' ? '#f2c14e' : '#f2c14e')) ?>;">
                    <?php if ($aiWidgetData['unlimited']): ?>
                        <?= (int)$aiWidgetData['used'] ?> <span style="opacity:.6;font-size:.75rem;font-weight:500;">/ ∞</span>
                    <?php else: ?>
                        <?= (int)$aiWidgetData['used'] ?> <span style="opacity:.6;font-size:.75rem;font-weight:500;">/ <?= (int)$aiWidgetData['quota'] ?></span>
                    <?php endif; ?>
                </div>
                <div style="font-size:.7rem;opacity:.7;margin-top:2px;">extractions ce mois</div>
            </div>
            <?php if (!$aiWidgetData['unlimited'] && $aiWidgetData['quota'] > 0): ?>
            <div style="width:80px;height:6px;background:rgba(255,255,255,.2);border-radius:6px;overflow:hidden;">
                <div style="height:100%;width:<?= min(100, $aiWidgetData['pct']) ?>%;background:<?= $aiColor === '#1f9d6b' ? '#8fe0bb' : ($aiColor === '#e0564a' ? '#f0a59d' : ($aiColor === '#c98a1e' ? '#f2c14e' : '#f2c14e')) ?>;"></div>
            </div>
            <?php endif; ?>
            <div style="background:rgba(255,255,255,.15);padding:6px 14px;border-radius:6px;font-size:.78rem;font-weight:600;">
                Utiliser →
            </div>
        </div>
    </div>
    </a>
    <?php endif; ?>

    <!-- ============================================================ -->
    <!-- KPIs SECONDAIRES — Charge équipe + Top clients (Lot 2) -->
    <!-- ============================================================ -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:22px;">

        <!-- ============ KPI 5 — CHARGE ÉQUIPE ============ -->
        <a href="/affectation" style="text-decoration:none;color:inherit;">
        <div style="background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.06);border-top:4px solid <?= $teamWorkload['overloaded_count'] > 0 ? '#c98a1e' : '#22808f' ?>;transition:transform .15s,box-shadow .15s;height:100%;box-sizing:border-box;"
             onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(0,0,0,.1)';"
             onmouseout="this.style.transform='';this.style.boxShadow='0 2px 8px rgba(0,0,0,.06)';">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;">
                <div>
                    <div style="font-size:.78rem;color:#666;text-transform:uppercase;letter-spacing:1.2px;font-weight:600;margin-bottom:4px;">
                        👥 Charge équipe
                    </div>
                    <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                        Collaborateurs actifs
                    </h3>
                </div>
                <?php if ($teamWorkload['overloaded_count'] > 0): ?>
                <span style="background:#fdf3dd;color:#c98a1e;padding:5px 11px;border-radius:14px;font-size:.78rem;font-weight:700;flex-shrink:0;">
                    ⚠️ <?= (int)$teamWorkload['overloaded_count'] ?> surchargé<?= $teamWorkload['overloaded_count'] > 1 ? 's' : '' ?>
                </span>
                <?php endif; ?>
            </div>

            <?php if (empty($teamWorkload['members'])): ?>
            <div style="text-align:center;padding:28px 12px;color:#9aa9ab;">
                <div style="font-size:2.2rem;margin-bottom:6px;">👻</div>
                <p style="margin:0;font-size:.85rem;">Aucune charge active dans l'équipe.</p>
            </div>
            <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:8px;">
                <?php foreach (array_slice($teamWorkload['members'], 0, 5) as $m):
                    $levelColors = [
                        'low'    => ['#e6f6ef', '#1f9d6b', 'Léger'],
                        'medium' => ['#fdf3dd', '#c98a1e', 'Modéré'],
                        'high'   => ['#fce9e7', '#e0564a', 'Lourd'],
                    ];
                    [$bg, $color, $label] = $levelColors[$m['level']] ?? $levelColors['low'];
                    // % de la jauge basée sur 20 max
                    $loadPct = min(100, ($m['total_load'] / 20) * 100);
                ?>
                <div style="display:flex;align-items:center;gap:12px;padding:8px 10px;border-radius:6px;background:#f4f7f7;">
                    <div style="flex:1;min-width:0;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;">
                            <span style="color:var(--navy);font-weight:600;font-size:.86rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?= e($m['name']) ?>
                            </span>
                            <span style="background:<?= $bg ?>;color:<?= $color ?>;padding:2px 8px;border-radius:10px;font-size:.7rem;font-weight:700;flex-shrink:0;margin-left:8px;">
                                <?= e($label) ?>
                            </span>
                        </div>
                        <div style="height:6px;background:#dde6e6;border-radius:6px;overflow:hidden;">
                            <div style="height:100%;width:<?= round($loadPct, 1) ?>%;background:<?= $color ?>;border-radius:6px;"></div>
                        </div>
                        <div style="display:flex;gap:14px;margin-top:4px;font-size:.72rem;color:#7e9094;">
                            <span>⚙️ <?= (int)$m['open_sessions'] ?> production<?= $m['open_sessions'] > 1 ? 's' : '' ?></span>
                            <span>📋 <?= (int)$m['open_taches'] ?> tâche<?= $m['open_taches'] > 1 ? 's' : '' ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        </a>

        <!-- ============ KPI 6 — TOP 5 CLIENTS ============ -->
        <a href="/clients" style="text-decoration:none;color:inherit;">
        <div style="background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.06);border-top:4px solid #e0a82e;transition:transform .15s,box-shadow .15s;height:100%;box-sizing:border-box;"
             onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(0,0,0,.1)';"
             onmouseout="this.style.transform='';this.style.boxShadow='0 2px 8px rgba(0,0,0,.06)';">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;">
                <div>
                    <div style="font-size:.78rem;color:#666;text-transform:uppercase;letter-spacing:1.2px;font-weight:600;margin-bottom:4px;">
                        🏆 Top 5 clients
                    </div>
                    <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                        Plus gros CA (12 derniers mois)
                    </h3>
                </div>
            </div>

            <?php if (empty($topClients)): ?>
            <div style="text-align:center;padding:28px 12px;color:#9aa9ab;">
                <div style="font-size:2.2rem;margin-bottom:6px;">📊</div>
                <p style="margin:0;font-size:.85rem;">Aucune facture sur les 12 derniers mois.</p>
            </div>
            <?php else:
                $topMax = !empty($topClients) ? (float)$topClients[0]['ca_12m'] : 1;
                if ($topMax <= 0) $topMax = 1;
            ?>
            <div style="display:flex;flex-direction:column;gap:9px;">
                <?php foreach ($topClients as $idx => $c):
                    $rank = $idx + 1;
                    $rankColors = ['#f2c14e', '#9aa9ab', '#c98a1e', '#7e9094', '#7e9094']; // or, argent, bronze, gris
                    $rankColor = $rankColors[$idx] ?? '#7e9094';
                    $rankIcons = ['🥇', '🥈', '🥉', '4️⃣', '5️⃣'];
                    $rankIcon = $rankIcons[$idx] ?? ($rank . '.');
                    $caPct = ((float)$c['ca_12m'] / $topMax) * 100;
                ?>
                <div style="display:flex;align-items:center;gap:10px;padding:6px 4px;">
                    <span style="font-size:1.05rem;flex-shrink:0;width:24px;text-align:center;"><?= $rankIcon ?></span>
                    <div style="flex:1;min-width:0;">
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px;gap:8px;">
                            <span style="color:var(--navy);font-weight:600;font-size:.88rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?= e($c['name']) ?>
                            </span>
                            <span style="color:#e0a82e;font-weight:700;font-size:.86rem;flex-shrink:0;">
                                <?= e($fmtKMad((float)$c['ca_12m'])) ?>
                            </span>
                        </div>
                        <div style="height:4px;background:#eaf0f0;border-radius:6px;overflow:hidden;">
                            <div style="height:100%;width:<?= round($caPct, 1) ?>%;background:linear-gradient(90deg,#e0a82e,#f2c14e);border-radius:6px;"></div>
                        </div>
                        <div style="font-size:.7rem;color:#9aa9ab;margin-top:3px;">
                            <?= (int)$c['nb_factures'] ?> facture<?= $c['nb_factures'] > 1 ? 's' : '' ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        </a>

    </div>

    <!-- Barre de status cache + bouton refresh (Lot 3) -->
    <?php
    $age = (int)($cacheInfo['age_seconds'] ?? 0);
    $cached = !empty($cacheInfo['cached']);
    $computeMs = (int)($cacheInfo['compute_time_ms'] ?? 0);
    $ttlRemaining = max(0, CabinetHealth::CACHE_TTL - $age);

    if ($cached) {
        $ageLabel = $age < 60 ? 'il y a ' . $age . 's' : 'il y a ' . (int)floor($age / 60) . ' min';
        $statusIcon = '⚡';
        $statusText = 'Données en cache · mise à jour ' . $ageLabel;
        $bgColor = '#e6f1f9';
        $textColor = '#155059';
        $borderColor = '#cfe6f5';
    } else {
        $statusIcon = '✨';
        $statusText = 'Données fraîches · calculées en ' . $computeMs . 'ms';
        $bgColor = '#e6f6ef';
        $textColor = '#1f9d6b';
        $borderColor = '#e6f6ef';
    }
    ?>
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;background:<?= $bgColor ?>;border:1px solid <?= $borderColor ?>;border-radius:10px;padding:12px 18px;margin-top:18px;">
        <div style="display:flex;align-items:center;gap:10px;font-size:.85rem;color:<?= $textColor ?>;">
            <span style="font-size:1.1rem;"><?= $statusIcon ?></span>
            <span><strong><?= e($statusText) ?></strong></span>
            <?php if ($cached && $ttlRemaining > 0): ?>
            <span style="color:#9aa9ab;font-size:.78rem;">· auto-refresh dans <?= (int)floor($ttlRemaining / 60) ?>min<?= ($ttlRemaining % 60) ?>s</span>
            <?php endif; ?>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <a href="/dashboard-sante?refresh=1"
               style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;background:#fff;border:1px solid <?= $borderColor ?>;color:<?= $textColor ?>;text-decoration:none;border-radius:6px;font-size:.82rem;font-weight:600;">
                🔄 Rafraîchir maintenant
            </a>
        </div>
    </div>

    <!-- Auto-refresh JS optionnel : recharge silencieusement quand le cache expire -->
    <?php if ($cached && $ttlRemaining > 0 && $ttlRemaining < 300): ?>
    <script>
    (function () {
        // Rafraîchit automatiquement la page quand le cache expire (max 5 min)
        const ttlRemaining = <?= (int)$ttlRemaining ?>;
        if (ttlRemaining > 0 && ttlRemaining <= 300) {
            // Délai en ms + 2s de marge pour que le calcul soit terminé côté serveur
            setTimeout(function () {
                // Refresh seulement si l'onglet est actif (économie de ressources)
                if (!document.hidden) {
                    window.location.href = '/dashboard-sante';
                }
            }, (ttlRemaining + 2) * 1000);
        }
    })();
    </script>
    <?php endif; ?>

</div>

<style>
@media (max-width: 900px) {
    div[style*="grid-template-columns:repeat(2,1fr)"],
    div[style*="grid-template-columns:1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
    div[style*="grid-template-columns:auto 1fr"] {
        grid-template-columns: 1fr !important;
        text-align: center;
    }
}
</style>
