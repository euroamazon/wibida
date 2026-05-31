<?php
return [
    'name' => 'CabExpert Platform',
    'version' => '4.1.0',
    'url' => 'https://app.wibida.com',

    // ⚠️ IMPORTANT : domaine principal de la plateforme (sans sous-domaine ni protocole)
    // Les cabinets seront accessibles via {slug}.{main_domain}
    'main_domain' => 'app.wibida.com',

    // Clé d'application pour signer les sessions, cookies et données chiffrées.
    // ⚠️ NE PAS modifier après mise en production (invalide tous les cookies/sessions)
    'app_key' => '89624eaddf058c6683e520d20368c14957d771ab1090664527615dafece0ef4a',

    'env' => 'production',
    'debug' => false,
    'timezone' => 'Africa/Casablanca',
    'locale' => 'fr',
    'currency' => 'MAD',
    'currency_symbol' => 'DH',
    'email_from' => 'Contact@wibida.com',
    'email_from_name' => 'CabExpert Platform',
    'upload_max_size' => 10485760,
    'allowed_extensions' => ['pdf','doc','docx','xls','xlsx','csv','jpg','jpeg','png','gif','zip','rar','txt'],
    'session_lifetime' => 7200,
    'csrf_token_lifetime' => 3600,
    'items_per_page' => 20,
    'date_format' => 'd/m/Y',
    'datetime_format' => 'd/m/Y H:i',
    'cron_key' => '26cc70025476773559f68f2c4482c152c4a152cf9ca0f0c8',
];
