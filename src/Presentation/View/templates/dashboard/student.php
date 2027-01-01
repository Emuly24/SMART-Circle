<?php
/**
 * @var \SmartCircle\Presentation\Http\Context $ctx
 * @var array<string, mixed>|null $pledge
 * @var list<array<string, mixed>> $feedback
 * @var array<string, mixed>|null $calendar
 * @var list<array<string, mixed>> $rooms
 * @var array<string, mixed> $learning
 */
$user = $ctx->user() ?? [];
?>
<section class="section">
    <div class="container">
        <?= $view->partial('greeting', ['greeting' => $greeting ?? null, 'hello' => 'Hello, ' . explode(' ', (string) ($user['full_name'] ?? ''))[0], 'line' => 'Your lessons, topic requests, exams and assignments.']) ?>
        <?php if ($calendar !== null): ?><?= $view->partial('term_strip', ['today' => $calendar['today'], 'maneb' => $calendar['maneb']]) ?><?php endif; ?>
        <?php if (!empty($calendar['revision'])): $rv = $calendar['revision']; ?>
            <a class="card section-card revision-banner" href="/revision">
                <strong>MANEB revision is open<?= $rv['days'] > 0 ? ': ' . e($rv['days']) . ' day' . ($rv['days'] === 1 ? '' : 's') . ' to go' : '' ?>.</strong>
                Every Form <?= e(implode(' and Form ', $rv['forms'])) ?> topic is open to you now. See your revision plan →
            </a>
        <?php endif; ?>
        <?php if (!empty($learning['ask_feedback'])): ?>
            <a class="card section-card community-card" href="/feedback"><span><strong>How are the lessons going?</strong><br><span class="muted">Three quick, anonymous questions. Your answers help make the lessons better.</span></span></a>
        <?php endif; ?>
        <?= $view->partial('room_card', ['rooms' => $rooms ?? [], 'role' => 'student']) ?>
        <?php if ($feedback !== []): ?>
            <div class="card section-card recent-feedback">
                <h2 class="h3">Your latest feedback</h2>
                <ul>
                    <?php foreach ($feedback as $f): $fs = \SmartCircle\Application\Assessments\Feedback::status((float) $f['score'], (float) $f['max_score']); [$sym] = \SmartCircle\Application\Assessments\Feedback::STATUSES[$fs]; ?>
                        <li><a href="/assessments/<?= e($f['assessment_id']) ?>/result"><span class="fb fb--<?= e($fs) ?>" title="<?= e(\SmartCircle\Application\Assessments\Feedback::STATUSES[$fs][1]) ?>"><?= \SmartCircle\Presentation\View\Icons::feedback($fs) ?></span>
                            <?= e($f['assessment_title']) ?></a> <span class="muted"><?= e(\SmartCircle\Application\Assessments\AssessmentService::fmt((float) $f['score'])) ?> / <?= e(\SmartCircle\Application\Assessments\AssessmentService::fmt((float) $f['max_score'])) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (!empty($pledge['document_code'])): ?>
            <p class="note">Your pledge, signed <?= e(date('j M Y', (int) strtotime((string) $pledge['accepted_at']))) ?>: <a href="/letters/<?= e($pledge['document_code']) ?>">open and print your certificate</a>.</p>
        <?php endif; ?>
        <div class="tile-grid"<?= !empty($cardsOn) ? ' data-cards' : '' ?>>
            <a class="tile tile--link" href="/lessons"><h2>Lessons</h2><p>Replay recorded lessons as many times as you need.</p><span class="tag tag--ready">Watch</span></a>
            <a class="tile tile--link" href="/topics"><h2>Topics</h2><p>Stuck on a topic your school has taught? Ask for a lesson on it.</p><span class="tag tag--ready">Ask for help</span></a>
            <a class="tile tile--link" href="/notes"><h2>Notes &amp; slides</h2><p>Read at your own pace; each exercise opens the next part.</p><span class="tag tag--ready">Read</span></a>
            <a class="tile tile--link" href="/assessments"><h2>Exams &amp; assignments</h2><p>Tests on topics your school has taught, with marks and comments.</p><span class="tag tag--ready">Open</span></a>
            <a class="tile tile--link" href="/journey"><h2>My journey</h2><p>Where you started, how far you have come, and your next step.</p><span class="tag tag--ready">Look back</span></a>
            <a class="tile tile--link" href="/grades"><h2>My grades</h2><p>Your term grade in each subject, and your term reports.</p><span class="tag tag--ready">See grades</span></a>
            <a class="tile tile--link" href="/playground"><h2>Playground</h2><p>Learn by doing: questions with hints, worked samples, practicals and games on topics your school has taught.</p><span class="tag tag--ready">Practise</span></a>
            <a class="tile tile--link" href="/quick5"><h2>Quick 5</h2><p>Five quick questions a week on topics you have met. Keep your streak going.</p><span class="tag tag--ready">Start</span></a>
            <a class="tile tile--link" href="/english"><h2>English words</h2><p>Idioms, phrasal verbs, tenses, question tags and more, with a playground to practise.</p><span class="tag tag--ready">Explore</span></a>
            <a class="tile tile--link" href="/english/writing"><h2>Writing studio</h2><p>Letters, speeches, reports and stories, one part at a time. Your teacher can read them.</p><span class="tag tag--ready">Write</span></a>
            <a class="tile tile--link" href="/office-hours"><h2>Office hours</h2><p>Book a call with the tutor when you are stuck.</p><span class="tag tag--ready">Book</span></a>
            <?php if (($calendar['form'] ?? 0) >= 2): ?><a class="tile tile--link" href="/results/mine"><h2>MANEB results</h2><p>Share your results when they come out, and help those coming after you.</p><span class="tag tag--ready">Open</span></a><?php endif; ?>
            <?php if (($calendar['form'] ?? 0) >= 3 && $alumniBridge): ?><a class="tile tile--link" href="/alumni/questions"><h2>After Form 4</h2><p>Ask alumni about applications, loans and courses, and read checked guides.</p><span class="tag tag--ready">Ask</span></a><?php endif; ?>
            <?php if (($calendar['form'] ?? 0) >= 3): ?><a class="tile tile--link" href="/alumni/community"><h2>From our alumni</h2><p>Stories and opportunities from students who went before you.</p><span class="tag tag--ready">Read</span></a><?php endif; ?>
            <a class="tile tile--link" href="/messages"><h2>Messages</h2><p>Write to the tutor and read announcements.</p><span class="tag tag--ready">Open</span></a>
            <a class="tile tile--link" href="/support"><h2>Talk privately</h2><p>Something affecting your studies? A private, kept room with the tutor.</p><span class="tag tag--ready">Open</span></a>
            <a class="tile tile--link" href="/notifications"><h2>Notifications</h2><p>Find out when a lesson you asked for is planned or ready.</p><span class="tag tag--ready">Open</span></a>
        </div>
        <?php if (!empty($bridge['story'])): $s = $bridge['story']; ?>
            <aside class="card section-card story-nudge" aria-label="From our alumni"><p class="eyebrow">Someone who was where you are</p><p><strong><?= e($s['headline']) ?></strong></p><p><?= e(mb_strimwidth((string) $s['now_text'], 0, 200, '…')) ?></p><p class="muted"><?= e(explode(' ', (string) $s['full_name'])[0]) ?>, SMART Circle alumni · <a href="/alumni/stories">Read the whole story</a></p></aside>
        <?php endif; ?>
        <?= $view->partial('community') ?>
    </div>
</section>
<?php if (!empty($cardsOn)): ?><script type="module" src="<?= e($asset('js/home/dashboard.js')) ?>"></script><?php endif; ?>
