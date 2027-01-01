<?php
/**
 * @var array<string, mixed> $note
 * @var list<array<string, mixed>> $blocks
 * @var int|null $after add the next part after this one (0 = first, null = at the end)
 * @var array<string, string> $errors
 * @var array<string, string> $names
 * @var array<string, string> $kinds
 * @var list<array{id: int, form: int, subject: string, label: string}> $topicOptions
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 * @var list<string> $advice how to use these notes on the board
 * @var bool $made these notes were just made from a document
 * @var array{state: string, review: ?array<string, mixed>}|null $review
 * @var list<array<string, mixed>> $reviewHistory
 */
use SmartCircle\Presentation\View\NoteMarkup;

$id = (int) $note['id'];
$base = '/studio/notes/' . $id;
$tool = static fn (string $action, string $label, string $class = 'btn btn--small btn--ghost', array $fields = [], string $confirm = '', string $aria = '') =>
    '<form method="post" action="' . e($action) . '"' . ($confirm !== '' ? ' class="js-confirm" data-confirm="' . e($confirm) . '"' : '') . '>' . $csrf->field()
    . implode('', array_map(static fn (string $k, string $v): string => '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">', array_keys($fields), $fields))
    . '<button type="submit" class="' . e($class) . '"' . ($aria !== '' ? ' aria-label="' . e($aria) . '"' : '') . '>' . e($label) . '</button></form>';
$placed = false;
$addPanel = $view->partial('note_add', ['base' => $base, 'after' => $after, 'tool' => $tool]);
$here = static fn (int $at): string => '<p class="note-insert"><a class="btn btn--small btn--ghost" href="' . e($base) . '?after=' . $at . '#add" data-add-after="' . $at . '">＋ Add here</a></p>';
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/notes">Notes &amp; slides</a></p>
        <h1><?= e($note['title']) ?></h1>
        <p><span class="badge badge--<?= e($note['subject']) ?>"><?= e($names[$note['subject']] ?? '') ?></span>
            <span class="muted">Form <?= e($note['form']) ?> · <?= e($note['topic_title']) ?></span>
            <span class="chip <?= $note['status'] === 'published' ? 'chip--lesson' : '' ?>"><?= $note['status'] === 'published' ? 'Published' : 'Draft' ?></span></p>

        <div class="card assess-actions">
            <div class="decision__buttons">
                <?= $note['status'] === 'published'
                    ? $tool($base . '/unpublish', 'Unpublish', 'btn btn--small btn--ghost')
                    : $tool($base . '/publish', 'Publish to students', 'btn btn--small btn--green', ['check' => '1']) ?>
                <?= $tool($base . '/delete', 'Delete', 'btn btn--small btn--danger', [], 'Delete these notes for good?') ?>
            </div>
            <p class="note">Students read up to each checkpoint. The next part is not even sent to their phone until they submit the exercise.</p>
            <div class="library-toggle">
                <?php if (!empty($note['in_library'])): ?>
                    <p>📚 <strong>In the free library</strong><?= $note['status'] === 'published' ? ': <a href="/library/notes/' . e($id) . '">see the public handout</a>' : ' once published' ?>. Anyone can read the text and pictures; the exercises stay for admitted students.</p>
                    <?= $tool($base . '/library/off', 'Take out of the free library') ?>
                <?php else: ?>
                    <p>📚 Share the text and pictures with everyone as a free, printable handout in our brand style. The exercises stay for admitted students.</p>
                    <?= $tool($base . '/library/on', 'Show in the free library', 'btn btn--small btn--green') ?>
                <?php endif; ?>
            </div>
            <?php if ($review !== null): $rs = $review['state']; ?>
                <div class="review-status" id="reviews">
                    <?php if ($rs === 'approved'): ?>
                        <p>✓ <strong>Checked by a qualified teacher:</strong> <?= e($review['review']['reviewer_name']) ?><?= $review['review']['school_name'] ? ', ' . e($review['review']['school_name']) : '' ?>. Their name and signature show on these notes. Any change you make now will need a new check.</p>
                    <?php elseif ($rs === 'stale'): ?>
                        <p>✎ <strong>Changed since <?= e($review['review']['reviewer_name']) ?> approved it.</strong> The signature is hidden until a teacher checks it again.</p>
                        <?= $tool($base . '/review', 'Ask a teacher to check again', 'btn btn--small btn--green') ?>
                    <?php elseif ($rs === 'changes'): ?>
                        <p>✎ <strong><?= e($review['review']['reviewer_name']) ?> suggested changes</strong> (below). Make them, then ask again.</p>
                        <?= $tool($base . '/review', 'Ask a teacher to check again', 'btn btn--small btn--green') ?>
                    <?php elseif ($rs === 'requested'): ?>
                        <p>⏳ <strong>Waiting for a partner teacher to check it.</strong> When one approves it, their name and signature appear on these notes.</p>
                        <?= $tool($base . '/review', 'Remind the teachers') ?>
                    <?php else: ?>
                        <p>👩🏽‍🏫 Ask a partner teacher who teaches this subject to check these notes and exercises. If they approve, their name, school and signature appear on the notes and the handout.</p>
                        <?= $tool($base . '/review', 'Ask a teacher to check', 'btn btn--small btn--green') ?>
                    <?php endif; ?>
                    <?php if ($reviewHistory !== []): ?><?= $view->partial('review_history', ['history' => $reviewHistory]) ?><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (($threads ?? null) !== null && ($threads !== [] || ($review['state'] ?? 'none') !== 'none')): ?><?= $view->partial('note_comments', ['threads' => $threads, 'action' => $base . '/comments', 'meId' => (int) $ctx->userId(), 'isStaff' => true]) ?><?php endif; ?>
        <?php if ($booklet !== null): ?><?= $view->partial('booklet_card', $booklet + ['tool' => $tool, 'note' => ['audience' => !empty($note['in_library']) ? 'public' : 'students'] + $note]) ?><?php endif; ?>

        <div class="card assess-actions">
            <p><strong><?= $note['kind'] === 'slides' ? 'These open as slides.' : 'These open as written notes.' ?></strong> Both come from the same text: change one and the other follows.</p>
            <div class="decision__buttons">
                <a class="btn btn--small" href="<?= e($base) ?>/slides">See and edit the slides</a>
                <?= $note['kind'] === 'slides' ? $tool($base . '/as-notes', 'Open as notes first') : $tool($base . '/as-slides', 'Open as slides first') ?>
            </div>
            <?php if ($advice !== []): ?>
                <details class="board-tips" id="board-tips"<?= $made ? ' open' : '' ?>><summary><strong>How to use these on the board</strong></summary>
                    <ul><?php foreach ($advice as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>
                    <p><a class="btn btn--small btn--ghost" href="/studio/lab">Open the lesson board</a></p></details>
            <?php endif; ?>
        </div>

        <ol class="note-blocks">
            <?php if ($blocks !== []): ?><li class="note-blocks__gap" data-gap="0"><?php if ($after === 0): $placed = true; ?><?= $addPanel ?><?php else: ?><?= $here(0) ?><?php endif; ?></li><?php endif; ?>
            <?php foreach ($blocks as $i => $b): $bid = (int) $b['id']; ?>
                <li data-block="<?= e($bid) ?>" class="card note-block note-block--<?= e($b['type']) ?>" id="block-<?= e($bid) ?>">
                    <div class="note-block__bar">
                        <span class="note-block__name"><span class="note-block__grip js-grip" hidden title="Drag to move" aria-hidden="true">⠿</span><span class="chip"><?= e($i + 1) ?> · <?= e(['text' => 'Text', 'image' => 'Picture', 'checkpoint' => $b['is_final'] ? 'End of unit exercise' : 'Checkpoint ' . ($b['number'] ?? '')][$b['type']]) ?></span></span>
                        <span class="note-block__tools">
                            <?= $tool($base . '/blocks/' . $bid . '/move', '↑', 'btn btn--small btn--ghost', ['direction' => 'up'], '', 'Move part ' . ($i + 1) . ' up') ?>
                            <?= $tool($base . '/blocks/' . $bid . '/move', '↓', 'btn btn--small btn--ghost', ['direction' => 'down'], '', 'Move part ' . ($i + 1) . ' down') ?>
                            <?= $tool($base . '/blocks/' . $bid . '/delete', 'Remove', 'btn btn--small btn--ghost', [], 'Remove this part?') ?>
                        </span>
                    </div>
                    <?php if ($b['type'] === 'text'): ?>
                        <div class="note-prose"><?= NoteMarkup::render((string) $b['body']) ?></div>
                        <details class="note-block__edit"><summary>Edit text</summary>
                            <form method="post" action="<?= e($base) ?>/blocks/<?= e($bid) ?>" class="form"><?= $csrf->field() ?>
                                <?= $view->partial('insert_bar') ?>
                                <textarea name="body" rows="10" class="note-editor" aria-label="Text of part <?= e($i + 1) ?>"><?= e($b['body']) ?></textarea>
                                <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div>
                            </form>
                        </details>
                    <?php elseif ($b['type'] === 'image'): ?>
                        <?= $view->partial('note_figure', ['b' => $b, 'src' => $base . '/images/' . $bid]) ?>
                        <form method="post" action="<?= e($base) ?>/blocks/<?= e($bid) ?>/align" class="inline-form align-form"><?= $csrf->field() ?>
                            <span class="muted">Position:</span>
                            <?php foreach (\SmartCircle\Application\Notes\NoteService::ALIGN as $ak => $al): ?><button type="submit" name="align" value="<?= e($ak) ?>" class="btn btn--small <?= ($b['align'] ?? 'center') === $ak ? '' : 'btn--ghost' ?>" aria-pressed="<?= ($b['align'] ?? 'center') === $ak ? 'true' : 'false' ?>"><?= e(explode(' ', $al)[0]) ?></button><?php endforeach; ?>
                        </form>
                        <details class="note-block__edit"><summary>Edit caption and description<?= trim((string) ($b['alt'] ?? '')) === '' ? ' <span class="tag">Say what it shows</span>' : '' ?></summary>
                            <form method="post" action="<?= e($base) ?>/blocks/<?= e($bid) ?>" class="form"><?= $csrf->field() ?>
                                <label class="field"><span class="field__label">Caption <span class="muted">(shown under the picture)</span></span><input type="text" name="body" value="<?= e($b['body'] ?? '') ?>" maxlength="500"></label>
                                <label class="field"><span class="field__label">What does it show? <span class="muted">(for students who cannot see it)</span></span><input type="text" name="alt" value="<?= e($b['alt'] ?? '') ?>" maxlength="300" placeholder="e.g. A canoe on the lake with half of its side under water"></label>
                                <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div>
                            </form>
                        </details>
                    <?php else: ?>
                        <p class="checkpoint-summary"><strong><?= e($b['questions']) ?> question<?= (int) $b['questions'] === 1 ? '' : 's' ?></strong>
                            <?= (int) $b['questions'] === 0 ? '<span class="tag">Add questions before publishing</span>' : '' ?>
                            <?= (int) $b['answered'] > 0 ? '<span class="muted">· ' . e($b['answered']) . ((int) $b['answered'] === 1 ? ' student' : ' students') . ' started</span>' : '' ?></p>
                        <p><a class="btn btn--small" href="/studio/assessments/<?= e($b['assessment_id']) ?>">Choose questions / see answers</a></p>
                    <?php endif; ?>
                </li>
                <?php if ($i < count($blocks) - 1): ?><li class="note-blocks__gap" data-gap="<?= e($bid) ?>"><?php if ($after === $bid): $placed = true; ?><?= $addPanel ?><?php else: ?><?= $here($bid) ?><?php endif; ?></li><?php endif; ?>
            <?php endforeach; ?>
        </ol>
        <form method="post" action="<?= e($base) ?>/order" id="note-order" hidden><?= $csrf->field() ?></form>
        <p class="note-order__status" role="status" data-order-status></p>
        <?php if ($blocks === []): ?><div class="card"><p>Empty so far. Add your first section below.</p></div><?php endif; ?>

        <?php if (!$placed): ?><?= $addPanel ?><?php endif; ?>

        <details class="card section-card" id="format-guide">
            <summary><strong>Formatting guide</strong></summary>
            <?= $view->partial('formatting_guide') ?>
        </details>

        <details class="card section-card"<?= $errors !== [] ? ' open' : '' ?>>
            <summary><strong>Edit details</strong></summary>
            <form method="post" action="<?= e($base) ?>" class="form question-form"><?= $csrf->field() ?>
                <?= $view->partial('note_details', ['note' => $note, 'errors' => $errors, 'names' => $names, 'kinds' => $kinds, 'topicOptions' => $topicOptions]) ?>
                <div class="form-actions"><button type="submit" class="btn btn--small">Save details</button></div>
            </form>
        </details>
    </div>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
<script src="<?= e($asset('js/drawpad.js')) ?>" defer></script>
<script src="<?= e($asset('js/notes-insert.js')) ?>" defer></script>
<script src="<?= e($asset('js/topic-select.js')) ?>" defer></script>
<script src="<?= e($asset('js/note-order.js')) ?>" defer></script>
