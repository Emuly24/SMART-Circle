<?php
/**
 * A student's drawing for the tutor, with "Write on it": the writing is a layer of its own over the drawing.
 * @var array<string, mixed> $d
 * @var string $name of the student
 * @var int $submissionId
 * @var bool $canvasOn
 */
?>
<?= $view->partial('drawing', ['d' => $d, 'alt' => ($d['kind'] === 'photo' ? 'Photo from ' : 'Drawing by ') . $name]) ?>
<?php if ($canvasOn): ?>
    <div class="write-on" data-write-on="/studio/submissions/<?= e($submissionId) ?>/drawings/<?= e($d['id']) ?>" data-for="<?= e($d['id']) ?>" data-picture="/drawings/<?= e($d['id']) ?>"
         data-title="<?= e($name) ?>" data-marked="<?= !empty($d['marks_strokes']) ? '1' : '0' ?>" hidden>
        <button type="button" class="btn btn--small js-write"><?= !empty($d['marks_path']) ? 'Change my writing' : 'Write on it' ?></button>
        <button type="button" class="btn btn--small btn--ghost js-clear" <?= empty($d['marks_path']) ? 'hidden' : '' ?>>Take my writing off</button>
        <span class="muted" role="status"></span>
    </div>
<?php endif; ?>
