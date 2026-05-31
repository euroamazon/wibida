<?php
$brandName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
$brandLogo = class_exists('PlatformSettings') ? PlatformSettings::get('app_logo_url', '') : '';
$brandTagline = class_exists('PlatformSettings') ? PlatformSettings::get('app_tagline', "Plateforme de gestion pour cabinets d'expertise comptable") : "Plateforme de gestion pour cabinets d'expertise comptable";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — <?= e($cabinet['name'] ?? $brandName) ?></title>
<link rel="stylesheet" href="/css/style.css">
<?php if (class_exists('PlatformSettings')) { echo PlatformSettings::brandingStyleBlock(); } ?>
</head>
<body>
<?php $flash = getFlash(); ?>
<div class="tl-split">
    <div class="tl-left">
        <?php if (!empty($brandLogo)): ?>
        <div style="margin-bottom:18px;"><img src="<?= e($brandLogo) ?>" alt="<?= e($brandName) ?>" style="max-height:60px;max-width:200px;object-fit:contain;"></div>
        <?php else: ?>
        <div class="logo"><?= e($brandName) ?></div>
        <?php endif; ?>
        <div class="tagline"><?= e($brandTagline) ?></div>
        <div style="display:flex;gap:20px;margin-top:20px;">
            <div style="text-align:center;"><div style="font-size:2rem;font-weight:700;color:var(--gold);">25+</div><div style="font-size:.8rem;color:rgba(255,255,255,.5);">Modules</div></div>
            <div style="text-align:center;"><div style="font-size:2rem;font-weight:700;color:var(--gold);">8</div><div style="font-size:.8rem;color:rgba(255,255,255,.5);">Rôles</div></div>
            <div style="text-align:center;"><div style="font-size:2rem;font-weight:700;color:var(--gold);">100%</div><div style="font-size:.8rem;color:rgba(255,255,255,.5);">Sécurisé</div></div>
        </div>
    </div>
    <div class="tl-right">
        <div class="tl-form">
            <h2>Connexion</h2>
            <?php if (!empty($cabinet['name'])): ?>
            <p class="sub" style="font-weight:600;color:var(--navy);font-size:1.05rem;">
                <?= e($cabinet['name']) ?>
            </p>
            <p class="sub">Accédez à votre espace de travail</p>
            <?php else: ?>
            <p class="sub">Accédez à votre espace de travail</p>
            <?php endif; ?>

            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <form method="POST" action="/login">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

                <div class="fg">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="votre@email.com" autofocus>
                </div>
                <div class="fg">
                    <label>Mot de passe</label>
                    <input type="password" name="password" required placeholder="••••••••">
                </div>
                <button type="submit" class="btn btn-navy btn-block btn-lg">Se connecter</button>
            </form>

            <div style="margin-top:15px;text-align:center;">
                <a href="/password/reset" style="font-size:.85rem;">Mot de passe oublié ?</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
