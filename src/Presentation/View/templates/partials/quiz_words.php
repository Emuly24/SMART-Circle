<?php
/** How each subject of the entry quiz went, in words. @var array<string, string> $went subject => status */
use SmartCircle\Application\Assessments\Feedback;
use SmartCircle\Presentation\View\Icons;
use SmartCircle\Support\Subjects;
?>
<ul class="quiz-words">
    <?php foreach ($went as $subject => $status): ?>
        <li><span><?= e(Subjects::NAMES[$subject] ?? $subject) ?></span> <span class="fb fb--<?= e($status) ?>"><?= Icons::feedback($status) ?> <?= e(Feedback::STATUSES[$status][1]) ?></span></li>
    <?php endforeach; ?>
</ul>
