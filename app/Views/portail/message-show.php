<div style="padding:25px;max-width:900px;margin:0 auto;">

    <a href="/portail/messages" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour aux conversations</a>

    <!-- Flash -->
    <?php $_flash = getFlash(); ?>
    <?php if ($_flash && $_flash['type'] === 'success'): ?>
    <div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin:15px 0;font-size:.9rem;color:#15663f;"><?= e($_flash['message']) ?></div>
    <?php elseif ($_flash && $_flash['type'] === 'error'): ?>
    <div style="background:#fce9e7;border-left:4px solid var(--danger);border-radius:6px;padding:12px 16px;margin:15px 0;font-size:.9rem;color:#e0564a;"><?= e($_flash['message']) ?></div>
    <?php endif; ?>

    <!-- En-tête + actions -->
    <div style="background:#fff;border-radius:10px;padding:18px 25px;margin:15px 0 20px 0;box-shadow:0 2px 6px rgba(0,0,0,.06);display:flex;justify-content:space-between;align-items:flex-start;gap:15px;flex-wrap:wrap;">
        <div>
            <h1 style="font-size:1.3rem;color:var(--navy);margin:0 0 8px 0;">
                💬 <?= $message['subject'] ? e($message['subject']) : '(sans sujet)' ?>
            </h1>
            <div style="font-size:.82rem;color:var(--text-light);">
                🏢 Conversation avec votre cabinet comptable
                <?php if ($isArchived): ?>
                    <span style="background:#eaf0f0;color:#888;padding:2px 10px;border-radius:10px;font-size:.72rem;margin-left:5px;">📦 Archivée</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Actions archive -->
        <div>
            <?php if ($isArchived): ?>
            <form method="POST" action="/portail/messages/unarchive" style="display:inline;">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$message['id'] ?>">
                <button type="submit" style="padding:8px 14px;background:#fff;color:var(--navy);border:1px solid var(--navy);border-radius:6px;font-size:.82rem;cursor:pointer;font-weight:500;">
                    ↩️ Désarchiver
                </button>
            </form>
            <?php else: ?>
            <form method="POST" action="/portail/messages/archive" data-confirm="Archiver cette conversation ?" style="display:inline;">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$message['id'] ?>">
                <button type="submit" style="padding:8px 14px;background:#fff;color:#666;border:1px solid #ddd;border-radius:6px;font-size:.82rem;cursor:pointer;">
                    📦 Archiver
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Fil de discussion -->
    <?php foreach ($thread as $msg):
        $isMe = (int)$msg['sender_id'] === Auth::id();
        $senderName = trim(($msg['first_name'] ?? '') . ' ' . ($msg['last_name'] ?? ''));
        if (empty($senderName)) $senderName = 'Équipe cabinet';

        $bg = $isMe ? '#fdf3dd' : '#fff';
        $align = $isMe ? 'flex-end' : 'flex-start';
        $bubbleStyle = $isMe ? 'margin-left:auto;max-width:80%;' : 'max-width:80%;';
    ?>
    <div style="display:flex;justify-content:<?= $align ?>;margin-bottom:15px;">
        <div style="background:<?= $bg ?>;border-radius:10px;padding:15px 18px;box-shadow:0 1px 4px rgba(0,0,0,.05);<?= $bubbleStyle ?>">
            <!-- Header bulle -->
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #eaf0f0;gap:15px;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:32px;height:32px;background:<?= $isMe ? 'var(--gold)' : '#e6f1f9' ?>;color:<?= $isMe ? 'var(--navy)' : '#2d7fb8' ?>;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;">
                        <?php if ($isMe): ?>
                            <?= strtoupper(substr($clientName ?? 'V', 0, 2)) ?>
                        <?php else: ?>
                            <?= strtoupper(substr($msg['first_name'] ?? 'C', 0, 1) . substr($msg['last_name'] ?? '', 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div style="font-weight:600;color:var(--navy);font-size:.88rem;">
                            <?= $isMe ? 'Vous' : e($senderName) ?>
                            <?php if (!$isMe): ?>
                                <span style="background:#eaf0f0;color:var(--text-light);padding:1px 6px;border-radius:10px;font-size:.65rem;margin-left:4px;">Cabinet</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div style="font-size:.72rem;color:var(--text-light);white-space:nowrap;">
                    <?= formatDateTime($msg['created_at']) ?>
                    <?php if ($isMe && !empty($msg['is_read'])): ?>
                        <span title="Lu par le cabinet" style="color:#2d7fb8;font-weight:600;">✓✓</span>
                    <?php elseif ($isMe): ?>
                        <span title="Envoyé" style="color:#aaa;">✓</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Body -->
            <?php if (!empty($msg['subject']) && $msg['subject'] !== $message['subject']): ?>
            <div style="font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:5px;"><?= e($msg['subject']) ?></div>
            <?php endif; ?>
            <div style="color:var(--navy);font-size:.92rem;line-height:1.5;white-space:pre-wrap;"><?= e($msg['body']) ?></div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Formulaire de réponse -->
    <?php if (!$isArchived): ?>
    <div style="background:#fff;border-radius:10px;padding:20px;margin-top:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <h3 style="font-size:1rem;color:var(--navy);margin:0 0 12px 0;">↩️ Répondre</h3>
        <form method="POST" action="/portail/messages/send" id="reply-form">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="reply_to" value="<?= (int)$message['id'] ?>">
            <textarea name="body" id="reply-body" required rows="5"
                      placeholder="Écrivez votre réponse..."
                      style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;resize:vertical;margin-bottom:12px;"></textarea>
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:.75rem;color:var(--text-light);">💡 Ctrl+Entrée pour envoyer</span>
                <button type="submit" style="padding:10px 24px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">
                    📤 Envoyer la réponse
                </button>
            </div>
        </form>
    </div>
    <?php else: ?>
    <div style="background:#fdf3dd;border-left:4px solid #c98a1e;border-radius:6px;padding:12px 16px;margin-top:20px;font-size:.88rem;color:#c98a1e;">
        📦 Cette conversation est archivée. Désarchivez-la pour pouvoir répondre.
    </div>
    <?php endif; ?>
</div>

<script>
var ta = document.getElementById('reply-body');
if (ta) {
    ta.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            document.getElementById('reply-form').submit();
        }
    });
}
</script>
