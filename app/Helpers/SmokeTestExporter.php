<?php
/**
 * SmokeTestExporter — Génère un rapport Markdown depuis les résultats d'un smoke test.
 *
 * Usage :
 *   $md = SmokeTestExporter::toMarkdown($report);
 *   file_put_contents('rapport.md', $md);
 *
 * Le payload attendu est celui renvoyé par SmokeTestRunner::runAll() ou par
 * le contrôleur SmokeTestController::run() :
 *   [
 *     'stats'   => ['total','pass','fail','warn','skip'],
 *     'results' => [...],
 *     'duration_ms' => int,
 *     'base_url'    => string,
 *     'cabinet_id'  => int (optionnel),
 *     'authenticated_as' => string (optionnel),
 *     'started_at'  => string (optionnel),
 *   ]
 */
class SmokeTestExporter
{
    /**
     * Génère un rapport Markdown complet.
     *
     * @param array  $report      Résultat du runner (voir au-dessus)
     * @param array  $options     ['cabinet_name' => string, 'compact' => bool, 'fail_only' => bool]
     * @return string             Le Markdown formaté
     */
    public static function toMarkdown(array $report, array $options = []): string
    {
        $compact      = !empty($options['compact']);
        $failOnly     = !empty($options['fail_only']);
        $cabinetName  = $options['cabinet_name'] ?? null;

        $stats   = $report['stats']    ?? ['total' => 0, 'pass' => 0, 'fail' => 0, 'warn' => 0, 'skip' => 0];
        $results = $report['results']  ?? [];
        $baseUrl = $report['base_url'] ?? '?';
        $duration = (int)($report['duration_ms'] ?? 0);
        $authedAs = $report['authenticated_as'] ?? null;
        $startedAt = $report['started_at'] ?? date('Y-m-d H:i:s');

        $out = [];

        // =====================
        // En-tête
        // =====================
        $out[] = '# 🧪 Rapport Smoke Tests — CabExpert';
        $out[] = '';
        $out[] = '**Date** : ' . self::escapeMd($startedAt);
        if ($cabinetName) {
            $out[] = '**Cabinet** : ' . self::escapeMd($cabinetName);
        }
        $out[] = '**URL testée** : `' . self::escapeMd($baseUrl) . '`';
        if ($authedAs) {
            $out[] = '**Authentifié en tant que** : `' . self::escapeMd($authedAs) . '`';
        }
        $out[] = '**Durée totale** : ' . round($duration / 1000, 1) . 's';
        $out[] = '';

        // =====================
        // Statut global
        // =====================
        $globalStatus = self::computeGlobalStatus($stats);
        $out[] = '## ' . $globalStatus['icon'] . ' Statut global : ' . $globalStatus['label'];
        $out[] = '';

        // =====================
        // Statistiques
        // =====================
        $out[] = '## 📊 Statistiques';
        $out[] = '';
        $out[] = '| Total | ✅ Pass | ❌ Fail | ⚠️ Warn | ⏭️ Skip |';
        $out[] = '|------:|-------:|-------:|--------:|--------:|';
        $out[] = sprintf('| **%d** | %d | %s | %s | %d |',
            (int)($stats['total'] ?? 0),
            (int)($stats['pass'] ?? 0),
            (int)($stats['fail'] ?? 0) > 0 ? '**' . (int)$stats['fail'] . '**' : '0',
            (int)($stats['warn'] ?? 0) > 0 ? '**' . (int)$stats['warn'] . '**' : '0',
            (int)($stats['skip'] ?? 0)
        );

        // Pourcentage de réussite
        $total = max(1, (int)($stats['total'] ?? 0));
        $passRate = round(((int)($stats['pass'] ?? 0)) / $total * 100, 1);
        $out[] = '';
        $out[] = '**Taux de réussite** : ' . $passRate . '%';
        $out[] = '';

        // =====================
        // Filtre fail_only
        // =====================
        if ($failOnly) {
            $results = array_filter($results, fn($r) => ($r['status'] ?? '') === 'fail');
            if (empty($results)) {
                $out[] = '## ✨ Aucun échec détecté !';
                $out[] = '';
                return implode("\n", $out);
            }
            $out[] = '## ❌ Échecs détectés (mode fail-only)';
            $out[] = '';
            $out[] = self::renderFailDetails($results);
            return implode("\n", $out);
        }

        // =====================
        // Détail des échecs (toujours affiché s'il y en a)
        // =====================
        $fails = array_filter($results, fn($r) => ($r['status'] ?? '') === 'fail');
        if (!empty($fails)) {
            $out[] = '## ❌ Échecs détectés (' . count($fails) . ')';
            $out[] = '';
            $out[] = self::renderFailDetails($fails);
            $out[] = '';
        }

        // =====================
        // Avertissements
        // =====================
        $warns = array_filter($results, fn($r) => ($r['status'] ?? '') === 'warn');
        if (!empty($warns)) {
            $out[] = '## ⚠️ Avertissements (' . count($warns) . ')';
            $out[] = '';
            $out[] = '| Route | Path | Message | Code | Durée |';
            $out[] = '|-------|------|---------|-----:|------:|';
            foreach ($warns as $r) {
                $out[] = sprintf('| %s | `%s` | %s | %d | %d ms |',
                    self::escapeMd($r['name'] ?? '?'),
                    self::escapeMd($r['path'] ?? '?'),
                    self::escapeMd($r['message'] ?? ''),
                    (int)($r['http_code'] ?? 0),
                    (int)($r['duration_ms'] ?? 0)
                );
            }
            $out[] = '';
        }

        // =====================
        // Mode compact = on s'arrête là
        // =====================
        if ($compact) {
            return implode("\n", $out);
        }

        // =====================
        // Résultats complets groupés par module
        // =====================
        $out[] = '## 📋 Résultats détaillés par module';
        $out[] = '';

        // Grouper par 'group'
        $groups = [];
        foreach ($results as $r) {
            $g = $r['group'] ?? 'Autre';
            $groups[$g][] = $r;
        }

        foreach ($groups as $groupName => $items) {
            // Stats du groupe
            $gStats = ['pass' => 0, 'fail' => 0, 'warn' => 0, 'skip' => 0];
            foreach ($items as $r) {
                $st = $r['status'] ?? 'pass';
                if (isset($gStats[$st])) $gStats[$st]++;
            }

            $statusIcon = $gStats['fail'] > 0 ? '❌' : ($gStats['warn'] > 0 ? '⚠️' : '✅');
            $out[] = '### ' . $statusIcon . ' ' . self::escapeMd($groupName)
                  . sprintf(' — ✅ %d / ❌ %d / ⚠️ %d / ⏭️ %d',
                      $gStats['pass'], $gStats['fail'], $gStats['warn'], $gStats['skip']);
            $out[] = '';
            $out[] = '| Statut | Route | Path | Code | Durée | Taille | Message |';
            $out[] = '|--------|-------|------|-----:|------:|-------:|---------|';

            foreach ($items as $r) {
                $icon = self::statusIcon($r['status'] ?? '?');
                $sizeStr = self::formatBytes((int)($r['size_bytes'] ?? 0));
                $out[] = sprintf('| %s | %s | `%s` | %s | %d ms | %s | %s |',
                    $icon,
                    self::escapeMd($r['name'] ?? '?'),
                    self::escapeMd($r['path'] ?? '?'),
                    (int)($r['http_code'] ?? 0) ?: '—',
                    (int)($r['duration_ms'] ?? 0),
                    $sizeStr,
                    self::escapeMd(($r['message'] ?? '') !== 'OK' ? ($r['message'] ?? '') : '')
                );
            }
            $out[] = '';
        }

        // =====================
        // Footer
        // =====================
        $out[] = '---';
        $out[] = '_Rapport généré automatiquement par CabExpert Smoke Tests le ' . date('d/m/Y \à H:i') . '._';

        return implode("\n", $out);
    }

    /**
     * Rendu du bloc "détail des fails" avec contexte enrichi.
     */
    private static function renderFailDetails(array $fails): string
    {
        $lines = [];
        $i = 1;
        foreach ($fails as $r) {
            $lines[] = '### ' . $i . '. ' . self::escapeMd($r['name'] ?? '?');
            $lines[] = '';
            $lines[] = '- **Path** : `' . self::escapeMd($r['path'] ?? '?') . '`';
            $lines[] = '- **Module** : ' . self::escapeMd($r['group'] ?? '?');
            $lines[] = '- **HTTP code** : `' . (int)($r['http_code'] ?? 0) . '`';
            $lines[] = '- **Durée** : ' . (int)($r['duration_ms'] ?? 0) . ' ms';
            $lines[] = '- **Réponse** : ' . self::formatBytes((int)($r['size_bytes'] ?? 0));
            $lines[] = '- **Erreur** : ' . self::escapeMd($r['message'] ?? '');

            if (!empty($r['details']) && is_array($r['details'])) {
                $lines[] = '- **Détails** :';
                foreach ($r['details'] as $d) {
                    $lines[] = '  ```';
                    $lines[] = '  ' . trim($d);
                    $lines[] = '  ```';
                }
            }
            $lines[] = '';
            $i++;
        }
        return implode("\n", $lines);
    }

    /**
     * Calcule le statut global du run.
     */
    private static function computeGlobalStatus(array $stats): array
    {
        $fail = (int)($stats['fail'] ?? 0);
        $warn = (int)($stats['warn'] ?? 0);
        if ($fail > 0) {
            return ['icon' => '❌', 'label' => 'ÉCHEC (' . $fail . ' route' . ($fail > 1 ? 's' : '') . ' en erreur)'];
        }
        if ($warn > 0) {
            return ['icon' => '⚠️', 'label' => 'PASSÉ avec avertissements (' . $warn . ')'];
        }
        return ['icon' => '✅', 'label' => 'TOUT PASSÉ'];
    }

    private static function statusIcon(string $status): string
    {
        return [
            'pass' => '✅',
            'fail' => '❌',
            'warn' => '⚠️',
            'skip' => '⏭️',
        ][$status] ?? '?';
    }

    private static function formatBytes(int $b): string
    {
        if ($b <= 0) return '—';
        if ($b < 1024) return $b . ' B';
        if ($b < 1024 * 1024) return round($b / 1024, 1) . ' KB';
        return round($b / 1024 / 1024, 1) . ' MB';
    }

    /**
     * Échappe les caractères Markdown dans une cellule de tableau et neutralise les pipes.
     */
    private static function escapeMd(?string $s): string
    {
        if ($s === null || $s === '') return '';
        // Neutraliser les | qui casseraient les tableaux
        $s = str_replace(['|', "\n", "\r"], ['\\|', ' ', ' '], $s);
        return $s;
    }

    /**
     * Génère un nom de fichier pour le download.
     */
    public static function filename(?string $cabinetSlug = null): string
    {
        $stamp = date('Y-m-d_His');
        $slug  = $cabinetSlug ? '_' . preg_replace('/[^a-z0-9_-]/i', '', $cabinetSlug) : '';
        return 'smoke-tests' . $slug . '_' . $stamp . '.md';
    }
}
