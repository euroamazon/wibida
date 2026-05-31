<!-- Liste factures récurrentes -->
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/facturation">Facturation</a><span class="sep">/</span>
    <span class="cur">Factures récurrentes</span>
</div>

<!-- Stats -->
<div class="inv-stats">
    <div class="scard c-gold">
        <div class="sval"><?= (int)($stats['active_count'] ?? 0) ?></div>
        <div class="slbl">Modèles actifs</div>
    </div>
    <div class="scard c-warn">
        <div class="sval"><?= (int)($stats['due_count'] ?? 0) ?></div>
        <div class="slbl">À générer aujourd'hui</div>
    </div>
    <div class="scard c-ok">
        <div class="sval"><?= (int)($stats['total_invoices_generated'] ?? 0) ?></div>
        <div class="slbl">Factures générées</div>
    </div>
    <div class="scard c-bad">
        <div class="sval"><?= (int)($stats['total'] ?? 0) ?></div>
        <div class="slbl">Modèles total</div>
    </div>
</div>

<!-- Onglets facturation -->
<div class="ptabs">
    <button class="ptab" onclick="location.href='/facturation?tab=factures'">Factures</button>
    <button class="ptab" onclick="location.href='/facturation?tab=devis'">Devis</button>
    <button class="ptab" onclick="location.href='/facturation?tab=paiements'">Paiements</button>
    <button class="ptab" onclick="location.href='/facturation?tab=relances'">Relances</button>
    <button class="ptab on" onclick="location.href='/facturation/recurring'">🔄 Récurrences</button>
    <button class="ptab" onclick="location.href='/facturation/kpi'">📊 KPI</button>
    <button class="ptab" onclick="location.href='/facturation/pipeline'">🎯 Pipeline</button>
    <button class="ptab" onclick="location.href='/facturation/export'">📤 Export</button>
</div>

<!-- Toolbar -->
<form method="GET" action="/facturation/recurring" class="fbar">
    <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="Nom, client..." class="finput">
    <select name="status" class="fsel">
        <option value="">Tous statuts</option>
        <option value="active" <?= ($statusFilter ?? '') === 'active' ? 'selected' : '' ?>>Actifs uniquement</option>
        <option value="paused" <?= ($statusFilter ?? '') === 'paused' ? 'selected' : '' ?>>En pause uniquement</option>
    </select>
    <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
    <?php if (!empty($search) || !empty($statusFilter)): ?>
    <a href="/facturation/recurring" class="btn btn-sm btn-out">Reset</a>
    <?php endif; ?>
    <?php if (userCan('facturation', 'create')): ?>
    <a href="/facturation/recurring/create" class="btn btn-navy" style="margin-left:auto;">+ Nouveau modèle</a>
    <?php endif; ?>
</form>

<div class="card-flush">
    <?php if (empty($models)): ?>
    <div class="empty-state">
        <p>Aucun modèle récurrent configuré.</p>
        <p style="font-size:.88rem;color:#888;">Créez un modèle pour générer automatiquement des factures à intervalles réguliers (loyer, abonnement, honoraires mensuels, etc.).</p>
    </div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Client</th>
                <th>Fréquence</th>
                <th>Prochaine</th>
                <th>Fin</th>
                <th class="text-center">Générées</th>
                <th>Statut</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($models as $m): ?>
            <?php
                $isOverdue = $m['is_active'] && strtotime($m['next_run_date']) < strtotime('today');
            ?>
            <tr>
                <td>
                    <a href="/facturation/recurring/edit?id=<?= (int)$m['id'] ?>" style="font-weight:600;color:var(--navy);"><?= e($m['name']) ?></a>
                    <?php if (!empty($m['object_text'])): ?>
                    <div style="font-size:.78rem;color:#888;"><?= e(mb_strimwidth($m['object_text'], 0, 50, '…')) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= e($m['client_name'] ?? '-') ?></td>
                <td><?= e(RecurringEngine::frequencyLabel($m['frequency'], (int)$m['interval_value'])) ?></td>
                <td>
                    <?= formatDate($m['next_run_date']) ?>
                    <?php if ($isOverdue): ?>
                    <span style="color:#e0564a;font-size:.75rem;display:block;">⚠ En retard</span>
                    <?php endif; ?>
                </td>
                <td><?= $m['end_date'] ? formatDate($m['end_date']) : '<span style="color:#888;">∞</span>' ?></td>
                <td class="text-center">
                    <strong><?= (int)$m['total_generated'] ?></strong>
                    <?php if (!empty($m['last_generated_invoice_id'])): ?>
                    <div style="font-size:.7rem;">
                        <a href="/facturation/show?id=<?= (int)$m['last_generated_invoice_id'] ?>" style="color:#888;">dernière →</a>
                    </div>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($m['is_active']): ?>
                    <span style="background:#e6f6ef;color:#15663f;padding:3px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">Actif</span>
                    <?php else: ?>
                    <span style="background:#eaf0f0;color:#666;padding:3px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">⏸ En pause</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="/facturation/recurring/edit?id=<?= (int)$m['id'] ?>" class="btn btn-xs btn-out">Modifier</a>
                    <?php if (userCan('facturation', 'edit')): ?>
                    <form method="POST" action="/facturation/recurring/toggle" style="display:inline;">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                        <button type="submit" class="btn btn-xs btn-out" style="<?= $m['is_active'] ? 'color:#c98a1e;border-color:#c98a1e;' : 'color:#15663f;border-color:#15663f;' ?>">
                            <?= $m['is_active'] ? '⏸ Pause' : '▶ Reprendre' ?>
                        </button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?= (isset($pagination) && is_object($pagination)) ? $pagination->render() : '' ?>
