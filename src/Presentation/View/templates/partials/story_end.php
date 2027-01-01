<?php
/**
 * The last card of both films: how to join.
 * @var string $lang
 * @var string $qr
 * @var int $qrSize
 * @var string $site
 * @var string|null $whatsapp
 */
$ny = $lang === 'ny';
?>
<article class="scene scene--end" id="scene-end" data-scene="end" data-chapter="end" data-seconds="5">
    <div class="end-card">
        <img src="<?= e($asset('brand/logo-horizontal-reversed.svg')) ?>" alt="SMART Circle" width="260" height="66">
        <p class="end-card__promise"><?= e(\SmartCircle\Application\Story\Scenes::PROMISE[$ny ? 1 : 0]) ?></p>
        <p class="end-card__line"><?= $ny ? 'Lembetsani kwaulere. Form 1 mpaka Form 4.' : 'Apply for free. Form 1 to Form 4.' ?></p>
        <svg class="end-card__qr" viewBox="-4 -4 <?= e($qrSize + 8) ?> <?= e($qrSize + 8) ?>" role="img" aria-label="Code that opens <?= e($site) ?>/join"><rect x="-4" y="-4" width="<?= e($qrSize + 8) ?>" height="<?= e($qrSize + 8) ?>" class="end-card__paper"/><path class="end-card__ink" d="<?= e($qr) ?>"/></svg>
        <p class="end-card__site"><?= e($site) ?></p>
        <p class="end-card__actions"><a class="btn btn--amber" href="/apply"><?= $ny ? 'Lembetsani' : 'Apply' ?></a><?php if ($whatsapp !== null): ?> <a class="btn btn--light" href="<?= e($whatsapp) ?>" rel="noopener"><?= $ny ? 'Funsani pa WhatsApp' : 'Ask on WhatsApp' ?></a><?php endif; ?></p>
    </div>
</article>
