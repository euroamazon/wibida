<?php /** @var array $runs */ ?>
<style>
.run-row { background: white; border-radius:10px; padding: 16px 20px; margin-bottom: 10px; display: grid; grid-template-columns: auto 1fr auto auto auto; gap: 18px; align-items: center; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
.run-bar { display: flex; height: 22px; border-radius:6px; overflow: hidden; min-width: 200px; font-size: .75rem; color: white; font-weight: 600; }
.run-bar div { display: flex; align-items: center; justify-content: center; }
.run-bar .b-pass { background: #1f9d6b; }
.run-bar .b-fail { background: #e0564a; }
.run-bar .b-warn { background: #e0a82e; }
.run-bar .b-skip { background: #7e9094; }
</style>

<div class="bc">
    <a href="/platform/dashboard">🏠 Plateforme</a><span class="sep">/</span>
    <a href="/platform/smoke-tests">Smoke Tests</a><span class="sep">/</span>
    <span class="cur">Historique</span>
</div>

<h2 style="color:var(--navy);">📋 Historique des smoke tests</h2>

<?php if (empty($runs)): ?>
<div style="background:white;padding:40px;border-radius:10px;text-align:center;color:#888;">
    Aucun smoke test n'a encore été exécuté.<br>
    <a href="/platform/smoke-tests" class="btn btn-navy" style="margin-top:14px;">▶️ Lancer le premier test</a>
</div>
<?php else: ?>

<?php foreach ($runs as $run): ?>
<?php
    $total = max(1, (int)$run['total']);
    $pPass = round((int)$run['pass'] / $total * 100);
    $pFail = round((int)$run['fail'] / $total * 100);
    $pWarn = round((int)$run['warn'] / $total * 100);
    $pSkip = round((int)$run['skip'] / $total * 100);
?>
<div class="run-row">
    <div style="font-size:1.5rem;">
        <?php if ((int)$run['fail'] > 0): ?>❌<?php elseif ((int)$run['warn'] > 0): ?>⚠️<?php else: ?>✅<?php endif; ?>
    </div>
    <div>
        <div style="font-weight:600;color:var(--navy);"><?= e($run['cabinet_name'] ?? 'Cabinet inconnu') ?></div>
        <div style="font-size:.82rem;color:#888;">
            <?= formatDateTime($run['created_at']) ?>
            · par <?= e(trim(($run['first_name'] ?? '') . ' ' . ($run['last_name'] ?? ''))) ?>
            · <?= round((int)$run['duration_ms'] / 1000, 1) ?>s
        </div>
        <div style="font-size:.78rem;color:#666;font-family:monospace;margin-top:3px;"><?= e((string)($run['base_url'] ?? '')) ?></div>
    </div>
    <div class="run-bar">
        <?php if ($pPass > 0): ?><div class="b-pass" style="width:<?= $pPass ?>%;"><?= (int)$run['pass'] ?></div><?php endif; ?>
        <?php if ($pFail > 0): ?><div class="b-fail" style="width:<?= $pFail ?>%;"><?= (int)$run['fail'] ?></div><?php endif; ?>
        <?php if ($pWarn > 0): ?><div class="b-warn" style="width:<?= $pWarn ?>%;"><?= (int)$run['warn'] ?></div><?php endif; ?>
        <?php if ($pSkip > 0): ?><div class="b-skip" style="width:<?= $pSkip ?>%;"><?= (int)$run['skip'] ?></div><?php endif; ?>
    </div>
    <div style="font-size:.85rem;color:#666;text-align:right;">
        <strong style="color:var(--navy);"><?= (int)$run['total'] ?></strong> routes
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <a href="/platform/smoke-tests/export?id=<?= (int)$run['id'] ?>&mode=preview" class="btn btn-xs btn-navy">📋 Markdown</a>
        <a href="/platform/smoke-tests/export?id=<?= (int)$run['id'] ?>" class="btn btn-xs btn-out">⬇️ .md</a>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
