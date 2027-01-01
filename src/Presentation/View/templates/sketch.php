<?php
/**
 * The drawing page: opened by our own pages in a frame (sketchpad.js), which say what it is for and receive the picture.
 * @var callable $asset
 * @var \SmartCircle\Presentation\View\View $view
 */
?>
<main class="mode sketch" id="sketch" hidden>
    <header class="studio-bar sketch__bar">
        <button type="button" class="btn btn--small btn--ghost" id="sketch-cancel">Cancel</button>
        <h1 class="sketch__title" id="sketch-title">Your drawing</h1>
        <div class="studio-bar__status" id="status" aria-live="polite"></div>
        <button type="button" class="btn btn--small btn--green" id="sketch-done">Insert</button>
    </header>
    <div class="toolbar" role="toolbar" aria-label="Drawing tools">
        <div class="tool-group" role="group" aria-label="Tool">
            <button type="button" class="tool" data-tool="select" title="Choose: draw a loop round what you wrote, then move, resize, turn or copy it (V)">⬚<span>Choose</span></button>
            <button type="button" class="tool is-active" data-tool="pen" title="Pen (P)">✏️<span>Pen</span></button>
            <button type="button" class="tool" data-tool="highlighter" data-needs="highlighter" title="Highlighter (H)">🖍️<span>Highlight</span></button>
            <button type="button" class="tool" data-tool="eraser" title="Eraser: takes away only the ink it touches (E)">🧽<span>Erase</span></button>
            <button type="button" class="tool" data-tool="text" data-needs="text" title="Type words or an equation: tap where they should go (T)">🔤<span>Type</span></button>
        </div>
        <details class="menu" data-needs="lines shapes objects">
            <summary class="tool" id="draw-menu" title="Lines, boxes, circles and ready-made shapes">📐<span>Shapes</span></summary>
            <div class="menu__list">
                <button type="button" class="menu__item" data-tool="line" data-needs="lines" title="Straight line: drag. Snaps level, upright or 45°">📏 Line</button>
                <button type="button" class="menu__item" data-tool="arrow" data-needs="lines" title="Arrow: drag">➜ Arrow</button>
                <button type="button" class="menu__item" data-tool="rect" data-needs="lines" title="Box: drag (nearly square becomes a square)">▭ Box</button>
                <button type="button" class="menu__item" data-tool="ellipse" data-needs="lines" title="Circle or oval: drag">◯ Circle</button>
                <button type="button" class="menu__item" id="shapes-open" data-needs="shapes">🔌 Ready-made shapes… <small>circuits, apparatus, diagrams</small></button>
                <button type="button" class="menu__item" id="objects-open" data-needs="objects">🧮 Maths and science objects… <small>graphs, long division, equations; change the values any time</small></button>
            </div>
        </details>
        <details class="menu" id="words-menu" data-marking hidden>
            <summary class="tool" title="Short, kind words: choose one, then tap where it should go">💬<span>Words</span></summary>
            <div class="menu__list">
                <?php foreach (\SmartCircle\Application\Drawings\DrawingRules::WORDS as $word): ?>
                    <button type="button" class="menu__item" data-word="<?= e($word) ?>"><?= e($word) ?></button>
                <?php endforeach; ?>
            </div>
        </details>
        <div class="tool-group" role="group" aria-label="Colour">
            <button type="button" class="swatch is-active" data-color="ink" aria-label="Black ink"></button>
            <button type="button" class="swatch" data-color="blue" aria-label="Blue"></button>
            <button type="button" class="swatch" data-color="green" aria-label="Green"></button>
            <button type="button" class="swatch" data-color="red" data-answer aria-label="Red"></button>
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
        </div>
        <details class="menu">
            <summary class="tool" id="page-menu" title="Space, zoom and settings">⋯<span>More</span></summary>
            <div class="menu__list">
                <button type="button" class="menu__item" data-clear="ink">🧹 Clear all I drew <small>undo brings it back</small></button>
                <button type="button" class="menu__item" id="more-space" data-answer>⬇ More space below</button>
                <button type="button" class="menu__item" id="zoom-in">＋ Zoom in <small>or spread two fingers</small></button>
                <button type="button" class="menu__item" id="zoom-out">－ Zoom out</button>
                <button type="button" class="menu__item" id="zoom-fit">Whole width</button>
                <hr>
                <label class="menu__item" data-needs="text"><input type="checkbox" id="text-centred"> Centre typed lines</label>
                <label class="menu__item"><input type="checkbox" id="fingers-draw" checked> Fingers draw <small>off: only a pencil or pen draws</small></label>
                <label class="menu__item" data-needs="tidy"><input type="checkbox" id="suggest-on" checked> Offer tidy shapes and symbols <small>“Make a circle?”; nothing changes until you tap it</small></label>
                <label class="menu__item" data-needs="tidy"><input type="checkbox" id="suggest-auto"> Tidy simple shapes by itself <small>undo brings your drawing back</small></label>
                <label class="menu__item"><input type="checkbox" id="reduce-motion"> Reduce motion <small>on this device</small></label>
            </div>
        </details>
        <div class="board-scroll" id="board-scroll" role="group" aria-label="Move along the page" hidden>
            <button type="button" class="board-pages__btn" id="scroll-up" aria-label="Scroll up">▲</button>
            <button type="button" class="board-pages__btn" id="scroll-down" aria-label="Scroll down">▼</button>
        </div>
    </div>
    <div class="board-wrap" id="board-wrap">
        <canvas id="board" class="board" data-gl="<?= $inkGl ? 'on' : 'off' ?>" aria-label="Drawing board"></canvas>
        <?= $view->partial('board_tools') ?>
    </div>
</main>

<dialog class="studio-dialog" id="ask-dialog" aria-labelledby="ask-title">
    <h2 id="ask-title"></h2>
    <p id="ask-text"></p>
    <div class="studio-dialog__actions" id="ask-actions"></div>
</dialog>

<script type="module" src="<?= e($asset('js/board/sketch.js')) ?>"></script>
