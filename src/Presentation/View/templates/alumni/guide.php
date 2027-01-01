<?php
/**
 * @var array<string, mixed> $g
 * @var array<string, string> $topics
 * @var bool $staff
 * @var string $role
 * @var int $meId
 * @var array<string, string> $errors
 * @var array<string, string> $old
 */
$published = $g['status'] === 'published';
$do = [];
if (!$published && ($staff || ($role === 'partner' && $g['status'] === 'pending' && (int) $g['author_id'] !== $meId))) { $do['publish'] = 'It is right: publish'; }
if ($published && ($staff || $role === 'partner')) { $do[(bool) $g['pinned'] ? 'unpin' : 'pin'] = (bool) $g['pinned'] ? 'Unpin' : 'Pin to the top'; }
if ($published && $role === 'tutor') { $do[(bool) $g['is_public'] ? 'private' : 'public'] = (bool) $g['is_public'] ? 'Take off the public page' : 'Show on the public page'; }
if ($staff && $g['status'] !== 'hidden') { $do['hide'] = 'Hide'; }
?>
<section class="section section--tight"><div class="container narrow-wide">
    <p class="crumbs"><a href="/alumni/guides">Guides</a><?php if ($staff): ?> · <a href="/studio/alumni-bridge">Alumni Bridge</a><?php endif; ?></p>
    <p class="eyebrow"><?= e($topics[$g['topic']] ?? '') ?></p>
    <h1><?= e($g['title']) ?></h1>
    <p class="muted"><?= $g['author'] !== null ? 'Written by ' . e($g['author']) . '. ' : '' ?><?= $published ? 'Checked by ' . e($g['verifier'] ?? 'the tutor') . ' on ' . e(date('j F Y', (int) strtotime((string) $g['verified_at']))) . '.' : 'Not published yet: check every step first.' ?></p>
    <div class="card"><div class="prewrap"><?= e($g['body']) ?></div>
        <?php if ($g['link'] !== null): ?><p><a href="<?= e($g['link']) ?>" target="_blank" rel="noopener">Open the official page</a> <span class="muted">(<?= e(parse_url((string) $g['link'], PHP_URL_HOST)) ?>)</span></p><?php endif; ?></div>
    <?php if ($do !== []): ?><div class="contact-buttons"><?php foreach ($do as $a => $l): ?><form method="post" action="/alumni/guides/<?= e($g['id']) ?>/review" class="inline-form"><?= $csrf->field() ?><input type="hidden" name="action" value="<?= e($a) ?>"><button type="submit" class="btn btn--small<?= $a === 'publish' ? ' btn--green' : ' btn--ghost' ?>"><?= e($l) ?></button></form><?php endforeach; ?></div><?php endif; ?>
    <?php if ($staff): ?>
        <details class="card section-card"<?= $errors !== [] ? ' open' : '' ?>><summary>Change it</summary>
            <form method="post" action="/alumni/guides/<?= e($g['id']) ?>/edit" class="form"><?= $csrf->field() ?><?= $view->partial('guide_fields', ['topics' => $topics, 'v' => $old !== [] ? $old : $g, 'errors' => $errors]) ?>
                <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div></form></details>
    <?php endif; ?>
</div></section>
