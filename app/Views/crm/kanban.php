<!-- CRM Kanban -->
<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$money = fn($v) => number_format((float)$v, 0, ',', ' ');
?>

<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/crm">CRM</a><span class="sep">/</span>
    <span class="cur">Pipeline</span>
</div>

<!-- Header avec switch view -->
<div style="background:linear-gradient(135deg,#155059 0%,#22808f 100%); color:#fff; padding:20px 26px; border-radius:14px; margin-bottom:18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
    <div>
        <h1 style="margin:0 0 4px 0; font-size:1.4rem;">🎯 Pipeline commercial</h1>
        <p style="margin:0; opacity:.85; font-size:.88rem;"><?= (int)$stats['total'] ?> prospects · <?= $money($stats['ca_potentiel']) ?> MAD de CA potentiel</p>
    </div>
    <div style="display:flex; gap:8px;">
        <a href="/crm?view=list" style="background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.3); color:#fff; padding:7px 14px; border-radius:6px; text-decoration:none; font-size:.85rem;">📋 Vue liste</a>
        <a href="/crm?view=kanban" style="background:rgba(255,255,255,.3); border:1px solid rgba(255,255,255,.5); color:#fff; padding:7px 14px; border-radius:6px; text-decoration:none; font-size:.85rem; font-weight:600;">🎯 Vue kanban</a>
        <?php if (userCan('crm', 'create')): ?>
            <button class="btn btn-gold" data-modal="m-new-prospect" style="font-size:.85rem;">+ Nouveau prospect</button>
        <?php endif; ?>
    </div>
</div>

<!-- KPIs commerciaux -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:12px; margin-bottom:18px;">
    <div style="background:#fff; padding:14px 18px; border-radius:10px; border-left:4px solid #7e9094;">
        <div style="font-size:.72rem; color:#7e9094; text-transform:uppercase; font-weight:600; letter-spacing:.5px;">Taux conversion</div>
        <div style="font-size:1.5rem; font-weight:700; color:#155059;"><?= number_format($stats['taux_conversion'], 1, ',', ' ') ?>%</div>
        <div style="font-size:.72rem; color:#7e9094;"><?= (int)$stats['gagnes'] ?> gagnés / <?= (int)$stats['perdus'] ?> perdus</div>
    </div>
    <div style="background:#fff; padding:14px 18px; border-radius:10px; border-left:4px solid #1f9d6b;">
        <div style="font-size:.72rem; color:#7e9094; text-transform:uppercase; font-weight:600; letter-spacing:.5px;">CA gagné</div>
        <div style="font-size:1.5rem; font-weight:700; color:#1f9d6b;"><?= $money($stats['ca_gagne']) ?></div>
        <div style="font-size:.72rem; color:#7e9094;">MAD signés</div>
    </div>
    <div style="background:#fff; padding:14px 18px; border-radius:10px; border-left:4px solid #e0a82e;">
        <div style="font-size:.72rem; color:#7e9094; text-transform:uppercase; font-weight:600; letter-spacing:.5px;">CA potentiel</div>
        <div style="font-size:1.5rem; font-weight:700; color:#e0a82e;"><?= $money($stats['ca_potentiel']) ?></div>
        <div style="font-size:.72rem; color:#7e9094;">MAD en cours</div>
    </div>
    <div style="background:#fff; padding:14px 18px; border-radius:10px; border-left:4px solid #2d7fb8;">
        <div style="font-size:.72rem; color:#7e9094; text-transform:uppercase; font-weight:600; letter-spacing:.5px;">Cycle moyen</div>
        <div style="font-size:1.5rem; font-weight:700; color:#2d7fb8;"><?= (int)$stats['avg_cycle_days'] ?>j</div>
        <div style="font-size:.72rem; color:#7e9094;">prospect → gagné</div>
    </div>
    <?php if ($stats['silencieux'] > 0): ?>
    <div style="background:#fff; padding:14px 18px; border-radius:10px; border-left:4px solid #e0564a;">
        <div style="font-size:.72rem; color:#7e9094; text-transform:uppercase; font-weight:600; letter-spacing:.5px;">⚠️ Silencieux</div>
        <div style="font-size:1.5rem; font-weight:700; color:#e0564a;"><?= (int)$stats['silencieux'] ?></div>
        <div style="font-size:.72rem; color:#7e9094;">sans contact >30j</div>
    </div>
    <?php endif; ?>
</div>

<!-- Filtres -->
<form method="GET" action="/crm" style="display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap;">
    <input type="hidden" name="view" value="kanban">
    <input type="text" name="search" value="<?= $h($_GET['search'] ?? '') ?>" placeholder="🔍 Rechercher société, nom, email…" style="flex:1; min-width:200px; padding:8px 12px; border:1px solid #c4d0d0; border-radius:6px;">
    <select name="assigned_to" style="padding:8px 12px; border:1px solid #c4d0d0; border-radius:6px;">
        <option value="">Tous les commerciaux</option>
        <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= ((int)($_GET['assigned_to'] ?? 0) === (int)$u['id']) ? 'selected' : '' ?>><?= $h($u['first_name']) ?> <?= $h($u['last_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-navy">Filtrer</button>
</form>

<!-- Le KANBAN -->
<div id="kanban-board" style="display:flex; gap:12px; overflow-x:auto; padding-bottom:20px; min-height:500px; -webkit-overflow-scrolling:touch;">
    <?php foreach ($columns as $statusKey => $col):
        $meta = $col['meta'];
        $count = count($col['items']);
    ?>
    <div class="kb-column" data-status="<?= $h($statusKey) ?>" style="flex:0 0 290px; background:#f3f4f6; border-radius:10px; padding:12px; display:flex; flex-direction:column;">
        <!-- Column header -->
        <div style="padding:6px 8px 12px 8px; border-bottom:2px solid <?= $h($meta['color']) ?>; margin-bottom:10px;">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; color:<?= $h($meta['color']) ?>; font-size:.9rem; text-transform:uppercase; letter-spacing:.5px; font-weight:700;">
                    <?= $h($meta['label']) ?>
                </h3>
                <span style="background:<?= $h($meta['color']) ?>; color:#fff; padding:2px 8px; border-radius:10px; font-size:.7rem; font-weight:700;"><?= $count ?></span>
            </div>
            <?php if ($col['total_value'] > 0): ?>
            <div style="font-size:.72rem; color:#7e9094; margin-top:3px;"><?= $money($col['total_value']) ?> MAD</div>
            <?php endif; ?>
        </div>

        <!-- Cards (drop zone) -->
        <div class="kb-cards" data-status="<?= $h($statusKey) ?>" style="flex:1; min-height:200px;">
            <?php foreach ($col['items'] as $p): ?>
                <div class="kb-card" draggable="true" data-id="<?= (int)$p['id'] ?>"
                     style="background:#fff; border-radius:10px; padding:10px 12px; margin-bottom:8px; cursor:move; box-shadow:0 1px 2px rgba(0,0,0,.05); transition:transform .15s, box-shadow .15s; border-left:3px solid <?= $h($meta['color']) ?>;">
                    <a href="/crm/show?id=<?= (int)$p['id'] ?>" style="text-decoration:none; color:inherit; display:block;">
                        <div style="font-weight:600; color:#155059; font-size:.88rem; margin-bottom:2px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                            <?= $h($p['company'] ?: $p['name'] ?: '—') ?>
                        </div>
                        <?php if ($p['company'] && $p['name']): ?>
                            <div style="font-size:.75rem; color:#7e9094; margin-bottom:6px;"><?= $h($p['name']) ?></div>
                        <?php endif; ?>
                        <?php if ($p['estimated_value']): ?>
                            <div style="font-size:.78rem; color:<?= $h($meta['color']) ?>; font-weight:600;">💰 <?= $money($p['estimated_value']) ?> MAD</div>
                        <?php endif; ?>
                        <?php if (!empty($p['assigned_first'])): ?>
                            <div style="font-size:.7rem; color:#9aa9ab; margin-top:4px;">👤 <?= $h($p['assigned_first']) ?> <?= $h($p['assigned_last']) ?></div>
                        <?php endif; ?>
                        <?php if ($p['next_action_date']): ?>
                            <?php $isLate = strtotime($p['next_action_date']) < strtotime('today'); ?>
                            <div style="font-size:.7rem; color:<?= $isLate ? '#e0564a' : '#7e9094' ?>; margin-top:3px;">
                                <?= $isLate ? '⚠️' : '📅' ?> <?= date('d/m/Y', strtotime($p['next_action_date'])) ?>
                            </div>
                        <?php endif; ?>
                    </a>
                </div>
            <?php endforeach; ?>
            <?php if (empty($col['items'])): ?>
                <div style="text-align:center; color:#9aa9ab; font-size:.78rem; padding:20px 0;">Aucun prospect</div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Modal nouveau prospect -->
<?php if (userCan('crm', 'create')): ?>
<div class="moverlay" id="m-new-prospect">
    <div class="modal modal-lg">
        <div class="mh">
            <h3>+ Nouveau prospect</h3>
            <button class="close" data-close-modal type="button">&times;</button>
        </div>
        <form method="POST" action="/crm/store">
            <div class="mb">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <div class="form-row">
                    <div class="fg">
                        <label>Société</label>
                        <input type="text" name="company" placeholder="Nom de l'entreprise">
                    </div>
                    <div class="fg">
                        <label>Contact</label>
                        <input type="text" name="name" placeholder="Nom du contact">
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>
                    <div class="fg">
                        <label>Téléphone</label>
                        <input type="text" name="phone">
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label>Source</label>
                        <input type="text" name="source" placeholder="Site web, recommandation, etc.">
                    </div>
                    <div class="fg">
                        <label>CA estimé (MAD)</label>
                        <input type="number" step="0.01" name="estimated_value">
                    </div>
                </div>
                <div class="fg">
                    <label>Commercial</label>
                    <select name="assigned_to">
                        <option value="">— Non assigné —</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int)$u['id'] ?>"><?= $h($u['first_name']) ?> <?= $h($u['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Notes</label>
                    <textarea name="notes" rows="3"></textarea>
                </div>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">Créer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- CSS Kanban + JS Drag-and-drop -->
<style>
.kb-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,.1);
}
.kb-card.dragging {
    opacity: 0.4;
    transform: rotate(2deg);
}
.kb-cards.drag-over {
    background: rgba(21,80,89, 0.05);
    border-radius: 6px;
    outline: 2px dashed #155059;
    outline-offset: -4px;
}
@media (max-width: 768px) {
    #kanban-board { scroll-snap-type: x mandatory; }
    .kb-column { scroll-snap-align: start; flex: 0 0 85vw; }
}
</style>
<script>
(function() {
    'use strict';
    var board = document.getElementById('kanban-board');
    if (!board) return;

    var draggedCard = null;

    // Drag start
    board.querySelectorAll('.kb-card').forEach(function(card) {
        card.addEventListener('dragstart', function(e) {
            draggedCard = card;
            card.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', card.dataset.id);
        });
        card.addEventListener('dragend', function() {
            card.classList.remove('dragging');
            draggedCard = null;
        });
    });

    // Drop zones
    board.querySelectorAll('.kb-cards').forEach(function(zone) {
        zone.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            zone.classList.add('drag-over');
        });
        zone.addEventListener('dragleave', function() {
            zone.classList.remove('drag-over');
        });
        zone.addEventListener('drop', function(e) {
            e.preventDefault();
            zone.classList.remove('drag-over');
            if (!draggedCard) return;

            var newStatus = zone.dataset.status;
            var prospectId = draggedCard.dataset.id;
            var oldZone = draggedCard.parentElement;

            // Pas de changement
            if (oldZone === zone) return;

            // Optimistic UI : déplacer immédiatement
            zone.appendChild(draggedCard);

            // AJAX appel pour persister
            var formData = new FormData();
            formData.append('id', prospectId);
            formData.append('status', newStatus);

            fetch('/crm/status', {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(function(r) { return r.ok ? r.json() : Promise.reject(r.status); })
            .then(function(data) {
                if (!data.success) {
                    // Rollback
                    oldZone.appendChild(draggedCard);
                    alert('Erreur : ' + (data.error || 'inconnue'));
                } else {
                    // Recharger pour mettre à jour stats et compteurs
                    setTimeout(function() { window.location.reload(); }, 300);
                }
            })
            .catch(function(err) {
                oldZone.appendChild(draggedCard);
                console.error('Drop error:', err);
                alert('Erreur réseau, réessayez.');
            });
        });
    });
})();
</script>
