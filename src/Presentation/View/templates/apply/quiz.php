<?php
/**
 * @var array<string, mixed> $app
 * @var list<array{id: int, subject: string, question: string, options: array<string, string>}> $questions
 * @var int $minutes
 * @var array<int, array<string, mixed>> $drawings by question id
 * @var bool $canvasOn
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 * @var callable $asset
 */
$names = \SmartCircle\Support\Subjects::NAMES;
?>
<section class="section">
    <div class="container narrow-wide">
        <p class="eyebrow">Step 2 of 2 · Reference <?= e($app['reference']) ?></p>
        <h1>Entry quiz</h1>
        <p class="lead"><?= e(count($questions)) ?> question<?= count($questions) === 1 ? '' : 's' ?> on work your class has covered. You have <?= e($minutes) ?> minutes. Do your best: it's fine not to know everything.</p>
        <p class="quiz-timer" id="quiz-timer" data-minutes="<?= e($minutes) ?>" data-started="<?= e(strtotime((string) ($app['quiz_started_at'] ?? 'now')) ?: time()) ?>" data-now="<?= e(time()) ?>" aria-live="polite"></p>

        <form method="post" action="/apply/quiz" class="form" id="quiz-form">
            <?= $csrf->field() ?>
            <?php foreach ($questions as $i => $q): ?>
                <fieldset class="card quiz-q">
                    <legend><span class="badge badge--<?= e($q['subject']) ?>"><?= e($names[$q['subject']] ?? $q['subject']) ?></span> Question <?= e($i + 1) ?></legend>
                    <p class="quiz-q__text"><?= nl2br(e($q['question'])) ?></p>
                    <?php foreach (array_keys($q['options']) as $n => $letter): ?>
                        <label class="choice choice--block">
                            <input type="radio" name="q<?= e($q['id']) ?>" value="<?= $letter ?>">
                            <strong><?= 'ABCD'[$n] ?>.</strong> <?= e($q['options'][$letter]) ?>
                        </label>
                    <?php endforeach; ?>
                    <?php if ($q['draw']): ?>
                        <?= $view->partial('draw_box', ['name' => 'quiz:' . $app['reference'] . ':' . $q['id'], 'url' => '/apply/quiz/draw/' . $q['id'], 'base' => '/apply/quiz/drawings/', 'photoUrl' => '', 'qid' => $q['id'],
                            'drawing' => ['tools' => array_keys(\SmartCircle\Application\Drawings\DrawingRules::TOOLS), 'paper' => 'blank'], 'now' => $drawings[$q['id']] ?? null, 'label' => 'Your working', 'extra' => ['reference' => $app['reference']], 'canvasOn' => $canvasOn]) ?>
                    <?php endif; ?>
                </fieldset>
            <?php endforeach; ?>
            <button type="submit" class="btn btn--block btn--green">Submit my answers</button>
        </form>
    </div>
</section>
<?php if (array_filter(array_column($questions, 'draw')) !== []): ?><script type="module" src="<?= e($asset('js/draw.js')) ?>"></script><?php endif; ?>
<script src="<?= e($asset('js/quiz.js')) ?>" defer></script>
