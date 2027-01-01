<?php
/**
 * Tutor: one school at a glance.
 * @var array{id: int, school: array<string, mixed>, subjects: list<string>, base: string, isTutor: bool} $scope
 * @var array<string, array{covered: int, total: int}> $progress
 * @var array<int, int> $students
 * @var list<array<string, mixed>> $top
 * @var list<array<string, mixed>> $books
 * @var array<string, string> $names
 * @var array{last: ?string, days: ?int, stale: bool} $fresh
 * @var list<array<string, mixed>>|null $classes null when classes are off
 */
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/partners">School partners</a></p>
        <h1><?= e($scope['school']['name']) ?></h1>
        <?php if ($ctx->isAdmin()): ?><p><a class="btn btn--small btn--ghost" href="/studio/schools/<?= e($scope['id']) ?>/report">School summary to print or send</a></p><?php endif; ?>
        <p class="lead"><?= e($scope['school']['district']) ?> · <?= e(array_sum($students)) ?> SMART Circle student<?= array_sum($students) === 1 ? '' : 's' ?><?= $students !== [] ? ' (' . e(implode(', ', array_map(static fn (int $f, int $n): string => "Form $f: $n", array_keys($students), $students))) . ')' : '' ?></p>
        <?= $view->partial('school_overview', ['scope' => $scope, 'progress' => $progress, 'top' => $top, 'bookCount' => count($books), 'names' => $names, 'fresh' => $fresh]) ?>
        <?php if (($classes ?? null) !== null && $classes !== []): ?>
            <div class="card section-card" id="classes">
                <h2 class="h3">Classes</h2>
                <ul class="timeline"><?php foreach ($classes as $c): ?>
                    <li><a href="/studio/classes/<?= e($c['id']) ?>">Form <?= e($c['form']) ?> <?= e($c['name']) ?></a> <span class="muted">· <?= e($c['students']) ?> student<?= (int) $c['students'] === 1 ? '' : 's' ?></span>
                        <?php foreach (array_filter(explode(';', (string) $c['teachers'])) as $t): [$who, $what] = explode('|', $t) + ['', '']; ?><br><span class="muted"><?= e($who) ?>, <?= e($names[$what] ?? $what) ?></span><?php endforeach; ?></li>
                <?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
    </div>
</section>
