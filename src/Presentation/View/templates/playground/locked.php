<?php /** @var array<string, mixed> $page @var array<string, string> $names */ $topic = $page['topic']; ?>
<section class="section section--tight">
    <div class="container reader">
        <p class="crumbs"><a href="/playground">Playground</a> / <a href="/playground?subject=<?= e($topic['subject']) ?>"><?= e($names[$topic['subject']]) ?></a></p>
        <h1><?= e($topic['title']) ?></h1>
        <div class="card access-card access-card--locked">
            <p class="access-card__state">🔒 <?= e($page['state']) ?></p>
            <p>This practice opens when your school has taught the topic, so that practising helps you and never runs ahead of your class.</p>
            <p><a class="btn" href="/topics/<?= e($topic['id']) ?>">Has your class covered it? Tell us</a> <a class="btn btn--ghost" href="/playground?subject=<?= e($topic['subject']) ?>">Practise another topic</a></p>
        </div>
    </div>
</section>
