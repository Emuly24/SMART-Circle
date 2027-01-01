<?php
/**
 * One question from a lesson or notes, with what it is about and its answers.
 * @var array<string, mixed> $q from DiscussionService::questions()
 * @var array<string, string> $names
 */
$at = $q['lesson_time_ms'] === null ? '' : \SmartCircle\Application\Lessons\LessonTimeline::clock((int) $q['lesson_time_ms']);
$where = trim(($q['section'] ?? '') . ($at !== '' ? ($q['section'] ? ', ' : '') . 'at ' . $at : ''));
?>
<p class="comment__head"><strong><?= e($q['author']) ?></strong> <span class="muted"><?= e(date('j M, H:i', (int) strtotime((string) $q['created_at']))) ?></span>
    <span class="badge badge--<?= e($q['subject']) ?>"><?= e($names[$q['subject']] ?? 'No subject') ?></span></p>
<p class="muted"><?= $q['target_type'] === 'note' ? 'Notes' : 'Lesson' ?>: <a href="<?= e($q['moment_url']) ?>"><?= e($q['place_title']) ?><?= $where !== '' ? ' · ' . e($where) : '' ?></a></p>
<?php if ($q['quote'] !== null): ?><blockquote class="asked-about"><?= e($q['quote']) ?></blockquote><?php endif; ?>
<p class="comment__body"><?= $q['html'] ?></p>
<?php if (!empty($q['drawing'])): ?><?= $view->partial('drawing', ['d' => $q['drawing'], 'alt' => 'Drawing by ' . $q['author'], 'class' => 'drawing--small']) ?><?php endif; ?>
<?php if ($q['replies'] !== []): ?>
    <ul class="comment__replies">
        <?php foreach ($q['replies'] as $r): ?>
            <li class="comment comment--reply<?= $r['is_approved_answer'] ? ' comment--approved' : '' ?>"><p class="comment__head"><strong><?= e($r['author']) ?></strong> <span class="muted"><?= e(date('j M, H:i', (int) strtotime((string) $r['created_at']))) ?></span></p><p class="comment__body"><?= $r['html'] ?></p></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
