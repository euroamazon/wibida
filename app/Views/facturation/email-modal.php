<?php
/**
 * Modale d'envoi email — à inclure dans show.php (facture) et show-quote.php (devis)
 *
 * Variables attendues :
 *   $emailModalDocType    'invoice' | 'quote'
 *   $emailModalDocId      int
 *   $emailModalDocRef     string
 *   $emailModalClientEmail string
 *   $emailModalIsAvoir    bool (optionnel)
 */
$type = $emailModalDocType ?? 'invoice';
$docId = $emailModalDocId ?? 0;
$docRef = $emailModalDocRef ?? '';
$clientEmail = $emailModalClientEmail ?? '';
$isAvoir = $emailModalIsAvoir ?? false;

$action = $type === 'invoice' ? '/email/send-invoice' : '/email/send-quote';

// Templates disponibles pour ce type
if ($type === 'invoice') {
    $availableTemplates = [
        'invoice_send'    => 'Envoi facture',
        'reminder_1'      => 'Relance 1 (rappel courtois)',
        'reminder_2'      => 'Relance 2 (ferme)',
        'reminder_3'      => 'Relance 3 (mise en demeure)',
        'payment_confirm' => 'Confirmation de paiement',
    ];
    $defaultTemplate = $isAvoir ? 'invoice_send' : 'invoice_send';
} else {
    $availableTemplates = [
        'quote_send' => 'Envoi devis',
    ];
    $defaultTemplate = 'quote_send';
}
?>

<div class="moverlay" id="m-email-send">
    <div class="modal modal-lg">
        <div class="mh">
            <h3>📧 Envoyer par email</h3>
            <button class="close">×</button>
        </div>
        <form method="POST" action="<?= e($action) ?>" id="form-email-send">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="id" value="<?= (int)$docId ?>">
            <input type="hidden" name="template_type" id="email-template-hidden" value="<?= e($defaultTemplate) ?>">

            <div class="mb">

                <div class="form-row">
                    <div class="fg" style="flex:1;">
                        <label>Modèle <span style="color:#e0564a;">*</span></label>
                        <select id="email-template-select" onchange="loadEmailTemplate()">
                            <?php foreach ($availableTemplates as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $key === $defaultTemplate ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="fg">
                        <label>À <span style="color:#e0564a;">*</span></label>
                        <input type="email" name="to" id="email-to" value="<?= e($clientEmail) ?>" required placeholder="destinataire@exemple.com">
                    </div>
                    <div class="fg">
                        <label>CC (copie)</label>
                        <input type="email" name="cc" placeholder="copie@exemple.com">
                    </div>
                </div>

                <div class="form-row">
                    <div class="fg" style="flex:1;">
                        <label>Sujet <span style="color:#e0564a;">*</span></label>
                        <input type="text" name="subject" id="email-subject" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="fg" style="flex:1;">
                        <label>Message (HTML autorisé)</label>
                        <textarea name="body" id="email-body" rows="12" required style="font-family:monospace;font-size:.85rem;"></textarea>
                        <div class="help" style="font-size:.78rem;color:#888;margin-top:4px;">
                            💡 Variables : <code>{{client.name}}</code>, <code>{{invoice.ref}}</code>, <code>{{invoice.total_net}}</code>, <code>{{cabinet.name}}</code>, <code>{{pdf_link}}</code>...
                            <a href="/parametrage/email-templates" target="_blank">Voir tous les modèles</a>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="fg">
                        <label>
                            <input type="checkbox" name="attach_pdf" value="1" checked>
                            📎 Joindre le PDF (<?= $type === 'invoice' ? 'facture' : 'devis' ?> <?= e($docRef) ?>.pdf)
                        </label>
                    </div>
                    <div class="fg">
                        <label>
                            <input type="checkbox" name="tracking" value="1" checked>
                            📊 Tracking (ouverture + clics PDF)
                        </label>
                    </div>
                </div>

                <!-- Aperçu -->
                <div style="background:#f4f7f7;border-radius:6px;padding:10px;margin-top:12px;border-left:3px solid #e0a82e;">
                    <div style="font-size:.78rem;color:#666;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">📋 Aperçu (variables remplies)</div>
                    <div id="email-preview" style="font-size:.85rem;background:white;padding:12px;border-radius:6px;max-height:200px;overflow-y:auto;color:#333;">
                        <em style="color:#888;">Chargement de l'aperçu...</em>
                    </div>
                </div>

            </div>

            <div class="mf">
                <button type="button" class="btn btn-out" >Annuler</button>
                <button type="submit" class="btn btn-navy" id="btn-send-email">📧 Envoyer maintenant</button>
            </div>
        </form>
    </div>
</div>

<script>
const EMAIL_DOC_TYPE = <?= json_encode($type) ?>;
const EMAIL_DOC_ID = <?= (int)$docId ?>;

function loadEmailTemplate() {
    const select = document.getElementById('email-template-select');
    const tpl = select.value;
    document.getElementById('email-template-hidden').value = tpl;

    const url = '/email/preview?type=' + EMAIL_DOC_TYPE + '&id=' + EMAIL_DOC_ID + '&template=' + tpl;
    fetch(url, {credentials: 'same-origin'})
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                document.getElementById('email-preview').innerHTML = '<span style="color:#e0564a;">⚠ ' + data.error + '</span>';
                return;
            }
            document.getElementById('email-subject').value = data.subject || '';
            document.getElementById('email-body').value = data.body || '';
            if (data.to && !document.getElementById('email-to').value) {
                document.getElementById('email-to').value = data.to;
            }
            // Aperçu
            document.getElementById('email-preview').innerHTML = data.body || '<em>Vide</em>';
        })
        .catch(err => {
            document.getElementById('email-preview').innerHTML = '<span style="color:#e0564a;">Erreur : ' + err.message + '</span>';
        });
}

// Sync aperçu quand on tape dans le textarea
document.getElementById('email-body').addEventListener('input', function() {
    document.getElementById('email-preview').innerHTML = this.value;
});

// Charger le template par défaut à l'ouverture de la modale
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('m-email-send');
    if (modal) {
        // Observer ouverture (on assume que les modales utilisent .show ou display)
        const observer = new MutationObserver(() => {
            if (modal.classList.contains('show') || modal.style.display !== 'none') {
                if (!document.getElementById('email-subject').value) {
                    loadEmailTemplate();
                }
            }
        });
        observer.observe(modal, {attributes: true, attributeFilter: ['class', 'style']});
    }
});

// Trigger sur clic du bouton ouvrant la modale (à brancher selon UI)
document.querySelectorAll('[data-modal="m-email-send"]').forEach(btn => {
    btn.addEventListener('click', () => {
        // Petit délai pour laisser la modale s'ouvrir
        setTimeout(loadEmailTemplate, 100);
    });
});
</script>
