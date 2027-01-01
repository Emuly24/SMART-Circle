<?php
/**
 * Everything that can be added to notes: text, a picture, a drawing, an exercise. It stands at the end, or
 * between two parts after "Add here".
 * @var string $base
 * @var int|null $after
 * @var \Closure $tool
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Application\Notes\NoteService;

$place = '<input type="hidden" name="after" value="' . ($after !== null ? $after : '') . '">';
$fields = ['after' => $after !== null ? (string) $after : ''];
?>
<div class="note-add" id="add">
    <p class="note-add__where" data-add-where<?= $after === null ? ' hidden' : '' ?>>Adding <?= $after === 0 ? 'before the first part' : 'here, between two parts' ?>. <a href="<?= e($base) ?>#add" data-add-after="">Add at the end instead</a></p>
    <div class="card section-card">
        <h2 class="h3">Add a text section</h2>
        <form method="post" action="<?= e($base) ?>/text" class="form"><?= $csrf->field() ?><?= $place ?>
            <?= $view->partial('insert_bar') ?>
            <textarea name="body" rows="8" class="note-editor" aria-label="Text of the new section" placeholder="# Density&#10;Density is mass per unit volume: ρ = m / V.&#10;&#10;- Water: 1000 kg/m^3&#10;&#10;&gt; Real life: a dugout canoe floats because it is less dense than water."></textarea>
            <p class="note">Start with <code># A heading</code>: it goes in the list of contents. One section is one page on the lesson board. An empty line ends a paragraph or a box. <a href="#format-guide" data-open-guide>Formatting guide</a></p>
            <div class="form-actions"><button type="submit" class="btn btn--small">Add section</button></div>
        </form>
    </div>
    <div class="detail-grid">
        <div class="card">
            <h2 class="h3">Add a picture or slide</h2>
            <form method="post" action="<?= e($base) ?>/image" enctype="multipart/form-data" class="form"><?= $csrf->field() ?><?= $place ?>
                <label class="field"><span class="field__label">Picture (JPG, PNG or WebP, up to 5 MB)</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
                <label class="field"><span class="field__label">Caption <span class="muted">(optional, shown under it)</span></span><input type="text" name="caption" maxlength="500"></label>
                <label class="field"><span class="field__label">What does it show? <span class="muted">(for students who cannot see it)</span></span><input type="text" name="alt" maxlength="300"></label>
                <label class="field"><span class="field__label">Position</span><select name="align"><?php foreach (NoteService::ALIGN as $ak => $al): ?><option value="<?= e($ak) ?>"><?= e($al) ?></option><?php endforeach; ?></select></label>
                <p class="note">For slides, export each slide as a picture and add them in order. A board page saved with “Picture” can be added here too.</p>
                <div class="form-actions"><button type="submit" class="btn btn--small">Upload</button></div>
            </form>
        </div>
        <div class="card drawpad-card">
            <h2 class="h3">Draw a picture</h2>
            <p class="muted">Sketch a diagram, graph or circuit with your finger or Apple Pencil; it is added like a picture.</p>
            <button type="button" class="btn btn--small js-drawpad-open" data-action="<?= e($base) ?>/image" data-after="<?= e($after ?? '') ?>" hidden>Open the drawing pad</button>
            <noscript><p class="note">The drawing pad needs JavaScript.</p></noscript>
        </div>
        <div class="card">
            <h2 class="h3">Add an exercise</h2>
            <p class="muted">Students must submit it before the next part opens.</p>
            <div class="decision__buttons">
                <?= $tool($base . '/checkpoint', 'Add a checkpoint', 'btn btn--small', $fields) ?>
                <?= $tool($base . '/checkpoint', 'Add the end-of-unit exercise', 'btn btn--small btn--ghost', ['final' => '1'] + $fields) ?>
            </div>
        </div>
    </div>
</div>
