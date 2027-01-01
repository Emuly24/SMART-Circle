<?php
/**
 * @var list<array<string, mixed>> $guides
 * @var list<array<string, mixed>> $pending for partner teachers to check
 * @var array<string, string> $topics
 * @var bool $staff
 * @var bool $canWrite
 * @var array<string, string> $errors
 * @var array<string, string> $old
 */
$states = ['draft' => 'Draft', 'pending' => 'Waiting for a check', 'hidden' => 'Hidden'];
$row = static function (array $g) use ($topics, $states): void { ?>
    <li class="inbox-row"><a href="/alumni/guides/<?= e($g['id']) ?>">
        <span class="inbox-row__top"><span class="inbox-row__subject"><?= e($g['title']) ?></span></span>
        <span class="inbox-row__who muted"><?= e($topics[$g['topic']] ?? '') ?><?= (bool) $g['pinned'] ? ' · pinned' : '' ?><?= isset($states[$g['status']]) ? ' · ' . e($states[$g['status']]) : ' · checked ' . e(date('j M Y', (int) strtotime((string) $g['verified_at']))) ?><?= (bool) $g['is_public'] ? ' · public' : '' ?></span></a></li>
<?php };
?>
<section class="section section--tight"><div class="container narrow-wide">
    <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
    <h1>Guides for the next step</h1>
    <p class="lead">Applying, loans, papers and choosing a course. Every guide here was checked by a teacher or the tutor.</p>
    <p><a href="/alumni/questions">Questions and answers</a></p>
    <?php if ($pending !== []): ?><h2 class="h3">Please check these</h2><ul class="inbox"><?php foreach ($pending as $g) { $row($g); } ?></ul><?php endif; ?>
    <?php if ($guides === []): ?><div class="card"><p class="muted">The first guides are being checked.</p></div><?php else: ?><ul class="inbox"><?php foreach ($guides as $g) { $row($g); } ?></ul><?php endif; ?>
    <?php if ($canWrite): ?>
        <form method="post" action="/alumni/guides" class="form card" id="write"><?= $csrf->field() ?><h2 class="h3">Write a guide</h2>
            <?php if (!$staff): ?><p class="muted">It is checked before students see it.</p><?php endif; ?>
            <?= $view->partial('guide_fields', ['topics' => $topics, 'v' => $old, 'errors' => $errors]) ?>
            <div class="form-actions"><button type="submit" class="btn btn--small"><?= $staff ? 'Publish' : 'Send it for checking' ?></button></div></form>
    <?php endif; ?>
</div></section>
