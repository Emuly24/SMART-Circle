/**
 * The drawing page: a student draws an answer, or the tutor writes on a layer over one. It has the tools of the studio's
 * board, without recording. The page that opened it in a frame (sketchpad.js) says what it is for and gets the picture.
 */
import { PAGE_W, Renderer } from './board-core.js';
import { setUpDesk, showBoardState } from './board-desk.js';
import { BoardInput } from './board-input.js';
import { fitPicture, printPage } from './board-print.js';
import { packEvent, unpackEvent } from './lesson-file.js';
import { setUpPanels, setUpShapes } from './studio-add.js';
import { setUpObjects } from './studio-objects.js';
import { $, $$, ask, closeDialog, say } from './studio-ui.js';
import { setUpSuggestions } from './suggest.js';

const DRAFT = 'sc-sketch-draft';
/** What the server keeps; a larger drawing is sent as a picture only. */
const MOST_STROKES = 450000;

let job = null;             // what this drawing is for
let picture = null;         // the picture under the ink
let clean = '';             // the drawing as it was opened

/* ---------- The sheet under the ink ---------- */

function paintSheet(ctx, height) {
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, PAGE_W, height);
    if (picture) {
        ctx.drawImage(picture, 0, 0, PAGE_W, (picture.naturalHeight * PAGE_W) / picture.naturalWidth);
        return;
    }
    if (job?.paper !== 'grid' && job?.paper !== 'lines') return;
    ctx.beginPath();
    ctx.lineWidth = 1.5;
    ctx.strokeStyle = '#D3DDE9';
    for (let y = 50; y < height; y += job.paper === 'grid' ? 50 : 80) {
        ctx.moveTo(0, y);
        ctx.lineTo(PAGE_W, y);
    }
    for (let x = 50; job.paper === 'grid' && x < PAGE_W; x += 50) {
        ctx.moveTo(x, 0);
        ctx.lineTo(x, height);
    }
    ctx.stroke();
}

const canvas = $('#board');
const sheet = {
    show(state) {
        const { ctx } = renderer;
        ctx.fillStyle = '#E9EDF3';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.save();
        ctx.beginPath();
        ctx.rect(renderer.offsetX, renderer.offsetY, PAGE_W * renderer.scale, renderer.tall * renderer.scale);
        ctx.clip();
        renderer.place(ctx);
        paintSheet(ctx, state.page.h);
        ctx.restore();
    },
    blockAt: () => null,
};
const renderer = new Renderer(canvas, { paper: sheet, fill: true });

/* ---------- The board ---------- */

const input = new BoardInput(canvas, renderer, () => performance.now(), () => keepDraft());
input.textCentred = false;
let word = null;
const panels = setUpPanels({ hold() {}, goOn() {}, isHeld: () => false });
const desk = setUpDesk({ input, canvas });
const suggestions = setUpSuggestions({ input, renderer, canvas });
setUpShapes(panels.open, panels.close, input);
const objects = setUpObjects({ input, open: panels.open, close: panels.close, put: null, choose: () => desk.pickTool('select') });
const offered = input.onStroke;
input.onStroke = (item) => { if (job?.tools.includes('tidy')) offered(item); };

input.onChange = () => showBoardState(input);
input.onHint = say;
input.onSelect = (selection) => {
    $('#select-bar').hidden = !selection || selection.m !== null;
    suggestions.onSelect(selection);
    if (!job?.tools.includes('tidy')) $('#select-tidy').hidden = true;
    objects.onSelect();
};

// Ready words of the tutor: the next tap puts them down.
const typeHere = input.onTextRequest;
input.onTextRequest = (p) => {
    if (!word) {
        typeHere(p);
        return;
    }
    const size = input.textSize;
    input.textSize = 56;
    input.addText(word, p);
    input.textSize = size;
};
$$('[data-word]').forEach((b) => b.addEventListener('click', () => {
    desk.pickTool('text');
    word = b.dataset.word;
    say(`Tap where “${word}” should go.`);
}));
$$('[data-tool]').forEach((b) => b.addEventListener('click', () => { word = null; }));

const refit = () => {
    if (canvas.clientWidth === 0) return;
    renderer.resize();
    // The page is never shorter than what an upright phone shows of it.
    if (job && !picture && input.state.page.h < renderer.tall) input.state.apply({ type: 'space', h: renderer.tall });
    input.redraw();
};
if (typeof ResizeObserver === 'function') new ResizeObserver(refit).observe(canvas);
else window.addEventListener('resize', refit);
document.fonts?.ready.then(() => {
    renderer.baseKey = '';
    input.redraw();
});

/* ---------- Opening ---------- */

const drawn = () => input.state.strokes.filter((s) => !input.state.removed.has(s.id));
/** The drawing as it is kept: what shows, and the ink behind tidy shapes so that "My drawing" can bring it back. */
function asStrokes() {
    const shown = drawn();
    const raw = new Set(shown.flatMap((s) => s.raw || []));
    const kept = input.state.strokes.filter((s) => !input.state.removed.has(s.id) || raw.has(s.id)).map((s) => {
        const copy = { ...s, t: 0, points: s.points?.map(([x, y, p]) => [x, y, p, 0]) };
        if (!copy.points) delete copy.points;
        delete copy.live;
        return packEvent(copy);
    });
    const hidden = input.state.strokes.filter((s) => input.state.removed.has(s.id) && raw.has(s.id)).map((s) => s.id);

    return [...kept, ...(hidden.length ? [{ type: 'erase', t: 0, ids: hidden }] : []), ...(input.state.page.h > 1000 ? [{ type: 'space', t: 0, h: input.state.page.h }] : [])];
}
const content = () => drawn().map((s) => s.id).join();

const loadPicture = (src) => new Promise((resolve, reject) => {
    const img = new Image();
    img.onload = () => resolve(img);
    img.onerror = () => reject(new Error('The picture did not load'));
    img.src = src;
});

async function open(what) {
    job = { tools: [], paper: 'blank', strokes: [], ...what };
    const marking = job.mode === 'marking';
    $('#sketch-title').textContent = job.title || (marking ? 'Write on the drawing' : 'Your drawing');
    $('#sketch-done').textContent = marking ? 'Save' : 'Insert';
    $$('[data-needs]').forEach((n) => { n.hidden = !n.dataset.needs.split(' ').some((t) => job.tools.includes(t)); });
    $$('[data-marking]').forEach((n) => { n.hidden = !marking; });
    $$('[data-answer]').forEach((n) => { n.hidden = marking; });
    $('#sketch').hidden = false;
    picture = null;
    input.history = [];
    input.redoStack = [];
    try {
        if (job.picture) picture = await loadPicture(job.picture);
    } catch {
        send('failed', { error: 'The drawing could not be loaded. Check your internet and try again.' });
        return;
    }
    const draft = readDraft();
    const strokes = draft || job.strokes;
    try {
        input.load(strokes.map(unpackEvent));
    } catch {
        input.load();
    }
    if (picture) input.state.page.h = Math.round((picture.naturalHeight * PAGE_W) / picture.naturalWidth);
    input.state.page.view = { x: 0, y: 0, z: 1 };
    clean = draft ? 'draft' : content();
    word = null;
    refit();
    desk.pickTool('pen');
    desk.pickColor(marking ? 'green' : 'ink');
    desk.pickSize(canvas.clientWidth < 600 ? 12 : 7);
    say(draft ? 'Your unfinished drawing is back.' : 'Draw with a finger, a pen or the mouse.');
}

/* ---------- An unfinished drawing survives a closed tab ---------- */

let draftTimer = null;
function keepDraft() {
    if (!job?.draft) return;
    clearTimeout(draftTimer);
    draftTimer = setTimeout(() => {
        try {
            localStorage.setItem(DRAFT, JSON.stringify({ id: job.draft, strokes: asStrokes() }));
        } catch {
            // No room or private mode: the drawing lives until the page closes.
        }
    }, 1200);
}
function readDraft() {
    try {
        const draft = JSON.parse(localStorage.getItem(DRAFT) || 'null');
        return draft && job.draft && draft.id === job.draft && Array.isArray(draft.strokes) && draft.strokes.length ? draft.strokes : null;
    } catch {
        return null;
    }
}
function dropDraft() {
    clearTimeout(draftTimer);
    try {
        localStorage.removeItem(DRAFT);
    } catch {
        // As above.
    }
}

/* ---------- Closing ---------- */

const send = (sketch, more = {}) => window.parent.postMessage({ sketch, ...more }, location.origin);

function finish() {
    const items = drawn();
    const marking = job.mode === 'marking';
    if (!items.some((s) => s.type !== 'rub')) {
        if (!marking && !picture) {
            say('Draw something first.');
            return;
        }
        if (marking) {
            dropDraft();
            send('done', { empty: true });
            return;
        }
    }
    const { page } = input.state;
    const height = picture ? page.h : Math.min(page.h, Math.max(500, Math.ceil(input.contentBottom() + 60)));
    const under = marking ? null : (ctx) => paintSheet(ctx, height);
    const pic = fitPicture((width) => printPage(items, { height, width, under }), { solid: !marking });
    const strokes = asStrokes();
    dropDraft();
    // Ink on top of a picture cannot be taken off again by the student: what they see is what is sent.
    const keep = (marking || !picture) && JSON.stringify(strokes).length <= MOST_STROKES;
    send('done', { picture: pic.data, width: pic.width, height: pic.height, strokes: keep ? strokes : null });
}

async function cancel() {
    const dialog = $('#ask-dialog');
    if (dialog.open) return;
    if (clean !== content() && !await ask('Leave this drawing?', 'What you drew now will be lost.', [
        { label: 'Keep drawing', value: false }, { label: 'Leave it', value: true, look: 'btn--ghost btn--danger-text' },
    ])) return;
    dropDraft();
    send('close');
}

$('#sketch-done').addEventListener('click', finish);
$('#sketch-cancel').addEventListener('click', cancel);

document.addEventListener('keydown', (e) => {
    if (!job || e.altKey || e.target.closest('input:not([type=checkbox]), textarea, select, dialog, .board-panel, .menu__list')) return;
    if (e.ctrlKey || e.metaKey) {
        desk.controlKey(e);
        return;
    }
    const act = desk.keys[e.key] || desk.keys[e.key.toLowerCase()];
    if (!act || (e.repeat && !e.key.startsWith('Arrow'))) return;
    e.preventDefault();
    act();
});

window.addEventListener('message', (e) => {
    if (e.origin !== location.origin || e.source !== window.parent || window.parent === window) return;
    if (e.data?.sketch === 'open') open(e.data);
    if (e.data?.sketch === 'leave') cancel();
});
if (window.parent !== window) send('ready');
else location.replace('/');           // of no use by itself
