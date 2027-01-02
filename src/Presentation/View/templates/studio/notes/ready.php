<?php
/**
 * @var list<array<string, mixed>> $sets
 * @var array<string, string> $names
 * @var bool $mayAdd
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$waiting = count(array_filter($sets, static fn (array $s): bool => $s['note_id'] === null));
$newer = count(array_filter($sets, static fn (array $s): bool => $s['newer']));
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><a href="/studio/notes">Notes &amp; slides</a></p>
        <h1>Ready-made notes</h1>
        <p class="lead">Written for the learner who finds it hard: one small step at a time, from the beginning, with many pictures. Everyone can read them in the free library. Admitted students also get an exercise after each section and one at the end.</p>
        <?php if ($mayAdd && $newer > 0): ?>
            <form method="post" action="/studio/notes/ready/renew" class="card js-confirm" data-confirm="Put the new versions in place? The old text is kept as a draft.">
                <?= $csrf->field() ?>
                <p><strong><?= $newer === 1 ? 'One set has' : e($newer) . ' sets have' ?> a new version.</strong> The page and its links stay the same. Your old text, with your own changes and what students answered, is kept as a draft.</p>
                <button type="submit" class="btn btn--green">Change <?= $newer === 1 ? 'it' : 'all ' . e($newer) ?> to the new version</button>
            </form>
        <?php endif; ?>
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
                    <a class="lesson-card" href="<?= $s['note_id'] !== null && !$s['newer'] ? '/studio/notes/' . e($s['note_id']) : '/studio/notes/ready/' . e($s['key']) ?>">
                        <span class="lesson-card__meta"><span class="badge badge--<?= e($s['subject']) ?>"><?= e($names[$s['subject']]) ?></span></span>
                        <span class="lesson-card__title"><?= e($s['title']) ?></span>
                        <span class="lesson-card__info"><?= e($s['sections']) ?> sections, <?= e($s['pictures']) ?> picture<?= $s['pictures'] === 1 ? '' : 's' ?>, <?= e($s['questions']) ?> questions<?= $s['practicals'] > 0 ? ', ' . e($s['practicals']) . ' practical' . ($s['practicals'] === 1 ? '' : 's') : '' ?></span>
                        <?php if ($s['work'] !== []): ?><span class="lesson-card__info">For marks: <?= e(mb_strtolower(implode(', ', $s['work']))) ?></span><?php endif; ?>
                        <span class="chip <?= $s['note_id'] !== null ? 'chip--lesson' : '' ?>"><?= $s['newer'] ? 'New version' : ($s['note_id'] !== null ? 'Added' : ($s['topic_id'] === null ? 'Needs the topic “' . e($s['topic']) . '”' : 'Read it')) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endfor; ?>
    </div>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
