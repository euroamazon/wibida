<!-- Portail client - Dashboard moderne -->
<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$money = fn($v) => number_format((float)$v, 0, ',', ' ');

// Charger les nouveaux KPIs (factures, paiements, etc.)
$firstDossier = $dossiers[0] ?? null;
$clientId = $firstDossier['client_id'] ?? null;
$clientName = $firstDossier['client_name'] ?? '';

$financialKpis = ['nb_factures' => 0, 'impaye' => 0, 'ca_total' => 0, 'nb_documents' => 0, 'nb_messages_non_lus' => 0, 'next_appointment' => null];
$caData = [];
if ($clientId && class_exists('PortailDashboardService')) {
    $financialKpis = PortailDashboardService::kpis(currentCabinetId(), (int)$clientId);
    $caData = PortailDashboardService::caMensuel12Mois(currentCabinetId(), (int)$clientId);
}

// Fallback messages count
$unreadMessages = $unreadMessages ?? $financialKpis['nb_messages_non_lus'];
?>

<div class="bc">
    <a href="/portail">🏠</a><span class="sep">/</span><span class="cur">Mon portail</span>
</div>

<!-- En-tête de bienvenue moderne -->
<div style="background:linear-gradient(135deg,#155059 0%,#22808f 100%); color:#fff; padding:24px 28px; border-radius:14px; margin-bottom:22px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
        <div>
            <h1 style="margin:0 0 6px 0; font-size:1.6rem; font-weight:700;">
                👋 Bonjour<?= $clientName ? ', ' . $h($clientName) : '' ?>
            </h1>
            <p style="margin:0; opacity:.85; font-size:.92rem;">
                Bienvenue sur votre espace client.
                <?php if ($stats['late'] > 0): ?>
                    <span style="background:#f2c14e; color:#103c42; padding:2px 10px; border-radius:10px; font-size:.8rem; font-weight:600; margin-left:8px;">⚠️ <?= $stats['late'] ?> en retard</span>
                <?php endif; ?>
            </p>
        </div>
        <div style="text-align:right; font-size:.85rem; opacity:.85;">
            <?php
            $jourNoms = ['','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'];
            echo $jourNoms[(int)date('N')] . ' ' . date('d/m/Y');
            ?>
        </div>
    </div>
</div>

<!-- Actions rapides -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:12px; margin-bottom:22px;">
    <a href="/portail/messages?compose=1" style="background:#fff; padding:14px 16px; border-radius:10px; text-decoration:none; color:inherit; display:flex; align-items:center; gap:12px; box-shadow:0 1px 3px rgba(0,0,0,.06); transition:.15s;">
        <div style="background:#e6f1f9; color:#155059; width:42px; height:42px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.3rem;">✉️</div>
        <div>
            <div style="font-weight:600; color:#103c42; font-size:.92rem;">Envoyer un message</div>
            <div style="font-size:.75rem; color:#7e9094;">Contacter le cabinet</div>
        </div>
    </a>
    <a href="/portail/documents" style="background:#fff; padding:14px 16px; border-radius:10px; text-decoration:none; color:inherit; display:flex; align-items:center; gap:12px; box-shadow:0 1px 3px rgba(0,0,0,.06); transition:.15s;">
        <div style="background:#e6f6ef; color:#15663f; width:42px; height:42px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.3rem;">📁</div>
        <div>
            <div style="font-weight:600; color:#103c42; font-size:.92rem;">Mes documents</div>
            <div style="font-size:.75rem; color:#7e9094;"><?= (int)$financialKpis['nb_documents'] ?> fichier(s)</div>
        </div>
    </a>
    <a href="/portail/missions" style="background:#fff; padding:14px 16px; border-radius:10px; text-decoration:none; color:inherit; display:flex; align-items:center; gap:12px; box-shadow:0 1px 3px rgba(0,0,0,.06); transition:.15s;">
        <div style="background:#fdf3dd; color:#c98a1e; width:42px; height:42px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.3rem;">💼</div>
        <div>
            <div style="font-weight:600; color:#103c42; font-size:.92rem;">Mes missions</div>
            <div style="font-size:.75rem; color:#7e9094;">Suivi des dossiers</div>
        </div>
    </a>
    <a href="/portail/historique" style="background:#fff; padding:14px 16px; border-radius:10px; text-decoration:none; color:inherit; display:flex; align-items:center; gap:12px; box-shadow:0 1px 3px rgba(0,0,0,.06); transition:.15s;">
        <div style="background:#ece1f9; color:#5a3a8c; width:42px; height:42px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.3rem;">📜</div>
        <div>
            <div style="font-weight:600; color:#103c42; font-size:.92rem;">Historique</div>
            <div style="font-size:.75rem; color:#7e9094;">Activité récente</div>
        </div>
    </a>
</div>

<!-- 4 KPIs principaux -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px,1fr)); gap:14px; margin-bottom:22px;">
    <!-- Périodes actives -->
    <div style="background:#fff; padding:16px 20px; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-left:4px solid #e0a82e;">
        <div style="display:flex; justify-content:space-between; align-items:start;">
            <div>
                <div style="font-size:.72rem; color:#7e9094; font-weight:600; text-transform:uppercase; letter-spacing:.5px;">Déclarations actives</div>
                <div style="font-size:1.8rem; font-weight:700; color:#e0a82e; line-height:1.1;"><?= (int)$stats['active'] ?></div>
                <div style="font-size:.78rem; color:#7e9094; margin-top:2px;"><?= (int)$stats['complete'] ?> terminée(s)</div>
            </div>
            <div style="background:#fdf3dd; color:#c98a1e; width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.2rem;">📊</div>
        </div>
    </div>

    <!-- En retard -->
    <?php $lateColor = $stats['late'] > 0 ? '#e0564a' : '#1f9d6b'; ?>
    <div style="background:#fff; padding:16px 20px; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-left:4px solid <?= $lateColor ?>;">
        <div style="display:flex; justify-content:space-between; align-items:start;">
            <div>
                <div style="font-size:.72rem; color:#7e9094; font-weight:600; text-transform:uppercase; letter-spacing:.5px;">En retard</div>
                <div style="font-size:1.8rem; font-weight:700; color:<?= $lateColor ?>; line-height:1.1;"><?= (int)$stats['late'] ?></div>
                <div style="font-size:.78rem; color:#7e9094; margin-top:2px;"><?= $stats['late'] > 0 ? 'Action requise' : 'Tout est OK ✓' ?></div>
            </div>
            <div style="background:<?= $lateColor ?>20; color:<?= $lateColor ?>; width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.2rem;">
                <?= $stats['late'] > 0 ? '⚠️' : '✅' ?>
            </div>
        </div>
    </div>

    <!-- Impayé -->
    <div style="background:#fff; padding:16px 20px; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-left:4px solid #155059;">
        <div style="display:flex; justify-content:space-between; align-items:start;">
            <div>
                <div style="font-size:.72rem; color:#7e9094; font-weight:600; text-transform:uppercase; letter-spacing:.5px;">Restant dû</div>
                <div style="font-size:1.8rem; font-weight:700; color:#155059; line-height:1.1;"><?= $money($financialKpis['impaye']) ?></div>
                <div style="font-size:.78rem; color:#7e9094; margin-top:2px;">MAD · <?= (int)$financialKpis['nb_factures'] ?> facture(s)</div>
            </div>
            <div style="background:#e6f1f9; color:#155059; width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.2rem;">💰</div>
        </div>
    </div>

    <!-- Messages non lus -->
    <div style="background:#fff; padding:16px 20px; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.06); border-left:4px solid #7a5bd6;">
        <div style="display:flex; justify-content:space-between; align-items:start;">
            <div>
                <div style="font-size:.72rem; color:#7e9094; font-weight:600; text-transform:uppercase; letter-spacing:.5px;">Messages non lus</div>
                <div style="font-size:1.8rem; font-weight:700; color:#7a5bd6; line-height:1.1;"><?= (int)$unreadMessages ?></div>
                <a href="/portail/messages" style="font-size:.78rem; color:#7a5bd6; text-decoration:none;">Voir la boîte →</a>
            </div>
            <div style="background:#ece1f9; color:#5a3a8c; width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.2rem;">✉️</div>
        </div>
    </div>
</div>

<!-- Prochain RDV (si présent) -->
<?php if (!empty($financialKpis['next_appointment'])):
    $apt = $financialKpis['next_appointment'];
    $aptTs = strtotime($apt['date']);
    $daysLeft = (int)ceil(($aptTs - time()) / 86400);
?>
<div style="background:linear-gradient(135deg,#1f9d6b 0%,#1f9d6b 100%); color:#fff; padding:16px 22px; border-radius:14px; margin-bottom:22px; display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
    <div style="font-size:2rem;">🤝</div>
    <div style="flex:1; min-width:200px;">
        <div style="font-size:.78rem; opacity:.85; text-transform:uppercase; font-weight:600; letter-spacing:.5px;">Prochain rendez-vous</div>
        <div style="font-size:1.1rem; font-weight:700;"><?= $h($apt['title']) ?></div>
        <div style="font-size:.85rem; opacity:.9;">
            📅 <?= date('d/m/Y', $aptTs) ?>
            <?php if (!empty($apt['time_start'])): ?>
                à <?= $h(substr($apt['time_start'], 0, 5)) ?>
            <?php endif; ?>
            <?php if (!empty($apt['location'])): ?>
                · 📍 <?= $h($apt['location']) ?>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($daysLeft <= 7): ?>
    <div style="background:rgba(255,255,255,.2); padding:6px 14px; border-radius:14px; font-weight:700;">
        <?= $daysLeft === 0 ? "Aujourd'hui" : ($daysLeft === 1 ? "Demain" : "Dans $daysLeft j") ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Graph CA mensuel + Périodes -->
<div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:18px; margin-bottom:22px;">

    <!-- Graph CA -->
    <?php if (!empty($caData)): ?>
    <div style="background:#fff; padding:22px; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h2 style="margin:0; color:#155059; font-size:1.05rem;">📈 CA sur 12 mois</h2>
            <div style="font-size:.85rem; color:#7e9094;">Total : <strong style="color:#155059;"><?= $money($financialKpis['ca_total']) ?> MAD</strong></div>
        </div>
        <?php
        $maxCa = max(array_column($caData, 'value')) ?: 1;
        ?>
        <div style="display:flex; gap:6px; align-items:flex-end; height:140px;">
            <?php foreach ($caData as $m): $h_bar = $maxCa > 0 ? ($m['value'] / $maxCa) * 100 : 0; ?>
            <div style="flex:1; display:flex; flex-direction:column; align-items:center; height:100%;" title="<?= $h($m['label']) ?> : <?= $money($m['value']) ?> MAD">
                <div style="flex:1; width:100%; display:flex; align-items:flex-end;">
                    <div style="width:100%; background:linear-gradient(180deg, #22808f, #155059); border-radius:6px 3px 0 0; min-height:2px; height:<?= $h_bar ?>%; transition:.2s;"></div>
                </div>
                <div style="font-size:.65rem; color:#7e9094; margin-top:3px; text-align:center;"><?= $h($m['label']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div style="background:#fff; padding:30px 22px; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.06); text-align:center;">
        <div style="font-size:2.5rem; opacity:.4;">📊</div>
        <p style="color:#7e9094; margin:8px 0 0 0;">Aucune facture pour le moment.</p>
    </div>
    <?php endif; ?>

    <!-- Périodes/déclarations actives -->
    <div style="background:#fff; padding:22px; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <h2 style="margin:0 0 14px 0; color:#155059; font-size:1.05rem;">📅 Déclarations en cours</h2>
        <?php if (empty($periods)): ?>
            <div style="text-align:center; padding:30px 10px; color:#9aa9ab;">
                <div style="font-size:2rem; margin-bottom:6px;">✅</div>
                <p style="font-size:.88rem;">Aucune déclaration active.</p>
            </div>
        <?php else: ?>
            <?php foreach (array_slice($periods, 0, 5) as $period):
                $progressPct = $period['progress']['percentage'] ?? 0;
                $daysLeft = $period['days_left'] ?? null;
                $color = $progressPct >= 100 ? '#1f9d6b' : (($daysLeft !== null && $daysLeft < 0) ? '#e0564a' : '#e0a82e');
            ?>
            <a href="/portail/depot?period_id=<?= (int)$period['id'] ?>" style="display:block; padding:10px 0; border-bottom:1px solid #f3f4f6; text-decoration:none; color:inherit;">
                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                    <span style="font-weight:600; color:#103c42; font-size:.88rem;"><?= $h($period['label']) ?></span>
                    <span style="font-size:.78rem; color:<?= $color ?>;"><?= (int)$progressPct ?>%</span>
                </div>
                <div style="background:#f3f4f6; height:5px; border-radius:6px; overflow:hidden; margin-bottom:4px;">
                    <div style="background:<?= $color ?>; height:100%; width:<?= min(100, $progressPct) ?>%; transition:.3s;"></div>
                </div>
                <?php if ($daysLeft !== null): ?>
                <div style="font-size:.72rem; color:<?= $daysLeft < 0 ? '#e0564a' : '#7e9094' ?>;">
                    <?= $daysLeft < 0 ? '⚠️ Retard de ' . abs($daysLeft) . ' j' : ($daysLeft === 0 ? "Aujourd'hui" : "Encore $daysLeft j") ?>
                </div>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>

            <?php if (count($periods) > 5): ?>
            <div style="margin-top:10px; text-align:center;">
                <a href="/portail/historique" style="color:#155059; font-size:.85rem; text-decoration:none;">Voir toutes (<?= count($periods) ?>) →</a>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Dossiers du client -->
<?php if (count($dossiers) > 1): ?>
<div style="background:#fff; padding:22px; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.06); margin-bottom:22px;">
    <h2 style="margin:0 0 14px 0; color:#155059; font-size:1.05rem;">📁 Mes dossiers (<?= count($dossiers) ?>)</h2>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px,1fr)); gap:10px;">
        <?php foreach ($dossiers as $dossier): ?>
        <div style="border:1px solid #dde6e6; border-radius:10px; padding:12px 14px;">
            <div style="font-weight:600; color:#103c42;"><?= $h($dossier['label']) ?></div>
            <div style="font-size:.78rem; color:#7e9094; margin-top:2px;"><code><?= $h($dossier['ref'] ?? '') ?></code></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
