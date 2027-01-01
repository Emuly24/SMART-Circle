<?php
/**
 * Everything to practise in one topic: questions, words and orders, in parts. The playground reads its questions from here.
 * @var list<array<string, mixed>> $parts
 * @var array<string, mixed> $topic
 * @var bool $drills
 * @var bool $canvasOn
 * @var string $show questions | words
 */
use SmartCircle\Presentation\View\NoteMarkup;

foreach ($parts as $i => $p):
    $some = $show === 'questions' ? $p['items'] !== [] : $p['words'] !== [] || $p['orders'] !== [];
    if (!$some) {
        continue;
    } ?>
    <section class="ppart" data-part="<?= e($p['title'] !== '' ? $p['title'] : $topic['title']) ?>" data-topic="<?= e($topic['id']) ?>"<?= $p['waits'] ? ' data-waits' : '' ?>>
        <?php if ($p['title'] !== ''): ?><h3><?= e($p['title']) ?></h3><?php endif; ?>
        <?php if ($show === 'questions' && ($p['note'] !== null || $p['lesson'] !== null)): ?>
            <p class="note"><?= $p['lesson'] !== null ? '<a href="/lessons/' . e($p['lesson']) . '">Watch the lesson</a>' : '' ?><?= $p['lesson'] !== null && $p['note'] !== null ? ' · ' : '' ?><?= $p['note'] !== null ? '<a href="/notes/' . e($p['note']) . '">Read the notes</a>' : '' ?><?= $p['waits'] ? '. These questions join the playground when you have finished.' : '' ?></p>
        <?php endif; ?>
        <?php if ($show === 'questions'): ?>
            <?php foreach ($p['items'] as $q): ?><?= $view->partial('practice_item', ['q' => $q, 'drills' => $drills, 'canvasOn' => $canvasOn]) ?><?php endforeach; ?>
        <?php else: ?>
            <?php foreach ($p['words'] as $w): ?>
                <div class="pwords card" data-words="<?= e($w['title'] !== '' ? $w['title'] : ($p['title'] !== '' ? $p['title'] : $topic['title'])) ?>">
                    <?php if ($w['title'] !== ''): ?><h4><?= e($w['title']) ?></h4><?php endif; ?>
                    <dl><?php foreach ($w['rows'] as [$term, $meaning]): ?><div><dt><?= NoteMarkup::inline($term) ?></dt><dd><?= NoteMarkup::inline($meaning) ?></dd></div><?php endforeach; ?></dl>
                </div>
            <?php endforeach; ?>
            <?php foreach ($p['orders'] as $o): ?>
                <div class="porder card" data-order="<?= e($o['title']) ?>">
                    <h4><?= NoteMarkup::inline($o['title'] !== '' ? $o['title'] : 'The steps in order') ?></h4>
                    <ol><?php foreach ($o['rows'] as $s): ?><li><?= NoteMarkup::inline($s) ?></li><?php endforeach; ?></ol>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
