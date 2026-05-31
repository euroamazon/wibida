<?php
/**
 * Vue : Fiche fiscale d'un client.
 * Variables : $client, $clientObligations, $catalog, $collaborators, $instances
 */

$categoryColors = TaxObligationService::CATEGORIES;
$statusMeta = TaxObligationService::STATUSES;
$frequencies = TaxObligationService::FREQUENCIES;

// Map des obligations actives par ID pour vérif rapide
$activeMap = [];
foreach ($clientObligations as $co) {
    if (!empty($co['is_active'])) $activeMap[(int)$co['obligation_id']] = $co;
}
?>

<style>
.fcd-wrap { max-width: 1300px; margin: 0 auto; }

.fcd-back { display: inline-flex; align-items: center; gap: 6px; color: #7e9094; text-decoration: none; font-size: .85rem; margin-bottom: 12px; }
.fcd-back:hover { color: #155059; }

.fcd-header {
    background: linear-gradient(135deg, #0b2b2f 0%, #155059 100%);
    color: #fff; padding: 18px 24px; border-radius: 14px;
    margin-bottom: 18px; box-shadow: 0 4px 14px rgba(15,28,79,.18);
    display: flex; justify-content: space-between; align-items: center;
    flex-wrap: wrap; gap: 14px;
}
.fcd-header h1 { margin: 0 0 2px; color: #fff; font-size: 1.4rem; }
.fcd-header .sub { font-size: .82rem; opacity: .85; display: flex; gap: 12px; flex-wrap: wrap; margin-top: 4px; }

.fcd-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 14px; }
@media (max-width: 1100px) { .fcd-grid { grid-template-columns: 1fr; } }

.fcd-card {
    background: #fff; border-radius:14px; padding: 18px 22px;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.fcd-card h3 {
    margin: 0 0 14px; color: #155059; font-size: 1rem; font-weight: 700;
    display: flex; align-items: center; gap: 6px;
    padding-bottom: 10px; border-bottom: 2px solid #eaf0f0;
}

/* Liste obligations actives */
.obl-row {
    display: grid;
    grid-template-columns: auto 1fr auto auto;
    gap: 10px; align-items: center;
    padding: 10px 12px; margin-bottom: 6px;
    border-radius:10px;
    background: #f4f7f7;
    border-left: 4px solid var(--c, #155059);
    transition: all .12s;
}
.obl-row:hover { background: #eaf0f0; transform: translateX(2px); }
.obl-row .icn { font-size: 1.2rem; }
.obl-row .info { min-width: 0; }
.obl-row .info .name { font-weight: 700; color: #0b2b2f; font-size: .88rem; }
.obl-row .info .meta { font-size: .74rem; color: #7e9094; margin-top: 2px; }
.obl-row .who { font-size: .76rem; color: #5a6b6e; }
.obl-row .who .you { background: #ece1f9; color: #7a5bd6; padding: 1px 7px; border-radius: 10px; font-weight: 600; font-size: .72rem; }

.obl-row form { display: inline; }
.obl-row .btn-x {
    background: #fce9e7; color: #c0392b; border: 0;
    padding: 5px 9px; border-radius:6px; cursor: pointer; font-size: .72rem; font-weight: 700;
    transition: all .12s;
}
.obl-row .btn-x:hover { background: #e0564a; color: #fff; }

/* Section "ajouter obligation" - catégories accordion */
.add-cat {
    border: 1px solid #dde6e6;
    border-radius:10px;
    margin-bottom: 8px;
    overflow: hidden;
}
.add-cat-head {
    display: flex; justify-content: space-between; align-items: center;
    padding: 10px 14px; background: #f4f7f7; cursor: pointer; user-select: none;
    transition: background .15s;
}
.add-cat-head:hover { background: #eaf0f0; }
.add-cat-title { font-weight: 700; font-size: .88rem; }
.add-cat-arrow { transition: transform .2s; }
.add-cat.open .add-cat-arrow { transform: rotate(90deg); }
.add-cat-body { display: none; padding: 10px 14px; background: #fff; border-top: 1px solid #dde6e6; }
.add-cat.open .add-cat-body { display: block; }

.add-obl-row {
    display: grid;
    grid-template-columns: auto 1fr auto;
    gap: 10px; align-items: center;
    padding: 8px 0; border-bottom: 1px dashed #eaf0f0;
}
.add-obl-row:last-child { border-bottom: 0; }
.add-obl-row.assigned { opacity: .5; }
.add-obl-row .icn { font-size: 1.1rem; }
.add-obl-row .nm { font-weight: 600; color: #0b2b2f; font-size: .85rem; line-height: 1.3; }
.add-obl-row .desc { font-size: .73rem; color: #9aa9ab; margin-top: 1px; }
.add-obl-row .btn-add {
    background: #e0a82e; color: #fff; border: 0;
    padding: 5px 11px; border-radius:6px; cursor: pointer; font-size: .76rem; font-weight: 700;
    transition: all .12s;
}
.add-obl-row .btn-add:hover { background: #c98a1e; }
.add-obl-row .btn-add:disabled, .add-obl-row .btn-add.disabled { background: #e6f6ef; color: #15663f; cursor: default; }

/* Échéances futures */
.inst-row-mini {
    display: grid; grid-template-columns: auto 1fr auto auto;
    gap: 10px; align-items: center;
    padding: 8px 10px; margin-bottom: 5px; border-radius: 6px;
    background: #f4f7f7; font-size: .82rem;
    border-left: 3px solid var(--c, #155059);
}
.inst-row-mini .ico { font-size: 1rem; }
.inst-row-mini .name { font-weight: 600; color: #0b2b2f; }
.inst-row-mini .period { font-size: .7rem; color: #7e9094; }
.inst-row-mini .date { font-size: .76rem; color: #5a6b6e; white-space: nowrap; }
.inst-row-mini .status-pill {
    padding: 1px 8px; border-radius: 10px; font-size: .68rem; font-weight: 700;
}

.fcd-empty {
    padding: 30px 20px; text-align: center; color: #9aa9ab;
}
.fcd-empty .icn { font-size: 2.5rem; opacity: .4; margin-bottom: 8px; }
</style>

<div class="fcd-wrap">

<a href="/fiscal/clients" class="fcd-back">← Retour à la vue clients</a>

<div class="fcd-header">
    <div>
        <h1>🏢 <?= e($client['name']) ?></h1>
        <div class="sub">
            <?php if (!empty($client['email'])): ?><span>📧 <?= e($client['email']) ?></span><?php endif; ?>
            <?php if (!empty($client['phone'])): ?><span>📞 <?= e($client['phone']) ?></span><?php endif; ?>
            <span>📋 <?= count($activeMap) ?> obligation(s) active(s)</span>
        </div>
    </div>
    <div>
        <a href="/clients?id=<?= (int)$client['id'] ?>" style="background:rgba(255,255,255,.12);color:#fff;padding:8px 14px;border-radius:10px;text-decoration:none;font-weight:600;font-size:.85rem;backdrop-filter:blur(6px);">📁 Fiche client complète</a>
    </div>
</div>

<div class="fcd-grid">
    <!-- Colonne 1 : Obligations actives -->
    <div>
        <div class="fcd-card">
            <h3>✅ Obligations affectées <span style="font-weight:500;color:#9aa9ab;font-size:.78rem;">(<?= count($activeMap) ?>)</span></h3>

            <?php if (empty($activeMap)): ?>
            <div class="fcd-empty">
                <div class="icn">📋</div>
                <div style="font-weight:700;color:#7e9094;margin-bottom:4px;">Aucune obligation</div>
                <div style="font-size:.82rem;">Sélectionne ci-contre les obligations applicables à ce client.</div>
            </div>
            <?php else: foreach ($clientObligations as $co):
                if (empty($co['is_active'])) continue;
                $color = $co['color'] ?? '#155059';
                $assignee = trim(($co['first_name'] ?? '') . ' ' . ($co['last_name'] ?? ''));
            ?>
            <div class="obl-row" style="--c:<?= e($color) ?>;">
                <div class="icn"><?= e($co['icon'] ?? '📋') ?></div>
                <div class="info">
                    <div class="name"><?= e($co['obligation_name']) ?></div>
                    <div class="meta">
                        <?= e($frequencies[$co['frequency']] ?? $co['frequency']) ?>
                        <?php if (!empty($co['lead_days'])): ?>
                        · 🔔 J-<?= (int)$co['lead_days'] ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="who">
                    <?php if ($assignee): ?>
                    👤 <?= e($assignee) ?>
                    <?php else: ?>
                    <span style="color:#9aa9ab;">Non assigné</span>
                    <?php endif; ?>
                </div>
                <form method="POST" action="/fiscal/client/unassign" onsubmit="return confirm('Retirer cette obligation ?\n\n<?= e(addslashes($co['obligation_name'])) ?>');">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="client_id" value="<?= (int)$client['id'] ?>">
                    <input type="hidden" name="obligation_id" value="<?= (int)$co['obligation_id'] ?>">
                    <button type="submit" class="btn-x" title="Retirer">✕</button>
                </form>
            </div>
            <?php endforeach; endif; ?>
        </div>

        <!-- Échéances futures de ce client -->
        <?php if (!empty($instances)): ?>
        <div class="fcd-card" style="margin-top:14px;">
            <h3>⏰ Échéances <span style="font-weight:500;color:#9aa9ab;font-size:.78rem;">(<?= count($instances) ?>)</span></h3>
            <?php foreach ($instances as $i):
                $color = $i['color'] ?? '#155059';
                $sm = $statusMeta[$i['status']] ?? $statusMeta['pending'];
            ?>
            <div class="inst-row-mini" style="--c:<?= e($color) ?>;">
                <div class="ico"><?= e($i['icon'] ?? '📋') ?></div>
                <div>
                    <div class="name"><?= e($i['obligation_name']) ?></div>
                    <div class="period"><?= e($i['period_label']) ?></div>
                </div>
                <div class="date"><?= e(date('d/m/Y', strtotime($i['due_date']))) ?></div>
                <span class="status-pill" style="background:<?= e($sm['bg']) ?>;color:<?= e($sm['color']) ?>;">
                    <?= e($sm['icon']) ?> <?= e($sm['label']) ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Colonne 2 : Catalogue à ajouter -->
    <div>
        <div class="fcd-card">
            <h3>➕ Ajouter une obligation</h3>
            <p style="font-size:.82rem;color:#7e9094;margin:0 0 10px;line-height:1.4;">Clique sur ➕ pour affecter une obligation à ce client.</p>

            <?php foreach ($catalog as $catKey => $obls):
                $cat = $categoryColors[$catKey] ?? ['icon' => '📋', 'color' => '#155059', 'label' => $catKey];
                // Compter combien sont déjà affectées
                $catAssigned = 0;
                foreach ($obls as $o) if (isset($activeMap[(int)$o['id']])) $catAssigned++;
                $isOpen = $catAssigned < count($obls); // Ouvert si encore des obligations à ajouter
            ?>
            <div class="add-cat <?= $isOpen ? 'open' : '' ?>" style="border-left:4px solid <?= e($cat['color']) ?>;">
                <div class="add-cat-head" onclick="this.parentElement.classList.toggle('open');">
                    <span class="add-cat-title" style="color:<?= e($cat['color']) ?>;">
                        <?= e($cat['icon']) ?> <?= e($cat['label']) ?>
                        <span style="font-weight:500;color:#9aa9ab;font-size:.78rem;">(<?= $catAssigned ?>/<?= count($obls) ?>)</span>
                    </span>
                    <span class="add-cat-arrow">▶</span>
                </div>
                <div class="add-cat-body">
                    <?php foreach ($obls as $o):
                        $isAssigned = isset($activeMap[(int)$o['id']]);
                    ?>
                    <div class="add-obl-row <?= $isAssigned ? 'assigned' : '' ?>">
                        <span class="icn"><?= e($o['icon'] ?? '📋') ?></span>
                        <div>
                            <div class="nm"><?= e($o['name']) ?></div>
                            <div class="desc"><?= e($frequencies[$o['frequency']] ?? '') ?> · J-<?= (int)$o['default_lead_days'] ?></div>
                        </div>
                        <?php if ($isAssigned): ?>
                        <button class="btn-add disabled" disabled>✓ Affectée</button>
                        <?php else: ?>
                        <button type="button" class="btn-add"
                                onclick="openAssignModal(<?= (int)$o['id'] ?>, '<?= e(addslashes($o['name'])) ?>');">
                            ➕
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal d'affectation -->
<div id="assign-modal" style="display:none;position:fixed;inset:0;background:rgba(15,28,79,.6);z-index:1000;align-items:center;justify-content:center;backdrop-filter:blur(4px);">
    <div style="background:#fff;border-radius:14px;max-width:520px;width:92%;box-shadow:0 10px 40px rgba(0,0,0,.3);">
        <form method="POST" action="/fiscal/client/assign">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="client_id" value="<?= (int)$client['id'] ?>">
            <input type="hidden" name="obligation_id" id="modal-obligation-id">

            <div style="padding:18px 24px;border-bottom:1px solid #dde6e6;display:flex;justify-content:space-between;align-items:center;">
                <h2 style="margin:0;color:#155059;font-size:1.1rem;">➕ Affecter <span id="modal-obl-name" style="color:#e0a82e;"></span></h2>
                <button type="button" onclick="document.getElementById('assign-modal').style.display='none';" style="background:none;border:0;font-size:1.4rem;cursor:pointer;color:#9aa9ab;">&times;</button>
            </div>
            <div style="padding:18px 24px;">
                <div style="margin-bottom:14px;">
                    <label style="font-size:.82rem;color:#5a6b6e;font-weight:600;display:block;margin-bottom:5px;">👤 Collaborateur en charge (optionnel)</label>
                    <select name="assigned_to" style="width:100%;padding:8px 11px;border:1px solid #b6c4c4;border-radius:6px;">
                        <option value="">— Non assigné —</option>
                        <?php foreach ($collaborators as $u):
                            $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: $u['email'];
                            $role = ucfirst((string)($u['role_name'] ?? ''));
                        ?>
                        <option value="<?= (int)$u['id'] ?>"><?= e($name) ?> <?= $role ? '(' . e($role) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">
                    <div>
                        <label style="font-size:.82rem;color:#5a6b6e;font-weight:600;display:block;margin-bottom:5px;">📅 Date début</label>
                        <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" style="width:100%;padding:8px 11px;border:1px solid #b6c4c4;border-radius:6px;">
                    </div>
                    <div>
                        <label style="font-size:.82rem;color:#5a6b6e;font-weight:600;display:block;margin-bottom:5px;">🔔 Alerte (jours avant)</label>
                        <input type="number" name="lead_days" min="0" max="60" placeholder="défaut" style="width:100%;padding:8px 11px;border:1px solid #b6c4c4;border-radius:6px;">
                    </div>
                </div>
                <div>
                    <label style="font-size:.82rem;color:#5a6b6e;font-weight:600;display:block;margin-bottom:5px;">📝 Notes (optionnel)</label>
                    <textarea name="notes" rows="2" placeholder="Spécificités, régime particulier, etc." style="width:100%;padding:8px 11px;border:1px solid #b6c4c4;border-radius:6px;resize:vertical;"></textarea>
                </div>
            </div>
            <div style="padding:14px 24px;border-top:1px solid #dde6e6;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" onclick="document.getElementById('assign-modal').style.display='none';" style="padding:8px 16px;background:#fff;border:1px solid #b6c4c4;color:#5a6b6e;border-radius:6px;cursor:pointer;font-weight:600;">Annuler</button>
                <button type="submit" style="padding:8px 16px;background:#e0a82e;color:#fff;border:0;border-radius:6px;cursor:pointer;font-weight:700;">✓ Affecter</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAssignModal(obligationId, obligationName) {
    document.getElementById('modal-obligation-id').value = obligationId;
    document.getElementById('modal-obl-name').textContent = obligationName;
    document.getElementById('assign-modal').style.display = 'flex';
}
</script>

</div>
