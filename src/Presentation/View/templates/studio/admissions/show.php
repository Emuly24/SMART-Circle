<?php
/**
 * @var array<string, mixed> $app
 * @var list<array<string, mixed>> $answers
 * @var array<string, string> $went subject => got_it | partly | not_yet
 * @var array<string, array{covered: list<string>, not: list<string>}> $covered
 * @var list<array<string, mixed>> $letters
 * @var bool $hasSeat
 * @var array<string, string> $subjects
 * @var array<string, string> $tracks
 * @var array<string, string> $devices
 * @var array<string, string> $dataAccess
 * @var string|null $setupCode
 * @var string $whatsappText the message for this decision, ready to send
 * @var bool $byEmail the letter and code go by email
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Presentation\View\Icons;
use SmartCircle\Support\PhoneNumber;
use SmartCircle\Support\Subjects;

$names = static fn (string $csv): string => Subjects::names(array_values(array_filter(explode(',', $csv))));
$statusLabels = ['submitted' => 'To review', 'shortlisted' => 'Shortlisted', 'admitted' => 'Admitted', 'waitlisted' => 'Waiting list', 'declined' => 'Declined', 'withdrawn' => 'Withdrawn'];
$first = explode(' ', (string) $app['full_name'])[0];
$waPhone = ltrim((string) $app['phone'], '+');
$waLink = 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($whatsappText);
?>
<section class="section">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/admissions">Admissions</a></p>
        <h1><?= e($app['full_name']) ?></h1>
        <p class="lead">
            <span class="status status--<?= e($app['status']) ?>"><?= e($statusLabels[$app['status']] ?? $app['status']) ?></span>
            <span class="muted">· <?= e($app['reference']) ?> · applied <?= e(date('j M Y', strtotime((string) $app['created_at']))) ?><?= $app['source'] === 'paper' ? ' · paper' : '' ?></span>
        </p>

        <?php if ($setupCode !== null): ?>
            <div class="card setup-code">
                <h2>Setup code for <?= e($first) ?></h2>
                <p class="reference"><?= e(implode(' ', str_split($setupCode, 4))) ?></p>
                <p><?= $byEmail ? 'It is on its way by email with the letter. You can also send it on WhatsApp.' : 'Send it with the letter on WhatsApp.' ?> It works for 14 days. They open <strong>Set up my account</strong>, enter their phone number and this code, then choose a password.</p>
                <div class="setup-code__actions">
                    <a class="btn btn--green" href="<?= e($waLink) ?>" target="_blank" rel="noopener">Send on WhatsApp</a>
                    <?php if (!empty($app['email'])): ?>
                        <form method="post" action="/studio/admissions/<?= e($app['id']) ?>/code/email"><?= $csrf->field() ?><input type="hidden" name="to" value="student"><button class="btn btn--small" type="submit">Email it<?= $byEmail ? ' again' : '' ?> to <?= e($first) ?> (<?= e($app['email']) ?>)</button></form>
                    <?php endif; ?>
                    <?php if (!empty($app['guardian_email'])): ?>
                        <form method="post" action="/studio/admissions/<?= e($app['id']) ?>/code/email"><?= $csrf->field() ?><input type="hidden" name="to" value="guardian"><button class="btn btn--small btn--ghost" type="submit">Email it to <?= e($app['guardian_name'] ?: 'the guardian') ?> (<?= e($app['guardian_email']) ?>)</button></form>
                    <?php endif; ?>
                    <form method="post" action="/studio/admissions/<?= e($app['id']) ?>/code/hide"><?= $csrf->field() ?><button class="btn btn--ghost btn--small" type="submit">I have sent it, hide the code</button></form>
                </div>
            </div>
        <?php endif; ?>

        <?php if (in_array($app['status'], ['waitlisted', 'declined'], true)): ?>
            <p class="note"><?= $byEmail ? 'The letter is on its way by email.' : 'The letter goes on WhatsApp.' ?>
                <a class="btn btn--small<?= $byEmail ? ' btn--ghost' : ' btn--green' ?>" href="<?= e($waLink) ?>" target="_blank" rel="noopener noreferrer">Send the letter on WhatsApp</a></p>
        <?php endif; ?>
        <?php if ($app['status'] === 'admitted' && !empty($app['user_id'])): ?>
            <p class="note">Next: <a href="/studio/guardians/<?= e($app['user_id']) ?>">send the welcome message to <?= e($app['guardian_name']) ?></a> in <?= e(\SmartCircle\Application\Guardians\GuardianMessages::LANGUAGES[$app['guardian_language'] ?? 'en'] ?? 'English') ?>, so they can confirm and support <?= e($first) ?>.</p>
        <?php endif; ?>

        <div class="detail-grid">
            <div class="card">
                <h2>Student</h2>
                <dl class="facts">
                    <dt>Form</dt><dd>Form <?= e($app['form']) ?> · <?= e($tracks[$app['track']] ?? $app['track']) ?></dd>
                    <dt>Gender</dt><dd><?= $app['gender'] === 'female' ? 'Girl' : 'Boy' ?></dd>
                    <dt>School</dt><dd><?= e($app['school_name'] ?? '') ?>, <?= e($app['district'] ?? '') ?></dd>
                    <dt>Phone</dt><dd><?= e(PhoneNumber::display((string) $app['phone'])) ?></dd>
                    <?php if ($app['email']): ?><dt>Email</dt><dd><?= e($app['email']) ?></dd><?php endif; ?>
                    <dt>Takes</dt><dd><?= e($names((string) $app['subjects_taken'])) ?></dd>
                    <dt>Wants help in</dt><dd><?= e($names((string) $app['help_subjects'])) ?></dd>
                    <dt>Device / data</dt><dd><?= e($devices[$app['device']] ?? $app['device']) ?> · <?= e($dataAccess[$app['data_access']] ?? $app['data_access']) ?></dd>
                </dl>
            </div>
            <div class="card">
                <h2>Guardian</h2>
                <dl class="facts">
                    <dt>Name</dt><dd><?= e($app['guardian_name']) ?> (<?= e($app['guardian_relationship']) ?>)</dd>
                    <dt>Phone</dt><dd><?= e(PhoneNumber::display((string) $app['guardian_phone'])) ?></dd>
                    <?php if (!empty($app['guardian_whatsapp'])): ?><dt>WhatsApp</dt><dd><?= e(PhoneNumber::display((string) $app['guardian_whatsapp'])) ?></dd><?php endif; ?>
                    <?php if (!empty($app['guardian_email'])): ?><dt>Email</dt><dd><?= e($app['guardian_email']) ?></dd><?php endif; ?>
                    <dt>Language</dt><dd><?= e(\SmartCircle\Application\Guardians\GuardianMessages::LANGUAGES[$app['guardian_language'] ?? 'en'] ?? 'English') ?></dd>
                    <dt>Contact OK</dt><dd><?= $app['guardian_consent_at'] ? 'Student confirmed the details ' . e(date('j M Y', strtotime((string) $app['guardian_consent_at']))) : 'Missing' ?></dd>
                </dl>
                <h2>School report</h2>
                <?php if ($app['report_path']): ?>
                    <p><a class="btn btn--small btn--ghost" href="/studio/admissions/<?= e($app['id']) ?>/report" target="_blank" rel="noopener">Open the report</a></p>
                <?php else: ?>
                    <p class="muted">No report uploaded.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php $survey = \SmartCircle\Application\Admissions\Questionnaire::summary(json_decode((string) ($app['answers'] ?? ''), true) ?: []); ?>
        <?php if ($survey['rows'] !== []): ?>
            <div class="card">
                <h2>Goals and habits</h2>
                <p class="signal-summary">
                    <span class="signal signal--growth"><?= e($survey['counts']['growth']) ?> growth-minded</span>
                    <span class="signal signal--neutral"><?= e($survey['counts']['neutral']) ?> neutral</span>
                    <span class="signal signal--concern"><?= e($survey['counts']['concern']) ?> worth a conversation</span>
                </p>
                <p class="note">Signals help you choose follow-up questions. They never decide an application on their own.</p>
                <dl class="survey">
                    <?php foreach ($survey['rows'] as $row): ?>
                        <dt><?= e($row['label']) ?></dt>
                        <dd class="survey__answer survey__answer--<?= e($row['signal']) ?>"><?= nl2br(e($row['answer'])) ?></dd>
                    <?php endforeach; ?>
                </dl>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Why they want to join</h2>
            <p><?= nl2br(e($app['motivation'])) ?></p>
            <?php if ($app['struggling_topics']): ?>
                <h2>Topics they struggle with</h2>
                <p><?= nl2br(e($app['struggling_topics'])) ?></p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Entry quiz <?= (int) $app['quiz_total'] > 0 ? '· ' . e($app['quiz_score']) . ' / ' . e($app['quiz_total']) : '' ?></h2>
            <?php if ($app['quiz_finished_at'] === null): ?>
                <p class="muted"><?= $answers === [] ? 'Not taken yet.' : 'Started, not finished.' ?></p>
            <?php elseif ($answers === []): ?>
                <p class="muted">There were no questions yet on what their class has covered. <a href="/studio/quiz">Add or approve more questions</a>.</p>
            <?php else: ?>
                <?= $view->partial('quiz_words', ['went' => $went]) ?>
                <ol class="quiz-review">
                    <?php foreach ($answers as $a): $ok = (bool) $a['is_correct']; ?>
                        <li>
                            <span class="badge badge--<?= e($a['subject']) ?>"><?= e($subjects[$a['subject']] ?? '') ?></span>
                            <span class="fb fb--<?= $ok ? 'got_it' : 'not_yet' ?>"><?= Icons::feedback($ok ? 'got_it' : 'not_yet') ?> <?= $ok ? 'Got it' : 'Not yet' ?></span>
                            <?php if ($a['topic_title'] !== null): ?><span class="muted"><?= e($a['topic_title']) ?></span><?php endif; ?>
                            <p><?= e($a['question']) ?></p>
                            <p class="muted">Answer: <strong><?= e($a['option_' . $a['correct']]) ?></strong><?php if (!$ok): ?> · They chose: <?= $a['chosen'] !== null ? e($a['option_' . $a['chosen']]) : 'nothing' ?><?php endif; ?></p>
                            <?php if (isset($drawings[(int) $a['id']])): ?><?= $view->partial('drawing', ['d' => $drawings[(int) $a['id']], 'alt' => 'Their working', 'base' => '/studio/admissions/' . $app['id'] . '/drawings/']) ?><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <?php if ($drawings !== []): ?><script type="module" src="<?= e($asset('js/drawings.js')) ?>"></script><?php endif; ?>
            <?php endif; ?>
            <?php if ($covered !== []): ?>
                <details class="covered-report">
                    <summary>What they say their class has covered</summary>
                    <?php foreach ($covered as $subject => $c): ?>
                        <h3><?= e($subjects[$subject] ?? $subject) ?></h3>
                        <p><strong>Covered:</strong> <?= $c['covered'] !== [] ? e(implode(', ', $c['covered'])) : 'nothing ticked' ?></p>
                        <?php if ($c['not'] !== []): ?><p class="muted"><strong>Not yet:</strong> <?= e(implode(', ', $c['not'])) ?></p><?php endif; ?>
                    <?php endforeach; ?>
                </details>
            <?php endif; ?>
        </div>

        <?php if ($app['status'] !== 'admitted'): ?>
            <form method="post" action="/studio/admissions/<?= e($app['id']) ?>/decision" class="card form decision">
                <?= $csrf->field() ?>
                <h2>Decision</h2>
                <?php if (!$hasSeat): ?>
                    <div class="alert alert--info">All Form <?= e($app['form']) ?> <?= $app['gender'] === 'female' ? 'girls' : 'boys' ?>' seats are taken. You can shortlist, waitlist or decline.</div>
                <?php endif; ?>
                <label class="field">
                    <span class="field__label">Private note <span class="muted">(only you see this)</span></span>
                    <textarea name="note" rows="2"><?= e($app['tutor_note'] ?? '') ?></textarea>
                </label>
                <div class="decision__buttons">
                    <button type="submit" name="decision" value="admit" class="btn btn--green" <?= $hasSeat ? '' : 'disabled' ?>>Admit</button>
                    <button type="submit" name="decision" value="shortlist" class="btn btn--ghost">Shortlist</button>
                    <button type="submit" name="decision" value="waitlist" class="btn btn--ghost">Waiting list</button>
                    <button type="submit" name="decision" value="decline" class="btn btn--danger">Decline</button>
                </div>
            </form>
        <?php else: ?>
            <div class="card">
                <h2>Student account</h2>
                <p>The account uses <?= e(PhoneNumber::display((string) $app['phone'])) ?>. If the student lost their code, make a new one.</p>
                <form method="post" action="/studio/admissions/<?= e($app['id']) ?>/code" class="js-confirm" data-confirm="Make a new setup code? The old one will stop working.">
                    <?= $csrf->field() ?>
                    <button type="submit" class="btn btn--small btn--ghost">Make a new setup code</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($letters !== []): ?>
            <div class="card">
                <h2>Letters</h2>
                <ul class="letter-list">
                    <?php foreach ($letters as $l): ?>
                        <li>
                            <a href="/letters/<?= e($l['code']) ?>" target="_blank" rel="noopener"><?= e($l['title']) ?></a>
                            <span class="muted">· <?= e($l['code']) ?> · <?= e(date('j M Y', strtotime((string) $l['issued_at']))) ?><?= $l['revoked_at'] ? ' · replaced' : '' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
