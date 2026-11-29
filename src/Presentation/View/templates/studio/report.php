<?php
/**
 * @var array<string, mixed> $r
 * @var array<string, string> $periods
 * @var string $inFrom
 * @var string $inTo
 */
use SmartCircle\Support\Subjects;

$roles = ['tutor' => 'Admin', 'team' => 'Team tutors', 'student' => 'Students', 'partner' => 'Partner teachers', 'alumni' => 'Alumni'];
$query = http_build_query(['period' => $r['period'], 'from' => $r['period'] === 'custom' ? $inFrom : '', 'to' => $r['period'] === 'custom' ? $inTo : '']);
$statusLabel = static fn (string $s): string => ucfirst(str_replace('_', ' ', $s));
?>
<section class="section section--tight report">
    <div class="container">
        <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
        <h1>Activity report</h1>
        <p class="lead"><?= e($r['label']) ?>. Practice accounts are left out.</p>

        <form method="get" action="/studio/report" class="card report-filter no-print">
            <label class="field"><span class="field__label">Period</span>
                <select name="period"><?php foreach ($periods as $k => $l): ?><option value="<?= e($k) ?>" <?= $r['period'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
            <label class="field"><span class="field__label">From <span class="muted">(choose dates)</span></span><input type="date" name="from" value="<?= e($inFrom) ?>"></label>
            <label class="field"><span class="field__label">To</span><input type="date" name="to" value="<?= e($inTo) ?>"></label>
            <div class="report-filter__actions">
                <button type="submit" class="btn btn--small">Show</button>
                <button type="button" class="btn btn--small btn--ghost" id="print-btn">Print or save as PDF</button>
                <a class="btn btn--small btn--ghost" href="/studio/report.csv?<?= e($query) ?>">Download (spreadsheet)</a>
            </div>
        </form>

        <div class="report-headline">
            <?php foreach ($r['headline'] as [$label, $value]): ?>
                <div class="report-stat"><span class="report-stat__num"><?= e(number_format((int) $value)) ?></span><span class="report-stat__label"><?= e($label) ?></span></div>
            <?php endforeach; ?>
        </div>

        <?php if ($r['attention'] !== []): ?>
            <div class="card section-card report-attention">
                <h2 class="h3">Needs attention now</h2>
                <ul><?php foreach ($r['attention'] as [$text, $link]): ?><li><a href="<?= e($link) ?>"><?= e($text) ?></a></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <div class="report-grid">
            <?php foreach ($r['sections'] as $title => $rows): ?>
                <div class="card report-section">
                    <h2 class="h3"><?= e($title) ?></h2>
                    <table class="report-table">
                        <tbody><?php foreach ($rows as [$label, $value, $note]): ?>
                            <tr><th scope="row"><?= e($label) ?><?php if ($note !== ''): ?><span class="report-note"><?= e($note) ?></span><?php endif; ?></th><td><?= e($value) ?></td></tr>
                        <?php endforeach; ?></tbody>
                    </table>
                </div>
            <?php endforeach; ?>

            <div class="card report-section">
                <h2 class="h3">Students by form</h2>
                <table class="report-table report-table--cols">
                    <thead><tr><th scope="col">Form</th><th scope="col">Girls</th><th scope="col">Boys</th><th scope="col">All</th></tr></thead>
                    <tbody><?php foreach ($r['byForm'] as $form => $c): ?><tr><th scope="row">Form <?= e($form) ?></th><td><?= e($c['girls']) ?></td><td><?= e($c['boys']) ?></td><td><?= e($c['total']) ?></td></tr><?php endforeach; ?></tbody>
                </table>
            </div>

            <div class="card report-section">
                <h2 class="h3">Who logged in</h2>
                <?php if ($r['logins'] === []): ?><p class="muted">No logins in this period.</p><?php else: ?>
                <table class="report-table report-table--cols">
                    <thead><tr><th scope="col">Role</th><th scope="col">People</th><th scope="col">Logins</th></tr></thead>
                    <tbody><?php foreach ($r['logins'] as $l): ?><tr><th scope="row"><?= e($roles[$l['role']] ?? $l['role']) ?></th><td><?= e($l['people']) ?></td><td><?= e($l['logins']) ?></td></tr><?php endforeach; ?></tbody>
                </table><?php endif; ?>
            </div>

            <div class="card report-section">
                <h2 class="h3">Lessons published by subject</h2>
                <?php if ($r['lessonsBySubject'] === []): ?><p class="muted">None in this period.</p><?php else: ?>
                <table class="report-table"><tbody><?php foreach ($r['lessonsBySubject'] as $s): ?><tr><th scope="row"><?= e($s['label']) ?></th><td><?= e($s['n']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
            </div>

            <div class="card report-section">
                <h2 class="h3">Applications and requests</h2>
                <table class="report-table"><tbody>
                    <?php foreach ($r['applications'] as $s): ?><tr><th scope="row">Applications: <?= e($statusLabel($s['label'])) ?></th><td><?= e($s['n']) ?></td></tr><?php endforeach; ?>
                    <?php foreach ($r['requests'] as $s): ?><tr><th scope="row">Topic requests: <?= e($statusLabel($s['label'])) ?></th><td><?= e($s['n']) ?></td></tr><?php endforeach; ?>
                    <?php if ($r['applications'] === [] && $r['requests'] === []): ?><tr><td class="muted">None in this period.</td></tr><?php endif; ?>
                </tbody></table>
            </div>
        </div>

        <div class="card section-card">
            <h2 class="h3">Most watched lessons</h2>
            <?php if ($r['topLessons'] === []): ?><p class="muted">No lessons were watched in this period.</p><?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Lesson</th><th>Form</th><th>Subject</th><th>Students</th><th>To the end</th></tr></thead>
                <tbody><?php foreach ($r['topLessons'] as $l): ?><tr><td><?= e($l['title']) ?></td><td><?= e($l['form']) ?></td><td><?= e(Subjects::NAMES[$l['subject']] ?? $l['subject']) ?></td><td><?= e($l['viewers']) ?></td><td><?= e($l['completed']) ?></td></tr><?php endforeach; ?></tbody>
            </table></div><?php endif; ?>
        </div>

        <div class="card section-card">
            <h2 class="h3">Students quiet for 14 days or more</h2>
            <?php if ($r['quiet'] === []): ?><p class="muted">Everyone has been on the site in the last two weeks.</p><?php else: ?>
            <ul class="report-list"><?php foreach ($r['quiet'] as $s): ?><li><?= e($s['full_name']) ?> <span class="muted">· Form <?= e($s['form']) ?> · <?= $s['last_login_at'] ? 'last seen ' . e(date('j M Y', (int) strtotime((string) $s['last_login_at']))) : 'never logged in' ?></span></li><?php endforeach; ?></ul>
            <p><a href="/studio/students">Open Students</a> to call, WhatsApp or message them.</p><?php endif; ?>
        </div>

        <div class="card section-card">
            <h2 class="h3">Admin actions (audit log)</h2>
            <?php if ($r['audit'] === []): ?><p class="muted">No recorded admin actions in this period.</p><?php else: ?>
            <ul class="report-list"><?php foreach ($r['audit'] as $a): ?><li><strong><?= e($statusLabel((string) $a['action'])) ?></strong> <span class="muted">· <?= e($a['full_name'] ?? 'system') ?> · <?= e(date('j M Y, H:i', (int) strtotime((string) $a['created_at']))) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
        <p class="muted report-footer">Made <?= e(date('j M Y, H:i')) ?> · SMART Circle</p>
    </div>
</section>
<script src="<?= e($asset('js/print.js')) ?>" defer></script>
