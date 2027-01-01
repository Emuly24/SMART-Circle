<?php /** @var array<string, mixed> $a @var string $from dashboard | page */ ?>
<li class="action-row<?= $a['urgent'] ? ' action-row--urgent' : '' ?>">
    <a href="<?= e($a['link']) ?>"><?= e($a['title']) ?></a>
    <span class="muted"><?= $a['urgent'] ? '<strong>urgent</strong> · ' : '' ?>since <?= e(date('j M, H:i', (int) strtotime((string) $a['raised_at']))) ?></span>
    <span class="action-row__do">
        <form method="post" action="/studio/actions/<?= e($a['id']) ?>/done" class="inline-form"><?= $csrf->field() ?><input type="hidden" name="from" value="<?= e($from) ?>"><button type="submit" class="btn btn--small btn--ghost" aria-label="Done: <?= e($a['title']) ?>">Done</button></form>
        <?php if ($from === 'dashboard'): ?><form method="post" action="/studio/actions/mute" class="inline-form"><?= $csrf->field() ?><input type="hidden" name="from" value="dashboard"><input type="hidden" name="type" value="<?= e($a['type']) ?>"><button type="submit" class="btn btn--small btn--ghost" aria-label="Pause this kind for 24 hours: <?= e(\SmartCircle\Application\Actions\TutorActionNotifier::TYPES[$a['type']][0] ?? '') ?>">Pause 24 h</button></form><?php endif; ?>
    </span>
</li>
