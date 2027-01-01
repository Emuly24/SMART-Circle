<?php
/** @var list<array<string, mixed>> $stories @var bool $canFeature */
?>
<section class="section section--tight"><div class="container">
    <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
    <h1>Stories from our alumni</h1>
    <p class="lead">They sat where you sit. Each one began somewhere small.</p>
    <?php if ($stories === []): ?><div class="card"><p class="muted">The first stories are on their way.</p></div><?php else: ?>
        <div class="story-grid"><?php foreach ($stories as $s): ?><div><?= $view->partial('alumni_story', ['s' => $s, 'public' => false]) ?>
            <?php if ($canFeature): ?><form method="post" action="/alumni/stories/<?= e($s['id']) ?>/review" class="inline-form"><?= $csrf->field() ?><input type="hidden" name="action" value="<?= (bool) $s['featured'] ? 'unfeature' : 'feature' ?>"><button type="submit" class="btn btn--small btn--ghost"><?= (bool) $s['featured'] ? 'Stop showing on student pages' : 'Show on student pages' ?></button></form><?php endif; ?></div><?php endforeach; ?></div><?php endif; ?>
    <p><a href="/alumni/questions">Questions and answers</a> · <a href="/alumni/guides">Guides</a></p>
</div></section>
