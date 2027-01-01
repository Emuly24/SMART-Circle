<?php
/**
 * Questions and comments under a lesson or notes.
 * @var string $place lesson | note
 * @var int $placeId
 * @var array{comments: list<array<string, mixed>>, mine: list<string>, following: bool} $thread
 * @var bool $isTutor
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$back = ($place === 'note' ? '/notes/' : '/lessons/') . $placeId;
$about = $place === 'note' ? 'these notes' : 'this lesson';
$time = static fn (?int $ms): string => $ms === null ? '' : sprintf('%d:%02d', intdiv($ms, 60000), intdiv($ms % 60000, 1000));
$item = null;
$item = static function (array $c, bool $reply) use (&$item, $csrf, $back, $thread, $isTutor, $time, $view): string {
    $id = (int) $c['id'];
    $hidden = $c['status'] === 'hidden';
    $gone = $c['status'] === 'removed';
    $h = '<li class="comment' . ($reply ? ' comment--reply' : '') . ($hidden ? ' comment--hidden' : '') . ($c['is_approved_answer'] ? ' comment--approved' : '') . '" id="comment-' . e($id) . '">'
        . '<p class="comment__head"><strong>' . e($c['author']) . '</strong> <span class="muted">' . e(date('j M, H:i', (int) strtotime((string) $c['created_at']))) . '</span>'
        . ($c['lesson_time_ms'] !== null ? ' <a class="chip chip--moment" href="#t=' . e(intdiv((int) $c['lesson_time_ms'], 1000)) . '">▶ at ' . e($time((int) $c['lesson_time_ms'])) . '</a>' : '')
        . (!$gone && $c['is_approved_answer'] ? ' <span class="chip chip--lesson">✓ Tutor approved</span>' : '')
        . ($hidden ? ' <span class="chip">Hidden from students</span>' : '') . '</p>'
        . (!$gone && $c['section'] !== null ? '<p class="muted comment__where">' . (empty($c['note_block_id']) ? e($c['section']) : '<a href="#block-' . e($c['note_block_id']) . '">' . e($c['section']) . '</a>') . '</p>' : '')
        . (!$gone && $c['quote'] !== null ? '<blockquote class="asked-about">' . e($c['quote']) . '</blockquote>' : '')
        . ($gone ? '<p class="tombstone">' . e(\SmartCircle\Application\Moderation\ModerationService::TOMBSTONE) . '</p>' : '<p class="comment__body">' . $c['html'] . '</p>' . (!empty($c['drawing']) ? $view->partial('drawing', ['d' => $c['drawing'], 'alt' => 'Drawing by ' . $c['author'], 'class' => 'drawing--small']) : '')) . '<div class="comment__actions">';
    foreach ($gone ? [] : \SmartCircle\Application\Community\DiscussionService::REACTIONS as $kind => $label) {
        if ($kind === 'same_question' && $reply) {
            continue;
        }
        $on = in_array($id . ':' . $kind, $thread['mine'], true);
        $n = (int) ($kind === 'same_question' ? $c['same_count'] : $c['thanks_count']);
        $h .= '<form method="post" action="/comments/' . e($id) . '/react" class="inline-form">' . $csrf->field()
            . '<input type="hidden" name="kind" value="' . e($kind) . '"><input type="hidden" name="back" value="' . e($back) . '">'
            . '<button type="submit" class="react' . ($on ? ' react--on' : '') . '" aria-pressed="' . ($on ? 'true' : 'false') . '">' . e($label) . ($n > 0 ? ' · ' . e($n) : '') . '</button></form>';
    }
    if (!$gone && $isTutor) {
        $h .= '<form method="post" action="/comments/' . e($id) . '/' . ($hidden ? 'show' : 'hide') . '" class="inline-form">' . $csrf->field() . '<button type="submit" class="react">' . ($hidden ? 'Show' : 'Hide') . '</button></form>';
        if ($reply) {
            $h .= '<form method="post" action="/comments/' . e($id) . '/' . ($c['is_approved_answer'] ? 'unapprove' : 'approve') . '" class="inline-form">' . $csrf->field() . '<button type="submit" class="react">' . ($c['is_approved_answer'] ? 'Remove approval' : 'Approve answer') . '</button></form>';
        }
        $h .= $view->partial('remove_message', ['type' => 'comment', 'id' => $id]);
    } elseif (!$gone) {
        $h .= '<details class="comment__report"><summary>Report</summary><form method="post" action="/comments/' . e($id) . '/report" class="form">' . $csrf->field()
            . '<input type="hidden" name="back" value="' . e($back) . '"><label class="field"><span class="field__label">What is wrong?</span><input type="text" name="reason" maxlength="255" required></label>'
            . '<button type="submit" class="btn btn--small btn--ghost">Send to the tutor</button></form></details>';
    }
    $h .= '</div>';
    if (!$reply) {
        $h .= '<ul class="comment__replies">';
        foreach ($c['replies'] as $r) {
            $h .= $item($r, true);
        }
        $h .= '</ul>' . ($gone ? '' : '<details class="comment__reply-form"><summary>Reply</summary><form method="post" action="' . e($back) . '/comments" class="form">' . $csrf->field()
            . '<input type="hidden" name="parent_id" value="' . e($id) . '"><label class="field"><span class="field__label">Your reply</span><textarea name="body" rows="3" maxlength="2000" required></textarea></label>'
            . '<button type="submit" class="btn btn--small">Reply</button></form></details>');
    }

    return $h . '</li>';
};
?>
<section class="discussion card" id="discussion">
    <div class="discussion__head">
        <h2>Questions and discussion</h2>
        <form method="post" action="<?= e($back) ?>/follow" class="inline-form"><?= $csrf->field() ?><input type="hidden" name="on" value="<?= $thread['following'] ? '0' : '1' ?>">
            <button type="submit" class="btn btn--small btn--ghost"><?= $thread['following'] ? 'Stop following' : 'Follow' ?></button></form>
    </div>
    <p class="discussion__welcome"><strong>No question is too small.</strong> If you wonder about something, someone else does too.</p>
    <p class="muted">Ask about anything in <?= $about ?>; classmates and the tutor answer. Be kind. Write <strong>@Name</strong> to mention someone here (or @tutor) and <strong>#word</strong> to tag a topic.</p>
    <form method="post" action="<?= e($back) ?>/comments" class="form discussion__new"><?= $csrf->field() ?>
        <label class="field"><span class="field__label">Your question or comment</span><textarea name="body" rows="3" maxlength="2000" required></textarea></label>
        <?php if ($place === 'lesson'): ?><div class="field-row">
            <label class="field"><span class="field__label">At minute <span class="muted">(optional, e.g. 4:30)</span></span><input type="text" name="time" maxlength="6" inputmode="numeric" pattern="\d{1,3}:[0-5]\d" placeholder="4:30"></label>
        </div><?php endif; ?>
        <div class="form-actions"><button type="submit" class="btn">Post</button></div>
    </form>
    <?php if ($thread['comments'] === []): ?><p class="muted">Nobody has asked yet. Where did you have to stop and think? Start there.</p><?php else: ?>
        <ul class="comments"><?php foreach ($thread['comments'] as $c) { echo $item($c, false); } ?></ul>
    <?php endif; ?>
</section>
<?php if (array_filter(array_column($thread['comments'], 'drawing')) !== []): ?><script type="module" src="<?= e($asset('js/drawings.js')) ?>"></script><?php endif; ?>
