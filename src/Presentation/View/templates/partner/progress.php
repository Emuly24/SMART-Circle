<?php
/**
 * @var string $school
 * @var list<string> $subjects
 * @var array<string, string> $names
 * @var list<array<string, mixed>> $rows
 * @var list<array<string, mixed>> $classes
 * @var int $min
 */
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
        <h1>How our students are doing</h1>
        <p class="lead"><?= e($school) ?>, in the subjects you teach.</p>
        <?= $view->partial('progress_report', ['rows' => $rows, 'classes' => $classes, 'subjects' => $subjects, 'names' => $names, 'min' => $min]) ?>
    </div>
</section>
