<?php
/**
 * The public page of the Alumni Bridge.
 * @var list<array<string, mixed>> $guides
 * @var list<array<string, mixed>> $stories
 * @var array<string, string> $topics
 */
?>
<section class="hero"><div class="container">
    <p class="eyebrow">Alumni Bridge</p>
    <h1>We walk with our students after Form 4, too</h1>
    <p class="lead">When a SMART Circle student finishes Form 4, we first help them with their own next step. When they have settled in, they turn round and help those coming after them.</p>
</div></section>
<section class="section section--tight"><div class="container">
    <ol class="bridge-ways">
        <li class="card"><p class="bridge-ways__no" aria-hidden="true">1</p><h2 class="h3">First, we help our alumni</h2>
            <p>Choosing what and where to study, papers, application forms, loans, telling their story, closing dates and following up. One step at a time, until they are enrolled and feel at home.</p></li>
        <li class="card"><p class="bridge-ways__no" aria-hidden="true">2</p><h2 class="h3">Then our alumni help our students</h2>
            <p>They answer questions from Form 3 and Form 4, write down what they learned about applying, and tell their stories. Nobody is asked to help others before their own place is safe.</p></li>
    </ol>
    <?php if ($stories !== []): ?>
        <h2 id="stories">Stories from our alumni</h2>
        <div class="story-grid"><?php foreach ($stories as $s): ?><?= $view->partial('alumni_story', ['s' => $s, 'public' => true]) ?><?php endforeach; ?></div>
    <?php endif; ?>
    <h2 id="guides">Guides for the next step</h2>
    <?php if ($guides === []): ?><p class="muted">Our first guides are being checked. They will be free for everyone to read here.</p><?php else: ?>
        <p class="muted">Free for everyone. Always read the newest notice from the institution itself as well.</p>
        <?php foreach ($guides as $g): ?>
            <details class="card guide-fold"><summary><span class="chip chip--planned"><?= e($topics[$g['topic']] ?? '') ?></span> <strong><?= e($g['title']) ?></strong></summary>
                <div class="prewrap"><?= e($g['body']) ?></div>
                <?php if ($g['link'] !== null): ?><p><a href="<?= e($g['link']) ?>" target="_blank" rel="noopener">Open the official page</a></p><?php endif; ?>
                <p class="muted">Checked <?= e(date('j F Y', (int) strtotime((string) $g['verified_at']))) ?></p></details>
        <?php endforeach; ?>
    <?php endif; ?>
    <div class="card section-card"><h2 class="h3">How to join</h2>
        <p>Students who finish Form 4 with SMART Circle join the alumni at the end of the year. Did you leave before we started this? <a href="/login">Log in</a> and write to the tutor, or ask a friend who is still here to tell us.</p>
        <p class="muted">No payment, and no favours of any kind, are ever asked for this help.</p></div>
</div></section>
