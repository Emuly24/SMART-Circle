<?php
/** @var array<string, string> $topics @var array<string, mixed> $v @var array<string, string> $errors */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
?>
<div class="field-row">
    <label class="field"><span class="field__label">About</span><select name="topic" required><option value="">Choose…</option><?php foreach ($topics as $k => $l): ?><option value="<?= e($k) ?>" <?= ($v['topic'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $err('topic') ?></label>
    <label class="field"><span class="field__label">Title</span><input type="text" name="title" maxlength="150" required value="<?= e($v['title'] ?? '') ?>"><?= $err('title') ?></label></div>
<label class="field"><span class="field__label">What to do, step by step</span><textarea name="body" rows="10" maxlength="6000" required><?= e($v['body'] ?? '') ?></textarea><span class="field__hint">Write only what you are sure of. Leave out dates and fees that change each year; the official page has them.</span><?= $err('body') ?></label>
<label class="field"><span class="field__label">Official page <span class="muted">(optional)</span></span><input type="url" name="link" maxlength="300" value="<?= e($v['link'] ?? '') ?>" placeholder="https://"><?= $err('link') ?></label>
