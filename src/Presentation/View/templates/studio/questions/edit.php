<?php
/**
 * @var array<string, mixed> $q
 * @var array<string, string> $errors
 * @var array<string, string> $names
 * @var array<string, string> $types
 * @var list<array{id: int, form: int, subject: string, label: string}> $topicOptions
 * @var list<array{id: int, label: string}> $sectionOptions
 * @var array<string, mixed>|null $assessment the exam this question goes into
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$action = $q['id'] === null ? '/studio/questions' : '/studio/questions/' . $q['id'];
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><?php if ($assessment !== null): ?><a href="/studio/assessments/<?= e($assessment['id']) ?>#questions"><?= e($assessment['title']) ?></a> · <?php endif; ?><a href="/studio/questions?form=<?= e($q['form']) ?>&amp;subject=<?= e($q['subject']) ?>">Question bank</a></p>
        <h1><?= $q['id'] === null ? 'New question' : 'Edit question' ?></h1>
        <form method="post" action="<?= e($action) ?>" class="form card question-form">
            <?= $csrf->field() ?>
            <?= $view->partial('question_editor', ['q' => $q, 'errors' => $errors, 'names' => $names, 'types' => $types, 'topicOptions' => $topicOptions]) ?>
            <?= $view->partial('section_fields', ['q' => $q, 'sectionOptions' => $sectionOptions, 'errors' => $errors]) ?>
            <?php if ($assessment !== null): ?><input type="hidden" name="assessment" value="<?= e($assessment['id']) ?>"><?php endif; ?>
            <div class="form-actions form-actions--sticky"><button type="submit" class="btn">Save question</button>
                <button type="submit" name="next" value="1" class="btn btn--ghost">Save and add another</button></div>
        </form>
        <?php if ($q['id'] !== null): ?>
            <form method="post" action="/studio/questions/<?= e($q['id']) ?>/delete" class="danger-zone js-confirm" data-confirm="Delete this question?">
                <?= $csrf->field() ?><button type="submit" class="btn btn--small btn--danger">Delete question</button>
            </form>
        <?php endif; ?>
    </div>
</section>
<script src="<?= e($asset('js/question-form.js')) ?>" defer></script>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
<script src="<?= e($asset('js/topic-select.js')) ?>" defer></script>
