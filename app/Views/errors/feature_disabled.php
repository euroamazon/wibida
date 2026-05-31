<?php
/**
 * Page affichée quand l'utilisateur tente d'accéder à un module
 * non inclus dans le plan d'abonnement du cabinet.
 */
$plan = CabinetPlan::current();
$cabinet = Tenant::cabinet() ?? $_SESSION['cabinet'] ?? [];
?>

<div style="max-width:640px;margin:40px auto;text-align:center;">
    <div class="card" style="padding:40px;">
        <div style="font-size:4rem;margin-bottom:15px;">🔒</div>
        <h2 style="color:var(--navy);margin-bottom:10px;">Module non disponible</h2>

        <p class="text-muted" style="margin:15px 0;font-size:1.05rem;">
            Ce module n'est pas inclus dans votre plan d'abonnement actuel.
        </p>

        <?php if ($plan && !empty($plan['name'])): ?>
        <div style="background:#eaf0f0;border-radius:10px;padding:15px;margin:20px 0;">
            <div class="text-muted fs-sm">Votre plan actuel</div>
            <div style="font-size:1.2rem;font-weight:600;color:var(--navy);margin-top:5px;">
                <?= e($plan['name']) ?>
            </div>
        </div>
        <?php endif; ?>

        <div style="background:#fdf3dd;border-left:3px solid var(--gold);padding:15px;border-radius:6px;margin:20px 0;text-align:left;">
            <strong>💡 Besoin de ce module ?</strong><br>
            <span class="text-muted">
                Contactez votre administrateur pour faire évoluer votre abonnement
                vers un plan supérieur.
            </span><br>
            <a href="mailto:contact@acoconsulting.ma">contact@acoconsulting.ma</a>
        </div>

        <div style="margin-top:20px;">
            <a href="/dashboard" class="btn btn-navy">Retour au tableau de bord</a>
        </div>
    </div>
</div>
