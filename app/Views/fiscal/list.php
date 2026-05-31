<?php
/**
 * Vue : Liste à faire / fait avec filtres et bulk actions (Lot 3).
 * Variables : $instances, $statusCounts, $collaborators, $clients, $catalog, $filters
 */

$statusMeta = TaxObligationService::STATUSES;
$categoryColors = TaxObligationService::CATEGORIES;

$selectedStatuses = (array)($_GET['status'] ?? ['pending', 'in_progress', 'late']);
?>

<style>
.flist-wrap { max-width: 1500px; margin: 0 auto; }

.flist-header {
    background: linear-gradient(135deg, #0b2b2f 0%, #155059 100%);
    color: #fff; padding: 18px 24px; border-radius: 14px; margin-bottom: 14px;
    display: flex; justify-content: space-between; align-items: center;
    flex-wrap: wrap; gap: 14px; box-shadow: 0 4px 14px rgba(15,28,79,.18);
}
.flist-header h1 { margin: 0 0 2px; color: #fff; font-size: 1.35rem; }
.flist-header .sub { font-size: .82rem; opacity: .85; }

.flist-tabs { display: flex; gap: 4px; background: #fff; border-radius: 10px; padding: 4px; box-shadow: 0 2px 6px rgba(0,0,0,.05); margin-bottom: 12px; }
.flist-tabs a { flex: 1; text-align: center; padding: 9px 14px; border-radius:10px; text-decoration: none; font-size: .85rem; font-weight: 600; color: #7e9094; transition: all .15s; }
.flist-tabs a.active { background: linear-gradient(135deg, #155059 0%, #155059 100%); color: #fff; }
.flist-tabs a:not(.active):hover { background: #eaf0f0; color: #155059; }

/* Status pills */
.status-bar { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px; }
.status-pill {
    background: #fff; border: 2px solid #dde6e6;
    padding: 6px 13px; border-radius:14px;
    font-size: .82rem; font-weight: 600; color: #5a6b6e;
    cursor: pointer; transition: all .15s; user-select: none;
    display: inline-flex; align-items: center; gap: 4px;
}
.status-pill:hover { border-color: #b6c4c4; }
.status-pill.active { color: #fff; }
.status-pill.active.pending      { background: #7e9094; border-color: #7e9094; }
.status-pill.active.in_progress  { background: #155059; border-color: #155059; }
.status-pill.active.done         { background: #1f9d6b; border-color: #1f9d6b; }
.status-pill.active.late         { background: #e0564a; border-color: #e0564a; }
.status-pill.active.postponed    { background: #e0a82e; border-color: #e0a82e; }
.status-pill .count {
    background: rgba(255,255,255,.25);
    padding: 1px 7px; border-radius: 10px; font-size: .72rem;
}
.status-pill:not(.active) .count { background: #eaf0f0; color: #5a6b6e; }

/* Filters */
.flist-filters {
    background: #fff; border-radius: 10px; padding: 12px 16px;
    margin-bottom: 12px; display: flex; gap: 10px; flex-wrap: wrap; align-items: end;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.flist-filters .fg label { font-size: .7rem; color: #7e9094; font-weight: 700; display: block; margin-bottom: 3px; text-transform: uppercase; letter-spacing: .03em; }
.flist-filters .fg input, .flist-filters .fg select { padding: 7px 11px; border: 1px solid #b6c4c4; border-radius: 6px; font-size: .82rem; min-width: 130px; }
.flist-filters .fg.large input { min-width: 200px; }

/* Bulk actions bar */
.bulk-bar {
    background: linear-gradient(135deg, #e0a82e 0%, #c98a1e 100%);
    color: #fff; padding: 10px 16px; border-radius: 10px;
    margin-bottom: 12px; display: none; align-items: center;
    gap: 10px; flex-wrap: wrap;
    box-shadow: 0 4px 14px rgba(212,175,55,.3);
}
.bulk-bar.visible { display: flex; }
.bulk-bar .count { font-weight: 700; font-size: .9rem; }
.bulk-bar form { display: inline-flex; gap: 4px; align-items: center; }
.bulk-bar select { padding: 5px 10px; border: 0; border-radius:6px; font-size: .82rem; }
.bulk-bar button { background: #fff; color: #e0a82e; border: 0; padding: 6px 12px; border-radius:6px; font-weight: 700; cursor: pointer; font-size: .82rem; }
.bulk-bar button:hover { background: #fdf3dd; }

/* Table */
.flist-table-wrap {
    background: #fff; border-radius:14px; overflow: auto;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
}
.flist-table { width: 100%; border-collapse: collapse; font-size: .85rem; min-width: 900px; }
.flist-table th {
    background: #f4f7f7; padding: 10px 12px; text-align: left;
    font-size: .68rem; color: #5a6b6e; text-transform: uppercase;
    font-weight: 700; letter-spacing: .03em;
    border-bottom: 2px solid #dde6e6;
    position: sticky; top: 0; z-index: 1;
}
.flist-table td {
    padding: 10px 12px; border-bottom: 1px solid #eaf0f0;
    vertical-align: middle;
}
.flist-table tr:hover td { background: #f4f7f7; }
.flist-table tr.selected td { background: #fdf3dd; }

.cell-cb input[type=checkbox] { width: 16px; height: 16px; cursor: pointer; }
.cell-due { white-space: nowrap; }
.cell-due .date { font-weight: 700; color: #0b2b2f; }
.cell-due .countdown { font-size: .72rem; color: #7e9094; }
.cell-due.urgent .countdown { color: #c98a1e; font-weight: 700; }
.cell-due.late .countdown { color: #e0564a; font-weight: 700; }

.cell-obligation { font-weight: 600; color: #0b2b2f; line-height: 1.3; }
.cell-obligation .meta { font-size: .72rem; color: #9aa9ab; font-weight: 500; margin-top: 2px; }

.cell-client a { color: #155059; text-decoration: none; font-weight: 600; }
.cell-client a:hover { text-decoration: underline; }

.cell-assignee { font-size: .82rem; color: #5a6b6e; }
.cell-assignee.unassigned { color: #b6c4c4; font-style: italic; }

.cell-status .badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 2px 9px; border-radius:10px;
    font-size: .72rem; font-weight: 700;
}

.cell-actions { white-space: nowrap; text-align: right; }
.btn-act {
    padding: 4px 9px; border: 1px solid #b6c4c4; background: #fff;
    border-radius:6px; font-size: .72rem; font-weight: 600;
    cursor: pointer; text-decoration: none; color: #155059;
    display: inline-flex; align-items: center; gap: 3px;
    margin-left: 3px; transition: all .12s;
}
.btn-act:hover { background: #155059; color: #fff; border-color: #155059; }
.btn-act.done { color: #1f9d6b; border-color: #8fe0bb; }
.btn-act.done:hover { background: #1f9d6b; color: #fff; }
.btn-act.postpone { color: #c98a1e; border-color: #f2c14e; }
.btn-act.postpone:hover { background: #c98a1e; color: #fff; }

.flist-empty { padding: 50px 30px; text-align: center; color: #9aa9ab; }
.flist-empty .icn { font-size: 3rem; opacity: .4; margin-bottom: 8px; }

/* Modal */
.modal-bg {
    display: none; position: fixed; inset: 0;
    background: rgba(15,28,79,.6); z-index: 1000;
    align-items: center; justify-content: center;
    backdrop-filter: blur(4px);
}
.modal-bg.open { display: flex; }
.modal-box {
    background: #fff; border-radius: 14px; max-width: 520px; width: 92%;
    box-shadow: 0 10px 40px rgba(0,0,0,.3);
}
.modal-head { padding: 18px 24px; border-bottom: 1px solid #dde6e6; display: flex; justify-content: space-between; align-items: center; }
.modal-head h2 { margin: 0; color: #155059; font-size: 1.1rem; }
.modal-body { padding: 18px 24px; }
.modal-body .fg { margin-bottom: 12px; }
.modal-body .fg label { font-size: .78rem; color: #5a6b6e; font-weight: 600; display: block; margin-bottom: 5px; }
.modal-body .fg input, .modal-body .fg textarea, .modal-body .fg select { width: 100%; padding: 8px 11px; border: 1px solid #b6c4c4; border-radius: 6px; font-size: .85rem; }
.modal-foot { padding: 14px 24px; border-top: 1px solid #dde6e6; display: flex; justify-content: flex-end; gap: 8px; }
.modal-foot button { padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; border: 0; font-size: .85rem; }
.modal-foot .cancel { background: #fff; border: 1px solid #b6c4c4; color: #5a6b6e; }
.modal-foot .submit { background: #e0a82e; color: #fff; }
.modal-x { background: none; border: 0; font-size: 1.4rem; cursor: pointer; color: #9aa9ab; }
</style>

<div class="flist-wrap">

<!-- Header -->
<div class="flist-header">
    <div>
        <h1>📋 Liste des échéances</h1>
        <div class="sub">Pilote tes obligations au quotidien · <?= count($instances) ?> résultat(s)</div>
    </div>
</div>

<!-- Tabs -->
<div class="flist-tabs">
    <a href="/fiscal">📊 Tableau de bord</a>
    <a href="/fiscal/calendar">📅 Calendrier</a>
    <a href="/fiscal/list" class="active">📋 Liste à faire</a>
    <a href="/fiscal/clients">👥 Vue clients</a>
    <a href="/fiscal/reports">📈 Reporting</a>
</div>

<!-- Status pills -->
<form method="GET" id="filter-form">
    <?php foreach ($filters as $k => $v):
        if ($k === 'status') continue;
        if (is_array($v)) continue;
    ?>
    <input type="hidden" name="<?= e($k) ?>" value="<?= e((string)$v) ?>">
    <?php endforeach; ?>

    <div class="status-bar">
        <?php foreach ($statusMeta as $stKey => $stMeta):
            $isActive = in_array($stKey, $selectedStatuses, true);
            $count = $statusCounts[$stKey] ?? 0;
        ?>
        <label class="status-pill <?= e($stKey) ?> <?= $isActive ? 'active' : '' ?>">
            <input type="checkbox" name="status[]" value="<?= e($stKey) ?>" <?= $isActive ? 'checked' : '' ?> onchange="document.getElementById('filter-form').submit();" style="display:none;">
            <?= e($stMeta['icon']) ?> <?= e($stMeta['label']) ?>
            <span class="count"><?= (int)$count ?></span>
        </label>
        <?php endforeach; ?>
    </div>

    <!-- Filtres -->
    <div class="flist-filters">
        <div class="fg large">
            <label>🔍 Recherche</label>
            <input type="text" name="search" value="<?= e((string)($filters['search'] ?? '')) ?>" placeholder="Client, obligation...">
        </div>
        <div class="fg">
            <label>Collaborateur</label>
            <select name="assigned_to">
                <option value="0">— Tous —</option>
                <?php foreach ($collaborators as $u):
                    $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: $u['email']; ?>
                <option value="<?= (int)$u['id'] ?>" <?= (int)($filters['assigned_to'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="fg">
            <label>Client</label>
            <select name="client_id">
                <option value="0">— Tous —</option>
                <?php foreach ($clients as $cl): ?>
                <option value="<?= (int)$cl['id'] ?>" <?= (int)($filters['client_id'] ?? 0) === (int)$cl['id'] ? 'selected' : '' ?>><?= e($cl['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="fg">
            <label>Catégorie</label>
            <select name="category">
                <option value="">— Toutes —</option>
                <?php foreach ($categoryColors as $catKey => $cat): ?>
                <option value="<?= e($catKey) ?>" <?= ($filters['category'] ?? '') === $catKey ? 'selected' : '' ?>><?= e($cat['icon']) ?> <?= e($cat['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="fg">
            <label>Date de</label>
            <input type="date" name="date_from" value="<?= e((string)($filters['date_from'] ?? '')) ?>">
        </div>
        <div class="fg">
            <label>Date à</label>
            <input type="date" name="date_to" value="<?= e((string)($filters['date_to'] ?? '')) ?>">
        </div>
        <div class="fg" style="flex:0 0 auto;">
            <label>&nbsp;</label>
            <button type="submit" style="background:#e0a82e;color:#fff;border:0;padding:7px 14px;border-radius:6px;font-weight:700;cursor:pointer;">🔍 Filtrer</button>
        </div>
        <div class="fg" style="flex:0 0 auto;">
            <label>&nbsp;</label>
            <a href="/fiscal/list" style="background:#fff;border:1px solid #b6c4c4;color:#5a6b6e;padding:7px 14px;border-radius:6px;font-weight:600;text-decoration:none;display:inline-block;">✕ Reset</a>
        </div>
    </div>
</form>

<!-- Bulk action bar (apparaît si sélection) -->
<div id="bulk-bar" class="bulk-bar">
    <span class="count">📌 <span id="bulk-count">0</span> sélectionnée(s)</span>

    <form method="POST" action="/fiscal/instance/bulk-status" onsubmit="return collectIds(this);">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="instance_ids" id="bulk-ids-1">
        <select name="new_status">
            <?php foreach ($statusMeta as $stKey => $stMeta): ?>
            <option value="<?= e($stKey) ?>"><?= e($stMeta['icon']) ?> <?= e($stMeta['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Changer le statut</button>
    </form>

    <form method="POST" action="/fiscal/instance/bulk-assign" onsubmit="return collectIds(this);">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="instance_ids" id="bulk-ids-2">
        <select name="assignee_id">
            <option value="0">— Choisir —</option>
            <?php foreach ($collaborators as $u):
                $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: $u['email']; ?>
            <option value="<?= (int)$u['id'] ?>"><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Assigner</button>
    </form>
</div>

<!-- Table -->
<div class="flist-table-wrap">
    <?php if (empty($instances)): ?>
    <div class="flist-empty">
        <div class="icn">📭</div>
        <div style="font-weight:700;color:#7e9094;margin-bottom:6px;">Aucun résultat</div>
        <div style="font-size:.85rem;">Essaie de modifier les filtres ou d'inclure plus de statuts.</div>
    </div>
    <?php else: ?>
    <table class="flist-table">
        <thead>
            <tr>
                <th style="width:30px;"><input type="checkbox" id="check-all"></th>
                <th style="width:110px;">Échéance</th>
                <th>Client</th>
                <th>Obligation</th>
                <th>Période</th>
                <th>Assigné</th>
                <th style="width:120px;">Statut</th>
                <th style="width:140px; text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($instances as $i):
            $sm = $statusMeta[$i['status']] ?? $statusMeta['pending'];
            $cm = $categoryColors[$i['category']] ?? null;
            $color = $i['color'] ?? ($cm['color'] ?? '#155059');
            $days = (int)$i['days_until_due'];
            $assignee = trim(($i['first_name'] ?? '') . ' ' . ($i['last_name'] ?? ''));
            $cellDueClass = '';
            if ($i['status'] === 'late') $cellDueClass = 'late';
            elseif ($days >= 0 && $days <= 7) $cellDueClass = 'urgent';
            $countdown = '';
            if ($i['status'] === 'late') $countdown = "Retard " . abs($days) . "j";
            elseif ($days === 0) $countdown = "Aujourd'hui";
            elseif ($days === 1) $countdown = "Demain";
            elseif ($days > 0) $countdown = "J-$days";
        ?>
        <tr data-id="<?= (int)$i['id'] ?>">
            <td class="cell-cb"><input type="checkbox" class="row-cb" data-id="<?= (int)$i['id'] ?>" onclick="updateBulkBar();"></td>
            <td class="cell-due <?= e($cellDueClass) ?>">
                <div class="date"><?= e(date('d/m/Y', strtotime($i['due_date']))) ?></div>
                <?php if ($countdown): ?><div class="countdown"><?= e($countdown) ?></div><?php endif; ?>
            </td>
            <td class="cell-client">
                <a href="/fiscal/client?id=<?= (int)$i['client_id'] ?>"><?= e($i['client_name']) ?></a>
            </td>
            <td>
                <div class="cell-obligation">
                    <span style="color:<?= e($color) ?>;"><?= e($i['icon'] ?? '📋') ?></span> <?= e($i['obligation_name']) ?>
                    <div class="meta"><?= e($i['obligation_code']) ?></div>
                </div>
            </td>
            <td><code style="background:#eaf0f0;padding:1px 6px;border-radius:6px;font-size:.78rem;color:#155059;"><?= e($i['period_label']) ?></code></td>
            <td>
                <?php if ($assignee): ?>
                <span class="cell-assignee">👤 <?= e($assignee) ?></span>
                <?php else: ?>
                <span class="cell-assignee unassigned">Non assigné</span>
                <?php endif; ?>
            </td>
            <td class="cell-status">
                <span class="badge" style="background:<?= e($sm['bg']) ?>;color:<?= e($sm['color']) ?>;">
                    <?= e($sm['icon']) ?> <?= e($sm['label']) ?>
                </span>
            </td>
            <td class="cell-actions">
                <?php if ($i['status'] !== 'done'): ?>
                <button type="button" class="btn-act done" onclick="openDoneModal(<?= (int)$i['id'] ?>, '<?= e(addslashes($i['obligation_name'])) ?>');" title="Marquer comme fait">✓</button>
                <button type="button" class="btn-act postpone" onclick="openPostponeModal(<?= (int)$i['id'] ?>, '<?= e($i['due_date']) ?>');" title="Reporter">⏰</button>
                <?php endif; ?>
                <a href="/fiscal/client?id=<?= (int)$i['client_id'] ?>" class="btn-act" title="Voir client">→</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Modal "Marquer fait" -->
<div id="modal-done" class="modal-bg">
    <div class="modal-box">
        <form method="POST" action="/fiscal/instance/done">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="instance_id" id="done-instance-id">
            <div class="modal-head">
                <h2>✅ Marquer comme fait : <span id="done-obl-name" style="color:#e0a82e;"></span></h2>
                <button type="button" class="modal-x" onclick="closeModals();">&times;</button>
            </div>
            <div class="modal-body">
                <div class="fg">
                    <label>📝 Référence (n° déclaration, quittance...)</label>
                    <input type="text" name="reference" placeholder="ex: DEC-2026-001234">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div class="fg">
                        <label>💰 Montant déclaré (MAD)</label>
                        <input type="number" name="amount_declared" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <div class="fg">
                        <label>💵 Montant payé (MAD)</label>
                        <input type="number" name="amount_paid" step="0.01" min="0" placeholder="0.00">
                    </div>
                </div>
                <div class="fg">
                    <label>📋 Notes (optionnel)</label>
                    <textarea name="notes" rows="2" placeholder="Remarques particulières..."></textarea>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="cancel" onclick="closeModals();">Annuler</button>
                <button type="submit" class="submit">✓ Marquer fait</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal "Reporter" -->
<div id="modal-postpone" class="modal-bg">
    <div class="modal-box">
        <form method="POST" action="/fiscal/instance/postpone">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="instance_id" id="postpone-instance-id">
            <div class="modal-head">
                <h2>⏰ Reporter l'échéance</h2>
                <button type="button" class="modal-x" onclick="closeModals();">&times;</button>
            </div>
            <div class="modal-body">
                <div class="fg">
                    <label>📅 Nouvelle date butoir</label>
                    <input type="date" name="new_due_date" id="postpone-date" required min="<?= e(date('Y-m-d')) ?>">
                </div>
                <div class="fg">
                    <label>📝 Motif du report (optionnel)</label>
                    <textarea name="reason" rows="2" placeholder="ex: Demande client, complément doc..."></textarea>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="cancel" onclick="closeModals();">Annuler</button>
                <button type="submit" class="submit">⏰ Reporter</button>
            </div>
        </form>
    </div>
</div>

<script>
// Sélection en masse
document.getElementById('check-all')?.addEventListener('change', function() {
    document.querySelectorAll('.row-cb').forEach(cb => cb.checked = this.checked);
    updateBulkBar();
});

function updateBulkBar() {
    const checked = document.querySelectorAll('.row-cb:checked');
    const bar = document.getElementById('bulk-bar');
    document.getElementById('bulk-count').textContent = checked.length;
    bar.classList.toggle('visible', checked.length > 0);
    document.querySelectorAll('.flist-table tbody tr').forEach(tr => {
        const cb = tr.querySelector('.row-cb');
        tr.classList.toggle('selected', cb && cb.checked);
    });
}

function collectIds(form) {
    const ids = Array.from(document.querySelectorAll('.row-cb:checked')).map(cb => cb.dataset.id);
    if (ids.length === 0) {
        alert('Aucune ligne sélectionnée.');
        return false;
    }
    // On ne peut pas mettre un array directement dans un <input>, on transforme
    const idsField = form.querySelector('input[name="instance_ids"]');
    idsField.removeAttribute('name');
    // Créer plusieurs hidden fields
    document.querySelectorAll(`input[name="instance_ids[]"]`).forEach(el => el.remove());
    ids.forEach(id => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'instance_ids[]';
        inp.value = id;
        form.appendChild(inp);
    });
    return confirm(`Confirmer l'action sur ${ids.length} échéance(s) ?`);
}

function openDoneModal(id, name) {
    document.getElementById('done-instance-id').value = id;
    document.getElementById('done-obl-name').textContent = name;
    document.getElementById('modal-done').classList.add('open');
}

function openPostponeModal(id, currentDate) {
    document.getElementById('postpone-instance-id').value = id;
    // Suggérer +7 jours
    const d = new Date(currentDate);
    d.setDate(d.getDate() + 7);
    document.getElementById('postpone-date').value = d.toISOString().split('T')[0];
    document.getElementById('modal-postpone').classList.add('open');
}

function closeModals() {
    document.querySelectorAll('.modal-bg').forEach(m => m.classList.remove('open'));
}
</script>

</div>
