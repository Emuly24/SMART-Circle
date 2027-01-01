<?php
/**
 * Notes as slides, for students and for the free library.
 * @var array<string, mixed> $note
 * @var list<array<string, mixed>> $slides
 * @var string $base
 * @var array{0: string, 1: string} $crumb
 * @var bool $canAsk
 */
?>
<section class="section section--tight">
    <div class="container reader reader--slides">
        <p class="crumbs"><a href="<?= e($crumb[0]) ?>"><?= e($crumb[1]) ?></a> · <a href="<?= e($base) ?>"><?= e($note['title']) ?></a></p>
        <h1 class="deck-title"><?= e($note['title']) ?></h1>
        <?php if ($slides === []): ?><div class="card"><p>There is nothing to show as slides yet.</p></div>
        <?php else: ?><?= $view->partial('deck', ['slides' => $slides, 'src' => $base . '/images/', 'base' => $base]) ?><?php endif; ?>
        <p class="deck-links"><a class="btn btn--small btn--ghost" href="<?= e($base) ?>" data-deck-notes="<?= e($base) ?>">Read as notes</a>
            <?php if ($canAsk): ?><button type="button" class="btn btn--small btn--ghost" data-deck-ask hidden>Ask about this slide</button><?php endif; ?></p>
        <?php if ($canAsk): ?><?= $view->partial('ask_dialog', ['place' => 'note', 'placeId' => (int) $note['id'], 'canRequest' => true]) ?><?php endif; ?>
    </div>
</section>
