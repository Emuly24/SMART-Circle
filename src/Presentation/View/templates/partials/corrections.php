<?php
/**
 * "I think something is wrong here", under a lesson or notes: what was put right, the student's own messages, and the form.
 * @var string $place lesson | note
 * @var int $placeId
 * @var array{mine: list<array<string, mixed>>, fixed: list<array<string, mixed>>} $corrections
 * @var array{body: string, time: string, error: string}|null $unsent what could not be sent just now
 * @var bool $canSend
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Application\Community\CorrectionService;
use SmartCircle\Application\Lessons\LessonTimeline;

$unsent ??= null;
$action = ($place === 'note' ? '/notes/' : '/lessons/') . $placeId . '/corrections';
$day = static fn (?string $at): string => date('j M Y', (int) strtotime((string) $at));
$at = static fn (?int $ms): string => $ms === null ? '' : 'At ' . LessonTimeline::clock($ms) . '. ';
if (!$canSend && $corrections['fixed'] === []) {
    return;
}
?>
<section class="corrections card" id="corrections">
    <h2 class="h3">We make mistakes too</h2>
    <?php if ($corrections['fixed'] !== []): ?>
        <p class="muted">Put right, thanks to students who looked closely:</p>
        <ul class="corrections__fixed"><?php foreach ($corrections['fixed'] as $c): ?>
            <li><p><?= e($at($c['lesson_time_ms'] === null ? null : (int) $c['lesson_time_ms'])) ?><?= nl2br(e($c['reply'])) ?></p><p class="muted"><?= e($day($c['replied_at'])) ?></p></li>
        <?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if ($canSend): ?>
        <?php if ($corrections['mine'] !== []): ?>
            <ul class="corrections__mine"><?php foreach ($corrections['mine'] as $c): ?>
                <li><p class="muted">You wrote on <?= e($day($c['created_at'])) ?>:</p><p><?= nl2br(e($c['body'])) ?></p>
                    <?php if ($c['status'] === 'open'): ?><p><span class="chip chip--open">We are checking it</span></p>
                    <?php else: ?><p><span class="chip<?= $c['status'] === 'fixed' ? ' chip--lesson' : '' ?>"><?= $c['status'] === 'fixed' ? e(CorrectionService::DECISIONS['fixed']) : 'We looked again' ?></span></p>
                        <p><?= nl2br(e($c['reply'])) ?></p><?php endif; ?></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
        <details class="corrections__form"<?= $unsent !== null ? ' open' : '' ?>><summary>I think something is wrong here</summary>
            <p class="muted">Tell us, even if you are not sure. Only the tutors see what you write, and you always get an answer. If you are right, we put it right.</p>
            <form method="post" action="<?= e($action) ?>" class="form"><?= $csrf->field() ?>
                <label class="field"><span class="field__label">What looks wrong, and why do you think so?</span>
                    <textarea name="body" rows="3" maxlength="1000" required><?= e($unsent['body'] ?? '') ?></textarea>
                    <?php if ($unsent !== null): ?><span class="field__error" role="alert"><?= e($unsent['error']) ?></span><?php endif; ?></label>
                <?php if ($place === 'lesson'): ?><label class="field"><span class="field__label">At minute <span class="muted">(optional, e.g. 4:30)</span></span>
                    <input type="text" name="time" maxlength="6" inputmode="numeric" pattern="\d{1,3}:[0-5]\d" placeholder="4:30" value="<?= e($unsent['time'] ?? '') ?>"></label><?php endif; ?>
                <div class="form-actions"><button type="submit" class="btn btn--small">Send to the tutors</button></div>
            </form></details>
    <?php endif; ?>
</section>
