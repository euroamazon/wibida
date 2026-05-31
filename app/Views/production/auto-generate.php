<?php
/**
 * Page d'auto-génération des périodes mensuelles.
 * Variables : $stats (preview), $dossiers, $year, $month, $monthLabel
 */
$totalCreated = ($stats['tva_created'] ?? 0) + ($stats['bilan_created'] ?? 0) + ($stats['social_created'] ?? 0);
$totalSkipped = ($stats['tva_skipped'] ?? 0) + ($stats['bilan_skipped'] ?? 0) + ($stats['social_skipped'] ?? 0);

$moisFr = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
?>
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/production">⚙️ Production</a><span class="sep">/</span>
    <span class="cur">🔄 Auto-génération</span>
</div>

<div style="background:#fff;border-radius:10px;padding:22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
    <div style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;">
        <div style="font-size:2.4rem;flex-shrink:0;">🔄</div>
        <div style="flex:1;min-width:280px;">
            <h1 style="margin:0 0 4px;color:var(--navy);font-size:1.4rem;">Auto-génération des périodes</h1>
            <p style="margin:0;color:var(--text-light);font-size:.88rem;">
                Crée automatiquement les périodes <strong>TVA</strong>, <strong>Bilan</strong>, et <strong>Social</strong>
                pour tous les dossiers actifs, selon la configuration fiscale de chaque dossier.
            </p>
        </div>
    </div>
</div>

<!-- Sélecteur de mois cible -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
    <form method="GET" action="/production/auto-generate" style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end;">
        <div style="flex:0 0 auto;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.82rem;margin-bottom:5px;">Mois cible</label>
            <select name="month" style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;min-width:140px;">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m ?>" <?= $m === $month ? 'selected' : '' ?>><?= $moisFr[$m] ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div style="flex:0 0 auto;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.82rem;margin-bottom:5px;">Année</label>
            <select name="year" style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;min-width:100px;">
                <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 1; $y++): ?>
                <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" style="padding:9px 16px;background:#2d7fb8;color:#fff;border:0;border-radius:6px;font-size:.9rem;font-weight:600;cursor:pointer;">
            🔍 Aperçu
        </button>
        <div style="flex:1;min-width:0;"></div>
        <div style="font-size:.85rem;color:#666;">
            💡 Conseil : générer le mois courant pour les périodes du <strong>mois précédent</strong>.
            <br>Ex : en Avril, génère TVA Mars, Social Mars.
        </div>
    </form>
</div>

<!-- Récap aperçu -->
<div style="background:linear-gradient(135deg,#fdf3dd 0%,#fdf3dd 100%);border-left:4px solid #e0a82e;border-radius:10px;padding:20px 24px;margin-bottom:18px;">
    <h2 style="margin:0 0 12px;color:var(--navy);font-size:1.1rem;">
        🔮 Aperçu pour <?= e($monthLabel) ?>
    </h2>

    <?php if ($totalCreated === 0): ?>
        <div style="background:#fff;padding:14px 18px;border-radius:10px;border-left:3px solid #9aa9ab;">
            <strong style="color:#5a6b6e;">ℹ️ Aucune période à créer pour <?= e($monthLabel) ?></strong>
            <br><small style="color:#7e9094;">
                Les périodes sont peut-être déjà créées (<?= (int)$totalSkipped ?> existantes ignorées),
                ou aucun dossier n'est éligible. Vérifiez la configuration fiscale des dossiers.
            </small>
        </div>
    <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:14px;">
            <!-- TVA -->
            <div style="background:#fff;padding:14px 16px;border-radius:10px;border-left:3px solid #2d7fb8;">
                <div style="font-size:.74rem;text-transform:uppercase;letter-spacing:1.2px;color:#2d7fb8;font-weight:700;margin-bottom:4px;">💰 TVA</div>
                <div style="font-size:1.6rem;font-weight:800;color:var(--navy);"><?= (int)$stats['tva_created'] ?></div>
                <div style="font-size:.78rem;color:#666;">
                    périodes à créer
                    <?php if (!empty($stats['tva_skipped'])): ?>
                    <br><span style="color:#9aa9ab;">(<?= (int)$stats['tva_skipped'] ?> déjà existantes)</span>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Bilan -->
            <div style="background:#fff;padding:14px 16px;border-radius:10px;border-left:3px solid #e0a82e;">
                <div style="font-size:.74rem;text-transform:uppercase;letter-spacing:1.2px;color:#e0a82e;font-weight:700;margin-bottom:4px;">📊 BILAN</div>
                <div style="font-size:1.6rem;font-weight:800;color:var(--navy);"><?= (int)$stats['bilan_created'] ?></div>
                <div style="font-size:.78rem;color:#666;">
                    bilans à créer
                    <?php if (!empty($stats['bilan_skipped'])): ?>
                    <br><span style="color:#9aa9ab;">(<?= (int)$stats['bilan_skipped'] ?> déjà existants)</span>
                    <?php endif; ?>
                </div>
                <?php if ($month > 3): ?>
                <small style="color:#999;font-style:italic;font-size:.7rem;">Bilans = créés uniquement Jan/Fév/Mars</small>
                <?php endif; ?>
            </div>
            <!-- Social -->
            <div style="background:#fff;padding:14px 16px;border-radius:10px;border-left:3px solid #1f9d6b;">
                <div style="font-size:.74rem;text-transform:uppercase;letter-spacing:1.2px;color:#1f9d6b;font-weight:700;margin-bottom:4px;">👥 SOCIAL</div>
                <div style="font-size:1.6rem;font-weight:800;color:var(--navy);"><?= (int)$stats['social_created'] ?></div>
                <div style="font-size:.78rem;color:#666;">
                    périodes à créer
                    <?php if (!empty($stats['social_skipped'])): ?>
                    <br><span style="color:#9aa9ab;">(<?= (int)$stats['social_skipped'] ?> déjà existantes)</span>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Total -->
            <div style="background:linear-gradient(135deg,#155059 0%,#155059 100%);padding:14px 16px;border-radius:10px;color:#fff;">
                <div style="font-size:.74rem;text-transform:uppercase;letter-spacing:1.2px;color:#e0a82e;font-weight:700;margin-bottom:4px;">✨ TOTAL</div>
                <div style="font-size:1.8rem;font-weight:800;"><?= (int)$totalCreated ?></div>
                <div style="font-size:.78rem;opacity:0.9;">périodes prêtes à créer</div>
            </div>
        </div>

        <!-- Bouton de validation -->
        <form method="POST" action="/production/auto-generate-execute" style="text-align:center;margin-top:6px;"
              onsubmit="return confirm('Confirmer la création de <?= (int)$totalCreated ?> périodes pour <?= e($monthLabel) ?> ?\n\nCette action est idempotente : si elle est lancée plusieurs fois, elle ne crée pas de doublons.');">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="year"  value="<?= (int)$year ?>">
            <input type="hidden" name="month" value="<?= (int)$month ?>">
            <button type="submit" style="padding:13px 32px;background:linear-gradient(135deg,#1f9d6b 0%,#1f9d6b 100%);color:#fff;border:0;border-radius:6px;font-size:1rem;font-weight:700;cursor:pointer;letter-spacing:.5px;">
                ✅ Créer les <?= (int)$totalCreated ?> périodes maintenant
            </button>
        </form>
    <?php endif; ?>
</div>

<!-- Tableau détaillé des dossiers et leur config -->
<div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
    <h2 style="margin:0 0 14px;color:var(--navy);font-size:1rem;">
        📋 Configuration fiscale par dossier
        <small style="color:#888;font-size:.72rem;font-weight:400;">(<?= count($dossiers) ?> dossiers actifs)</small>
    </h2>

    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
        <thead>
        <tr style="border-bottom:2px solid #eaf0f0;color:#666;text-align:left;">
            <th style="padding:8px 6px;">Dossier</th>
            <th style="padding:8px 6px;text-align:center;">TVA</th>
            <th style="padding:8px 6px;text-align:center;">Bilan</th>
            <th style="padding:8px 6px;text-align:center;">Social</th>
            <th style="padding:8px 6px;text-align:center;">Auto-gen</th>
            <th style="padding:8px 6px;text-align:center;">Deadline+</th>
            <th style="padding:8px 6px;text-align:right;">Action</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($dossiers as $d):
            $tvaFreq = $d['tva_frequency'] ?? 'monthly';
            $tvaIcon = ['monthly' => '📅 Mensuel', 'quarterly' => '📆 Trimestriel', 'none' => '— Sans'][$tvaFreq] ?? '📅 Mensuel';
            $autoOn = (int)($d['auto_create_periods'] ?? 1) === 1;
        ?>
        <tr style="border-bottom:1px solid #eaf0f0;">
            <td style="padding:8px 6px;">
                <strong><?= e($d['ref'] ?? '') ?></strong>
                <?php if (!empty($d['label'])): ?>
                <br><small style="color:#888;"><?= e($d['label']) ?></small>
                <?php endif; ?>
            </td>
            <td style="padding:8px 6px;text-align:center;">
                <?php if ($tvaFreq === 'none'): ?>
                <span style="color:#9aa9ab;">—</span>
                <?php else: ?>
                <span style="background:<?= $tvaFreq === 'monthly' ? '#e6f1f9' : '#ece1f9' ?>;color:<?= $tvaFreq === 'monthly' ? '#155059' : '#5a3a8c' ?>;padding:3px 8px;border-radius:10px;font-size:.74rem;font-weight:600;"><?= e($tvaIcon) ?></span>
                <?php endif; ?>
            </td>
            <td style="padding:8px 6px;text-align:center;">
                <?= !empty($d['has_bilan']) ? '<span style="color:#1f9d6b;font-size:1.1rem;">✓</span>' : '<span style="color:#b6c4c4;">—</span>' ?>
            </td>
            <td style="padding:8px 6px;text-align:center;">
                <?= !empty($d['has_social']) ? '<span style="color:#1f9d6b;font-size:1.1rem;">✓</span>' : '<span style="color:#b6c4c4;">—</span>' ?>
            </td>
            <td style="padding:8px 6px;text-align:center;">
                <?php if ($autoOn): ?>
                <span style="background:#e6f6ef;color:#15663f;padding:3px 9px;border-radius:10px;font-size:.7rem;font-weight:700;">✅ ON</span>
                <?php else: ?>
                <span style="background:#fce9e7;color:#c0392b;padding:3px 9px;border-radius:10px;font-size:.7rem;font-weight:700;">⏸ OFF</span>
                <?php endif; ?>
            </td>
            <td style="padding:8px 6px;text-align:center;color:#666;">
                J+<?= (int)($d['deadline_day_after'] ?? 15) ?>
            </td>
            <td style="padding:8px 6px;text-align:right;">
                <a href="/dossiers/edit?id=<?= (int)$d['id'] ?>#fiscal-config" style="padding:5px 10px;background:#eaf0f0;color:var(--navy);text-decoration:none;border-radius:6px;font-size:.74rem;font-weight:600;">⚙️ Config</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php if (empty($dossiers)): ?>
    <div style="padding:30px;text-align:center;color:#888;">
        Aucun dossier actif. Créez d'abord des dossiers depuis <a href="/dossiers" style="color:var(--gold);">la liste des dossiers</a>.
    </div>
    <?php endif; ?>
</div>
