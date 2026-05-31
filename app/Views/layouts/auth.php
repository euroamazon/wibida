<?php
/**
 * Layout : pages d'authentification (login, mot de passe oublié, reset).
 * Variables attendues : $content, $pageTitle
 */
$pageTitle = $pageTitle ?? 'Connexion';
$appName = 'CabExpert';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?> — <?= $appName ?></title>
<link rel="stylesheet" href="/assets/css/app.css">
<style>
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:linear-gradient(135deg,#0b2b2f 0%,#155059 50%,#155059 100%);min-height:100vh;margin:0;padding:30px 16px;display:flex;flex-direction:column;align-items:center;justify-content:center;}
.auth-brand{text-align:center;margin-bottom:24px;}
.auth-brand .logo{font-size:1.8rem;font-weight:800;color:#fff;letter-spacing:-.02em;}
.auth-brand .tagline{color:rgba(255,255,255,.75);font-size:.85rem;margin-top:4px;}
.auth-card{background:#fff;border-radius:14px;padding:32px 28px;width:100%;max-width:420px;box-shadow:0 14px 50px rgba(0,0,0,.35);}
.auth-card h1{margin:0 0 18px;font-size:1.3rem;color:#0b2b2f;text-align:center;}
.auth-foot{margin-top:18px;color:rgba(255,255,255,.65);font-size:.78rem;text-align:center;}
.auth-foot a{color:rgba(255,255,255,.85);}
.flash{padding:11px 14px;border-radius:10px;margin-bottom:14px;font-size:.88rem;}
.flash-error{background:#fce9e7;color:#c0392b;border-left:4px solid #e0564a;}
.flash-success{background:#e6f6ef;color:#15663f;border-left:4px solid #1f9d6b;}
.flash-info{background:#e6f1f9;color:#155059;border-left:4px solid #2d7fb8;}
</style>
</head>
<body>
<div class="auth-brand">
    <div class="logo">📊 <?= $appName ?></div>
    <div class="tagline">Plateforme cabinets comptables</div>
</div>
<div class="auth-card">
    <?php if (function_exists('getFlash')):
        foreach (['error', 'success', 'info'] as $type):
            $msg = getFlash($type);
            if ($msg): ?>
            <div class="flash flash-<?= $type ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; endforeach; endif; ?>
    <?= $content ?? '' ?>
</div>
<div class="auth-foot">
    © <?= date('Y') ?> <?= $appName ?> · <a href="/">Retour à l'accueil</a>
</div>
</body>
</html>
