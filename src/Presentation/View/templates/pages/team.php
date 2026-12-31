<?php
/**
 * @var list<array{id: int, name: string, role: string, subjects: list<string>, bio: string, photo: bool, initials: string, founder: bool}> $members
 * @var array{partners: int, schools: int, students: int, guardians: int} $circle
 * @var string|null $whatsapp
 */
$sitePhoto = isset($siteAssets) ? $siteAssets()['photo'] : null;
?>
<section class="hero hero--team">
    <div class="container narrow-wide">
        <p class="eyebrow">Our team</p>
        <h1>The people behind SMART Circle</h1>
        <p class="lead">Volunteers who teach for free, with teachers, schools and guardians beside them. Every lesson,
            note and exercise on this site is made by someone below, and checked against what schools have really taught.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 class="section-title">Tutors</h2>
        <ul class="team-grid">
            <?php foreach ($members as $m): ?>
                <li class="team-card<?= $m['founder'] ? ' team-card--founder' : '' ?>">
                    <div class="team-card__photo">
                        <?php if ($m['photo']): ?>
                            <img src="/team/photo/<?= e($m['id']) ?>" alt="<?= e($m['name']) ?>" width="160" height="160" loading="lazy">
                        <?php elseif ($m['founder'] && $sitePhoto !== null): ?>
                            <img src="/site/photo?v=<?= e($sitePhoto) ?>" alt="<?= e($m['name']) ?>" width="160" height="160" loading="lazy">
                        <?php else: ?>
                            <span aria-hidden="true"><?= e($m['initials']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="team-card__body">
                        <h3 class="team-card__name"><?= e($m['name']) ?></h3>
                        <p class="team-card__role"><?= e($m['role']) ?></p>
                        <?php if ($m['bio'] !== ''): ?><p class="team-card__bio"><?= nl2br(e($m['bio'])) ?></p><?php endif; ?>
                        <ul class="team-card__subjects" aria-label="Subjects">
                            <?php foreach ($m['subjects'] as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                </li>
            <?php endforeach; ?>
            <li class="team-card team-card--open">
                <div class="team-card__photo team-card__photo--open"><span aria-hidden="true">+</span></div>
                <div class="team-card__body">
                    <h3 class="team-card__name">This place is for you</h3>
                    <p class="team-card__role">Volunteer tutor or partner teacher</p>
                    <p class="team-card__bio">Teachers, students at college and friends who love a subject and want young people to understand it: there is room in the circle.</p>
                    <a class="btn btn--small" href="#join">Teach with us</a>
                </div>
            </li>
        </ul>
    </div>
</section>

<section class="section section--mist">
    <div class="container">
        <h2 class="section-title">The wider circle</h2>
        <p class="lead team-lead">No one carries SMART Circle alone. These people make it work every day.</p>
        <ul class="team-circle">
            <li><span class="team-circle__num"><?= e($circle['partners']) ?></span><span class="team-circle__label">Partner teachers</span><span class="team-circle__what">tell us what their classes have covered and check our notes</span></li>
            <li><span class="team-circle__num"><?= e($circle['schools']) ?></span><span class="team-circle__label">Schools</span><span class="team-circle__what">share their calendars and what they have taught</span></li>
            <li><span class="team-circle__num"><?= e($circle['guardians']) ?></span><span class="team-circle__label">Guardians</span><span class="team-circle__what">have confirmed and stand behind their children</span></li>
            <li><span class="team-circle__num"><?= e($circle['students']) ?></span><span class="team-circle__label">Students</span><span class="team-circle__what">ask honest questions and help each other</span></li>
        </ul>
    </div>
</section>

<section class="section" id="join">
    <div class="container team-join">
        <div>
            <p class="eyebrow">Join us</p>
            <h2>Teach with us</h2>
            <p>We are looking for people with the same heart: school teachers who want their students to succeed, and
                volunteer tutors who love Mathematics, Physics, Chemistry, Biology,
                Agriculture or English grammar.</p>
            <ul class="team-join__list">
                <li><strong>Partner teachers</strong> share what their classes have covered, check notes and suggest questions. It takes minutes a week.</li>
                <li><strong>Volunteer tutors</strong> record short lessons on a tablet or phone, write notes and mark work in the subjects they choose.</li>
                <li>Everyone agrees to our principles: free, honest, encouraging, and no favours of any kind.</li>
                <li>You receive a signed certificate of contribution, and the joy of seeing young people understand.</li>
            </ul>
        </div>
        <div class="card team-join__card">
            <h3 class="h4">Get in touch</h3>
            <p>Tell us your name, your subject and your school (if you teach at one). We will send you an invitation letter and a setup code.</p>
            <div class="team-join__actions">
                <?php if (!empty($contactEmail)): ?><a class="btn btn--small" href="mailto:<?= e($contactEmail) ?>?subject=<?= e(rawurlencode('I would like to teach with SMART Circle')) ?>">Email <?= e($contactEmail) ?></a><?php endif; ?>
                <?php if ($whatsapp !== null): ?><a class="btn btn--small btn--green" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener">WhatsApp us</a><?php endif; ?>
            </div>
            <p class="muted"><a href="/about">Read our story</a> · <a href="/safeguarding">How we keep students safe</a></p>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container narrow-wide">
        <?= $view->partial('share_buttons', ['shareUrl' => $shareLink('/team'), 'shareText' => 'Meet the SMART Circle team: free support for Form 1–4 students in Malawi. There is room for you too.', 'label' => 'Share this page']) ?>
    </div>
</section>
