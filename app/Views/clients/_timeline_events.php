<?php
/**
 * Fragment HTML : groupes de jours + événements.
 * Utilisé à la fois par _timeline.php (rendu initial) et par timelineLoadMore() (AJAX).
 *
 * Variables : $grouped (résultat de ClientTimeline::groupByDay)
 */
if (empty($grouped)) return;
?>
<?php foreach ($grouped as $dayLabel => $dayEvents): ?>
<div class="timeline-day" data-day="<?= e($dayLabel) ?>" style="margin-bottom:24px;position:relative;">
    <h3 style="margin:0 0 12px;color:var(--navy);font-size:.85rem;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;display:flex;align-items:center;gap:10px;">
        <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--navy);"></span>
        <?= e($dayLabel) ?>
        <span class="day-counter" style="color:#9aa9ab;font-weight:400;font-size:.72rem;text-transform:none;letter-spacing:0;"><?= count($dayEvents) ?> événement<?= count($dayEvents) > 1 ? 's' : '' ?></span>
    </h3>

    <div style="position:relative;padding-left:18px;border-left:2px solid #dde6e6;margin-left:3px;">
        <?php foreach ($dayEvents as $e):
            $time = substr((string)$e['date'], 11, 5);
            $hasLink = !empty($e['link']);
            $searchable = mb_strtolower($e['title'] . ' ' . $e['description'] . ' ' . ($e['actor'] ?? ''));
        ?>
        <div class="timeline-event" data-type="<?= e($e['type']) ?>" data-search="<?= e($searchable) ?>" data-date="<?= e($e['date']) ?>"
             style="position:relative;padding:10px 4px 10px 30px;margin-bottom:4px;border-radius:6px;transition:background .1s;"
             onmouseover="this.style.background='#f4f7f7';"
             onmouseout="this.style.background='transparent';">

            <div style="position:absolute;left:-29px;top:14px;width:32px;height:32px;border-radius:50%;background:<?= e($e['color']) ?>15;border:2px solid <?= e($e['color']) ?>;display:flex;align-items:center;justify-content:center;font-size:.95rem;z-index:2;">
                <?= $e['icon'] ?>
            </div>

            <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap;">
                <div style="flex:1;min-width:0;">
                    <?php if ($hasLink): ?>
                    <a href="<?= e($e['link']) ?>" style="color:var(--navy);text-decoration:none;font-weight:600;font-size:.92rem;display:inline-block;">
                        <?= e($e['title']) ?>
                    </a>
                    <?php else: ?>
                    <span style="color:var(--navy);font-weight:600;font-size:.92rem;"><?= e($e['title']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($e['description'])): ?>
                    <div style="color:#7e9094;font-size:.82rem;margin-top:2px;line-height:1.4;"><?= e($e['description']) ?></div>
                    <?php endif; ?>
                </div>
                <div style="text-align:right;flex-shrink:0;">
                    <div style="color:#9aa9ab;font-size:.78rem;font-family:monospace;background:#f4f7f7;padding:2px 6px;border-radius:6px;display:inline-block;"><?= e($time) ?></div>
                    <?php if (!empty($e['actor'])): ?>
                    <div style="color:#7e9094;font-size:.72rem;margin-top:3px;">par <strong><?= e($e['actor']) ?></strong></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
