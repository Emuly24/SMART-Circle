<?php
/**
 * The top of a dashboard. Without the greeting (switched off) the plain words are shown.
 * @var array<string, mixed>|null $greeting
 * @var string $hello plain heading
 * @var string $line plain line under it ('' for none)
 * @var bool|null $keep the plain line says something needed (a partner's school): keep it
 */
$g = $greeting ?? null;
?>
<h1 class="greeting"<?= ($g['hello_lang'] ?? 'en') === 'ny' ? ' lang="ny"' : '' ?>><?= e($g['hello'] ?? $hello) ?></h1>
<?php if ($g !== null): ?><p class="<?= empty($keep) ? 'lead' : 'greeting__line' ?>"<?= $g['line_lang'] === 'ny' ? ' lang="ny"' : '' ?>><?= e($g['line']) ?></p><?php endif; ?>
<?php if ($line !== '' && ($g === null || !empty($keep))): ?><p class="lead"><?= e($line) ?></p><?php endif; ?>
<?php if (!empty($g['notes'])): ?><ul class="greeting__notes"><?php foreach ($g['notes'] as $n): ?>
    <li><strong><?= e($n['label']) ?>:</strong> <?php if ($n['link'] !== ''): ?><a href="<?= e($n['link']) ?>"><?= e($n['text']) ?></a><?php else: ?><?= e($n['text']) ?><?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?>
