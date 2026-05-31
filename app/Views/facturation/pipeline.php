<!-- Pipeline Facturation (Kanban) -->
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/facturation">Facturation</a><span class="sep">/</span>
    <span class="cur">Pipeline</span>
</div>

<!-- Onglets -->
<div class="ptabs">
    <button class="ptab" onclick="location.href='/facturation?tab=factures'">Factures</button>
    <button class="ptab" onclick="location.href='/facturation?tab=devis'">Devis</button>
    <button class="ptab" onclick="location.href='/facturation?tab=paiements'">Paiements</button>
    <button class="ptab" onclick="location.href='/facturation?tab=relances'">Relances</button>
    <button class="ptab" onclick="location.href='/facturation/recurring'">🔄 Récurrences</button>
    <button class="ptab" onclick="location.href='/facturation/kpi'">📊 KPI</button>
    <button class="ptab on" onclick="location.href='/facturation/pipeline'">🎯 Pipeline</button>
    <button class="ptab" onclick="location.href='/facturation/export'">📤 Export</button>
</div>

<style>
.kanban { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
.k-col { background: #f4f7f7; border-radius:10px; padding: 12px; min-height: 400px; }
.k-col-hd { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 2px solid; }
.k-col-hd h3 { margin: 0; font-size: .95rem; color: var(--navy); }
.k-col-hd .count { background: white; padding: 2px 8px; border-radius:14px; font-size: .78rem; font-weight: 600; }
.k-col-hd .total { font-size: .78rem; color: #888; margin-top: 2px; }
.k-card { background: white; border-radius: 6px; padding: 10px 12px; margin-bottom: 8px; box-shadow: 0 1px 2px rgba(0,0,0,.06); border-left: 3px solid; cursor: pointer; transition: transform .1s; }
.k-card:hover { transform: translateY(-1px); box-shadow: 0 3px 6px rgba(0,0,0,.1); }
.k-card .ref { font-weight: 600; color: var(--navy); font-size: .85rem; }
.k-card .client { color: #555; font-size: .8rem; margin-top: 2px; }
.k-card .meta { display: flex; justify-content: space-between; align-items: center; margin-top: 8px; font-size: .78rem; color: #888; }
.k-card .amount { font-weight: 600; color: var(--navy); }
.k-card .actions { display: flex; gap: 4px; margin-top: 6px; padding-top: 6px; border-top: 1px solid #eaf0f0; }
.k-card .actions a, .k-card .actions button { font-size: .72rem; padding: 3px 8px; }

.k-col-1 .k-col-hd { border-bottom-color: #999; }
.k-col-1 .k-card { border-left-color: #999; }
.k-col-2 .k-col-hd { border-bottom-color: #e0a82e; }
.k-col-2 .k-card { border-left-color: #e0a82e; }
.k-col-3 .k-col-hd { border-bottom-color: #c98a1e; }
.k-col-3 .k-card { border-left-color: #c98a1e; }
.k-col-4 .k-col-hd { border-bottom-color: #15663f; }
.k-col-4 .k-card { border-left-color: #15663f; }

.empty { color: #888; font-style: italic; font-size: .85rem; text-align: center; padding: 20px 10px; }
.late { background: #fce9e7; border-left-color: #e0564a !important; }
</style>

<div class="kanban">

    <!-- Col 1 : Devis brouillons -->
    <div class="k-col k-col-1">
        <div class="k-col-hd">
            <div>
                <h3>📋 Devis brouillon</h3>
                <div class="total"><?= formatMoney($stats['draft_total']) ?></div>
            </div>
            <span class="count"><?= (int)$stats['draft_count'] ?></span>
        </div>
        <?php if (empty($quotesDraft)): ?>
        <div class="empty">Aucun devis brouillon</div>
        <?php else: ?>
            <?php foreach ($quotesDraft as $q): ?>
            <div class="k-card" onclick="location.href='/facturation/show-quote?id=<?= (int)$q['id'] ?>'">
                <div class="ref"><?= e($q['ref']) ?></div>
                <div class="client"><?= e($q['client_name'] ?? '-') ?></div>
                <div class="meta">
                    <span><?= formatDate($q['date_emission']) ?></span>
                    <span class="amount"><?= formatMoney($q['total_ttc']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (!empty($hasMore['draft'])): ?>
            <a href="/facturation/devis?status=brouillon" class="k-col-more">
                Voir les <?= (int)$stats['draft_count'] ?> devis →
            </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Col 2 : Devis envoyés -->
    <div class="k-col k-col-2">
        <div class="k-col-hd">
            <div>
                <h3>📤 Devis envoyés</h3>
                <div class="total"><?= formatMoney($stats['sent_total']) ?></div>
            </div>
            <span class="count"><?= (int)$stats['sent_count'] ?></span>
        </div>
        <?php if (empty($quotesSent)): ?>
        <div class="empty">Aucun devis en attente</div>
        <?php else: ?>
            <?php foreach ($quotesSent as $q): ?>
            <?php
                $isExpired = !empty($q['date_validite']) && strtotime($q['date_validite']) < strtotime('today');
            ?>
            <div class="k-card <?= $isExpired ? 'late' : '' ?>" onclick="location.href='/facturation/show-quote?id=<?= (int)$q['id'] ?>'">
                <div class="ref">
                    <?= e($q['ref']) ?>
                    <?php if ($q['status'] === 'accepte'): ?>
                    <span style="background:#e6f6ef;color:#15663f;padding:1px 6px;border-radius:6px;font-size:.65rem;">Accepté</span>
                    <?php endif; ?>
                </div>
                <div class="client"><?= e($q['client_name'] ?? '-') ?></div>
                <div class="meta">
                    <span title="Validité jusqu'au"><?= formatDate($q['date_validite'] ?? $q['date_emission']) ?></span>
                    <span class="amount"><?= formatMoney($q['total_ttc']) ?></span>
                </div>
                <?php if ($q['status'] === 'accepte'): ?>
                <div class="actions">
                    <form method="POST" action="/facturation/devis/convert" style="margin:0;flex:1;"
                          onsubmit="event.stopPropagation(); return confirm('Convertir en facture ?');" onclick="event.stopPropagation()">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
                        <button type="submit" class="btn btn-xs btn-gold" style="width:100%;">→ Convertir en facture</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php if (!empty($hasMore['sent'])): ?>
            <a href="/facturation/devis?status=envoye" class="k-col-more">
                Voir les <?= (int)$stats['sent_count'] ?> devis →
            </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Col 3 : Factures à recouvrer -->
    <div class="k-col k-col-3">
        <div class="k-col-hd">
            <div>
                <h3>💼 À recouvrer</h3>
                <div class="total"><?= formatMoney($stats['recover_total']) ?></div>
            </div>
            <span class="count"><?= (int)$stats['recover_count'] ?></span>
        </div>
        <?php if (empty($invoicesToRecover)): ?>
        <div class="empty">🎉 Aucune facture en attente</div>
        <?php else: ?>
            <?php foreach ($invoicesToRecover as $inv): ?>
            <?php
                $isLate = !empty($inv['date_echeance']) && strtotime($inv['date_echeance']) < strtotime('today');
                $remaining = (float)($inv['total_net'] ?: $inv['total_ttc']) - (float)$inv['amount_paid'];
            ?>
            <div class="k-card <?= $isLate ? 'late' : '' ?>" onclick="location.href='/facturation/show?id=<?= (int)$inv['id'] ?>'">
                <div class="ref"><?= e($inv['ref']) ?></div>
                <div class="client"><?= e($inv['client_name'] ?? '-') ?></div>
                <div class="meta">
                    <span style="<?= $isLate ? 'color:#e0564a;font-weight:600;' : '' ?>">
                        <?php
                        if ($isLate) {
                            $daysLate = (strtotime('today') - strtotime($inv['date_echeance'])) / 86400;
                            echo '⚠ J+' . (int)$daysLate;
                        } else {
                            echo formatDate($inv['date_echeance']);
                        }
                        ?>
                    </span>
                    <span class="amount"><?= formatMoney($remaining) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (!empty($hasMore['recover'])): ?>
            <a href="/facturation/factures?status=impayee" class="k-col-more">
                Voir les <?= (int)$stats['recover_count'] ?> factures →
            </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Col 4 : Factures payées du mois -->
    <div class="k-col k-col-4">
        <div class="k-col-hd">
            <div>
                <h3>✅ Payées (ce mois)</h3>
                <div class="total"><?= formatMoney($stats['paid_total']) ?></div>
            </div>
            <span class="count"><?= (int)$stats['paid_count'] ?></span>
        </div>
        <?php if (empty($invoicesPaid)): ?>
        <div class="empty">Aucune facture payée ce mois</div>
        <?php else: ?>
            <?php foreach ($invoicesPaid as $inv): ?>
            <div class="k-card" onclick="location.href='/facturation/show?id=<?= (int)$inv['id'] ?>'">
                <div class="ref"><?= e($inv['ref']) ?></div>
                <div class="client"><?= e($inv['client_name'] ?? '-') ?></div>
                <div class="meta">
                    <span style="color:#15663f;">✓ <?= formatDate($inv['date_emission']) ?></span>
                    <span class="amount"><?= formatMoney($inv['total_net'] ?: $inv['total_ttc']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (!empty($hasMore['paid'])): ?>
            <a href="/facturation/factures?status=payee" class="k-col-more">
                Voir les <?= (int)$stats['paid_count'] ?> factures →
            </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.k-col-more {
    display:block;
    text-align:center;
    padding:10px 12px;
    margin-top:8px;
    background:rgba(0,0,0,.04);
    border-radius:6px;
    color:var(--navy);
    text-decoration:none;
    font-size:.82rem;
    font-weight:500;
    border:1px dashed #ccc;
    transition:all .15s ease;
}
.k-col-more:hover {
    background:var(--navy);
    color:#fff;
    border-color:var(--navy);
}
</style>
