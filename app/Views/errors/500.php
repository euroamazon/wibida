<?php
/**
 * Vue : Erreur serveur 500 (générique).
 * Affichée quand l'app rencontre une exception non gérée.
 */
$pageTitle = $pageTitle ?? 'Erreur serveur';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Erreur — CabExpert</title>
<style>
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:linear-gradient(135deg,#0b2b2f 0%,#155059 100%);color:#dde6e6;margin:0;padding:30px;min-height:100vh;display:flex;align-items:center;justify-content:center;}
.box{background:#fff;color:#0b2b2f;max-width:560px;padding:40px 36px;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.3);text-align:center;}
.icon{font-size:4rem;margin-bottom:12px;}
h1{color:#e0564a;margin:0 0 8px;font-size:1.6rem;}
p{color:#5a6b6e;line-height:1.6;margin:8px 0;}
.code{display:inline-block;background:#eaf0f0;color:#7e9094;padding:6px 14px;border-radius:6px;font-family:monospace;font-size:.82rem;margin-top:10px;}
.btn{display:inline-block;background:linear-gradient(135deg,#155059 0%,#155059 100%);color:#fff;padding:11px 26px;border-radius:10px;text-decoration:none;font-weight:600;margin-top:18px;}
.btn:hover{opacity:.9;}
</style>
</head>
<body>
<div class="box">
    <div class="icon">⚠️</div>
    <h1>Erreur serveur</h1>
    <p>Nous sommes désolés, une erreur inattendue s'est produite.</p>
    <p>Nos équipes ont été notifiées et travaillent sur le problème.</p>
    <a href="/" class="btn">← Retour à l'accueil</a>
    <div class="code">Code : <?= date('YmdHis') ?></div>
</div>
</body>
</html>
