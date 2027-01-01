<?php
/**
 * Where a student adds a drawing or a photo of their paper to an answer (draw.js). It is sent at once, or waits on the
 * device; without JavaScript a photo goes with the form around it.
 * @var string $name of this answer, unlike any other on the page and for this person
 * @var string $url where the picture is sent
 * @var string $photoUrl for the form without JavaScript ('' = none)
 * @var int $qid
 * @var array{tools: list<string>, paper: string} $drawing
 * @var array<string, mixed>|null $now the picture that is there
 * @var string $base address of pictures without the id
 * @var string $label
 * @var array<string, string> $extra sent along with the picture
 * @var bool $again a new try beside the marked one, which stays
 * @var bool $canvasOn
 */
$base ??= '/drawings/';
$again ??= false;
$now = $again ? null : $now;
?>
<div class="draw-box" data-draw="<?= e($name) ?>" data-url="<?= e($url) ?>" data-base="<?= e($base) ?>" data-canvas="<?= $canvasOn ? '1' : '0' ?>"
     data-tools="<?= e(implode(' ', $drawing['tools'])) ?>" data-paper="<?= e($drawing['paper']) ?>" data-title="<?= e($label) ?>" data-extra="<?= e((string) json_encode((object) ($extra ?? []))) ?>"
     data-id="<?= e($now['id'] ?? '') ?>" data-strokes="<?= !empty($now['has_strokes']) ? '1' : '0' ?>"<?= $again ? ' data-again' : '' ?>>
    <p class="field__label"><?= $again ? 'Try it again' : 'Your drawing' ?> <span class="muted"><?= $again ? '(the tutor sees your new try; your marked work stays)' : '(or a photo of your paper)' ?></span></p>
    <button type="button" class="draw-box__thumb js-draw-open" <?= $now === null ? 'hidden' : '' ?> aria-label="Open your drawing"><img <?= $now !== null ? 'src="' . e($base . $now['id']) . '" width="' . e($now['width']) . '" height="' . e($now['height']) . '"' : '' ?> alt="Your drawing"></button>
    <p class="draw-box__state" role="status"><?= $now !== null ? 'Added ✓' : '' ?></p>
    <div class="draw-box__actions">
        <?php if ($canvasOn): ?><button type="button" class="btn btn--small js-draw" hidden><?= $now === null ? 'Draw' : 'Change the drawing' ?></button><?php endif; ?>
        <label class="btn btn--small btn--ghost file-btn">Photo of my paper<input type="file" class="sr-only js-photo" name="photo_<?= e($qid) ?>" accept="image/*"></label>
        <button type="button" class="btn btn--small btn--ghost js-draw-remove" hidden>Remove</button>
        <?php if (($photoUrl ?? '') !== ''): ?><button type="submit" class="btn btn--small btn--ghost js-photo-send" formaction="<?= e($photoUrl) ?>" formenctype="multipart/form-data" formnovalidate>Add the photo</button><?php endif; ?>
    </div>
</div>
