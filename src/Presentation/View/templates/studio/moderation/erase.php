<?php
/**
 * @var array<string, mixed> $m
 * @var array{erased: list<string>, anonymous: list<string>} $summary
 * @var string $role
 * @var array<string, string> $errors
 * @var string $words
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error" role="alert">' . e($errors[$f]) . '</span>' : '';
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/moderation#members">Removed messages and members</a></p>
        <h1>Erase <?= e($m['name']) ?> for good?</h1>
        <div class="alert alert--error">This cannot be undone. A backup you downloaded earlier still contains them.</div>
        <div class="detail-grid">
            <div class="card"><h2 class="h3">Erased</h2><ul><?php foreach ($summary['erased'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul>
                <p class="muted">Their direct conversations and private room go too, with the replies in them.</p></div>
            <div class="card"><h2 class="h3">Kept, without a name</h2>
                <?php if ($summary['anonymous'] !== []): ?><ul><?php foreach ($summary['anonymous'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
                <p class="muted">Where others replied to a comment, their replies stay. A topic request that other students joined stays for them.</p></div>
        </div>
        <form method="post" action="/studio/members/<?= e($m['id']) ?>/erase" class="form card"><?= $csrf->field() ?>
            <label class="choice"><input type="checkbox" name="understood" value="1" required> I understand that nobody can bring this back.</label><?= $err('understood') ?>
            <label class="field"><span class="field__label">Type <strong><?= e($words) ?></strong> to confirm</span><input type="text" name="words" autocomplete="off" autocapitalize="off" required><?= $err('words') ?></label>
            <div class="form-actions"><button type="submit" class="btn btn--danger">Erase for good</button> <a class="btn btn--ghost" href="/studio/moderation#members">Go back</a></div>
        </form>
    </div>
</section>
