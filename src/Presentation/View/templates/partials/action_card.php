<?php
/** What waits for the tutor, on the dashboard. @var array{items: list<array<string, mixed>>, muted: int, troubled: int} $actions */
$n = count($actions['items']);
?>
<section class="card section-card action-card" id="actions" aria-labelledby="actions-title">
    <h2 class="h3" id="actions-title"><?= $n === 0 ? 'Nothing is waiting for you' : 'Waiting for you (' . e($n) . ')' ?></h2>
    <?php if ($actions['troubled'] > 0): ?><div class="alert alert--error"><?= e($actions['troubled']) ?> email<?= $actions['troubled'] === 1 ? '' : 's' ?> about waiting work could not be sent. <a href="/studio/actions#emails">See why</a></div><?php endif; ?>
    <?php if ($n > 0): ?><ul class="action-list"><?php foreach (array_slice($actions['items'], 0, 5) as $a): ?><?= $view->partial('action_row', ['a' => $a, 'from' => 'dashboard']) ?><?php endforeach; ?></ul><?php endif; ?>
    <p class="muted"><a href="/studio/actions"><?= $n > 5 ? 'All ' . e($n) . ', and settings' : 'Queue and settings' ?></a><?= $actions['muted'] > 0 ? ' · ' . e($actions['muted']) . ' paused' : '' ?></p>
</section>
