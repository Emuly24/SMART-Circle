<?php
/**
 * @var int $level 0 = Standard 8
 * @var string $subject
 * @var array<int, array<string, array{asked: int, drafts: int}>> $counts
 * @var list<array<string, mixed>> $questions
 * @var array<string, string> $names
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Application\Admissions\QuizBank;

$url = static fn (int $l, string $s): string => '/studio/quiz?level=' . $l . '&subject=' . $s;
$drafts = array_values(array_filter($questions, static fn (array $q): bool => (bool) $q['is_draft']));
$rest = array_values(array_filter($questions, static fn (array $q): bool => !$q['is_draft']));
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><a href="/dashboard">Dashboard</a> · <a href="/studio/admissions">Admissions</a></p>
        <div class="title-row">
            <h1>Entry quiz questions</h1>
            <div class="title-row__actions"><a class="btn btn--small" href="/studio/quiz/new?level=<?= e($level) ?>&amp;subject=<?= e($subject) ?>">New question</a></div>
        </div>
        <p class="lead">Applicants tick what their class has covered, and each one gets a different mix from those topics. Form 1 applicants also get Standard 8 work.</p>
        <nav class="tabs tabs--small" aria-label="Level">
            <?php foreach (QuizBank::LEVELS as $l => $label): $n = array_sum(array_column($counts[$l], 'drafts')); ?>
                <a href="<?= e($url($l, $subject)) ?>" <?= $l === $level ? 'aria-current="page"' : '' ?>><?= e($label) ?><?php if ($n > 0): ?> <span class="nav-count" title="Drafts to approve"><?= e($n) ?></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>
        <nav class="tabs" aria-label="Subject">
            <?php foreach ($names as $s => $n): ?>
                <a class="tabs__subject tabs__subject--<?= e($s) ?>" href="<?= e($url($level, $s)) ?>" <?= $s === $subject ? 'aria-current="page"' : '' ?>><?= e($n) ?><?php if ($counts[$level][$s]['drafts'] > 0): ?> <span class="nav-count" title="Drafts to approve"><?= e($counts[$level][$s]['drafts']) ?></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($drafts !== []): ?>
            <form method="post" action="/studio/quiz/approve" class="quiz-drafts">
                <?= $csrf->field() ?>
                <input type="hidden" name="level" value="<?= e($level) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>">
                <h2 class="h3">Drafts to approve</h2>
                <p class="note">Nobody gets these until you approve them. Untick the ones that need a change and open them to edit.</p>
                <ol class="question-list">
                    <?php foreach ($drafts as $q): ?><?= $view->partial('quiz_question', ['q' => $q, 'tick' => true]) ?><?php endforeach; ?>
                </ol>
                <div class="form-actions form-actions--sticky"><button type="submit" class="btn btn--green">Approve the ticked questions</button></div>
            </form>
        <?php endif; ?>

        <?php if ($rest !== []): ?>
            <h2 class="h3">In use</h2>
            <ol class="question-list">
                <?php foreach ($rest as $q): ?><?= $view->partial('quiz_question', ['q' => $q, 'tick' => false]) ?><?php endforeach; ?>
            </ol>
        <?php elseif ($drafts === []): ?>
            <div class="card"><p>No questions yet for <?= e(QuizBank::LEVELS[$level]) ?> <?= e($names[$subject]) ?>.</p></div>
        <?php endif; ?>
    </div>
</section>
