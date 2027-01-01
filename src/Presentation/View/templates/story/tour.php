<?php
/**
 * The tour: the whole story, scene after scene. Complete without scripts; with them it moves, and plays as a film.
 * @var string $lang
 * @var bool $moving
 * @var bool $people
 * @var bool $joinOn
 * @var list<array{href: string, label: string, mb: float}> $films
 */
use SmartCircle\Application\Story\Scenes;

$ny = $lang === 'ny';
$order = [...array_map(static fn (string $k): string => $k . '*', Scenes::OPENING), ...array_keys(Scenes::ALL), 'end'];
$n = 0;
?>
<link rel="stylesheet" href="<?= e($asset('css/story.css')) ?>">
<section class="hero story-hero">
    <div class="container narrow-wide">
        <p class="eyebrow"><?= $ny ? 'Ulendo wa SMART Circle' : 'The SMART Circle tour' ?></p>
        <h1><?= $ny ? 'Onani mmene zimayendera' : 'See how it works' ?></h1>
        <p class="lead"><?= $ny ? 'Tsatirani Alice wa mu Form 1, Tadala, ndi anthu owathandiza. Chilichonse chimapereka china kwa wotsatira.' : 'Follow Alice, who is in Form 1, Tadala, and the people around them. Every step hands something on to the next.' ?></p>
        <p class="hero__actions">
            <?php if ($moving): ?><button type="button" class="btn js-film-open" hidden><?= $ny ? 'Onerani ngati kanema' : 'Play it as a film' ?></button><?php endif; ?>
            <a class="btn btn--ghost" href="<?= $ny ? '/tour' : '/tour?lang=ny' ?>" lang="<?= $ny ? 'en' : 'ny' ?>"><?= $ny ? 'In English' : 'M’Chichewa' ?></a>
            <?php if ($moving): ?><button type="button" class="btn btn--ghost js-still" aria-pressed="false" hidden><?= $ny ? 'Imitsani zoyenda' : 'Stop the movement' ?></button><?php endif; ?>
        </p>
    </div>
</section>
<div class="container tale js-story" data-sequence="<?= e(implode(' ', $order)) ?>" data-moving="<?= $moving ? '1' : '0' ?>" lang="<?= e($lang) ?>">
    <nav class="tale__chapters" aria-label="<?= $ny ? 'Mitu' : 'Chapters' ?>">
        <ol><?php foreach (Scenes::CHAPTERS as $key => $c): ?><li><a href="#<?= e($key) ?>"><?= e($c[$ny ? 1 : 0]) ?></a></li><?php endforeach; ?></ol>
    </nav>
    <?php foreach (Scenes::byChapter() as $key => $scenes): ?>
        <section class="tale__chapter" id="<?= e($key) ?>" aria-labelledby="h-<?= e($key) ?>">
            <h2 id="h-<?= e($key) ?>"><?= e(Scenes::CHAPTERS[$key][$ny ? 1 : 0]) ?></h2>
            <?php foreach ($scenes as $k => $scene): $n++; ?><?= $view->partial('story_scene', ['key' => $k, 'scene' => $scene, 'lang' => $lang, 'people' => $people, 'number' => $n, 'brief' => false]) ?><?php endforeach; ?>
        </section>
    <?php endforeach; ?>
    <?= $view->partial('story_end', ['lang' => $lang, 'qr' => $qr, 'qrSize' => $qrSize, 'site' => $site, 'whatsapp' => $whatsapp]) ?>
    <div class="tale__more card">
        <h2 class="h3"><?= $ny ? 'Gawanani' : 'Take it with you' ?></h2>
        <ul>
            <?php foreach ($films as $f): ?><li><a href="<?= e($f['href']) ?>" download><?= $ny ? 'Kanema' : 'The film' ?>: <?= e($f['label']) ?></a> <span class="muted">(<?= e($f['mb']) ?> MB)</span></li><?php endforeach; ?>
            <li><a href="/tour/map"><?= $ny ? 'Mapu a tsamba limodzi (Chingerezi)' : 'The whole story on one page, to print' ?></a></li>
            <?php if ($joinOn): ?><li><a href="/join<?= $ny ? '?lang=ny' : '' ?>"><?= $ny ? 'Kanema wachidule wa makolo ndi ophunzira atsopano' : 'The short film for new students and parents' ?></a></li><?php endif; ?>
        </ul>
        <?php if ($ny): ?><p class="muted">Mawu a pa zithunzi ndi a Chingerezi, monga mmene zilili pa tsamba.</p><?php endif; ?>
    </div>
</div>
<script type="module" src="<?= e($asset('js/story.js')) ?>"></script>
