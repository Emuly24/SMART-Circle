<?php
/**
 * "Digitally signed" seal next to a signature: who signed, when, and how to check it.
 * @var string $name @var string $role @var string $date @var string|null $code a verification code
 */
?>
<div class="digital-seal" role="note" aria-label="Digitally signed by <?= e($name) ?>">
    <span class="digital-seal__mark" aria-hidden="true">✓</span>
    <span class="digital-seal__text">
        <strong>Digitally signed</strong>
        <span><?= e($name) ?><?= $role !== '' ? ' · ' . e($role) : '' ?></span>
        <span><?= e($date) ?><?php if (!empty($code)): ?> · Code <?= e($code) ?><?php endif; ?></span>
    </span>
</div>
