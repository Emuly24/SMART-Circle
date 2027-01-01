<?php
/**
 * The slides of some notes, and the words behind each one. Saving a slide saves the notes.
 * @var array<string, mixed> $note
 * @var list<array<string, mixed>> $slides
 * @var array<int, string> $bodies the text of each part, by its id
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Application\Notes\NoteSections;
use SmartCircle\Application\Notes\NoteService;
use SmartCircle\Application\Notes\NoteSlides;

$base = '/studio/notes/' . (int) $note['id'];
?>
<section class="section section--tight">
    <div class="container narrow-wide reader--slides">
        <p class="crumbs"><a href="/studio/notes">Notes &amp; slides</a> · <a href="<?= e($base) ?>"><?= e($note['title']) ?></a></p>
        <h1><?= e($note['title']) ?></h1>
        <?php if ($slides === []): ?>
            <div class="card"><p>There is no text yet. <a href="<?= e($base) ?>">Write the notes first</a>, and the slides make themselves.</p></div>
        <?php else: ?>
            <?= $view->partial('deck', ['slides' => $slides, 'src' => $base . '/images/', 'base' => $base]) ?>
            <h2>Change the words</h2>
            <p>These are the notes themselves, so students see your change in both. To start a new slide, put a line with <code>---</code> where it should begin, or give it a heading (<code>##</code>).</p>
            <ol class="slide-edits">
                <?php foreach ($slides as $i => $s): $no = $i + 1; ?>
                    <li class="card" id="edit-<?= e($no) ?>">
                        <?php if ($s['kind'] === 'text'): ?>
                            <details><summary><strong><?= e($no) ?>. <?= e(NoteSections::plain((string) $s['title'])) ?></strong><?= $s['more'] ? ' <span class="muted">goes on</span>' : '' ?></summary>
                                <form method="post" action="<?= e($base) ?>/slides" class="form"><?= $csrf->field() ?>
                                    <input type="hidden" name="slide" value="<?= e($no) ?>"><input type="hidden" name="block" value="<?= e($s['block']) ?>">
                                    <input type="hidden" name="from" value="<?= e($s['from']) ?>"><input type="hidden" name="to" value="<?= e($s['to']) ?>">
                                    <input type="hidden" name="seen" value="<?= e(NoteService::textVersion($bodies[$s['block']] ?? '')) ?>">
                                    <?= $view->partial('insert_bar') ?>
                                    <textarea name="body" rows="9" class="note-editor" aria-label="Words of slide <?= e($no) ?>"><?= e(NoteSlides::source($bodies[$s['block']] ?? '', $s)) ?></textarea>
                                    <?php if (($slides[$i + 1]['from'] ?? null) !== null && $slides[$i + 1]['block'] === $s['block'] && $slides[$i + 1]['from'] < $s['to']): ?><p class="note">This part is long, so it goes on over the next slide.</p><?php endif; ?>
                                    <div class="form-actions"><button type="submit" class="btn btn--small">Save</button> <a class="btn btn--small btn--ghost" href="#slide-<?= e($no) ?>">See this slide</a></div>
                                </form>
                            </details>
                        <?php else: ?>
                            <p><strong><?= e($no) ?>. <?= $s['kind'] === 'image' ? 'Picture' : e($s['title']) ?></strong> · <a href="<?= e($base) ?>#block-<?= e($s['block']) ?>">Change it in the notes</a></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
</section>
<script src="<?= e($asset('js/notes-insert.js')) ?>" defer></script>
