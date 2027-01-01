<?php
/**
 * @var string $slug
 * @var array<string, mixed> $topic
 * @var int $id
 * @var array<string, mixed> $now
 * @var array<string, mixed> $original
 * @var bool $hidden
 * @var bool $changed
 * @var list<string> $errors
 * @var array<string, string> $old
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$v = static fn (string $field, string $k): string => $old[$field] ?? (string) ($now[$k] ?? '');
$hide = $old !== [] ? ($old['hide'] ?? '') === '1' : $hidden;
?>
<section class="section section--tight">
    <div class="container reader">
        <p class="crumbs"><a href="/studio/english">English word lists</a> · <a href="/english/<?= e($slug) ?>"><?= e($topic['short']) ?></a></p>
        <h1>Correct an entry</h1>
        <p class="muted"><?= e($topic['name']) ?>, number <?= e($id) ?></p>
        <?php foreach ($errors as $e): ?><div class="alert alert--error" role="alert"><?= e($e) ?></div><?php endforeach; ?>
        <form method="post" action="/studio/english/<?= e($slug) ?>/<?= e($id) ?>" class="form card">
            <?= $csrf->field() ?>
            <label class="field"><span class="field__label"><?= e(ucfirst($topic['one'])) ?></span><input type="text" name="term" value="<?= e($v('term', 't')) ?>" maxlength="200" required></label>
            <label class="field"><span class="field__label">Meaning</span><textarea name="meaning" rows="2" maxlength="500" required><?= e($v('meaning', 'm')) ?></textarea></label>
            <?php if (isset($original['x'])): ?><label class="field"><span class="field__label">Example <em>(put ** before and after the words it teaches)</em></span><textarea name="example" rows="2" maxlength="500"><?= e($v('example', 'x')) ?></textarea></label><?php endif; ?>
            <?php if (!isset($original['f'])): ?><label class="field"><span class="field__label">Note <em>(may be empty)</em></span><textarea name="note" rows="2" maxlength="500"><?= e($v('note', 'n')) ?></textarea></label><?php else: ?><input type="hidden" name="note" value="<?= e($now['n'] ?? '') ?>"><p class="note">Forms: <?= e(implode(', ', $original['f'])) ?></p><?php endif; ?>
            <label class="choice"><input type="checkbox" name="hide" value="1" <?= $hide ? 'checked' : '' ?>> Do not show this entry</label>
            <div class="form-actions"><button type="submit" class="btn">Save</button></div>
        </form>
        <?php if ($changed): ?>
            <form method="post" action="/studio/english/<?= e($slug) ?>/<?= e($id) ?>" class="danger-zone js-confirm" data-confirm="Put this entry back as it was in the list?"><?= $csrf->field() ?><input type="hidden" name="action" value="restore">
                <p class="note">In the list: <?= e($original['t']) ?>: <?= e($original['m']) ?></p><button type="submit" class="btn btn--small btn--ghost">Put back as it was</button></form>
        <?php endif; ?>
    </div>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
