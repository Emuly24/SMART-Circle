<?php
/**
 * A library handout: the note's text and pictures (never its exercises), in the brand style.
 * The same notes to print are templates/booklet/booklet.php.
 * @var array<string, mixed> $note
 * @var array<string, string> $names
 * @var bool $pdfOn
 * @var array<string, mixed>|null $approval
 */
use SmartCircle\Presentation\View\NoteMarkup;

$id = (int) $note['id'];
$texts = array_column(array_filter($note['blocks'], static fn (array $b): bool => $b['type'] === 'text'), 'body', 'id');
$contents = NoteMarkup::contents(array_combine(array_map(static fn (int $i): string => 's' . $i, array_keys($texts)), array_map('strval', $texts)));
$subject = $names[$note['subject']] ?? '';
?>
<section class="section section--tight">
    <div class="container reader<?= count($contents) > 1 ? ' reader--toc' : '' ?>">
        <p class="crumbs"><a href="/library">Free library</a></p>
        <p><span class="badge badge--<?= e($note['subject']) ?>"><?= e($subject) ?></span> <span class="muted">Form <?= e($note['form']) ?> · <?= e($note['topic_title']) ?></span></p>
        <h1><?= e($note['title']) ?></h1>
        <p><?php if ($pdfOn): ?><a class="btn btn--small" href="/library/notes/<?= e($id) ?>/booklet.pdf">Download PDF booklet</a> <?php endif; ?><a class="btn btn--small btn--ghost" href="/library/notes/<?= e($id) ?>/print">Print</a> <a class="btn btn--small btn--ghost" href="/library/notes/<?= e($id) ?>/slides">Show as slides</a></p>
        <?php if (($note['summary'] ?? '') !== ''): ?><p class="lead"><?= e($note['summary']) ?></p><?php endif; ?>
        <?php if (count($contents) > 1): ?><?= $view->partial('note_contents', ['contents' => $contents]) ?><?php endif; ?>
        <?php foreach ($note['blocks'] as $b): $bid = (int) $b['id']; ?>
            <?php if ($b['type'] === 'text'): ?>
                <div class="note-prose"><?= NoteMarkup::render((string) $b['body'], 's' . $bid) ?></div>
            <?php else: ?>
                <?= $view->partial('note_figure', ['b' => $b, 'src' => '/library/notes/' . $id . '/images/' . $bid]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
        <?= $view->partial('note_tables', ['texts' => $texts]) ?>
        <?= $view->partial('review_badge', ['approval' => $approval]) ?>
        <?= $view->partial('share_buttons', ['shareUrl' => $shareLink('/library/notes/' . $id, (string) $note['title']), 'shareText' => 'Free handout: ' . $note['title'] . ' (Form ' . $note['form'] . ' ' . $subject . ') from SMART Circle', 'label' => 'Share this handout']) ?>
        <?= $view->partial('library_invite') ?>
    </div>
</section>
<script src="<?= e($asset('js/note-contents.js')) ?>" defer></script>
