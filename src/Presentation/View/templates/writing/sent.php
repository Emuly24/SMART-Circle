<?php
/**
 * @var array<string, mixed> $p
 * @var bool $mayAsk
 * @var string $error
 * @var string $reason
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Application\Writing\WritingService;

$marked = $p['marked_at'] !== null;
?>
<section class="section section--tight">
    <div class="container reader">
        <p class="crumbs"><a href="/english">English</a> · <a href="/english/writing">Writing studio</a></p>
        <h1><?= e($p['title'] !== '' ? $p['title'] : $p['guide']['name']) ?></h1>
        <p class="lead"><?= e($p['guide']['name']) ?>, <?= e($p['words']) ?> words, sent on <?= e(date('j F', (int) strtotime((string) $p['submitted_at']))) ?></p>
        <?php if ($p['prompt'] !== ''): ?><p><strong>The task:</strong> <?= e($p['prompt']) ?></p><?php endif; ?>
        <?php if (!$marked): ?>
            <div class="alert alert--info">Your teacher will read it and write back. You get a notification.</div>
        <?php else: ?>
            <div class="card">
                <h2 class="h3">What your teacher says</h2>
                <?= $view->partial('writing_answer', ['p' => $p]) ?>
            </div>
        <?php endif; ?>
        <?= $view->partial('writing_piece', ['p' => $p]) ?>
        <?php if ($marked): ?><p><a class="btn btn--green" href="/english/writing/<?= e($p['kind']) ?>/write#draft=<?= e($p['draft_uid']) ?>">Make it better, and send it again</a></p><?php endif; ?>

        <?php foreach ($p['rechecks'] as $r): ?>
            <div class="recheck recheck--<?= e($r['status']) ?>">
                <p><strong>You asked for another look</strong> <span class="muted">· <?= e(date('j M', (int) strtotime((string) $r['created_at']))) ?></span><br><?= nl2br(e($r['reason'])) ?></p>
                <?php if ($r['status'] === 'open'): ?><p class="muted">Waiting for the reply.</p>
                <?php else: ?><p><strong><?= $r['status'] === 'changed' ? 'Changed: ' . e(implode(', ', array_map(static fn (string $k): string => WritingService::CRITERIA[$k][0], array_keys(array_diff_assoc($r['new_marks'], $r['old_marks']))))) : 'It stays the same' ?></strong><br><?= nl2br(e($r['reply'])) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($mayAsk): ?>
            <details class="recheck-ask" id="recheck" <?= $error !== '' ? 'open' : '' ?>>
                <summary>I think my piece deserves another look</summary>
                <form method="post" action="/english/writing/sent/<?= e($p['id']) ?>/recheck" class="form">
                    <?= $csrf->field() ?>
                    <label class="field"><span class="field__label">What should your teacher look at again, and why?</span>
                        <textarea name="reason" rows="3" maxlength="2000" required><?= e($reason) ?></textarea><?= $error !== '' ? '<span class="field__error">' . e($error) . '</span>' : '' ?></label>
                    <div class="form-actions"><button type="submit" class="btn btn--small">Ask for a re-check</button></div>
                </form>
            </details>
            <p class="note">You can ask within 7 days of getting your answer.</p>
        <?php endif; ?>
    </div>
</section>
