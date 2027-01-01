<?php
/**
 * @var array<string, mixed> $question
 * @var list<array<string, mixed>> $answers
 * @var string $voice words | guides | ''
 * @var bool $staff
 * @var list<array<string, mixed>> $guides
 * @var array<string, string> $topics
 * @var string $role
 * @var int $meId
 * @var string $error
 * @var string $draft
 */
$btn = static function (int $id, string $action, string $label) use ($csrf): string {
    return '<form method="post" action="/alumni/answers/' . e($id) . '/review" class="inline-form">' . $csrf->field() . '<input type="hidden" name="action" value="' . e($action) . '"><button type="submit" class="btn btn--small btn--ghost">' . e($label) . '</button></form>';
};
?>
<section class="section section--tight"><div class="container narrow-wide">
    <p class="crumbs"><a href="/alumni/questions">Questions</a></p>
    <p class="eyebrow"><?= e($topics[$question['topic']] ?? '') ?></p>
    <h1 class="h2 prewrap"><?= e($question['question']) ?></h1>
    <p class="muted"><?= e($question['who']) ?> · <?= e(date('j F Y', (int) strtotime((string) $question['created_at']))) ?><?= $question['status'] === 'hidden' ? ' · hidden' : '' ?></p>
    <?php if ($staff): $hid = $question['status'] === 'hidden'; ?><form method="post" action="/alumni/questions/<?= e($question['id']) ?>/show" class="inline-form"><?= $csrf->field() ?><input type="hidden" name="show" value="<?= $hid ? '1' : '0' ?>"><button type="submit" class="btn btn--small btn--ghost"><?= $hid ? 'Show it again' : 'Hide this question' ?></button></form><?php endif; ?>
    <h2 class="h3" id="answers">Answers</h2>
    <?php if ($answers === []): ?><p class="muted">No answer yet. Those who can help have been told.</p><?php endif; ?>
    <?php foreach ($answers as $a): $mine = (int) $a['user_id'] === $meId; ?>
        <article class="card section-card">
            <p><strong><?= e($a['full_name'] ?? 'Former member') ?></strong>
                <?php if ($a['role'] === 'alumni' && $a['stage'] === 'settled'): ?><span class="chip chip--recorded">Alumnus</span> <span class="muted">settled in since <?= e(date('F Y', (int) strtotime((string) $a['settled_in_at']))) ?></span><?php elseif ($a['role'] === 'partner'): ?><span class="muted">partner teacher</span><?php elseif (in_array($a['role'], ['tutor', 'team'], true)): ?><span class="muted">SMART Circle</span><?php endif; ?></p>
            <?php if ($a['body'] !== null): ?><p class="prewrap"><?= e($a['body']) ?></p><?php endif; ?>
            <?php if ($a['guide_id'] !== null && $a['guide_status'] === 'published'): ?><p>Read this checked guide: <a href="/alumni/guides/<?= e($a['guide_id']) ?>"><?= e($a['guide_title']) ?></a></p><?php endif; ?>
            <p class="muted"><?= (bool) $a['pinned'] ? 'Pinned · ' : '' ?><?= $a['verified_by'] !== null ? 'Checked by ' . e($a['verifier'] ?? 'the tutor') : ($a['body'] !== null ? 'Their own experience; not checked yet' : '') ?><?= $a['status'] === 'hidden' ? ' · hidden' : '' ?></p>
            <?php if (($staff || ($role === 'partner' && !$mine))): ?><div class="contact-buttons">
                <?php if ($a['verified_by'] === null): ?><?= $btn((int) $a['id'], 'check', 'It is right') ?><?php endif; ?>
                <?= $btn((int) $a['id'], (bool) $a['pinned'] ? 'unpin' : 'pin', (bool) $a['pinned'] ? 'Unpin' : 'Pin') ?>
                <?php if ($staff): ?><?= $btn((int) $a['id'], $a['status'] === 'hidden' ? 'show' : 'hide', $a['status'] === 'hidden' ? 'Show' : 'Hide') ?><?php endif; ?></div><?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php if ($voice !== '' && $question['status'] !== 'hidden'): ?>
        <form method="post" action="/alumni/questions/<?= e($question['id']) ?>/answer" class="form card section-card"><?= $csrf->field() ?>
            <h2 class="h3"><?= $voice === 'words' ? 'Your answer' : 'Point to a guide' ?></h2>
            <?php if ($error !== ''): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <?php if ($voice === 'words'): ?><label class="field"><span class="field__label">In your own words</span><textarea name="body" rows="5" maxlength="3000"><?= e($draft) ?></textarea><span class="field__hint">Say what you did yourself, and what you are not sure of. No phone numbers.</span></label>
            <?php else: ?><p class="muted">Your own advice comes when you have settled in. Until then you can help by pointing to a guide that was checked.</p><?php endif; ?>
            <?php if ($guides !== []): ?><label class="field"><span class="field__label">Checked guide<?= $voice === 'words' ? ' <span class="muted">(optional)</span>' : '' ?></span><select name="guide_id"<?= $voice === 'guides' ? ' required' : '' ?>><option value="">Choose…</option><?php foreach ($guides as $g): ?><option value="<?= e($g['id']) ?>"><?= e($g['title']) ?></option><?php endforeach; ?></select></label>
            <?php elseif ($voice === 'guides'): ?><p class="muted">No guide is pinned yet.</p><?php endif; ?>
            <?php if ($voice === 'words' || $guides !== []): ?><div class="form-actions"><button type="submit" class="btn btn--small">Send</button></div><?php endif; ?></form>
    <?php endif; ?>
</div></section>
