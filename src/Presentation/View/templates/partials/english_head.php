<?php
/**
 * The top of each English topic: name, and the way to the guide, the words and the playground.
 * @var string $slug
 * @var array<string, mixed> $topic
 * @var string $tab words | guide | practise
 */
?>
<p class="crumbs"><a href="/english">English</a></p>
<h1><?= e($topic['name']) ?></h1>
<nav class="tabs english-tabs" aria-label="<?= e($topic['name']) ?>">
    <?php foreach (['words' => ['Words', ''], 'guide' => ['Guide', '/guide'], 'practise' => ['Practise', '/practise']] as $key => [$label, $end]): ?>
        <a class="tabs__subject--english" href="/english/<?= e($slug . $end) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
