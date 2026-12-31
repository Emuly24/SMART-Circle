<?php
/**
 * A picture in notes, slides or a handout: always the brand's frame, on a light background in every theme.
 * @var array<string, mixed> $b the block: body is the caption, alt says what it shows
 * @var string $src
 * @var string|null $id
 * @var bool|null $eager load it at once (printing)
 */
$caption = trim((string) ($b['body'] ?? ''));
$alt = trim((string) ($b['alt'] ?? '')) ?: ($caption !== '' ? $caption : 'Picture without a description');
?>
<figure class="note-figure note-figure--<?= e($b['align'] ?? 'center') ?>"<?= !empty($id) ? ' id="' . e($id) . '"' : '' ?>>
    <span class="note-figure__frame" data-theme-fixed><img src="<?= e($src) ?>" alt="<?= e($alt) ?>"<?= !empty($eager) ? '' : ' loading="lazy"' ?>></span>
    <?php if ($caption !== ''): ?><figcaption><?= \SmartCircle\Presentation\View\NoteMarkup::inline($caption) ?></figcaption><?php endif; ?>
</figure>
