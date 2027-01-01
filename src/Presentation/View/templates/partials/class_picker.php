<?php
/**
 * "Which class are you in?", asked once.
 * @var array{options: list<array<string, mixed>>, mine: ?array<string, mixed>} $classInfo
 * @var int $form
 */
if ($classInfo['mine'] !== null || $classInfo['options'] === []) {
    return;
}
?>
<form method="post" action="/my-class" class="form card section-card class-picker" id="my-class">
    <?= $csrf->field() ?>
    <h2 class="h3">Which class are you in?</h2>
    <p>Your teachers tell SMART Circle what each class has covered. Choose yours, so that the right topics open for you. You choose once; the tutor can correct it.</p>
    <div class="field-row">
        <label class="field"><span class="sr-only">Class</span>
            <select name="class_id" required><option value="">Choose…</option><?php foreach ($classInfo['options'] as $o): ?><option value="<?= e($o['id']) ?>">Form <?= e($form) ?> <?= e($o['name']) ?></option><?php endforeach; ?></select></label>
        <button type="submit" class="btn">This is my class</button>
    </div>
    <p class="field__hint">Not in the list? Leave it for now. Topics then follow what your whole school has covered.</p>
</form>
