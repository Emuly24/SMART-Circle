<?php
/**
 * The application steps as a form. @var array<string, array<string, mixed>> $steps @var string $action @var bool $staff
 */
$list = \SmartCircle\Application\Alumni\AlumniBridgeService::STEPS;
$states = \SmartCircle\Application\Alumni\AlumniBridgeService::STEP_STATES;
?>
<form method="post" action="<?= e($action) ?>" class="form">
    <?= $csrf->field() ?>
    <ol class="apply-steps">
        <?php foreach ($list as $key => [$label, $what]): $s = $steps[$key] ?? ['status' => 'todo', 'notes' => '', 'helped_by' => '']; ?>
            <li class="apply-step apply-step--<?= e($s['status']) ?>">
                <p class="apply-step__label"><strong><?= e($label) ?></strong><br><span class="muted"><?= e($what) ?></span></p>
                <div class="field-row">
                    <label class="field"><span class="field__label">How far</span><select name="s[<?= e($key) ?>][status]"><?php foreach ($states as $k => $l): ?><option value="<?= e($k) ?>" <?= $s['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
                    <label class="field"><span class="field__label">Notes</span><input type="text" name="s[<?= e($key) ?>][notes]" maxlength="500" value="<?= e($s['notes'] ?? '') ?>"></label>
                </div>
                <?php if ($staff): ?><label class="field"><span class="field__label">Who helped</span><input type="text" name="s[<?= e($key) ?>][helped_by]" maxlength="150" value="<?= e($s['helped_by'] ?? '') ?>"></label>
                <?php elseif (!empty($s['helped_by'])): ?><p class="muted">Helped by <?= e($s['helped_by']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
    <div class="form-actions"><button type="submit" class="btn btn--small">Save the steps</button></div>
</form>
