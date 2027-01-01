/**
 * The desk around a board: tools, colours, sizes, undo, moving along the page, typing and the keys for them.
 * Used by the studio and by the drawing page of students; a page may leave out any of the controls.
 */
import { COLORS } from './board-core.js';
import { $, $$, say, setting, setUpMenus } from './studio-ui.js';

const on = (sel, event, act) => $(sel)?.addEventListener(event, act);
const CLEARED = { marks: 'Highlights and pointer marks cleared.', ink: 'Your ink is cleared. The notes stay.', page: 'The page is blank.' };

/** What the buttons show for the board as it is now. */
export function showBoardState(input) {
    const { page } = input.state;
    const seen = input.renderer.tall / page.view.z;
    if ($('#fingers-draw')) $('#fingers-draw').checked = input.fingersDraw;
    $('#undo').disabled = input.history.length === 0;
    $('#redo').disabled = input.redoStack.length === 0;
    $('#board-scroll').hidden = page.h <= seen + 1;
    $('#scroll-up').disabled = page.view.y <= 0;
    $('#scroll-down').disabled = page.view.y >= page.h - seen - 1;
}

/** @param {{input: import('./board-input.js').BoardInput, canvas: HTMLCanvasElement}} board */
export function setUpDesk({ input, canvas }) {
    const pickTool = (tool) => {
        input.tool = tool;
        if (tool !== 'select') input.select(null);
        $$('[data-tool]').forEach((b) => {
            b.classList.toggle('is-active', b.dataset.tool === tool);
            b.setAttribute('aria-pressed', String(b.dataset.tool === tool));
        });
        $('#draw-menu')?.classList.toggle('is-active', ['line', 'arrow', 'rect', 'ellipse'].includes(tool));
        canvas.classList.toggle('is-choosing', tool === 'select');
        say(($(`[data-tool="${tool}"]`)?.title || '').replace(/ \([A-Z]\)$/, ''));
    };
    const pickColor = (name) => {
        input.color = COLORS[name];
        if (input.selection) input.restyleSelection({ color: COLORS[name] });
        else if (['eraser', 'laser', 'point'].includes(input.tool)) pickTool('pen');
        $$('[data-color]').forEach((b) => b.classList.toggle('is-active', b.dataset.color === name));
    };
    const pickSize = (size) => {
        input.penWidth = size;
        if (input.selection) input.restyleSelection({ width: size });
        $$('[data-size]').forEach((b) => b.classList.toggle('is-active', Number(b.dataset.size) === size));
    };
    const stepSize = (by) => {
        const sizes = $$('[data-size]').map((b) => Number(b.dataset.size));
        pickSize(sizes[Math.max(0, Math.min(sizes.length - 1, sizes.indexOf(input.penWidth) + by))]);
    };
    const clearBoard = (what) => {
        say(input.clear(what) ? `${CLEARED[what]} Undo brings it back.` : 'There is nothing to clear here.');
    };

    $$('[data-tool]').forEach((b) => b.addEventListener('click', () => pickTool(b.dataset.tool)));
    $$('[data-color]').forEach((b) => b.addEventListener('click', () => pickColor(b.dataset.color)));
    $$('[data-size]').forEach((b) => b.addEventListener('click', () => pickSize(Number(b.dataset.size))));
    $$('[data-clear]').forEach((b) => b.addEventListener('click', () => clearBoard(b.dataset.clear)));
    on('#undo', 'click', () => input.undo());
    on('#redo', 'click', () => input.redo());
    on('#scroll-up', 'click', () => input.scrollBy(-0.6));
    on('#scroll-down', 'click', () => input.scrollBy(0.6));
    on('#more-space', 'click', () => input.addSpace());
    on('#zoom-in', 'click', () => input.zoomBy(1.4));
    on('#zoom-out', 'click', () => input.zoomBy(1 / 1.4));
    on('#zoom-fit', 'click', () => input.zoomBy(0));
    on('#fingers-draw', 'change', (e) => { input.fingersDraw = e.target.checked; });
    on('#text-centred', 'change', (e) => { input.textCentred = e.target.checked; });
    on('#select-copy', 'click', () => input.duplicateSelection());
    on('#select-delete', 'click', () => input.deleteSelection());
    setUpMenus();
    setting('still', $('#reduce-motion'), (still) => {
        if (still) document.documentElement.dataset.motion = 'reduce';
        else delete document.documentElement.dataset.motion;
    });

    // Type tool: tap the board, type a line (text or an equation), press "Add to the board".
    const entry = $('#text-entry');
    const entryInput = $('#text-input');
    let entryPoint = null;
    input.onTextRequest = (p) => {
        entryPoint = p;
        entry.hidden = false;
        entryInput.value = '';
        entryInput.focus();
    };
    const closeEntry = () => {
        entry.hidden = true;
        entryPoint = null;
    };
    entry.addEventListener('submit', (e) => {
        e.preventDefault();
        if (entryPoint) input.addText(entryInput.value, entryPoint);
        closeEntry();
    });
    on('#text-cancel', 'click', closeEntry);
    entryInput.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeEntry();
        // Enter starts a new line; Ctrl/Cmd + Enter adds the text.
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
            e.preventDefault();
            entry.requestSubmit();
        }
    });
    on('#text-size', 'change', (e) => { input.textSize = Number(e.target.value); });

    /** Only tools this page shows answer to a key. */
    const key = (tool) => () => { if ($(`[data-tool="${tool}"]:not([hidden])`)) pickTool(tool); };
    const keys = {
        p: key('pen'), h: key('highlighter'), e: key('eraser'), t: key('text'), v: key('select'),
        '[': () => stepSize(-1), ']': () => stepSize(1),
        ArrowUp: () => input.scrollBy(-0.3), ArrowDown: () => input.scrollBy(0.3),
        '+': () => input.zoomBy(1.4), '=': () => input.zoomBy(1.4), '-': () => input.zoomBy(1 / 1.4), 0: () => input.zoomBy(0),
        Delete: () => input.deleteSelection(), Backspace: () => input.deleteSelection(), Escape: () => input.select(null),
    };
    ['ink', 'blue', 'green', 'red', 'amber', 'purple'].forEach((name, i) => { keys[i + 1] = () => { if ($(`[data-color="${name}"]:not([hidden])`)) pickColor(name); }; });

    /** Ctrl or Cmd with Z, Y and D. */
    const controlKey = (e) => {
        const k = e.key.toLowerCase();
        if (k === 'z') e.shiftKey ? input.redo() : input.undo();
        else if (k === 'y') input.redo();
        else if (k === 'd' && input.selection) input.duplicateSelection();
        else return;
        e.preventDefault();
    };

    return { pickTool, pickColor, pickSize, clearBoard, closeEntry, keys, controlKey };
}
