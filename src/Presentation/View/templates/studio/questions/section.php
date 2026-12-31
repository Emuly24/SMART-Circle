<?php
/**
 * @var array<string, mixed> $s
 * @var array<string, string> $errors
 * @var list<array<string, mixed>> $questions
 * @var array<string, string> $names
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Application\Assessments\QuestionSectionService;

$here = '/studio/questions/sections/' . $s['id'];
$back = 'form=' . $s['form'] . '&subject=' . $s['subject'];
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/questions?<?= e($back) ?>">Question bank</a></p>
        <h1><?= e(QuestionSectionService::label($s)) ?></h1>
        <p class="muted">Form <?= e($s['form']) ?> · <?= e($names[$s['subject']] ?? '') ?> · <?= e(count($questions)) ?> question<?= count($questions) === 1 ? '' : 's' ?></p>
        <form method="post" action="<?= e($here) ?>" class="form card"><?= $csrf->field() ?>
            <div class="field-row">
                <label class="field"><span class="field__label">Number <span class="muted">(A, 1 or II)</span></span><input type="text" name="section_number" value="<?= e($s['number'] ?? '') ?>" maxlength="20"></label>
                <label class="field"><span class="field__label">Title</span><input type="text" name="section_title" value="<?= e($s['title']) ?>" maxlength="200" required><?= isset($errors['section_title']) ? '<span class="field__error">' . e($errors['section_title']) . '</span>' : '' ?></label>
            </div>
            <label class="field"><span class="field__label">Description or instructions</span><textarea name="section_instructions" rows="4" maxlength="5000"><?= e($s['instructions'] ?? '') ?></textarea></label>
            <div class="form-actions"><button type="submit" class="btn btn--small">Save section</button></div>
        </form>
        <p><a class="btn btn--small" href="/studio/questions/new?<?= e($back) ?>&amp;section=<?= e($s['id']) ?>">Add another question</a>
            <a class="btn btn--small btn--ghost" href="/studio/questions/section?<?= e($back) ?>&amp;section=<?= e($s['id']) ?>">Add many at once</a></p>
        <?= $view->partial('question_rows', ['questions' => $questions]) ?>
        <form method="post" action="<?= e($here) ?>/delete" class="danger-zone js-confirm" data-confirm="Take this section away? Its questions stay in the bank."><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--danger">Take this section away</button> <span class="muted">Its questions stay in the bank.</span></form>
    </div>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
