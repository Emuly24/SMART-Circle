<?php
/**
 * A drawing or photo as it was sent, with the tutor's writing over it when there is some (it can be switched off), and
 * a way to look closer. Without JavaScript the writing shows and the picture opens by itself.
 * @var array<string, mixed> $d row from DrawingRepository
 * @var string $alt
 * @var string $base address without the id (default /drawings/)
 * @var string $class
 */
$src = ($base ?? '/drawings/') . $d['id'];
$size = 'width="' . e($d['width']) . '" height="' . e($d['height']) . '"';
$marked = !empty($d['marks_path']);
?>
<figure class="drawing <?= e($class ?? '') ?>" data-drawing="<?= e($d['id']) ?>">
    <div class="drawing__window" tabindex="0" role="group" aria-label="<?= e($alt ?? 'Drawing') ?>">
        <div class="drawing__sheet">
            <img src="<?= e($src) ?>" <?= $size ?> alt="<?= e($alt ?? 'Drawing') ?>" loading="lazy">
            <?php if ($marked): ?><img class="drawing__marks" src="<?= e($src) ?>/marks?v=<?= e(strtotime((string) $d['marks_at'])) ?>" alt="What the tutor wrote on it" loading="lazy"><?php endif; ?>
        </div>
    </div>
    <figcaption class="drawing__bar">
        <?php if ($marked): ?><button type="button" class="btn btn--small btn--ghost js-marks" aria-pressed="true" hidden>Hide the tutor’s writing</button><?php endif; ?>
        <button type="button" class="btn btn--small btn--ghost js-closer" aria-pressed="false" hidden>Look closer</button>
        <a class="btn btn--small btn--ghost js-plain" href="<?= e($src) ?>" target="_blank" rel="noopener">Open the picture</a>
    </figcaption>
</figure>
