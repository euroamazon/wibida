<?php
/**
 * Page super admin — Tâches planifiées (cron jobs).
 * Variables : $cronKey, $cronJobs, $recentRuns, $tableMissing, $globalStats, $cabinets, $filterCabinetId, $filterJobName
 */
?>
<div class="page-container" style="padding:25px;max-width:1400px;margin:0 auto;">

<!-- Header -->
<div style="background:#fff;border-radius:10px;padding:22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
    <div style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;">
        <div style="font-size:2.4rem;flex-shrink:0;">🕒</div>
        <div style="flex:1;min-width:280px;">
            <h1 style="margin:0 0 4px;color:var(--navy);font-size:1.4rem;">Tâches planifiées (cron jobs)</h1>
            <p style="margin:0;color:#666;font-size:.88rem;">
                Configuration des cron jobs côté plateforme + historique global des exécutions.
                Cette page est <strong>privée super admin</strong> — les cabinets ne la voient pas.
            </p>
        </div>
    </div>
</div>

<!-- Stats globales -->
<?php if (!$tableMissing): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:18px;">
    <!-- Runs 30j -->
    <div style="background:#fff;padding:14px 16px;border-radius:10px;border-left:3px solid #2d7fb8;box-shadow:0 1px 3px rgba(0,0,0,.04);">
        <div style="font-size:.74rem;text-transform:uppercase;letter-spacing:1.2px;color:#2d7fb8;font-weight:700;margin-bottom:4px;">📊 Runs 30 derniers jours</div>
        <div style="font-size:1.6rem;font-weight:800;color:var(--navy);"><?= (int)$globalStats['runs_30d'] ?></div>
    </div>
    <!-- Erreurs 7j -->
    <div style="background:#fff;padding:14px 16px;border-radius:10px;border-left:3px solid <?= $globalStats['errors_count_7d'] > 0 ? '#e0564a' : '#9aa9ab' ?>;box-shadow:0 1px 3px rgba(0,0,0,.04);">
        <div style="font-size:.74rem;text-transform:uppercase;letter-spacing:1.2px;color:<?= $globalStats['errors_count_7d'] > 0 ? '#e0564a' : '#9aa9ab' ?>;font-weight:700;margin-bottom:4px;">⚠️ Erreurs 7 derniers jours</div>
        <div style="font-size:1.6rem;font-weight:800;color:<?= $globalStats['errors_count_7d'] > 0 ? '#e0564a' : 'var(--navy)' ?>;"><?= (int)$globalStats['errors_count_7d'] ?></div>
    </div>
    <!-- Dernier auto-periods -->
    <div style="background:#fff;padding:14px 16px;border-radius:10px;border-left:3px solid #e0a82e;box-shadow:0 1px 3px rgba(0,0,0,.04);">
        <div style="font-size:.74rem;text-transform:uppercase;letter-spacing:1.2px;color:#e0a82e;font-weight:700;margin-bottom:4px;">🔄 Dernier auto-periods</div>
        <?php if (!empty($globalStats['last_auto_periods'])): ?>
        <div style="font-size:1.05rem;font-weight:700;color:var(--navy);"><?= formatDateTime($globalStats['last_auto_periods']['started_at']) ?></div>
        <div style="font-size:.78rem;color:#666;"><?= (int)$globalStats['last_auto_periods']['items_created'] ?> périodes créées · statut <?= e($globalStats['last_auto_periods']['status']) ?></div>
        <?php else: ?>
        <div style="font-size:.95rem;color:#9aa9ab;">Jamais exécuté</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Statut clé -->
<?php if (empty($cronKey)): ?>
<div style="background:#fce9e7;border-left:4px solid #e0564a;border-radius:10px;padding:16px 20px;margin-bottom:18px;">
    <h2 style="margin:0 0 6px;color:#c0392b;font-size:1rem;">⚠️ Clé cron non configurée</h2>
    <p style="margin:0 0 10px;color:#b8392f;font-size:.88rem;">
        Aucune clé n'est définie dans <code>config/app.php</code>. Les tâches planifiées ne peuvent pas s'exécuter pour des raisons de sécurité.
    </p>
    <p style="margin:0;color:#b8392f;font-size:.85rem;">
        <strong>Solution :</strong> ajoute dans <code>config/app.php</code> :
        <code style="display:block;margin-top:6px;padding:8px 12px;background:#fff;border-radius:6px;font-family:monospace;font-size:.85rem;">'cron_key' => 'génère-une-chaîne-aléatoire-de-32-caractères',</code>
    </p>
</div>
<?php else: ?>
<div style="background:#e6f6ef;border-left:4px solid #1f9d6b;border-radius:10px;padding:14px 18px;margin-bottom:18px;">
    <span style="color:#1f9d6b;font-weight:600;font-size:.9rem;">✅ Clé cron configurée</span>
    <span style="color:#1f9d6b;font-size:.82rem;margin-left:10px;">— Les tâches peuvent s'exécuter en toute sécurité.</span>
</div>
<?php endif; ?>

<!-- Cron jobs disponibles -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
    <h2 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;">📋 Cron jobs disponibles</h2>

    <?php foreach ($cronJobs as $job): ?>
    <div style="border:1px solid <?= $job['critical'] ? '#f2c14e' : '#dde6e6' ?>;border-radius:10px;padding:14px 16px;margin-bottom:12px;background:<?= $job['critical'] ? 'linear-gradient(135deg,#fdf3dd 0%,#fdf3dd 100%)' : '#f4f7f7' ?>;">
        <div style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;">
            <div style="font-size:1.8rem;flex-shrink:0;"><?= $job['icon'] ?></div>
            <div style="flex:1;min-width:260px;">
                <h3 style="margin:0 0 4px;color:var(--navy);font-size:1rem;">
                    <?= e($job['name']) ?>
                    <?php if ($job['critical']): ?>
                    <span style="background:#f2c14e;color:#c98a1e;padding:2px 8px;border-radius:10px;font-size:.62rem;font-weight:700;letter-spacing:.5px;margin-left:5px;">CRITIQUE</span>
                    <?php endif; ?>
                </h3>
                <p style="margin:0 0 8px;color:#5a6b6e;font-size:.84rem;line-height:1.45;"><?= e($job['description']) ?></p>
                <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:.78rem;color:#7e9094;margin-bottom:8px;">
                    <span><strong>Fréquence recommandée :</strong> <?= e($job['frequency']) ?></span>
                </div>
            </div>
        </div>
        <div style="margin-top:8px;padding:10px 12px;background:#fff;border:1px solid #dde6e6;border-radius:6px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <input type="text" value="<?= e($job['url']) ?>" readonly
                   style="flex:1;min-width:200px;padding:7px 10px;border:1px solid #b6c4c4;border-radius:6px;font-family:monospace;font-size:.78rem;background:#f4f7f7;color:#103c42;"
                   onclick="this.select()">
            <button type="button" onclick="copyToClipboard(this, '<?= e($job['url']) ?>')"
                    style="padding:7px 12px;background:#2d7fb8;color:#fff;border:0;border-radius:6px;font-size:.78rem;font-weight:600;cursor:pointer;white-space:nowrap;">
                📋 Copier
            </button>
            <a href="<?= e($job['url']) ?>" target="_blank"
               style="padding:7px 12px;background:#1f9d6b;color:#fff;text-decoration:none;border-radius:6px;font-size:.78rem;font-weight:600;white-space:nowrap;">
                ▶ Tester
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Documentation Infomaniak -->
<div style="background:linear-gradient(135deg,#e6f1f9 0%,#e6f1f9 100%);border-left:4px solid #155059;border-radius:10px;padding:20px 24px;margin-bottom:18px;">
    <h2 style="margin:0 0 12px;color:#155059;font-size:1.05rem;">📘 Comment configurer dans Infomaniak</h2>
    <ol style="margin:0;padding-left:20px;color:#155059;font-size:.88rem;line-height:1.7;">
        <li>Connecte-toi au <a href="https://manager.infomaniak.com" target="_blank" style="color:#155059;font-weight:600;">Manager Infomaniak</a></li>
        <li>Va dans : <strong>Hébergement</strong> → ton hébergement → <strong>Sites</strong> → choisis ton site</li>
        <li>Onglet <strong>"Tâches planifiées"</strong> (cron)</li>
        <li>Clique <strong>"Ajouter une tâche planifiée"</strong></li>
        <li>Configure ainsi :
            <ul style="margin-top:6px;">
                <li><strong>Type :</strong> URL HTTP (curl)</li>
                <li><strong>URL :</strong> colle l'une des URLs ci-dessus</li>
                <li><strong>Fréquence :</strong> selon le job (cf colonne "Fréquence recommandée")</li>
            </ul>
        </li>
        <li>Sauvegarde et active</li>
    </ol>
    <div style="margin-top:14px;padding:12px 14px;background:#fff;border-radius:6px;border-left:3px solid #f2c14e;font-size:.82rem;color:#c98a1e;">
        <strong>💡 Astuce :</strong> Pour le cron <strong>auto-periods</strong>, configure <strong>1er du mois à 02:00</strong>.
        Pour <strong>recurring</strong>, configure <strong>quotidien à 03:00</strong>. Décale les autres pour ne pas tout faire en même temps.
    </div>
</div>

<!-- Historique avec filtres -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
    <h2 style="margin:0 0 14px;color:var(--navy);font-size:1.05rem;">
        📊 Historique des dernières exécutions
        <small style="color:#9aa9ab;font-size:.72rem;font-weight:400;">(<?= count($recentRuns) ?> dernières)</small>
    </h2>

    <?php if (!empty($tableMissing)): ?>
    <div style="background:#fdf3dd;border-left:4px solid #e0a82e;border-radius:6px;padding:14px 18px;margin-bottom:10px;">
        <strong style="color:#c98a1e;">⚠️ Migration SQL non exécutée</strong>
        <p style="margin:4px 0 0;color:#c98a1e;font-size:.85rem;line-height:1.5;">
            La table <code>cron_runs</code> n'existe pas encore.
            Exécute le fichier <code>database/lot3_cron_runs.sql</code> dans phpMyAdmin pour activer l'historique.
            Les cron jobs fonctionnent quand même, mais sans traçabilité.
        </p>
    </div>
    <?php else: ?>

    <!-- Filtres -->
    <form method="GET" action="/platform/cron" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px;align-items:flex-end;">
        <div>
            <label style="display:block;font-weight:600;color:#666;font-size:.78rem;margin-bottom:4px;">Cabinet</label>
            <select name="cabinet_id" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;min-width:180px;">
                <option value="">Tous les cabinets</option>
                <?php foreach ($cabinets as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $filterCabinetId ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="display:block;font-weight:600;color:#666;font-size:.78rem;margin-bottom:4px;">Job</label>
            <select name="job" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;min-width:160px;">
                <option value="">Tous les jobs</option>
                <option value="auto-periods" <?= $filterJobName === 'auto-periods' ? 'selected' : '' ?>>auto-periods</option>
                <option value="recurring"    <?= $filterJobName === 'recurring'    ? 'selected' : '' ?>>recurring</option>
                <option value="rappels"      <?= $filterJobName === 'rappels'      ? 'selected' : '' ?>>rappels</option>
                <option value="sauvegardes"  <?= $filterJobName === 'sauvegardes'  ? 'selected' : '' ?>>sauvegardes</option>
            </select>
        </div>
        <button type="submit" style="padding:7px 14px;background:#2d7fb8;color:#fff;border:0;border-radius:6px;font-size:.85rem;font-weight:600;cursor:pointer;">🔍 Filtrer</button>
        <?php if ($filterCabinetId > 0 || $filterJobName !== ''): ?>
        <a href="/platform/cron" style="padding:7px 14px;background:#eaf0f0;color:#5a6b6e;text-decoration:none;border-radius:6px;font-size:.85rem;">✕ Effacer</a>
        <?php endif; ?>
    </form>

    <?php if (empty($recentRuns)): ?>
    <div style="padding:30px;text-align:center;color:#888;">
        Aucune exécution enregistrée pour ces filtres. Lance une tâche manuellement (bouton "▶ Tester" ci-dessus) pour voir l'historique apparaître ici.
    </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
        <thead>
            <tr style="border-bottom:2px solid #eaf0f0;color:#666;text-align:left;">
                <th style="padding:8px 6px;">Job</th>
                <th style="padding:8px 6px;">Cabinet</th>
                <th style="padding:8px 6px;">Démarré</th>
                <th style="padding:8px 6px;text-align:center;">Durée</th>
                <th style="padding:8px 6px;text-align:center;">Statut</th>
                <th style="padding:8px 6px;text-align:center;">Créées</th>
                <th style="padding:8px 6px;text-align:center;">Erreurs</th>
                <th style="padding:8px 6px;text-align:center;">Source</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($recentRuns as $r):
            $statusColors = [
                'success' => ['#e6f6ef', '#15663f'],
                'partial' => ['#fdf3dd', '#c98a1e'],
                'error'   => ['#fce9e7', '#c0392b'],
                'running' => ['#e6f1f9', '#155059'],
            ];
            $statusLabels = [
                'success' => '✅ OK', 'partial' => '⚠️ Partiel',
                'error' => '❌ Erreur', 'running' => '⏳ En cours',
            ];
            $colors = $statusColors[$r['status']] ?? ['#eaf0f0', '#5a6b6e'];
            $duration = $r['duration_ms'] ? round($r['duration_ms'] / 1000, 2) . 's' : '—';
        ?>
        <tr style="border-bottom:1px solid #eaf0f0;">
            <td style="padding:8px 6px;"><strong><?= e($r['job_name']) ?></strong></td>
            <td style="padding:8px 6px;color:#5a6b6e;font-size:.82rem;">
                <?php if (!empty($r['cabinet_name'])): ?>
                <?= e($r['cabinet_name']) ?>
                <?php else: ?>
                <span style="color:#9aa9ab;font-style:italic;">Multi-cabinet</span>
                <?php endif; ?>
            </td>
            <td style="padding:8px 6px;color:#666;"><?= formatDateTime($r['started_at']) ?></td>
            <td style="padding:8px 6px;text-align:center;color:#666;"><?= e($duration) ?></td>
            <td style="padding:8px 6px;text-align:center;">
                <span style="background:<?= $colors[0] ?>;color:<?= $colors[1] ?>;padding:3px 9px;border-radius:10px;font-size:.72rem;font-weight:700;">
                    <?= e($statusLabels[$r['status']] ?? $r['status']) ?>
                </span>
            </td>
            <td style="padding:8px 6px;text-align:center;font-weight:600;color:#1f9d6b;"><?= (int)$r['items_created'] ?></td>
            <td style="padding:8px 6px;text-align:center;color:<?= (int)$r['errors_count'] > 0 ? '#e0564a' : '#9aa9ab' ?>;font-weight:<?= (int)$r['errors_count'] > 0 ? '600' : '400' ?>;">
                <?= (int)$r['errors_count'] ?>
            </td>
            <td style="padding:8px 6px;text-align:center;color:#7e9094;font-size:.78rem;"><?= e($r['triggered_by'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

</div>

<script>
function copyToClipboard(btn, url) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            const originalText = btn.innerHTML;
            btn.innerHTML = '✅ Copié !';
            btn.style.background = '#1f9d6b';
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.style.background = '#2d7fb8';
            }, 1500);
        });
    } else {
        const input = btn.parentElement.querySelector('input[readonly]');
        if (input) { input.select(); document.execCommand('copy'); }
    }
}
</script>
