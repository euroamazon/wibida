<div style="padding:25px;max-width:800px;margin:0 auto;">

    <a href="/portail/messages" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour aux conversations</a>

    <h1 style="font-size:1.5rem;color:var(--navy);margin:10px 0 20px 0;">✏️ Nouveau message au cabinet</h1>

    <form method="POST" action="/portail/messages/send" style="background:#fff;border-radius:10px;padding:25px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <!-- Destinataire info -->
        <div style="background:#e6f1f9;border-left:4px solid var(--navy);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.88rem;color:var(--navy);">
            🏢 <strong>Destinataire :</strong> L'équipe de votre cabinet comptable
            <br><span style="color:var(--text-light);font-size:.78rem;">La personne en charge de votre dossier recevra et traitera votre message.</span>
        </div>

        <!-- Sujet -->
        <div style="margin-bottom:18px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Sujet</label>
            <input type="text" name="subject" placeholder="Ex: Question sur TVA Mars"
                   style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
        </div>

        <!-- Message -->
        <div style="margin-bottom:20px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Message *</label>
            <textarea name="body" required rows="10" id="compose-body"
                      placeholder="Écrivez votre message..."
                      style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;resize:vertical;"></textarea>
        </div>

        <!-- Actions -->
        <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid #eaf0f0;padding-top:18px;">
            <a href="/portail/messages" style="padding:10px 20px;background:#eaf0f0;color:#555;text-decoration:none;border-radius:6px;font-size:.9rem;">Annuler</a>
            <button type="submit" style="padding:10px 28px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">
                📤 Envoyer le message
            </button>
        </div>
    </form>
</div>
