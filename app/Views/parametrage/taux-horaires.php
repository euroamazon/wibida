<?php
/**
 * Vue : gestion des taux horaires.
 * Variables : $users, $nbWithoutRate, $nbDefined, $avgRate
 */
$flash = getFlash();

// Grouper par rôle pour affichage
$byRole = [];
foreach ($users as $u) {
    $roleLabel = $u['role_label'] ?: ucfirst($u['role_name'] ?? 'Sans rôle');
    if (!isset($byRole[$roleLabel])) {
        $byRole[$roleLabel] = [];
    }
    $byRole[$roleLabel][] = $u;
}
?>

<div style="padding:24px;max-width:1100px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;">
        <a href="/parametrage" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Paramétrage</a>
        <h1 style="font-size:1.6rem;color:var(--navy);margin:8px 0 4px 0;">💰 Taux horaires des collaborateurs</h1>
        <p style="color:#7e9094;margin:0;font-size:.92rem;">
            Coût horaire de revient pour le cabinet (en MAD). Utilisé pour calculer la rentabilité par client.
        </p>
    </div>

    <?php if ($flash): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:<?= $flash['type']==='success'?'#e6f6ef':($flash['type']==='error'?'#fce9e7':'#fdf3dd') ?>;color:<?= $flash['type']==='success'?'#1f9d6b':($flash['type']==='error'?'#b8392f':'#c98a1e') ?>;font-size:.88rem;">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Stats résumé -->
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:22px;">
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #1f9d6b;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">✓ Définis</div>
            <div style="font-size:1.6rem;font-weight:800;color:#1f9d6b;margin-top:4px;">
                <?= (int)$nbDefined ?> / <?= count($users) ?>
            </div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid <?= $nbWithoutRate > 0 ? '#e0564a' : '#1f9d6b' ?>;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">⚠️ Manquants</div>
            <div style="font-size:1.6rem;font-weight:800;color:<?= $nbWithoutRate > 0 ? '#e0564a' : '#1f9d6b' ?>;margin-top:4px;">
                <?= (int)$nbWithoutRate ?>
            </div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #e0a82e;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📊 Taux moyen</div>
            <div style="font-size:1.6rem;font-weight:800;color:#e0a82e;margin-top:4px;">
                <?= number_format($avgRate, 0, ',', ' ') ?> MAD/h
            </div>
        </div>
    </div>

    <!-- Avertissement si manquants -->
    <?php if ($nbWithoutRate > 0): ?>
    <div style="background:#fdf3dd;border:1px solid #f2c14e;border-radius:10px;padding:14px 18px;margin-bottom:22px;color:#c98a1e;">
        ⚠️ <strong><?= (int)$nbWithoutRate ?> collaborateur<?= $nbWithoutRate > 1 ? 's' : '' ?> n'<?= $nbWithoutRate > 1 ? 'ont' : 'a' ?> pas de taux défini.</strong>
        Leur temps ne sera pas comptabilisé dans le coût des clients. Définissez leurs taux pour des analyses de rentabilité précises.
    </div>
    <?php endif; ?>

    <!-- Aide pratique -->
    <div style="background:#e6f1f9;border:1px solid #cfe6f5;border-radius:10px;padding:14px 18px;margin-bottom:22px;color:#155059;font-size:.86rem;line-height:1.6;">
        💡 <strong>Comment estimer un taux horaire de coût ?</strong><br>
        Coût horaire = (Salaire mensuel brut + Charges patronales + Frais fixes) / Heures travaillées par mois.<br>
        <strong>Estimations indicatives au Maroc :</strong> Stagiaire ~50-80 MAD/h · Assistant 80-120 MAD/h · Comptable 120-200 MAD/h · Expert 200-350 MAD/h
    </div>

    <!-- Formulaire -->
    <form method="POST" action="/parametrage/taux-horaires/save" id="ratesForm">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <?php foreach ($byRole as $roleLabel => $roleUsers): ?>
        <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:14px;overflow:hidden;">
            <div style="padding:12px 18px;background:#f4f7f7;border-bottom:1px solid #dde6e6;">
                <h3 style="margin:0;color:var(--navy);font-size:.95rem;font-weight:700;">
                    <?= e($roleLabel) ?>
                    <span style="color:#9aa9ab;font-weight:400;font-size:.82rem;">(<?= count($roleUsers) ?>)</span>
                </h3>
            </div>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
                    <thead style="background:#f4f7f7;border-bottom:1px solid #dde6e6;">
                        <tr>
                            <th style="padding:9px 14px;text-align:left;font-weight:700;color:#5a6b6e;width:35%;">Collaborateur</th>
                            <th style="padding:9px 14px;text-align:left;font-weight:700;color:#5a6b6e;width:35%;">Email</th>
                            <th style="padding:9px 14px;text-align:right;font-weight:700;color:#5a6b6e;">Taux (MAD/h)</th>
                            <th style="padding:9px 14px;text-align:center;font-weight:700;color:#5a6b6e;width:60px;">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($roleUsers as $u):
                            $rate = (float)$u['taux_horaire_cout'];
                            $isInactive = ($u['status'] ?? 'active') !== 'active';
                        ?>
                        <tr style="border-bottom:1px solid #eaf0f0;<?= $isInactive ? 'opacity:.5;' : '' ?>">
                            <td style="padding:10px 14px;color:var(--navy);font-weight:600;">
                                <?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: '—') ?>
                                <?php if ($isInactive): ?>
                                <span style="color:#9aa9ab;font-size:.75rem;font-weight:400;margin-left:6px;">(inactif)</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:10px 14px;color:#7e9094;font-size:.82rem;">
                                <?= e($u['email'] ?? '—') ?>
                            </td>
                            <td style="padding:10px 14px;text-align:right;">
                                <input type="number" name="rates[<?= (int)$u['id'] ?>]"
                                       value="<?= $rate > 0 ? number_format($rate, 2, '.', '') : '' ?>"
                                       placeholder="0.00"
                                       step="0.01" min="0" max="9999"
                                       style="width:120px;padding:6px 10px;border:1px solid <?= $rate <= 0 ? '#f0a59d' : '#b6c4c4' ?>;border-radius:6px;font-size:.88rem;text-align:right;<?= $rate <= 0 ? 'background:#fce9e7;' : '' ?>">
                                <span style="color:#9aa9ab;font-size:.78rem;margin-left:4px;">MAD/h</span>
                            </td>
                            <td style="padding:10px 14px;text-align:center;">
                                <?php if ($rate > 0): ?>
                                <span style="color:#1f9d6b;font-size:1rem;" title="Taux défini">✓</span>
                                <?php else: ?>
                                <span style="color:#e0564a;font-size:1rem;" title="Taux manquant">⚠️</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($users)): ?>
        <div style="background:#fff;border-radius:10px;padding:40px 20px;text-align:center;color:#9aa9ab;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <div style="font-size:2.5rem;margin-bottom:10px;">👥</div>
            <p style="margin:0;">Aucun collaborateur dans le cabinet.</p>
        </div>
        <?php else: ?>

        <!-- Boutons -->
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:18px;">
            <a href="/parametrage" style="color:#7e9094;text-decoration:none;font-size:.88rem;">← Annuler</a>
            <button type="submit" style="padding:10px 24px;background:linear-gradient(135deg,#155059,#155059);color:#fff;border:0;border-radius:6px;font-size:.92rem;font-weight:600;cursor:pointer;">
                💾 Sauvegarder tous les taux
            </button>
        </div>
        <?php endif; ?>
    </form>

</div>

<style>
@media (max-width: 768px) {
    div[style*="grid-template-columns:repeat(3,1fr)"] {
        grid-template-columns: 1fr !important;
    }
}
</style>
