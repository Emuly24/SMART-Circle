<?php
/**
 * @var array<string, mixed> $r
 * @var array<string, string> $names
 * @var array<int, array<string, mixed>> $drawings by question id
 * @var bool $canvasOn
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 * @var array<string, mixed>|null $approval
 */
use SmartCircle\Presentation\View\NoteMarkup;

$n = $r['note'];
$texts = $r['locked'] ? [] : array_column(array_filter($r['blocks'], static fn (array $b): bool => $b['type'] === 'text'), 'body', 'id');
$contents = NoteMarkup::contents(array_combine(array_map(static fn (int $id): string => 's' . $id, array_keys($texts)), array_map('strval', $texts)));
$draws = array_filter(array_merge(...array_map(static fn (array $b): array => array_column($b['attempt']['questions'] ?? [], 'drawing'), array_values($r['blocks'] ?? []))));
// The exercise handed in last shows its answers at once; the ones before it can be opened.
$handed = array_filter($r['blocks'] ?? [], static fn (array $b): bool => $b['type'] === 'checkpoint' && $b['state'] === 'submitted');
$newest = $handed === [] ? 0 : (int) end($handed)['id'];
$fmt = static fn ($x): string => \SmartCircle\Application\Assessments\AssessmentService::fmt((float) $x);
?>
<section class="section section--tight">
    <div class="container reader<?= count($contents) > 1 ? ' reader--toc' : '' ?>">
        <p class="crumbs"><a href="/notes">Notes &amp; slides</a></p>
        <p><span class="badge badge--<?= e($n['subject']) ?>"><?= e($names[$n['subject']] ?? '') ?></span> <span class="muted"><?= e($n['topic_title']) ?></span></p>
        <h1><?= e($n['title']) ?></h1>
        <?php if (!$r['locked']): ?><button type="button" class="btn btn--small btn--ghost offline-save js-offline-save" hidden data-offline-title="<?= e($n['title']) ?>" data-offline-extra="/assets/js/ask.js /assets/js/outbox.js /notes/<?= e($n['id']) ?>/slides <?= e($asset('js/slides.js')) ?> /assets/js/slide-points.js /assets/js/sketchpad.js<?= $draws !== [] && $canvasOn ? ' ' . e($asset('js/draw.js')) . ' ' . $view->partial('sketch_files') : '' ?>"><span class="js-offline-label">Save for offline</span></button><?php endif; ?>
        <?php if (!$r['locked']): ?><p><a class="btn btn--small<?= $n['kind'] === 'slides' ? '' : ' btn--ghost' ?>" href="/notes/<?= e($n['id']) ?>/slides"><?= $n['kind'] === 'slides' ? '▶ Start the slides' : 'Show as slides' ?></a></p><?php endif; ?>
        <?php if ($r['locked']): ?>
            <div class="card locked-card"><p class="locked-card__icon" aria-hidden="true">🔒</p>
                <p class="lead">These notes open when your school has taught <strong><?= e($n['topic_title']) ?></strong>.</p>
                <p><a class="btn" href="/topics/<?= e($n['topic_id']) ?>">See the topic and your options</a></p></div>
        <?php else: ?>
            <?php if ($r['total_checkpoints'] > 0): ?>
                <p class="reader__progress"><?= e($r['done']) ?> of <?= e($r['total_checkpoints']) ?> exercises done</p>
            <?php endif; ?>
            <?php if (count($contents) > 1): ?><?= $view->partial('note_contents', ['contents' => $contents]) ?><?php endif; ?>
            <?php foreach ($r['blocks'] as $b): $bid = (int) $b['id']; ?>
                <?php if ($b['type'] === 'text'): ?>
                    <div class="note-prose" id="block-<?= e($bid) ?>" data-ask-block="<?= e($bid) ?>"><?= NoteMarkup::render((string) $b['body'], 's' . $bid) ?><?php if (isset($moments[$bid])): ?><p class="watch-this"><a class="btn btn--small btn--ghost" href="<?= e($moments[$bid]['url']) ?>">▶ Watch this part explained (<?= e($moments[$bid]['clock']) ?>)</a></p><?php endif; ?></div>
                <?php elseif ($b['type'] === 'image'): ?>
                    <?= $view->partial('note_figure', ['b' => $b, 'src' => '/notes/' . $n['id'] . '/images/' . $bid, 'id' => 'block-' . $bid]) ?>
                <?php elseif ($b['state'] === 'submitted'):
                    $cp = $b['view']; $sub = $cp['submission']; ?>
                    <div class="card checkpoint checkpoint--done" id="block-<?= e($bid) ?>">
                        <p class="checkpoint__title">✓ <?= $b['is_final'] ? 'End exercise' : 'Exercise' ?> done</p>
                        <?php if ($cp['state'] === 'results'): ?>
                            <p>Score: <strong><?= e($fmt($sub['score'])) ?> / <?= e($fmt($sub['max_score'])) ?></strong> · <a href="/assessments/<?= e($b['assessment_id']) ?>/result">See your feedback</a></p>
                            <?= $view->partial('exercise_review', ['result' => $b['result'], 'open' => $bid === $newest]) ?>
                        <?php else: ?>
                            <p class="muted">Submitted. The tutor will mark your written answers; your feedback will appear on your dashboard.</p>
                        <?php endif; ?>
                    </div>
                <?php else: $at = $b['attempt']; ?>
                    <div class="card checkpoint checkpoint--active" id="block-<?= e($bid) ?>">
                        <p class="checkpoint__title"><?= $b['is_final'] ? '🏁 End exercise' : '✏️ Your turn' ?></p>
                        <p class="muted">Answer every question <?= $r['hidden'] > 0 ? 'to open the next part' : 'to finish' ?>. You may look back at the part above. An answer that is not right also helps: you see why afterwards.</p>
                        <?php if ($at !== null): ?>
                            <form method="post" action="/notes/<?= e($n['id']) ?>/checkpoint/<?= e($bid) ?>" class="form exam-form js-confirm" data-confirm="Submit your answers? You cannot change them afterwards.">
                                <?= $csrf->field() ?>
                                <?= $view->partial('question_fields', ['questions' => $at['questions'], 'answers' => $at['answers'], 'assessmentId' => (int) $b['assessment_id'], 'drawings' => $drawings, 'mustTry' => true]) ?>
                                <div class="form-actions"><button type="submit" class="btn btn--green">Submit and continue</button></div>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if ($r['hidden'] > 0): ?>
                        <p class="reader__locked">🔒 <?= e($r['hidden']) ?> more part<?= $r['hidden'] === 1 ? '' : 's' ?> will open after this exercise.</p>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; ?>
            <?= $view->partial('note_tables', ['texts' => $texts]) ?>
            <?php if ($r['hidden'] === 0): ?><?= $view->partial('review_badge', ['approval' => $approval ?? null]) ?><?php endif; ?>
            <?php if ($r['hidden'] === 0 && $r['total_checkpoints'] === $r['done']): ?>
                <div class="card reader__end"><p>🎉 You have finished these notes. Well done!</p>
                    <p>Keep them as a booklet: <?php if ($pdfOn): ?><a class="btn btn--small" href="/notes/<?= e($n['id']) ?>/booklet.pdf">Download PDF</a> <?php endif; ?><a class="btn btn--small btn--ghost" href="/notes/<?= e($n['id']) ?>/booklet">Print</a></p></div>
            <?php endif; ?>
            <?php if (!empty($corrections)): // what was put right may speak of a part that is not open yet ?>
                <?= $view->partial('corrections', ['place' => 'note', 'placeId' => (int) $n['id'], 'corrections' => $r['hidden'] === 0 ? $corrections : ['fixed' => []] + $corrections, 'unsent' => $unsent, 'canSend' => true]) ?>
            <?php endif; ?>
            <?php if (!empty($thread)): ?>
                <?= $view->partial('discussion', ['place' => 'note', 'placeId' => (int) $n['id'], 'thread' => $thread, 'isTutor' => false]) ?>
                <?= $view->partial('ask_dialog', ['place' => 'note', 'placeId' => (int) $n['id'], 'canRequest' => true]) ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?php if ($draws !== []): ?><script type="module" src="<?= e($asset('js/draw.js')) ?>"></script><?php endif; ?>
<script type="module" src="<?= e($asset('js/note-ask.js')) ?>"></script>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
<script src="<?= e($asset('js/note-contents.js')) ?>" defer></script>
<script src="<?= e($asset('js/offline.js')) ?>" defer></script>
