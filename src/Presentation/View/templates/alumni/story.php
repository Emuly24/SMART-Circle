<?php
/** @var array<string, mixed> $story @var array<string, string> $errors */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
$parts = ['started' => ['Where I started', 'My school, what was hard, what I hoped for'], 'helped' => ['What SMART Circle helped me do', 'One or two real things'], 'now_text' => ['Where I am now', 'What I study or do, and what comes next']];
?>
<section class="section section--tight"><div class="container narrow-wide">
    <p class="crumbs"><a href="/alumni#story">My page</a></p>
    <h1>My story</h1>
    <p class="lead">A short, true story helps a student more than a grand one. The tutor reads it before anyone else does.</p>
    <form method="post" action="/alumni/story" class="form card"><?= $csrf->field() ?>
        <label class="field"><span class="field__label">In one line</span><input type="text" name="headline" maxlength="120" required value="<?= e($story['headline'] ?? '') ?>" placeholder="From a borrowed textbook to a science degree"><?= $err('headline') ?></label>
        <?php foreach ($parts as $f => [$l, $hint]): ?><label class="field"><span class="field__label"><?= e($l) ?></span><textarea name="<?= e($f) ?>" rows="4" maxlength="600" required><?= e($story[$f] ?? '') ?></textarea><span class="field__hint"><?= e($hint) ?></span><?= $err($f) ?></label><?php endforeach; ?>
        <fieldset class="field"><legend class="field__label">Who may see it</legend>
            <p class="field__hint">Form 3 and Form 4 students, alumni and our teachers see it with your name. You can change this or take it down at any time.</p>
            <label class="choice choice--block"><input type="checkbox" name="on_public" value="1" <?= !empty($story['on_public']) ? 'checked' : '' ?>> Everyone may read it on the public Alumni Bridge page, with my first name, my course and where I study</label>
            <label class="choice choice--block"><input type="checkbox" name="show_photo" value="1" <?= !empty($story['show_photo']) ? 'checked' : '' ?>> Show my profile photo with it</label></fieldset>
        <div class="form-actions"><button type="submit" class="btn">Send it to the tutor</button></div></form>
</div></section>
