<!-- Saisies clients : liste -->
<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <span class="cur">📥 Saisies clients</span>
</div>

<!-- Flash -->
<?php $_flash = getFlash(); ?>
<?php if ($_flash && $_flash['type'] === 'success'): ?>
<div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#15663f;"><?= e($_flash['message']) ?></div>
<?php elseif ($_flash && $_flash['type'] === 'error'): ?>
<div style="background:#fce9e7;border-left:4px solid var(--danger);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#e0564a;"><?= e($_flash['message']) ?></div>
<?php endif; ?>

<!-- En-tête avec compteurs -->
<div style="margin-bottom: 20px;">
    <h1 style="margin: 0 0 6px 0;">📥 Saisies clients reçues</h1>
    <div style="color: var(--text-light); font-size: .88rem;">
        Saisies comptables envoyées par vos clients via le portail — à vérifier et valider.
    </div>
</div>

<!-- Badges de compteurs (filtres) -->
<div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
    <a href="/saisies-clients?status=submitted" style="padding:10px 18px;border-radius:10px;text-decoration:none;font-weight:600;font-size:.88rem;
       background:<?= $statusFilter === 'submitted' ? '#fdf3dd' : '#fff' ?>;
       color:<?= $statusFilter === 'submitted' ? '#c98a1e' : '#666' ?>;
       border:2px solid <?= $statusFilter === 'submitted' ? '#c98a1e' : '#eee' ?>;">
        🟠 À valider (<?= (int)$counts['submitted'] ?>)
    </a>
    <a href="/saisies-clients?status=validated" style="padding:10px 18px;border-radius:10px;text-decoration:none;font-weight:600;font-size:.88rem;
       background:<?= $statusFilter === 'validated' ? '#e6f6ef' : '#fff' ?>;
       color:<?= $statusFilter === 'validated' ? '#1f9d6b' : '#666' ?>;
       border:2px solid <?= $statusFilter === 'validated' ? '#1f9d6b' : '#eee' ?>;">
        ✅ Validées (<?= (int)$counts['validated'] ?>)
    </a>
    <a href="/saisies-clients?status=rejected" style="padding:10px 18px;border-radius:10px;text-decoration:none;font-weight:600;font-size:.88rem;
       background:<?= $statusFilter === 'rejected' ? '#fce9e7' : '#fff' ?>;
       color:<?= $statusFilter === 'rejected' ? '#e0564a' : '#666' ?>;
       border:2px solid <?= $statusFilter === 'rejected' ? '#e0564a' : '#eee' ?>;">
        ❌ Refusées (<?= (int)$counts['rejected'] ?>)
    </a>
    <a href="/saisies-clients?status=all" style="padding:10px 18px;border-radius:10px;text-decoration:none;font-weight:600;font-size:.88rem;
       background:<?= $statusFilter === 'all' ? '#e6f1f9' : '#fff' ?>;
       color:<?= $statusFilter === 'all' ? '#2d7fb8' : '#666' ?>;
       border:2px solid <?= $statusFilter === 'all' ? '#2d7fb8' : '#eee' ?>;">
        📋 Toutes
    </a>
</div>

<!-- Filtres avancés -->
<form method="GET" action="/saisies-clients" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;background:#fff;padding:12px 15px;border-radius:10px;margin-bottom:15px;box-shadow:0 2px 4px rgba(0,0,0,.04);">
    <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
    <label style="font-size:.82rem;color:var(--text-light);font-weight:500;">Dossier :</label>
    <select name="dossier_id" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
        <option value="">Tous les dossiers</option>
        <?php foreach ($dossiers as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= $dossierFilter === (int)$d['id'] ? 'selected' : '' ?>>
                <?= e($d['ref']) ?> — <?= e($d['label']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <label style="font-size:.82rem;color:var(--text-light);font-weight:500;">Section :</label>
    <select name="section" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
        <option value="">Toutes</option>
        <option value="ventes"  <?= $sectionFilter === 'ventes'  ? 'selected' : '' ?>>🧾 Ventes</option>
        <option value="achats"  <?= $sectionFilter === 'achats'  ? 'selected' : '' ?>>🛒 Achats</option>
        <option value="banque"  <?= $sectionFilter === 'banque'  ? 'selected' : '' ?>>🏦 Banque</option>
        <option value="caisse"  <?= $sectionFilter === 'caisse'  ? 'selected' : '' ?>>💵 Caisse</option>
        <option value="paie"    <?= $sectionFilter === 'paie'    ? 'selected' : '' ?>>👥 Paie</option>
    </select>
</form>

<!-- Liste des saisies -->
<?php if (empty($saisies)): ?>
<div style="background:#fff;padding:40px;border-radius:10px;text-align:center;box-shadow:0 2px 6px rgba(0,0,0,.05);">
    <div style="font-size:2.5rem;margin-bottom:10px;">📭</div>
    <div style="color:var(--navy);font-weight:600;margin-bottom:5px;">Aucune saisie dans cette catégorie</div>
    <div style="color:var(--text-light);font-size:.85rem;">
        Les saisies envoyées par vos clients via le portail apparaîtront ici.
    </div>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:12px;">
    <?php foreach ($saisies as $s):
        $statusColor = match($s['status']) {
            'submitted' => '#c98a1e',
            'validated' => '#1f9d6b',
            'rejected'  => '#e0564a',
            default     => '#666',
        };
        $statusBg = match($s['status']) {
            'submitted' => '#fdf3dd',
            'validated' => '#e6f6ef',
            'rejected'  => '#fce9e7',
            default     => '#eaf0f0',
        };
        $statusLabel = match($s['status']) {
            'submitted' => '🟠 En attente',
            'validated' => '✅ Validée',
            'rejected'  => '❌ Refusée',
            default     => '📝 ' . ucfirst($s['status']),
        };
        $sectionIcon = match($s['section']) {
            'ventes' => '🧾', 'achats' => '🛒', 'banque' => '🏦',
            'caisse' => '💵', 'paie' => '👥', default => '📄',
        };
    ?>
    <div style="background:#fff;border-radius:10px;padding:16px 20px;box-shadow:0 2px 6px rgba(0,0,0,.05);border-left:4px solid <?= $statusColor ?>;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;">
        <!-- Infos -->
        <div style="flex:1;min-width:280px;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;flex-wrap:wrap;">
                <span style="font-size:1.3rem;"><?= $sectionIcon ?></span>
                <span style="font-weight:700;color:var(--navy);font-size:1rem;">
                    <?= ucfirst($s['section']) ?> · <?= e($s['period_label']) ?>
                </span>
                <span style="background:<?= $statusBg ?>;color:<?= $statusColor ?>;padding:3px 10px;border-radius:14px;font-size:.72rem;font-weight:600;">
                    <?= $statusLabel ?>
                </span>
                <?php if ($s['nb_ai_lines'] > 0): ?>
                <span style="background:#ece1f9;color:#7a5bd6;padding:3px 8px;border-radius:10px;font-size:.7rem;font-weight:600;" title="Lignes extraites par IA">
                    🤖 <?= (int)$s['nb_ai_lines'] ?>/<?= (int)$s['nb_lines'] ?>
                    <?php if ($s['avg_confidence']): ?>
                     · <?= round($s['avg_confidence']) ?>%
                    <?php endif; ?>
                </span>
                <?php endif; ?>
            </div>

            <div style="font-size:.82rem;color:var(--text-light);margin-bottom:4px;">
                👤 <strong><?= e($s['client_name']) ?></strong> ·
                <?= e($s['dossier_ref']) ?> — <?= e($s['dossier_label']) ?>
            </div>

            <div style="font-size:.82rem;color:#555;display:flex;gap:18px;flex-wrap:wrap;">
                <span>📊 <strong><?= (int)$s['nb_lines'] ?></strong> ligne<?= $s['nb_lines'] > 1 ? 's' : '' ?></span>
                <span>💰 HT : <strong><?= number_format((float)$s['total_ht'], 2, ',', ' ') ?> MAD</strong></span>
                <span>TVA : <?= number_format((float)$s['total_tva'], 2, ',', ' ') ?></span>
                <span>TTC : <strong><?= number_format((float)$s['total_ttc'], 2, ',', ' ') ?></strong></span>
            </div>

            <div style="font-size:.72rem;color:var(--text-light);margin-top:4px;">
                📅 Dernière activité : <?= formatDateTime($s['last_updated']) ?>
            </div>
        </div>

        <!-- Actions -->
        <div style="display:flex;gap:8px;align-items:center;">
            <a href="/saisies-clients/show?period_id=<?= (int)$s['period_id'] ?>&section=<?= e($s['section']) ?>&dossier_id=<?= (int)$s['dossier_id'] ?>"
               style="padding:10px 18px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:.85rem;">
                👁️ Vérifier
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
