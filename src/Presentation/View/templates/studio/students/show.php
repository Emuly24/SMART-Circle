<?php
/**
 * @var array<string, mixed> $s
 * @var array<string, string> $channels
 * @var array{options: list<array<string, mixed>>, mine: ?array<string, mixed>}|null $classInfo
 * @var array<string, list<array<string, mixed>>> $topicGroups
 * @var array<string, string> $names
 * @var array<string, string> $errors
 * @var array<string, string> $old
 */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
$types = ['lesson' => 'Watched', 'work' => 'Handed in', 'request' => 'Asked for'];
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><a href="/studio/students">Students</a></p>
        <h1><?= e($s['full_name']) ?></h1>
        <p class="muted">Form <?= e($s['form']) ?><?= $s['school_name'] !== null ? ' · ' . e($s['school_name']) : '' ?> · last seen <?= $s['last_login_at'] !== null ? e(date('j M Y, H:i', (int) strtotime((string) $s['last_login_at']))) : 'never' ?></p>
        <?php if ($s['flags'] !== []): ?>
            <ul class="flags"><?php foreach ($s['flags'] as $f): ?><li class="flag flag--<?= e($f['key']) ?>"><?= e($f['label']) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>

        <div class="detail-grid">
            <div class="card section-card">
                <h2 class="h3">Get in touch</h2>
                <p class="field__label">Student · <?= e(\SmartCircle\Support\PhoneNumber::display((string) $s['phone'])) ?></p>
                <div class="contact-buttons">
                    <a class="btn btn--small" href="/messages/new?to=<?= e($s['id']) ?>">Message in SMART Circle</a>
                    <?php foreach ($s['links']['student'] as $l): ?><a class="btn btn--small btn--ghost" href="<?= e($l['href']) ?>"<?= str_starts_with($l['href'], 'https:') ? ' target="_blank" rel="noopener"' : '' ?>><?= e($l['label']) ?></a><?php endforeach; ?>
                </div>
                <p class="field__label">Guardian<?= !empty($s['guardian_name']) ? ' · ' . e($s['guardian_name']) : '' ?> · <a href="/studio/guardians/<?= e($s['id']) ?>">messages &amp; confirmation</a><?= !empty($s['guardian_phone']) ? ' · ' . e(\SmartCircle\Support\PhoneNumber::display((string) $s['guardian_phone'])) : '' ?></p>
                <div class="contact-buttons">
                    <?php foreach ($s['links']['guardian'] as $l): ?><a class="btn btn--small btn--ghost" href="<?= e($l['href']) ?>"<?= str_starts_with($l['href'], 'https:') ? ' target="_blank" rel="noopener"' : '' ?>><?= e($l['label']) ?></a><?php endforeach; ?>
                    <?php if ($s['links']['guardian'] === []): ?><span class="muted">No guardian number on file.</span><?php endif; ?>
                </div>
            </div>
            <div class="card section-card">
                <h2 class="h3">This term</h2>
                <dl class="stat-row">
                    <div><dt>Lessons (14 days)</dt><dd><?= e($s['lessons_14d']) ?></dd></div>
                    <div><dt>Work (30 days)</dt><dd><?= e($s['work_30d']) ?></dd></div>
                    <div><dt>Missed (30 days)</dt><dd><?= e($s['missed_30d']) ?></dd></div>
                    <div><dt>Open requests</dt><dd><?= e($s['open_requests']) ?></dd></div>
                </dl>
                <?php if ($s['grades'] !== null && $s['grades']['overall'] !== null): ?>
                    <p>Term average <strong><?= e($s['grades']['overall']) ?>%</strong><?= $s['grades']['overall_grade'] !== null ? ' (' . e($s['grades']['overall_grade']['grade']) . ')' : '' ?> across <?= e($s['grades']['graded']) ?> of <?= e($s['grades']['subject_count']) ?> subjects.
                        <a href="/studio/grades/student/<?= e($s['id']) ?>">See grades</a></p>
                <?php else: ?><p class="muted">No marked work this term yet.</p><?php endif; ?>
            </div>
        </div>

        <div class="card section-card" id="topics">
            <h2 class="h3">Topics</h2>
            <?php if ($classInfo !== null && ($classInfo['options'] !== [] || $classInfo['mine'] !== null)): ?>
                <form method="post" action="/studio/students/<?= e($s['id']) ?>/class" class="form"><?= $csrf->field() ?>
                    <div class="field-row"><label class="field"><span class="field__label">Class at school</span>
                        <select name="class_id"><option value="">Not chosen: the whole school’s ticks count</option><?php foreach ($classInfo['options'] as $o): ?><option value="<?= e($o['id']) ?>" <?= (int) ($classInfo['mine']['id'] ?? 0) === (int) $o['id'] ? 'selected' : '' ?>>Form <?= e($s['form']) ?> <?= e($o['name']) ?></option><?php endforeach; ?></select></label>
                        <button type="submit" class="btn btn--small">Save the class</button></div></form>
            <?php endif; ?>
            <details><summary><strong>Open a topic early</strong></summary>
                <p class="muted">Only for a real reason. The student sees your note, and the honesty report counts it as early access.</p>
                <form method="post" action="/studio/students/<?= e($s['id']) ?>/open-early" class="form"><?= $csrf->field() ?>
                    <label class="field"><span class="field__label">Topic</span>
                        <select name="topic_id" required><option value="">Choose…</option><?php foreach ($topicGroups as $g => $list): ?><optgroup label="<?= e($g) ?>"><?php foreach ($list as $o): ?><option value="<?= e($o['id']) ?>"><?= e($o['label']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></label>
                    <label class="field"><span class="field__label">Note to the student</span><input type="text" name="note" maxlength="300" required placeholder="e.g. Your school has no Chemistry teacher this term, so we go ahead together."></label>
                    <div class="form-actions"><button type="submit" class="btn btn--small">Open it early</button></div></form></details>
        </div>

        <?php if ($s['english'] !== []): ?>
            <div class="card section-card">
                <h2 class="h3">English words</h2>
                <p class="note">Totals this student chose to save from the playground.</p>
                <ul class="timeline"><?php foreach ($s['english'] as $t => $p): ?>
                    <li><?= e(\SmartCircle\Support\EnglishTopics::ALL[$t]['short']) ?>: <?= e($p['words_read']) ?> read, <?= e($p['answered']) ?> questions answered, <?= e($p['got_it']) ?> “Got it” <span class="muted">(<?= e(date('j M', (int) strtotime((string) $p['updated_at']))) ?>)</span></li>
                <?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <?php if ($s['practice'] !== []): ?>
            <div class="card section-card">
                <h2 class="h3">Practice</h2>
                <p class="note">Totals this student chose to save from the playground.</p>
                <ul class="timeline"><?php foreach ($s['practice'] as $p): ?>
                    <li><?= e($p['title']) ?> <span class="muted">(<?= e(\SmartCircle\Support\Subjects::NAMES[$p['subject']] ?? '') ?>)</span>: <?= e($p['answered']) ?> questions answered, <?= e($p['got_it']) ?> “Got it”, <?= e($p['partly']) ?> “Partly there” <span class="muted">(<?= e(date('j M', (int) strtotime((string) $p['updated_at']))) ?>)</span></li>
                <?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <div class="card section-card">
            <h2 class="h3">Recent activity</h2>
            <?php if ($s['timeline'] === []): ?><p class="muted">Nothing yet.</p><?php else: ?>
                <ul class="timeline"><?php foreach ($s['timeline'] as $a): ?>
                    <li><span class="muted"><?= e(date('j M', (int) strtotime((string) $a['at']))) ?></span> <?= e($types[$a['type']] ?? $a['type']) ?>: <?= e($a['title']) ?></li>
                <?php endforeach; ?></ul>
            <?php endif; ?>
        </div>

        <div class="card section-card" id="contact-log">
            <h2 class="h3">Contact log</h2>
            <p class="muted">After a call or visit, write a line about what you discussed. Kept for your records; the student does not see it.</p>
            <form method="post" action="/studio/students/<?= e($s['id']) ?>/contact" class="form">
                <?= $csrf->field() ?>
                <div class="field-row">
                    <label class="field"><span class="field__label">With</span><select name="who"><option value="student">The student</option><option value="guardian" <?= ($old['who'] ?? '') === 'guardian' ? 'selected' : '' ?>>The guardian</option></select></label>
                    <label class="field"><span class="field__label">How</span><select name="channel" required><option value="">Choose…</option>
                        <?php foreach ($channels as $k => $l): ?><option value="<?= e($k) ?>" <?= ($old['channel'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $err('channel') ?></label>
                </div>
                <label class="field"><span class="field__label">What you discussed</span><textarea name="summary" rows="2" maxlength="450" required><?= e($old['summary'] ?? '') ?></textarea><?= $err('summary') ?></label>
                <div class="form-actions"><button type="submit" class="btn btn--small">Save to log</button></div>
            </form>
            <?php if ($s['contacts'] !== []): ?>
                <ul class="timeline"><?php foreach ($s['contacts'] as $c): ?>
                    <li><span class="muted"><?= e(date('j M Y', (int) strtotime((string) $c['created_at']))) ?> · <?= e($channels[$c['channel']] ?? $c['channel']) ?></span> <?= e($c['summary']) ?></li>
                <?php endforeach; ?></ul>
            <?php endif; ?>
        </div>

        <?= $view->partial('member_removal', ['id' => (int) $s['id'], 'name' => (string) $s['full_name']]) ?>

        <div class="card section-card" id="private-room">
            <h2 class="h3">Private room</h2>
            <p class="muted">Invite <?= e(explode(' ', (string) $s['full_name'])[0]) ?> to talk privately about something affecting their studies. They are notified; you will be asked to tell the guardian that you invited them (not what it is about).</p>
            <form method="post" action="/studio/students/<?= e($s['id']) ?>/invite" class="form">
                <?= $csrf->field() ?>
                <label class="field"><span class="field__label">First message</span><textarea name="body" rows="3" maxlength="4000" required></textarea></label>
                <div class="form-actions"><button type="submit" class="btn btn--small btn--green">Invite to the private room</button></div>
            </form>
        </div>
    </div>
</section>
