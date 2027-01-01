<?php
/**
 * @var array<string, mixed> $person
 * @var array<string, array<string, mixed>> $steps
 * @var string $error
 * @var bool $isAdmin
 */
$stages = \SmartCircle\Application\Alumni\AlumniBridgeService::STAGES;
?>
<section class="section section--tight"><div class="container narrow-wide">
    <p class="crumbs"><a href="/studio/alumni-bridge">Alumni Bridge</a></p>
    <h1><?= e($person['full_name']) ?></h1>
    <p class="muted">Finished Form 4 in <?= e($person['left_year']) ?><?= $person['school_name'] ? ' at ' . e($person['school_name']) : '' ?><?= $person['programme'] ? ' · ' . e($person['programme']) : '' ?><?= $person['institution'] ? ' · ' . e($person['institution']) : '' ?></p>
    <?php if ($isAdmin): ?><p><a class="btn btn--small btn--ghost" href="/messages/new?to=<?= e($person['user_id']) ?>">Message</a></p><?php endif; ?>
    <?php if ($person['stage'] !== 'settled' && $person['settled_asked_at'] !== null): ?><div class="alert alert--info">They told us on <?= e(date('j F Y', (int) strtotime((string) $person['settled_asked_at']))) ?> that they have settled in. Are they enrolled and at home? Then choose “Settled in” and save.</div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/studio/alumni-bridge/<?= e($person['user_id']) ?>" class="form card"><?= $csrf->field() ?>
        <div class="field-row"><label class="field"><span class="field__label">Where they are</span><select name="stage"><?php foreach ($stages as $k => [$l]): ?><option value="<?= e($k) ?>" <?= $person['stage'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
            <label class="field"><span class="field__label">Settled in since</span><input type="date" name="settled_in_at" max="<?= e(date('Y-m-d')) ?>" value="<?= e($person['settled_in_at'] ?? '') ?>"><span class="field__hint">Only for “Settled in”. Empty means today.</span></label></div>
        <label class="field"><span class="field__label">Next step we agreed</span><input type="text" name="next_step" maxlength="300" value="<?= e($person['next_step'] ?? '') ?>"><span class="field__hint">They see it, and are told when it changes.</span></label>
        <label class="choice choice--block"><input type="checkbox" name="muted" value="1" <?= $person['muted_at'] !== null ? 'checked' : '' ?>> Pause writing: they can read, but not answer, post or ask</label>
        <?php if ($person['verifier'] !== null): ?><p class="muted">Settling in confirmed by <?= e($person['verifier']) ?>.</p><?php endif; ?>
        <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div></form>
    <div class="card section-card" id="journey"><h2 class="h3">Application steps</h2><?= $view->partial('alumni_steps', ['steps' => $steps, 'action' => '/studio/alumni-bridge/' . $person['user_id'] . '/steps', 'staff' => true]) ?></div>
</div></section>
