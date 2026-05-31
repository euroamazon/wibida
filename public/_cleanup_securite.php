<?php
/**
 * CabExpert / Wibida — Script de nettoyage sécurité (à usage UNIQUE)
 * ============================================================================
 * Supprime les fichiers de patch, diagnostic, urgence et backups laissés
 * sur le serveur après les développements.
 *
 * UTILISATION :
 *   1. Uploader ce fichier dans /public/
 *   2. Se connecter en super-admin (via /platform/login)
 *   3. Visiter : https://app.wibida.com/_cleanup_securite.php?confirm=oui
 *   4. SUPPRIMER ce fichier juste après (il se supprime aussi lui-même).
 *
 * Sécurité : nécessite une session super-admin active.
 * ============================================================================
 */

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');

require_once APP_PATH . '/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');

if (!class_exists('Auth') || !Auth::isSuperAdmin()) {
    http_response_code(403);
    die("⛔ Accès réservé au super-admin. Connectez-vous d'abord via /platform/login\n");
}

if (($_GET['confirm'] ?? '') !== 'oui') {
    die("⚠️  Ajoutez ?confirm=oui à l'URL pour lancer le nettoyage.\n"
        . "    Cela supprimera tous les fichiers patch/diag/urgence + ce script lui-même.\n");
}

echo "🧹 Nettoyage sécurité CabExpert/Wibida\n";
echo str_repeat('=', 55) . "\n\n";

$root   = ROOT_PATH;
$public = __DIR__;

// 1) Fichiers PHP de patch/diag/urgence dans /public (tous SAUF index.php)
$publicToDelete = [
    'EmailTemplateRegistry.php',
    'audit_templates.php', 'audit_templates_v2.php',
    'diag_logo.php', 'diag_moverlay_css.php',
    'diag_platform_plans.php', 'diag_platform_plans_css.php',
    'diag_stats.php', 'diag_stats_render.php',
    'fix_pdf_templates_fk.php',
    'master_patch.php', 'master_rollback.php',
    'patch_email_templates.php', 'patch_email_templates_v3.php',
    'patch_experts_v3_4.php', 'patch_header_v3_2.php',
    'patch_maroc_v3_3.php', 'patch_pdf_templates.php',
    'patch_stats_module.php', 'patch_stats_sidebar.php',
    'patch_stats_sidebar_v2.php', 'seed_email_templates.php',
    'urgence_500.php', 'urgence_500_v2.php',
];

// 2) Fichiers PHP de patch/diag à la racine du projet
$rootToDelete = [
    'diagnostic_libreofficeold.php',
    'migrate_uploadsold.php',
    'patch_app_routes_scenarios.php',
    'diagnostic_libreoffice.php',     // au cas où
];

$deleted = 0;
$skipped = 0;

echo "1. Fichiers dans /public/\n" . str_repeat('-', 55) . "\n";
foreach ($publicToDelete as $f) {
    $path = $public . '/' . $f;
    if (is_file($path)) {
        if (@unlink($path)) { echo "  ✓ supprimé : public/$f\n"; $deleted++; }
        else { echo "  ✗ ÉCHEC (permissions ?) : public/$f\n"; $skipped++; }
    }
}

echo "\n2. Fichiers à la racine du projet\n" . str_repeat('-', 55) . "\n";
foreach ($rootToDelete as $f) {
    $path = $root . '/' . $f;
    if (is_file($path)) {
        if (@unlink($path)) { echo "  ✓ supprimé : $f\n"; $deleted++; }
        else { echo "  ✗ ÉCHEC (permissions ?) : $f\n"; $skipped++; }
    }
}

// 3) Fichiers .backup.* dans app/
echo "\n3. Fichiers de sauvegarde dans app/ (*.backup.*)\n" . str_repeat('-', 55) . "\n";
$backupGlobs = [
    $root . '/app/*.backup.*',
    $root . '/app/Controllers/*.backup.*',
    $root . '/app/Helpers/*.backup.*',
];
foreach ($backupGlobs as $glob) {
    foreach (glob($glob) ?: [] as $path) {
        $rel = str_replace($root . '/', '', $path);
        if (@unlink($path)) { echo "  ✓ supprimé : $rel\n"; $deleted++; }
        else { echo "  ✗ ÉCHEC : $rel\n"; $skipped++; }
    }
}

// 4) Auto-destruction de ce script
echo "\n4. Auto-suppression du script de nettoyage\n" . str_repeat('-', 55) . "\n";
$self = __FILE__;
if (@unlink($self)) { echo "  ✓ ce script s'est supprimé.\n"; $deleted++; }
else { echo "  ⚠️  SUPPRIMEZ MANUELLEMENT ce fichier : public/_cleanup_securite.php\n"; }

echo "\n" . str_repeat('=', 55) . "\n";
echo "✅ Terminé : $deleted fichier(s) supprimé(s), $skipped échec(s).\n";
echo "\n⚠️  RAPPEL des actions MANUELLES restantes (voir README) :\n";
echo "   - Changer le mot de passe MySQL de production\n";
echo "   - Régénérer cron_key dans config/app.php\n";
echo "   - Ne jamais inclure database/*.sql ni storage/backups/ dans un ZIP partagé\n";
