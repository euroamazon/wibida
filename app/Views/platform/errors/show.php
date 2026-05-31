<?php /** @var array $error */ /** @var array $similar */ ?>
<style>
.err-detail { background: white; border-radius:10px; padding: 24px; box-shadow: 0 1px 2px rgba(0,0,0,.05); margin-bottom: 16px; }
.err-msg { background: #fce9e7; border-left: 4px solid #e0564a; padding: 14px 18px; border-radius: 0 6px 6px 0; margin-bottom: 18px; }
.err-msg strong { font-size: 1.05rem; color: #e0564a; }
.err-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 18px; }
.err-meta-item { background: #f4f7f7; padding: 10px 14px; border-radius: 6px; }
.err-meta-item .l { font-size: .75rem; color: #888; text-transform: uppercase; letter-spacing: .3px; margin-bottom: 3px; }
.err-meta-item .v { font-weight: 600; color: var(--navy); font-size: .9rem; word-break: break-all; }

.err-section { margin-top: 22px; }
.err-section h3 { font-size: 1rem; color: var(--navy); margin-bottom: 8px; }
.err-stack { background: #16282b; color: #eaf0f0; padding: 14px 18px; border-radius: 6px; font-family: 'Consolas', monospace; font-size: .82rem; overflow-x: auto; white-space: pre-wrap; line-height: 1.5; }
.err-context { background: #eaf0f0; padding: 12px; border-radius: 6px; font-family: monospace; font-size: .82rem; overflow-x: auto; }

.lvl-badge { display: inline-block; padding: 4px 12px; border-radius:6px; font-size: .82rem; font-weight: 700; text-transform: uppercase; }
.lvl-notice { background: #e6f1f9; color: #2d7fb8; }
.lvl-warning { background: #fdf3dd; color: #c98a1e; }
.lvl-deprecated { background: #f0e7f6; color: #8e4fb8; }
.lvl-error { background: #fce9e7; color: #e0564a; }
.lvl-fatal { background: #fce9e7; color: #e0564a; }
.lvl-exception { background: #f6e3ee; color: #a8447a; }
.lvl-critical { background: #e0564a; color: white; }
</style>

<div class="bc">
    <a href="/platform/dashboard">🏠 Plateforme</a><span class="sep">/</span>
    <a href="/platform/errors">Journal d'erreurs</a><span class="sep">/</span>
    <span class="cur">Erreur #<?= (int)$error['id'] ?></span>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;margin:14px 0;">
    <h2 style="color:var(--navy);margin:0;">
        <span class="lvl-badge lvl-<?= e((string)($error['level'] ?? '')) ?>"><?= e((string)($error['level'] ?? '')) ?></span>
        Erreur #<?= (int)$error['id'] ?>
    </h2>
    <div style="display:flex;gap:8px;">
        <a href="/platform/errors" class="btn btn-out">← Liste</a>
        <?php if (empty($error['resolved_at'])): ?>
        <button class="btn btn-navy" data-modal="m-resolve">✅ Marquer résolue</button>
        <?php else: ?>
        <span style="color:#1f9d6b;font-weight:600;">✅ Résolue le <?= formatDateTime($error['resolved_at']) ?></span>
        <?php endif; ?>
    </div>
</div>

<div class="err-detail">
    <!-- Message -->
    <div class="err-msg">
        <strong><?= e($error['error_type'] ?? 'Erreur') ?></strong><br>
        <?= e((string)($error['message'] ?? '')) ?>
    </div>

    <!-- Méta-données -->
    <div class="err-meta">
        <div class="err-meta-item">
            <div class="l">Date</div>
            <div class="v"><?= formatDateTime($error['created_at']) ?></div>
        </div>
        <div class="err-meta-item">
            <div class="l">Fichier</div>
            <div class="v"><?= e($error['file'] ?? '—') ?>:<?= (int)($error['line'] ?? 0) ?></div>
        </div>
        <div class="err-meta-item">
            <div class="l">URL</div>
            <div class="v"><?= e($error['method'] ?? '') ?> <?= e($error['url'] ?? '—') ?></div>
        </div>
        <?php if (!empty($error['user_email'])): ?>
        <div class="err-meta-item">
            <div class="l">Utilisateur</div>
            <div class="v">👤 <?= e(trim(($error['first_name'] ?? '') . ' ' . ($error['last_name'] ?? ''))) ?> (<?= e((string)($error['user_email'] ?? '')) ?>)</div>
        </div>
        <?php endif; ?>
        <?php if (!empty($error['cabinet_name'])): ?>
        <div class="err-meta-item">
            <div class="l">Cabinet</div>
            <div class="v">🏢 <?= e((string)($error['cabinet_name'] ?? '')) ?></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($error['ip'])): ?>
        <div class="err-meta-item">
            <div class="l">IP</div>
            <div class="v"><?= e((string)($error['ip'] ?? '')) ?></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($error['referrer'])): ?>
        <div class="err-meta-item">
            <div class="l">Page précédente</div>
            <div class="v" style="font-size:.78rem;"><?= e((string)($error['referrer'] ?? '')) ?></div>
        </div>
        <?php endif; ?>
        <div class="err-meta-item">
            <div class="l">Email envoyé</div>
            <div class="v"><?= !empty($error['email_sent']) ? '✉️ Oui' : '— Non' ?></div>
        </div>
    </div>

    <!-- Stack trace -->
    <?php if (!empty($error['stack_trace'])): ?>
    <div class="err-section">
        <h3>📋 Stack trace</h3>
        <div class="err-stack"><?= e((string)($error['stack_trace'] ?? '')) ?></div>
    </div>
    <?php endif; ?>

    <!-- Contexte JSON -->
    <?php if (!empty($error['context'])): ?>
    <div class="err-section">
        <h3>📦 Contexte</h3>
        <div class="err-context"><?= e(json_encode(json_decode($error['context'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></div>
    </div>
    <?php endif; ?>

    <!-- User agent -->
    <?php if (!empty($error['user_agent'])): ?>
    <div class="err-section">
        <h3>🖥️ User Agent</h3>
        <div class="err-context"><?= e((string)($error['user_agent'] ?? '')) ?></div>
    </div>
    <?php endif; ?>

    <!-- Notes admin si résolue -->
    <?php if (!empty($error['resolved_at']) && !empty($error['notes'])): ?>
    <div class="err-section">
        <h3>📝 Note de résolution</h3>
        <div style="background:#e6f6ef;border-left:4px solid #1f9d6b;padding:14px 18px;border-radius:0 6px 6px 0;">
            <?= nl2br(e((string)($error['notes'] ?? ''))) ?>
            <div style="margin-top:8px;font-size:.78rem;color:#666;">
                Résolue par <?= e(trim(($error['resolved_first_name'] ?? '') . ' ' . ($error['resolved_last_name'] ?? ''))) ?>
                le <?= formatDateTime($error['resolved_at']) ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Erreurs similaires -->
<?php if (!empty($similar)): ?>
<div class="err-detail">
    <h3 style="margin-top:0;">🔁 Erreurs similaires (même message)</h3>
    <p style="color:#888;font-size:.85rem;">Cette erreur s'est produite <?= count($similar) ?> fois récemment.</p>
    <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
        <thead><tr style="border-bottom:2px solid #eaf0f0;color:#666;">
            <th style="text-align:left;padding:8px;">Niveau</th>
            <th style="text-align:left;padding:8px;">Date</th>
            <th style="text-align:left;padding:8px;">URL</th>
            <th></th>
        </tr></thead>
        <tbody>
            <?php foreach ($similar as $sim): ?>
            <tr style="border-top:1px solid #eaf0f0;">
                <td style="padding:8px;"><span class="lvl-badge lvl-<?= e((string)($sim['level'] ?? '')) ?>" style="font-size:.7rem;"><?= e((string)($sim['level'] ?? '')) ?></span></td>
                <td style="padding:8px;font-size:.82rem;color:#666;"><?= formatDateTime($sim['created_at']) ?></td>
                <td style="padding:8px;font-family:monospace;font-size:.78rem;color:#666;"><?= e($sim['url'] ?? '—') ?></td>
                <td style="padding:8px;text-align:right;"><a href="/platform/errors/show?id=<?= (int)$sim['id'] ?>" class="btn btn-xs btn-out">Voir</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Modale "Marquer résolue" -->
<?php if (empty($error['resolved_at'])): ?>
<div class="moverlay" id="m-resolve">
    <div class="modal">
        <div class="mh">
            <h3>✅ Marquer comme résolue</h3>
            <button class="close">×</button>
        </div>
        <form method="POST" action="/platform/errors/resolve">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="id" value="<?= (int)$error['id'] ?>">
            <div class="mb">
                <div class="fg">
                    <label>Note de résolution (optionnel)</label>
                    <textarea name="notes" rows="4" placeholder="Ex: Corrigé par hotfix v2.3 — méthode showQuote ajoutée."></textarea>
                </div>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">✅ Marquer résolue</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
