<?php
/**
 * Onglet Profil cabinet (Lot 1).
 * Variables : $cabinet, $stats, $activeTab
 */
$cabId = (int)$cabinet['id'];
?>

<?php include __DIR__ . '/_header.php'; ?>

<div style="max-width:1100px;">

<form method="POST" action="/platform/cabinets/save-profile" autocomplete="off">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
    <input type="hidden" name="id" value="<?= $cabId ?>">

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">

        <!-- Informations principales -->
        <div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h2 style="margin:0 0 14px;color:#155059;font-size:1.05rem;font-weight:700;">📝 Informations principales</h2>

            <div class="fg" style="margin-bottom:12px;">
                <label style="display:block;font-size:.78rem;font-weight:600;color:#5a6b6e;margin-bottom:4px;">Nom du cabinet *</label>
                <input type="text" name="name" required value="<?= e((string)$cabinet['name']) ?>"
                       style="width:100%;padding:8px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;">
            </div>

            <div class="fg" style="margin-bottom:12px;">
                <label style="display:block;font-size:.78rem;font-weight:600;color:#5a6b6e;margin-bottom:4px;">Email principal *</label>
                <input type="email" name="email" required value="<?= e((string)($cabinet['email'] ?? '')) ?>"
                       style="width:100%;padding:8px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
                <div class="fg">
                    <label style="display:block;font-size:.78rem;font-weight:600;color:#5a6b6e;margin-bottom:4px;">Téléphone</label>
                    <input type="text" name="phone" value="<?= e((string)($cabinet['phone'] ?? '')) ?>"
                           style="width:100%;padding:8px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;">
                </div>
                <div class="fg">
                    <label style="display:block;font-size:.78rem;font-weight:600;color:#5a6b6e;margin-bottom:4px;">Ville</label>
                    <input type="text" name="city" value="<?= e((string)($cabinet['city'] ?? '')) ?>"
                           style="width:100%;padding:8px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;">
                </div>
            </div>

            <div class="fg" style="margin-bottom:0;">
                <label style="display:block;font-size:.78rem;font-weight:600;color:#5a6b6e;margin-bottom:4px;">Adresse</label>
                <input type="text" name="address" value="<?= e((string)($cabinet['address'] ?? '')) ?>"
                       style="width:100%;padding:8px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;">
            </div>
        </div>

        <!-- Identifiants fiscaux + technique -->
        <div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <h2 style="margin:0 0 14px;color:#155059;font-size:1.05rem;font-weight:700;">🇲🇦 Identifiants fiscaux marocains</h2>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
                <div class="fg">
                    <label style="display:block;font-size:.78rem;font-weight:600;color:#5a6b6e;margin-bottom:4px;">ICE</label>
                    <input type="text" name="ice" value="<?= e((string)($cabinet['ice'] ?? '')) ?>" placeholder="001234567000089"
                           style="width:100%;padding:8px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;font-family:monospace;">
                </div>
                <div class="fg">
                    <label style="display:block;font-size:.78rem;font-weight:600;color:#5a6b6e;margin-bottom:4px;">RC</label>
                    <input type="text" name="rc" value="<?= e((string)($cabinet['rc'] ?? '')) ?>" placeholder="123456"
                           style="width:100%;padding:8px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;font-family:monospace;">
                </div>
            </div>

            <h2 style="margin:18px 0 10px;color:#7e9094;font-size:.85rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;">🔧 Informations techniques</h2>

            <div style="background:#f4f7f7;border-radius:10px;padding:11px 13px;font-size:.82rem;color:#5a6b6e;">
                <div style="margin-bottom:6px;"><strong>Slug :</strong> <code style="background:#fff;padding:1px 6px;border-radius:6px;color:#155059;"><?= e((string)($cabinet['slug'] ?? '—')) ?></code></div>
                <div style="margin-bottom:6px;"><strong>ID :</strong> #<?= $cabId ?></div>
                <div style="margin-bottom:6px;"><strong>Créé le :</strong> <?= !empty($cabinet['created_at']) ? e(formatDateTime($cabinet['created_at'])) : '—' ?></div>
                <div><strong>Dernière MAJ :</strong> <?= !empty($cabinet['updated_at']) ? e(formatDateTime($cabinet['updated_at'])) : '—' ?></div>
            </div>
        </div>

    </div>

    <!-- Notes internes super admin -->
    <div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-top:18px;">
        <h2 style="margin:0 0 8px;color:#155059;font-size:1.05rem;font-weight:700;">📓 Notes internes (super admin)</h2>
        <p style="margin:0 0 10px;color:#7e9094;font-size:.82rem;">
            Visible uniquement par les super admins. Utile pour : contrats spéciaux, contacts, historique support.
        </p>
        <textarea name="internal_notes" rows="4" placeholder="Ex : Contrat signé en novembre 2025, contact principal Mr Alami au 0612345678…"
                  style="width:100%;padding:10px 12px;border:1px solid #b6c4c4;border-radius:6px;font-size:.88rem;resize:vertical;"><?= e((string)($cabinet['internal_notes'] ?? '')) ?></textarea>
    </div>

    <div style="margin-top:18px;display:flex;gap:10px;justify-content:flex-end;">
        <a href="/platform/cabinets" style="padding:9px 18px;background:#fff;color:#5a6b6e;text-decoration:none;border:1px solid #b6c4c4;border-radius:10px;font-size:.88rem;font-weight:600;">
            ← Retour à la liste
        </a>
        <button type="submit" style="padding:9px 22px;background:#1f9d6b;color:#fff;border:0;border-radius:10px;font-size:.88rem;font-weight:700;cursor:pointer;">
            💾 Enregistrer le profil
        </button>
    </div>
</form>

</div>
