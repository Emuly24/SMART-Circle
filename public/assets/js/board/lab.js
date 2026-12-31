/**
 * The board studio: write on the board, record it with your voice, keep the part on this device, replay it.
 * One recording is one part. Pausing never ends it; only "Stop & save" makes a part, and "Discard" makes none.
 */

import { BoardState, COLORS, Renderer } from './board-core.js';
import { BoardInput } from './board-input.js';
import { bounds } from './board-geom.js';
import { Paper } from './board-paper.js';
import { boardSvg } from './board-svg.js';
import { chaptersOf } from './chapters.js';
import { deleteLocal, encodeLesson, saveLocal } from './lesson-file.js';
import { formatTime } from './player.js';
import { LessonClock, VoiceRecorder } from './recorder.js';
import { setUpAdding } from './studio-add.js';
import { openLesson, refreshLibrary, replay } from './studio-replay.js';
import { setUpSuggestions } from './suggest.js';
import { $, $$, ask, closeDialog, el, formatBytes, openDialog, say, setting, setUpMenus } from './studio-ui.js';

/* ---------------- The board ---------------- */

const clock = new LessonClock();
const voice = new VoiceRecorder();
const canvas = $('#board');
const paper = new Paper(canvas);
const renderer = new Renderer(canvas, { paper });

let events = [];
let mode = 'idle';          // idle | starting | recording | paused | saving
let lessonId = null;
let autosaveTimer = null;
let levels = [];            // loudness of the voice, one digit for every quarter of a second
let held = false;           // paused by the studio itself while something is being added

const input = new BoardInput(canvas, renderer, () => clock.now(), (event) => {
    if (mode !== 'idle') events.push(event);
});

input.onChange = () => {
    const { page, pageIndex, pages } = input.state;
    $('#fingers-draw').checked = input.fingersDraw;
    $('#page-label').textContent = `Page ${pageIndex + 1}${pages.length > 1 ? ` of ${pages.length}` : ''}`;
    $('#page-prev').disabled = pageIndex === 0;
    $('#hide-notes').checked = !page.paper;
    $('#undo').disabled = input.history.length === 0;
    $('#redo').disabled = input.redoStack.length === 0;
    const seen = 1000 / page.view.z;
    $('#board-scroll').hidden = page.h <= seen + 1;
    $('#scroll-up').disabled = page.view.y <= 0;
    $('#scroll-down').disabled = page.view.y >= page.h - seen - 1;
};
input.onHint = say;
const suggestions = setUpSuggestions({ input, renderer, canvas });
input.onSelect = (selection) => {
    $('#select-bar').hidden = !selection || selection.m !== null;
    suggestions.onSelect(selection);
    adding.onSelect();
};
input.redraw();

const refit = () => {
    renderer.resize();
    input.redraw();
};
if (typeof ResizeObserver === 'function') new ResizeObserver(refit).observe(canvas);
else window.addEventListener('resize', refit);
document.fonts?.ready.then(() => {
    renderer.baseKey = '';      // text drawn before the font arrived
    input.redraw();
});

const pickTool = (tool) => {
    input.tool = tool;
    if (tool !== 'select') input.select(null);
    $$('[data-tool]').forEach((b) => {
        b.classList.toggle('is-active', b.dataset.tool === tool);
        b.setAttribute('aria-pressed', String(b.dataset.tool === tool));
    });
    $('#draw-menu').classList.toggle('is-active', ['line', 'arrow', 'rect', 'ellipse'].includes(tool));
    canvas.classList.toggle('is-choosing', tool === 'select');
    say(document.querySelector(`[data-tool="${tool}"]`).title.replace(/ \([A-Z]\)$/, ''));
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
const clearBoard = (what) => {
    const done = input.clear(what);
    say(done ? `${{ marks: 'Highlights and pointer marks cleared.', ink: 'Your ink is cleared. The notes stay.', page: 'The page is blank.' }[what]} Undo brings it back.` : 'There is nothing to clear here.');
};
const nextPage = () => input.goToPage(input.state.pageIndex + 1);

$$('[data-tool]').forEach((b) => b.addEventListener('click', () => pickTool(b.dataset.tool)));
$$('[data-color]').forEach((b) => b.addEventListener('click', () => pickColor(b.dataset.color)));
$$('[data-size]').forEach((b) => b.addEventListener('click', () => pickSize(Number(b.dataset.size))));
$$('[data-clear]').forEach((b) => b.addEventListener('click', () => clearBoard(b.dataset.clear)));
$('#undo').addEventListener('click', () => input.undo());
$('#redo').addEventListener('click', () => input.redo());
$('#page-prev').addEventListener('click', () => input.goToPage(input.state.pageIndex - 1));
$('#page-next').addEventListener('click', nextPage);
$('#scroll-up').addEventListener('click', () => input.scrollBy(-0.6));
$('#scroll-down').addEventListener('click', () => input.scrollBy(0.6));
$('#more-space').addEventListener('click', () => input.addSpace());
$('#zoom-in').addEventListener('click', () => input.zoomBy(1.4));
$('#zoom-out').addEventListener('click', () => input.zoomBy(1 / 1.4));
$('#zoom-fit').addEventListener('click', () => input.zoomBy(0));
$('#hide-notes').addEventListener('change', (e) => input.showNotes(!e.target.checked));
$('#fingers-draw').addEventListener('change', (e) => { input.fingersDraw = e.target.checked; });
$('#text-centred').addEventListener('change', (e) => { input.textCentred = e.target.checked; });
$('#select-copy').addEventListener('click', () => input.duplicateSelection());
$('#select-delete').addEventListener('click', () => input.deleteSelection());
setUpMenus();
setting('noise', $('#noise-reduction'), (on) => { voice.noiseReduction = on; });
setting('still', $('#reduce-motion'), (on) => {
    if (on) document.documentElement.dataset.motion = 'reduce';
    else delete document.documentElement.dataset.motion;
});

// Type tool: tap the board, type a line (text or an equation), press Enter.
const entry = $('#text-entry');
const entryInput = $('#text-input');
let entryPoint = null;
input.onTextRequest = (p) => {
    entryPoint = p;
    entry.hidden = false;
    entryInput.value = '';
    entryInput.focus();
};
const closeEntry = () => { entry.hidden = true; entryPoint = null; };
entry.addEventListener('submit', (e) => {
    e.preventDefault();
    if (entryPoint) input.addText(entryInput.value, entryPoint);
    closeEntry();
});
$('#text-cancel').addEventListener('click', closeEntry);
entryInput.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeEntry();
    // Enter starts a new line; Ctrl/Cmd + Enter adds the text.
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); entry.requestSubmit(); }
});
$('#text-size').addEventListener('change', (e) => { input.textSize = Number(e.target.value); });

// Full screen: the board fills the screen (the top bar hides; the tools stay).
async function toggleFullScreen() {
    const on = !document.body.classList.contains('board-focus');
    document.body.classList.toggle('board-focus', on);
    const root = document.documentElement;
    try {
        if (on && root.requestFullscreen) await root.requestFullscreen();
        else if (on && root.webkitRequestFullscreen) root.webkitRequestFullscreen();
        else if (!on && document.fullscreenElement) await document.exitFullscreen();
    } catch {
        // Some tablets do not allow full screen for pages; hiding the top bar still gives more room.
    }
}
$('#fullscreen').addEventListener('click', toggleFullScreen);
document.addEventListener('fullscreenchange', () => {
    if (!document.fullscreenElement) document.body.classList.remove('board-focus');
});

// Save the drawing on this page as a picture (to add to notes or share).
const download = (blob, name) => {
    const a = el('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 2000);
    say('Your drawing is saved. Add it to notes with “Add a picture”.');
};
const drawn = () => input.state.strokes.filter((s) => !input.state.removed.has(s.id));
$('#snapshot').addEventListener('click', () => {
    if (drawn().length === 0) {
        say('There is no drawing on this page yet.');
        return;
    }
    const height = Math.min(input.state.page.h, Math.max(1000, Math.ceil((bounds(drawn())?.[3] || 0) + 40)));
    const pic = el('canvas');
    const print = new Renderer(pic);
    print.dpr = 1;
    print.setSize(1600, height);
    Object.assign(print, { scale: 1, offsetX: 0, offsetY: 0 });
    const state = new BoardState();
    drawn().forEach((s) => state.apply(s));
    print.tall = height;
    print.render(state);
    pic.toBlob((blob) => { if (blob) download(blob, `board-page-${input.state.pageIndex + 1}.png`); }, 'image/png');
});
$('#snapshot-svg').addEventListener('click', () => {
    if (drawn().length === 0) say('There is no drawing on this page yet.');
    else download(new Blob([boardSvg(drawn())], { type: 'image/svg+xml' }), `board-page-${input.state.pageIndex + 1}.svg`);
});

/* ---------------- Recording ---------------- */

const adding = setUpAdding({
    input,
    paper,
    isHeld: () => held,
    choose: () => pickTool('select'),
    hold() {
        if (mode !== 'recording') return;
        held = true;
        pauseRecording();
    },
    goOn() {
        if (!held) return;
        held = false;
        if (mode === 'paused') resumeRecording();
    },
});

$('#rec').addEventListener('click', recordKey);
$('#stop').addEventListener('click', stopRecording);
$('#discard').addEventListener('click', discardRecording);

function recordKey() {
    if (mode === 'idle') startRecording();
    else if (mode === 'recording') pauseRecording();
    else if (mode === 'paused') {
        held = false;
        adding.close();
        resumeRecording();
    }
}

function setMode(next) {
    mode = next;
    const rec = $('#rec');
    rec.classList.toggle('is-recording', next === 'recording');
    rec.classList.toggle('is-paused', next === 'paused');
    rec.disabled = next === 'starting' || next === 'saving';
    $('#rec-label').textContent = { idle: 'Record', starting: 'Starting…', recording: 'Pause', paused: 'Go on', saving: 'Saving…' }[next];
    rec.setAttribute('aria-label', { idle: 'Start recording', recording: 'Pause the recording', paused: 'Go on with the same part' }[next] || $('#rec-label').textContent);
    $('#stop').disabled = $('#discard').disabled = !['recording', 'paused'].includes(next);
    $('#noise-reduction').disabled = next !== 'idle';
}

async function startRecording() {
    let start = [];
    if (!input.state.isBlank || input.state.pages.length > 1) {
        const keep = await ask('Start with this board?', 'The new part can begin with what is on the board now, or with a blank board.', [
            { label: 'Start with this board', value: true }, { label: 'Blank board', value: false, look: 'btn--ghost' },
        ]);
        if (keep === null) return;
        if (keep) start = input.asEvents();
        else input.load();
    }
    setMode('starting');
    voice.reset();
    clock.reset();
    let withVoice = false;
    if (voice.supported) {
        try {
            say('Allow the microphone to record your voice…');
            await voice.open();
            await voice.start(0);
            withVoice = true;
        } catch (err) {
            console.warn(err);
            voice.reset();
        }
    }
    if (!withVoice && !await ask('Record without your voice?', voice.supported ? 'The microphone is not available. Check that this site may use it, or record the board only.' : 'This browser cannot record sound. You can record the board only.', [
        { label: 'Record the board only', value: true }, { label: 'Cancel', value: false, look: 'btn--ghost' },
    ])) {
        setMode('idle');
        say('Recording cancelled');
        return;
    }
    lessonId = `lesson-${Date.now()}`;
    events = start.slice();
    levels = [];
    clock.start();
    setMode('recording');
    say(withVoice ? 'Recording your voice and the board' : 'Recording the board only');
    autosaveTimer = setInterval(autosave, 15000);
    tick();
}

function pauseRecording() {
    if (mode !== 'recording') return;
    clock.pause();
    voice.pause();
    setMode('paused');
    say(held ? 'Paused while you add to the board' : 'Paused. “Go on” continues the same part.');
    autosave();
}

async function resumeRecording() {
    if (mode !== 'paused') return;
    setMode('starting');
    try {
        if (voice.parts.length) await voice.resume(clock.now());
    } catch (err) {
        console.warn(err);
        setMode('paused');
        say('The microphone could not be opened again. Nothing is lost: try “Go on” once more, or stop and save.');
        return;
    }
    clock.start();
    setMode('recording');
    say('Recording: the same part goes on');
    tick();
}

voice.onInterrupted = () => {
    if (mode !== 'recording') return;
    pauseRecording();
    say('The microphone was taken by something else, so the recording is paused. “Go on” continues the same part.');
};

function makeFile(title) {
    const sound = voice.collect();
    const durationMs = Math.round(clock.now());
    return encodeLesson({
        title, durationMs, events, chapters: chaptersOf(events, durationMs), ...(sound && levels.some((v) => v > 0) ? { levels: Array.from(levels, (v) => v || 0).join('') } : {}), audioMime: sound ? voice.mime : '', ...(sound && sound.parts.length > 1 ? { audioParts: sound.parts } : {}),
    }, sound?.blob || null);
}

const saveDialog = $('#save-dialog');
async function stopRecording() {
    if (!['recording', 'paused'].includes(mode)) return;
    held = false;
    adding.close();
    pauseRecording();
    $('#save-info').textContent = `${formatTime(clock.now())} on ${input.state.pages.length} page${input.state.pages.length === 1 ? '' : 's'}. It is saved on this device first; then you can upload it.`;
    $('#save-name').value ||= input.state.meta.flatMap((m) => m.notes)[0]?.title || `Lesson ${new Date().toLocaleString()}`;
    openDialog(saveDialog);
    $('#save-name').select();
}
$('#save-back').addEventListener('click', () => {
    closeDialog(saveDialog);
    say('Still paused. “Go on” continues the same part.');
});
$('#save-delete').addEventListener('click', () => {
    closeDialog(saveDialog);
    discardRecording();
});
$('#save-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    closeDialog(saveDialog);
    setMode('saving');
    const id = lessonId;
    await voice.finish();
    const title = $('#save-name').value.trim() || 'Lesson';
    const blob = makeFile(title);
    try {
        await saveLocal(id, title, blob);
    } catch (err) {
        console.error(err);
        setMode('paused');
        say('This device has no room left for the part. Delete an old one under Replay, then press Stop & save again.');
        return;
    }
    await endSession();
    say(`Saved on this device (${formatBytes(blob.size)})`);
    switchMode('replay');
    await openLesson(blob, `${id}.scl`);
});

async function discardRecording() {
    if (!['recording', 'paused'].includes(mode)) return;
    held = false;
    adding.close();
    pauseRecording();
    if (!await ask('Delete this recording?', `${formatTime(clock.now())} of voice and writing will be deleted. What is on the board stays there.`, [
        { label: 'Keep it', value: false }, { label: 'Delete it', value: true, look: 'btn--ghost btn--danger-text' },
    ])) return;
    await voice.finish();
    await endSession();
    say('The recording is deleted. Record again when you are ready.');
}

/** Closes the microphone and removes the safety copy: a part never appears twice. */
async function endSession() {
    clearInterval(autosaveTimer);
    voice.reset();
    events = [];
    const id = lessonId;
    lessonId = null;
    clock.reset();
    $('#rec-time').textContent = '0:00';
    $('#rec-size').textContent = '';
    $('#save-name').value = '';
    setMode('idle');
    await saving;
    await deleteLocal(`${id}-autosave`).catch(() => {});
}

let saving = Promise.resolve();
function autosave() {
    if (!lessonId) return;
    const id = `${lessonId}-autosave`;
    const blob = makeFile('Unfinished recording');
    saving = saving.then(() => saveLocal(id, 'Unfinished recording', blob)).catch((err) => console.warn(err));
}

function tick() {
    if (mode !== 'recording') return;
    const ms = clock.now();
    if (voice.stream) {
        const level = voice.level();
        levels[Math.floor(ms / 250)] = level;
        $('#rec').style.setProperty('--level', String(level / 9));
    }
    $('#rec-time').textContent = formatTime(ms);
    $('#rec-size').textContent = voice.bytes ? formatBytes(voice.bytes) : '';
    setTimeout(tick, 250);
}

window.addEventListener('beforeunload', (e) => {
    if (mode !== 'idle') {
        e.preventDefault();
        e.returnValue = '';
    }
});
document.addEventListener('visibilitychange', () => { if (document.hidden) autosave(); });

/* ---------------- Keyboard ---------------- */

let mouse = null;
canvas.addEventListener('pointermove', (e) => { mouse = e.pointerType === 'mouse' ? e : null; });
canvas.addEventListener('pointerleave', () => { mouse = null; });

const KEYS = {
    r: recordKey, s: stopRecording, d: discardRecording, c: () => clearBoard('marks'), C: () => clearBoard('page'),
    p: () => pickTool('pen'), h: () => pickTool('highlighter'), e: () => pickTool('eraser'), l: () => pickTool('laser'), t: () => pickTool('text'), v: () => pickTool('select'),
    n: () => $('#notes-open').click(), f: toggleFullScreen, '?': () => openDialog($('#keys-dialog')),
    '[': () => stepSize(-1), ']': () => stepSize(1),
    ArrowLeft: () => input.goToPage(input.state.pageIndex - 1), ArrowRight: nextPage, PageUp: () => input.goToPage(input.state.pageIndex - 1), PageDown: nextPage,
    ArrowUp: () => input.scrollBy(-0.3), ArrowDown: () => input.scrollBy(0.3),
    '+': () => input.zoomBy(1.4), '=': () => input.zoomBy(1.4), '-': () => input.zoomBy(1 / 1.4), 0: () => input.zoomBy(0),
    Delete: () => input.deleteSelection(), Backspace: () => input.deleteSelection(), Escape: () => input.select(null),
};
['ink', 'blue', 'green', 'red', 'amber', 'purple'].forEach((name, i) => { KEYS[i + 1] = () => pickColor(name); });
function stepSize(by) {
    const sizes = $$('[data-size]').map((b) => Number(b.dataset.size));
    pickSize(sizes[Math.max(0, Math.min(sizes.length - 1, sizes.indexOf(input.penWidth) + by))]);
}

document.addEventListener('keydown', (e) => {
    const typing = e.target.closest('input:not([type=checkbox]):not([type=radio]), textarea, select, dialog, .board-panel, .menu__list');
    if (typing || $('#mode-record').hidden || e.altKey) return;
    if (e.ctrlKey || e.metaKey) {
        const key = e.key.toLowerCase();
        if (key === 'z') e.shiftKey ? input.redo() : input.undo();
        else if (key === 'y') input.redo();
        else if (key === 'd' && input.selection) input.duplicateSelection();
        else return;
        e.preventDefault();
        return;
    }
    if (e.key === ' ') {
        // A button that has the focus keeps its own space bar.
        if (e.target.closest('button, summary, a') && !mouse) return;
        e.preventDefault();
        if (!e.repeat) {
            input.pointing = true;
            input.lastFocus = null;
            if (mouse) input.pointAt(input.point(mouse, null));
        }
        return;
    }
    // Enter: the next point of the slides; a button that has the focus keeps its own Enter.
    if (e.key === 'Enter') {
        if (!e.repeat && !e.target.closest('button, summary, a')) adding.nextPoint();
        return;
    }
    const act = KEYS[e.key] || KEYS[e.key.toLowerCase()];
    if (!act || (e.repeat && !e.key.startsWith('Arrow'))) return;
    e.preventDefault();
    act();
});
document.addEventListener('keyup', (e) => {
    if (e.key === ' ' && input.pointing) {
        e.preventDefault();
        input.pointing = false;
    }
});
$('#keys-open').addEventListener('click', () => openDialog($('#keys-dialog')));
$$('[data-dialog-close]').forEach((b) => b.addEventListener('click', () => closeDialog(b.closest('dialog'))));

/* ---------------- Board and Replay ---------------- */

$$('[data-mode]').forEach((btn) => btn.addEventListener('click', () => switchMode(btn.dataset.mode)));

function switchMode(next) {
    if (next === 'replay' && mode !== 'idle') {
        say('Stop the recording first');
        return;
    }
    $$('[data-mode]').forEach((b) => {
        const on = b.dataset.mode === next;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', String(on));
    });
    $('#mode-record').hidden = next !== 'record';
    $('#mode-replay').hidden = next !== 'replay';
    if (next === 'record') {
        replay.pause();
        refit();
    } else {
        refreshLibrary();
        replay.refit();
    }
}

setMode('idle');
refreshLibrary();
