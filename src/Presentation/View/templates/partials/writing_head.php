<?php
/** @var array<string, mixed> $g the kind of writing @var string $tab learn | write */
?>
<p class="crumbs"><a href="/english">English</a> · <a href="/english/writing">Writing studio</a></p>
<h1><?= e($g['name']) ?></h1>
<nav class="tabs english-tabs" aria-label="<?= e($g['name']) ?>">
    <a class="tabs__subject--english" href="/english/writing/<?= e($g['kind']) ?>" <?= $tab === 'learn' ? 'aria-current="page"' : '' ?>>Learn</a>
    <a class="tabs__subject--english" href="/english/writing/<?= e($g['kind']) ?>/write" <?= $tab === 'write' ? 'aria-current="page"' : '' ?>>Write</a>
</nav>
