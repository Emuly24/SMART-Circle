<?php
/**
 * One practice question. It works as it is without JavaScript (everything opens by touch); practice/item.js adds the answer
 * box and the marking, in the practice library and in the playground.
 * @var array<string, mixed> $q from PracticeText
 * @var bool $drills
 * @var bool $canvasOn
 */
use SmartCircle\Presentation\View\NoteMarkup;

$data = ['type' => $q['type'], 'data' => array_intersect_key((array) $q['data'], array_flip(['answer', 'unit', 'unit_required', 'tolerance_pct', 'correct', 'accepted', 'paper'])), 'marks' => (int) $q['marks'],
    'level' => $q['level'], 'drill' => $drills ? $q['drill'] : '', 'canvas' => $canvasOn];
$fold = static fn (string $class, string $title, string $html): string => '<details class="pitem__more ' . $class . '"><summary>' . e($title) . '</summary><div class="note-prose">' . $html . '</div></details>';
?>
<article class="pitem card" id="q-<?= e($q['id']) ?>" data-item="<?= e((string) json_encode($data, JSON_UNESCAPED_UNICODE)) ?>">
    <p class="pitem__meta"><span class="chip"><?= e([1 => 'First steps', 2 => 'Steady', 3 => 'Stretch'][$q['level']]) ?></span> <span class="muted"><?= e($q['marks']) ?> mark<?= (int) $q['marks'] === 1 ? '' : 's' ?></span></p>
    <div class="note-prose pitem__ask"><?= NoteMarkup::render((string) $q['prompt']) ?></div>
    <?php if ($q['type'] === 'mcq'): ?>
        <ol class="note-ol-a pitem__options"><?php foreach ($q['data']['options'] as $o): ?><li><?= NoteMarkup::inline((string) $o) ?></li><?php endforeach; ?></ol>
    <?php endif; ?>
    <div class="pitem__work" hidden></div>
    <div class="pitem__folds">
        <?php if ($q['simple'] !== ''): ?><?= $fold('pitem__simple', 'Explain like I’m new', NoteMarkup::render($q['simple'])) ?><?php endif; ?>
        <?php foreach ($q['hints'] as $i => $h): ?><?= $fold('pitem__hint', 'Hint ' . ($i + 1), NoteMarkup::render($h)) ?><?php endforeach; ?>
        <?php if ($q['steps'] !== ''): ?><?= $fold('pitem__steps', 'Step by step', NoteMarkup::render($q['steps'])) ?><?php endif; ?>
        <?php if ($q['sample'] !== []): ob_start(); ?>
            <ol class="sample">
                <?php foreach ($q['sample'] as [$work, $remark]): ?><li><div class="sample__work"><?= NoteMarkup::inline($work) ?></div><?php if ($remark !== ''): ?><p class="sample__remark"><?= NoteMarkup::inline($remark) ?></p><?php endif; ?></li><?php endforeach; ?>
            </ol>
            <?= $fold('pitem__sample', 'Show me a sample', (string) ob_get_clean()) ?>
        <?php endif; ?>
        <?php if ($q['mistakes'] !== []): ?><?= $fold('pitem__mistakes', 'Common mistakes', '<ul>' . implode('', array_map(static fn (string $m): string => '<li>' . NoteMarkup::inline($m) . '</li>', $q['mistakes'])) . '</ul>') ?><?php endif; ?>
        <?= $fold('pitem__key', 'The answer', $q['type'] === 'mcq'
            ? '<p>' . e(chr(97 + (int) ($q['data']['correct'] ?? 0))) . ') ' . NoteMarkup::inline((string) ($q['data']['options'][(int) ($q['data']['correct'] ?? 0)] ?? '')) . '</p>'
            : NoteMarkup::render((string) $q['answer'])) ?>
    </div>
</article>
