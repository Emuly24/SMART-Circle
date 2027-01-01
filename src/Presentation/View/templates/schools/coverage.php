<?php
/**
 * @var array{id: int, school: array<string, mixed>, subjects: list<string>, base: string, isTutor: bool} $scope
 * @var int $form
 * @var string $subject
 * @var list<array<string, mixed>> $tree
 * @var array<string, string> $statuses
 * @var array<string, string> $names
 * @var array<string, mixed>|null $posted choices to show again when a reason is missing
 * @var int|null $classes how many classes this teacher has added; null when classes are off
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$url = static fn (int $f, string $s): string => $scope['base'] . '/coverage?form=' . $f . '&subject=' . $s;
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><?= $scope['isTutor'] ? '<a href="' . e($scope['base']) . '">' . e($scope['school']['name']) . '</a>' : '<a href="/dashboard">Dashboard</a>' ?></p>
        <h1>Topics taught<?= $scope['isTutor'] ? ': ' . e($scope['school']['name']) : '' ?></h1>
        <p class="lead">Mark each topic your school has taught (Teaching = the class is on it now). Students may ask SMART Circle for help on taught topics; anything else needs the tutor’s approval.</p>
        <?php if (($classes ?? null) !== null): ?>
            <p class="note">These ticks count for <strong>every class</strong> of your school. <?= $classes > 0 ? 'To tick only for one of your classes, open <a href="/partner/classes">My classes</a>; what you say there goes first.' : 'Do your classes move at different speeds? <a href="/partner/classes">Add your classes</a> and tick each one separately.' ?></p>
        <?php endif; ?>

        <nav class="tabs tabs--small" aria-label="Form">
            <?php for ($f = 1; $f <= 4; $f++): ?><a href="<?= e($url($f, $subject)) ?>" <?= $f === $form ? 'aria-current="page"' : '' ?>>Form <?= $f ?></a><?php endfor; ?>
        </nav>
        <nav class="tabs" aria-label="Subject">
            <?php foreach ($scope['subjects'] as $s): ?>
                <a class="tabs__subject tabs__subject--<?= e($s) ?>" href="<?= e($url($form, $s)) ?>" <?= $s === $subject ? 'aria-current="page"' : '' ?>><?= e($names[$s]) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($tree === []): ?>
            <div class="card"><p>No topics in the catalogue for this form and subject yet.</p></div>
        <?php else: ?>
            <form method="post" action="<?= e($scope['base']) ?>/coverage" class="coverage-form">
                <?= $csrf->field() ?>
                <input type="hidden" name="form" value="<?= e($form) ?>">
                <input type="hidden" name="subject" value="<?= e($subject) ?>">
                <p class="note">Marking a main topic counts for all its subtopics, so you only need subtopics when the class is part-way through.</p>
                <?= $view->partial('coverage_rows', ['tree' => $tree, 'subject' => $subject, 'statuses' => $statuses, 'posted' => $posted ?? null]) ?>
                <?php if (!$scope['isTutor']): ?><?= $view->partial('coverage_reason', ['error' => ($posted ?? null) !== null ? 'You took back a topic that was marked as taught. Write why; it is kept with the change.' : '', 'reason' => '']) ?><?php endif; ?>
                <div class="form-actions form-actions--sticky"><button type="submit" class="btn">Save Form <?= e($form) ?> <?= e($names[$subject]) ?></button></div>
            </form>
        <?php endif; ?>
    </div>
</section>
