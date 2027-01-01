<?php
/**
 * @var array<string, array{open: int, all: int, practicals: int}> $subjects
 * @var string $subject
 * @var bool $practical
 * @var list<array<string, mixed>> $topics
 * @var array<int, array<string, mixed>> $progress
 * @var array<string, string> $names
 * @var bool $teacher
 * @var bool $canSave
 * @var bool $drills
 */
$byForm = [];
foreach ($topics as $t) {
    if (!$practical || $t['counts']['practicals'] !== []) {
        $byForm[(int) $t['form']][] = $t;
    }
}
$open = array_values(array_filter($topics, static fn (array $t): bool => $t['open'] && $t['counts']['questions'] + $t['counts']['words'] > 0));
?>
<section class="section section--tight">
    <div class="container">
        <?php if ($subject === ''): ?>
            <h1>Playground</h1>
            <p class="lead">Learn by doing: questions with hints and worked samples, practicals, and games to make it stick. Your answers stay on your device.</p>
            <?php if ($subjects === []): ?>
                <div class="card"><p>There is nothing to practise here yet. Meanwhile, the <a href="/english">English pages</a> are open to everyone.</p></div>
            <?php endif; ?>
            <div class="english-topics">
                <?php foreach ($subjects as $s => $n): ?>
                    <article class="english-topic practice-subject practice-subject--<?= e($s) ?>">
                        <h2 class="h3"><a href="/playground?subject=<?= e($s) ?>"><?= e($names[$s]) ?></a></h2>
                        <p class="english-topic__foot"><span><?= e($n['open']) ?> topic<?= $n['open'] === 1 ? '' : 's' ?> open<?= $n['all'] > $n['open'] ? ' of ' . e($n['all']) : '' ?></span><?php if ($n['practicals'] > 0): ?><span><?= e($n['practicals']) ?> practical<?= $n['practicals'] === 1 ? '' : 's' ?></span><?php endif; ?></p>
                    </article>
                <?php endforeach; ?>
                <article class="english-topic"><h2 class="h3"><a href="/english">English words</a></h2><p>Idioms, tenses, question tags, collocations and more, each with its own playground.</p></article>
                <article class="english-topic"><h2 class="h3"><a href="/english/writing">Writing studio</a></h2><p>Letters, speeches, reports and stories, one part at a time.</p></article>
            </div>
        <?php else: ?>
            <p class="crumbs"><a href="/playground">Playground</a></p>
            <div class="title-row"><h1><?= e($names[$subject]) ?></h1><?php if ($teacher): ?><div class="title-row__actions"><a class="btn btn--small btn--ghost" href="/studio/playground?subject=<?= e($subject) ?>">Write practice</a></div><?php endif; ?></div>
            <nav class="tabs" aria-label="<?= e($names[$subject]) ?>">
                <a class="tabs__subject--<?= e($subject) ?>" href="/playground?subject=<?= e($subject) ?>" <?= $practical ? '' : 'aria-current="page"' ?>>Topics</a>
                <?php if ($subjects[$subject]['practicals'] > 0): ?><a class="tabs__subject--<?= e($subject) ?>" href="/playground?subject=<?= e($subject) ?>&amp;show=practical" <?= $practical ? 'aria-current="page"' : '' ?>>Practical</a><?php endif; ?>
                <?php if (!$practical && count($open) > 1): ?><a class="tabs__subject--<?= e($subject) ?>" href="#mix">Mixed practice</a><?php endif; ?>
            </nav>
            <?php foreach ($byForm as $form => $list): ?>
                <h2 class="h3">Form <?= e($form) ?></h2>
                <ul class="practice-list">
                    <?php foreach ($list as $t): $c = $t['counts']; $id = (int) $t['id'];
                        $what = array_filter([$c['questions'] > 0 ? $c['questions'] . ($c['questions'] === 1 ? ' question' : ' questions') : '', $drills && $c['drills'] > 0 ? 'new ones each time' : '', $c['words'] > 0 ? $c['words'] . ' words' : '', $c['orders'] > 0 ? 'steps to order' : '', $c['practicals'] !== [] ? count($c['practicals']) . ' practical' . (count($c['practicals']) === 1 ? '' : 's') : '']); ?>
                        <li class="practice-row<?= $t['open'] ? '' : ' practice-row--locked' ?>">
                            <a class="practice-row__title" href="/playground/<?= e($id) ?><?= $practical ? '#practical' : '' ?>"><?= $t['open'] ? '' : '<span aria-hidden="true">🔒</span> ' ?><?= e($t['title']) ?></a>
                            <span class="practice-row__what"><?= e($t['open'] ? implode(' · ', $practical ? $c['practicals'] : $what) : $t['state']) ?></span>
                            <?php if (isset($progress[$id])): ?><span class="chip chip--planned" title="Saved to your progress"><?= e($progress[$id]['got_it']) ?> Got it saved</span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
            <?php if (!$practical && count($open) > 1): ?>
                <section id="mix" class="practice-block">
                    <h2>Mixed practice</h2>
                    <p>Mix questions from several topics, or sprint against the clock as in an exam.</p>
                    <form class="js-mix-form" hidden>
                        <fieldset class="practice-pick"><legend class="field__label">Which topics? <span class="muted">(up to 8 in one round)</span></legend>
                            <?php foreach ($open as $i => $t): ?><label class="choice"><input type="checkbox" name="topic" value="<?= e($t['id']) ?>" <?= $i < 4 ? 'checked' : '' ?>> <?= e($t['title']) ?> <span class="muted nowrap">Form <?= e($t['form']) ?></span></label><?php endforeach; ?>
                        </fieldset>
                        <p><button class="btn" type="submit">Continue</button></p>
                    </form>
                    <div class="playground js-play" data-can-save="<?= $canSave ? '1' : '0' ?>"><p class="card js-start">Mixed practice needs JavaScript, which is switched off in this browser. Open a topic above to practise it.</p></div>
                </section>
                <script type="module" src="<?= e($asset('js/practice/mix.js')) ?>"></script>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
