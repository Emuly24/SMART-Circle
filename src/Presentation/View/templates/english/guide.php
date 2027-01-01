<?php
/**
 * @var string $slug
 * @var array<string, mixed> $topic
 * @var string $guide
 */
use SmartCircle\Presentation\View\NoteMarkup;

preg_match_all('/^## (.+)$/m', $guide, $m);
?>
<section class="section section--tight">
    <div class="container reader">
        <?= $view->partial('english_head', ['slug' => $slug, 'topic' => $topic, 'tab' => 'guide']) ?>
        <nav class="word-sets__list english-parts" aria-label="Parts of the guide"><?php foreach ($m[1] as $n => $part): ?><a href="#part-<?= e($n + 1) ?>"><?= e($part) ?></a><?php endforeach; ?></nav>
        <?php foreach (preg_split('/^(?=## )/m', $guide, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $n => $part): ?>
            <div class="note-prose english-guide" id="part-<?= e($n + 1) ?>"><?= NoteMarkup::render($part) ?></div>
        <?php endforeach; ?>
        <p class="english-next"><a class="btn" href="/english/<?= e($slug) ?>">Read the <?= e($topic['many']) ?></a></p>
        <?= $view->partial('share_buttons', ['shareUrl' => $shareLink('/english/' . $slug . '/guide'), 'shareText' => $topic['name'] . ': a simple guide with examples, free from SMART Circle.', 'label' => 'Share this guide']) ?>
    </div>
</section>
