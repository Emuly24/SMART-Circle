<?php
/**
 * One syllabus topic: suggest a change, suggest archiving it, or ask for a lesson.
 * @var array<string, mixed> $t
 * @var array<string, string> $names
 * @var string|null $pending edit | archive
 * @var array<string, mixed>|null $request the request for a lesson on it
 * @var list<array<string, mixed>> $lessons
 * @var list<array<string, mixed>> $versions
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
$v = $old + $t;
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/partner/topics?form=<?= e($t['form']) ?>&amp;subject=<?= e($t['subject']) ?>">Form <?= e($t['form']) ?> <?= e($names[$t['subject']]) ?> topics</a></p>
        <h1><?= e($t['title']) ?></h1>
        <?php if ($t['description']): ?><p class="lead"><?= nl2br(e($t['description'])) ?></p><?php endif; ?>

        <div class="card section-card" id="lesson">
            <h2 class="h3">Lessons on this topic</h2>
            <?php if ($lessons === []): ?><p class="muted">No lesson yet.</p><?php else: ?><ul><?php foreach ($lessons as $l): ?><li><?= e($l['title']) ?></li><?php endforeach; ?></ul><?php endif; ?>
            <?php if ($request !== null && $request['joined']): ?><p>✓ You have asked for a lesson. <?= (int) $request['voice_count'] > 1 ? e((int) $request['voice_count'] - 1) . ' more asked too.' : '' ?></p>
            <?php else: ?>
                <form method="post" action="/partner/topics/<?= e($t['id']) ?>/request" class="form"><?= $csrf->field() ?>
                    <label class="field"><span class="field__label">Ask for a lesson: what should it help your class with?</span><textarea name="details" rows="2" maxlength="1000" required><?= e($old['details'] ?? '') ?></textarea><?= $err('details') ?></label>
                    <div class="form-actions"><button type="submit" class="btn btn--small">Ask for a lesson</button></div></form>
            <?php endif; ?>
        </div>

        <?php if ($pending !== null): ?>
            <div class="alert alert--info">Your school has suggested <?= $pending === 'archive' ? 'archiving this topic' : 'a change' ?>. The tutor will answer soon.</div>
        <?php else: ?>
            <form method="post" action="/partner/topics/<?= e($t['id']) ?>" class="form card"><?= $csrf->field() ?>
                <h2 class="h3">Suggest a change</h2>
                <div class="field-row">
                    <label class="field"><span class="field__label">Title</span><input type="text" name="title" maxlength="200" required value="<?= e($v['title']) ?>"><?= $err('title') ?></label>
                    <label class="field field--short"><span class="field__label">Order <span class="muted">(smaller comes first)</span></span><input type="number" name="sort_order" value="<?= e($v['sort_order']) ?>"></label>
                </div>
                <?= $view->partial('topic_details', ['t' => $v, 'err' => $err]) ?>
                <label class="field"><span class="field__label">Why <span class="muted">(optional)</span></span><input type="text" name="note" maxlength="1000" value="<?= isset($errors['archive']) ? '' : e($old['note'] ?? '') ?>"></label>
                <div class="form-actions"><button type="submit" name="kind" value="edit" class="btn btn--small">Suggest this change</button></div>
            </form>
            <details class="card section-card" <?= isset($errors['archive']) ? 'open' : '' ?>><summary><strong>This topic should go</strong></summary>
                <form method="post" action="/partner/topics/<?= e($t['id']) ?>" class="form"><?= $csrf->field() ?>
                    <p class="muted">An archived topic is hidden from students. Lessons, notes and work on it are kept.</p>
                    <label class="field"><span class="field__label">Why should it go?</span><input type="text" name="note" maxlength="1000" required><?= $err('archive') ?></label>
                    <button type="submit" name="kind" value="archive" class="btn btn--small btn--ghost">Suggest archiving it</button></form></details>
        <?php endif; ?>
        <?php if ($versions !== []): ?><details class="card section-card"><summary><strong>What changed, and who changed it</strong></summary><?= $view->partial('topic_versions', ['versions' => $versions]) ?></details><?php endif; ?>
    </div>
</section>
