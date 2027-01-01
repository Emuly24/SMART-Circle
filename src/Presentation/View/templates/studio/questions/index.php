<?php
/**
 * @var int $form
 * @var string $subject
 * @var list<array<string, mixed>> $questions
 * @var list<array{section: ?array<string, mixed>, questions: list<array<string, mixed>>}> $groups
 * @var array<string, string> $names
 * @var array<string, string> $types
 */
$q = static fn (int $f, string $s): string => '/studio/questions?form=' . $f . '&subject=' . $s;
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><a href="/dashboard">Dashboard</a> · <a href="/studio/assessments">Exams &amp; assignments</a></p>
        <div class="title-row">
            <h1>Question bank</h1>
            <div class="title-row__actions"><a class="btn btn--small" href="/studio/questions/new?form=<?= e($form) ?>&amp;subject=<?= e($subject) ?>">New question</a> <a class="btn btn--small btn--ghost" href="/studio/questions/section?form=<?= e($form) ?>&amp;subject=<?= e($subject) ?>">Add many at once</a></div>
        </div>
        <p class="lead">Write each question once, then reuse it in exams, assignments and exercises.</p>
        <nav class="tabs tabs--small" aria-label="Form">
            <?php for ($f = 1; $f <= 4; $f++): ?><a href="<?= e($q($f, $subject)) ?>" <?= $f === $form ? 'aria-current="page"' : '' ?>>Form <?= $f ?></a><?php endfor; ?>
        </nav>
        <nav class="tabs" aria-label="Subject">
            <?php foreach ($names as $s => $n): ?>
                <a class="tabs__subject tabs__subject--<?= e($s) ?>" href="<?= e($q($form, $s)) ?>" <?= $s === $subject ? 'aria-current="page"' : '' ?>><?= e($n) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($questions === []): ?>
            <div class="card"><p>No questions yet for Form <?= e($form) ?> <?= e($names[$subject]) ?>.</p></div>
        <?php else: ?>
            <?php foreach ($groups as $g): ?>
                <?php if ($g['section'] !== null): ?><div class="title-row bank-section"><h2 class="h3"><?= e(\SmartCircle\Application\Assessments\QuestionSectionService::label($g['section'])) ?></h2>
                    <div class="title-row__actions"><a class="btn btn--small btn--ghost" href="/studio/questions/sections/<?= e($g['section']['id']) ?>">Edit section</a></div></div>
                <?php elseif (count($groups) > 1): ?><h2 class="h3 bank-section">Without a section</h2><?php endif; ?>
                <?= $view->partial('question_rows', ['questions' => $g['questions']]) ?>
            <?php endforeach; ?>
            <?= $view->partial('question_add_bar', ['to' => 'form=' . $form . '&subject=' . $subject]) ?>
        <?php endif; ?>
    </div>
</section>
