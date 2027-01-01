<?php
/**
 * One story card. @var array<string, mixed> $s @var bool $public first name only, photo only with consent
 */
$name = (string) $s['full_name'];
$first = explode(' ', $name)[0];
$photo = (bool) $s['show_photo'] && $s['avatar_at'] !== null;
?>
<article class="card story-card">
    <header class="story-card__head">
        <?php if ($photo): ?><img class="avatar avatar--md" src="/alumni-bridge/photo/<?= e($s['id']) ?>" alt="" loading="lazy" width="56" height="56"><?php else: ?><?= $view->partial('avatar', ['id' => 0, 'name' => $first, 'at' => null, 'size' => 'md']) ?><?php endif; ?>
        <div><h3 class="h3"><?= e($s['headline']) ?></h3>
            <p class="muted"><?= e($public ? $first : $name) ?><?= $s['programme'] ? ' · ' . e($s['programme']) : '' ?><?= $s['institution'] ? ', ' . e($s['institution']) : '' ?></p></div>
    </header>
    <ol class="story-card__path">
        <li><strong>Where I started</strong><p class="prewrap"><?= e($s['started']) ?></p></li>
        <li><strong>What SMART Circle helped me do</strong><p class="prewrap"><?= e($s['helped']) ?></p></li>
        <li><strong>Where I am now</strong><p class="prewrap"><?= e($s['now_text']) ?></p></li>
    </ol>
</article>
