<?php
/**
 * One part of the animated film. Nothing is downloaded before somebody presses play.
 * @var array{href: string, poster: string, words: string, mb: float, minutes: string, chapters: string} $part
 * @var string $name
 */
?>
<video class="story-video js-video" controls playsinline preload="none" poster="<?= e($part['poster']) ?>" aria-label="<?= e($name) ?>">
    <source src="<?= e($part['href']) ?>" type="video/mp4">
    <track kind="captions" srclang="en" label="English" src="<?= e($part['words']) ?>">
    <a href="<?= e($part['href']) ?>"><?= e($name) ?></a>
</video>
