<?php
/**
 * Table of contents: beside the notes on a wide screen (it stays in view), a list that opens on a phone.
 * @var list<array{level: int, html: string, id: string}> $contents from NoteMarkup::contents()
 */
?>
<nav class="note-toc" aria-label="In these notes">
    <details class="note-toc__box" data-note-toc>
        <summary>In these notes <span class="muted">(<?= e(count($contents)) ?>)</span></summary>
        <ol>
            <?php foreach ($contents as $c): ?><li class="note-toc__item note-toc__item--<?= e($c['level']) ?>"><a href="#<?= e($c['id']) ?>"><?= $c['html'] ?></a></li><?php endforeach; ?>
        </ol>
    </details>
</nav>
