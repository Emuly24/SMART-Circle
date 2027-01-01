<?php
/**
 * The tour: the whole story, scene after scene. Complete without scripts; with them it moves, and plays as a film.
 * @var string $lang
 * @var bool $moving
 * @var bool $people
 * @var bool $joinOn
 * @var list<array{label: string, parts: list<array{href: string, poster: string, words: string, mb: float, minutes: string, chapters: string}>}> $films
 */
use SmartCircle\Application\Story\Scenes;

$ny = $lang === 'ny';
$order = [...array_map(static fn (string $k): string => $k . '*', Scenes::OPENING), ...array_keys(Scenes::ALL), 'end'];
$n = 0;
$parts = $films[0]['parts'] ?? []; // the animated film, spoken in English
?>
<link rel="stylesheet" href="<?= e($asset('css/story.css')) ?>">
<section class="hero story-hero">
    <div class="container narrow-wide">
        <p class="eyebrow"><?= $ny ? 'Ulendo wa SMART Circle' : 'The SMART Circle tour' ?></p>
        <h1><?= $ny ? 'Onani mmene zimayendera' : 'See how it works' ?></h1>
        <p class="lead"><?= $ny ? 'Onani amene ndife ndi chifukwa chake tilipo: thandizo laulere la Form 1 mpaka Form 4, kuti mumvetse zimene mukuphunzira. Tsatirani Alice, Tadala ndi anthu owathandiza.' : 'This is who we are and why we are here: free help for Form 1 to Form 4, so that you understand what you learn. Follow Alice, Tadala and the people around them.' ?></p>
        <p class="hero__actions">
            <?php if ($parts !== []): ?><a class="btn" href="#film"><?= $ny ? 'Onerani kanema (Chingerezi)' : 'Watch the film' ?></a><?php endif; ?>
            <?php if ($moving && ($ny || $parts === [])): ?><button type="button" class="btn<?= $parts === [] ? '' : ' btn--ghost' ?> js-film-open" hidden><?= $ny ? 'Onerani ngati kanema' : 'Play it as a film' ?></button><?php endif; ?>
            <a class="btn btn--ghost" href="<?= $ny ? '/tour' : '/tour?lang=ny' ?>" lang="<?= $ny ? 'en' : 'ny' ?>"><?= $ny ? 'In English' : 'M’Chichewa' ?></a>
            <?php if ($moving): ?><button type="button" class="btn btn--ghost js-still" aria-pressed="false" hidden><?= $ny ? 'Imitsani zoyenda' : 'Stop the movement' ?></button><?php endif; ?>
        </p>
    </div>
</section>
<?php if ($parts !== []): ?>
<section class="container films js-films" id="film" aria-labelledby="h-film">
    <h2 id="h-film"><?= $ny ? 'Kanema' : 'The film' ?></h2>
    <p class="muted"><?= $ny ? 'Anthu akuyankhula Chingerezi.' : 'Everyone moves and speaks.' ?> <?php if (count($parts) > 1): ?><?= $ny ? 'Gawo lililonse likatha, lotsatira limayamba.' : 'When one part ends, the next one starts.' ?> <?php endif; ?><?= $ny ? 'Palibe chimene chimatsitsidwa musanasindikize.' : 'It uses no data until you press play.' ?></p>
    <ol class="films__list<?= count($parts) === 1 ? ' films__list--one' : '' ?>">
        <?php foreach ($parts as $i => $part): $name = count($parts) === 1 ? ($ny ? 'Kanema yense' : 'The whole film') : ($ny ? 'Gawo ' : 'Part ') . ($i + 1); ?>
            <li><?= $view->partial('story_video', ['part' => $part, 'name' => $name]) ?>
                <p><strong><?= e($name) ?></strong> <span class="muted"><?= e($part['minutes']) ?> · <?= e($part['mb']) ?> MB</span><?php if ($part['chapters'] !== ''): ?><br><?= e($part['chapters']) ?><?php endif; ?></p></li>
        <?php endforeach; ?>
    </ol>
</section>
<?php endif; ?>
<div class="container tale js-story" data-sequence="<?= e(implode(' ', $order)) ?>" data-moving="<?= $moving ? '1' : '0' ?>" lang="<?= e($lang) ?>">
    <nav class="tale__chapters" aria-label="<?= $ny ? 'Mitu' : 'Chapters' ?>">
        <ol><?php foreach (Scenes::CHAPTERS as $key => $c): ?><li><a href="#<?= e($key) ?>"><?= e($c[$ny ? 1 : 0]) ?></a></li><?php endforeach; ?></ol>
    </nav>
    <?php foreach (Scenes::byChapter() as $key => $scenes): ?>
        <section class="tale__chapter" id="<?= e($key) ?>" aria-labelledby="h-<?= e($key) ?>">
            <h2 id="h-<?= e($key) ?>"><?= e(Scenes::CHAPTERS[$key][$ny ? 1 : 0]) ?></h2>
            <p class="tale__value"><?= e(Scenes::VALUES[$key][$ny ? 1 : 0]) ?></p>
            <?php foreach ($scenes as $k => $scene): $n++; ?><?= $view->partial('story_scene', ['key' => $k, 'scene' => $scene, 'lang' => $lang, 'people' => $people, 'number' => $n, 'brief' => false]) ?><?php endforeach; ?>
        </section>
    <?php endforeach; ?>
    <?= $view->partial('story_end', ['lang' => $lang, 'qr' => $qr, 'qrSize' => $qrSize, 'site' => $site, 'whatsapp' => $whatsapp]) ?>
    <div class="tale__more card">
        <h2 class="h3"><?= $ny ? 'Gawanani' : 'Take it with you' ?></h2>
        <ul>
            <?php foreach ($films as $f): ?><li><?= $ny ? 'Kanema' : 'The film' ?>: <?= e($f['label']) ?>. <?php foreach ($f['parts'] as $i => $part): ?><?= $i > 0 ? ' · ' : '' ?><a href="<?= e($part['href']) ?>" download><?= count($f['parts']) === 1 ? ($ny ? 'Tsitsani' : 'Download') : ($ny ? 'Gawo ' : 'Part ') . ($i + 1) ?></a> <span class="muted">(<?= e($part['mb']) ?> MB)</span><?php endforeach; ?></li><?php endforeach; ?>
            <li><a href="/tour/map"><?= $ny ? 'Mapu a tsamba limodzi (Chingerezi)' : 'The whole story on one page, to print' ?></a></li>
            <?php if ($joinOn): ?><li><a href="/join<?= $ny ? '?lang=ny' : '' ?>"><?= $ny ? 'Kanema wachidule wa makolo ndi ophunzira atsopano' : 'The short film for new students and parents' ?></a></li><?php endif; ?>
        </ul>
        <?php if ($ny): ?><p class="muted">Mawu a pa zithunzi ndi a Chingerezi, monga mmene zilili pa tsamba.</p><?php endif; ?>
    </div>
</div>
<script type="module" src="<?= e($asset('js/story.js')) ?>"></script>
