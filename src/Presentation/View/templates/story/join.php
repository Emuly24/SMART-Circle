<?php
/**
 * The short film for new students and their parents, and the same facts to read. Complete without scripts.
 * @var string $lang
 * @var bool $moving
 * @var bool $people
 * @var bool $tourOn
 * @var list<array{label: string, parts: list<array{href: string, poster: string, words: string, mb: float, minutes: string, chapters: string}>}> $films
 * @var string|null $whatsapp
 */
use SmartCircle\Application\Story\Play;
use SmartCircle\Application\Story\Scenes;

$ny = $lang === 'ny';
$order = [...array_map(static fn (string $k): string => $k . '*', Scenes::REEL), 'facts', 'end'];
$video = $ny ? null : ($films[0]['parts'][0] ?? null); // the animated film is spoken in English
?>
<link rel="stylesheet" href="<?= e($asset('css/story.css')) ?>">
<section class="section join">
    <div class="container join__in" lang="<?= e($lang) ?>">
        <div class="join__words">
            <p class="eyebrow"><?= $ny ? 'Kwa ophunzira ndi makolo' : 'For students and parents' ?></p>
            <h1><?= $ny ? 'Lowani mu SMART Circle' : 'Join SMART Circle' ?></h1>
            <p class="lead"><?= $ny ? 'Maphunziro aulere a Form 1 mpaka Form 4 amene mungabwereze nthawi iliyonse, ngakhale intaneti ili yofooka.' : 'Free lessons for Form 1 to Form 4 that you can replay any time, even with weak internet.' ?></p>
            <p class="hero__actions"><a class="btn btn--green" href="/apply"><?= $ny ? 'Lembetsani kwaulere' : 'Apply for free' ?></a>
                <?php if ($whatsapp !== null): ?><a class="btn btn--ghost" href="<?= e($whatsapp) ?>" rel="noopener"><?= $ny ? 'Funsani pa WhatsApp' : 'Ask on WhatsApp' ?></a><?php endif; ?>
                <a class="btn btn--ghost" href="<?= $ny ? '/join' : '/join?lang=ny' ?>" lang="<?= $ny ? 'en' : 'ny' ?>"><?= $ny ? 'In English' : 'M’Chichewa' ?></a></p>
            <h2 class="h3"><?= $ny ? 'Mmene mungalowere' : 'How to join' ?></h2>
            <ol class="join__steps">
                <li><?= $ny ? 'Lembani fomu pa foni iliyonse. Mphindi 15.' : 'Fill in the form on any phone. About 15 minutes.' ?></li>
                <li><?= $ny ? 'Mphunzitsi amawerenga fomu yanu ndi kukuyankhani.' : 'The tutor reads it and answers you.' ?></li>
                <li><?= $ny ? 'Gwiritsani ntchito khodi ya m’kalata kutsegula akaunti yanu.' : 'Use the code in your letter to open your account.' ?></li>
            </ol>
            <h2 class="h3"><?= $ny ? 'Zimene makolo ayenera kudziwa' : 'What parents should know' ?></h2>
            <ul class="join__facts"><?php foreach (Scenes::FACTS as $f): ?><li><?= e($f[$ny ? 1 : 0]) ?></li><?php endforeach; ?></ul>
            <p><?php if ($tourOn): ?><a href="/tour<?= $ny ? '?lang=ny' : '' ?>"><?= $ny ? 'Onani ulendo wonse' : 'See the whole tour' ?></a> · <?php endif; ?><a href="/safeguarding" lang="en">Safeguarding and privacy</a></p>
            <?php if ($films !== []): ?><p><?= $ny ? 'Tsitsani kuti mugawane:' : 'Download to share:' ?> <?php foreach ($films as $i => $f): foreach ($f['parts'] as $part): ?><?= $i > 0 ? ' · ' : '' ?><a href="<?= e($part['href']) ?>" download><?= e($f['label']) ?></a> (<?= e($part['mb']) ?> MB)<?php endforeach; endforeach; ?></p><?php endif; ?>
        </div>
        <div class="join__film">
            <?php if ($video !== null): ?>
            <?= $view->partial('story_video', ['part' => $video, 'name' => 'The short film']) ?>
            <p class="muted">With sound. <?= e($video['minutes']) ?> minutes, <?= e($video['mb']) ?> MB when you press play.</p>
            <details class="join__script"><summary>Read the film</summary>
                <?php foreach (Play::SCENES as $scene): ?>
                <h3><?= e($scene['title']) ?></h3>
                <p class="muted"><?= e($scene['where']) ?></p>
                <?php foreach ($scene['lines'] as [$who, $words]): ?><p><strong><?= e($who === null ? 'Storyteller' : Play::PEOPLE[$who][0]) ?>:</strong> <?= e($words) ?></p><?php endforeach; ?>
                <?php endforeach; ?>
            </details>
            <?php else: ?>
            <div class="film-frame js-film-frame" hidden></div>
            <div class="tale tale--reel js-story" data-sequence="<?= e(implode(' ', $order)) ?>" data-moving="<?= $moving ? '1' : '0' ?>">
                <?php foreach (Scenes::REEL as $k): ?><?= $view->partial('story_scene', ['key' => $k, 'scene' => Scenes::ALL[$k], 'lang' => $lang, 'people' => $people, 'number' => 0, 'brief' => true]) ?><?php endforeach; ?>
                <article class="scene scene--facts" data-scene="facts" data-chapter="facts" data-seconds="6">
                    <div class="facts-card"><p class="facts-card__title"><?= $ny ? 'Kwa makolo' : 'For parents' ?></p><ul><?php foreach (Scenes::FACTS as $i => $f): ?><li class="a a<?= e($i + 1) ?>"><?= e($f[$ny ? 1 : 0]) ?></li><?php endforeach; ?></ul></div>
                </article>
                <?= $view->partial('story_end', ['lang' => $lang, 'qr' => $qr, 'qrSize' => $qrSize, 'site' => $site, 'whatsapp' => $whatsapp]) ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<script type="module" src="<?= e($asset('js/story.js')) ?>"></script>
