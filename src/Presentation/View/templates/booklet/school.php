<?php
/**
 * The summary of a school on paper and as a PDF. Words and numbers carry everything, so black and white is fine.
 * @var array<string, mixed> $school
 * @var array<string, mixed> $report
 * @var int $students
 * @var list<string> $needs
 * @var array{last: ?string, days: ?int, stale: bool} $fresh
 * @var array<string, string> $names
 * @var int $min
 */
$rows = array_values(array_filter($report['rows'], static fn (array $r): bool => $r['students'] > 0));
?>
<article class="booklet booklet--mathematics">
    <section class="bk-page bk-cover" data-page="cover">
        <img class="bk-cover__logo" src="<?= e($asset('brand/logo-horizontal.svg')) ?>" alt="SMART Circle">
        <div class="bk-cover__main">
            <p class="bk-cover__kind">School summary</p>
            <h1 class="bk-cover__title"><?= e($school['name']) ?></h1>
            <p class="bk-cover__lead">How SMART Circle supports the school’s students, in numbers. No student is named.</p>
        </div>
        <div class="bk-cover__facts">
            <p class="bk-fact"><strong>District</strong> <?= e($school['district']) ?></p>
            <p class="bk-fact"><strong>Students</strong> <?= e($students) ?></p>
            <p class="bk-fact"><strong>Date</strong> <?= e(date('j F Y')) ?></p>
        </div>
        <p class="bk-cover__foot">Understand it. Apply it.</p>
    </section>

    <section class="bk-page" data-page="school">
        <h2>Taking part</h2>
        <?php if ($report['active'] === []): ?><p>No students of this school are in SMART Circle yet.</p>
        <?php else: ?>
            <p>A student counts as active when they signed in, watched a lesson, saved practice or handed in work.</p>
            <div class="note-table-wrap"><table class="note-table"><tr><th>Form</th><th>Students</th><th>Active, 7 days</th><th>Active, 30 days</th></tr>
                <?php foreach ($report['active'] as $f => $a): ?><tr><td>Form <?= e($f) ?></td><td><?= e($a['students']) ?></td><td><?= e($a['week']) ?></td><td><?= e($a['month']) ?></td></tr><?php endforeach; ?></table></div>
        <?php endif; ?>
        <h2>What SMART Circle needs from the school</h2>
        <?php if ($needs === []): ?><p>Nothing right now. Thank you.</p><?php else: ?><ul><?php foreach ($needs as $n): ?><li><?= e($n) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php if ($rows !== []): ?>
            <h2>Topics and lessons</h2>
            <p>A topic opens for a student only after the school has taught it.<?= $fresh['last'] !== null ? ' Last update by the school: ' . e(date('j F Y', (int) strtotime((string) $fresh['last']))) . '.' : '' ?></p>
            <div class="note-table-wrap"><table class="note-table"><tr><th>Form and subject</th><th>Topics taught</th><th>Lessons ready</th><th>Lessons waited for</th></tr>
                <?php foreach ($rows as $r): ?><tr><td>Form <?= e($r['form']) ?> <?= e($names[$r['subject']]) ?></td><td><?= e($r['covered']) ?> of <?= e($r['topics']) ?></td><td><?= e($r['lessons']) ?></td><td><?= e($r['requested']) ?></td></tr><?php endforeach; ?></table></div>
            <?php if ($report['classes'] !== []): ?>
                <h3>Ticked for single classes</h3>
                <div class="note-table-wrap"><table class="note-table"><tr><th>Class</th><th>Subject</th><th>Topics taught</th></tr>
                    <?php foreach ($report['classes'] as $c): ?><tr><td>Form <?= e($c['form']) ?> <?= e($c['name']) ?></td><td><?= e($names[$c['subject']]) ?></td><td><?= e($c['covered']) ?> of <?= e($c['topics']) ?></td></tr><?php endforeach; ?></table></div>
            <?php endif; ?>
            <h2>Learning</h2>
            <p>Practice counts only what students chose to save. Marked answers are “Got it”, “Partly there” or “Not yet”, and appear once at least <?= e($min) ?> students have marked work.</p>
            <div class="note-table-wrap"><table class="note-table"><tr><th>Form and subject</th><th>Watched</th><th>Practised</th><th>Marked answers</th><th>Re-checks</th></tr>
                <?php foreach ($rows as $r): ?><tr><td>Form <?= e($r['form']) ?> <?= e($names[$r['subject']]) ?></td><td><?= e($r['watchers']) ?> of <?= e($r['students']) ?></td><td><?= e($r['practised']) ?> of <?= e($r['students']) ?></td>
                    <td><?= $r['marking'] === null ? 'not enough yet' : 'Got it ' . e($r['marking']['got_it']) . '%, partly there ' . e($r['marking']['partly']) . '%, not yet ' . e($r['marking']['not_yet']) . '%' ?></td><td><?= e($r['rechecks']) ?></td></tr><?php endforeach; ?></table></div>
        <?php endif; ?>
    </section>
</article>
