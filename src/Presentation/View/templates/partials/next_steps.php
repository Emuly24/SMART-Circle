<?php /** Work that still has something to learn from. @var list<array{title: string, url: string, status: string}> $next */ ?>
<?php if ($next !== []): ?>
    <p>Look at one of these again. The comments show what went well and the next step.</p>
    <ul class="next-steps"><?php foreach ($next as $n): ?>
        <li><a href="<?= e($n['url']) ?>"><?= e($n['title']) ?></a> <span class="fb fb--<?= e($n['status']) ?>"><?= \SmartCircle\Presentation\View\Icons::feedback($n['status']) ?> <?= e(\SmartCircle\Application\Assessments\Feedback::STATUSES[$n['status']][1]) ?></span></li>
    <?php endforeach; ?></ul>
<?php else: ?>
    <p>Try something new: <a href="/playground">practise in the playground</a>, <a href="/quick5">answer your Quick 5</a> or <a href="/topics">ask for a lesson</a> on a topic where you get lost.</p>
<?php endif; ?>
