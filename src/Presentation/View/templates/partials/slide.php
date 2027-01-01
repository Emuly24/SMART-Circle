<?php
/**
 * One slide (Application\Notes\NoteSlides): the title and what is on it. The same HTML is used by the slide pages and by the lesson board.
 * @var array<string, mixed> $s
 * @var string $src where its pictures are, ending in a slash
 */
use SmartCircle\Presentation\View\NoteMarkup;
?>
<h2><?= NoteMarkup::inline((string) $s['title']) ?></h2>
<?= NoteMarkup::blocks($s['blocks']) ?>
<?php if ($s['picture'] !== null): ?><?= $view->partial('note_figure', ['b' => $s['picture'], 'src' => $src . $s['picture']['id'], 'eager' => true]) ?><?php endif; ?>
