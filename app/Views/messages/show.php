<div style="padding:25px;max-width:900px;margin:0 auto;">

    <a href="/messages<?= !empty($message['client_id']) ? '?client_id=' . (int)$message['client_id'] : '' ?>" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour à la messagerie</a>

    <!-- Sujet + infos -->
    <div style="background:#fff;border-radius:10px;padding:18px 25px;margin:15px 0 20px 0;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <h1 style="font-size:1.3rem;color:var(--navy);margin:0 0 8px 0;">
            💬 <?= $message['subject'] ? e($message['subject']) : '(sans sujet)' ?>
        </h1>

        <!-- Badge client identifié -->
        <?php if (!empty($message['client_name'])): ?>
        <div style="display:flex;align-items:center;gap:10px;margin-top:8px;flex-wrap:wrap;">
            <div style="background:#e6f1f9;color:#2d7fb8;padding:6px 12px;border-radius:18px;font-size:.82rem;font-weight:500;">
                🏢 Client : <strong><?= e($message['client_name']) ?></strong>
            </div>
            <?php if (!empty($message['client_id'])): ?>
            <a href="/clients/show?id=<?= (int)$message['client_id'] ?>" style="font-size:.78rem;color:var(--navy);text-decoration:underline;">
                Voir la fiche client →
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($message['dossier_ref'])): ?>
        <div style="font-size:.82rem;color:var(--text-light);margin-top:6px;">
            Dossier : 📁 <strong><?= e($message['dossier_ref']) ?></strong> — <?= e($message['dossier_label']) ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Fil de discussion -->
    <?php foreach ($thread as $msg):
        $isMe = (int)$msg['sender_id'] === Auth::id();
        $senderName = trim(($msg['first_name'] ?? '') . ' ' . ($msg['last_name'] ?? ''));
        if (empty($senderName)) $senderName = '(utilisateur)';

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
                        <?= strtoupper(substr($msg['first_name'] ?? '?', 0, 1) . substr($msg['last_name'] ?? '', 0, 1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:600;color:var(--navy);font-size:.88rem;">
                            <?= $isMe ? 'Vous' : e($senderName) ?>
                            <?php if ($msg['role_name'] === 'client'): ?>
                                <span style="background:#e6f1f9;color:#2d7fb8;padding:1px 6px;border-radius:10px;font-size:.65rem;margin-left:4px;">Client</span>
                            <?php elseif (!$isMe): ?>
                                <span style="background:#eaf0f0;color:var(--text-light);padding:1px 6px;border-radius:10px;font-size:.65rem;margin-left:4px;">Cabinet</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($msg['user_email'])): ?>
                        <div style="font-size:.72rem;color:var(--text-light);"><?= e($msg['user_email']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="font-size:.72rem;color:var(--text-light);white-space:nowrap;">
                    <?= formatDateTime($msg['created_at']) ?>
                    <?php if ($isMe && !empty($msg['is_read'])): ?>
                        <span title="Lu par le destinataire" style="color:#2d7fb8;font-weight:600;margin-left:3px;">✓✓</span>
                    <?php elseif ($isMe): ?>
                        <span title="Envoyé" style="color:#aaa;margin-left:3px;">✓</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Body -->
            <div style="color:var(--navy);font-size:.92rem;line-height:1.5;white-space:pre-wrap;"><?= e($msg['body']) ?></div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Formulaire de réponse -->
    <div style="background:#fff;border-radius:10px;padding:20px;margin-top:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <h3 style="font-size:1rem;color:var(--navy);margin:0 0 12px 0;">↩️ Répondre</h3>
        <form method="POST" action="/messages/reply" id="reply-form">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="parent_id" value="<?= (int)$message['id'] ?>">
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
