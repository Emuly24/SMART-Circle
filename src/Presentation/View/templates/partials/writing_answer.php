<?php
/** What a teacher said about a piece. @var array<string, mixed> $p */
use SmartCircle\Application\Assessments\Feedback;
use SmartCircle\Application\Writing\WritingService;
use SmartCircle\Presentation\View\Icons;
?>
<ul class="writing-marks">
    <?php foreach (WritingService::CRITERIA as $k => [$label, $ask]): $m = (string) ($p['marks'][$k] ?? 'not_yet'); ?>
        <li><span class="fb fb--<?= e($m) ?>"><?= Icons::feedback($m) ?> <?= e(Feedback::STATUSES[$m][1]) ?></span> <span><strong><?= e($label) ?></strong> <span class="muted"><?= e($ask) ?></span></span></li>
    <?php endforeach; ?>
</ul>
<?php foreach (['did_well' => ['👍', 'What went well'], 'off_track' => ['🔎', 'Where it went off track'], 'next_step' => ['➡️', 'Your next step']] as $k => [$icon, $title]): ?>
    <?php if (!empty($p[$k])): ?><div class="fb-note fb-note--<?= e($k) ?>"><span class="fb-note__title"><?= $icon ?> <?= e($title) ?></span><p><?= nl2br(e($p[$k])) ?></p></div><?php endif; ?>
<?php endforeach; ?>
