<?php
/**
 * @var int $status
 * @var string $message
 * @var string $detail
 */
?>
<section class="section">
    <div class="container narrow center">
        <?= isset($figure) ? $figure('osman', (int) $status === 404 ? 'think' : 'wave', 'kind') : '' ?>
        <p class="error-code"><?= e($status) ?></p>
        <h1><?= e($message) ?></h1>
        <?php if ($detail !== ''): ?>
            <pre class="debug"><?= e($detail) ?></pre>
        <?php endif; ?>
        <p><?php if (isset($ctx) && !$ctx->isGuest()): ?><a class="btn" href="/dashboard">Open my dashboard</a> <?php endif; ?><a class="btn<?= isset($ctx) && !$ctx->isGuest() ? ' btn--ghost' : '' ?>" href="/">Back to home</a></p>
    </div>
</section>
