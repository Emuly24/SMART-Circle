<?php
/**
 * "Insert" toolbar above a notes text box: tables, symbols, equations, fractions, boxes and reference tables.
 * It types the notes markup into the box (works without it too: the markup can be typed by hand).
 * Needs public/assets/js/notes-insert.js.
 */
use SmartCircle\Support\ReferenceTables;
use SmartCircle\Support\Symbols;

$subjectNames = \SmartCircle\Support\Subjects::NAMES;
?>
<div class="insert-bar js-insert-bar" hidden>
    <button type="button" class="btn btn--small btn--ghost" data-wrap="**|**" title="Bold">B</button>
    <button type="button" class="btn btn--small btn--ghost" data-insert="# " data-line title="Heading"># Heading</button>
    <button type="button" class="btn btn--small btn--ghost" data-insert="= " data-line title="A centred equation or calculation step">= Equation</button>
    <button type="button" class="btn btn--small btn--ghost" data-wrap="frac{|}{b}" title="Stacked fraction">a⁄b Fraction</button>
    <button type="button" class="btn btn--small btn--ghost" data-wrap="^{|}" title="Power / superscript">x² Power</button>
    <button type="button" class="btn btn--small btn--ghost" data-wrap="_{|}" title="Subscript">H₂ Sub</button>
    <button type="button" class="btn btn--small btn--ghost" data-pop="symbols">Ω Symbols</button>
    <button type="button" class="btn btn--small btn--ghost" data-pop="table">▦ Table</button>
    <button type="button" class="btn btn--small btn--ghost" data-insert="1. " data-line title="A numbered list; a) and i) go inside it">1. List</button>
    <button type="button" class="btn btn--small btn--ghost" data-pop="link">🔗 Link</button>
    <button type="button" class="btn btn--small btn--ghost js-preview" data-preview="/studio/notes/preview">👁 Preview</button>
    <select class="js-insert-box" aria-label="Insert a box">
        <option value="">Box…</option>
        <option value="> Real life: ">Real life (amber)</option>
        <option value="> Why it matters: ">Why it matters (amber)</option>
        <option value="> Remember: ">Remember (blue)</option>
        <option value="> Key idea: ">Key idea (blue)</option>
        <option value="> Example: ">Example (green)</option>
        <option value="> Tip: ">Tip (green)</option>
        <option value="> Careful: ">Careful (warning)</option>
    </select>
    <select class="js-insert-ref" aria-label="Insert a standard reference table">
        <option value="">Standard table…</option>
        <?php foreach (ReferenceTables::menu() as $subject => $tables): ?>
            <optgroup label="<?= e($subjectNames[$subject] ?? $subject) ?>">
                <?php foreach ($tables as $key => $title): ?><option value="<?= e($key) ?>"><?= e($title) ?></option><?php endforeach; ?>
            </optgroup>
        <?php endforeach; ?>
    </select>
</div>
<div class="insert-pop js-pop-symbols" hidden>
    <?php foreach (Symbols::picker() as $group => $list): ?>
        <div class="insert-pop__group"><strong><?= e($group) ?></strong>
            <?php foreach ($list as $sym): ?><button type="button" class="insert-pop__sym" data-sym="<?= e($sym) ?>"><?= e($sym) ?></button><?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    <p class="muted">You can also type <code>\alpha</code>, <code>\Delta</code>, <code>\deg</code>, <code>\therefore</code>, <code>\times</code>, <code>\pi</code> …</p>
</div>
<div class="insert-pop js-pop-table" hidden>
    <div class="insert-pop__row">
        <label>Columns <input type="number" class="js-table-cols" min="1" max="8" value="3"></label>
        <label>Rows (after the heading) <input type="number" class="js-table-rows" min="1" max="30" value="3"></label>
        <button type="button" class="btn btn--small js-table-insert">Insert table</button>
    </div>
    <p class="muted">Each row is a line like <code>| cell | cell |</code>; the first row is the heading. Replace the words with your own.</p>
</div>
<div class="insert-pop js-pop-link" hidden>
    <div class="insert-pop__row">
        <label>Words to tap <input type="text" class="js-link-words" maxlength="150" placeholder="e.g. notes about the mole"></label>
        <label>Goes to <select class="js-link-type">
            <option value="note">Other notes</option><option value="table">A standard table</option><option value="web">A website</option></select></label>
        <label data-link="note">Notes <select class="js-link-note" data-list="/studio/notes/board-list"><option value="">Choose…</option></select></label>
        <label data-link="table" hidden>Table <select class="js-link-table"><option value="">Choose…</option>
            <?php foreach (ReferenceTables::menu() as $subject => $tables): ?><optgroup label="<?= e($subjectNames[$subject] ?? $subject) ?>"><?php foreach ($tables as $key => $title): ?><option value="<?= e($key) ?>"><?= e($title) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></label>
        <label data-link="web" hidden>Address <input type="url" class="js-link-web" placeholder="https://" maxlength="500"></label>
        <button type="button" class="btn btn--small js-link-insert">Put the link in</button>
    </div>
    <p class="muted" role="status" data-link-msg>Students can open linked notes only when their school has taught that topic.</p>
</div>
<div class="note-preview note-prose js-preview-box" hidden tabindex="-1"></div>
