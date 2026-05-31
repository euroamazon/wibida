<?php
/**
 * Vue : objectifs commerciaux par client.
 * Variables : $objectives, $summary, $year, $source, $availableYears
 */
$flash = getFlash();

$totalTarget = (float)$summary['total_target'];
$totalYtd = (float)$summary['total_ytd'];
$totalProjection = (float)$summary['total_projection'];
$globalPctAchieved = (float)$summary['global_pct_achieved'];
$globalPctProjection = (float)$summary['global_pct_projection'];
$nbWithObjective = (int)$summary['nb_with_objective'];
$nbWithoutObjective = (int)$summary['nb_without_objective'];
$nbOnTrack = (int)$summary['nb_on_track'];
$nbWarning = (int)$summary['nb_warning'];
$nbCritical = (int)$summary['nb_critical'];
$totalClients = (int)$summary['total_clients'];

$currentYear = (int)date('Y');
$isCurrentYear = ($year === $currentYear);
$isFutureYear = ($year > $currentYear);

// Couleur globale selon projection
$globalColor = $globalPctProjection >= 95 ? '#1f9d6b' : ($globalPctProjection >= 70 ? '#e0a82e' : '#e0564a');

$sourceLabels = ['facturation'=>'📤 Facturation','paiements'=>'💵 Paiements'];
?>

<div style="padding:24px;max-width:1400px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;">
        <div>
            <h1 style="font-size:1.7rem;color:var(--navy);margin:0 0 4px 0;">🎯 Objectifs commerciaux</h1>
            <p style="color:#7e9094;margin:0;font-size:.92rem;">
                Définissez les objectifs annuels par client. Le suivi est automatique sur base des factures émises.
            </p>
        </div>
    </div>

    <?php if ($flash): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:<?= $flash['type']==='success'?'#e6f6ef':($flash['type']==='warning'?'#fdf3dd':'#fce9e7') ?>;color:<?= $flash['type']==='success'?'#1f9d6b':($flash['type']==='warning'?'#c98a1e':'#b8392f') ?>;font-size:.88rem;">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Filtres -->
    <form method="GET" action="/clients/objectifs" style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:8px;">
            <label style="font-size:.85rem;color:#7e9094;font-weight:600;">📅 Année :</label>
            <select name="year" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.85rem;background:#fff;font-weight:600;">
                <?php foreach ($availableYears as $y): ?>
                <option value="<?= (int)$y ?>" <?= $year === $y ? 'selected' : '' ?>>
                    <?= $y ?>
                    <?php if ($y === $currentYear): ?>(en cours)<?php elseif ($y > $currentYear): ?>(à venir)<?php endif; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
            <label style="font-size:.85rem;color:#7e9094;font-weight:600;">💰 Source revenus :</label>
            <select name="source" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.85rem;background:#fff;">
                <?php foreach ($sourceLabels as $val => $label): ?>
                <option value="<?= $val ?>" <?= $source === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <!-- Synthèse globale -->
    <?php if ($nbWithObjective > 0 || $totalYtd > 0): ?>
    <div style="background:linear-gradient(135deg,#155059 0%,#155059 100%);color:#fff;border-radius:14px;padding:18px 22px;margin-bottom:18px;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-bottom:12px;">
            <h3 style="margin:0;font-size:1.05rem;font-weight:700;">📊 Synthèse <?= (int)$year ?></h3>
            <?php if ($isCurrentYear): ?>
            <span style="background:rgba(255,255,255,.15);padding:4px 12px;border-radius:14px;font-size:.78rem;font-weight:600;">
                Mois écoulés : <?= (int)date('n') ?>/12
            </span>
            <?php endif; ?>
        </div>

        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;">
            <div>
                <div style="font-size:.72rem;opacity:.85;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Total cibles</div>
                <div style="font-size:1.5rem;font-weight:800;margin-top:3px;line-height:1;">
                    <?= number_format($totalTarget, 0, ',', ' ') ?>
                    <span style="font-size:.7rem;opacity:.7;">MAD</span>
                </div>
                <div style="font-size:.72rem;opacity:.7;margin-top:4px;">
                    <?= $nbWithObjective ?> client<?= $nbWithObjective > 1 ? 's' : '' ?> avec objectif
                </div>
            </div>

            <div>
                <div style="font-size:.72rem;opacity:.85;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Réalisé YTD</div>
                <div style="font-size:1.5rem;font-weight:800;margin-top:3px;line-height:1;color:#8fe0bb;">
                    <?= number_format($totalYtd, 0, ',', ' ') ?>
                    <span style="font-size:.7rem;opacity:.7;">MAD</span>
                </div>
                <div style="font-size:.72rem;opacity:.7;margin-top:4px;">
                    <?= $totalTarget > 0 ? number_format($globalPctAchieved, 1, ',', ' ') . '% atteint' : '—' ?>
                </div>
            </div>

            <?php if (!$isFutureYear): ?>
            <div>
                <div style="font-size:.72rem;opacity:.85;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Projection annuelle</div>
                <div style="font-size:1.5rem;font-weight:800;margin-top:3px;line-height:1;color:<?= $globalPctProjection >= 95 ? '#8fe0bb' : ($globalPctProjection >= 70 ? '#f2c14e' : '#f0a59d') ?>;">
                    <?= number_format($totalProjection, 0, ',', ' ') ?>
                    <span style="font-size:.7rem;opacity:.7;">MAD</span>
                </div>
                <div style="font-size:.72rem;opacity:.7;margin-top:4px;">
                    <?= $totalTarget > 0 ? number_format($globalPctProjection, 1, ',', ' ') . '% projection' : '—' ?>
                </div>
            </div>
            <?php endif; ?>

            <div>
                <div style="font-size:.72rem;opacity:.85;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Statut</div>
                <div style="font-size:.85rem;margin-top:6px;line-height:1.5;">
                    <span style="color:#8fe0bb;">🟢 <?= $nbOnTrack ?> sur cible</span><br>
                    <span style="color:#f2c14e;">🟡 <?= $nbWarning ?> alerte</span><br>
                    <span style="color:#f0a59d;">🔴 <?= $nbCritical ?> retard</span>
                </div>
            </div>
        </div>

        <?php if ($totalTarget > 0): ?>
        <div style="margin-top:14px;height:8px;background:rgba(255,255,255,.15);border-radius:6px;overflow:hidden;">
            <div style="height:100%;width:<?= min(100, $globalPctAchieved) ?>%;background:linear-gradient(90deg,#8fe0bb,#f2c14e);transition:width .5s;"></div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($isFutureYear): ?>
    <div style="background:#e6f1f9;border:1px solid #a9d0ec;border-radius:10px;padding:14px 18px;margin-bottom:18px;color:#155059;font-size:.88rem;">
        ℹ️ Vous planifiez <strong>l'année <?= (int)$year ?></strong> (à venir). Les chiffres réels apparaîtront dès le 1er janvier <?= (int)$year ?>.
    </div>
    <?php endif; ?>

    <!-- Formulaire de saisie -->
    <form method="POST" action="/clients/objectifs/save" id="objectifsForm">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="year" value="<?= (int)$year ?>">

        <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden;">
            <div style="padding:14px 22px;background:#f4f7f7;border-bottom:2px solid #dde6e6;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                    📋 Saisie des objectifs — <?= $totalClients ?> client<?= $totalClients > 1 ? 's' : '' ?>
                </h3>
                <span style="font-size:.78rem;color:#7e9094;">
                    Laissez à 0 pour supprimer un objectif. Marge cible par défaut : 25%.
                </span>
            </div>

            <?php if (empty($objectives)): ?>
            <div style="text-align:center;padding:50px 30px;color:#9aa9ab;">
                <div style="font-size:3rem;margin-bottom:14px;">👥</div>
                <h3 style="margin:0 0 8px;color:var(--navy);">Aucun client</h3>
                <p style="margin:0;font-size:.9rem;">Créez d'abord vos clients pour définir leurs objectifs.</p>
            </div>
            <?php else: ?>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:.86rem;">
                    <thead style="background:#f4f7f7;border-bottom:2px solid #dde6e6;">
                        <tr>
                            <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Client</th>
                            <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;width:160px;">Objectif annuel (MAD)</th>
                            <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;width:120px;">Marge cible</th>
                            <?php if (!$isFutureYear): ?>
                            <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Réalisé YTD</th>
                            <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">% atteint</th>
                            <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Projection</th>
                            <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Statut</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($objectives as $item):
                            $p = $item['progress'];
                            $hasObj = $p['has_objective'];
                            $bg = '';
                            if ($hasObj && $isCurrentYear) {
                                if ($p['status'] === 'on_track') $bg = '#e6f6ef';
                                elseif ($p['status'] === 'critical') $bg = '#fce9e7';
                            }
                        ?>
                        <tr style="border-bottom:1px solid #eaf0f0;<?= $bg ? 'background:'.$bg.';' : '' ?>">
                            <td style="padding:9px 12px;color:var(--navy);font-weight:600;">
                                <a href="/clients/show?id=<?= (int)$item['client_id'] ?>" style="color:var(--navy);text-decoration:none;">
                                    <?= e($item['client_name']) ?>
                                </a>
                                <?php if (!empty($item['client_ref'])): ?>
                                <div style="color:#9aa9ab;font-size:.74rem;font-family:monospace;margin-top:2px;"><?= e($item['client_ref']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="padding:9px 12px;text-align:right;">
                                <input type="number" name="targets[<?= (int)$item['client_id'] ?>]"
                                       value="<?= $item['revenue_target'] > 0 ? number_format($item['revenue_target'], 0, '.', '') : '' ?>"
                                       placeholder="0"
                                       step="500" min="0" max="999999999"
                                       style="width:130px;padding:6px 10px;border:1px solid <?= $hasObj ? '#b6c4c4' : '#f0a59d' ?>;border-radius:6px;font-size:.86rem;text-align:right;<?= !$hasObj ? 'background:#fce9e7;' : '' ?>">
                            </td>
                            <td style="padding:9px 12px;text-align:right;">
                                <input type="number" name="margins[<?= (int)$item['client_id'] ?>]"
                                       value="<?= $hasObj ? number_format($item['margin_pct_target'], 1, '.', '') : '25' ?>"
                                       placeholder="25"
                                       step="0.5" min="0" max="100"
                                       style="width:80px;padding:6px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.86rem;text-align:right;">
                                <span style="color:#9aa9ab;font-size:.78rem;margin-left:3px;">%</span>
                            </td>

                            <?php if (!$isFutureYear): ?>
                            <td style="padding:9px 12px;text-align:right;color:#22808f;font-weight:600;">
                                <?= number_format($p['ytd_revenue'], 0, ',', ' ') ?>
                            </td>

                            <td style="padding:9px 12px;text-align:center;">
                                <?php if ($hasObj): ?>
                                    <?php $pctColor = $p['pct_achieved'] >= 80 ? '#1f9d6b' : ($p['pct_achieved'] >= 50 ? '#e0a82e' : '#e0564a'); ?>
                                    <span style="color:<?= $pctColor ?>;font-weight:700;">
                                        <?= number_format($p['pct_achieved'], 0, ',', ' ') ?>%
                                    </span>
                                <?php else: ?>
                                    <span style="color:#b6c4c4;">—</span>
                                <?php endif; ?>
                            </td>

                            <td style="padding:9px 12px;text-align:center;">
                                <?php if ($hasObj && $isCurrentYear): ?>
                                    <span style="color:<?= e($p['status_color']) ?>;font-weight:700;">
                                        <?= number_format($p['projection_pct'], 0, ',', ' ') ?>%
                                    </span>
                                    <div style="color:#9aa9ab;font-size:.74rem;margin-top:1px;">
                                        <?= number_format($p['projection_annual'], 0, ',', ' ') ?>
                                    </div>
                                <?php elseif ($hasObj): ?>
                                    <span style="color:<?= e($p['status_color']) ?>;font-weight:700;">
                                        <?= number_format($p['pct_achieved'], 0, ',', ' ') ?>%
                                    </span>
                                <?php else: ?>
                                    <span style="color:#b6c4c4;">—</span>
                                <?php endif; ?>
                            </td>

                            <td style="padding:9px 12px;text-align:center;">
                                <?php if ($hasObj): ?>
                                    <span style="background:<?= e($p['status_color']) ?>15;color:<?= e($p['status_color']) ?>;padding:3px 8px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                        <?= $p['status_icon'] ?> <?= e($p['status_label']) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#9aa9ab;font-size:.74rem;">⚠️ Pas d'objectif</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Bouton sauvegarder -->
            <div style="padding:14px 22px;background:#f4f7f7;border-top:1px solid #dde6e6;display:flex;justify-content:flex-end;gap:10px;">
                <button type="submit" style="padding:10px 24px;background:linear-gradient(135deg,#155059,#155059);color:#fff;border:0;border-radius:6px;font-size:.92rem;font-weight:600;cursor:pointer;">
                    💾 Sauvegarder tous les objectifs
                </button>
            </div>

            <?php endif; ?>
        </div>
    </form>

    <!-- Aide -->
    <div style="margin-top:14px;background:#e6f1f9;border:1px solid #cfe6f5;border-radius:10px;padding:14px 18px;color:#155059;font-size:.84rem;line-height:1.6;">
        💡 <strong>Astuce :</strong>
        L'objectif annuel se traduit automatiquement en cible mensuelle (objectif / 12).
        La <strong>projection</strong> est calculée en extrapolant le rythme actuel sur 12 mois.<br>
        🟢 Sur cible : projection ≥ 95% · 🟡 Alerte : 70-95% · 🔴 Retard : < 70%
    </div>

</div>
