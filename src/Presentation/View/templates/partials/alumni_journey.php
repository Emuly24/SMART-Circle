<?php
/**
 * An alumnus's own journey, shown on their page. @var array<string, mixed> $j person, steps, story, may_advise @var string $coordinator
 */
$p = $j['person'];
$stages = \SmartCircle\Application\Alumni\AlumniBridgeService::STAGES;
$at = array_search($p['stage'], array_keys($stages), true);
$settled = $p['stage'] === 'settled';
?>
<section class="card section-card" id="journey">
    <h2 class="h3">My next step</h2>
    <?php if ($settled): ?>
        <p><span class="chip chip--recorded">Alumnus</span> Settled in since <?= e(date('j F Y', (int) strtotime((string) $p['settled_in_at']))) ?>. Well done!</p>
    <?php else: ?><p>First we help you. <?= e($coordinator) ?> and the tutor see this page and can help with each step.</p><?php endif; ?>
    <ol class="stage-track" aria-label="Where you are"><?php foreach (array_keys($stages) as $i => $k): ?><li class="<?= $i < $at ? 'is-done' : ($i === $at ? 'is-now' : '') ?>"<?= $i === $at ? ' aria-current="step"' : '' ?>><?= e($stages[$k][0]) ?></li><?php endforeach; ?></ol>
    <p class="muted"><?= e($stages[$p['stage']][1]) ?></p>
    <?php if (!empty($p['next_step'])): ?><p class="note-callout"><strong>Agreed next step:</strong> <?= e($p['next_step']) ?></p><?php endif; ?>
    <?php if (!$settled): ?>
        <form method="post" action="/alumni/stage" class="form inline-row"><?= $csrf->field() ?>
            <label class="field"><span class="field__label">I am now</span><select name="stage"><?php foreach ($stages as $k => [$l]): if ($k !== 'settled'): ?><option value="<?= e($k) ?>" <?= $p['stage'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endif; endforeach; ?></select></label>
            <button type="submit" class="btn btn--small">Save</button></form>
        <?php if (in_array($p['stage'], ['admitted', 'settling_in'], true)): ?>
            <?php if ($p['settled_asked_at'] !== null): ?><p class="muted">You told us you have settled in. The tutor will confirm it.</p><?php else: ?>
                <form method="post" action="/alumni/settled" class="inline-form"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--green">I have settled in</button></form><?php endif; ?>
        <?php endif; ?>
        <details class="journey-steps"<?= $p['stage'] === 'not_started' || $p['stage'] === 'preparing' ? ' open' : '' ?>><summary>My application steps (<?= e($p['steps_done']) ?> of <?= e(count(\SmartCircle\Application\Alumni\AlumniBridgeService::STEPS)) ?> done)</summary>
            <?= $view->partial('alumni_steps', ['steps' => $j['steps'], 'action' => '/alumni/steps', 'staff' => false]) ?></details>
    <?php endif; ?>
    <p><a href="/alumni/questions">Ask a question</a> · <a href="/alumni/guides">Read the guides</a> · <a href="/office-hours">Book a call</a></p>
</section>
<section class="card section-card" id="story">
    <h2 class="h3">Helping those after me</h2>
    <?php if (!$j['may_advise']): ?>
        <p><?= $p['muted_at'] !== null ? 'Writing is paused for you at the moment. Please message the tutor.' : 'This opens when you have settled in. Until then, your own next step comes first. If a student asks something, you can point them to a guide that we have checked.' ?></p>
    <?php else: $s = $j['story']; ?>
        <ul>
            <li><a href="/alumni/questions">Answer students’ questions</a></li>
            <li><a href="/alumni/guides#write">Write down what you learned about applying</a></li>
            <li><a href="/alumni/story"><?= $s === null ? 'Tell your story' : 'Change your story' ?></a><?php if ($s !== null): ?> <span class="chip chip--<?= $s['status'] === 'approved' ? 'recorded' : 'planned' ?>"><?= e(['pending' => 'The tutor is reading it', 'approved' => 'It is up', 'hidden' => 'Taken down by the tutor'][$s['status']] ?? '') ?></span><?php endif; ?></li>
        </ul>
        <?php if ($s !== null): ?><form method="post" action="/alumni/story/remove" class="inline-form js-confirm" data-confirm="Take your story down?"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--ghost">Take my story down</button></form><?php endif; ?>
        <?= $view->partial('share_buttons', ['shareUrl' => $shareLink('/alumni-bridge', 'SMART Circle Alumni Bridge'), 'shareText' => 'SMART Circle helps its former students with applications, and we help those coming after us.', 'label' => 'Invite a friend who was in SMART Circle']) ?>
    <?php endif; ?>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
