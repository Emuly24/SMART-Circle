<?php
/**
 * @var int $form
 * @var string $subject
 * @var array<string, string> $names
 * @var list<array<string, mixed>> $topics
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$drafts = count(array_filter($topics, static fn (array $t): bool => $t['draft']));
?>
<section class="section section--tight">
    <div class="container">
        <div class="title-row"><h1>Practice library</h1><div class="title-row__actions"><a class="btn btn--small btn--ghost" href="/playground?subject=<?= e($subject) ?>">See it as students do</a></div></div>
        <p class="lead">Questions with hints and worked samples, words, and practicals for each topic. Students practise a topic only when their school has taught it.</p>
        <form method="get" action="/studio/playground" class="filters">
            <label>Form <select name="form"><?php for ($f = 1; $f <= 4; $f++): ?><option value="<?= $f ?>" <?= $form === $f ? 'selected' : '' ?>>Form <?= $f ?></option><?php endfor; ?></select></label>
            <label>Subject <select name="subject"><?php foreach ($names as $k => $n): ?><option value="<?= e($k) ?>" <?= $subject === $k ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></label>
            <button type="submit" class="btn btn--small">Show</button>
        </form>
        <?php if ($drafts > 0): ?><div class="alert alert--info"><?= $drafts === 1 ? 'One topic has' : e($drafts) . ' topics have' ?> a draft written for you. Open each one, read it, and change what your students need. Students see nothing until you publish.</div><?php endif; ?>
        <form method="post" action="/studio/playground/drafts"><?= $csrf->field() ?>
            <input type="hidden" name="form" value="<?= e($form) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>">
            <ul class="practice-list">
                <?php foreach ($topics as $t): $c = $t['counts']; $live = (int) $t['is_live'] === 1; ?>
                    <li class="practice-row<?= $t['parent_id'] !== null ? ' practice-row--sub' : '' ?>">
                        <?php if ($t['draft']): ?><input type="checkbox" name="topics[]" value="<?= e($t['id']) ?>" aria-label="Publish the draft of <?= e($t['title']) ?>"><?php endif; ?>
                        <a class="practice-row__title" href="/studio/playground/<?= e($t['id']) ?>"><?= e($t['title']) ?></a>
                        <?php if ($live): ?>
                            <span class="chip chip--lesson">Published</span><?php if ((int) $t['is_public'] === 1): ?> <span class="chip chip--planned">Public</span><?php endif; ?><?php if ((int) $t['has_changes'] === 1): ?> <span class="chip">Changes not published</span><?php endif; ?>
                            <span class="practice-row__what"><?= e($c['questions']) ?> questions · <?= e($c['words']) ?> words<?= $c['practicals'] !== [] ? ' · ' . count($c['practicals']) . ' practical' : '' ?></span>
                        <?php elseif ((int) $t['has_page'] === 1): ?><span class="chip">Your draft</span>
                        <?php elseif ($t['draft']): ?><span class="chip chip--planned">Draft written for you</span>
                        <?php else: ?><span class="muted">Nothing yet</span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($drafts > 0): ?><p><button type="submit" class="btn btn--green">Publish the ticked drafts</button> <span class="muted">Tick those you have read.</span></p><?php endif; ?>
        </form>
        <?php if ($topics === []): ?><p class="muted">There are no topics for this form and subject.</p><?php endif; ?>
    </div>
</section>
