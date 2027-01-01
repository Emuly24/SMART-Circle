<?php
/**
 * Answer fields for questions (exam page and checkpoints in notes). Questions arrive WITHOUT answers.
 * @var list<array<string, mixed>> $questions
 * @var array<int, string> $answers saved answers by question id
 * @var int $assessmentId
 * @var array<int, array{now: ?array<string, mixed>, later: list<array<string, mixed>>}> $drawings by question id (left out: no drawings here)
 * @var bool|null $mustTry every question needs an answer (exercises in notes)
 * @var bool $canvasOn
 */
use SmartCircle\Presentation\View\NoteMarkup;

$required = !empty($mustTry) ? ' required' : '';
$fmt = static fn ($n): string => \SmartCircle\Application\Assessments\AssessmentService::fmt((float) $n);
?>
<?php $now = null; foreach ($questions as $i => $q): $qid = (int) $q['id']; $sec = $q['section'] ?? null; $mine = (string) ($answers[$qid] ?? ''); ?>
    <?php if ($sec !== null && (int) $sec['id'] !== $now): ?><?= $view->partial('section_head', ['section' => $sec]) ?><?php endif; $now = $sec !== null ? (int) $sec['id'] : null; ?>
    <fieldset class="card quiz-q" id="q<?= $qid ?>">
        <legend>Question <?= $i + 1 ?> <span class="chip"><?= e($fmt($q['max_marks'])) ?> mark<?= (float) $q['max_marks'] === 1.0 ? '' : 's' ?></span></legend>
        <div class="quiz-q__text note-prose"><?= NoteMarkup::render((string) $q['prompt']) ?></div>
        <?php if ($q['type'] === 'mcq'): ?>
            <?php foreach ((array) $q['data']['options'] as $k => $opt): ?>
                <label class="choice choice--block"><input type="radio" name="answer[<?= $qid ?>]" value="<?= $k ?>"<?= $required ?> <?= $mine === (string) $k ? 'checked' : '' ?>> <span><?= NoteMarkup::inline((string) $opt) ?></span></label>
            <?php endforeach; ?>
        <?php elseif ($q['type'] === 'numeric'): ?>
            <label class="field"><span class="field__label">Your answer<?= ($q['data']['unit'] ?? '') !== '' ? ' (include the unit)' : '' ?></span>
                <input type="text" name="answer[<?= $qid ?>]" value="<?= e($mine) ?>" inputmode="decimal" autocomplete="off"<?= $required ?> placeholder="e.g. 2.5<?= ($q['data']['unit'] ?? '') !== '' ? ' ' . e($q['data']['unit']) : '' ?>"></label>
        <?php elseif ($q['type'] === 'grammar_fill'): ?>
            <label class="field"><span class="field__label">Your answer</span><input type="text" name="answer[<?= $qid ?>]" value="<?= e($mine) ?>" autocomplete="off" autocapitalize="none"<?= $required ?>></label>
        <?php else: ?>
            <label class="field"><span class="field__label"><?= $q['type'] === 'drawing' ? 'Words to go with it <span class="muted">(if you like)</span>' : 'Your answer' ?></span><textarea name="answer[<?= $qid ?>]" rows="<?= $q['type'] === 'drawing' ? 2 : 4 ?>"<?= $q['type'] === 'short_text' && empty($q['drawing']) ? $required : '' ?> maxlength="10000"><?= e($mine) ?></textarea></label>
        <?php endif; ?>
        <?php if (isset($drawings) && !empty($q['drawing'])): ?>
            <?= $view->partial('draw_box', ['name' => $assessmentId . ':' . $qid, 'url' => '/assessments/' . $assessmentId . '/drawings/' . $qid, 'photoUrl' => '/assessments/' . $assessmentId . '/photos/' . $qid,
                'qid' => $qid, 'drawing' => $q['drawing'], 'now' => $drawings[$qid]['now'] ?? null, 'label' => 'Question ' . ($i + 1), 'canvasOn' => $canvasOn]) ?>
        <?php endif; ?>
    </fieldset>
<?php endforeach; ?>
