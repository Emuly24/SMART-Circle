<?php
/** @var list<array<string, mixed>> $versions newest first */
$words = ['added' => 'Added', 'changed' => 'Changed', 'archived' => 'Archived', 'restored' => 'Shown again'];
?>
<ul class="timeline"><?php foreach ($versions as $v): ?>
    <li><span class="muted"><?= e(date('j M Y, H:i', (int) strtotime((string) $v['created_at']))) ?></span> <strong><?= e($words[$v['action']] ?? $v['action']) ?></strong>
        <span class="muted">by <?= e($v['full_name'] ?? 'the site') ?><?= $v['suggested_by'] !== null ? ', suggested by ' . e($v['suggested_by']) : '' ?></span>
        <?php if ($v['changes'] !== []): ?><?= $view->partial('topic_changes', ['changes' => $v['changes']]) ?><?php endif; ?></li>
<?php endforeach; ?></ul>
