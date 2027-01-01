<?php
/**
 * Comments of teachers and tutors on a set of notes, in threads.
 * @var list<array<string, mixed>> $threads
 * @var string $action where the forms go
 * @var int $meId
 * @var bool $isStaff a tutor, who may mark any thread as done
 */
use SmartCircle\Application\Community\DiscussionService;

$one = static function (array $c): string {
    $who = $c['full_name'] === null ? 'Former member' : $c['full_name'] . ($c['role'] === 'partner' ? ($c['school_name'] ? ', ' . $c['school_name'] : '') : ' (tutor)');

    return '<p class="note-comment__who"><strong>' . e($who) . '</strong> <span class="muted">· ' . e(date('j M, H:i', (int) strtotime((string) $c['created_at']))) . '</span></p>'
        . '<p class="note-comment__body">' . DiscussionService::format((string) $c['body']) . '</p>';
};
?>
<section class="card section-card note-comments" id="comments">
    <h2 class="h3">Comments</h2>
    <p class="muted">Between teachers and tutors; students do not see them. Write @ and a first name, or @tutor, to tell someone.</p>
    <?php foreach ($threads as $t): $done = $t['resolved_at'] !== null; ?>
        <details class="note-thread<?= $done ? ' note-thread--done' : '' ?>" <?= $done ? '' : 'open' ?>>
            <summary><?= $done ? '✓ Done: ' : '' ?><?= e(mb_strimwidth((string) $t['body'], 0, 60, '…')) ?> <span class="muted">(<?= count($t['replies']) ?> answer<?= count($t['replies']) === 1 ? '' : 's' ?>)</span></summary>
            <div class="note-comment"><?= $one($t) ?></div>
            <?php foreach ($t['replies'] as $c): ?><div class="note-comment note-comment--reply"><?= $one($c) ?></div><?php endforeach; ?>
            <form method="post" action="<?= e($action) ?>" class="form"><?= $csrf->field() ?>
                <input type="hidden" name="parent_id" value="<?= e($t['id']) ?>">
                <label class="field"><span class="field__label">Your answer</span><textarea name="body" rows="2" maxlength="2000" required></textarea></label>
                <button type="submit" class="btn btn--small">Answer</button></form>
            <?php if ($isStaff || (int) $t['user_id'] === $meId): ?>
                <form method="post" action="<?= e($action) ?>/<?= e($t['id']) ?>/resolve" class="inline-form"><?= $csrf->field() ?>
                    <input type="hidden" name="done" value="<?= $done ? '0' : '1' ?>"><button type="submit" class="btn btn--small btn--ghost"><?= $done ? 'Open again' : 'Mark as done' ?></button></form>
            <?php endif; ?>
        </details>
    <?php endforeach; ?>
    <form method="post" action="<?= e($action) ?>" class="form"><?= $csrf->field() ?>
        <label class="field"><span class="field__label">New comment</span><textarea name="body" rows="3" maxlength="2000" required placeholder="e.g. @tutor could the second example use a maize field instead?"></textarea></label>
        <div class="form-actions"><button type="submit" class="btn btn--small">Add the comment</button></div></form>
</section>
