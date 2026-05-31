<?php
/**
 * Vue partial : section Rentabilité dans la fiche client.
 * Variables disponibles : $client, $rentabilite (array)
 *
 * Champs $rentabilite :
 *   - stats         : retour de ClientProfitability::compute()
 *   - trend         : retour de getMonthlyTrend()
 *   - top_collabs   : top 3 collaborateurs sur ce client
 *   - avg_cabinet_margin_pct : marge moyenne du cabinet (pour comparaison)
 *   - months        : période en mois
 *   - source        : 'facturation' ou 'paiements'
 *   - has_data      : bool (au moins du temps OU des revenus)
 */
$stats = $rentabilite['stats'];
$trend = $rentabilite['trend'] ?? [];
$topCollabs = $rentabilite['top_collabs'] ?? [];
$avgCabinetMarginPct = (float)$rentabilite['avg_cabinet_margin_pct'];
$months = (int)$rentabilite['months'];
$source = (string)$rentabilite['source'];
$hasData = (bool)$rentabilite['has_data'];

$totalRevenue = (float)$stats['total_revenue'];
$totalCost = (float)$stats['total_cost'];
$margin = (float)$stats['margin'];
$marginPct = (float)$stats['margin_pct'];
$totalHours = (float)$stats['total_hours'];
$billableHours = (float)$stats['billable_hours'];
$nonBillableHours = (float)$stats['non_billable_hours'];
$billablePct = (float)$stats['billable_pct'];
$avgHourlyCost = (float)$stats['avg_hourly_cost'];
$nbInvoices = (int)$stats['nb_invoices'];
$nbCollaborators = (int)$stats['nb_collaborators'];
$suggestedHourly = $stats['suggested_hourly'];
$hasMissingRates = !empty($stats['has_missing_rates']);

// Couleur selon marge %
$marginColor = $marginPct >= 30 ? '#1f9d6b' : ($marginPct >= 10 ? '#e0a82e' : ($marginPct >= 0 ? '#c98a1e' : '#e0564a'));

// Comparaison vs cabinet
$diffVsCabinet = $marginPct - $avgCabinetMarginPct;
$compIcon = $diffVsCabinet > 5 ? '🚀' : ($diffVsCabinet > 0 ? '✅' : ($diffVsCabinet > -5 ? '➖' : '⚠️'));
$compColor = $diffVsCabinet >= 0 ? '#1f9d6b' : '#e0564a';

$periodLabels = [3=>'3 mois', 6=>'6 mois', 12=>'12 mois', 24=>'2 ans', 36=>'3 ans'];
$sourceLabels = ['facturation'=>'📤 Facturation','paiements'=>'💵 Paiements'];

// Recommandation tarifaire automatique
$reco = null;
$recoType = null;
if (!$hasData) {
    $recoType = 'no_data';
} elseif ($marginPct < 0) {
    $recoType = 'critique';
    $reco = "🚨 Ce client est <strong>déficitaire</strong>. Vous perdez " . number_format(abs($margin), 0, ',', ' ') . " MAD sur cette période. ";
    if ($suggestedHourly && $totalHours > 0) {
        $impliedHourly = $totalHours > 0 ? round($totalRevenue / $totalHours, 0) : 0;
        $reco .= "Tarif horaire actuel : <strong>" . number_format($impliedHourly, 0, ',', ' ') . " MAD/h</strong>. ";
        $reco .= "Tarif suggéré pour 25% de marge : <strong>" . number_format($suggestedHourly, 0, ',', ' ') . " MAD/h</strong>.";
    }
} elseif ($marginPct < 10) {
    $recoType = 'faible';
    $reco = "⚠️ Marge <strong>très faible</strong> (" . number_format($marginPct, 1, ',', ' ') . "%). ";
    if ($suggestedHourly && $totalHours > 0) {
        $impliedHourly = round($totalRevenue / $totalHours, 0);
        $reco .= "Tarif suggéré : <strong>" . number_format($suggestedHourly, 0, ',', ' ') . " MAD/h</strong> (vs " . number_format($impliedHourly, 0, ',', ' ') . " actuel) pour atteindre 25%.";
    }
} elseif ($marginPct < 25) {
    $recoType = 'moyenne';
    $reco = "🟡 Marge correcte mais perfectible (" . number_format($marginPct, 1, ',', ' ') . "%). Cible recommandée : 25-40%.";
} elseif ($marginPct < 50) {
    $recoType = 'bonne';
    $reco = "✅ <strong>Bonne rentabilité</strong> (" . number_format($marginPct, 1, ',', ' ') . "%). Continuez ainsi.";
} else {
    $recoType = 'excellente';
    $reco = "🚀 <strong>Excellent client</strong> ! Marge de " . number_format($marginPct, 1, ',', ' ') . "% — bien au-dessus de la moyenne du cabinet.";
}

// Prépa graphique trend
$maxTrendValue = 0;
foreach ($trend as $t) {
    $maxTrendValue = max($maxTrendValue, $t['revenue'], $t['cost']);
}
if ($maxTrendValue <= 0) $maxTrendValue = 1;
?>

<div id="section-rentabilite" style="background:#fff;border-radius:10px;padding:24px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:20px;border-top:4px solid <?= $marginColor ?>;">

    <!-- Header section -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:18px;border-bottom:2px solid var(--gold);padding-bottom:12px;">
        <div>
            <h2 style="font-size:1.2rem;color:var(--navy);margin:0;display:flex;align-items:center;gap:8px;">
                💰 Rentabilité
                <span style="background:<?= $marginColor ?>20;color:<?= $marginColor ?>;padding:2px 10px;border-radius:10px;font-size:.78rem;font-weight:700;">
                    <?= $marginPct >= 0 ? '+' : '' ?><?= number_format($marginPct, 1, ',', ' ') ?>%
                </span>
            </h2>
            <p style="margin:4px 0 0;color:#7e9094;font-size:.86rem;">
                Sur les <?= e($periodLabels[$months] ?? $months . ' mois') ?>
                · Source : <?= e($sourceLabels[$source] ?? 'Facturation') ?>
            </p>
        </div>

        <!-- Filtres -->
        <form method="GET" action="/clients/show" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="hidden" name="id" value="<?= (int)$client['id'] ?>">
            <select name="rent_months" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.82rem;background:#fff;">
                <?php foreach ($periodLabels as $val => $label): ?>
                <option value="<?= $val ?>" <?= $months === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="rent_source" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.82rem;background:#fff;">
                <?php foreach ($sourceLabels as $val => $label): ?>
                <option value="<?= $val ?>" <?= $source === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if (!$hasData): ?>
    <!-- Empty state -->
    <div style="text-align:center;padding:40px 20px;color:#9aa9ab;">
        <div style="font-size:2.5rem;margin-bottom:10px;">📊</div>
        <h3 style="margin:0 0 6px;color:var(--navy);font-size:1rem;">Aucune donnée de rentabilité</h3>
        <p style="margin:0;font-size:.86rem;">
            Pas de temps saisis ni de revenus pour ce client sur la période sélectionnée.<br>
            <?php if ($months < 36): ?>Essayez d'élargir la période.<?php endif; ?>
        </p>
    </div>

    <?php else: ?>

    <?php if ($hasMissingRates): ?>
    <div style="background:#fdf3dd;border:1px solid #f2c14e;border-radius:10px;padding:10px 14px;margin-bottom:16px;color:#c98a1e;font-size:.84rem;">
        ⚠️ Certains collaborateurs sur ce client n'ont pas de taux horaire défini. Le coût affiché est sous-estimé.
        <a href="/parametrage/taux-horaires" style="color:#c98a1e;font-weight:700;">Configurer →</a>
    </div>
    <?php endif; ?>

    <!-- 4 KPIs -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px;">
        <div style="background:#f4f7f7;border-radius:10px;padding:12px 14px;border-left:3px solid #22808f;">
            <div style="font-size:.7rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">💰 Revenus</div>
            <div style="font-size:1.4rem;font-weight:800;color:#22808f;margin-top:3px;line-height:1;">
                <?= number_format($totalRevenue, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:4px;">MAD · <?= $nbInvoices ?> facture<?= $nbInvoices > 1 ? 's' : '' ?></div>
        </div>
        <div style="background:#f4f7f7;border-radius:10px;padding:12px 14px;border-left:3px solid #e0a82e;">
            <div style="font-size:.7rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">💸 Coûts</div>
            <div style="font-size:1.4rem;font-weight:800;color:#e0a82e;margin-top:3px;line-height:1;">
                <?= number_format($totalCost, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:4px;">MAD · <?= number_format($totalHours, 1, ',', ' ') ?>h × <?= number_format($avgHourlyCost, 0, ',', ' ') ?>/h</div>
        </div>
        <div style="background:#f4f7f7;border-radius:10px;padding:12px 14px;border-left:3px solid <?= $marginColor ?>;">
            <div style="font-size:.7rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📈 Marge</div>
            <div style="font-size:1.4rem;font-weight:800;color:<?= $marginColor ?>;margin-top:3px;line-height:1;">
                <?= number_format($margin, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:4px;">MAD · brute</div>
        </div>
        <div style="background:#f4f7f7;border-radius:10px;padding:12px 14px;border-left:3px solid <?= $compColor ?>;">
            <div style="font-size:.7rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;"><?= $compIcon ?> vs Cabinet</div>
            <div style="font-size:1.4rem;font-weight:800;color:<?= $compColor ?>;margin-top:3px;line-height:1;">
                <?= $diffVsCabinet >= 0 ? '+' : '' ?><?= number_format($diffVsCabinet, 1, ',', ' ') ?>%
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:4px;">vs moy <?= number_format($avgCabinetMarginPct, 1, ',', ' ') ?>%</div>
        </div>
    </div>

    <!-- Recommandation -->
    <?php if ($reco): ?>
    <?php
    $recoBg = $recoType === 'critique' ? '#fce9e7' : ($recoType === 'faible' ? '#fdf3dd' : ($recoType === 'moyenne' ? '#fdf3dd' : ($recoType === 'excellente' ? '#e6f1f9' : '#e6f6ef')));
    $recoColor = $recoType === 'critique' ? '#b8392f' : ($recoType === 'faible' ? '#c98a1e' : ($recoType === 'moyenne' ? '#c98a1e' : ($recoType === 'excellente' ? '#155059' : '#1f9d6b')));
    ?>
    <div style="background:<?= $recoBg ?>;color:<?= $recoColor ?>;border-radius:10px;padding:12px 16px;margin-bottom:18px;font-size:.86rem;line-height:1.6;">
        <?= $reco ?>
    </div>
    <?php endif; ?>

    <!-- Layout 2 colonnes : Trend + Top collabs -->
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;">

        <!-- Évolution mensuelle -->
        <div>
            <h3 style="margin:0 0 10px;color:var(--navy);font-size:.95rem;font-weight:700;">📈 Évolution mensuelle</h3>
            <?php if (empty($trend) || $maxTrendValue <= 1): ?>
            <div style="text-align:center;padding:30px 10px;color:#9aa9ab;font-size:.84rem;background:#f4f7f7;border-radius:10px;">
                Pas assez de données pour le graphique.
            </div>
            <?php else: ?>
            <div style="background:#f4f7f7;border-radius:10px;padding:14px;">
                <!-- Graphique barres : revenus (cyan) vs coûts (or) côte à côte -->
                <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:6px;height:120px;">
                    <?php foreach ($trend as $t):
                        $hRev = $t['revenue'] > 0 ? max(4, ($t['revenue'] / $maxTrendValue) * 100) : 2;
                        $hCost = $t['cost'] > 0 ? max(4, ($t['cost'] / $maxTrendValue) * 100) : 2;
                    ?>
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:2px;height:100%;justify-content:flex-end;min-width:0;" title="<?= e($t['short']) ?> · Rev: <?= number_format($t['revenue'], 0, ',', ' ') ?> · Coût: <?= number_format($t['cost'], 0, ',', ' ') ?>">
                        <div style="display:flex;align-items:flex-end;gap:1px;width:100%;justify-content:center;height:100px;">
                            <div style="width:42%;height:<?= $hRev ?>%;background:linear-gradient(180deg,#22808f,#34a6b3);border-radius:6px 2px 0 0;min-height:2px;"></div>
                            <div style="width:42%;height:<?= $hCost ?>%;background:linear-gradient(180deg,#e0a82e,#f2c14e);border-radius:6px 2px 0 0;min-height:2px;"></div>
                        </div>
                        <div style="font-size:.66rem;color:#9aa9ab;font-weight:600;"><?= e($t['short']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="display:flex;justify-content:center;gap:18px;margin-top:8px;font-size:.72rem;color:#7e9094;">
                    <span><span style="display:inline-block;width:9px;height:9px;background:#22808f;border-radius:6px;margin-right:4px;vertical-align:middle;"></span>Revenus</span>
                    <span><span style="display:inline-block;width:9px;height:9px;background:#e0a82e;border-radius:6px;margin-right:4px;vertical-align:middle;"></span>Coûts</span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Détails heures -->
            <div style="margin-top:14px;background:#f4f7f7;border-radius:10px;padding:12px 14px;font-size:.82rem;">
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;">
                    <div>
                        <div style="color:#7e9094;font-size:.74rem;text-transform:uppercase;font-weight:600;">⏱ Heures totales</div>
                        <div style="color:var(--navy);font-weight:700;font-size:1rem;margin-top:2px;"><?= number_format($totalHours, 1, ',', ' ') ?>h</div>
                    </div>
                    <div>
                        <div style="color:#7e9094;font-size:.74rem;text-transform:uppercase;font-weight:600;">💼 Facturables</div>
                        <div style="color:#1f9d6b;font-weight:700;font-size:1rem;margin-top:2px;"><?= number_format($billableHours, 1, ',', ' ') ?>h <span style="font-size:.78rem;color:#9aa9ab;font-weight:400;">(<?= number_format($billablePct, 0, ',', ' ') ?>%)</span></div>
                    </div>
                    <div>
                        <div style="color:#7e9094;font-size:.74rem;text-transform:uppercase;font-weight:600;">📋 Non-fact.</div>
                        <div style="color:#c98a1e;font-weight:700;font-size:1rem;margin-top:2px;"><?= number_format($nonBillableHours, 1, ',', ' ') ?>h</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top collaborateurs -->
        <div>
            <h3 style="margin:0 0 10px;color:var(--navy);font-size:.95rem;font-weight:700;">👥 Top collaborateurs</h3>
            <?php if (empty($topCollabs)): ?>
            <div style="text-align:center;padding:30px 10px;color:#9aa9ab;font-size:.84rem;background:#f4f7f7;border-radius:10px;">
                Aucun temps saisi.
            </div>
            <?php else:
                $maxCollabHours = (float)$topCollabs[0]['total_hours'];
                if ($maxCollabHours <= 0) $maxCollabHours = 1;
                $medals = ['🥇', '🥈', '🥉'];
            ?>
            <div style="display:flex;flex-direction:column;gap:10px;background:#f4f7f7;border-radius:10px;padding:14px;">
                <?php foreach ($topCollabs as $idx => $c):
                    $hours = (float)$c['total_hours'];
                    $cost = (float)$c['total_cost'];
                    $pct = ($hours / $maxCollabHours) * 100;
                ?>
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;gap:6px;">
                        <span style="color:var(--navy);font-weight:600;font-size:.82rem;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <?= $medals[$idx] ?? ($idx + 1 . '.') ?>
                            <?= e(trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')) ?: '—') ?>
                        </span>
                        <span style="color:#155059;font-weight:700;font-size:.78rem;flex-shrink:0;">
                            <?= number_format($hours, 1, ',', ' ') ?>h
                        </span>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                        <span style="color:#9aa9ab;font-size:.7rem;"><?= e($c['role_label'] ?? '—') ?></span>
                        <span style="color:#e0a82e;font-weight:600;font-size:.72rem;"><?= number_format($cost, 0, ',', ' ') ?> MAD</span>
                    </div>
                    <div style="height:5px;background:#dde6e6;border-radius:6px;overflow:hidden;">
                        <div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,#155059,#155059);border-radius:6px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Lien vue globale -->
            <div style="margin-top:12px;text-align:center;">
                <a href="/clients/rentabilite" style="color:#155059;font-size:.82rem;text-decoration:none;font-weight:600;">
                    📊 Voir la vue globale →
                </a>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<style>
@media (max-width: 900px) {
    #section-rentabilite div[style*="grid-template-columns:repeat(4,1fr)"] {
        grid-template-columns: repeat(2,1fr) !important;
    }
    #section-rentabilite div[style*="grid-template-columns:2fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>
