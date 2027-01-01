<?php
/**
 * @var list<array<string, mixed>> $questions
 * @var array<string, string> $topics
 * @var bool $canAsk
 * @var string $role
 * @var string $error
 * @var array<string, string> $old
 */
?>
<section class="section section--tight"><div class="container narrow-wide">
    <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
    <h1>Questions about what comes next</h1>
    <p class="lead"><?= $role === 'student' ? 'Ask those who went before you about applications, loans, courses and life after Form 4.' : 'Applications, loans, courses and life after Form 4.' ?></p>
    <p><a href="/alumni/guides">Read the guides first</a>: your answer may be there already.</p>
    <?php if ($canAsk): ?>
        <form method="post" action="/alumni/questions" class="form card"><?= $csrf->field() ?>
            <?php if ($error !== ''): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <label class="field"><span class="field__label">About</span><select name="topic" required><option value="">Choose…</option><?php foreach ($topics as $k => $l): ?><option value="<?= e($k) ?>" <?= ($old['topic'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
            <label class="field"><span class="field__label">Your question</span><textarea name="question" rows="3" maxlength="1000" required><?= e($old['question'] ?? '') ?></textarea>
                <span class="field__hint"><?= $role === 'student' ? 'Others see only “A Form 3 student” or “A Form 4 student”. The tutor sees your name. Leave out phone numbers and private things.' : 'Leave out phone numbers and private things. For something personal, message the tutor.' ?></span></label>
            <div class="form-actions"><button type="submit" class="btn btn--small">Ask</button></div></form>
    <?php endif; ?>
    <?php if ($questions === []): ?><div class="card section-card"><p class="muted">Nobody has asked yet. Every question is welcome here, also “Where do I begin?”</p></div><?php else: ?>
        <ul class="inbox section-card"><?php foreach ($questions as $q): ?>
            <li class="inbox-row"><a href="/alumni/questions/<?= e($q['id']) ?>"><span class="inbox-row__top"><span class="inbox-row__subject"><?= e(mb_strimwidth((string) $q['question'], 0, 110, '…')) ?></span><span class="muted inbox-row__when"><?= e(date('j M', (int) strtotime((string) $q['created_at']))) ?></span></span>
                <span class="inbox-row__who muted"><?= e($topics[$q['topic']] ?? '') ?> · <?= e($q['who']) ?> · <?= (int) $q['answers'] === 0 ? 'no answer yet' : e($q['answers']) . ' answer' . ((int) $q['answers'] === 1 ? '' : 's') ?><?= $q['status'] === 'hidden' ? ' · hidden' : '' ?></span></a></li>
        <?php endforeach; ?></ul><?php endif; ?>
</div></section>
