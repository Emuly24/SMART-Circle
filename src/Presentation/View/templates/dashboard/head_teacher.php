<?php
/**
 * A head teacher's page: the whole school, as numbers. Nothing here can be changed.
 * @var array<string, mixed>|null $head school, report, students, needs, fresh, names, min, message, whatsapp; null when switched off or no school
 * @var array<string, mixed>|null $calendar
 */
$who = trim((string) ($ctx->user()['full_name'] ?? ''));
?>
<section class="section section--tight">
    <div class="container">
        <p class="eyebrow">Head teacher</p>
        <?= $view->partial('greeting', ['greeting' => $greeting ?? null, 'hello' => 'Welcome, ' . $who, 'line' => '', 'keep' => true]) ?>
        <?php if (!empty($calendar)): ?><?= $view->partial('term_strip', ['today' => $calendar['today']]) ?><?php endif; ?>
        <?php if ($head === null): ?>
            <div class="card"><p>The school overview is not open at the moment. The tutor can send you the school summary; please <a href="/messages/new">write to them</a>.</p></div>
        <?php else: $r = $head['report']; $week = array_sum(array_column($r['active'], 'week')); $month = array_sum(array_column($r['active'], 'month')); ?>
            <p class="lead">SMART Circle supports <?= e($head['students']) ?> student<?= $head['students'] === 1 ? '' : 's' ?> of <?= e($head['school']['name']) ?>. You see the whole school here; teachers and the tutor make the changes.</p>
            <div class="stat-tiles">
                <div class="stat-tile"><span class="stat-tile__n"><?= e($head['students']) ?></span> students</div>
                <div class="stat-tile"><span class="stat-tile__n"><?= e($week) ?></span> active in the last 7 days</div>
                <div class="stat-tile"><span class="stat-tile__n"><?= e($month) ?></span> active in the last 30 days</div>
                <div class="stat-tile"><span class="stat-tile__n"><?= e($r['rechecks']) ?></span> re-checks waiting for the tutor</div>
            </div>
            <section class="card section-card" id="needs">
                <h2 class="h3">What SMART Circle needs from the school</h2>
                <?php if ($head['needs'] === []): ?><p>✓ Nothing right now. Thank you: the topics are up to date.</p>
                <?php else: ?><ul><?php foreach ($head['needs'] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?></ul><?php endif; ?>
                <details><summary>Read the message for staff</summary><p class="prewrap"><?= e($head['message']) ?></p></details>
                <p><a class="btn btn--small btn--green" href="<?= e($head['whatsapp']) ?>" target="_blank" rel="noopener">Share with staff on WhatsApp</a></p>
            </section>
            <?php if (count($r['active']) > 1): ?>
                <section class="card section-card"><h2 class="h3">Taking part</h2>
                    <div class="table-wrap"><table class="table table--all"><thead><tr><th scope="col">Form</th><th scope="col">Students</th><th scope="col">Last 7 days</th><th scope="col">Last 30 days</th></tr></thead>
                        <tbody><?php foreach ($r['active'] as $f => $a): ?><tr><th scope="row">Form <?= e($f) ?></th><td><?= e($a['students']) ?></td><td><?= e($a['week']) ?></td><td><?= e($a['month']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
            <?php endif; ?>
            <?= $view->partial('progress_report', ['rows' => $r['rows'], 'classes' => $r['classes'], 'subjects' => array_keys($head['names']), 'names' => $head['names'], 'min' => $head['min']]) ?>
            <p><a class="btn" href="/school/summary">Print or save the school summary</a></p>
        <?php endif; ?>
    </div>
</section>
