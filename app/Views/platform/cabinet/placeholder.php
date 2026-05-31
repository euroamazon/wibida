<?php
/**
 * Vue placeholder pour les onglets à implémenter dans les lots suivants.
 * Variables : $cabinet, $stats, $activeTab, $tabLabel, $lotNumber
 */
$cabId = (int)$cabinet['id'];
?>

<?php include __DIR__ . '/_header.php'; ?>

<div style="background:#fff;border-radius:10px;padding:48px 32px;box-shadow:0 2px 6px rgba(0,0,0,.06);text-align:center;max-width:700px;margin:30px auto;">
    <div style="font-size:3rem;margin-bottom:14px;opacity:.6;">🏗️</div>
    <h2 style="margin:0 0 10px;color:#155059;font-size:1.3rem;font-weight:700;">
        <?= e((string)($tabLabel ?? 'Onglet')) ?>
    </h2>
    <p style="margin:0 0 18px;color:#7e9094;font-size:.95rem;">
        Cet onglet sera enrichi au <strong>Lot <?= (int)($lotNumber ?? '?') ?></strong> du chantier "Espace super admin".
    </p>
    <div style="background:#e6f1f9;border:1px solid #e6f1f9;border-radius:10px;padding:14px 18px;color:#155059;font-size:.85rem;display:inline-block;text-align:left;max-width:520px;">
        <strong>📦 Lot 1 livré :</strong> fondations (SQL + helpers + coquille fiche cabinet + onglet Profil + onglet Modules)<br>
        <strong>📅 Prochain lot :</strong> à choisir avec Yassine
    </div>
    <div style="margin-top:24px;">
        <a href="/platform/cabinets/profile?id=<?= $cabId ?>" style="padding:9px 18px;background:#155059;color:#fff;text-decoration:none;border-radius:10px;font-size:.88rem;font-weight:600;">
            ← Retour au profil
        </a>
    </div>
</div>
