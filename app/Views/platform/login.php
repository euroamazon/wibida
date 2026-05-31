<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Super Admin — CabExpert Platform</title>
<link rel="stylesheet" href="/css/style.css">
</head>
<body>
<?php $flash = getFlash(); ?>
<div class="platform-login-wrap">
    <div class="platform-lcard">
        <div class="badge-platform">Super Administration</div>
        <div class="logo">CabExpert</div>
        <p class="subtitle">Plateforme de gestion multi-cabinets</p>

        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <form method="POST" action="/platform/login">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <div class="fg">
                <label>Email administrateur</label>
                <input type="email" name="email" required placeholder="admin@cabexpert.com" autofocus>
            </div>
            <div class="fg">
                <label>Mot de passe</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-gold btn-block btn-lg">Accéder à la plateforme</button>
        </form>
        <div style="margin-top:15px;">
            <a href="/login" style="font-size:.85rem;color:var(--text-light);">← Connexion cabinet</a>
        </div>
    </div>
</div>
</body>
</html>
