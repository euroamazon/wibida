<?php
/**
 * Vue : /platform/scenarios/history — Historique des runs
 *
 * @var array $runs
 */
?>
<style>
.hist-table { width: 100%; border-collapse: collapse; background: white; border-radius:10px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.hist-table th { background: #f4f7f7; padding: 12px; text-align: left; font-weight: 700; color: var(--navy); border-bottom: 2px solid #eaf0f0; }
.hist-table td { padding: 12px; border-bottom: 1px solid #eaf0f0; }
.hist-table tr:hover { background: #f4f7f7; }
.hist-status { display: inline-block; padding: 4px 8px; border-radius:6px; font-size: .78rem; font-weight: 600; }
.hist-status.pass { background: #e6f6ef; color: #15663f; }
.hist-status.fail { background: #fce9e7; color: #b8392f; }
</style>

<div class="bc">
    <a href="/platform/dashboard">🏠 Plateforme</a>
    <span class="sep">/</span>
    <a href="/platform/scenarios">Scénarios métier</a>
    <span class="sep">/</span>
    <span class="cur">Historique</span>
</div>

<div style="background:white;padding:20px;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);margin-bottom:18px;">
    <h2 style="margin:0 0 8px;color:var(--navy);">📋 Historique des scénarios</h2>
    <p style="color:#666;margin:0;font-size:.9rem;">
        Les <?= count($runs) ?> derniers scénarios exécutés sur la plateforme.
    </p>
</div>

<?php if (empty($runs)): ?>
<div style="background:white;padding:40px;border-radius:10px;text-align:center;color:#888;box-shadow:0 1px 3px rgba(0,0,0,.08);">
    Aucun scénario exécuté pour l'instant.
    <br><br>
    <a href="/platform/scenarios" class="btn btn-navy">▶️ Lancer un scénario</a>
</div>
<?php else: ?>
<table class="hist-table">
    <thead>
        <tr>
            <th>Date</th>
            <th>Scénario</th>
            <th>Cabinet</th>
            <th>Statut</th>
            <th>Étapes</th>
            <th>Durée</th>
            <th>Lancé par</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($runs as $r): ?>
        <tr>
            <td style="white-space:nowrap;font-size:.85rem;">
                <?= e(date('d/m/Y H:i', strtotime((string)$r['created_at']))) ?>
            </td>
            <td><strong><?= e((string)($r['scenario'] ?? '')) ?></strong></td>
            <td><?= e((string)($r['cabinet_name'] ?? '?')) ?></td>
            <td>
                <?php if ($r['status'] === 'pass'): ?>
                    <span class="hist-status pass">✅ Pass</span>
                <?php else: ?>
                    <span class="hist-status fail">❌ Fail</span>
                <?php endif; ?>
            </td>
            <td>
                <?= (int)($r['pass_steps'] ?? 0) ?> / <?= (int)($r['total_steps'] ?? 0) ?>
                <?php if ((int)($r['fail_steps'] ?? 0) > 0): ?>
                    <span style="color:#e0564a;">(<?= (int)$r['fail_steps'] ?> ❌)</span>
                <?php endif; ?>
            </td>
            <td style="font-family:monospace;font-size:.85rem;">
                <?= number_format((float)($r['duration_ms'] ?? 0)) ?> ms
            </td>
            <td style="font-size:.85rem;">
                <?php
                $first = $r['first_name'] ?? '';
                $last = $r['last_name'] ?? '';
                echo e(trim((string)$first . ' ' . (string)$last) ?: '?');
                ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<div style="margin-top:18px;">
    <a href="/platform/scenarios" class="btn btn-out">← Retour</a>
</div>
