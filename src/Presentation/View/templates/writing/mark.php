<?php
/**
 * @var array<string, mixed> $p
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Application\Assessments\Feedback;
use SmartCircle\Application\Writing\WritingService;
use SmartCircle\Presentation\View\Icons;
use SmartCircle\Presentation\View\PieceText;

$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
$open = WritingService::isOpen($p['rechecks']);
$choose = static function (array $now) use ($err): string {
    $h = '';
    foreach (WritingService::CRITERIA as $k => [$label, $ask]) {
        $h .= '<fieldset class="field writing-judge"><legend class="field__label">' . e($label) . ' <span class="muted">' . e($ask) . '</span></legend><div class="choice-row">';
        foreach (Feedback::STATUSES as $s => [, $name]) {
            $h .= '<label class="choice"><input type="radio" name="marks[' . e($k) . ']" value="' . e($s) . '"' . (($now[$k] ?? '') === $s ? ' checked' : '') . '> ' . Icons::feedback($s) . ' ' . e($name) . '</label>';
        }
        $h .= '</div>' . $err($k) . '</fieldset>';
    }

    return $h;
};
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/marking">Marking</a></p>
        <h1><?= e($p['full_name']) ?></h1>
        <p class="lead"><?= e($p['guide']['name']) ?><?= $p['title'] !== '' ? ': ' . e($p['title']) : '' ?> <span class="muted">· <?= e($p['words']) ?> words · sent <?= e(date('j M, H:i', (int) strtotime((string) $p['submitted_at']))) ?></span></p>
        <?php if ($p['prompt'] !== ''): ?><p><strong>The task:</strong> <?= e($p['prompt']) ?></p><?php endif; ?>
        <p class="note">The guide expects <?= e($p['guide']['min']) ?> to <?= e($p['guide']['max']) ?> words in the main parts. <a href="/english/writing/<?= e($p['kind']) ?>">See the guide and the example</a>.</p>
        <?php if (isset($errors['marks'])): ?><div class="alert alert--error" role="alert"><?= e($errors['marks']) ?></div><?php elseif ($errors !== []): ?><div class="alert alert--error" role="alert">Something is missing. See below.</div><?php endif; ?>

        <?php foreach ($p['rechecks'] as $r): ?>
            <div class="recheck recheck--<?= e($r['status']) ?>" <?= $r['status'] === 'open' ? 'id="recheck"' : '' ?>>
                <p><strong>A re-check was asked</strong> <span class="muted">· <?= e(date('j M', (int) strtotime((string) $r['created_at']))) ?></span><br><?= nl2br(e($r['reason'])) ?></p>
                <?php if ($r['status'] !== 'open'): ?><p><strong><?= $r['status'] === 'changed' ? 'Changed' : 'It stayed the same' ?></strong><?= $r['decider'] !== null ? ', ' . e($r['decider']) : '' ?><br><?= nl2br(e($r['reply'])) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($open): ?>
            <?= $view->partial('writing_piece', ['p' => $p]) ?>
            <form method="post" action="/studio/writing/<?= e($p['id']) ?>/recheck" class="form card">
                <?= $csrf->field() ?>
                <h2 class="h3">Your decision</h2>
                <p class="note">Change what you now see differently, or leave it as it is. The student gets your reply either way.</p>
                <?= $choose((array) ($old['marks'] ?? $p['marks'])) ?>
                <label class="field"><span class="field__label">Your reply to the student</span><textarea name="reply" rows="3" maxlength="2000" required placeholder="Thank them for asking, and explain clearly."><?= e($old['reply'] ?? '') ?></textarea><?= $err('reply') ?></label>
                <div class="form-actions"><button type="submit" class="btn">Send reply</button></div>
            </form>
        <?php else: ?>
            <form method="post" action="/studio/writing/<?= e($p['id']) ?>" class="form">
                <?= $csrf->field() ?>
                <div class="writing-read">
                    <?php foreach ($p['guide']['parts'] as $k => $part): $text = (string) ($p['parts'][$k] ?? ''); ?>
                        <div class="writing-read__part">
                            <p class="writing-read__label"><?= e($part['label']) ?></p>
                            <?php if ($text === ''): ?><p class="muted">Nothing written.</p><?php else: ?><div class="sheet sheet--small"><?= PieceText::html($text, $k) ?></div><?php endif; ?>
                            <label class="field"><span class="field__label">A note beside this part <span class="muted">(optional)</span></span><textarea name="part_notes[<?= e($k) ?>]" rows="1" maxlength="1000"><?= e($old['part_notes'][$k] ?? $p['part_notes'][$k] ?? '') ?></textarea></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="card">
                    <h2 class="h3">What you say about it</h2>
                    <?= $choose((array) ($old['marks'] ?? $p['marks'])) ?>
                    <?php foreach (['did_well' => ['What went well', 'e.g. Your first sentence made me want to read on.'], 'off_track' => ['Where it went off track (optional)', 'e.g. The second paragraph has three ideas in it.'], 'next_step' => ['The next step', 'e.g. Give each idea a paragraph of its own, and send it again.']] as $k => [$label, $hint]): ?>
                        <label class="field"><span class="field__label"><?= e($label) ?></span><textarea name="<?= e($k) ?>" rows="2" maxlength="2000" placeholder="<?= e($hint) ?>"><?= e($old[$k] ?? $p[$k] ?? '') ?></textarea><?= $err($k) ?></label>
                    <?php endforeach; ?>
                    <div class="form-actions"><button type="submit" class="btn"><?= $p['marked_at'] === null ? 'Send to the student' : 'Save the changes' ?></button></div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
