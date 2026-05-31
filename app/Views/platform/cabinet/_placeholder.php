<?php
/**
 * Partial : placeholder pour les onglets pas encore livrés (Lots 2-6).
 * Variables : $cabinet, $stats, $activeTab, $placeholderTitle, $placeholderLot, $placeholderDesc
 */
include APP_PATH . '/Views/platform/cabinet/_tabs_header.php';
?>

<div style="background:#fff;border-radius:0 0 12px 12px;padding:50px 30px;box-shadow:0 2px 8px rgba(0,0,0,.06);text-align:center;">

    <div style="font-size:3.5rem;margin-bottom:14px;">🚧</div>

    <h2 style="margin:0 0 8px;color:#155059;font-size:1.4rem;font-weight:700;">
        <?= e((string)$placeholderTitle) ?>
    </h2>

    <p style="margin:0 0 24px;color:#7e9094;font-size:.95rem;max-width:560px;margin-left:auto;margin-right:auto;">
        <?= e((string)$placeholderDesc) ?>
    </p>

    <div style="display:inline-block;background:#fdf3dd;border:1px solid #f2c14e;color:#c98a1e;
                padding:12px 22px;border-radius:10px;font-size:.88rem;font-weight:600;">
        ⏳ Disponible bientôt — <?= e((string)$placeholderLot) ?>
    </div>

    <div style="margin-top:30px;padding-top:24px;border-top:1px solid #eaf0f0;">
        <p style="margin:0;color:#9aa9ab;font-size:.82rem;">
            En attendant, l'onglet <a href="/platform/cabinets/show?id=<?= (int)$cabinet['id'] ?>"
                                      style="color:#155059;font-weight:600;text-decoration:none;">📋 Profil</a>
            est pleinement fonctionnel.
        </p>
    </div>
</div>
