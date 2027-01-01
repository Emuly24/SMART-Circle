<?php
/**
 * Slides, one under another; slides.js shows them one at a time, point by point, with keys, swipes and full screen.
 * @var list<array<string, mixed>> $slides
 * @var string $src where the pictures are, ending in a slash
 * @var string $base the page of the notes
 */
$count = count($slides);
?>
<div class="deck" data-deck>
    <div class="deck__stage">
        <?php foreach ($slides as $i => $s): ?>
            <section class="slide slide--<?= e($s['kind']) ?><?= $s['kind'] === 'text' && $s['picture'] !== null ? ' slide--beside' : '' ?>" id="slide-<?= e($i + 1) ?>" aria-label="Slide <?= e($i + 1) ?> of <?= e($count) ?>" data-block="<?= e($s['block']) ?>" tabindex="-1">
                <div class="slide__in note-prose">
                    <?php if ($s['kind'] === 'checkpoint'): ?>
                        <h2><?= e($s['title']) ?></h2>
                        <p>Do this exercise in the notes. The next slides open when you have sent your answers.</p>
                        <p><a class="btn" href="<?= e($base) ?>#block-<?= e($s['block']) ?>">Go to the exercise</a></p>
                    <?php else: ?>
                        <?= $view->partial('slide', ['s' => $s, 'src' => $src]) ?>
                    <?php endif; ?>
                </div>
                <span class="slide__no" aria-hidden="true"><?= e($i + 1) ?></span>
            </section>
        <?php endforeach; ?>
    </div>
    <div class="deck__bar" hidden>
        <button type="button" class="deck__btn" data-deck-back aria-label="Back">◀</button>
        <span class="deck__at" data-deck-at role="status"></span>
        <button type="button" class="deck__btn deck__btn--next" data-deck-next>Next</button>
        <label class="deck__all"><input type="checkbox" data-deck-all> Show all points</label>
        <button type="button" class="deck__btn" data-deck-full aria-label="Full screen" title="Full screen (F)">⛶</button>
    </div>
</div>
<script type="module" src="<?= e($asset('js/slides.js')) ?>"></script>
