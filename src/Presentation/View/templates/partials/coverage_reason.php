<?php
/**
 * Why a teacher takes back a topic that was marked as taught.
 * @var string $error
 * @var string $reason
 */
?>
<label class="field"><span class="field__label">Taking back a topic you had marked as taught? Say why <span class="muted">(only then)</span></span>
    <input type="text" name="reason" maxlength="300" value="<?= e($reason) ?>" placeholder="e.g. Ticked by mistake, we start it next week"<?= $error !== '' ? ' autofocus aria-invalid="true"' : '' ?>>
    <?php if ($error !== ''): ?><span class="field__error" role="alert"><?= e($error) ?></span><?php endif; ?>
    <span class="field__hint">The topic closes for the students from now on. What they already did stays.</span></label>
