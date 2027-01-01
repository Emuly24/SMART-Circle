<?php
/**
 * @var list<string> $points
 * @var string $error
 */
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="eyebrow">Guest tutor</p>
        <h1>Before you record</h1>
        <p class="lead">Thank you for teaching. Please read these points once; then the board opens.</p>
        <form method="post" action="/partner/guest-agreement" class="form card"><?= $csrf->field() ?>
            <ol class="principles"><?php foreach ($points as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ol>
            <?php if ($error !== ''): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <label class="choice choice--block"><input type="checkbox" name="agree" value="1"> I have read this and I agree</label>
            <div class="form-actions"><button type="submit" class="btn btn--green">Open the board</button> <a class="btn btn--ghost" href="/dashboard">Not now</a></div>
        </form>
    </div>
</section>
