<div style="padding:25px;max-width:1000px;margin:0 auto;">

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:20px;flex-wrap:wrap;gap:15px;">
        <div>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">⚙️ Taux de TVA</h1>
            <p style="color:var(--text-light);margin:0;font-size:.9rem;">
                Configurez les taux de TVA utilisables dans la saisie comptable.
            </p>
        </div>
        <button onclick="document.getElementById('addForm').style.display='block'" style="padding:10px 16px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">
            ➕ Ajouter un taux
        </button>
    </div>

    <!-- Flash -->
    <?php $_flash = getFlash(); ?>
    <?php if ($_flash && $_flash['type'] === 'success'): ?>
    <div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#15663f;"><?= e($_flash['message']) ?></div>
    <?php elseif ($_flash && $_flash['type'] === 'info'): ?>
    <div style="background:#fdf3dd;border-left:4px solid #c98a1e;border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#c98a1e;"><?= e($_flash['message']) ?></div>
    <?php elseif ($_flash && $_flash['type'] === 'error'): ?>
    <div style="background:#fce9e7;border-left:4px solid var(--danger);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#e0564a;"><?= e($_flash['message']) ?></div>
    <?php endif; ?>

    <!-- Info contexte Maroc -->
    <div style="background:#e6f1f9;border-left:4px solid #2d7fb8;border-radius:6px;padding:12px 14px;margin-bottom:20px;font-size:.82rem;color:#155059;">
        🇲🇦 <strong>Taux officiels Maroc :</strong>
        <span style="margin-left:8px;">0% (exonéré) · 7% (super-réduit) · 10% (réduit) · 14% (intermédiaire) · 20% (normal)</span>
    </div>

    <!-- Formulaire d'ajout (caché par défaut) -->
    <div id="addForm" style="display:none;background:#fff;border-radius:10px;padding:20px;margin-bottom:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);border:2px dashed var(--gold);">
        <h3 style="color:var(--navy);margin:0 0 12px 0;font-size:1rem;">➕ Nouveau taux de TVA</h3>
        <form method="POST" action="/parametres/taux-tva/store">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <div style="display:grid;grid-template-columns:120px 1fr;gap:10px;margin-bottom:10px;">
                <div>
                    <label style="display:block;font-size:.8rem;color:var(--navy);font-weight:500;margin-bottom:4px;">Taux (%) *</label>
                    <input type="number" name="rate" step="0.01" min="0" max="100" required
                           placeholder="20"
                           style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                </div>
                <div>
                    <label style="display:block;font-size:.8rem;color:var(--navy);font-weight:500;margin-bottom:4px;">Libellé *</label>
                    <input type="text" name="label" required maxlength="100"
                           placeholder="Ex: Taux spécial export"
                           style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.9rem;">
                </div>
            </div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:.8rem;color:var(--navy);font-weight:500;margin-bottom:4px;">Description</label>
                <textarea name="description" rows="2" placeholder="Usages typiques, notes..."
                          style="width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;resize:vertical;"></textarea>
            </div>
            <div style="margin-bottom:12px;">
                <label style="font-size:.85rem;cursor:pointer;">
                    <input type="checkbox" name="is_default" value="1" style="margin-right:5px;">
                    Définir comme <strong>taux par défaut</strong> (présélectionné lors de la saisie)
                </label>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" onclick="document.getElementById('addForm').style.display='none'" style="padding:8px 14px;background:#eaf0f0;color:#555;border:0;border-radius:6px;cursor:pointer;font-size:.85rem;">Annuler</button>
                <button type="submit" style="padding:8px 18px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.85rem;">
                    💾 Enregistrer
                </button>
            </div>
        </form>
    </div>

    <!-- Liste des taux -->
    <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <?php if (empty($rates)): ?>
        <div style="padding:50px 20px;text-align:center;color:var(--text-light);">
            <div style="font-size:3rem;margin-bottom:10px;">💰</div>
            <h3 style="color:var(--navy);margin-bottom:10px;">Aucun taux configuré</h3>
            <p style="font-size:.9rem;">Ajoutez les taux de TVA utilisés par votre cabinet.</p>
        </div>
        <?php else: ?>
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#f4f7f7;border-bottom:2px solid #dde6e6;">
                    <th style="padding:12px;text-align:center;font-size:.8rem;color:var(--navy);font-weight:600;width:80px;">Taux</th>
                    <th style="padding:12px;text-align:left;font-size:.8rem;color:var(--navy);font-weight:600;">Libellé</th>
                    <th style="padding:12px;text-align:left;font-size:.8rem;color:var(--navy);font-weight:600;">Description</th>
                    <th style="padding:12px;text-align:center;font-size:.8rem;color:var(--navy);font-weight:600;">Statut</th>
                    <th style="padding:12px;text-align:center;font-size:.8rem;color:var(--navy);font-weight:600;">Utilisation</th>
                    <th style="padding:12px;text-align:center;font-size:.8rem;color:var(--navy);font-weight:600;width:160px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rates as $r): ?>
                <tr style="border-bottom:1px solid #eaf0f0;<?= !$r['is_active'] ? 'opacity:.6;' : '' ?>" id="row_<?= (int)$r['id'] ?>">
                    <td style="padding:12px;text-align:center;">
                        <span style="display:inline-block;background:var(--gold);color:var(--navy);padding:4px 12px;border-radius:18px;font-weight:700;font-size:.95rem;">
                            <?= number_format($r['rate'], $r['rate'] == (int)$r['rate'] ? 0 : 2) ?>%
                        </span>
                    </td>
                    <td style="padding:12px;font-weight:500;color:var(--navy);">
                        <?= e($r['label']) ?>
                        <?php if ($r['is_default']): ?>
                        <span style="background:#fdf3dd;color:#c98a1e;padding:2px 8px;border-radius:10px;font-size:.65rem;margin-left:5px;">⭐ Défaut</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px;color:var(--text-light);font-size:.85rem;">
                        <?= e($r['description'] ?? '—') ?>
                    </td>
                    <td style="padding:12px;text-align:center;">
                        <?php if ($r['is_active']): ?>
                        <span style="background:#e6f6ef;color:#15663f;padding:2px 10px;border-radius:10px;font-size:.72rem;font-weight:600;">✅ Actif</span>
                        <?php else: ?>
                        <span style="background:#eaf0f0;color:#666;padding:2px 10px;border-radius:10px;font-size:.72rem;">⏸ Inactif</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px;text-align:center;font-size:.82rem;color:var(--text-light);">
                        <?php if ((int)$r['usage_count'] > 0): ?>
                        📝 <?= (int)$r['usage_count'] ?> ligne<?= $r['usage_count'] > 1 ? 's' : '' ?>
                        <?php else: ?>
                        <span style="color:#999;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px;text-align:center;white-space:nowrap;">
                        <button onclick="toggleEdit(<?= (int)$r['id'] ?>)" title="Modifier" style="padding:6px 10px;background:#eaf0f0;color:var(--navy);border:0;border-radius:6px;cursor:pointer;font-size:.78rem;">
                            ✏️
                        </button>
                        <form method="POST" action="/parametres/taux-tva/delete" style="display:inline;"
                              data-confirm="<?= (int)$r['usage_count'] > 0 ? 'Ce taux est utilisé. Il sera désactivé. Continuer ?' : 'Supprimer ce taux ?' ?>">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" title="Supprimer" style="padding:6px 10px;background:#fce9e7;color:#e0564a;border:0;border-radius:6px;cursor:pointer;font-size:.78rem;">
                                🗑
                            </button>
                        </form>
                    </td>
                </tr>

                <!-- Row édition (cachée par défaut) -->
                <tr id="edit_<?= (int)$r['id'] ?>" style="display:none;background:#fdf3dd;">
                    <td colspan="6" style="padding:15px;">
                        <form method="POST" action="/parametres/taux-tva/update">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <div style="display:grid;grid-template-columns:100px 1fr 1fr 120px;gap:10px;margin-bottom:10px;align-items:end;">
                                <div>
                                    <label style="display:block;font-size:.75rem;color:var(--navy);font-weight:500;margin-bottom:3px;">Taux (%)</label>
                                    <input type="number" name="rate" step="0.01" min="0" max="100" required value="<?= $r['rate'] ?>"
                                           style="width:100%;padding:6px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
                                </div>
                                <div>
                                    <label style="display:block;font-size:.75rem;color:var(--navy);font-weight:500;margin-bottom:3px;">Libellé</label>
                                    <input type="text" name="label" required value="<?= e($r['label']) ?>"
                                           style="width:100%;padding:6px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
                                </div>
                                <div>
                                    <label style="display:block;font-size:.75rem;color:var(--navy);font-weight:500;margin-bottom:3px;">Description</label>
                                    <input type="text" name="description" value="<?= e($r['description'] ?? '') ?>"
                                           style="width:100%;padding:6px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
                                </div>
                                <div style="font-size:.78rem;line-height:1.8;">
                                    <label style="cursor:pointer;display:block;">
                                        <input type="checkbox" name="is_active" value="1" <?= $r['is_active'] ? 'checked' : '' ?>>
                                        Actif
                                    </label>
                                    <label style="cursor:pointer;display:block;">
                                        <input type="checkbox" name="is_default" value="1" <?= $r['is_default'] ? 'checked' : '' ?>>
                                        Par défaut
                                    </label>
                                </div>
                            </div>
                            <div style="display:flex;justify-content:flex-end;gap:10px;">
                                <button type="button" onclick="toggleEdit(<?= (int)$r['id'] ?>)" style="padding:6px 12px;background:#fff;color:#555;border:1px solid #ddd;border-radius:6px;cursor:pointer;font-size:.8rem;">Annuler</button>
                                <button type="submit" style="padding:6px 14px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.8rem;">💾 Enregistrer</button>
                            </div>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Retour -->
    <div style="margin-top:20px;">
        <a href="/production" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour à la production</a>
    </div>

</div>

<script>
function toggleEdit(id) {
    var row = document.getElementById('row_' + id);
    var edit = document.getElementById('edit_' + id);
    if (edit.style.display === 'none') {
        edit.style.display = '';
        row.style.opacity = '.5';
    } else {
        edit.style.display = 'none';
        row.style.opacity = '';
    }
}
</script>
