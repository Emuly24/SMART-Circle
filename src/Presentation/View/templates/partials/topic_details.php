<?php
/**
 * Code, term, syllabus reference and short description of a topic.
 * @var array<string, mixed> $t current values
 * @var callable(string): string $err
 */
?>
<div class="field-row">
    <label class="field"><span class="field__label">Syllabus code <span class="muted">(optional)</span></span><input type="text" name="code" maxlength="30" value="<?= e($t['code'] ?? '') ?>" placeholder="e.g. 2.3"></label>
    <label class="field"><span class="field__label">Term <span class="muted">(optional)</span></span>
        <select name="term"><option value="">Any</option><?php for ($i = 1; $i <= 3; $i++): ?><option value="<?= $i ?>" <?= (string) ($t['term'] ?? '') === (string) $i ? 'selected' : '' ?>>Term <?= $i ?></option><?php endfor; ?></select><?= $err('term') ?></label>
    <label class="field"><span class="field__label">Syllabus reference <span class="muted">(optional)</span></span><input type="text" name="syllabus_ref" maxlength="150" value="<?= e($t['syllabus_ref'] ?? '') ?>" placeholder="e.g. Physics syllabus, page 14"></label>
</div>
<label class="field"><span class="field__label">Short description <span class="muted">(optional, shown to students)</span></span>
    <textarea name="description" rows="2" maxlength="1000"><?= e($t['description'] ?? '') ?></textarea></label>
