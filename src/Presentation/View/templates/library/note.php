<?php
/**
 * A library handout: the note's text and pictures (never its exercises), in the brand style.
 * Shown in the site (any theme) or, with $print, as a light A4 page for printing or saving as PDF.
 * @var array<string, mixed> $note
 * @var array<string, string> $names
 * @var bool $print
 * @var string $applyAt
 * @var array<string, mixed>|null $approval
 */
use SmartCircle\Presentation\View\NoteMarkup;

$id = (int) $note['id'];
$texts = array_column(array_filter($note['blocks'], static fn (array $b): bool => $b['type'] === 'text'), 'body', 'id');
$contents = $print ? [] : NoteMarkup::contents(array_combine(array_map(static fn (int $i): string => 's' . $i, array_keys($texts)), array_map('strval', $texts)));
$subject = $names[$note['subject']] ?? '';
?>
<?php if ($print): ?>
<article class="letter handout">
    <header class="letter__head">
        <img class="letter__logo" src="<?= e($asset('brand/logo-horizontal.svg')) ?>" alt="SMART Circle">
        <div class="letter__meta"><p><strong><?= e($subject) ?></strong> · Form <?= e($note['form']) ?></p><p><?= e($note['topic_title']) ?></p></div>
    </header>
    <h1 class="handout__title"><?= e($note['title']) ?></h1>
<?php else: ?>
<section class="section section--tight">
    <div class="container reader<?= count($contents) > 1 ? ' reader--toc' : '' ?>">
        <p class="crumbs"><a href="/library">Free library</a></p>
        <p><span class="badge badge--<?= e($note['subject']) ?>"><?= e($subject) ?></span> <span class="muted">Form <?= e($note['form']) ?> · <?= e($note['topic_title']) ?></span></p>
        <h1><?= e($note['title']) ?></h1>
        <p><a class="btn btn--small btn--ghost" href="/library/notes/<?= e($id) ?>/print">Print or save as PDF</a> <a class="btn btn--small btn--ghost" href="/library/notes/<?= e($id) ?>/slides">Show as slides</a></p>
<?php endif; ?>
        <?php if (($note['summary'] ?? '') !== ''): ?><p class="lead handout__summary"><?= e($note['summary']) ?></p><?php endif; ?>
        <?php if (count($contents) > 1): ?><?= $view->partial('note_contents', ['contents' => $contents]) ?><?php endif; ?>
        <?php foreach ($note['blocks'] as $b): $bid = (int) $b['id']; ?>
            <?php if ($b['type'] === 'text'): ?>
                <div class="note-prose"><?= NoteMarkup::render((string) $b['body'], 's' . $bid) ?></div>
            <?php else: ?>
                <?= $view->partial('note_figure', ['b' => $b, 'src' => '/library/notes/' . $id . '/images/' . $bid, 'eager' => $print]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
        <?= $view->partial('note_tables', ['texts' => $texts]) ?>
        <?= $view->partial('review_badge', ['approval' => $approval]) ?>
<?php if ($print): ?>
    <footer class="letter__foot handout__foot">
        <p>SMART Circle · free lessons for Form 1 to 4 students in Malawi · Exercises for this topic are for admitted students. Apply free<?= $applyAt !== '' ? ' at ' . e($applyAt) : ' on our website' ?>.</p>
    </footer>
</article>
<?php else: ?>
        <?= $view->partial('share_buttons', ['shareUrl' => $shareLink('/library/notes/' . $id, (string) $note['title']), 'shareText' => 'Free handout: ' . $note['title'] . ' (Form ' . $note['form'] . ' ' . $subject . ') from SMART Circle', 'label' => 'Share this handout']) ?>
        <?= $view->partial('library_invite') ?>
    </div>
</section>
<script src="<?= e($asset('js/note-contents.js')) ?>" defer></script>
<?php endif; ?>
