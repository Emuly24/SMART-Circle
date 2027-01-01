<?php
/**
 * My journey: where I started, where I am now, the next step. The student's own page.
 * @var array<string, mixed> $j from JourneyService
 * @var array<string, string> $names
 */
use SmartCircle\Application\Assessments\Feedback;
use SmartCircle\Presentation\View\Icons;

$s = $j['start'];
$word = static fn (?string $st, string $none): string => $st === null ? '<span class="muted">' . e($none) . '</span>'
    : '<span class="fb fb--' . e($st) . '">' . Icons::feedback($st) . ' ' . e(Feedback::STATUSES[$st][1]) . '</span>';
$did = ['lessons' => ['lesson watched', 'lessons watched'], 'questions' => ['question asked', 'questions asked'], 'work' => ['piece of work handed in', 'pieces of work handed in'],
    'practice' => ['practice question tried', 'practice questions tried'], 'writing' => ['piece of writing sent', 'pieces of writing sent'],
    'helped' => ['answer that helped a classmate', 'answers that helped a classmate'], 'corrected' => ['mistake of ours you found', 'mistakes of ours you found']];
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
        <h1>My journey</h1>
        <p class="lead">Where you started, how far you have come, and your next step. This page is yours: your classmates never see it, and it never compares you with anyone.</p>
        <div class="card section-card journey-next">
            <h2 class="h3">Your next step</h2>
            <?= $view->partial('next_steps', ['next' => $j['next']]) ?>
        </div>
        <?php if (trim((string) $s['motivation']) !== ''): ?>
            <div class="card section-card">
                <h2 class="h3">In your own words, when you applied</h2>
                <blockquote class="asked-about"><?= e(mb_strimwidth(trim((string) $s['motivation']), 0, 600, '…')) ?></blockquote>
                <?php if (trim((string) $s['struggling_topics']) !== ''): ?><p>You found these hard then: <?= e(mb_strimwidth(trim((string) $s['struggling_topics']), 0, 300, '…')) ?>. How are they now?</p><?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="card section-card">
            <h2 class="h3">Then and now</h2>
            <?php if ($j['subjects'] === []): ?><p class="muted">Your first marked work will appear here. There is no hurry.</p><?php else: ?>
                <ul class="journey-subjects"><?php foreach ($j['subjects'] as $key => $x): ?>
                    <li><span class="badge badge--<?= e($key) ?>"><?= e($names[$key] ?? $key) ?></span>
                        <span class="journey-subjects__then"><span class="muted">When you started</span> <?= $word($x['start'], 'not asked') ?></span>
                        <span class="journey-subjects__now"><span class="muted">Your latest work</span> <?= $word($x['now'], 'nothing marked yet') ?></span></li>
                <?php endforeach; ?></ul>
                <p class="note">The work gets harder as you go. The same word today can mean that you understand much more than before.</p>
            <?php endif; ?>
        </div>
        <?php if ($j['counts'] !== []): ?>
            <h2 class="h3">What you have done</h2>
            <div class="stat-tiles"><?php foreach ($did as $k => [$one, $many]): if (!isset($j['counts'][$k])) { continue; } $n = (int) $j['counts'][$k]; ?>
                <div class="stat-tile"><span class="stat-tile__n"><?= e($n) ?></span><span><?= e($n === 1 ? $one : $many) ?></span></div>
            <?php endforeach; ?></div>
        <?php endif; ?>
        <div class="card section-card">
            <h2 class="h3">Steps on your road</h2>
            <ol class="journey-road"><?php foreach ($j['milestones'] as $m): ?><li><span class="muted"><?= e(date('j M Y', (int) strtotime($m['at']))) ?></span> <?= e($m['text']) ?></li><?php endforeach; ?></ol>
            <p class="note">Falling down is part of the road too. What counts is that you get up again.</p>
        </div>
        <p><a href="/grades">My grades and term reports</a> · <a href="/philosophy">What we believe about learning</a></p>
    </div>
</section>
