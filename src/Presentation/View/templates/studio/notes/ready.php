<?php
/**
 * @var list<array<string, mixed>> $sets
 * @var array<string, string> $names
 * @var bool $mayAdd
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$waiting = count(array_filter($sets, static fn (array $s): bool => $s['note_id'] === null));
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><a href="/studio/notes">Notes &amp; slides</a></p>
        <h1>Ready-made notes</h1>
        <p class="lead">Short sections in plain words, with pictures. Everyone can read them in the free library. Admitted students also get an exercise after each section and one at the end.</p>
        <?php if ($mayAdd && $waiting > 0): ?>
            <form method="post" action="/studio/notes/ready" class="card js-confirm" data-confirm="Add these notes and open them to everyone?">
                <?= $csrf->field() ?>
                <p>Open a set to read it first, with its exercises and answers. After adding, they are your own notes: change, unpublish or delete them under Notes &amp; slides.</p>
                <button type="submit" class="btn btn--green"><?= $waiting === 1 ? 'Add the last one' : 'Add all ' . e($waiting) ?> and open to everyone</button>
            </form>
        <?php elseif ($waiting === 0 && $sets !== []): ?>
            <div class="card"><p>✓ All of them are added. <a href="/library">See the free library</a></p></div>
        <?php endif; ?>
        <?php for ($form = 1; $form <= 4; $form++): $here = array_filter($sets, static fn (array $s): bool => $s['form'] === $form); if ($here === []) { continue; } ?>
            <h2>Form <?= $form ?></h2>
            <div class="lesson-grid">
                <?php foreach ($here as $s): ?>
                    <a class="lesson-card" href="<?= $s['note_id'] !== null ? '/studio/notes/' . e($s['note_id']) : '/studio/notes/ready/' . e($s['key']) ?>">
                        <span class="lesson-card__meta"><span class="badge badge--<?= e($s['subject']) ?>"><?= e($names[$s['subject']]) ?></span></span>
                        <span class="lesson-card__title"><?= e($s['title']) ?></span>
                        <span class="lesson-card__info"><?= e($s['sections']) ?> sections, <?= e($s['pictures']) ?> picture<?= $s['pictures'] === 1 ? '' : 's' ?>, <?= e($s['questions']) ?> questions</span>
                        <span class="chip <?= $s['note_id'] !== null ? 'chip--lesson' : '' ?>"><?= $s['note_id'] !== null ? 'Added' : ($s['topic_id'] === null ? 'Needs the topic “' . e($s['topic']) . '”' : 'Read it') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endfor; ?>
    </div>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
