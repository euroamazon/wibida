<?php /** @var string $previewMd */ /** @var array $previewMeta */ ?>
<style>
.exp-toolbar { background: white; padding: 14px 18px; border-radius:10px; box-shadow: 0 1px 3px rgba(0,0,0,.08); margin-bottom: 14px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.exp-toolbar .meta { font-size: .85rem; color: #666; margin-right: auto; }
.exp-toolbar .meta strong { color: var(--navy); }
.exp-md-wrap { background: #0b2b2f; border-radius:10px; padding: 0; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.12); }
.exp-md-header { background: #103c42; padding: 10px 16px; color: #ddd; font-size: .82rem; display: flex; justify-content: space-between; align-items: center; }
.exp-md-header .lang { color: #888; }
.exp-md-content { padding: 18px 22px; color: #dde6e6; font-family: 'Consolas', 'Menlo', monospace; font-size: .82rem; line-height: 1.6; max-height: 70vh; overflow-y: auto; white-space: pre-wrap; word-break: break-word; }
#copy-feedback { display:none; padding:6px 12px; background:#1f9d6b; color:white; border-radius:6px; font-size:.82rem; }
#copy-feedback.show { display: inline-block; }

.exp-filter-tabs { display: flex; gap: 4px; }
.exp-filter-tab { padding: 6px 12px; background: #eaf0f0; border-radius:6px; cursor: pointer; font-size: .82rem; color: #555; text-decoration: none; }
.exp-filter-tab.active { background: var(--navy); color: white; }
</style>

<div class="bc">
    <a href="/platform/dashboard">🏠 Plateforme</a><span class="sep">/</span>
    <a href="/platform/smoke-tests">Smoke Tests</a><span class="sep">/</span>
    <span class="cur">Export Markdown</span>
</div>

<h2 style="color:var(--navy);margin:14px 0 6px;">📋 Export Markdown du smoke test</h2>

<!-- Toolbar -->
<div class="exp-toolbar">
    <div class="meta">
        <strong>Run #<?= (int)($previewMeta['run_id'] ?? 0) ?></strong>
        <?php if (!empty($previewMeta['cabinet'])): ?>
            · 🏢 <?= e((string)($previewMeta['cabinet'] ?? '')) ?>
        <?php endif; ?>
        <?php if (!empty($previewMeta['date'])): ?>
            · 📅 <?= formatDateTime($previewMeta['date']) ?>
        <?php endif; ?>
        <?php if (!empty($previewMeta['fails']) && (int)$previewMeta['fails'] > 0): ?>
            · ❌ <strong style="color:#e0564a;"><?= (int)$previewMeta['fails'] ?> échec<?= (int)$previewMeta['fails'] > 1 ? 's' : '' ?></strong>
        <?php endif; ?>
    </div>

    <!-- Filtres rapides -->
    <div class="exp-filter-tabs">
        <?php
        $runId = (int)($previewMeta['run_id'] ?? 0);
        $isFull    = empty($previewMeta['compact']) && empty($previewMeta['fail_only']);
        $isCompact = !empty($previewMeta['compact']) && empty($previewMeta['fail_only']);
        $isFailOnly = !empty($previewMeta['fail_only']);
        ?>
        <a class="exp-filter-tab <?= $isFull ? 'active' : '' ?>" href="/platform/smoke-tests/export?id=<?= $runId ?>&mode=preview">📋 Complet</a>
        <a class="exp-filter-tab <?= $isCompact ? 'active' : '' ?>" href="/platform/smoke-tests/export?id=<?= $runId ?>&mode=preview&compact=1">📑 Résumé</a>
        <a class="exp-filter-tab <?= $isFailOnly ? 'active' : '' ?>" href="/platform/smoke-tests/export?id=<?= $runId ?>&mode=preview&fail_only=1">❌ Échecs uniquement</a>
    </div>

    <button id="btn-copy" class="btn btn-navy">📋 Copier dans le presse-papier</button>
    <a href="/platform/smoke-tests/export?id=<?= $runId ?><?= !empty($previewMeta['compact']) ? '&compact=1' : '' ?><?= !empty($previewMeta['fail_only']) ? '&fail_only=1' : '' ?>" class="btn btn-out">⬇️ Télécharger .md</a>
    <span id="copy-feedback">✅ Copié !</span>
</div>

<!-- Markdown content -->
<div class="exp-md-wrap">
    <div class="exp-md-header">
        <span><span class="lang">markdown</span></span>
        <span style="font-size:.78rem;color:#888;"><?= number_format(strlen($previewMd)) ?> caractères</span>
    </div>
    <div class="exp-md-content" id="md-content"><?= htmlspecialchars($previewMd, ENT_QUOTES, 'UTF-8') ?></div>
</div>

<script>
document.getElementById('btn-copy').addEventListener('click', async () => {
    const md = <?= json_encode($previewMd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    try {
        await navigator.clipboard.writeText(md);
        const fb = document.getElementById('copy-feedback');
        fb.classList.add('show');
        setTimeout(() => fb.classList.remove('show'), 2000);
    } catch (e) {
        // Fallback : sélection manuelle
        const range = document.createRange();
        range.selectNodeContents(document.getElementById('md-content'));
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
        alert('Sélectionné. Faites Ctrl+C pour copier.');
    }
});
</script>
