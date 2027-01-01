<?php
/**
 * Standard tables that the notes link to, shown at the end so that they also work offline.
 * @var list<string> $texts the sections the reader can see
 */
use SmartCircle\Presentation\View\NoteMarkup;

$keys = \SmartCircle\Support\NoteLink::tables($texts);
?>
<?php if ($keys !== []): ?>
    <section class="note-prose note-linked-tables" aria-label="Tables used in these notes">
        <h2>Tables used in these notes</h2>
        <?php foreach ($keys as $key): ?><div id="table-<?= e($key) ?>" tabindex="-1"><?= NoteMarkup::standardTable($key) ?></div><?php endforeach; ?>
    </section>
<?php endif; ?>
