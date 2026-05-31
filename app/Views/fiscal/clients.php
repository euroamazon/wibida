<?php
/**
 * Vue : Matrice clients × obligations.
 * Variables : $clients, $catalog, $matrix
 */

$categoryColors = TaxObligationService::CATEGORIES;
?>

<style>
.fcm-wrap { max-width: 1500px; margin: 0 auto; }

.fcm-header {
    background: linear-gradient(135deg, #0b2b2f 0%, #155059 100%);
    color: #fff; padding: 18px 24px; border-radius: 14px;
    margin-bottom: 18px; box-shadow: 0 4px 14px rgba(15,28,79,.18);
    display: flex; justify-content: space-between; align-items: center;
    flex-wrap: wrap; gap: 14px;
}
.fcm-header h1 { margin: 0 0 2px; color: #fff; font-size: 1.4rem; }
.fcm-header .sub { font-size: .82rem; opacity: .85; }
.fcm-header-actions { display: flex; gap: 8px; }
.fcm-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 14px; border-radius:10px;
    font-size: .85rem; font-weight: 600;
    text-decoration: none; transition: all .15s; border: 0; cursor: pointer;
}
.fcm-btn.ghost { background: rgba(255,255,255,.12); color: #fff; backdrop-filter: blur(6px); }
.fcm-btn.ghost:hover { background: rgba(255,255,255,.2); }
.fcm-btn.gold { background: #e0a82e; color: #fff; }
.fcm-btn.gold:hover { background: #c98a1e; }

.fcm-toolbar {
    background: #fff; border-radius: 10px; padding: 12px 16px;
    margin-bottom: 14px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.fcm-toolbar input { padding: 7px 12px; border: 1px solid #b6c4c4; border-radius: 6px; font-size: .85rem; min-width: 220px; }
.fcm-toolbar select { padding: 7px 12px; border: 1px solid #b6c4c4; border-radius: 6px; font-size: .85rem; }

.fcm-table-wrap {
    background: #fff; border-radius:14px; overflow: auto;
    box-shadow: 0 2px 6px rgba(0,0,0,.06); max-height: 78vh;
}
.fcm-table { border-collapse: collapse; width: 100%; min-width: 900px; font-size: .82rem; }

.fcm-table th.client-col,
.fcm-table td.client-col {
    background: #fff; position: sticky; left: 0; z-index: 2;
    text-align: left; padding: 10px 14px;
    border-right: 1px solid #dde6e6;
    min-width: 220px; max-width: 240px;
}
.fcm-table th.client-col { background: #f4f7f7; font-weight: 700; color: #5a6b6e; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; border-bottom: 2px solid #dde6e6; }
.fcm-table td.client-col { font-weight: 600; }
.fcm-table td.client-col .cname { color: #0b2b2f; }
.fcm-table td.client-col .cmeta { font-size: .72rem; color: #9aa9ab; font-weight: 500; margin-top: 2px; }

.fcm-table th.cat-head {
    background: var(--c, #155059); color: #fff;
    text-align: center; padding: 6px 4px;
    font-size: .68rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: .03em;
    border-right: 1px solid rgba(255,255,255,.12);
    position: sticky; top: 0; z-index: 1;
}
.fcm-table th.obl-col {
    background: #f4f7f7; padding: 8px 6px;
    font-size: .68rem; color: #5a6b6e; font-weight: 700;
    text-align: center;
    border-right: 1px solid #dde6e6;
    border-bottom: 2px solid #dde6e6;
    position: sticky; top: 26px; z-index: 1;
    min-width: 56px; max-width: 70px;
    writing-mode: vertical-rl;
    transform: rotate(180deg);
    height: 110px;
    white-space: nowrap;
}
.fcm-table th.obl-col .obl-icn { font-size: 1rem; transform: rotate(180deg); display: inline-block; margin-bottom: 4px; writing-mode: horizontal-tb; }

.fcm-table td.cell {
    text-align: center; padding: 6px;
    border-right: 1px solid #eaf0f0;
    border-bottom: 1px solid #eaf0f0;
    transition: background .12s;
    cursor: pointer;
}
.fcm-table td.cell:hover { background: #e6f1f9; }
.fcm-table td.cell .check {
    display: inline-flex; align-items: center; justify-content: center;
    width: 26px; height: 26px;
    border-radius: 6px; font-size: 1rem;
    transition: all .12s;
}
.fcm-table td.cell.on .check { background: #e6f6ef; color: #15663f; }
.fcm-table td.cell.off .check { background: transparent; color: #b6c4c4; border: 1.5px dashed #dde6e6; }
.fcm-table tr:hover td.cell { background: #f4f7f7; }
.fcm-table tr:hover td.cell.on { background: #e6f6ef; }

.fcm-table td.totals {
    background: #f4f7f7; text-align: center;
    font-weight: 700; color: #155059;
    border-left: 2px solid #dde6e6;
    padding: 8px;
}

.fcm-empty {
    padding: 50px 30px; text-align: center; color: #9aa9ab;
    background: #fff; border-radius:14px;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.fcm-empty .icn { font-size: 3rem; opacity: .4; margin-bottom: 10px; }

.fcm-bulk {
    background: #fdf3dd; border-left: 4px solid #c98a1e;
    padding: 11px 16px; border-radius:10px;
    margin-bottom: 14px; font-size: .85rem; color: #c98a1e;
    display: flex; gap: 10px; align-items: center;
}
.fcm-bulk a { color: #c98a1e; text-decoration: underline; font-weight: 700; }

.fcm-cell-link {
    text-decoration: none; display: block;
}
</style>

<div class="fcm-wrap">

<div class="fcm-header">
    <div>
        <h1>👥 Vue par client</h1>
        <div class="sub">Affecte les obligations fiscales applicables à chaque client</div>
    </div>
    <div class="fcm-header-actions">
        <a href="/fiscal" class="fcm-btn ghost">← Tableau de bord</a>
        <a href="/fiscal/catalog" class="fcm-btn ghost">📚 Catalogue</a>
        <button class="fcm-btn gold" onclick="document.getElementById('bulk-modal').style.display='flex';">⚡ Affectation en masse</button>
    </div>
</div>

<?php if (empty($clients)): ?>
<div class="fcm-empty">
    <div class="icn">👥</div>
    <div style="font-weight:700;color:#7e9094;margin-bottom:6px;">Aucun client dans ce cabinet</div>
    <div style="font-size:.85rem;">Ajoute d'abord des clients pour pouvoir affecter des obligations fiscales.</div>
</div>
<?php else: ?>

<div class="fcm-bulk">
    <span style="font-size:1.2rem;">💡</span>
    <div>Clique sur une cellule pour afficher la fiche fiscale du client. Pour affecter rapidement plusieurs obligations à plusieurs clients, utilise <a href="#" onclick="document.getElementById('bulk-modal').style.display='flex';return false;">l'affectation en masse</a>.</div>
</div>

<!-- Toolbar simple -->
<div class="fcm-toolbar">
    <input type="text" id="cli-search" placeholder="🔍 Rechercher un client..." autofocus>
    <span style="font-size:.78rem;color:#7e9094;margin-left:auto;">
        <?= count($clients) ?> client(s) · <?= count($catalog) ?> obligations au catalogue
    </span>
</div>

<!-- Matrice -->
<div class="fcm-table-wrap">
<table class="fcm-table">
    <thead>
        <tr>
            <th class="client-col" rowspan="2">Client</th>
            <?php
            // Group catalog by category for the top header row
            $byCategory = [];
            foreach ($catalog as $o) $byCategory[$o['category']][] = $o;
            foreach ($byCategory as $catKey => $obls):
                $cat = $categoryColors[$catKey] ?? ['icon' => '📋', 'color' => '#155059', 'label' => $catKey];
            ?>
            <th class="cat-head" style="--c:<?= e($cat['color']) ?>;" colspan="<?= count($obls) ?>">
                <?= e($cat['icon']) ?> <?= e($cat['label']) ?>
            </th>
            <?php endforeach; ?>
            <th class="cat-head" rowspan="2" style="background:#5a6b6e;min-width:60px;">Total</th>
        </tr>
        <tr>
            <?php foreach ($byCategory as $catKey => $obls):
                foreach ($obls as $o):
            ?>
            <th class="obl-col" title="<?= e($o['name']) ?>">
                <span class="obl-icn"><?= e($o['icon']) ?></span>
                <?= e($o['code']) ?>
            </th>
            <?php endforeach; endforeach; ?>
        </tr>
    </thead>
    <tbody id="fcm-rows">
    <?php foreach ($clients as $cl):
        $clId = (int)$cl['id'];
        $clientMatrix = $matrix[$clId] ?? [];
    ?>
        <tr data-client-name="<?= e(strtolower($cl['name'])) ?>">
            <td class="client-col">
                <a href="/fiscal/client?id=<?= $clId ?>" style="color:inherit;text-decoration:none;">
                    <div class="cname"><?= e($cl['name']) ?></div>
                    <?php if (!empty($cl['email'])): ?>
                    <div class="cmeta"><?= e($cl['email']) ?></div>
                    <?php endif; ?>
                </a>
            </td>
            <?php foreach ($byCategory as $catKey => $obls):
                foreach ($obls as $o):
                    $oblId = (int)$o['id'];
                    $assigned = !empty($clientMatrix[$oblId]) && (int)($clientMatrix[$oblId]['is_active'] ?? 0) === 1;
            ?>
            <td class="cell <?= $assigned ? 'on' : 'off' ?>"
                title="<?= e($cl['name']) ?> · <?= e($o['name']) ?>"
                onclick="window.location='/fiscal/client?id=<?= $clId ?>'">
                <span class="check"><?= $assigned ? '✓' : '·' ?></span>
            </td>
            <?php endforeach; endforeach; ?>
            <td class="totals">
                <?= (int)($cl['nb_obligations'] ?? 0) ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<!-- Modal affectation en masse -->
<div id="bulk-modal" style="display:none;position:fixed;inset:0;background:rgba(15,28,79,.6);z-index:1000;align-items:center;justify-content:center;backdrop-filter:blur(4px);">
    <div style="background:#fff;border-radius:14px;max-width:760px;width:92%;max-height:88vh;overflow:auto;box-shadow:0 10px 40px rgba(0,0,0,.3);">
        <form method="POST" action="/fiscal/client/bulk-assign">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <div style="padding:18px 24px;border-bottom:1px solid #dde6e6;display:flex;justify-content:space-between;align-items:center;">
                <h2 style="margin:0;color:#155059;font-size:1.15rem;">⚡ Affectation en masse</h2>
                <button type="button" onclick="document.getElementById('bulk-modal').style.display='none';" style="background:none;border:0;font-size:1.4rem;cursor:pointer;color:#9aa9ab;">&times;</button>
            </div>
            <div style="padding:18px 24px;">
                <p style="font-size:.85rem;color:#7e9094;margin:0 0 14px;">
                    Sélectionne les clients et les obligations à leur affecter en un seul clic.
                </p>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
                    <!-- Clients -->
                    <div>
                        <label style="font-weight:700;color:#155059;font-size:.85rem;display:block;margin-bottom:6px;">👥 Clients</label>
                        <div style="border:1px solid #dde6e6;border-radius:10px;padding:8px;max-height:280px;overflow:auto;background:#f4f7f7;">
                            <label style="display:block;padding:4px 6px;border-bottom:1px dashed #dde6e6;margin-bottom:4px;font-weight:600;">
                                <input type="checkbox" id="cli-all" onchange="document.querySelectorAll('.cli-cb').forEach(c=>c.checked=this.checked);"> Tout sélectionner
                            </label>
                            <?php foreach ($clients as $cl): ?>
                            <label style="display:flex;align-items:center;gap:6px;padding:5px 6px;font-size:.85rem;cursor:pointer;border-radius:6px;" onmouseover="this.style.background='#fff';" onmouseout="this.style.background='';">
                                <input type="checkbox" name="client_ids[]" value="<?= (int)$cl['id'] ?>" class="cli-cb">
                                <?= e($cl['name']) ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Obligations -->
                    <div>
                        <label style="font-weight:700;color:#155059;font-size:.85rem;display:block;margin-bottom:6px;">📋 Obligations</label>
                        <div style="border:1px solid #dde6e6;border-radius:10px;padding:8px;max-height:280px;overflow:auto;background:#f4f7f7;">
                            <?php foreach ($byCategory as $catKey => $obls):
                                $cat = $categoryColors[$catKey] ?? ['icon' => '📋', 'color' => '#155059', 'label' => $catKey];
                            ?>
                            <div style="font-weight:700;color:<?= e($cat['color']) ?>;font-size:.78rem;text-transform:uppercase;letter-spacing:.03em;margin:8px 0 4px;padding-bottom:3px;border-bottom:1px dashed #dde6e6;">
                                <?= e($cat['icon']) ?> <?= e($cat['label']) ?>
                            </div>
                            <?php foreach ($obls as $o): ?>
                            <label style="display:flex;align-items:center;gap:6px;padding:4px 6px;font-size:.82rem;cursor:pointer;border-radius:6px;" onmouseover="this.style.background='#fff';" onmouseout="this.style.background='';">
                                <input type="checkbox" name="obligation_ids[]" value="<?= (int)$o['id'] ?>">
                                <span><?= e($o['icon']) ?> <?= e($o['name']) ?></span>
                            </label>
                            <?php endforeach; endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div style="padding:14px 24px;border-top:1px solid #dde6e6;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" onclick="document.getElementById('bulk-modal').style.display='none';" style="padding:8px 16px;background:#fff;border:1px solid #b6c4c4;color:#5a6b6e;border-radius:6px;cursor:pointer;font-weight:600;">Annuler</button>
                <button type="submit" style="padding:8px 16px;background:#e0a82e;color:#fff;border:0;border-radius:6px;cursor:pointer;font-weight:700;">⚡ Affecter</button>
            </div>
        </form>
    </div>
</div>

<script>
// Recherche client
document.getElementById('cli-search')?.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('#fcm-rows tr').forEach(tr => {
        const name = tr.dataset.clientName || '';
        tr.style.display = (q === '' || name.includes(q)) ? '' : 'none';
    });
});
</script>

</div>
