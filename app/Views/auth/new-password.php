<?php
$brandName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
$brandLogo = class_exists('PlatformSettings') ? PlatformSettings::get('app_logo_url', '') : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nouveau mot de passe — <?= e($brandName) ?></title>
<link rel="stylesheet" href="/css/style.css">
<?php if (class_exists('PlatformSettings')) { echo PlatformSettings::brandingStyleBlock(); } ?>
</head>
<body>
<?php $flash = getFlash(); ?>
<div class="platform-login-wrap">
    <div class="platform-lcard">
        <?php if (!empty($brandLogo)): ?>
        <div style="text-align:center;margin-bottom:18px;"><img src="<?= e($brandLogo) ?>" alt="<?= e($brandName) ?>" style="max-height:60px;max-width:200px;object-fit:contain;"></div>
        <?php else: ?>
        <div class="logo"><?= e($brandName) ?></div>
        <?php endif; ?>
        <p class="subtitle">Définir un nouveau mot de passe</p>

        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <form method="POST" action="/password/new">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="fg">
                <label>Nouveau mot de passe</label>
                <input type="password" name="password" required minlength="8" placeholder="Min. 8 caractères">
            </div>
            <div class="fg">
                <label>Confirmer</label>
                <input type="password" name="password_confirm" required placeholder="Confirmer le mot de passe">
            </div>
            <button type="submit" class="btn btn-navy btn-block">Enregistrer</button>
        </form>
    </div>
</div>
</body>
</html>
