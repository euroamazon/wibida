<div style="padding:25px;max-width:900px;margin:0 auto;">

    <a href="/clients" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour à la liste</a>

    <h1 style="font-size:1.5rem;color:var(--navy);margin:10px 0 20px 0;">
        <?= $client ? '✏️ Modifier — ' . e($client['name']) : '➕ Nouveau client' ?>
    </h1>

    <form method="POST" action="/clients/save" style="background:#fff;border-radius:10px;padding:25px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <?php if ($client): ?>
        <input type="hidden" name="id" value="<?= (int)$client['id'] ?>">
        <?php endif; ?>

        <!-- Type + Statut -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:20px;">
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Type</label>
                <select name="type" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                    <option value="personne_morale"  <?= ($client['type'] ?? 'personne_morale') === 'personne_morale' ? 'selected' : '' ?>>🏢 Personne morale (société)</option>
                    <option value="personne_physique" <?= ($client['type'] ?? '') === 'personne_physique' ? 'selected' : '' ?>>👤 Personne physique</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Statut</label>
                <select name="status" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                    <option value="active"   <?= ($client['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>🟢 Actif</option>
                    <option value="inactive" <?= ($client['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>⚪ Inactif</option>
                </select>
            </div>
        </div>

        <!-- Nom + Contact -->
        <div style="margin-bottom:20px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Nom / Raison sociale *</label>
            <input type="text" name="name" required value="<?= e($client['name'] ?? '') ?>"
                   placeholder="Ex: ATLAS TRADING SARL"
                   style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.95rem;">
        </div>

        <div style="margin-bottom:20px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Nom du contact (personne à contacter)</label>
            <input type="text" name="contact_name" value="<?= e($client['contact_name'] ?? '') ?>"
                   placeholder="Ex: Mohamed Alaoui"
                   style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.95rem;">
        </div>

        <!-- Section juridique -->
        <h2 style="font-size:1rem;color:var(--navy);margin:25px 0 12px 0;padding-bottom:8px;border-bottom:2px solid var(--gold);">📋 Informations juridiques</h2>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:20px;">
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">ICE (Identifiant Commun Entreprise)</label>
                <input type="text" name="ice" value="<?= e($client['ice'] ?? '') ?>"
                       placeholder="15 chiffres"
                       style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
            </div>
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">RC (Registre Commerce)</label>
                <input type="text" name="rc" value="<?= e($client['rc'] ?? '') ?>"
                       placeholder="Ex: 12345"
                       style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
            </div>
        </div>

        <div style="margin-bottom:20px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Secteur d'activité</label>
            <input type="text" name="sector" value="<?= e($client['sector'] ?? '') ?>"
                   placeholder="Ex: Commerce de gros, BTP, Services IT..."
                   style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
        </div>

        <!-- Section coordonnées -->
        <h2 style="font-size:1rem;color:var(--navy);margin:25px 0 12px 0;padding-bottom:8px;border-bottom:2px solid var(--gold);">📧 Coordonnées</h2>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:20px;">
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">
                    Email
                    <span style="font-weight:400;color:var(--text-light);font-size:.75rem;">(pour accès portail)</span>
                </label>
                <input type="email" name="email" value="<?= e($client['email'] ?? '') ?>"
                       placeholder="contact@societe.ma"
                       style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
            </div>
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Téléphone</label>
                <input type="tel" name="phone" value="<?= e($client['phone'] ?? '') ?>"
                       placeholder="+212 6XX XX XX XX"
                       style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:2fr 1fr;gap:15px;margin-bottom:20px;">
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Adresse</label>
                <input type="text" name="address" value="<?= e($client['address'] ?? '') ?>"
                       placeholder="Ex: 12 rue Ibn Khaldoun"
                       style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
            </div>
            <div>
                <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Ville</label>
                <input type="text" name="city" value="<?= e($client['city'] ?? '') ?>"
                       placeholder="Casablanca"
                       style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
            </div>
        </div>

        <!-- Notes -->
        <div style="margin-bottom:25px;">
            <label style="display:block;font-weight:600;color:var(--navy);font-size:.85rem;margin-bottom:6px;">Notes internes</label>
            <textarea name="notes" rows="3"
                      placeholder="Informations complémentaires, historique, particularités..."
                      style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;resize:vertical;"><?= e($client['notes'] ?? '') ?></textarea>
        </div>

        <!-- Actions -->
        <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid #eaf0f0;padding-top:20px;">
            <a href="<?= $client ? '/clients/show?id=' . (int)$client['id'] : '/clients' ?>" style="padding:10px 20px;background:#eaf0f0;color:#555;text-decoration:none;border-radius:6px;font-size:.9rem;">
                Annuler
            </a>
            <button type="submit" style="padding:10px 28px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">
                <?= $client ? '💾 Enregistrer les modifications' : '➕ Créer le client' ?>
            </button>
        </div>
    </form>

    <!-- Bloc d'archivage si en édition -->
    <?php if ($client): ?>
    <div style="background:#fff;border-radius:10px;padding:18px 25px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-top:20px;border-left:4px solid var(--danger);">
        <h3 style="font-size:.95rem;color:var(--danger);margin:0 0 6px 0;">⚠️ Zone dangereuse</h3>
        <p style="color:var(--text-light);font-size:.85rem;margin:0 0 10px 0;">
            L'archivage conserve les données mais masque le client des listes. Impossible d'archiver s'il a encore des dossiers actifs.
        </p>
        <form method="POST" action="/clients/delete" data-confirm="Archiver ce client ? (Les dossiers doivent avoir été clôturés avant)">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="id" value="<?= (int)$client['id'] ?>">
            <button type="submit" style="padding:8px 14px;background:#fff;color:var(--danger);border:1px solid var(--danger);border-radius:6px;font-size:.85rem;cursor:pointer;">
                🗑️ Archiver ce client
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>
