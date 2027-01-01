<?php
/**
 * What one class has covered in one subject.
 * @var array<string, mixed> $class
 * @var string $subject
 * @var list<string> $subjects
 * @var string $base
 * @var bool $isTutor
 * @var list<array<string, mixed>> $tree
 * @var list<array<string, mixed>> $log
 * @var array<string, string> $statuses
 * @var array<string, string> $names
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 */
$label = static fn (?string $s): string => $statuses[$s ?? ''] ?? 'Not yet';
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><?= $isTutor ? '<a href="/studio/schools/' . e($class['school_id']) . '">' . e($class['school_name']) . '</a>' : '<a href="/partner/classes">My classes</a>' ?></p>
        <h1>Form <?= e($class['form']) ?> <?= e($class['name']) ?></h1>
        <p class="lead">Tick what this class has covered. Its SMART Circle students can then open those topics; the others stay closed until you tick them.</p>
        <nav class="tabs" aria-label="Subject">
            <?php foreach ($subjects as $s): ?><a class="tabs__subject tabs__subject--<?= e($s) ?>" href="<?= e($base) ?>?subject=<?= e($s) ?>" <?= $s === $subject ? 'aria-current="page"' : '' ?>><?= e($names[$s]) ?></a><?php endforeach; ?>
        </nav>
        <?php if ($tree === []): ?>
            <div class="card"><p>No topics in the catalogue for this form and subject yet.</p></div>
        <?php else: ?>
            <form method="post" action="<?= e($base) ?>" class="coverage-form">
                <?= $csrf->field() ?>
                <input type="hidden" name="subject" value="<?= e($subject) ?>">
                <p class="note">Marking a main topic counts for all its subtopics. Where you leave a topic alone, the school-wide ticks count.</p>
                <label class="field field--short"><span class="field__label">Day for the topics you tick now</span>
                    <input type="date" name="taught_on" max="<?= e(date('Y-m-d')) ?>" value="<?= e($old['taught_on'] ?? date('Y-m-d')) ?>">
                    <?php if (isset($errors['taught_on'])): ?><span class="field__error"><?= e($errors['taught_on']) ?></span><?php endif; ?></label>
                <?= $view->partial('coverage_rows', ['tree' => $tree, 'subject' => $subject, 'statuses' => $statuses, 'posted' => $old['status'] ?? null]) ?>
                <?= $view->partial('coverage_reason', ['error' => $errors['reason'] ?? '', 'reason' => (string) ($old['reason'] ?? '')]) ?>
                <div class="form-actions form-actions--sticky"><button type="submit" class="btn">Save <?= e($names[$subject]) ?></button></div>
            </form>
        <?php endif; ?>
        <?php if ($log !== []): ?>
            <details class="card section-card"><summary><strong>What changed, and who changed it</strong></summary>
                <ul class="timeline"><?php foreach ($log as $l): ?>
                    <li><span class="muted"><?= e(date('j M Y, H:i', (int) strtotime((string) $l['created_at']))) ?></span> <strong><?= e($l['title']) ?></strong>: <?= e($label($l['from_status'])) ?> → <?= e($label($l['to_status'])) ?> <span class="muted">by <?= e($l['full_name'] ?? 'a former teacher') ?></span><?= $l['reason'] !== null ? '<br>“' . e($l['reason']) . '”' : '' ?></li>
                <?php endforeach; ?></ul></details>
        <?php endif; ?>
        <form method="post" action="<?= e($base) ?>/<?= $isTutor ? 'end' : 'leave' ?>" class="js-confirm" data-confirm="<?= $isTutor ? 'Close this class? Its ticks no longer count and its students choose a class again.' : 'Remove this class from your list? Its ticks stay.' ?>"><?= $csrf->field() ?>
            <button type="submit" class="btn btn--small btn--ghost"><?= $isTutor ? 'Close this class' : 'I no longer teach this class' ?></button></form>
    </div>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
