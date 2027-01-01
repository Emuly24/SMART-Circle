<?php
/**
 * @var array<string, array<string, mixed>> $kinds
 * @var list<array<string, mixed>> $sent
 * @var bool $student
 * @var bool $teaches
 */
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><a href="/english">English</a></p>
        <h1>Writing studio</h1>
        <p class="lead">Choose what you want to write. See what it is made of, read an example that explains itself, and then write your own, one part at a time.</p>

        <div id="writing-drafts" class="writing-drafts" data-student="<?= $student ? '1' : '' ?>" data-kinds="<?= e((string) json_encode(array_map(static fn (array $g): string => $g['name'], $kinds))) ?>" hidden></div>

        <?php if ($sent !== []): ?>
            <h2 class="h3">Sent to your teacher</h2>
            <ul class="writing-list">
                <?php foreach ($sent as $p): ?>
                    <li><a href="/english/writing/sent/<?= e($p['id']) ?>"><strong><?= e($p['title'] !== '' ? $p['title'] : ($kinds[$p['kind']]['name'] ?? $p['kind'])) ?></strong></a>
                        <span class="muted"><?= e($kinds[$p['kind']]['name'] ?? '') ?> · <?= e(date('j M', (int) strtotime((string) $p['submitted_at']))) ?></span>
                        <span class="chip <?= $p['marked_at'] !== null ? 'chip--lesson' : 'chip--open' ?>"><?= $p['marked_at'] !== null ? 'Answered' : 'Waiting' ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h2>What do you want to write?</h2>
        <div class="english-topics">
            <?php foreach ($kinds as $k => $g): ?>
                <article class="english-topic">
                    <h3><a href="/english/writing/<?= e($k) ?>"><?= e($g['name']) ?></a></h3>
                    <p><?= e($g['intro']) ?></p>
                    <p class="english-topic__foot"><span><?= e($g['min']) ?> to <?= e($g['max']) ?> words</span><span><?= e(count($g['parts'])) ?> parts</span></p>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="note"><?php if ($student): ?>Your drafts are private. Nobody reads them until you choose “Send to my teacher”.<?php elseif ($ctx->isGuest()): ?>What you write stays on this device. Students of SMART Circle can also send a piece to a teacher.<?php else: ?>What you write here stays on this device.<?php endif; ?></p>
        <?php if ($teaches): ?><p><a class="btn btn--small btn--ghost" href="/studio/marking">Pieces to read</a></p><?php endif; ?>
        <?= $view->partial('share_buttons', ['shareUrl' => $shareLink('/english/writing'), 'shareText' => 'How to write letters, speeches, reports, stories and more, with examples that explain themselves. Free, from SMART Circle.', 'label' => 'Share the writing studio']) ?>
    </div>
</section>
<script type="module" src="<?= e($asset('js/writing/list.js')) ?>"></script>
