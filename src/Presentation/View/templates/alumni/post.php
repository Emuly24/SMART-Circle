<?php
/**
 * @var array<string, mixed> $p
 * @var array<string, string> $kinds
 * @var bool $canWrite
 * @var bool $isTutor
 * @var string $draft
 * @var string|null $error
 */
$post = $p['post'];
$who = static fn (array $r): string => ($r['full_name'] ?? 'Former member') . ($r['left_year'] !== null ? ' · class of ' . $r['left_year'] : (($r['role'] ?? '') === 'tutor' ? ' · tutor' : ''));
$mod = static fn (string $what, int $id, string $action, string $label) => '<form method="post" action="/alumni/community/' . e($id) . '/moderate" class="inline-form">'
    . $csrf->field() . '<input type="hidden" name="what" value="' . e($what) . '"><input type="hidden" name="action" value="' . e($action) . '">'
    . '<button type="submit" class="btn btn--small btn--ghost">' . e($label) . '</button></form>';
$last = count($p['replies']) - 1;
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/alumni/community"><?= $canWrite ? 'Alumni community' : 'From our alumni' ?></a></p>
        <?php $gone = $post['status'] === 'removed'; ?><h1><?= e($gone ? 'Post removed' : $post['title']) ?></h1>
        <p class="muted"><span class="chip chip--planned"><?= e($kinds[$post['kind']] ?? $post['kind']) ?></span> <?= e($who($post)) ?> · <?= e(date('j M Y', (int) strtotime((string) $post['created_at']))) ?>
            <?php if ($post['status'] === 'hidden'): ?> · <strong>hidden from alumni</strong><?php endif; ?></p>
        <?php if ($gone): ?><p class="card tombstone"><?= e(\SmartCircle\Application\Moderation\ModerationService::TOMBSTONE) ?></p><?php else: ?><div class="card msg__body"><?= nl2br(e($post['body'])) ?></div><?php endif; ?>
        <?php if ($isTutor && !$gone): ?>
            <div class="contact-buttons">
                <?= $post['status'] === 'visible' ? $mod('post', (int) $post['id'], 'hide', 'Hide post') : $mod('post', (int) $post['id'], 'show', 'Show post') ?>
                <?= (bool) $post['for_students'] ? $mod('post', (int) $post['id'], 'unshare', 'Stop sharing with Form 3–4') : $mod('post', (int) $post['id'], 'share', 'Share with Form 3–4 students') ?>
            </div>
            <?= $view->partial('remove_message', ['type' => 'community_post', 'id' => (int) $post['id']]) ?>
        <?php endif; ?>
        <ol class="thread">
            <?php foreach ($p['replies'] as $i => $r): ?>
                <li class="msg"<?= $i === $last ? ' id="latest"' : '' ?>>
                    <p class="msg__meta"><strong><?= e($who($r)) ?></strong> <span class="muted">· <?= e(date('j M Y, H:i', (int) strtotime((string) $r['created_at']))) ?></span><?= $r['status'] === 'hidden' ? ' · <strong>hidden</strong>' : '' ?></p>
                    <?php if ($r['status'] === 'removed'): ?><p class="tombstone"><?= e(\SmartCircle\Application\Moderation\ModerationService::TOMBSTONE) ?></p></li><?php continue; endif; ?>
                    <div class="msg__body"><?= nl2br(e($r['body'])) ?></div>
                    <?php if ($isTutor): ?><?= $view->partial('remove_message', ['type' => 'community_reply', 'id' => (int) $r['id']]) ?><?php endif; ?>
                    <?php if ($isTutor): ?><form method="post" action="/alumni/community/<?= e($r['id']) ?>/moderate" class="inline-form"><?= $csrf->field() ?><input type="hidden" name="what" value="reply"><input type="hidden" name="action" value="<?= $r['status'] === 'visible' ? 'hide' : 'show' ?>"><button type="submit" class="btn btn--small btn--ghost"><?= $r['status'] === 'visible' ? 'Hide reply' : 'Show reply' ?></button></form><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php if ($canWrite && $post['status'] === 'visible'): ?>
            <?= $view->partial('reply_form', ['action' => '/alumni/community/' . $post['id'] . '/reply', 'draft' => $draft, 'error' => $error, 'label' => 'Reply']) ?>
        <?php endif; ?>
    </div>
</section>
