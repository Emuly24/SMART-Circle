<?php
/**
 * Board lab: record strokes + voice, save on this device, replay.
 * @var callable $asset
 */
?>
<header class="studio-bar">
    <a class="studio-bar__logo" href="/dashboard" aria-label="Back to dashboard">
        <img src="<?= e($asset('brand/logo-mark.svg')) ?>" alt="" width="34" height="34">
    </a>
    <div class="seg" role="tablist" aria-label="Mode">
        <button type="button" class="seg__btn is-active" data-mode="record" role="tab" aria-selected="true">Board</button>
        <button type="button" class="seg__btn" data-mode="replay" role="tab" aria-selected="false">Replay</button>
    </div>
    <div class="studio-bar__status" id="status" aria-live="polite">Ready</div>
</header>

<!-- ============ RECORD MODE ============ -->
<section class="mode" id="mode-record">
    <div class="toolbar" role="toolbar" aria-label="Drawing tools">
        <div class="tool-group" role="group" aria-label="Tool">
            <button type="button" class="tool" data-tool="select" title="Choose: draw a loop round what you wrote, then move, resize, turn or copy it (V)">⬚<span>Choose</span></button>
            <button type="button" class="tool is-active" data-tool="pen" title="Pen (P)">✏️<span>Pen</span></button>
            <button type="button" class="tool" data-tool="highlighter" title="Highlighter: stays until you clear it (H)">🖍️<span>Highlight</span></button>
            <button type="button" class="tool" data-tool="eraser" title="Eraser: takes away only the ink it touches, never the notes (E)">🧽<span>Erase</span></button>
            <button type="button" class="tool" data-tool="laser" title="Pointer line: stays until you clear it (L)">🔴<span>Laser</span></button>
            <button type="button" class="tool" data-tool="point" title="Speaking pointer: touch a line to show which one you are explaining (hold Space, or hold a finger still)">👆<span>Point</span></button>
            <button type="button" class="tool" data-tool="text" title="Type text or an equation (T)">🔤<span>Type</span></button>
        </div>
        <details class="menu">
            <summary class="tool" id="draw-menu" title="Lines, boxes, circles and ready-made shapes">📐<span>Shapes</span></summary>
            <div class="menu__list">
                <button type="button" class="menu__item" data-tool="line" title="Straight line (wires): drag. Snaps level, upright or 45°">📏 Line</button>
                <button type="button" class="menu__item" data-tool="arrow" title="Arrow: drag">➜ Arrow</button>
                <button type="button" class="menu__item" data-tool="rect" title="Box: drag (nearly square becomes a square)">▭ Box</button>
                <button type="button" class="menu__item" data-tool="ellipse" title="Circle or oval: drag">◯ Circle</button>
                <button type="button" class="menu__item" id="shapes-open" title="Ready-made illustrations for every subject">🔌 Ready-made shapes…</button>
                <button type="button" class="menu__item" id="objects-open">🧮 Maths and science objects… <small>long division, angles, graphs, equations, circuits; change the values any time</small></button>
                <button type="button" class="menu__item" id="practical-open">🧪 Practical… <small>steps to tick off, with the diagram</small></button>
            </div>
        </details>
        <div class="tool-group" role="group" aria-label="Colour">
            <button type="button" class="swatch is-active" data-color="ink" aria-label="Black ink"></button>
            <button type="button" class="swatch" data-color="blue" aria-label="Blue"></button>
            <button type="button" class="swatch" data-color="green" aria-label="Green"></button>
            <button type="button" class="swatch" data-color="red" aria-label="Red"></button>
            <button type="button" class="swatch" data-color="amber" aria-label="Amber"></button>
            <button type="button" class="swatch" data-color="purple" aria-label="Purple"></button>
        </div>
        <div class="tool-group" role="group" aria-label="Pen and eraser size">
            <button type="button" class="size" data-size="4" aria-label="Thin">•</button>
            <button type="button" class="size is-active" data-size="7" aria-label="Medium">●</button>
            <button type="button" class="size" data-size="12" aria-label="Thick">⬤</button>
        </div>
        <div class="tool-group">
            <button type="button" class="tool" id="undo" title="Undo (Ctrl+Z, or tap with two fingers)">↶<span>Undo</span></button>
            <button type="button" class="tool" id="redo" title="Redo (Ctrl+Shift+Z, or tap with three fingers)">↷<span>Redo</span></button>
            <details class="menu">
                <summary class="tool" id="clear-menu" title="Clear highlights, your ink or the whole page">🧹<span>Clear</span></summary>
                <div class="menu__list">
                    <button type="button" class="menu__item" data-clear="marks">Clear annotations <small>highlights and pointer marks</small></button>
                    <button type="button" class="menu__item" data-clear="ink">Clear all I drew <small>notes stay on the page</small></button>
                    <button type="button" class="menu__item" data-clear="page">Erase page <small>a blank board; your saved notes do not change</small></button>
                </div>
            </details>
        </div>
        <details class="menu">
            <summary class="tool" id="add-menu" title="Put notes, slides, pictures or tables on the board">➕<span>Add</span></summary>
            <div class="menu__list">
                <button type="button" class="menu__item" id="notes-open">📄 Notes and slides <small>any part of what you have written</small></button>
                <button type="button" class="menu__item" id="picture-open">🖼️ Picture <small>from this device or an address</small></button>
                <button type="button" class="menu__item" id="tables-open">▦ Table <small>standard tables, or an empty one</small></button>
            </div>
        </details>
        <details class="menu">
            <summary class="tool" id="page-menu" title="Writing space, zoom, full screen and settings">⋯<span>Page</span></summary>
            <div class="menu__list">
                <button type="button" class="menu__item" id="more-space">⬇ More space below</button>
                <label class="menu__item"><input type="checkbox" id="hide-notes"> Hide the notes <small>write on a blank page; they come back when you untick</small></label>
                <button type="button" class="menu__item" id="zoom-in">＋ Zoom in</button>
                <button type="button" class="menu__item" id="zoom-out">－ Zoom out</button>
                <button type="button" class="menu__item" id="zoom-fit">Whole width</button>
                <button type="button" class="menu__item" id="fullscreen" title="Make the board fill the screen (F)">⛶ Full screen</button>
                <button type="button" class="menu__item" id="snapshot" title="Save what you drew on this page as a picture (for notes)">📷 Save my drawing as PNG</button>
                <button type="button" class="menu__item" id="snapshot-svg" title="The same as an SVG: sharp at any size">📷 Save my drawing as SVG</button>
                <hr>
                <label class="menu__item"><input type="checkbox" id="text-centred" checked> Centre typed lines</label>
                <label class="menu__item"><input type="checkbox" id="fingers-draw" checked> Fingers draw <small>off: only the Apple Pencil draws</small></label>
                <label class="menu__item"><input type="checkbox" id="suggest-on" checked> Offer tidy shapes and symbols <small>“Make a circle?”; nothing changes until you tap it</small></label>
                <label class="menu__item"><input type="checkbox" id="suggest-auto"> Tidy simple shapes by itself <small>undo brings your drawing back</small></label>
                <label class="menu__item"><input type="checkbox" id="noise-reduction"> Noise reduction <small>for a noisy room; starts with the next recording</small></label>
                <label class="menu__item"><input type="checkbox" id="reduce-motion"> Reduce motion <small>on this device</small></label>
                <button type="button" class="menu__item" id="keys-open">⌨ Keyboard shortcuts</button>
            </div>
        </details>
    </div>

    <div class="board-wrap" id="board-wrap">
        <canvas id="board" class="board" data-gl="<?= $inkGl ? 'on' : 'off' ?>" aria-label="Drawing board"></canvas>

        <div class="select-bar" id="select-bar" role="toolbar" aria-label="What you chose" hidden>
            <button type="button" class="btn btn--small" id="select-step" hidden title="Show the next line of the working">Next step</button>
            <button type="button" class="btn btn--small" id="select-edit" hidden title="Change the values; the drawing follows">Change</button>
            <button type="button" class="btn btn--small" id="select-tidy" hidden title="Turn your drawing into a tidy shape or symbol">Tidy</button>
            <button type="button" class="btn btn--small" id="select-raw" hidden title="Bring back what you drew">My drawing</button>
            <button type="button" class="btn btn--small" id="select-copy">Copy</button>
            <button type="button" class="btn btn--small" id="select-delete">Delete</button>
            <span>Tap a colour or size to change it</span>
        </div>

        <div class="points-bar" id="points-bar" role="group" aria-label="Slides" hidden>
            <button type="button" class="btn btn--small" id="points-next" title="Show the next point (Enter)">Next point</button>
            <span id="points-left"></span>
            <button type="button" class="points-bar__end" id="points-end" aria-label="Stop these slides">✕</button>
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

        <div class="board-panel" id="practical-panel" role="dialog" aria-label="Practical" hidden>
            <div class="board-panel__head"><strong>Practical</strong>
                <button type="button" class="btn btn--small btn--ghost" data-close>Close</button></div>
            <p class="board-panel__paused" data-paused hidden>The recording is paused. It goes on when you close this.</p>
            <div class="board-panel__row">
                <input type="search" id="practical-search" class="board-field" placeholder="Find by name or topic, e.g. soil" aria-label="Find a practical" autocomplete="off">
                <label>Subject <select id="practical-subject"><option value="">All subjects</option></select></label>
            </div>
            <div id="practical-list" class="notes-list"></div>
        </div>

        <div class="board-panel" id="tables-panel" role="dialog" aria-label="Tables" hidden>
            <div class="board-panel__head"><strong>Tables</strong>
                <button type="button" class="btn btn--small btn--ghost" data-close>Close</button></div>
            <p class="board-panel__paused" data-paused hidden>The recording is paused. It goes on when you close this.</p>
            <div class="board-panel__row">
                <select id="tables-select" aria-label="Standard table"><option value="">Loading the tables…</option></select>
                <button type="button" class="btn btn--small" id="tables-put">Put on the board</button>
            </div>
            <div class="board-panel__row">
                <span>Or an empty table:</span>
                <label>Columns <input type="number" id="tables-cols" min="1" max="8" value="3" class="board-num"></label>
                <label>Rows <input type="number" id="tables-rows" min="1" max="12" value="4" class="board-num"></label>
                <button type="button" class="btn btn--small btn--ghost" id="tables-empty">Draw it</button>
            </div>
        </div>

        <div class="board-panel" id="picture-panel" role="dialog" aria-label="Pictures" hidden>
            <div class="board-panel__head"><strong>Put a picture on the board</strong>
                <button type="button" class="btn btn--small btn--ghost" data-close>Close</button></div>
            <p class="board-panel__paused" data-paused hidden>The recording is paused. It goes on when you close this.</p>
            <div class="board-panel__row">
                <label class="btn btn--small file-btn">From this device<input type="file" id="picture-file" accept="image/*" class="sr-only"></label>
            </div>
            <form class="board-panel__row" id="picture-form">
                <input type="url" id="picture-url" class="board-field" placeholder="or its address: https://…" aria-label="Address of a picture" autocomplete="off">
                <button type="submit" class="btn btn--small btn--ghost">Fetch it</button>
            </form>
            <div id="picture-ready" hidden>
                <img id="picture-preview" class="picture-preview" alt="The picture you chose">
                <label class="board-panel__label">Caption: what it shows, and who made it if it is not yours
                    <input type="text" id="picture-caption" class="board-field" maxlength="300" autocomplete="off"></label>
                <button type="button" class="btn btn--small" id="picture-put">Put on the board</button>
            </div>
            <p class="board-panel__message" id="picture-message" role="status"></p>
        </div>

        <div class="board-panel" id="notes-panel" role="dialog" aria-label="Notes and slides" hidden>
            <div class="board-panel__head"><strong>Put notes on the board</strong>
                <button type="button" class="btn btn--small btn--ghost" data-close>Close</button></div>
            <p class="board-panel__paused" data-paused hidden>The recording is paused. It goes on when you close this.</p>
            <div class="board-panel__row">
                <input type="search" id="notes-search" class="board-field" placeholder="Search all your notes and slides" aria-label="Search all your notes and slides" autocomplete="off">
            </div>
            <div class="board-panel__row">
                <label>Subject <select id="notes-subject"><option value="">All</option></select></label>
                <label>Form <select id="notes-form"><option value="">All</option><option>1</option><option>2</option><option>3</option><option>4</option></select></label>
            </div>
            <fieldset class="board-panel__where"><legend>Show it as</legend>
                <label><input type="radio" name="layout" value="pages" checked> Pages of notes</label>
                <label><input type="radio" name="layout" value="slides"> Slides, one point at a time</label></fieldset>
            <fieldset class="board-panel__where"><legend>Where</legend>
                <label><input type="radio" name="where" value="new" checked> On a new page</label>
                <label><input type="radio" name="where" value="here"> On this page, under what is there</label></fieldset>
            <div id="notes-list" class="notes-list" aria-live="polite"><p class="muted-light">Loading your notes…</p></div>
        </div>
    </div>

    <div class="rec-bar">
        <button type="button" class="rec-btn" id="rec" aria-label="Start recording"><span class="rec-dot"></span><span id="rec-label">Record</span></button>
        <button type="button" class="btn btn--small btn--ghost" id="stop" disabled title="Finish this part and save it (S)">Stop &amp; save</button>
        <button type="button" class="btn btn--small btn--ghost" id="discard" disabled title="Delete this recording without saving it (D)">Discard</button>
        <span class="rec-time" id="rec-time">0:00</span>
        <span class="rec-size" id="rec-size"></span>
        <div class="board-pages" role="group" aria-label="Board pages">
            <button type="button" class="board-pages__btn" id="page-prev" aria-label="Previous page">◀</button>
            <span class="page-label" id="page-label" aria-live="polite">Page 1</span>
            <button type="button" class="board-pages__btn" id="page-next" aria-label="Next page, or a new blank one">▶</button>
        </div>
        <div class="board-scroll" id="board-scroll" role="group" aria-label="Move along this page" hidden>
            <button type="button" class="board-pages__btn" id="scroll-up" aria-label="Scroll up">▲</button>
            <button type="button" class="board-pages__btn" id="scroll-down" aria-label="Scroll down">▼</button>
        </div>
    </div>
</section>

<dialog class="studio-dialog" id="ask-dialog" aria-labelledby="ask-title">
    <h2 id="ask-title"></h2>
    <p id="ask-text"></p>
    <div class="studio-dialog__actions" id="ask-actions"></div>
</dialog>

<dialog class="studio-dialog" id="save-dialog" aria-labelledby="save-title">
    <form id="save-form">
        <h2 id="save-title">Save this part?</h2>
        <p id="save-info"></p>
        <label class="board-panel__label">Name of this part
            <input type="text" id="save-name" class="board-field" maxlength="150" required autocomplete="off"></label>
        <div class="studio-dialog__actions">
            <button type="submit" class="btn btn--green">Save</button>
            <button type="button" class="btn btn--ghost" id="save-back">Go back, still recording</button>
            <button type="button" class="btn btn--ghost btn--danger-text" id="save-delete">Delete it</button>
        </div>
    </form>
</dialog>

<dialog class="studio-dialog" id="keys-dialog" aria-labelledby="keys-title">
    <h2 id="keys-title">Keyboard shortcuts</h2>
    <dl class="keys">
        <?php foreach ([
            'R' => 'Record, pause, go on', 'S' => 'Stop and save', 'D' => 'Discard the recording', 'Space (hold)' => 'Speaking pointer: point at a line',
            'P · H · E' => 'Pen · Highlighter · Eraser', 'L · T · V' => 'Laser line · Type · Choose', '1 – 6' => 'Colours', '[ · ]' => 'Thinner · thicker',
            'Ctrl + Z' => 'Undo', 'Ctrl + Shift + Z' => 'Redo', 'C' => 'Clear annotations', 'Shift + C' => 'Erase page',
            '← · →' => 'Page before · page after', '↑ · ↓' => 'Along this page', '+ · − · 0' => 'Zoom in · out · whole width', 'N' => 'Put notes on the board', 'Enter' => 'Next point of the slides', 'F' => 'Full screen', 'Delete' => 'Delete what you chose', '?' => 'This list',
        ] as $key => $does): ?><dt><kbd><?= e($key) ?></kbd></dt><dd><?= e($does) ?></dd><?php endforeach; ?>
    </dl>
    <div class="studio-dialog__actions"><button type="button" class="btn" data-dialog-close>Close</button></div>
</dialog>

<!-- ============ REPLAY MODE ============ -->
<section class="mode" id="mode-replay" hidden>
    <div class="replay-layout">
        <aside class="library">
            <h2>Saved on this device</h2>
            <div class="library__found" id="library-found" hidden></div>
            <ul class="library__list" id="library"></ul>
            <p class="library__empty" id="library-empty">No lessons yet. Record one on the Board tab.</p>
            <p class="library__upload" id="upload-status" aria-live="polite" hidden></p>
            <a class="btn btn--small btn--ghost" href="/studio/lessons">Lessons on the site</a>
            <label class="btn btn--small btn--ghost file-btn">
                Open a lesson file
                <input type="file" id="import" accept=".scl,application/octet-stream" hidden>
            </label>
        </aside>
        <div class="player">
            <?= $view->partial('board_player', ['overlay' => '', 'speaker' => null, 'canAsk' => false, 'extra' => '<a class="btn btn--small btn--ghost" id="export" hidden download>Download file</a>']) ?>
            <p class="player-info" id="player-info"></p>
        </div>
    </div>
</section>

<script type="module" src="<?= e($asset('js/board/lab.js')) ?>"></script>
