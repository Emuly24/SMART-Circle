<?php
/**
 * Before the quiz: what has your class covered? Only that is asked.
 * @var array<string, mixed> $app
 * @var array<string, array{before: list<array{id: int, title: string}>, now: list<array{id: int, title: string}>}> $topics
 * @var list<int>|null $ticked null on the first visit: last year's topics start ticked
 * @var array<string, string> $errors
 * @var int $minutes
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$names = \SmartCircle\Support\Subjects::NAMES;
$form = (int) $app['form'];
$isTicked = static fn (int $id, bool $before): bool => $ticked === null ? $before : in_array($id, $ticked, true);
?>
<section class="section">
    <div class="container narrow-wide">
        <p class="eyebrow">Step 2 of 2 · Reference <?= e($app['reference']) ?></p>
        <h1>What has your class covered?</h1>
        <p class="lead">The quiz only asks about work your class has done, so please be honest. It is fine to leave topics out.</p>
        <?php if ($errors !== []): ?><div class="alert alert--error" role="alert"><p><?= e($errors['covered']) ?></p></div><?php endif; ?>

        <form method="post" action="/apply/quiz/start" class="form">
            <?= $csrf->field() ?>
            <?php foreach ($topics as $subject => $groups): ?>
                <fieldset class="card covered">
                    <legend><span class="badge badge--<?= e($subject) ?>"><?= e($names[$subject] ?? $subject) ?></span></legend>
                    <?php foreach (['before' => ['Form ' . ($form - 1), 'Untick what your class skipped.'], 'now' => ['Form ' . $form, 'Tick what your class has already done this year.']] as $key => [$title, $hint]): ?>
                        <?php if ($groups[$key] !== []): ?>
                            <h2 class="h3"><?= e($title) ?></h2>
                            <p class="field__hint"><?= e($hint) ?></p>
                            <div class="covered__list">
                                <?php foreach ($groups[$key] as $t): ?>
                                    <label class="choice"><input type="checkbox" name="covered[]" value="<?= e($t['id']) ?>" <?= $isTicked($t['id'], $key === 'before') ? 'checked' : '' ?>> <?= e($t['title']) ?></label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <label class="choice choice--block"><input type="checkbox" name="none" value="1"> My class has not covered anything on this list yet</label>
            <div class="card">
                <p>You will have <strong><?= e($minutes) ?> minutes</strong> from the moment you press Start. Have a pen and paper ready.</p>
                <button type="submit" class="btn btn--block btn--green">Start the quiz</button>
            </div>
        </form>
    </div>
</section>
