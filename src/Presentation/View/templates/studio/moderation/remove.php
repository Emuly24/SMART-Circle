<?php
/**
 * @var array<string, mixed> $m
 * @var array{hidden: list<string>, kept: list<string>} $summary
 * @var string $role
 * @var array<string, string> $errors
 * @var string $reason
 * @var bool $mayErase
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error" role="alert">' . e($errors[$f]) . '</span>' : '';
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/moderation">Removed messages and members</a></p>
        <h1>Remove <?= e($m['name']) ?>?</h1>
        <p class="lead"><?= e($role) ?>. The account closes at once. You can undo it later from this page’s list.</p>
        <div class="detail-grid">
            <div class="card"><h2 class="h3">Hidden or closed</h2><ul><?php foreach ($summary['hidden'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
            <div class="card"><h2 class="h3">Kept, without the name</h2>
                <?php if ($summary['kept'] === []): ?><p class="muted">They have nothing on the site yet.</p><?php else: ?><ul><?php foreach ($summary['kept'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
                <p class="muted">Only you can still see the name, in the list of removed members and on letters already issued.</p></div>
        </div>
        <form method="post" action="/studio/members/<?= e($m['id']) ?>/remove" class="form card"><?= $csrf->field() ?>
            <label class="field"><span class="field__label">Why? <span class="muted">(only you see this)</span></span><textarea name="reason" rows="2" maxlength="500" required><?= e($reason) ?></textarea><?= $err('reason') ?></label>
            <label class="field"><span class="field__label">Type <strong><?= e($m['name']) ?></strong> to confirm</span><input type="text" name="name" autocomplete="off" autocapitalize="words" required><?= $err('name') ?></label>
            <div class="form-actions"><button type="submit" class="btn btn--danger">Remove this member</button> <a class="btn btn--ghost" href="/dashboard">Keep them</a></div>
        </form>
        <?php if ($mayErase): ?><p class="muted">This is a practice account, so you may also <a href="/studio/members/<?= e($m['id']) ?>/erase">erase it for good</a> now.</p><?php endif; ?>
    </div>
</section>
