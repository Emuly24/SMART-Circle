<?php
/**
 * A lesson on the site, ready to play.
 * @var string $src where the lesson file is served
 * @var int $size its size in bytes
 * @var int $lessonId
 * @var array{chapters: list<array<string, mixed>>, captions: list<array<string, mixed>>, speaker: ?array<string, mixed>, resume: int} $extras
 * @var list<array{t: int, id: int, text: string}> $asked moments that were asked about
 * @var bool $canAsk
 * @var bool $keepsPlace remember where this person stops
 */
$json = static fn (array $x): string => json_encode($x, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
$overlay = '<div class="watch__overlay" id="overlay"><p id="load-status">Loading lesson…</p><div class="progress"><div class="progress__bar" id="load-bar"></div></div></div>';
?>
<div class="watch" id="watch" data-src="<?= e($src) ?>" data-size="<?= e($size) ?>" data-lesson="<?= e($lessonId) ?>"
    data-chapters="<?= e($json($extras['chapters'])) ?>" data-captions="<?= e($json($extras['captions'])) ?>" data-asked="<?= e($json($asked ?? [])) ?>"
    data-resume="<?= e($extras['resume']) ?>"<?= !empty($keepsPlace) ? ' data-keeps-place' : '' ?>>
    <?= $view->partial('board_player', ['overlay' => $overlay, 'speaker' => $extras['speaker'], 'canAsk' => !empty($canAsk)]) ?>
</div>
