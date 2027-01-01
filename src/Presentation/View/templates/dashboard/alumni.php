<?php
/** @var \SmartCircle\Presentation\Http\Context $ctx */
$user = $ctx->user() ?? [];
$p = $bridge['person'] ?? null;
?>
<section class="section">
    <div class="container">
        <p class="eyebrow">SMART Circle alumni</p>
        <?= $view->partial('greeting', ['greeting' => $greeting ?? null, 'hello' => 'Welcome back, ' . explode(' ', (string) ($user['full_name'] ?? ''))[0], 'line' => 'You are part of SMART Circle for good. Tell us how you are doing, ask for help with what comes next, and help those coming after you.']) ?>
        <?php if ($p !== null && $p['stage'] !== 'settled'): ?><a class="card section-card community-card" href="/alumni#journey"><span><strong>Your next step</strong><br><span class="muted"><?= e($p['next_step'] ?? 'Tell us where you are with your applications, and we help with the next step.') ?></span></span></a><?php endif; ?>
        <div class="tile-grid"<?= !empty($cardsOn) ? ' data-cards' : '' ?>>
            <?php if ($p !== null): ?>
                <a class="tile tile--link" href="/alumni/questions"><h2>Questions</h2><p><?= $bridge['may_advise'] ? 'Students ask about what comes after Form 4. Your experience helps.' : 'Ask about applications, loans and courses.' ?></p><span class="tag tag--ready">Open</span></a>
                <a class="tile tile--link" href="/alumni/guides"><h2>Guides</h2><p>Checked steps for applying, loans and papers.</p><span class="tag tag--ready">Read</span></a>
            <?php endif; ?>
            <a class="tile tile--link" href="/alumni"><h2>What I am doing now</h2><p>University, college, work, waiting for selection: tell us, and say what help you need.</p><span class="tag tag--ready">Update</span></a>
            <a class="tile tile--link" href="/alumni/community"><h2>Community</h2><p>Questions, opportunities and stories from SMART Circle alumni.</p><span class="tag tag--ready">Open</span></a>
            <a class="tile tile--link" href="/results/mine"><h2>MANEB results</h2><p>Record your results; you choose who sees them.</p><span class="tag tag--ready">Open</span></a>
            <a class="tile tile--link" href="/office-hours"><h2>Office hours</h2><p>Book a call about selection, loans, applications or courses.</p><span class="tag tag--ready">Book</span></a>
            <a class="tile tile--link" href="/messages"><h2>Messages</h2><p>Write to the tutor at any time.</p><span class="tag tag--ready">Open</span></a>
        </div>
        <?= $view->partial('community') ?>
    </div>
</section>
<?php if (!empty($cardsOn)): ?><script type="module" src="<?= e($asset('js/home/dashboard.js')) ?>"></script><?php endif; ?>
