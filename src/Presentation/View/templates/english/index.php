<?php
/**
 * @var array<string, array<string, mixed>> $topics
 * @var array<string, int> $counts
 * @var array<string, mixed>|null $today
 * @var array<string, array<string, mixed>> $progress
 * @var bool $canEdit
 */
use SmartCircle\Presentation\View\WordText;

?>
<section class="section section--tight">
    <div class="container">
        <div class="title-row"><h1>English</h1><?php if ($canEdit): ?><div class="title-row__actions"><a class="btn btn--small btn--ghost" href="/studio/english">Check the word lists</a></div><?php endif; ?></div>
        <p class="lead">Words and patterns that make English clear and natural. Read a few each day, then practise only what you have read. Free for everyone, no account needed.</p>

        <?php if ($today !== null): ?>
            <figure class="word-today">
                <figcaption class="word-today__label">Idiom of the day</figcaption>
                <p class="word-today__term"><?= e($today['t']) ?></p>
                <p class="word-today__meaning"><?= e($today['m']) ?></p>
                <p class="word-today__example"><?= WordText::html((string) $today['x']) ?></p>
            </figure>
        <?php endif; ?>

        <a class="english-door" href="/english/writing"><strong>Writing studio</strong> <span>Letters, speeches, reports, debates, stories: see how they are made, and write your own.</span></a>

        <h2>Words and patterns</h2>
        <div class="english-topics">
            <?php foreach ($topics as $slug => $t): ?>
                <article class="english-topic" data-english-topic="<?= e($slug) ?>">
                    <h3><a href="/english/<?= e($slug) ?>"><?= e($t['name']) ?></a></h3>
                    <p><?= e($t['intro']) ?></p>
                    <p class="english-topic__sample"><?= WordText::html($t['sample']) ?></p>
                    <p class="english-topic__foot"><span><?= e(number_format($counts[$slug])) ?> <?= e($t['many']) ?></span>
                        <span class="english-topic__read js-read-count" hidden></span>
                        <?php if (isset($progress[$slug])): ?><span class="chip chip--planned" title="Saved to your progress"><?= e($progress[$slug]['got_it']) ?> Got it saved</span><?php endif; ?></p>
                </article>
            <?php endforeach; ?>
        </div>

        <?= $view->partial('share_buttons', ['shareUrl' => $shareLink('/english'), 'shareText' => 'Idioms, phrasal verbs, tenses, question tags and more, with examples and practice. Free, from SMART Circle.', 'label' => 'Share the English pages']) ?>
        <?= $view->partial('library_invite') ?>
    </div>
</section>
<script type="module" src="<?= e($asset('js/english/words.js')) ?>"></script>
