<?php
/**
 * Partial : Barre de recherche réutilisable.
 *
 * Variables :
 *   $search           Valeur courante (pour préremplir le champ)
 *   $search_label     Label affiché (ex: "🔍 Filtrer par nom...")
 *   $search_action    URL du form (ex: '/platform/settings')
 *   $search_hidden    Array de hidden inputs (ex: ['tab' => 'quotas'])
 *   $search_width     Largeur du champ (défaut '220px')
 *
 * Usage :
 *   <?php
 *   $search = $quotas_search ?? '';
 *   $search_label = '🔍 Filtrer par nom...';
 *   $search_action = '/platform/settings';
 *   $search_hidden = ['tab' => 'quotas'];
 *   include APP_PATH . '/Views/partials/_search_bar.php';
 *   ?>
 */

$search = $search ?? '';
$search_label = $search_label ?? '🔍 Rechercher...';
$search_action = $search_action ?? ($_SERVER['REQUEST_URI'] ?? '/');
$search_hidden = $search_hidden ?? [];
$search_width = $search_width ?? '220px';

// Construire l'URL de reset (action sans query string)
$resetPath = strtok($search_action, '?');
$resetParams = [];
foreach ($search_hidden as $k => $v) {
    if ($v !== null && $v !== '') {
        $resetParams[$k] = $v;
    }
}
$resetUrl = $resetPath . (empty($resetParams) ? '' : '?' . http_build_query($resetParams));
?>
<form method="GET" action="<?= e(strtok($search_action, '?')) ?>" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
    <?php foreach ($search_hidden as $k => $v): ?>
    <input type="hidden" name="<?= e($k) ?>" value="<?= e((string)$v) ?>">
    <?php endforeach; ?>
    <input type="text" name="q" value="<?= e($search) ?>" placeholder="<?= e($search_label) ?>"
           style="padding:7px 11px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;width:<?= e($search_width) ?>;">
    <button type="submit"
            style="background:#155059;color:#fff;border:0;padding:7px 14px;border-radius:6px;cursor:pointer;font-size:.82rem;font-weight:600;">
        Filtrer
    </button>
    <?php if ($search !== ''): ?>
    <a href="<?= e($resetUrl) ?>"
       style="font-size:.78rem;color:#888;text-decoration:none;padding:7px 10px;border:1px solid #eee;border-radius:6px;background:#f4f7f7;">
        ✕ Reset
    </a>
    <?php endif; ?>
</form>
