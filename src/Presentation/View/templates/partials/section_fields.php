<?php
/**
 * Which section of a paper questions belong to: none, one from the bank, or a new one.
 * @var array<string, mixed> $q section_id and, when typed before, section_number, section_title, section_instructions
 * @var list<array{id: int, label: string}> $sectionOptions of the chosen form and subject
 * @var array<string, string> $errors
 */
$chosen = (string) ($q['section_id'] ?? '');
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
?>
<fieldset class="section-fields">
    <legend>Section <span class="muted">(optional, e.g. Section A: Mechanics)</span></legend>
    <label class="field"><span class="field__label">Which section?</span>
        <select name="section_id" class="js-section" data-topics="/studio/section-options">
            <option value="">No section</option>
            <option value="new" <?= $chosen === 'new' ? 'selected' : '' ?>>＋ A new section</option>
            <?php foreach ($sectionOptions as $o): ?><option value="<?= e($o['id']) ?>" <?= $chosen === (string) $o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option><?php endforeach; ?>
        </select><?= $err('section_id') ?><span class="field__hint" data-topics-note role="status"></span></label>
    <div class="js-new-section form">
        <div class="field-row">
            <label class="field"><span class="field__label">Number <span class="muted">(A, 1 or II)</span></span><input type="text" name="section_number" value="<?= e($q['section_number'] ?? '') ?>" maxlength="20"></label>
            <label class="field"><span class="field__label">Title of the new section</span><input type="text" name="section_title" value="<?= e($q['section_title'] ?? '') ?>" maxlength="200"><?= $err('section_title') ?></label>
        </div>
        <label class="field"><span class="field__label">Description or instructions <span class="muted">(shown before its first question)</span></span>
            <textarea name="section_instructions" rows="3" maxlength="5000" placeholder="e.g. Answer all the questions. Take g = 9.8 m/s^2."><?= e($q['section_instructions'] ?? '') ?></textarea></label>
    </div>
</fieldset>
