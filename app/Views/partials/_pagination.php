<?php
/**
 * Partial : Barre de pagination universelle.
 *
 * Variables attendues :
 *   $pagination = Paginator::build($total, $perPage, $search);
 *
 * Optionnel :
 *   $items = [...];  // pour afficher "X sur Y"
 *
 * Usage dans une vue :
 *   <?php
 *   $pagination = Paginator::build($totalCount, 10, $search);
 *   include APP_PATH . '/Views/partials/_pagination.php';
 *   ?>
 */

if (empty($pagination) || !is_array($pagination)) return;
if (empty($pagination['show'])) return; // 1 seule page = pas d'affichage

$displayedCount = isset($items) && is_array($items) ? count($items) : ($pagination['displayed_count'] ?? 0);
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-top:18px;padding:12px 0;border-top:1px solid #eee;flex-wrap:wrap;gap:10px;">
    <div style="font-size:.82rem;color:#666;">
        Page <strong><?= (int)$pagination['page'] ?></strong> sur <strong><?= (int)$pagination['total_pages'] ?></strong>
        <?php if ($displayedCount > 0): ?>
        · <?= $displayedCount ?> élément(s) affichés sur <?= (int)$pagination['total'] ?>
        <?php endif; ?>
    </div>

    <div style="display:flex;gap:4px;align-items:center;flex-wrap:wrap;">
        <!-- Première page -->
        <?php if ($pagination['has_prev']): ?>
        <a href="<?= e(Paginator::pageUrl($pagination, 1)) ?>"
           style="background:#fff;border:1px solid #ddd;padding:6px 10px;border-radius:6px;text-decoration:none;color:#155059;font-size:.82rem;"
           title="Première page">«</a>
        <a href="<?= e(Paginator::pageUrl($pagination, $pagination['prev_page'])) ?>"
           style="background:#fff;border:1px solid #ddd;padding:6px 10px;border-radius:6px;text-decoration:none;color:#155059;font-size:.82rem;">‹ Précédent</a>
        <?php else: ?>
        <span style="background:#eaf0f0;border:1px solid #eee;padding:6px 10px;border-radius:6px;color:#aaa;font-size:.82rem;">«</span>
        <span style="background:#eaf0f0;border:1px solid #eee;padding:6px 10px;border-radius:6px;color:#aaa;font-size:.82rem;">‹ Précédent</span>
        <?php endif; ?>

        <!-- Indicateur si on n'est pas au début -->
        <?php if ($pagination['start_page'] > 1): ?>
        <span style="padding:6px 4px;color:#aaa;">...</span>
        <?php endif; ?>

        <!-- Pages numériques -->
        <?php for ($p = (int)$pagination['start_page']; $p <= (int)$pagination['end_page']; $p++): ?>
            <?php if ($p === (int)$pagination['page']): ?>
            <span style="background:#155059;color:#fff;border:1px solid #155059;padding:6px 12px;border-radius:6px;font-size:.82rem;font-weight:700;"><?= $p ?></span>
            <?php else: ?>
            <a href="<?= e(Paginator::pageUrl($pagination, $p)) ?>"
               style="background:#fff;border:1px solid #ddd;padding:6px 12px;border-radius:6px;text-decoration:none;color:#155059;font-size:.82rem;"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <!-- Indicateur si on n'est pas à la fin -->
        <?php if ($pagination['end_page'] < $pagination['total_pages']): ?>
        <span style="padding:6px 4px;color:#aaa;">...</span>
        <?php endif; ?>

        <!-- Suivant + dernière page -->
        <?php if ($pagination['has_next']): ?>
        <a href="<?= e(Paginator::pageUrl($pagination, $pagination['next_page'])) ?>"
           style="background:#fff;border:1px solid #ddd;padding:6px 10px;border-radius:6px;text-decoration:none;color:#155059;font-size:.82rem;">Suivant ›</a>
        <a href="<?= e(Paginator::pageUrl($pagination, $pagination['total_pages'])) ?>"
           style="background:#fff;border:1px solid #ddd;padding:6px 10px;border-radius:6px;text-decoration:none;color:#155059;font-size:.82rem;"
           title="Dernière page">»</a>
        <?php else: ?>
        <span style="background:#eaf0f0;border:1px solid #eee;padding:6px 10px;border-radius:6px;color:#aaa;font-size:.82rem;">Suivant ›</span>
        <span style="background:#eaf0f0;border:1px solid #eee;padding:6px 10px;border-radius:6px;color:#aaa;font-size:.82rem;">»</span>
        <?php endif; ?>
    </div>
</div>
