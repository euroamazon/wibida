<?php
/**
 * Page affichée quand l'abonnement ou la période d'essai du cabinet est expiré.
 * Intégrée dans le layout (avec sidebar), pas standalone.
 */
$plan = CabinetPlan::current();
$cabinet = Tenant::cabinet() ?? $_SESSION['cabinet'] ?? [];
$wasTrial = ($plan['cabinet_status'] ?? '') === 'expired'
    && !empty($plan['trial_ends_at'])
    && empty($plan['subscription_ends_at']);
$endDate = $plan['trial_ends_at'] ?? $plan['subscription_ends_at'] ?? null;
?>

<div style="max-width:640px;margin:40px auto;text-align:center;">
    <div class="card" style="padding:40px;">
        <div style="font-size:4rem;margin-bottom:15px;">⏰</div>
        <h2 style="color:var(--danger);margin-bottom:10px;">
            <?= $wasTrial ? 'Votre période d\'essai a expiré' : 'Votre abonnement a expiré' ?>
        </h2>

        <p class="text-muted" style="margin:15px 0;font-size:1.05rem;">
            <?php if ($wasTrial): ?>
                La période d'essai gratuite de votre cabinet
                <strong><?= e($cabinet['name'] ?? '') ?></strong> s'est terminée
                le <strong><?= $endDate ? date('d/m/Y', strtotime($endDate)) : '' ?></strong>.
            <?php else: ?>
                L'abonnement de votre cabinet <strong><?= e($cabinet['name'] ?? '') ?></strong>
                a expiré le <strong><?= $endDate ? date('d/m/Y', strtotime($endDate)) : '' ?></strong>.
            <?php endif; ?>
        </p>

        <p style="margin:15px 0;">
            Pour continuer à utiliser CabExpert, merci de contacter votre administrateur
            ou de renouveler votre abonnement.
        </p>

        <div style="background:#fdf3dd;border-left:3px solid var(--gold);padding:15px;border-radius:6px;margin:20px 0;text-align:left;">
            <strong>📧 Contact commercial</strong><br>
            <span class="text-muted">Pour réactiver votre compte, contactez-nous :</span><br>
            <a href="mailto:contact@acoconsulting.ma">contact@acoconsulting.ma</a>
        </div>

        <div style="margin-top:20px;">
            <a href="/logout" class="btn btn-out">Déconnexion</a>
        </div>
    </div>
</div>
