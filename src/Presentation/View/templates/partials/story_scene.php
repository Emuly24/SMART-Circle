<?php
/**
 * One scene: the picture, what happens and what it means for the reader.
 * @var string $key
 * @var array<string, mixed> $scene
 * @var string $lang
 * @var bool $people
 * @var int $number
 * @var bool $brief only the short line (the film on /join)
 */
use SmartCircle\Application\Story\Cast;
use SmartCircle\Application\Story\Scenes;
use SmartCircle\Presentation\Story\Stage;

[$what, $means] = $scene[$lang];
$short = $scene['short'][$lang === 'ny' ? 1 : 0] ?? '';
$from = Scenes::CARDS[$scene['in']];
$to = Scenes::CARDS[$scene['out']];
?>
<article class="scene" id="scene-<?= e($key) ?>" data-scene="<?= e($key) ?>" data-short="<?= e($short) ?>" data-chapter="<?= e($scene['chapter']) ?>">
    <div class="scene__stage"><?= Stage::draw($scene, $what, $people) ?></div>
    <div class="scene__words">
        <p class="scene__what"><?= e($brief ? $short : $what) ?></p>
        <?php if (!$brief): ?>
            <?php foreach ($scene['talk'] ?? [] as $t): ?><p class="scene__says"><strong><?= e(Cast::PEOPLE[$t[0]]['name']) ?>:</strong> “<?= e($t[$lang === 'ny' ? 2 : 1]) ?>”</p><?php endforeach; ?>
            <p class="scene__means"><strong><?= $lang === 'ny' ? 'Kwa inu:' : 'For you:' ?></strong> <?= e($means) ?></p>
            <p class="scene__cards muted"><?= e($from[0]) ?> <span aria-hidden="true">→</span><span class="sr-only">leads to</span> <?= e($to[0]) ?><?php if (isset($scene['link'])): ?> · <a href="<?= e($scene['link'][0]) ?>" lang="en"><?= e($scene['link'][1]) ?></a><?php endif; ?></p>
        <?php endif; ?>
    </div>
</article>
