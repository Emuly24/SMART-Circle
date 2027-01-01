<?php
/**
 * @var array<string, mixed> $q
 * @var array<string, string> $errors
 * @var array<string, string> $names
 * @var array<int, string> $levels
 * @var list<array{id: int, form: int, subject: string, label: string}> $topicOptions
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$err = static fn (string $k): string => isset($errors[$k]) ? '<span class="field__error" role="alert">' . e($errors[$k]) . '</span>' : '';
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/quiz?level=<?= e((int) $q['form']) ?>&amp;subject=<?= e($q['subject']) ?>">Entry quiz questions</a></p>
        <h1><?= $q['id'] === null ? 'New quiz question' : 'Edit quiz question' ?></h1>
        <?php if ($q['is_draft']): ?><p class="alert alert--info">This is a draft. Saving it approves it.</p><?php endif; ?>
        <?php if ((int) $q['used'] > 0): ?><p class="note">Applicants have already had this question. Correct small mistakes here; for a different question, switch this one off and write a new one.</p><?php endif; ?>
        <form method="post" action="/studio/quiz<?= $q['id'] !== null ? '/' . e($q['id']) : '' ?>" class="form card">
            <?= $csrf->field() ?>
            <div class="field-row">
                <label class="field"><span class="field__label">Level</span>
                    <select name="form"><?php foreach ($levels as $l => $label): ?><option value="<?= e($l) ?>" <?= (int) $q['form'] === $l ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><?= $err('form') ?></label>
                <label class="field"><span class="field__label">Subject</span>
                    <select name="subject"><?php foreach ($names as $s => $n): ?><option value="<?= e($s) ?>" <?= $q['subject'] === $s ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select><?= $err('subject') ?></label>
            </div>
            <label class="field"><span class="field__label">Topic <em>(asked only when the class has covered it; Standard 8 needs none)</em></span>
                <?= $view->partial('topic_select', ['topicOptions' => $topicOptions, 'selected' => (int) $q['topic_id'], 'empty' => 'No topic', 'mainOnly' => true]) ?><?= $err('topic_id') ?></label>
            <label class="field"><span class="field__label">Question</span><textarea name="question" rows="3" maxlength="1000" required><?= e($q['question']) ?></textarea><?= $err('question') ?></label>
            <fieldset class="field quiz-options"><legend class="field__label">Choices <em>(mark the right one)</em></legend>
                <?php foreach (['a', 'b', 'c', 'd'] as $l): ?>
                    <div class="quiz-option"><input type="radio" name="correct" value="<?= $l ?>" aria-label="Choice <?= strtoupper($l) ?> is right" <?= $q['correct'] === $l ? 'checked' : '' ?>>
                        <input type="text" name="option_<?= $l ?>" value="<?= e($q['option_' . $l]) ?>" maxlength="255" aria-label="Choice <?= strtoupper($l) ?>" required></div>
                <?php endforeach; ?>
                <?= $err('options') ?><?= $err('correct') ?>
            </fieldset>
            <label class="field"><span class="field__label">Why is it right? <em>(for you, when you talk to the student)</em></span><textarea name="explanation" rows="2" maxlength="1000"><?= e($q['explanation']) ?></textarea></label>
            <label class="choice"><input type="checkbox" name="allow_drawing" value="1" <?= !empty($q['allow_drawing']) ? 'checked' : '' ?>> Room to draw or show their working <span class="muted">(you see it with their answers; it does not change the score)</span></label>
            <label class="choice"><input type="checkbox" name="is_active" value="1" <?= $q['is_active'] || $q['is_draft'] ? 'checked' : '' ?>> Use this question</label>
            <div class="form-actions"><button type="submit" class="btn">Save question</button></div>
        </form>
        <?php if ($q['id'] !== null && (int) $q['used'] === 0): ?>
            <form method="post" action="/studio/quiz/<?= e($q['id']) ?>/delete" class="danger-zone js-confirm" data-confirm="Delete this question?"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--danger">Delete question</button></form>
        <?php endif; ?>
    </div>
</section>
<script src="<?= e($asset('js/topic-select.js')) ?>" defer></script>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
