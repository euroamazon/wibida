<?php
/**
 * CabExpert — Script CLI de smoke test
 *
 * Usage :
 *   php tools/smoke-test.php --url=https://cabinet-test-aco.app.wibida.com --email=admin@cabexpert.com --password=Test@1234
 *   php tools/smoke-test.php --help
 *
 * Codes de sortie :
 *   0 : tous les tests OK
 *   1 : au moins une route en FAIL
 *   2 : erreur de configuration ou auth
 */

if (php_sapi_name() !== 'cli') {
    die("Ce script doit être lancé en CLI.\n");
}

// Parse arguments
$args = [];
foreach ($argv as $arg) {
    if (preg_match('/^--([a-z_-]+)(?:=(.*))?$/i', $arg, $m)) {
        $args[$m[1]] = $m[2] ?? true;
    }
}

if (isset($args['help']) || isset($args['h'])) {
    echo <<<TXT
CabExpert Smoke Test Runner

Usage :
  php smoke-test.php [options]

Options :
  --url=URL          URL de base (ex: https://cabinet-test-aco.app.wibida.com)
  --email=EMAIL      Email du user de test (doit avoir accès aux modules)
  --password=PASS    Mot de passe
  --cabinet=ID       ID du cabinet (default: auto via login)
  --filter=GROUPE    Ne tester qu'un groupe (ex: --filter=Facturation)
  --json             Sortie JSON pour intégration CI
  --markdown[=FILE]  Sortie Markdown (vers fichier ou stdout si vide)
  --quiet            Affiche uniquement les échecs
  --fail-only        Markdown / sortie : uniquement les échecs
  --compact          Markdown : version courte (résumé sans détail par module)
  --help             Cette aide

Exemple :
  # Sortie texte classique
  php smoke-test.php --url=https://app.wibida.com --email=admin@cabexpert.com --password=Test@1234

  # Pour CI, ne sortir que si fail :
  php smoke-test.php --url=... --email=... --password=... --quiet --json | jq

  # Sauvegarder rapport Markdown dans un fichier
  php smoke-test.php --url=... --email=... --password=... --markdown=rapport.md

  # Markdown vers stdout (pipe vers GitHub gh, mail, etc.)
  php smoke-test.php --url=... --email=... --password=... --markdown --fail-only

TXT;
    exit(0);
}

$url       = $args['url']       ?? null;
$email     = $args['email']     ?? null;
$password  = $args['password']  ?? null;
$filter    = $args['filter']    ?? null;
$json      = isset($args['json']);
$quiet     = isset($args['quiet']);
$markdown  = isset($args['markdown']);
$mdFile    = is_string($args['markdown'] ?? null) ? $args['markdown'] : null;
$failOnly  = isset($args['fail-only']);
$compact   = isset($args['compact']);

if (!$url || !$email || !$password) {
    fwrite(STDERR, "❌ Arguments manquants. Voir --help.\n");
    exit(2);
}

// Locate app root
$appRoot = realpath(__DIR__ . '/..');
if (!file_exists($appRoot . '/app/Helpers/SmokeTestRunner.php')) {
    fwrite(STDERR, "❌ App root introuvable depuis " . __DIR__ . "\n");
    exit(2);
}

// Charger les classes nécessaires (autonome, pas besoin du bootstrap complet)
require_once $appRoot . '/app/Helpers/SmokeTestRunner.php';
require_once $appRoot . '/app/Helpers/RouteCatalog.php';
require_once $appRoot . '/app/Helpers/SmokeTestExporter.php';

// Mock Database pour resolveId (fait directement via curl, pas SQL)
// On ne peut pas résoudre les IDs en CLI sans la DB → on skipe les routes paramétrées
class CLIRouteCatalog extends RouteCatalog {
    public static function resolveId(string $resolveSpec, int $cabinetId): ?int {
        return null; // skipe en CLI
    }
}

// Header
if (!$json) {
    echo "\n";
    echo "╔══════════════════════════════════════════════════════════════════╗\n";
    echo "║          CabExpert - Smoke Tests (mode CLI)                      ║\n";
    echo "╚══════════════════════════════════════════════════════════════════╝\n";
    echo "🌐 URL    : $url\n";
    echo "👤 User   : $email\n";
    echo "🚀 Démarrage...\n\n";
}

$runner = new SmokeTestRunner($url);

// Login
$ok = $runner->authenticate($email, $password);
if (!$ok) {
    fwrite(STDERR, "❌ Authentification échouée pour $email\n");
    exit(2);
}
if (!$json) echo "✅ Authentifié\n\n";

// Run
$start = microtime(true);
$results = [];
$stats = ['total' => 0, 'pass' => 0, 'fail' => 0, 'warn' => 0, 'skip' => 0];

$catalog = RouteCatalog::all();
if ($filter) {
    $catalog = array_filter($catalog, fn($r) => stripos($r['group'] ?? '', $filter) !== false);
}

foreach ($catalog as $route) {
    // Skipper les routes paramétrées en CLI (pas de résolution sans DB)
    if (str_contains($route['path'], '{id}')) {
        $stats['skip']++;
        $stats['total']++;
        if (!$quiet && !$json) {
            printf("  ⏭️  SKIP   %-40s %s\n", $route['name'], $route['path']);
        }
        continue;
    }

    $result = $runner->runOne($route, 0);
    $results[] = $result;
    $stats['total']++;
    $stats[$result['status']]++;

    if ($json) continue; // accumulator only
    if ($markdown) continue; // accumulator only

    $icons = ['pass' => '✅', 'fail' => '❌', 'warn' => '⚠️', 'skip' => '⏭️'];
    $icon = $icons[$result['status']] ?? '?';

    // Skip pass output if quiet
    if ($quiet && $result['status'] === 'pass') continue;

    printf(
        "  %s %-7s %-40s %3d %4dms %5s  %s\n",
        $icon,
        strtoupper($result['status']),
        substr($result['name'], 0, 40),
        $result['http_code'],
        $result['duration_ms'],
        formatSize($result['size_bytes']),
        $result['message'] !== 'OK' ? $result['message'] : ''
    );

    if (!empty($result['details'])) {
        foreach ($result['details'] as $d) {
            echo "         └─ " . trim($d) . "\n";
        }
    }
}

$duration = (int)((microtime(true) - $start) * 1000);

// Construire le payload pour les exports JSON / Markdown
$report = [
    'url'              => $url,
    'base_url'         => $url,
    'started_at'       => date('Y-m-d H:i:s'),
    'duration_ms'      => $duration,
    'authenticated_as' => $email,
    'stats'            => $stats,
    'results'          => $results,
];

// Output final
if ($json) {
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
} elseif ($markdown) {
    $md = SmokeTestExporter::toMarkdown($report, [
        'compact'   => $compact,
        'fail_only' => $failOnly,
    ]);
    if ($mdFile) {
        // Écriture vers fichier
        if (file_put_contents($mdFile, $md) === false) {
            fwrite(STDERR, "❌ Impossible d'écrire vers $mdFile\n");
            exit(2);
        }
        fwrite(STDERR, "✅ Rapport Markdown sauvegardé : $mdFile (" . strlen($md) . " octets)\n");
    } else {
        // Stdout (utile pour pipes : | mail, | gh issue create, etc.)
        echo $md;
    }
} else {
    echo "\n";
    echo "═══════════════════════════════════════════════════════════════════\n";
    printf("  Total : %d | ✅ %d | ❌ %d | ⚠️  %d | ⏭️  %d | %.1fs\n",
        $stats['total'], $stats['pass'], $stats['fail'], $stats['warn'], $stats['skip'], $duration / 1000);
    echo "═══════════════════════════════════════════════════════════════════\n";

    if ($stats['fail'] > 0) {
        echo "\n❌ Au moins une route est en FAIL :\n";
        foreach ($results as $r) {
            if ($r['status'] === 'fail') {
                echo "  • " . $r['name'] . " — " . $r['message'] . "\n";
            }
        }
        echo "\n";
    } elseif ($stats['warn'] > 0) {
        echo "\n⚠️  Tout passe mais $stats[warn] avertissement(s).\n\n";
    } else {
        echo "\n✨ Tous les tests passent !\n\n";
    }
}

// Exit code pour CI
exit($stats['fail'] > 0 ? 1 : 0);

function formatSize(int $b): string {
    if ($b < 1024) return $b . 'B';
    if ($b < 1024*1024) return round($b/1024) . 'K';
    return round($b/1024/1024, 1) . 'M';
}
