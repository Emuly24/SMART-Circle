<?php
/**
 * @var list<array<string, mixed>> $classes the teacher's own
 * @var list<array<string, mixed>> $others every class of the school
 * @var array<string, string> $names the teacher's subjects
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
$mine = array_map(static fn (array $c): int => (int) $c['id'], $classes);
$others = array_values(array_filter($others, static fn (array $c): bool => !in_array((int) $c['id'], $mine, true)));
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
        <h1>My classes</h1>
        <p class="lead">Tick what each of your classes has covered. A ticked topic opens for the SMART Circle students of that class, and only for them.</p>
        <?php if ($classes === []): ?>
            <div class="card"><?= $figure('sokoloku', 'point') ?><p>No classes yet. Add your first one below.</p></div>
        <?php else: ?>
            <ul class="class-list">
                <?php foreach ($classes as $c): ?>
                    <li class="card class-card">
                        <h2 class="h3">Form <?= e($c['form']) ?> <?= e($c['name']) ?></h2>
                        <p class="muted"><?= e($c['students']) ?> SMART Circle student<?= (int) $c['students'] === 1 ? '' : 's' ?></p>
                        <p class="class-card__links"><?php foreach ($c['subject_list'] as $s): ?><a class="btn btn--small" href="/partner/classes/<?= e($c['id']) ?>?subject=<?= e($s) ?>">Tick <?= e(\SmartCircle\Support\Subjects::NAMES[$s] ?? $s) ?></a> <?php endforeach; ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" action="/partner/classes" class="form card">
            <?= $csrf->field() ?>
            <h2 class="h3">Add a class</h2>
            <div class="field-row">
                <label class="field"><span class="field__label">Form</span>
                    <select name="form" required><option value="">Choose…</option><?php for ($f = 1; $f <= 4; $f++): ?><option value="<?= $f ?>" <?= (string) ($old['form'] ?? '') === (string) $f ? 'selected' : '' ?>>Form <?= $f ?></option><?php endfor; ?></select><?= $err('form') ?></label>
                <label class="field"><span class="field__label">Name of the class</span>
                    <input type="text" name="name" maxlength="40" required value="<?= e($old['name'] ?? '') ?>" placeholder="e.g. East, A or Blue"><?= $err('name') ?></label>
            </div>
            <fieldset class="field"><legend class="field__label">What you teach this class</legend>
                <div class="choice-grid"><?php foreach ($names as $k => $l): ?><label class="choice"><input type="checkbox" name="subjects[]" value="<?= e($k) ?>" <?= in_array($k, (array) ($old['subjects'] ?? (count($names) === 1 ? array_keys($names) : [])), true) ? 'checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?></div><?= $err('subjects') ?></fieldset>
            <div class="form-actions"><button type="submit" class="btn">Add this class</button></div>
        </form>

        <?php if ($others !== []): ?>
            <p class="note">Other classes at your school: <?= e(implode(', ', array_map(static fn (array $c): string => 'Form ' . $c['form'] . ' ' . $c['name'], $others))) ?>. If you teach one of them, add it with the same name.</p>
        <?php endif; ?>
    </div>
</section>
