<?php
/**
 * Vue : Tableau de bord obligations fiscales (Lot 1).
 * Variables : $stats, $upcoming, $late, $byWindow
 */

$categoryColors = TaxObligationService::CATEGORIES;
$statusMeta = TaxObligationService::STATUSES;
?>

<style>
.fiscal-wrap { max-width: 1400px; margin: 0 auto; }

.fiscal-header {
    background: linear-gradient(135deg, #0b2b2f 0%, #155059 100%);
    color: #fff; padding: 20px 26px; border-radius: 14px;
    margin-bottom: 18px;
    box-shadow: 0 4px 14px rgba(15,28,79,.18);
    display: flex; justify-content: space-between; align-items: center;
    flex-wrap: wrap; gap: 14px;
}
.fiscal-header h1 { margin: 0; font-size: 1.55rem; font-weight: 700; color: #fff; }
.fiscal-header .sub { font-size: .85rem; opacity: .85; margin-top: 4px; }
.fiscal-header-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.fh-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 14px; border-radius:10px;
    font-size: .85rem; font-weight: 600;
    text-decoration: none; transition: all .15s; border: 0; cursor: pointer;
}
.fh-btn.primary { background: #e0a82e; color: #fff; }
.fh-btn.primary:hover { background: #c98a1e; transform: translateY(-1px); }
.fh-btn.ghost { background: rgba(255,255,255,.12); color: #fff; backdrop-filter: blur(6px); }
.fh-btn.ghost:hover { background: rgba(255,255,255,.2); }

.fiscal-kpis {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px; margin-bottom: 18px;
}
.fk {
    background: #fff; border-radius:14px; padding: 14px 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
    border-left: 4px solid var(--c, #155059);
    position: relative; transition: all .15s;
}
.fk:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,.08); }
.fk .ico { position: absolute; top: 12px; right: 14px; font-size: 1.4rem; opacity: .25; }
.fk .lbl { font-size: .72rem; color: #7e9094; text-transform: uppercase; font-weight: 700; letter-spacing: .04em; }
.fk .val { font-size: 1.7rem; font-weight: 700; color: #0b2b2f; line-height: 1.1; margin-top: 2px; }
.fk .sub { font-size: .72rem; color: #9aa9ab; margin-top: 3px; }

.fiscal-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 14px; margin-bottom: 14px; }
@media (max-width: 1100px) { .fiscal-grid { grid-template-columns: 1fr; } }

.fiscal-card {
    background: #fff; border-radius:14px; padding: 18px 22px;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.fiscal-card-head {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 12px; flex-wrap: wrap; gap: 8px;
}
.fiscal-card h3 {
    margin: 0; color: #155059; font-size: 1rem; font-weight: 700;
    display: flex; align-items: center; gap: 6px;
}
.fiscal-card h3 .badge {
    background: #fce9e7; color: #c0392b;
    padding: 1px 8px; border-radius: 10px; font-size: .72rem; font-weight: 700; margin-left: 4px;
}
.fiscal-card h3 .badge.warn { background: #fdf3dd; color: #c98a1e; }
.fiscal-card h3 .badge.ok { background: #e6f6ef; color: #15663f; }

.window-section { margin-bottom: 14px; }
.window-section + .window-section { padding-top: 14px; border-top: 1px dashed #dde6e6; }
.window-title {
    font-size: .8rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: .04em;
    margin-bottom: 8px;
    display: flex; align-items: center; gap: 6px;
}
.window-title.urgent { color: #e0564a; }
.window-title.soon { color: #e0a82e; }
.window-title.ok { color: #155059; }
.window-empty { font-size: .82rem; color: #9aa9ab; padding: 6px 0; font-style: italic; }

.inst-row {
    display: grid;
    grid-template-columns: auto 1fr auto auto;
    gap: 10px; align-items: center;
    padding: 10px 12px; border-radius:10px;
    background: #f4f7f7; margin-bottom: 6px;
    transition: all .15s;
    border-left: 3px solid var(--c, #155059);
}
.inst-row:hover { background: #eaf0f0; transform: translateX(2px); }
.inst-row.late { background: #fce9e7; border-left-color: #e0564a; }
.inst-row.urgent { background: #fdf3dd; border-left-color: #c98a1e; }
.inst-row .icn { font-size: 1.1rem; }
.inst-row .info { min-width: 0; }
.inst-row .info .obl { font-weight: 700; color: #0b2b2f; font-size: .87rem; }
.inst-row .info .meta { font-size: .76rem; color: #7e9094; margin-top: 2px; }
.inst-row .info .meta .client { color: #155059; font-weight: 600; }
.inst-row .due {
    text-align: right; font-size: .78rem; color: #5a6b6e; white-space: nowrap;
}
.inst-row .due .date { font-weight: 700; color: #0b2b2f; font-size: .85rem; }
.inst-row .due .countdown { font-size: .72rem; color: #7e9094; }
.inst-row.late .due .countdown { color: #e0564a; font-weight: 700; }
.inst-row.urgent .due .countdown { color: #c98a1e; font-weight: 700; }

.inst-row .actions { white-space: nowrap; }
.inst-row .btn-mini {
    padding: 4px 9px; border: 1px solid #b6c4c4; background: #fff; color: #155059;
    border-radius:6px; font-size: .72rem; font-weight: 600; cursor: pointer;
    text-decoration: none; transition: all .12s;
}
.inst-row .btn-mini:hover { background: #155059; color: #fff; border-color: #155059; }

.fiscal-empty {
    padding: 50px 30px; text-align: center; color: #9aa9ab;
}
.fiscal-empty .icn { font-size: 3.5rem; opacity: .4; margin-bottom: 10px; }
.fiscal-empty .ttl { font-weight: 700; color: #7e9094; margin-bottom: 6px; font-size: 1rem; }
.fiscal-empty .sub { font-size: .85rem; margin-bottom: 14px; }
.fiscal-empty .cta {
    display: inline-block; background: #e0a82e; color: #fff;
    padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600;
}

.lot1-banner {
    background: linear-gradient(135deg, #fdf3dd 0%, #f2c14e 100%);
    border-left: 4px solid #c98a1e;
    padding: 11px 16px; border-radius:10px;
    margin-bottom: 14px; font-size: .85rem; color: #c98a1e;
    display: flex; gap: 10px; align-items: center;
}
.lot1-banner b { font-weight: 700; }
</style>

<div class="fiscal-wrap">

<div class="fiscal-header">
    <div>
        <h1>🗓️ Obligations fiscales</h1>
        <div class="sub">Pilotage des échéances TVA, IS, IR, CNSS et autres déclarations marocaines</div>
    </div>
    <div class="fiscal-header-actions">
        <a href="/fiscal/catalog" class="fh-btn ghost">📚 Catalogue</a>
        <a href="/fiscal/clients" class="fh-btn primary">👥 Vue par client</a>
    </div>
</div>

<!-- Tabs nav -->
<div style="display:flex;gap:4px;background:#fff;border-radius:10px;padding:4px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:14px;">
    <a href="/fiscal" style="flex:1;text-align:center;padding:9px 14px;border-radius:10px;text-decoration:none;font-size:.85rem;font-weight:600;background:linear-gradient(135deg,#155059 0%,#155059 100%);color:#fff;">📊 Tableau de bord</a>
    <a href="/fiscal/calendar" style="flex:1;text-align:center;padding:9px 14px;border-radius:10px;text-decoration:none;font-size:.85rem;font-weight:600;color:#7e9094;">📅 Calendrier</a>
    <a href="/fiscal/list" style="flex:1;text-align:center;padding:9px 14px;border-radius:10px;text-decoration:none;font-size:.85rem;font-weight:600;color:#7e9094;">📋 Liste à faire</a>
    <a href="/fiscal/clients" style="flex:1;text-align:center;padding:9px 14px;border-radius:10px;text-decoration:none;font-size:.85rem;font-weight:600;color:#7e9094;">👥 Vue clients</a>
    <a href="/fiscal/reports" style="flex:1;text-align:center;padding:9px 14px;border-radius:10px;text-decoration:none;font-size:.85rem;font-weight:600;color:#7e9094;">📈 Reporting</a>
</div>

<?php if ((int)$stats['total_obligations_assigned'] === 0): ?>
<div class="lot1-banner">
    <span style="font-size:1.2rem;">💡</span>
    <div>
        <b>Bienvenue dans le module fiscal.</b> Pour démarrer, va dans
        <a href="/fiscal/clients" style="color:#c98a1e;text-decoration:underline;font-weight:700;">Vue par client</a>
        et affecte les obligations applicables (TVA, IS, CNSS, etc.) à chaque client.
        Les échéances seront ensuite générées automatiquement (Lot 2).
    </div>
</div>
<?php endif; ?>

<!-- KPIs -->
<div class="fiscal-kpis">
    <div class="fk" style="--c:#155059;">
        <span class="ico">👥</span>
        <div class="lbl">Clients suivis</div>
        <div class="val"><?= (int)$stats['total_clients_with_obligations'] ?></div>
        <div class="sub"><?= (int)$stats['total_obligations_assigned'] ?> obligations actives</div>
    </div>
    <div class="fk" style="--c:#e0564a;">
        <span class="ico">🚨</span>
        <div class="lbl">En retard</div>
        <div class="val"><?= (int)$stats['late_count'] ?></div>
        <div class="sub">échéances dépassées</div>
    </div>
    <div class="fk" style="--c:#e0a82e;">
        <span class="ico">⏰</span>
        <div class="lbl">Sous 7 jours</div>
        <div class="val"><?= (int)$stats['due_7d_count'] ?></div>
        <div class="sub">échéances proches</div>
    </div>
    <div class="fk" style="--c:#2d7fb8;">
        <span class="ico">📅</span>
        <div class="lbl">Sous 30 jours</div>
        <div class="val"><?= (int)$stats['due_30d_count'] ?></div>
        <div class="sub">à anticiper</div>
    </div>
    <div class="fk" style="--c:#1f9d6b;">
        <span class="ico">✅</span>
        <div class="lbl">Faites</div>
        <div class="val"><?= (int)$stats['done_count'] ?></div>
        <div class="sub">total réalisées</div>
    </div>
</div>

<div class="fiscal-grid">
    <!-- Échéances proches -->
    <div class="fiscal-card">
        <div class="fiscal-card-head">
            <h3>⏰ Échéances proches
                <?php $upcomingTotal = array_sum(array_map('count', $byWindow)); ?>
                <span class="badge <?= $upcomingTotal > 0 ? 'warn' : 'ok' ?>"><?= $upcomingTotal ?></span>
            </h3>
        </div>

        <?php if ($upcomingTotal === 0): ?>
        <div class="fiscal-empty" style="padding:30px 0;">
            <div class="icn">😌</div>
            <div class="ttl">Tout est sous contrôle</div>
            <div class="sub">Aucune échéance dans les 30 prochains jours.</div>
        </div>
        <?php else: ?>

        <!-- Sous 7 jours -->
        <?php if (!empty($byWindow['7d'])): ?>
        <div class="window-section">
            <div class="window-title urgent">🚨 SOUS 7 JOURS — URGENT (<?= count($byWindow['7d']) ?>)</div>
            <?php foreach ($byWindow['7d'] as $i):
                $cat = $categoryColors[$i['category']] ?? null;
                $color = $i['color'] ?? ($cat['color'] ?? '#155059');
                $days = (int)$i['days_until_due'];
                $countdown = $days === 0 ? "Aujourd'hui" : ($days === 1 ? "Demain" : "Dans $days jours");
                $assignee = trim(($i['first_name'] ?? '') . ' ' . ($i['last_name'] ?? ''));
            ?>
            <div class="inst-row urgent" style="--c:<?= e($color) ?>;">
                <div class="icn"><?= e($i['icon'] ?? '📋') ?></div>
                <div class="info">
                    <div class="obl"><?= e($i['obligation_name']) ?> · <?= e($i['period_label']) ?></div>
                    <div class="meta">
                        <span class="client">🏢 <?= e($i['client_name']) ?></span>
                        <?php if ($assignee): ?> · 👤 <?= e($assignee) ?><?php endif; ?>
                    </div>
                </div>
                <div class="due">
                    <div class="date"><?= e(date('d/m/Y', strtotime($i['due_date']))) ?></div>
                    <div class="countdown"><?= e($countdown) ?></div>
                </div>
                <div class="actions">
                    <a href="/fiscal/client?id=<?= (int)$i['client_id'] ?>" class="btn-mini">→</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Sous 14 jours -->
        <?php if (!empty($byWindow['14d'])): ?>
        <div class="window-section">
            <div class="window-title soon">📌 8-14 jours (<?= count($byWindow['14d']) ?>)</div>
            <?php foreach ($byWindow['14d'] as $i):
                $color = $i['color'] ?? '#155059';
                $days = (int)$i['days_until_due'];
                $assignee = trim(($i['first_name'] ?? '') . ' ' . ($i['last_name'] ?? ''));
            ?>
            <div class="inst-row" style="--c:<?= e($color) ?>;">
                <div class="icn"><?= e($i['icon'] ?? '📋') ?></div>
                <div class="info">
                    <div class="obl"><?= e($i['obligation_name']) ?> · <?= e($i['period_label']) ?></div>
                    <div class="meta"><span class="client">🏢 <?= e($i['client_name']) ?></span><?php if ($assignee): ?> · 👤 <?= e($assignee) ?><?php endif; ?></div>
                </div>
                <div class="due">
                    <div class="date"><?= e(date('d/m/Y', strtotime($i['due_date']))) ?></div>
                    <div class="countdown">Dans <?= $days ?> jours</div>
                </div>
                <div class="actions">
                    <a href="/fiscal/client?id=<?= (int)$i['client_id'] ?>" class="btn-mini">→</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Sous 30 jours -->
        <?php if (!empty($byWindow['30d'])): ?>
        <div class="window-section">
            <div class="window-title ok">📆 15-30 jours (<?= count($byWindow['30d']) ?>)</div>
            <?php foreach (array_slice($byWindow['30d'], 0, 8) as $i):
                $color = $i['color'] ?? '#155059';
                $days = (int)$i['days_until_due'];
            ?>
            <div class="inst-row" style="--c:<?= e($color) ?>;">
                <div class="icn"><?= e($i['icon'] ?? '📋') ?></div>
                <div class="info">
                    <div class="obl"><?= e($i['obligation_name']) ?> · <?= e($i['period_label']) ?></div>
                    <div class="meta"><span class="client">🏢 <?= e($i['client_name']) ?></span></div>
                </div>
                <div class="due">
                    <div class="date"><?= e(date('d/m/Y', strtotime($i['due_date']))) ?></div>
                    <div class="countdown">Dans <?= $days ?> jours</div>
                </div>
                <div class="actions">
                    <a href="/fiscal/client?id=<?= (int)$i['client_id'] ?>" class="btn-mini">→</a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (count($byWindow['30d']) > 8): ?>
            <div style="text-align:center;font-size:.78rem;color:#9aa9ab;margin-top:8px;">
                ... et <?= count($byWindow['30d']) - 8 ?> autre(s) à venir
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>

    <!-- Retards -->
    <div class="fiscal-card">
        <div class="fiscal-card-head">
            <h3>🚨 En retard
                <span class="badge <?= count($late) > 0 ? '' : 'ok' ?>"><?= count($late) ?></span>
            </h3>
        </div>

        <?php if (empty($late)): ?>
        <div class="fiscal-empty" style="padding:30px 0;">
            <div class="icn">🎯</div>
            <div class="ttl">Aucun retard</div>
            <div class="sub">Excellent !</div>
        </div>
        <?php else: foreach ($late as $i):
            $color = $i['color'] ?? '#e0564a';
            $daysLate = (int)$i['days_late'];
        ?>
        <div class="inst-row late" style="--c:<?= e($color) ?>;">
            <div class="icn"><?= e($i['icon'] ?? '📋') ?></div>
            <div class="info">
                <div class="obl"><?= e($i['obligation_name']) ?></div>
                <div class="meta"><span class="client">🏢 <?= e($i['client_name']) ?></span> · <?= e($i['period_label']) ?></div>
            </div>
            <div class="due">
                <div class="date"><?= e(date('d/m/Y', strtotime($i['due_date']))) ?></div>
                <div class="countdown">Retard <?= $daysLate ?> j</div>
            </div>
            <div class="actions">
                <a href="/fiscal/client?id=<?= (int)$i['client_id'] ?>" class="btn-mini">→</a>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<!-- Note d'évolution -->
<div style="margin-top:14px;padding:12px 16px;background:#e6f6ef;border-left:4px solid #1f9d6b;border-radius:6px;font-size:.85rem;color:#15663f;">
    💡 Le module fiscal est complet : catalogue, affectation par client, génération automatique des échéances (cron quotidien), notifications email J-7/J-1, calendrier, liste avec bulk actions, et reporting. Pense à activer le cron <code>/cron/tax-obligations-generate</code> pour pré-générer les échéances.
</div>

</div>
