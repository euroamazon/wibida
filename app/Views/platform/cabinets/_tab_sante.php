<?php
/** Partial : Onglet Santé (score décomposé).
 *  Variables : $cabinet, $healthData, $quotas */

if (empty($healthData)): ?>
<div class="cp3-card cp3-empty">
    <div class="icn">🩺</div>
    <div class="ttl">Score de santé indisponible</div>
    <div class="sub">Le helper CabinetProfileService n'est peut-être pas chargé.</div>
</div>
<?php return; endif; ?>

<!-- Score global + sous-scores -->
<div class="cp3-card" style="margin-bottom:14px;">
    <div class="cp3-card-head">
        <h3>🩺 Score de santé global</h3>
        <span style="font-size:.78rem;color:#7e9094;">Calculé en temps réel</span>
    </div>
    <div class="cp3-health-main">
        <div class="cp3-health-circle <?= e((string)$healthData['global']['level']) ?>">
            <span class="num"><?= (int)$healthData['global']['score'] ?></span>
            <span class="lbl">/100</span>
        </div>
        <div style="flex:1;">
            <div style="font-weight:700;color:#155059;font-size:1.1rem;margin-bottom:6px;">
                <?php
                if ($healthData['global']['level'] === 'good') echo '✅ Tout va bien';
                elseif ($healthData['global']['level'] === 'warning') echo '⚠️ Attention requise';
                else echo '🚨 Action urgente nécessaire';
                ?>
            </div>
            <div style="color:#7e9094;font-size:.85rem;line-height:1.5;">
                Le score est composé de 3 axes : <strong>Abonnement</strong> (échéances), <strong>Quotas</strong> (utilisation des ressources)
                et <strong>Activité</strong> (engagement des utilisateurs).
            </div>
        </div>
    </div>
</div>

<!-- Détail par axe -->
<div class="cp3-grid-3">
    <?php foreach ($healthData['breakdown'] as $key => $sub):
        $lvl = $sub['score'] >= 75 ? 'good' : ($sub['score'] >= 50 ? 'warning' : 'bad');
        $lvlColor = $lvl === 'good' ? '#1f9d6b' : ($lvl === 'warning' ? '#e0a82e' : '#e0564a');
    ?>
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3><?= e($sub['icon']) ?> <?= e($sub['label']) ?>
                <span class="sub">— pondération <?= (int)$sub['weight'] ?>%</span>
            </h3>
        </div>
        <div style="text-align:center;padding:14px 0;">
            <div style="font-size:3.2rem;font-weight:700;color:<?= e($lvlColor) ?>;line-height:1;"><?= (int)$sub['score'] ?></div>
            <div style="font-size:.78rem;color:#9aa9ab;margin-top:4px;text-transform:uppercase;letter-spacing:.05em;">/ 100</div>
        </div>
        <div style="height:8px;background:#dde6e6;border-radius:6px;overflow:hidden;margin-bottom:14px;">
            <div style="height:100%;width:<?= (int)$sub['score'] ?>%;background:<?= e($lvlColor) ?>;transition:width .5s;"></div>
        </div>
        <?php if (!empty($sub['issues'])): ?>
        <div style="border-top:1px solid #eaf0f0;padding-top:10px;">
            <div style="font-size:.78rem;color:#7e9094;font-weight:600;margin-bottom:6px;">Points d'attention :</div>
            <?php foreach ($sub['issues'] as $iss): ?>
            <div style="font-size:.82rem;color:#5a6b6e;padding:4px 0;display:flex;gap:6px;align-items:flex-start;">
                <span style="color:<?= e($lvlColor) ?>;flex-shrink:0;">•</span>
                <span><?= e((string)$iss) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div style="text-align:center;color:#1f9d6b;font-size:.85rem;padding:8px;background:#e6f6ef;border-radius:6px;">
            ✅ Aucun problème détecté
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<!-- Indicateurs supplémentaires -->
<?php if ($quotas && is_array($quotas)): ?>
<div class="cp3-card" style="margin-top:14px;">
    <div class="cp3-card-head">
        <h3>📊 Indicateurs détaillés</h3>
        <a href="/platform/cabinets/quotas?id=<?= (int)$cabinet['id'] ?>" class="more">Détail des quotas →</a>
    </div>
    <div class="cp3-quotas-grid">
        <?php
        $indicators = [
            ['label' => '👥 Utilisateurs', 'pct' => $quotas['users']['percent'] ?? null,   'cur' => $quotas['users']['current'] ?? 0,    'max' => $quotas['users']['max'] ?? 0],
            ['label' => '💾 Stockage',     'pct' => $quotas['storage']['percent'] ?? null, 'cur' => $quotas['storage']['current_mb'] ?? 0,'max' => $quotas['storage']['max_mb'] ?? 0, 'unit' => 'Mo'],
        ];
        foreach ($indicators as $ind):
            $pct = $ind['pct'];
            $cls = 'ok'; if ($pct !== null) $cls = $pct >= 90 ? 'crit' : ($pct >= 75 ? 'warn' : 'ok');
            $unit = $ind['unit'] ?? '';
        ?>
        <div class="cp3-quota <?= e($cls) ?>">
            <div class="qlbl"><?= e($ind['label']) ?></div>
            <div class="qval">
                <?= number_format((float)$ind['cur'], 0, ',', ' ') ?><?= $unit ? ' ' . $unit : '' ?> /
                <?= $ind['max'] > 0 ? number_format((float)$ind['max'], 0, ',', ' ') . ($unit ? ' ' . $unit : '') : '∞' ?>
            </div>
            <?php if ($pct !== null): ?>
            <div class="qbar"><div class="fill" style="width:<?= min(100, (float)$pct) ?>%;"></div></div>
            <div class="qpct"><?= number_format((float)$pct, 1, ',', ' ') ?>%</div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
