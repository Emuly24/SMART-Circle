<?php
/**
 * THE booklet of a note: the one template for the page to print and for the PDF (BookletPdf reads this HTML).
 * Keep to the elements and the bk- classes that BookletPdf knows; a unit test checks that it knows them all.
 * @var array<string, mixed> $note
 * @var array<string, string> $names
 * @var list<array<string, mixed>> $blocks text and pictures only, never the exercises
 * @var array{objectives: list<string>, dedication: string, authors: string} $details
 * @var bool $forStudents only admitted students can open it
 * @var string $imageBase
 * @var string $siteUrl
 * @var string $site the address in words
 * @var string|null $qr SVG path of the code for $siteUrl
 * @var int $qrSize
 * @var string|null $whatsapp WhatsApp link
 * @var array<string, mixed>|null $approval
 */
use SmartCircle\Presentation\View\NoteMarkup;
use SmartCircle\Support\Identity;

$texts = array_column(array_filter($blocks, static fn (array $b): bool => $b['type'] === 'text'), 'body', 'id');
$contents = NoteMarkup::contents(array_combine(array_map(static fn (int $i): string => 's' . $i, array_keys($texts)), array_map('strval', $texts)));
$subject = $names[$note['subject']] ?? '';
$plain = static fn (string $s): string => NoteMarkup::inline((string) preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', $s));
$date = static fn (string $d): string => date('j F Y', (int) strtotime($d));
?>
<article class="booklet booklet--<?= e($note['subject']) ?>">
    <section class="bk-page bk-cover" data-page="cover">
        <svg class="bk-cover__pattern" viewBox="0 0 120 120" aria-hidden="true">
            <g fill="none" stroke-linecap="round" stroke-width="9.4">
                <path class="bk-pale-blue" d="M66.9 10.92A49.56 49.56 0 0 1 109.08 53.1"/><path class="bk-pale-green" d="M109.08 66.9A49.56 49.56 0 0 1 66.9 109.08"/>
                <path class="bk-pale-blue" d="M53.1 109.08A49.56 49.56 0 0 1 10.92 66.9"/><path class="bk-pale-green" d="M10.92 53.1A49.56 49.56 0 0 1 53.1 10.92"/>
            </g>
            <g fill="none" stroke-width="1.2" class="bk-pale-line">
                <ellipse cx="60" cy="60" rx="33" ry="13" transform="rotate(-32 60 60)"/><ellipse cx="60" cy="60" rx="33" ry="13" transform="rotate(32 60 60)"/>
                <circle cx="60" cy="60" r="38"/>
            </g>
            <circle class="bk-amber-fill" cx="60" cy="60" r="5"/>
        </svg>
        <img class="bk-cover__logo" src="<?= e($asset('brand/logo-horizontal.svg')) ?>" alt="SMART Circle">
        <div class="bk-cover__main">
            <p class="bk-cover__kind"><?= e($subject) ?> · Form <?= e($note['form']) ?></p>
            <h1 class="bk-cover__title"><?= e($note['title']) ?></h1>
            <?php if (trim((string) ($note['summary'] ?? '')) !== ''): ?><p class="bk-cover__lead"><?= $plain((string) $note['summary']) ?></p><?php endif; ?>
        </div>
        <div class="bk-cover__facts">
            <p class="bk-fact"><strong>Topic</strong> <?= e($note['topic_title']) ?></p>
            <p class="bk-fact"><strong>Written by</strong> <?= e($details['authors']) ?></p>
            <?php if ($approval !== null): ?><p class="bk-fact"><strong>Checked by</strong> <?= e($approval['reviewer_name']) ?></p><?php endif; ?>
            <?php if ($forStudents): ?><p class="bk-fact"><strong>For</strong> SMART Circle students</p><?php endif; ?>
        </div>
        <p class="bk-cover__foot">Understand it. Apply it.</p>
    </section>

    <section class="bk-page" data-page="about">
        <h2>Who we are</h2>
        <p class="bk-lead">SMART Circle is free support for students in Forms 1 to 4: Student Mentorship, Academic Readiness and Technology. Every lesson answers two questions: why does this matter, and where is it used in real life?</p>
        <h3>Our vision</h3>
        <p><?= e(Identity::VISION) ?></p>
        <h3>Our values</h3>
        <ul>
            <?php foreach (['understand', 'apply', 'honesty', 'respect', 'service'] as $k): ?><li><strong><?= e(Identity::VALUES[$k][0]) ?>.</strong> <?= e(Identity::VALUES[$k][1]) ?></li><?php endforeach; ?>
        </ul>
        <div class="bk-invite">
            <?php if ($qr !== null): ?><svg class="bk-qr" viewBox="-4 -4 <?= e($qrSize + 8) ?> <?= e($qrSize + 8) ?>" role="img" aria-label="Code that opens <?= e($site) ?>"><path class="bk-ink-fill" d="<?= e($qr) ?>"/></svg><?php endif; ?>
            <p class="bk-invite__title">You are invited</p>
            <p>Learn more or join at <a href="<?= e($siteUrl) ?>"><?= e($site) ?></a>, or download the app when it is available. It costs nothing, now or later.</p>
            <?php if ($qr !== null): ?><p class="bk-small">Point the camera of a phone at the square to open the website.</p><?php endif; ?>
        </div>
        <?php if ($forStudents): ?><p class="bk-small">This booklet is for SMART Circle students. Use it well, and help a classmate to understand it too.</p><?php endif; ?>
    </section>

    <?php if ($details['dedication'] !== '' || $details['objectives'] !== [] || $contents !== []): ?>
    <section class="bk-page" data-page="start">
        <?php if ($details['dedication'] !== ''): ?><p class="bk-dedication"><?= e($details['dedication']) ?></p><?php endif; ?>
        <?php if ($details['objectives'] !== []): ?>
            <h2>What you will learn</h2>
            <p>When you have worked through this booklet, you can:</p>
            <ul class="bk-goals"><?php foreach ($details['objectives'] as $o): ?><li><?= $plain($o) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <?php if ($contents !== []): ?>
            <h2>Contents</h2>
            <ol class="bk-toc"><?php foreach ($contents as $c): ?><li class="bk-toc__<?= e($c['level']) ?>"><a href="#<?= e($c['id']) ?>"><?= $c['html'] ?></a></li><?php endforeach; ?></ol>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="bk-page" data-page="text">
        <?php foreach ($blocks as $b): $bid = (int) $b['id']; ?>
            <?php if ($b['type'] === 'text'): ?>
                <div class="note-prose"><?= NoteMarkup::openAnswers(NoteMarkup::render((string) $b['body'], 's' . $bid)) ?></div>
            <?php else: ?>
                <?= $view->partial('note_figure', ['b' => $b, 'src' => $imageBase . $bid, 'eager' => true]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
        <?= $view->partial('note_tables', ['texts' => $texts]) ?>
    </section>

    <section class="bk-page" data-page="back">
        <h2>You have reached the end. Well done!</h2>
        <?php if ($details['objectives'] !== []): ?>
            <p>Now close the booklet and see whether you can do each of these without looking. Explain them to a friend, a brother or sister, or yourself.</p>
            <ul class="bk-goals"><?php foreach ($details['objectives'] as $o): ?><li><?= $plain($o) ?></li><?php endforeach; ?></ul>
            <p>Something not clear yet? That is how learning feels. Read that part again tomorrow, or ask.</p>
        <?php else: ?>
            <p>Now close the booklet and explain what you have read to a friend, a brother or sister, or yourself.</p>
        <?php endif; ?>
        <div class="bk-invite">
            <p class="bk-invite__title">Learn with us</p>
            <p>Students in Forms 1 to 4 can apply at <a href="<?= e($siteUrl) ?>/apply"><?= e($site) ?>/apply</a> for recorded lessons, exercises with encouraging feedback and help from a tutor. More free booklets are in the library on the same website.</p>
            <?php if ($whatsapp !== null): ?><p>Join us on WhatsApp: <a href="<?= e($whatsapp) ?>"><?= e((string) preg_replace('#^https?://#', '', $whatsapp)) ?></a></p><?php endif; ?>
        </div>
        <?php if ($approval !== null): ?>
            <div class="bk-approval">
                <p><strong>Checked by a qualified teacher:</strong> <?= e($approval['reviewer_name']) ?><?= $approval['school_name'] ? ', ' . e($approval['school_name']) : '' ?>, <?= e($date((string) $approval['created_at'])) ?></p>
                <?php if ($approval['signature_path'] !== null): ?><img class="bk-signature" src="/reviews/<?= e($approval['id']) ?>/signature" alt="Signature of <?= e($approval['reviewer_name']) ?>"><?php endif; ?>
            </div>
        <?php endif; ?>
        <p class="bk-small">Written by <?= e($details['authors']) ?> for SMART Circle. Last changed on <?= e($date((string) $note['updated_at'])) ?>. <?= $forStudents ? "" : "You may print and share this booklet freely, as it is." ?></p>
        <p class="bk-thanks">Thank you for learning with us.</p>
    </section>
</article>
