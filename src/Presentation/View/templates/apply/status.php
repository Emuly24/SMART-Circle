<?php
/**
 * @var array<string, mixed> $app
 * @var array{label: string, message: string} $status
 * @var bool $canTakeQuiz
 * @var list<array<string, mixed>> $letters
 */
[$label, $message] = [$status['label'], $status['message']];
?>
<section class="section">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/apply/status">Check another application</a></p>
        <h1><?= e($app['full_name']) ?></h1>
        <p class="muted">Reference <?= e($app['reference']) ?> · Form <?= e($app['form']) ?> · <?= e($app['school_name'] ?? '') ?></p>
        <div class="card status-card status-card--<?= e($app['status']) ?>">
            <p class="status-card__label"><?= e($label) ?></p>
            <p><?= e($message) ?></p>
            <?php if ($app['status'] === 'admitted'): ?>
                <p><a class="btn btn--green" href="/welcome">Set up my account</a></p>
            <?php elseif (in_array($app['status'], ['waitlisted', 'declined'], true)): ?>
                <p><a class="btn btn--ghost" href="/library">Open the free library</a></p>
            <?php endif; ?>
        </div>
        <?php if ($canTakeQuiz): ?>
            <div class="alert alert--info">You have not taken the entry quiz yet. <a href="/apply/quiz">Take it now</a> (20 minutes).</div>
        <?php elseif ($app['quiz_finished_at'] !== null): ?>
            <p>Entry quiz completed.</p>
        <?php endif; ?>
        <?php foreach ($letters as $letter): ?>
            <p><a class="btn btn--ghost" href="/letters/<?= e($letter['code']) ?>">Open my letter: <?= e($letter['title']) ?></a></p>
        <?php endforeach; ?>
    </div>
</section>
