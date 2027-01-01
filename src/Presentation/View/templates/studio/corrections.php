<?php
/**
 * What students think is wrong in lessons and notes, answered here.
 * @var list<array<string, mixed>> $rows
 * @var bool $all
 * @var array<int, array{error: string, reply: string}> $failed
 * @var array<string, string> $names
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Application\Community\CorrectionService;
use SmartCircle\Application\Lessons\LessonTimeline;
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/asked">Students’ questions</a></p>
        <h1>Something may be wrong</h1>
        <p class="lead">What students think is wrong in a lesson or in notes. We make mistakes too: thank them for looking closely, whoever was right.</p>
        <p class="tabs-line"><a class="btn btn--small <?= $all ? 'btn--ghost' : '' ?>" href="/studio/corrections"<?= $all ? '' : ' aria-current="page"' ?>>Waiting for an answer</a>
            <a class="btn btn--small <?= $all ? '' : 'btn--ghost' ?>" href="/studio/corrections?all=1"<?= $all ? ' aria-current="page"' : '' ?>>All of them</a></p>
        <?php if ($rows === []): ?><div class="card"><p><?= $all ? 'Nobody has sent anything yet.' : 'Nothing is waiting. Every message has an answer.' ?></p></div><?php endif; ?>
        <?php foreach ($rows as $c): $id = (int) $c['id']; $f = $failed[$id] ?? null; $at = $c['lesson_time_ms'] === null ? '' : ' · at ' . LessonTimeline::clock((int) $c['lesson_time_ms']); ?>
            <article class="card question-card" id="correction-<?= e($id) ?>">
                <p class="comment__head"><strong><?= e($c['author']) ?></strong> <span class="muted"><?= e(date('j M, H:i', (int) strtotime((string) $c['created_at']))) ?></span>
                    <span class="badge badge--<?= e($c['subject']) ?>"><?= e($names[$c['subject']] ?? 'No subject') ?></span></p>
                <p class="muted"><?= $c['target_type'] === 'note' ? 'Notes' : 'Lesson' ?>: <a href="<?= e($c['edit_url']) ?>"><?= e($c['place_title'] . $at) ?></a></p>
                <p class="comment__body"><?= nl2br(e($c['body'])) ?></p>
                <?php if ($c['status'] !== 'open'): ?>
                    <p><span class="chip<?= $c['status'] === 'fixed' ? ' chip--lesson' : '' ?>"><?= $c['status'] === 'fixed' ? 'The student was right' : e(CorrectionService::DECISIONS['kept']) ?></span></p>
                    <p><?= nl2br(e($c['reply'])) ?></p>
                    <?php if ($f !== null): ?><p class="field__error" role="alert"><?= e($f['error']) ?></p><?php endif; ?>
                <?php else: ?>
                    <form method="post" action="/studio/corrections/<?= e($id) ?>" class="form"><?= $csrf->field() ?>
                        <label class="field"><span class="field__label">Your answer</span>
                            <textarea name="reply" rows="3" maxlength="1000" required><?= e($f['reply'] ?? '') ?></textarea>
                            <?php if ($f !== null): ?><span class="field__error" role="alert"><?= e($f['error']) ?></span><?php endif; ?>
                            <span class="field__hint">When the student is right, change the notes first. Then write here what is correct: everyone who opens the page sees it, without the student’s name. A recording stays as it is, so this line is the correction.</span></label>
                        <div class="form-actions"><button type="submit" name="decision" value="fixed" class="btn btn--small btn--green">The student is right</button>
                            <button type="submit" name="decision" value="kept" class="btn btn--small btn--ghost">It is correct as it is</button></div>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>
