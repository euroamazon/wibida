<div style="padding:25px;max-width:800px;margin:0 auto;">

    <a href="/messages" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour à la messagerie</a>

    <h1 style="font-size:1.5rem;color:var(--navy);margin:10px 0 20px 0;">✏️ Nouveau message</h1>

    <form method="POST" action="/messages/send" style="background:#fff;border-radius:10px;padding:25px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <!-- Destinataire -->
        <div style="margin-bottom:18px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Destinataire (client) *</label>
            <?php if (empty($clients)): ?>
                <div style="background:#fdf3dd;color:#c98a1e;padding:12px;border-radius:10px;font-size:.85rem;">
                    ⚠️ Aucun client n'a de compte portail actif pour le moment.
                    <a href="/clients" style="color:#c98a1e;text-decoration:underline;">Gérer les clients →</a>
                </div>
            <?php else: ?>
                <select name="receiver_id" required style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                    <option value="">— Sélectionner un client —</option>
                    <?php foreach ($clients as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $presetReceiver == $c['id'] ? 'selected' : '' ?>>
                        <?php if (!empty($c['client_name'])): ?>🏢 <?= e($c['client_name']) ?> — <?php endif; ?>
                        <?= e($c['first_name'] . ' ' . $c['last_name']) ?>
                        (<?= e($c['email']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <!-- Dossier (optionnel) -->
        <div style="margin-bottom:18px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">
                Dossier concerné
                <span style="font-weight:400;color:var(--text-light);font-size:.75rem;">(optionnel)</span>
            </label>
            <input type="number" name="dossier_id" value="<?= $presetDossier ?: '' ?>"
                   placeholder="ID du dossier (si lié à un dossier spécifique)"
                   style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
        </div>

        <!-- Sujet -->
        <div style="margin-bottom:18px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Sujet</label>
            <input type="text" name="subject"
                   placeholder="Ex: Documents manquants TVA Mars"
                   style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
        </div>

        <!-- Message -->
        <div style="margin-bottom:20px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Message *</label>
            <textarea name="body" required rows="10"
                      placeholder="Écrivez votre message..."
                      style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;resize:vertical;"></textarea>
        </div>

        <!-- Actions -->
        <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid #eaf0f0;padding-top:18px;">
            <a href="/messages" style="padding:10px 20px;background:#eaf0f0;color:#555;text-decoration:none;border-radius:6px;font-size:.9rem;">Annuler</a>
            <button type="submit" <?= empty($clients) ? 'disabled' : '' ?>
                    style="padding:10px 28px;background:<?= empty($clients) ? '#ccc' : 'var(--navy)' ?>;color:#fff;border:0;border-radius:6px;font-weight:600;cursor:<?= empty($clients) ? 'not-allowed' : 'pointer' ?>;font-size:.9rem;">
                📤 Envoyer le message
            </button>
        </div>
    </form>
</div>
