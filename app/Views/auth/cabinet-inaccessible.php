<?php
$brandName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cabinet inaccessible — <?= e($brandName) ?></title>
<link rel="stylesheet" href="/css/style.css">
<?php if (class_exists('PlatformSettings')) { echo PlatformSettings::brandingStyleBlock(); } ?>
</head>
<body>
<div class="platform-login-wrap">
    <div class="platform-lcard" style="max-width:500px;text-align:center;">
        <div style="font-size:4rem;margin-bottom:15px;">⚠️</div>
        <h2 style="color:var(--danger);margin-bottom:10px;">Cabinet inaccessible</h2>
        <p class="text-muted" style="margin:15px 0;">
            <?= e($statusMsg ?? 'Ce cabinet n\'est pas accessible pour le moment.') ?>
        </p>
        <?php if (!empty($currentCabinet['name'])): ?>
        <div style="background:#eaf0f0;border-radius:10px;padding:12px;margin:20px 0;">
            <div class="text-muted fs-sm">Cabinet</div>
            <div style="font-size:1.1rem;font-weight:600;color:var(--navy);"><?= e($currentCabinet['name']) ?></div>
        </div>
        <?php endif; ?>
        <p style="margin-top:25px;font-size:.9rem;">
            Pour toute information, contactez :<br>
            <a href="mailto:contact@acoconsulting.ma">contact@acoconsulting.ma</a>
        </p>
    </div>
</div>
</body>
</html>
