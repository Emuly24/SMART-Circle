<?php
/**
 * How the students of a school are doing in some subjects: numbers for the group only.
 * @var list<array<string, mixed>> $rows
 * @var list<array<string, mixed>> $classes
 * @var list<string> $subjects
 * @var array<string, string> $names
 * @var int $min
 */
$with = array_values(array_filter($rows, static fn (array $r): bool => $r['students'] > 0));
?>
<?php if ($with === []): ?><div class="card"><p>No SMART Circle students from your school take these subjects yet.</p></div><?php endif; ?>
<?php foreach ($subjects as $s): $mine = array_values(array_filter($with, static fn (array $r): bool => $r['subject'] === $s)); if ($mine === []) { continue; } ?>
    <section class="card section-card">
        <h2 class="h3"><span class="badge badge--<?= e($s) ?>"><?= e($names[$s]) ?></span></h2>
        <div class="table-wrap" tabindex="0" role="region" aria-label="<?= e($names[$s]) ?>"><table class="table table--all">
            <thead><tr><th scope="col">Form</th><th scope="col">Students</th><th scope="col">Topics covered</th><th scope="col">Watched a lesson</th><th scope="col">Saved practice</th><th scope="col">Marked answers</th><th scope="col">Re-checks waiting</th><th scope="col">Lessons ready / waited for</th></tr></thead>
            <tbody><?php foreach ($mine as $r): ?>
                <tr><th scope="row">Form <?= e($r['form']) ?></th><td><?= e($r['students']) ?></td><td><?= e($r['covered']) ?> of <?= e($r['topics']) ?></td>
                    <td><?= e($r['watchers']) ?></td><td><?= e($r['practised']) ?><?= $r['answered'] > 0 ? ' <span class="muted">(' . e($r['answered']) . ' questions)</span>' : '' ?></td>
                    <td><?php if ($r['marking'] === null): ?><span class="muted">not enough yet</span><?php else: ?>✓ Got it <?= e($r['marking']['got_it']) ?>%<br>◐ Partly there <?= e($r['marking']['partly']) ?>%<br>↻ Not yet <?= e($r['marking']['not_yet']) ?>%<?php endif; ?></td>
                    <td><?= e($r['rechecks']) ?></td><td><?= e($r['lessons']) ?> / <?= e($r['requested']) ?></td></tr>
            <?php endforeach; ?></tbody></table></div>
        <?php $cl = array_filter($classes, static fn (array $c): bool => $c['subject'] === $s); ?>
        <?php if ($cl !== []): ?><p class="note">Ticked for single classes: <?= e(implode(', ', array_map(static fn (array $c): string => 'Form ' . $c['form'] . ' ' . $c['name'] . ': ' . $c['covered'] . ' of ' . $c['topics'], $cl))) ?>.</p><?php endif; ?>
    </section>
<?php endforeach; ?>
<p class="note">These are numbers for the group. Names, messages, private notes and practice that a student keeps on their own device are never shown here. Marked answers appear once at least <?= e($min) ?> students have marked work.</p>
