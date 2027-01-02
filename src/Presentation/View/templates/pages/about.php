<?php
use SmartCircle\Support\Identity;
?>
<section class="hero hero--about">
    <div class="container narrow-wide">
        <p class="eyebrow">About SMART Circle</p>
        <h1>School that helps you understand the world, and your place in it</h1>
        <p class="lead">
            SMART stands for <strong>Student Mentorship, Academic Readiness and Technology</strong>: free support for
            Form 1–4 students in Mathematics, Physics, Chemistry, Biology, Agriculture and English grammar.
        </p>
    </div>
</section>

<section class="section">
    <div class="container identity-grid">
        <div class="card identity-card identity-card--vision">
            <h2>Our vision</h2>
            <p><?= e(Identity::VISION) ?></p>
        </div>
        <div class="card identity-card identity-card--mission">
            <h2>Our mission</h2>
            <p><?= e(Identity::MISSION) ?></p>
        </div>
    </div>
</section>

<section class="section section--mist">
    <div class="container">
        <h2>Our values</h2>
        <ul class="values">
            <?php foreach (Identity::VALUES as $key => [$value, $meaning]): ?>
                <li class="value value--<?= e($key) ?>"><strong><?= e($value) ?></strong><span><?= e($meaning) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section">
    <div class="container story">
        <?php $photo = isset($siteAssets) ? $siteAssets()['photo'] : null; ?>
        <figure class="story__figure">
            <?php if ($photo !== null): ?><img class="story__photo story__photo--img" src="/site/photo?v=<?= e($photo) ?>" alt="Blessings Emulyn, founder of SMART Circle" width="170" height="170"><?php else: ?><div class="story__photo" aria-hidden="true"><span>BE</span></div><?php endif; ?>
            <figcaption><strong>Blessings Emulyn</strong><span>Founder</span></figcaption>
        </figure>
        <div class="story__text prose walk" data-walk=":scope > p">
            <p class="eyebrow">How SMART Circle began, and who carries it</p>
            <h2>Our story</h2>
            <p class="story__lead">SMART Circle is not one person’s project. It is a circle: students, guardians, teachers, schools and volunteers who believe the same thing about learning, each giving what they can.</p>
            <p>
                We believe school helps us understand the forces, standards and procedures by which the world is run,
                and to see what is already near us, or within us, that can help. Learning done well frees young people from
                mediocrity and makes them independent and interdependent, never anyone’s tool.
            </p>
            <p>
                We also believe school is not only a road to employment. It is personal development that serves every part
                of life. And school is not anyone’s whole destiny: no young person should be measured by marks alone.
            </p>
            <p>
                The circle started small. In 2018, while writing his MANEB examinations at <strong>Ntcheu District Secondary
                School</strong>, Blessings Emulyn began helping his sisters and friends with their studies. From 2019 to 2022 he
                spent his university holidays helping Form 4 students at a community day secondary school in Ntcheu, and since
                May 2026 he has been supporting Form 3 and 4 students. It has always been free, and without favours of any kind.
                What began with one person is now open to everyone who shares the same heart.
            </p>
            <p>
                Nobody can carry this alone, and SMART Circle depends on many hands. <strong>Partner teachers</strong> tell us what
                their classes have covered and check our notes, so we only teach what schools have taught. <strong>Schools</strong>
                open their doors and share their calendars. <strong>Volunteer tutors</strong> give their time to subjects they love.
                <strong>Guardians</strong> encourage, confirm and stand behind their children. <strong>Students</strong> ask honest
                questions and help each other. And there are friends and well-wishers we have not yet met, who will share a link,
                lend a phone or give an hour. This is their story as much as anyone’s.
            </p>
            <p>
                Together we want to see young people who know what they are doing; who can apply every concept they learn; who
                refuse mediocrity; who see the big picture; who grow in mind and help others grow; who believe they can do great
                things in this world; and who are honest, and brave enough to be themselves. In short: happy young people who are
                of real benefit to others and to the world.
            </p>
            <p>If that is your hope too, there is a place for you in the circle.</p>
            <div class="story__join">
                <a class="btn btn--small" href="/team">Meet the team</a>
                <a class="btn btn--small btn--ghost" href="/team#join">Teach with us</a>
                <a class="btn btn--small btn--ghost" href="/apply">Apply as a student</a>
            </div>
            <p class="story__signature"><strong>Blessings Emulyn</strong>, on behalf of the SMART Circle team<br>
                <span class="muted">Founder · BSc (Hons) Metallurgy and Materials Engineering, Malawi University of Science and Technology (MUST)</span></p>
        </div>
    </div>
</section>

<section class="section section--mist">
    <div class="container">
        <h2>Our goals</h2>
        <ol class="goals">
            <?php foreach (Identity::GOALS as $goal): ?><li><?= e($goal) ?></li><?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="section">
    <div class="container prose">
        <h2>How SMART Circle works with schools</h2>
        <ul>
            <li>Students only get lessons, exercises and exams on topics <strong>their own school has already taught</strong>.</li>
            <li>Each request says exactly where the student gets stuck, and every lesson shows where the idea is used in real life.</li>
            <li>Partner teachers tell us what they have covered and which textbooks they use, and see (without names) where their students need help.</li>
        </ul>
        <p><a class="btn btn--ghost" href="/safeguarding">How we keep students safe</a></p>
    </div>
</section>

<section class="section section--tight">
    <div class="container narrow-wide">
        <?= $view->partial('share_buttons', ['shareUrl' => $shareLink('/about'), 'shareText' => 'Our story: SMART Circle, free support for Form 1–4 students in Malawi, carried by students, guardians, teachers and volunteers.', 'label' => 'Share our story']) ?>
    </div>
</section>
