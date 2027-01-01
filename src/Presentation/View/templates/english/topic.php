<?php
/**
 * @var string $slug
 * @var array<string, mixed> $topic
 * @var array<string, mixed> $index
 * @var array{g: ?int, s: ?int, q: string} $filter
 * @var array{entries: list<array<string, mixed>>, page: int, pages: int, total: int, more: bool} $list
 * @var bool $canEdit
 */
use SmartCircle\Presentation\View\WordText;

$keep = array_filter(['q' => $filter['q'], 's' => $filter['q'] === '' ? $filter['s'] : null, 'g' => $filter['q'] === '' && $filter['s'] === null ? $filter['g'] : null], static fn ($v): bool => $v !== null && $v !== '');
$url = static fn (int $page): string => '/english/' . $slug . (($q = http_build_query($keep + ($page > 1 ? ['page' => $page] : []))) !== '' ? '?' . $q : '');
$what = $filter['q'] !== '' ? 'Found for “' . $filter['q'] . '”' : ($filter['s'] !== null && isset($index['sets'][$filter['s']]) ? $index['sets'][$filter['s']]['name'] : ($filter['g'] !== null && isset($index['groups'][$filter['g']]) ? ($topic['group'] === 'Letter' ? 'Letter ' : '') . $index['groups'][$filter['g']]['name'] : 'All ' . $topic['many']));
$letters = $topic['group'] === 'Letter';
?>
<section class="section section--tight">
    <div class="container" data-english="<?= e($slug) ?>" data-many="<?= e($topic['many']) ?>">
        <?= $view->partial('english_head', ['slug' => $slug, 'topic' => $topic, 'tab' => 'words']) ?>
        <p class="lead"><?= e($topic['intro']) ?></p>
        <p class="word-count js-read-total" hidden></p>

        <?php if ($index['sets'] !== []): ?>
            <details class="card word-sets" <?= $keep === [] && $list['page'] === 1 ? 'open' : '' ?>>
                <summary><strong>Start here</strong> <span class="muted">short lists to learn first</span></summary>
                <ul class="word-sets__list"><?php foreach ($index['sets'] as $n => $s): ?>
                    <li><a href="/english/<?= e($slug) ?>?s=<?= e($n) ?>#words" <?= $filter['s'] === $n && $filter['q'] === '' ? 'aria-current="page"' : '' ?>><?= e($s['name']) ?></a></li>
                <?php endforeach; ?></ul>
            </details>
        <?php endif; ?>

        <form method="get" action="/english/<?= e($slug) ?>" class="filters word-filters" role="search">
            <label class="word-filters__search">Search <input type="search" name="q" value="<?= e($filter['q']) ?>" maxlength="60" autocomplete="off"></label>
            <?php if (!$letters): ?>
                <label><?= e($topic['group']) ?>
                    <select name="g"><option value="">All</option>
                        <?php foreach ($index['groups'] as $n => $g): ?><option value="<?= e($n) ?>" <?= $filter['g'] === $n ? 'selected' : '' ?>><?= e($g['name']) ?> (<?= e($g['count']) ?>)</option><?php endforeach; ?></select></label>
            <?php endif; ?>
            <button type="submit" class="btn btn--small">Show</button>
        </form>
        <?php if ($letters): ?>
            <nav class="word-letters" aria-label="Letter"><?php foreach ($index['groups'] as $n => $g): ?><a href="/english/<?= e($slug) ?>?g=<?= e($n) ?>#words" <?= $filter['g'] === $n && $filter['q'] === '' && $filter['s'] === null ? 'aria-current="page"' : '' ?>><?= e($g['name']) ?></a><?php endforeach; ?></nav>
        <?php endif; ?>

        <h2 class="h3 word-heading" id="words"><?= e($what) ?> <span class="muted">(<?= e(number_format($list['total'])) ?><?= $list['more'] ? ' shown; write more letters to find fewer' : '' ?>)</span></h2>
        <?php if ($list['entries'] === [] || $list['total'] === 0): ?>
            <p class="card">Nothing found. Try fewer letters, or only the main word.</p>
        <?php else: ?>
            <p class="note">Say what you think each one means. Then open it and see. An entry counts as read when you have kept it open for a few seconds or chosen “I know this”.</p>
            <ol class="words">
                <?php foreach ($list['entries'] as $w): $f = $w['f'] ?? null; ?>
                    <li><details class="word" data-word="<?= e($w['i']) ?>" id="w<?= e($w['i']) ?>">
                        <summary><span class="word__term"><?= e($w['t']) ?></span><span class="word__read" aria-hidden="true">✓</span><span class="sr-only js-read-label"></span></summary>
                        <div class="word__body">
                            <?php if ($f !== null): ?>
                                <dl class="word__forms">
                                    <?php foreach (['-s form', 'Past', 'Past participle', '-ing form'] as $n => $label): ?><div><dt><?= e($label) ?></dt><dd<?= isset($w['n']) && in_array($n, [1, 2], true) ? ' class="word__irregular"' : '' ?>><?= e($f[$n]) ?></dd></div><?php endforeach; ?>
                                </dl>
                            <?php endif; ?>
                            <p class="word__meaning"><?= e($w['m']) ?></p>
                            <?php if (($w['x'] ?? '') !== ''): ?><p class="word__example"><?= WordText::html((string) $w['x']) ?></p><?php endif; ?>
                            <?php if (($w['n'] ?? '') !== ''): ?><p class="note"><?= e($f !== null ? 'Irregular: learn the past and the past participle by heart.' : ucfirst((string) $w['n'])) ?></p><?php endif; ?>
                            <p class="word__actions">
                                <button type="button" class="btn btn--small btn--ghost js-know" hidden aria-pressed="false">I know this</button>
                                <button type="button" class="btn btn--small btn--ghost js-say" hidden data-say="<?= e($f !== null ? $w['t'] . ', ' . implode(', ', str_replace('/', ' or ', $f)) : ($w['x'] ?? $w['t'])) ?>">Listen</button>
                                <?php if ($canEdit): ?><a class="btn btn--small btn--ghost" href="/studio/english/<?= e($slug) ?>/<?= e($w['i']) ?>">Correct</a><?php endif; ?>
                            </p>
                        </div>
                    </details></li>
                <?php endforeach; ?>
            </ol>
            <?php if ($list['pages'] > 1): ?>
                <nav class="word-pages" aria-label="Pages">
                    <?php if ($list['page'] > 1): ?><a class="btn btn--small btn--ghost" rel="prev" href="<?= e($url($list['page'] - 1) . '#words') ?>">Previous</a><?php endif; ?>
                    <span>Page <?= e($list['page']) ?> of <?= e($list['pages']) ?></span>
                    <?php if ($list['page'] < $list['pages']): ?><a class="btn btn--small" rel="next" href="<?= e($url($list['page'] + 1) . '#words') ?>">Next</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<aside class="practise-card js-practise-card" hidden aria-label="Practise">
    <p><strong>Practise what you have learned</strong><br><span class="js-practise-words"></span></p>
    <div class="practise-card__actions"><a class="btn btn--small" href="/english/<?= e($slug) ?>/practise">Practise now</a> <button type="button" class="btn btn--small btn--ghost js-practise-later">Later</button></div>
</aside>
<script type="module" src="<?= e($asset('js/english/words.js')) ?>"></script>
