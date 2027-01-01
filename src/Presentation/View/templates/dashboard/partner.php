<?php
/**
 * @var \SmartCircle\Presentation\Http\Context $ctx
 * @var array<string, mixed>|null $summary
 * @var array<string, mixed>|null $calendar
 */
$user = $ctx->user() ?? [];
?>
<section class="section">
    <div class="container narrow-wide">
        <p class="eyebrow">School partner</p>
        <?= $view->partial('greeting', ['greeting' => $greeting ?? null, 'hello' => 'Welcome, ' . explode(' ', (string) ($user['full_name'] ?? ''))[0], 'line' => '', 'keep' => true]) ?>
        <?php if ($calendar !== null): ?><?= $view->partial('term_strip', ['today' => $calendar['today']]) ?><?php endif; ?>
        <?php if ($summary === null): ?>
            <p class="lead">Your account is not linked to a school yet. Please contact the tutor.</p>
        <?php else:
            $p = $summary['partner'];
            $total = array_sum($summary['students']); ?>
            <p class="lead">
                Thank you for supporting <?= e($p['school_name']) ?>’s students.
                <?= e($total) ?> of your students <?= $total === 1 ? 'is' : 'are' ?> in SMART Circle.
                Lessons follow what your school has taught, so your reports keep everyone on the same page.
            </p>
            <?= $view->partial('school_overview', [
                'scope' => ['id' => (int) $p['school_id'], 'school' => ['name' => $p['school_name']], 'subjects' => $p['subject_list'], 'base' => '/partner', 'isTutor' => false],
                'progress' => $summary['progress'],
                'top' => $summary['top'],
                'bookCount' => $summary['books'],
                'fresh' => $summary['fresh'],
                'names' => \SmartCircle\Support\Subjects::NAMES,
            ]) ?>
            <?php if ($summary['letters'] !== []): ?>
                <p class="note">Your invitation letter: <a href="/letters/<?= e($summary['letters'][0]['code']) ?>">open and print</a>.</p>
            <?php endif; ?>
        <?php endif; ?>
        <?php $work = $summary['work'] ?? null; foreach ($work['invitations'] ?? [] as $i): ?>
            <div class="card section-card" id="guest"><h2 class="h3">Would you present a lesson?</h2>
                <p><strong><?= e($i['title']) ?></strong> <span class="muted">(Form <?= e($i['form']) ?> <?= e(\SmartCircle\Support\Subjects::NAMES[$i['subject']] ?? '') ?>)</span>, recorded on the board by <?= e(date('j F Y', (int) strtotime((string) $i['until_day']))) ?>.</p>
                <?php if ($i['note']): ?><blockquote><?= e($i['note']) ?></blockquote><?php endif; ?>
                <form method="post" action="/partner/invitations/<?= e($i['id']) ?>" class="form"><?= $csrf->field() ?>
                    <label class="field"><span class="field__label">A word to the tutor <span class="muted">(optional)</span></span><input type="text" name="reply" maxlength="500"></label>
                    <div class="form-actions decision__buttons"><button type="submit" name="decision" value="accept" class="btn btn--small btn--green">Yes, I will</button><button type="submit" name="decision" value="decline" class="btn btn--small btn--ghost">Not this time</button></div></form></div>
        <?php endforeach; ?>
        <?php if (($work['waiting'] ?? 0) > 0): ?><a class="card section-card community-card" href="/partner/reviews"><span><strong><?= e($work['waiting']) ?> set<?= $work['waiting'] === 1 ? '' : 's' ?> of notes wait<?= $work['waiting'] === 1 ? 's' : '' ?> for your check</strong><br><span class="muted">Read, comment, approve or ask for changes.</span></span></a><?php endif; ?>
        <?php if (!empty($work['comments'])): ?>
            <div class="card section-card"><h2 class="h3">My comments on notes</h2><ul class="timeline"><?php foreach ($work['comments'] as $c): ?>
                <li><a href="/partner/reviews/<?= e($c['note_id']) ?>#comments"><?= e($c['title']) ?></a>: “<?= e(mb_strimwidth((string) $c['body'], 0, 70, '…')) ?>” <span class="muted"><?= (int) $c['answers'] > 0 ? e($c['answers']) . ' answer' . ((int) $c['answers'] === 1 ? '' : 's') : 'no answer yet' ?></span></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?php if (($work['classes'] ?? null) !== null): ?>
            <div class="card section-card"><h2 class="h3">My classes</h2>
                <?php if ($work['classes'] === []): ?><p>Do your classes move at different speeds? <a href="/partner/classes">Add your classes</a> and tick topics for each one.</p>
                <?php else: ?><ul class="timeline"><?php foreach ($work['classes'] as $c): ?><li><a href="/partner/classes/<?= e($c['id']) ?>">Form <?= e($c['form']) ?> <?= e($c['name']) ?></a> <span class="muted">· <?= e($c['students']) ?> student<?= (int) $c['students'] === 1 ? '' : 's' ?> · tick what you covered this week</span></li><?php endforeach; ?></ul><?php endif; ?></div>
        <?php endif; ?>
        <div class="card-stack"<?= !empty($cardsOn) ? ' data-cards' : '' ?>>
        <?php if ($summary !== null): ?><a class="card section-card community-card" href="/partner/progress"><span><strong>How our students are doing</strong><br><span class="muted">Lessons watched, practice and marked work in your subjects, for the group.</span></span></a><?php endif; ?>
        <?php if (!empty($partnerSyllabus) && $summary !== null): ?><a class="card section-card community-card" href="/partner/topics"><span><strong>Syllabus topics, and ask for a lesson</strong><br><span class="muted">Correct the topic list in your subjects, or ask for a lesson your class needs.</span></span></a><?php endif; ?>
        <?php if ($ctx->isGuestTeacher()): ?>
            <a class="card section-card community-card" href="/studio/lab"><span><strong>Record a lesson</strong><br><span class="muted">You are a guest tutor. Record on the board, then send the lesson to the tutor, who publishes it with your name. <span class="nowrap">See <u>My lessons</u>.</span></span></span></a>
        <?php endif; ?>
        <?php if ($alumniBridge && $summary !== null): ?><a class="card section-card community-card" href="/alumni/guides"><span><strong>After Form 4: the Alumni Bridge</strong><br><span class="muted">Check guides about applying, answer questions, and choose alumni stories for students.</span></span></a><?php endif; ?>
        <a class="card section-card community-card" href="/partner/questions">
            <span><strong>Suggest questions</strong><br><span class="muted">Exercise and exam questions in your subjects. Good ones join the question bank with your name.</span></span>
        </a>
        <a class="card section-card community-card" href="/partner/reviews">
            <span><strong>Check notes and sign them</strong><br><span class="muted">Read the tutor’s notes in your subjects. Approve them with your signature, or suggest changes.</span></span>
        </a>
        <a class="card section-card community-card" href="/partner/contribute">
            <span><strong>Help keep SMART Circle accurate</strong><br><span class="muted">Confirm your school’s calendar, share your syllabus or scheme of work, and suggest missing topics.</span></span>
        </a>
        </div>
        <?= $view->partial('community') ?>
    </div>
</section>
<?php if (!empty($cardsOn)): ?><script type="module" src="<?= e($asset('js/home/dashboard.js')) ?>"></script><?php endif; ?>
