<?php
/**
 * @var array<string, array<string, mixed>> $topics
 * @var list<array<string, mixed>> $hidden
 * @var list<array<string, mixed>> $changed
 */
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><a href="/dashboard">Dashboard</a> · <a href="/english">English</a></p>
        <h1>English word lists</h1>
        <p class="lead">To correct an entry, find it on its page and choose “Correct”. Everyone sees the change at once.</p>
        <p class="note">Go to: <?php foreach ($topics as $slug => $t): ?><a href="/english/<?= e($slug) ?>"><?= e($t['short']) ?></a><?= $slug !== array_key_last($topics) ? ' · ' : '' ?><?php endforeach; ?></p>
        <?php foreach (['hidden' => ['Not shown to students', 'Some came with the lists and wait for you, because of nudity, swearing, affairs or hurtful names. Open one to show it, or leave it here.', $hidden], 'changed' => ['Corrected', 'What you or the English team changed.', $changed]] as [$heading, $about, $rows]): ?>
            <div class="card section-card">
                <h2 class="h3"><?= e($heading) ?> (<?= e(count($rows)) ?>)</h2>
                <p class="note"><?= e($about) ?></p>
                <?php if ($rows === []): ?><p class="muted">None.</p><?php else: ?>
                    <ul class="timeline"><?php foreach ($rows as $w): ?>
                        <li><a href="/studio/english/<?= e($w['topic']) ?>/<?= e($w['i']) ?>"><?= e($w['t']) ?></a>: <?= e($w['m']) ?> <span class="muted">(<?= e($topics[$w['topic']]['short']) ?><?= $w['who'] !== null ? ', ' . e($w['who']) . ', ' . e(date('j M Y', (int) strtotime((string) $w['at']))) : '' ?>)</span></li>
                    <?php endforeach; ?></ul>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
