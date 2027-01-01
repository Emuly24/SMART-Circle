<?php
/**
 * @var list<array<string, mixed>> $people
 * @var array<string, array{0: string, 1: string}> $stages
 * @var int $stepCount
 * @var list<array<string, mixed>> $stories
 * @var list<array<string, mixed>> $waiting
 * @var list<array<string, mixed>> $questions
 * @var array<string, string> $topics
 * @var string $coordinator
 * @var int|null $coordinatorId
 * @var list<array<string, mixed>> $team
 * @var bool $isAdmin
 */
?>
<section class="section section--tight bridge-desk"><div class="container">
    <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
    <h1>Alumni Bridge</h1>
    <p class="lead">First help our alumni with their own applications. When they have settled in, they help our students.</p>
    <p><a href="/alumni-bridge">Public page</a> · <a href="/alumni/guides">Guides</a> · <a href="/alumni/questions">Questions</a><?php if ($isAdmin): ?> · <a href="/studio/alumni">Contact details and mentors</a> · <a href="/alumni/community">Community board</a><?php endif; ?></p>

    <h2 class="h3">People</h2>
    <?php if ($people === []): ?><div class="card"><p class="muted">No alumni yet. Students join from the end-of-year page after Form 4.</p></div><?php else: ?>
        <div class="table-wrap"><table class="table table--all"><thead><tr><th>Name</th><th>Where they are</th><th>Steps done</th><th>Next step</th></tr></thead><tbody>
            <?php foreach ($people as $p): ?><tr><td><a href="/studio/alumni-bridge/<?= e($p['user_id']) ?>"><?= e($p['full_name']) ?></a><br><span class="muted">class of <?= e($p['left_year']) ?></span></td>
                <td><?= e($stages[$p['stage']][0] ?? '') ?><?php if ($p['stage'] !== 'settled' && $p['settled_asked_at'] !== null): ?> <span class="chip chip--planned">says: settled in</span><?php endif; ?><?= $p['muted_at'] !== null ? ' <span class="chip">muted</span>' : '' ?></td>
                <td><?= e($p['steps_done']) ?> of <?= e($stepCount) ?></td><td><?= e($p['next_step'] ?? '') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>

    <h2 class="h3">Questions without an answer</h2>
    <?php if ($questions === []): ?><p class="muted">None.</p><?php else: ?><ul class="inbox"><?php foreach ($questions as $q): ?><li class="inbox-row"><a href="/alumni/questions/<?= e($q['id']) ?>"><span class="inbox-row__subject"><?= e(mb_strimwidth((string) $q['question'], 0, 110, '…')) ?></span><span class="inbox-row__who muted"><?= e($topics[$q['topic']] ?? '') ?> · <?= e($q['who']) ?></span></a></li><?php endforeach; ?></ul><?php endif; ?>

    <h2 class="h3">Guides to check</h2>
    <?php if ($waiting === []): ?><p class="muted">None.</p><?php else: ?><ul class="inbox"><?php foreach ($waiting as $g): ?><li class="inbox-row"><a href="/alumni/guides/<?= e($g['id']) ?>"><span class="inbox-row__subject"><?= e($g['title']) ?></span><span class="inbox-row__who muted"><?= e($topics[$g['topic']] ?? '') ?> · <?= $g['status'] === 'draft' ? 'draft: check it against the official page' : 'by ' . e($g['author'] ?? 'a former member') ?></span></a></li><?php endforeach; ?></ul><?php endif; ?>

    <h2 class="h3" id="stories">Stories</h2>
    <?php if ($stories === []): ?><p class="muted">None yet. Alumni who have settled in can tell their story.</p><?php else: ?><div class="story-grid"><?php foreach ($stories as $s): ?><div>
        <?= $view->partial('alumni_story', ['s' => ['show_photo' => 0] + $s, 'public' => false]) ?>
        <p class="muted"><?= e(['pending' => 'Waiting for you', 'approved' => 'Up', 'hidden' => 'Hidden'][$s['status']] ?? '') ?><?= (bool) $s['featured'] ? ' · shown to students' : '' ?> · <?= (bool) $s['on_public'] ? 'agrees to the public page' : 'members only' ?><?= (bool) $s['show_photo'] ? ' · with photo' : '' ?></p>
        <div class="contact-buttons"><?php foreach ($s['status'] === 'approved' ? [(bool) $s['featured'] ? 'unfeature' : 'feature' => (bool) $s['featured'] ? 'Stop showing to students' : 'Show on student pages', 'hide' => 'Take down'] : ($s['status'] === 'hidden' ? ['approve' => 'Approve'] : ['approve' => 'Approve', 'hide' => 'Do not show']) as $a => $l): ?><form method="post" action="/studio/alumni-bridge/stories/<?= e($s['id']) ?>" class="inline-form"><?= $csrf->field() ?><input type="hidden" name="action" value="<?= e($a) ?>"><button type="submit" class="btn btn--small<?= $a === 'approve' ? ' btn--green' : ' btn--ghost' ?>"><?= e($l) ?></button></form><?php endforeach; ?></div></div><?php endforeach; ?></div><?php endif; ?>

    <?php if ($isAdmin): ?>
        <form method="post" action="/studio/alumni-bridge/coordinator" class="form card section-card" id="coordinator"><?= $csrf->field() ?><h2 class="h3">Alumni coordinator</h2>
            <div class="field-row"><label class="field"><span class="field__label">Name that alumni see</span><input type="text" name="coordinator" maxlength="80" value="<?= e($coordinator) ?>"></label>
                <label class="field"><span class="field__label">Team account <span class="muted">(optional)</span></span><select name="coordinator_id"><option value="">None: only you open these pages</option><?php foreach ($team as $t): if ($t['status'] !== 'removed'): ?><option value="<?= e($t['user_id']) ?>" <?= $coordinatorId === (int) $t['user_id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option><?php endif; endforeach; ?></select></label></div>
            <p class="field__hint">With an account, the coordinator opens these pages, helps with the steps and checks guides. Only you decide what the public sees.</p>
            <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div></form>
    <?php endif; ?>
</div></section>
