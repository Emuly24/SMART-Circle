<?php
/**
 * @var list<array<string, mixed>> $log
 * @var list<array<string, mixed>> $members
 * @var array<string, string> $types
 * @var array<string, string> $roles
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$day = static fn (string $at): string => date('j M Y, H:i', (int) strtotime($at));
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/community">Community</a></p>
        <h1>Removed messages and members</h1>
        <p class="lead">Only you see this page. Removing leaves a short line in the message’s place; nothing is lost until you erase a member for good.</p>

        <h2 id="messages">Messages (<?= e(count($log)) ?>)</h2>
        <?php if ($log === []): ?><div class="card"><p class="muted">You have not removed any messages.</p></div><?php endif; ?>
        <?php foreach ($log as $m): ?>
            <div class="card moderation-entry">
                <p class="muted"><?= e($types[$m['target_type']] ?? '') ?> by <?= e($m['author'] ?? 'Former member') ?> · removed <?= e($day((string) $m['removed_at'])) ?></p>
                <details><summary>What it said</summary><p class="moderation-entry__text"><?= nl2br(e($m['text'] !== '' ? $m['text'] : '(a photo without words)')) ?></p></details>
                <p><strong>Reason:</strong> <?= e($m['reason']) ?></p>
                <?php if ($m['restored_at'] !== null): ?><p class="muted">Put back <?= e($day((string) $m['restored_at'])) ?></p><?php else: ?>
                    <div class="decision__buttons"><form method="post" action="/studio/moderation/<?= e($m['id']) ?>/restore" class="inline-form"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--ghost">Put it back</button></form>
                        <a class="btn btn--small btn--ghost" href="<?= e($m['link']) ?>">See the page</a></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <h2 id="members">Members (<?= e(count($members)) ?>)</h2>
        <?php if ($members === []): ?><div class="card"><p class="muted">No removed members. To remove someone, open their page under Students, Partners, Team or Alumni.</p></div><?php endif; ?>
        <?php foreach ($members as $m): ?>
            <div class="card moderation-entry">
                <h3 class="h4"><?= e($m['name']) ?> <span class="muted">· <?= e($roles[$m['role']] ?? '') ?></span></h3>
                <p class="muted">Removed <?= e($day((string) $m['removed_at'])) ?><?= $m['remover'] !== null ? ' by ' . e($m['remover']) : '' ?></p>
                <p><strong>Reason:</strong> <?= e($m['reason']) ?></p>
                <div class="decision__buttons"><form method="post" action="/studio/members/<?= e($m['user_id']) ?>/restore" class="inline-form"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--green">Undo: open the account again</button></form>
                    <a class="btn btn--small btn--ghost" href="/studio/members/<?= e($m['user_id']) ?>/erase">Erase for good…</a></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
