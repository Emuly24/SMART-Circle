<?php
/** What opens over a board, in the studio and on the drawing page: the bar of the selection, tidy offers, typing, shapes and objects. */
?>
<div class="select-bar" id="select-bar" role="toolbar" aria-label="What you chose" hidden>
    <button type="button" class="btn btn--small" id="select-step" hidden title="Show the next line of the working">Next step</button>
    <button type="button" class="btn btn--small" id="select-edit" hidden title="Change the values; the drawing follows">Change</button>
    <button type="button" class="btn btn--small" id="select-tidy" hidden title="Turn your drawing into a tidy shape or symbol">Tidy</button>
    <button type="button" class="btn btn--small" id="select-raw" hidden title="Bring back what you drew">My drawing</button>
    <button type="button" class="btn btn--small" id="select-copy">Copy</button>
    <button type="button" class="btn btn--small" id="select-delete">Delete</button>
    <span>Tap a colour or size to change it</span>
</div>

<div class="suggest" id="suggest" role="group" aria-label="Offer to tidy your drawing" hidden></div>

<div class="board-panel" id="tidy-panel" role="dialog" aria-label="Tidy" hidden>
    <div class="board-panel__head"><strong>Tidy what you chose</strong>
        <button type="button" class="btn btn--small btn--ghost" data-close>Close</button></div>
    <div class="board-panel__row" id="tidy-shapes"></div>
    <p class="muted-light" id="tidy-none">This does not look like a shape the studio knows.</p>
    <div id="tidy-write">
        <p class="board-panel__label">Or is it one of these?</p>
        <div class="tidy__grid" id="tidy-symbols"></div>
        <details><summary>Another symbol <small>choose it once and the studio learns your handwriting, on this device only</small></summary>
            <div class="tidy__grid" id="tidy-all"></div></details>
    </div>
    <button type="button" class="btn btn--small btn--ghost" id="tidy-forget" hidden>Forget my handwriting</button>
</div>

<form class="text-entry" id="text-entry" hidden>
    <textarea id="text-input" rows="5" maxlength="2000" autocomplete="off" autocapitalize="off" spellcheck="false" aria-label="Text or equations (one per line)"
        placeholder="Type one or more lines, e.g.&#10;v = u + at&#10;x^2 + 3x = 0&#10;2H_2 + O_2 -> 2H_2O"></textarea>
    <div class="text-entry__row">
        <label class="text-entry__size">Size
            <select id="text-size">
                <option value="0">Pen size</option>
                <option value="30">Small</option>
                <option value="42">Medium</option>
                <option value="56">Large</option>
                <option value="72">Huge</option>
            </select></label>
        <button type="submit" class="btn btn--small">Add to the board</button>
        <button type="button" class="btn btn--small btn--ghost" id="text-cancel">Cancel</button>
    </div>
    <p class="text-entry__help">Each line goes under the last. x^2 superscript · H_2O subscript · -&gt; arrow · * times · sqrt √ · &lt;= ≤ · \Delta Δ · \theta θ · \deg ° · \pi π · frac{a}{b} · Ctrl/⌘ + Enter adds</p>
</form>

<div class="board-panel" id="shapes-panel" role="dialog" aria-label="Shapes" hidden>
    <div class="board-panel__head"><strong>Shapes</strong><span>Choose one, then tap the board where it should go.</span>
        <button type="button" class="btn btn--small btn--ghost" data-close>Close</button></div>
    <div class="board-panel__row">
        <label>Subject <select id="shapes-subject"><option value="">All subjects</option></select></label>
        <input type="search" id="shapes-search" placeholder="Find a shape, e.g. ammeter" aria-label="Find a shape" autocomplete="off">
        <label>Size <select id="stamp-size"><option value="140">Small</option><option value="220" selected>Medium</option><option value="320">Large</option><option value="460">Very large</option></select></label>
        <span class="muted-light">Lines use the colour and pen size you have chosen. For wires, use the Line tool: it snaps straight.</span>
    </div>
    <div id="shapes-list" class="shapes-list"></div>
</div>

<div class="board-panel" id="objects-panel" role="dialog" aria-label="Maths and science objects" hidden>
    <div class="board-panel__head"><strong>Maths and science objects</strong>
        <button type="button" class="btn btn--small btn--ghost" data-close>Close</button></div>
    <p class="board-panel__paused" data-paused hidden>The recording is paused. It goes on when you close this.</p>
    <div id="objects-choose">
        <div class="board-panel__row">
            <input type="search" id="objects-search" class="board-field" placeholder="Find one, e.g. long division" aria-label="Find an object" autocomplete="off">
            <label>Subject <select id="objects-subject"><option value="">All subjects</option></select></label>
        </div>
        <p class="muted-light" id="objects-none" hidden>Nothing matches. Try fewer words.</p>
        <div id="objects-list" class="shapes-list"></div>
    </div>
    <div id="objects-form" hidden>
        <button type="button" class="btn btn--small btn--ghost" id="objects-back">All objects</button>
        <h3 class="objects__name" id="objects-name"></h3>
        <div id="objects-preview"></div>
        <p class="objects__note" id="objects-note" role="status"></p>
        <div id="objects-fields"></div>
        <label class="object-check" id="objects-steps"><input type="checkbox"> Show the working step by step <small>“Next step” on the board adds a line</small></label>
        <button type="button" class="btn" id="objects-put">Put on the board</button>
    </div>
</div>
