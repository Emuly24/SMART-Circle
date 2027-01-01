<?php
/**
 * @var list<array<string, mixed>> $items
 * @var array<string, array{0: string, 1: bool}> $types
 * @var array<string, string> $mutes
 * @var list<string> $urgent
 * @var list<array<string, mixed>> $emails
 * @var int $troubled
 * @var int $today
 * @var int $cap
 * @var string $recipient
 * @var bool $emailsOn
 * @var bool $mailReady
 */
$labels = ['queued' => 'Waiting', 'sent' => 'Sent', 'failed' => 'Could not be sent'];
?>
<section class="section section--tight bridge-desk"><div class="container narrow-wide">
    <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
    <h1>Waiting for you</h1>
    <p class="lead">Work that should not wait long. Each line goes away by itself when the work is done.</p>
    <?php if ($items === []): ?><div class="card"><p>Nothing is waiting. Well done.</p></div><?php else: ?>
        <ul class="action-list"><?php foreach ($items as $a): ?><?= $view->partial('action_row', ['a' => $a, 'from' => 'page']) ?><?php endforeach; ?></ul>
        <form method="post" action="/studio/actions/done" class="inline-form js-confirm" data-confirm="Mark everything here as done?"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--ghost">Mark all as done</button></form><?php endif; ?>

    <h2 class="h3">Kinds of work</h2>
    <p class="muted">Urgent kinds are emailed at once. The others are collected for <?= e(\SmartCircle\Application\Actions\TutorActionNotifier::WAIT_MINUTES) ?> minutes and come in one email.</p>
    <form method="post" action="/studio/actions/urgent" id="urgent-form"><?= $csrf->field() ?></form>
    <div class="table-wrap"><table class="table table--all table--fit"><thead><tr><th>Kind</th><th>Urgent</th><th>Emails</th></tr></thead><tbody>
        <?php foreach ($types as $k => [$label]): ?><tr><td><?= e($label) ?></td>
            <td><input type="checkbox" form="urgent-form" name="urgent[]" value="<?= e($k) ?>" aria-label="Urgent: <?= e($label) ?>" <?= in_array($k, $urgent, true) ? 'checked' : '' ?>></td>
            <td><form method="post" action="/studio/actions/mute" class="inline-form"><?= $csrf->field() ?><input type="hidden" name="type" value="<?= e($k) ?>"><input type="hidden" name="on" value="<?= isset($mutes[$k]) ? '0' : '1' ?>"><button type="submit" class="btn btn--small btn--ghost"><?= isset($mutes[$k]) ? 'Paused until ' . e(date('j M, H:i', (int) strtotime($mutes[$k]))) . ': turn on' : 'Pause 24 h' ?></button></form></td></tr><?php endforeach; ?></tbody></table></div>
    <p><button type="submit" form="urgent-form" class="btn btn--small">Save what is urgent</button></p>

    <h2 class="h3" id="emails">Emails</h2>
    <p><?php if (!$emailsOn): ?>Emails about waiting work are switched off. This page and the dashboard still show everything.<?php else: ?>They go to <strong><?= e($recipient) ?></strong>, <?= e($cap) ?> a day at most (urgent ones a little more). Today: <?= e($today) ?>. To use another address, add <code>'tutor_action_email' =&gt; '...'</code> to <code>secrets.php</code>.<?php endif; ?></p>
    <?php if ($emailsOn && !$mailReady): ?><div class="alert alert--error">The Zoho password is missing in <code>secrets.php</code>, so emails wait in the queue.</div><?php endif; ?>
    <?php if ($troubled > 0): ?><div class="alert alert--error"><?= e($troubled) ?> could not be sent. The reason is below; <a href="/studio/mail">the email page</a> can try again.</div><?php endif; ?>
    <?php if ($emails !== []): ?><div class="table-wrap"><table class="table table--all"><thead><tr><th>Subject</th><th>Status</th><th>When</th></tr></thead><tbody><?php foreach ($emails as $m): ?><tr><td><?= e($m['subject']) ?></td>
        <td><?= e($labels[$m['status']] ?? $m['status']) ?><?php if ($m['last_error']): ?><br><span class="muted"><?= e($m['last_error']) ?></span><?php endif; ?></td><td><?= e(date('j M, H:i', (int) strtotime((string) ($m['sent_at'] ?? $m['created_at'])))) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div></section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
