<?php
/**
 * Add a whole section at once: type or paste all questions with their answers, look at them, give marks, save.
 * @var array<string, mixed> $in what was typed
 * @var array<string, string> $errors
 * @var list<array{fields: array<string, mixed>, clean: array<string, mixed>, errors: array<string, string>}>|null $items the preview
 * @var string $notice
 * @var array<string, mixed>|null $assessment
 * @var array<string, string> $names
 * @var array<string, string> $types
 * @var list<array{id: int, form: int, subject: string, label: string}> $topicOptions
 * @var list<array{id: int, label: string}> $sectionOptions
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Presentation\View\NoteMarkup;

$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
$wrong = $items === null ? 0 : count(array_filter($items, static fn (array $i): bool => $i['errors'] !== []));
$real = array_map('strval', (array) ($in['real'] ?? []));
$own = array_map('strval', (array) ($in['own'] ?? []));
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><?= $assessment !== null
            ? '<a href="/studio/assessments/' . e($assessment['id']) . '">' . e($assessment['title']) . '</a>'
            : '<a href="/studio/questions?form=' . e($in['form']) . '&amp;subject=' . e($in['subject']) . '">Question bank</a>' ?></p>
        <h1>Add many questions at once</h1>
        <p class="lead">Type or paste the questions with their answers, look at the preview, give the marks, and save them all together<?= $assessment !== null ? '. They go straight into “' . e($assessment['title']) . '” and stay in your question bank' : '' ?>.</p>
        <?php if ($notice !== ''): ?><div class="alert alert--info" role="status"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($errors !== [] || $wrong > 0): ?><div class="alert alert--error" role="alert">Nothing is saved yet. <?= $wrong > 0 ? e($wrong) . ' question' . ($wrong === 1 ? ' needs' : 's need') . ' a change: see the preview.' : 'Please check the marked fields.' ?></div><?php endif; ?>
        <form method="post" action="/studio/questions/section" class="form question-form"><?= $csrf->field() ?>
            <input type="hidden" name="assessment" value="<?= e($assessment['id'] ?? '') ?>">
            <div class="card">
                <div class="field-row">
                    <label class="field"><span class="field__label">Form</span>
                        <select name="form"><?php for ($f = 1; $f <= 4; $f++): if ($assessment !== null && (int) $assessment['form'] !== $f) { continue; } ?><option value="<?= $f ?>" <?= (int) $in['form'] === $f ? 'selected' : '' ?>>Form <?= $f ?></option><?php endfor; ?></select></label>
                    <label class="field"><span class="field__label">Subject</span>
                        <select name="subject"><?php foreach ($names as $k => $n): if ($assessment !== null && $assessment['subject'] !== $k) { continue; } ?><option value="<?= e($k) ?>" <?= $in['subject'] === $k ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></label>
                </div>
                <label class="field"><span class="field__label">Topic of all these questions <span class="muted">(students only get them once their school has taught it)</span></span>
                    <?= $view->partial('topic_select', ['topicOptions' => $topicOptions, 'selected' => (int) ($in['topic_id'] ?? 0), 'empty' => 'No topic (open to everyone in this form)']) ?><?= $err('topic_id') ?></label>
                <?= $view->partial('section_fields', ['q' => $in, 'sectionOptions' => $sectionOptions, 'errors' => $errors]) ?>
                <label class="field"><span class="field__label">Questions and answers</span>
                    <textarea name="questions" rows="16" maxlength="200000" class="note-editor" placeholder="Q: A minibus travels 120 km in 1.5 hours. Find its average speed. [2]&#10;A: 80 km/h&#10;&#10;Q: Which gas do plants take in?&#10;a) oxygen&#10;b) carbon dioxide&#10;c) nitrogen&#10;A: b"><?= e($in['questions'] ?? '') ?></textarea><?= $err('questions') ?></label>
                <details class="batch-help"<?= $items === null ? ' open' : '' ?>><summary>How to type them</summary>
                    <ul>
                        <li>Start each question with <code>Q:</code> and its answer with <code>A:</code>. Numbers (<code>1.</code> <code>2.</code>) also work instead of <code>Q:</code>.</li>
                        <li><strong>Choices:</strong> put <code>a)</code> <code>b)</code> <code>c)</code> under the question, and the right letter after <code>A:</code>. <em>Marked for you.</em></li>
                        <li><strong>A number:</strong> type it with its unit, e.g. <code>A: 80 km/h</code>. <em>Marked for you.</em></li>
                        <li><strong>A gap:</strong> type <code>___</code> in the question. Put <code> / </code> between answers that are all right. <em>Marked for you.</em></li>
                        <li><strong>Anything else</strong> is a written answer, and what you type after <code>A:</code> is your model answer. <em>You mark it.</em></li>
                        <li><code>[3]</code> at the end of a question gives it 3 marks. You can also change marks in the preview.</li>
                        <li><code>Why:</code> under the answer tells students the reason. They read it after the exercise is marked.</li>
                    </ul></details>
                <div class="form-actions"><button type="submit" name="do" value="preview" class="btn<?= $items === null ? '' : ' btn--ghost' ?>">👁 Preview<?= $items === null ? '' : ' again' ?></button></div>
            </div>

            <?php if ($items !== null && $items !== []): ?>
                <input type="hidden" name="seen" value="<?= e(md5((string) $in['questions'])) ?>">
                <h2 id="preview">Preview: <?= e(count($items)) ?> question<?= count($items) === 1 ? '' : 's' ?>, <span class="js-total"><?= e(array_sum(array_map(static fn (array $i): int => (int) $i['fields']['marks'], $items))) ?></span> marks</h2>
                <ol class="batch-list">
                    <?php foreach ($items as $i => $item): $f = $item['fields']; $c = $item['clean']; ?>
                        <li class="card batch-item<?= $item['errors'] !== [] ? ' batch-item--wrong' : '' ?>">
                            <p class="question-row__meta"><strong>Question <?= $i + 1 ?></strong> <span class="chip"><?= e($types[$f['type']] ?? '') ?></span></p>
                            <div class="note-prose"><?= NoteMarkup::render((string) $f['prompt']) ?></div>
                            <?php if ($f['type'] === 'mcq'): ?>
                                <ol class="note-ol-a batch-item__options"><?php foreach ($c['data']['options'] as $k => $o): ?><li><?= NoteMarkup::inline((string) $o) ?><?= (string) $k === (string) $c['data']['correct'] ? ' <strong>✓ right</strong>' : '' ?></li><?php endforeach; ?></ol>
                            <?php elseif ($f['type'] === 'grammar_fill'): ?><p>Right: <strong><?= e(implode(' or ', $c['data']['accepted'])) ?></strong></p>
                            <?php elseif ($f['type'] === 'numeric'): ?><p>Answer: <strong><?= NoteMarkup::inline((string) $f['answer_text']) ?></strong></p>
                            <?php else: ?><div class="note-prose"><p class="muted">Model answer:</p><?= NoteMarkup::render((string) $f['answer_text']) ?></div><?php endif; ?>
                            <?php foreach ($item['errors'] as $message): ?><p class="field__error"><?= e($message) ?></p><?php endforeach; ?>
                            <div class="batch-item__settings">
                                <label>Marks <input type="number" name="marks[<?= $i ?>]" value="<?= e($f['marks']) ?>" min="1" max="50" class="js-marks"></label>
                                <label class="choice"><input type="checkbox" name="real[]" value="<?= $i ?>" <?= in_array((string) $i, $real, true) ? 'checked' : '' ?>> Real-life question</label>
                                <?php if ($f['type'] !== 'short_text' || in_array((string) $i, $own, true)): ?><label class="choice"><input type="checkbox" name="own[]" value="<?= $i ?>" <?= in_array((string) $i, $own, true) ? 'checked' : '' ?>> Written answer, I mark it myself</label><?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <div class="form-actions form-actions--sticky"><button type="submit" name="do" value="save" class="btn btn--green">Save <?= count($items) === 1 ? 'this question' : 'all ' . e(count($items)) . ' questions' ?></button></div>
            <?php endif; ?>
        </form>
    </div>
</section>
<script src="<?= e($asset('js/question-form.js')) ?>" defer></script>
<script src="<?= e($asset('js/topic-select.js')) ?>" defer></script>
