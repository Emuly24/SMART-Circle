/**
 * SMART Circle board — core model and renderer (no dependencies).
 *
 * Everything is stored in "page units": a page is 1600 wide and at least 1000 high, so a lesson
 * recorded on an iPad replays identically on a small Android phone. A long page is scrolled, never split.
 *
 * Three layers: the paper (notes as HTML, board-paper.js, read only), the ink (everything the author draws;
 * the eraser works here only) and the pointer (focus ring).
 *
 * A lesson is a time-stamped list of events:
 *   { t, type: 'stroke', id, tool, color, width, points: [[x, y, pressure, t], ...] }
 *   { t, type: 'rub', id, width, points }   eraser: takes away only the ink it touches
 *   { t, type: 'erase', ids: [...] }        whole items erased
 *   { t, type: 'swap', hide: [...], items: [...], settle? }   items moved, restyled, copied or made tidy
 *   { t, type: 'laser', id?, keep?, points } pointer line; keep: stays until cleared (older lessons: fades)
 *   { t, type: 'focus', id?, rect: [x, y, w, h] | null, at: [x, y] }   ring round the line being spoken about
 *   { t, type: 'undo', id | ids } / { t, type: 'redo', id | ids }      hide / show again
 *   { t, type: 'clear', only?: 'marks', notes? }   wipe the page: everything drawn, or only highlights and
 *                                           pointer lines; notes: also take the notes off the board
 *   { t, type: 'page', index }              switch to page N (creates it if new)
 *   { t, type: 'notes', id, html, y, h, title, from? }   notes, a slide or a picture on this page's paper
 *   { t, type: 'paper', show }              hide or show the paper, to write on a blank board
 *   { t, type: 'space', h }                 page height, e.g. more writing space below
 *   { t, type: 'view', x, y, z }            which part of the page is seen (scroll and zoom)
 *   { t, type: 'text', id, x, y, text, size, color, align, weight?, instant? }   typed text or an equation
 *                                           (align 'center' = centred on x; 'left' = starts at x;
 *                                            instant = shown whole at once in replay, e.g. notes put on the board)
 *   { t, type: 'shape', id, color, width, paths: [[[x, y], ...], ...], labels: [{ x, y, text, size }] }
 *                                           a ready-made illustration (circuit symbol, apparatus...), drawn at once
 * t = milliseconds since recording started (paused time excluded).
 */

import { bounds, distToSegment } from './board-geom.js';
import { InkGl, isPlain } from './ink-gl.js';

export const PAGE_W = 1600;
export const PAGE_H = 1000;

export const TOOLS = {
    pen: { width: 7, alpha: 1, composite: 'source-over' },
    highlighter: { width: 28, alpha: 0.32, composite: 'multiply' },
    laser: { width: 7, alpha: 1, composite: 'source-over' },
};

export const COLORS = {
    ink: '#14213D',
    blue: '#1D4E89',
    green: '#157A52',
    red: '#C62828',
    amber: '#F2A900',
    purple: '#7B3FA0',
};

const LASER_FADE_MS = 1400;
const WIPE_MS = 240;
const SETTLE_MS = 120;
const GL_FROM = 60;        // fewer strokes than this are as quick on the plain canvas
const TURN_MS = 260;
const RING_MS = 420;
const VIEW_MS = 160;
const RUB_WIDTH = 44;
export const RUB = { width: RUB_WIDTH };

const reduceMotion = () => typeof matchMedia === 'function' && (matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.dataset.motion === 'reduce');
const clock = () => (typeof performance === 'undefined' ? 0 : performance.now());
const easeOut = (x) => 1 - (1 - x) ** 3;

/** Highlights and pointer lines: what "Clear annotations" takes away. */
export const isMark = (item) => item.type === 'laser' || item.tool === 'highlighter';

const newPage = () => ({ h: PAGE_H, view: { x: 0, y: 0, z: 1 }, from: null, notes: [], paper: true, focus: null });

/**
 * Board state rebuilt from events: pages of strokes, with undo/erase applied.
 */
export class BoardState {
    constructor() {
        this.motion = false;    // true while writing or playing (not while jumping): movements are animated
        this.reset();
    }

    reset() {
        this.pages = [[]];      // each page: array of stroke events
        this.meta = [newPage()];
        this.pageIndex = 0;
        this.removed = new Set(); // ids hidden by erase/undo
        this.lasers = [];        // recent fading laser events (older lessons)
        this.wipes = [];         // ink dissolving after "erase page"
        this.turn = null;        // the page slide in progress
        this.version = 0;        // changes when finished ink must be drawn again
    }

    get strokes() {
        return this.pages[this.pageIndex];
    }

    get page() {
        return this.meta[this.pageIndex];
    }

    /** Notes on this page that are showing. */
    get notes() {
        return this.page.paper ? this.page.notes.filter((n) => !this.removed.has(n.id)) : [];
    }

    /** Nothing drawn and no notes on this page. */
    get isBlank() {
        return this.notes.length === 0 && !this.strokes.some((s) => s.type !== 'rub' && !this.removed.has(s.id));
    }

    hide(ids) {
        ids.forEach((id) => this.removed.add(id));
        this.version++;
    }

    /** What an event of type 'clear' takes away. */
    clearable(event) {
        const ids = this.strokes.filter((s) => !this.removed.has(s.id) && (event.only !== 'marks' || isMark(s))).map((s) => s.id);
        return event.notes ? ids.concat(this.page.notes.filter((n) => !this.removed.has(n.id)).map((n) => n.id)) : ids;
    }

    /** Apply one event. Strokes may be partial (only points up to time t). */
    apply(event) {
        switch (event.type) {
            case 'stroke':
            case 'rub':
            case 'text':
            case 'shape':
                this.strokes.push(event);
                break;
            case 'erase':
                this.hide(event.ids);
                break;
            case 'swap':
                if (event.settle && this.motion && !reduceMotion()) {
                    const gone = new Set(event.hide);
                    this.wipes.push({ at: clock(), page: this.pageIndex, settle: true, items: this.strokes.filter((s) => gone.has(s.id)) });
                }
                this.hide(event.hide);
                this.strokes.push(...event.items);
                break;
            case 'undo':
                this.hide(event.ids || [event.id]);
                break;
            case 'redo':
                (event.ids || [event.id]).forEach((id) => this.removed.delete(id));
                this.version++;
                break;
            case 'clear': {
                const ids = this.clearable(event);
                if (this.motion && !reduceMotion()) {
                    const gone = new Set(ids);
                    this.wipes.push({ at: clock(), page: this.pageIndex, items: this.strokes.filter((s) => gone.has(s.id)) });
                }
                this.hide(ids);
                this.page.focus = null;
                break;
            }
            case 'page':
                while (this.pages.length <= event.index) {
                    this.pages.push([]);
                    this.meta.push(newPage());
                }
                if (this.motion && event.index !== this.pageIndex && !reduceMotion()) this.turn = { at: clock(), dir: event.index > this.pageIndex ? 1 : -1, before: null };
                this.pageIndex = event.index;
                break;
            case 'laser':
                (event.keep ? this.strokes : this.lasers).push(event);
                break;
            case 'focus':
                this.page.focus = event.rect || event.at ? { rect: event.rect, at: event.at, from: this.motion ? clock() : -Infinity } : null;
                break;
            case 'notes':
                this.page.notes.push(event);
                this.page.h = Math.max(this.page.h, event.y + event.h);
                break;
            case 'paper':
                this.page.paper = event.show;
                break;
            case 'space':
                this.page.h = Math.max(PAGE_H, event.h);
                break;
            case 'view':
                this.page.from = this.motion && !event.quick && !reduceMotion() ? { ...this.viewNow(), at: clock() } : null;
                this.page.view = { x: event.x, y: event.y, z: event.z };
                break;
        }
    }

    /** The part of the page that is seen, moving gently from the last recorded place to the next. */
    viewNow() {
        const { view, from } = this.page;
        const k = from ? Math.min(1, (clock() - from.at) / VIEW_MS) : 1;
        if (k >= 1) return view;
        return { x: from.x + (view.x - from.x) * k, y: from.y + (view.y - from.y) * k, z: from.z + (view.z - from.z) * k };
    }

    /** Something is still moving, so the next frame must be drawn too. */
    get moving() {
        const now = clock();
        const { from, focus } = this.page;
        return this.turn !== null || this.wipes.length > 0 || this.lasers.length > 0
            || (from !== null && now - from.at < VIEW_MS + 40) || (focus !== null && now - focus.from < RING_MS + 40);
    }
}

/** Keeps a view inside its page. */
export function clampView(view, height, tall = PAGE_H) {
    const z = Math.max(1, Math.min(4, view.z));
    return {
        x: Math.round(Math.max(0, Math.min(PAGE_W - PAGE_W / z, view.x))),
        y: Math.round(Math.max(0, Math.min(height - tall / z, view.y))),
        z: Math.round(z * 100) / 100,
    };
}

/**
 * Draws a BoardState onto a canvas, scaled to fit while keeping the page shape. With a paper (board-paper.js)
 * under it the canvas is see-through; without one it paints the page itself.
 */
export class Renderer {
    constructor(canvas, { background = '#FFFFFF', grid = false, paper = null, fill = false } = {}) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.background = background;
        this.grid = grid;
        this.paper = paper;
        this.fill = fill;          // use all the height of an upright phone: the window onto the page becomes taller
        this.tall = PAGE_H;        // height of the window onto the page; more when a whole page is saved as a picture
        this.base = document.createElement('canvas');   // finished ink, drawn once
        this.work = document.createElement('canvas');   // finished ink + the stroke being drawn
        this.baseKey = '';
        this.baseCount = 0;
        this.view = { x: 0, y: 0, z: 1 };
        // The page says whether the graphics chip may draw the ink (features.ink_webgl); "always" is for tests.
        const { gl } = canvas.dataset;
        this.gl = gl === 'on' || gl === 'always' ? InkGl.make({ evenSlow: gl === 'always' }) : null;
        this.resize();
    }

    /** Match the canvas to its CSS size and the screen's pixel density. */
    resize() {
        const rect = this.canvas.getBoundingClientRect();
        this.dpr = Math.min(window.devicePixelRatio || 1, 3);
        this.setSize(rect.width * this.dpr, rect.height * this.dpr);
    }

    setSize(width, height) {
        this.canvas.width = Math.max(1, Math.round(width));
        this.canvas.height = Math.max(1, Math.round(height));
        for (const c of [this.base, this.work]) {
            c.width = this.canvas.width;
            c.height = this.canvas.height;
        }
        this.baseKey = '';
        // Fit the 1600x1000 window inside the canvas, centred.
        const scale = Math.min(this.canvas.width / PAGE_W, this.canvas.height / PAGE_H);
        this.scale = scale;
        this.offsetX = (this.canvas.width - PAGE_W * scale) / 2;
        if (this.fill) this.tall = Math.max(PAGE_H, Math.floor(this.canvas.height / scale));
        this.offsetY = (this.canvas.height - (this.fill ? this.tall : PAGE_H) * scale) / 2;
    }

    /** Screen (client) coordinates -> page units. */
    toPage(clientX, clientY) {
        const rect = this.canvas.getBoundingClientRect();
        const dpr = this.canvas.width / rect.width;
        return [
            ((clientX - rect.left) * dpr - this.offsetX) / (this.scale * this.view.z) + this.view.x,
            ((clientY - rect.top) * dpr - this.offsetY) / (this.scale * this.view.z) + this.view.y,
        ];
    }

    /** Page units -> pixels of the canvas, for one drawing surface. */
    place(ctx, dx = 0) {
        const k = this.scale * this.view.z;
        ctx.setTransform(k, 0, 0, k, this.offsetX - this.view.x * k + dx, this.offsetY - this.view.y * k);
    }

    /**
     * Render the state. `untilT` limits stroke points (for progressive replay);
     * `now` drives the fading of old laser trails.
     */
    render(state, untilT = Infinity, now = untilT) {
        const { ctx, canvas } = this;
        const real = clock();
        this.view = state.viewNow();

        if (state.turn && state.turn.before === null) {
            state.turn.before = document.createElement('canvas');
            state.turn.before.width = canvas.width;
            state.turn.before.height = canvas.height;
            state.turn.before.getContext('2d').drawImage(canvas, 0, 0);
        }
        const gone = state.turn ? (real - state.turn.at) / TURN_MS : 1;
        if (gone >= 1) state.turn = null;
        const slide = state.turn ? (1 - easeOut(gone)) * state.turn.dir * PAGE_W * this.scale : 0;

        const ink = this.inkLayer(state, untilT);
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        if (this.paper) {
            // The paper moves a little less than the ink: the two layers feel separate.
            this.paper.show(state, { k: (this.scale * this.view.z) / this.dpr, x: this.offsetX / this.dpr, y: this.offsetY / this.dpr, w: (PAGE_W * this.scale) / this.dpr, h: (PAGE_H * this.scale) / this.dpr, slide: (slide * 0.85) / this.dpr, view: this.view });
        } else {
            ctx.fillStyle = '#E9EDF3';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = this.background;
            ctx.fillRect(this.offsetX, this.offsetY, PAGE_W * this.scale, this.tall * this.scale);
        }

        ctx.save();
        ctx.beginPath();
        ctx.rect(this.offsetX, this.offsetY, PAGE_W * this.scale, this.tall * this.scale);
        ctx.clip();
        if (this.grid) {
            this.place(ctx, slide);
            this.drawGrid(state.page.h);
            ctx.setTransform(1, 0, 0, 1, 0, 0);
        }
        if (state.turn) ctx.drawImage(state.turn.before, slide - state.turn.dir * PAGE_W * this.scale, 0);
        ctx.drawImage(ink, slide, 0);

        // "Erase page": the ink dissolves inwards before the page is clean.
        state.wipes = state.wipes.filter((w) => real - w.at < (w.settle ? SETTLE_MS : WIPE_MS) && w.page === state.pageIndex);
        for (const wipe of state.wipes) {
            const k = (real - wipe.at) / (wipe.settle ? SETTLE_MS : WIPE_MS);
            const inset = wipe.settle ? 0 : easeOut(k) * 0.42;
            ctx.save();
            ctx.globalAlpha = 1 - k;
            ctx.beginPath();
            ctx.rect(this.offsetX + PAGE_W * this.scale * inset, this.offsetY + this.tall * this.scale * inset, PAGE_W * this.scale * (1 - 2 * inset), this.tall * this.scale * (1 - 2 * inset));
            ctx.clip();
            const layer = this.work;
            const lc = layer.getContext('2d');
            lc.setTransform(1, 0, 0, 1, 0, 0);
            lc.clearRect(0, 0, layer.width, layer.height);
            this.place(lc);
            wipe.items.forEach((item) => drawItem(lc, item, Infinity));
            ctx.drawImage(layer, 0, 0);
            ctx.restore();
        }

        this.place(ctx, slide);
        if (state.page.focus) drawFocus(ctx, state.page.focus, real);
        state.lasers = state.lasers.filter((l) => now - lastT(l) < LASER_FADE_MS);
        for (const laser of state.lasers) {
            drawLaser(ctx, laser, Math.max(0, 1 - (now - lastT(laser)) / LASER_FADE_MS), untilT);
        }
        ctx.restore();
    }

    /** Draws something of the author's own on top (a selection): never part of the lesson. */
    over(draw) {
        this.ctx.save();
        this.ctx.beginPath();
        this.ctx.setTransform(1, 0, 0, 1, 0, 0);
        this.ctx.rect(this.offsetX, this.offsetY, PAGE_W * this.scale, this.tall * this.scale);
        this.ctx.clip();
        this.place(this.ctx);
        draw(this.ctx);
        this.ctx.restore();
    }

    /** All ink of the page on a see-through surface. Finished strokes are kept, so long lessons stay quick. */
    inkLayer(state, untilT) {
        const items = state.strokes;
        const key = `${state.pageIndex}|${state.version}|${this.view.x}|${this.view.y}|${this.view.z}|${items[0]?.id ?? ''}`;
        const bc = this.base.getContext('2d');
        if (key !== this.baseKey || this.baseCount > items.length || (untilT !== Infinity && this.baseUntil > untilT)) {
            bc.setTransform(1, 0, 0, 1, 0, 0);
            bc.clearRect(0, 0, this.base.width, this.base.height);
            this.baseKey = key;
            this.baseCount = 0;
        }
        this.baseUntil = untilT;
        this.place(bc);
        while (this.baseCount < items.length && isFinished(items[this.baseCount], untilT)) {
            if (this.gl && this.withGl(bc, state, items, untilT)) continue;
            const item = items[this.baseCount++];
            if (!state.removed.has(item.id)) drawItem(bc, item, Infinity);
        }
        if (this.baseCount === items.length) return this.base;

        const wc = this.work.getContext('2d');
        wc.setTransform(1, 0, 0, 1, 0, 0);
        wc.clearRect(0, 0, this.work.width, this.work.height);
        wc.drawImage(this.base, 0, 0);
        this.place(wc);
        for (let i = this.baseCount; i < items.length; i++) {
            if (!state.removed.has(items[i].id)) drawItem(wc, items[i], untilT);
        }

        return this.work;
    }

    /** A long run of plain ink goes to the graphics chip in one piece. */
    withGl(bc, state, items, untilT) {
        const from = this.baseCount;
        let to = from;
        while (to < items.length && isFinished(items[to], untilT) && (state.removed.has(items[to].id) || isPlain(items[to]))) to++;
        if (to - from < GL_FROM) return false;
        const k = this.scale * this.view.z;
        const { width, height } = this.base;
        const done = this.gl.draw(items.slice(from, to).filter((i) => !state.removed.has(i.id)), `${state.pageIndex}|${state.version}|${from}|${to}|${items[from].id}`,
            { width, height, k, x: this.offsetX - this.view.x * k, y: this.offsetY - this.view.y * k });
        if (!done) {
            this.gl = null;         // from now on the plain canvas
            return false;
        }
        bc.setTransform(1, 0, 0, 1, 0, 0);
        bc.drawImage(this.gl.canvas, 0, 0);
        this.place(bc);
        this.baseCount = to;

        return true;
    }

    drawGrid(height) {
        const { ctx } = this;
        ctx.save();
        ctx.strokeStyle = '#E3E8EF';
        ctx.lineWidth = 1;
        for (let x = 50; x < PAGE_W; x += 50) line(ctx, x, 0, x, height);
        for (let y = 50; y < height; y += 50) line(ctx, 0, y, PAGE_W, y);
        ctx.restore();
    }
}

/** Drawn completely by time `untilT` (strokes still under the pen carry `live`). */
function isFinished(item, untilT) {
    if (item.live) return false;
    if (untilT === Infinity) return true;
    if (item.type === 'text' && !item.instant) return untilT >= item.t + item.text.length * TYPE_MS_PER_CHAR;
    if (item.points) return lastT(item) <= untilT;

    return item.t <= untilT;
}

/** One item of the ink layer. */
export function drawItem(ctx, item, untilT = Infinity) {
    if (item.rubs) {
        // Ink that was rubbed and then moved: rub it on a sheet of its own, so nothing under it is touched.
        const sheet = document.createElement('canvas');
        sheet.width = ctx.canvas.width;
        sheet.height = ctx.canvas.height;
        const sc = sheet.getContext('2d');
        sc.setTransform(ctx.getTransform());
        drawItem(sc, { ...item, rubs: undefined }, untilT);
        item.rubs.forEach((rub) => drawRub(sc, rub, Infinity));
        ctx.save();
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.drawImage(sheet, 0, 0);
        ctx.restore();
        return;
    }
    if (item.type === 'text') drawText(ctx, item, untilT);
    else if (item.type === 'shape') drawShape(ctx, item, untilT);
    else if (item.type === 'laser') drawLaser(ctx, item, 1, untilT);
    else if (item.type === 'rub') drawRub(ctx, item, untilT);
    else drawStroke(ctx, item, untilT);
}

/** The eraser: makes the ink it touches see-through again. The paper below is another layer. */
function drawRub(ctx, rub, untilT) {
    const pts = visiblePoints(rub, untilT);
    if (pts.length === 0) return;
    ctx.save();
    ctx.globalCompositeOperation = 'destination-out';
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.lineWidth = rub.width;
    ctx.beginPath();
    tracePath(ctx, pts.length === 1 ? [pts[0], [pts[0][0] + 0.1, pts[0][1]]] : pts);
    ctx.stroke();
    ctx.restore();
}

/** A ring round the line or block being spoken about (it pulses once), and a dot where it was touched. */
function drawFocus(ctx, focus, real) {
    const k = Math.min(1, (real - focus.from) / RING_MS);
    ctx.save();
    if (focus.rect) {
        const [x, y, w, h] = focus.rect;
        const grow = 10 + (reduceMotion() ? 0 : (1 - easeOut(k)) * 26);
        roundRect(ctx, x - grow, y - grow, w + grow * 2, h + grow * 2, 18);
        ctx.fillStyle = 'rgba(242, 169, 0, 0.13)';
        ctx.fill();
        ctx.strokeStyle = COLORS.amber;
        ctx.lineWidth = 5;
        ctx.globalAlpha = 0.35 + 0.65 * k;
        ctx.stroke();
    }
    if (focus.at) {
        ctx.globalAlpha = 1;
        ctx.fillStyle = '#E53935';
        ctx.shadowColor = 'rgba(198, 40, 40, 0.8)';
        ctx.shadowBlur = 14;
        ctx.beginPath();
        ctx.arc(focus.at[0], focus.at[1], 9, 0, Math.PI * 2);
        ctx.fill();
    }
    ctx.restore();
}

function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

function line(ctx, x1, y1, x2, y2) {
    ctx.beginPath();
    ctx.moveTo(x1, y1);
    ctx.lineTo(x2, y2);
    ctx.stroke();
}

function lastT(event) {
    const pts = event.points;
    return pts.length ? pts[pts.length - 1][3] : event.t;
}

/** Visible points of a stroke at time `untilT`. */
function visiblePoints(stroke, untilT) {
    if (untilT === Infinity) return stroke.ahead?.length ? stroke.points.concat(stroke.ahead) : stroke.points;
    let n = 0;
    while (n < stroke.points.length && stroke.points[n][3] <= untilT) n++;
    const shown = stroke.points.slice(0, n);
    const next = stroke.points[n];
    if (n > 0 && next) {
        // Between two stored points the pen glides.
        const last = stroke.points[n - 1];
        const k = (untilT - last[3]) / Math.max(1, next[3] - last[3]);
        shown.push([last[0] + (next[0] - last[0]) * k, last[1] + (next[1] - last[1]) * k, last[2] + (next[2] - last[2]) * k, untilT]);
    }
    return shown;
}

/**
 * Smooth, pressure-sensitive stroke: quadratic curves through midpoints,
 * drawn segment by segment so the width can follow pressure.
 */
export function drawStroke(ctx, stroke, untilT = Infinity) {
    const pts = visiblePoints(stroke, untilT);
    if (pts.length === 0) return;
    const tool = TOOLS[stroke.tool] || TOOLS.pen;

    ctx.save();
    ctx.globalAlpha = tool.alpha;
    ctx.globalCompositeOperation = tool.composite;
    ctx.strokeStyle = stroke.color;
    ctx.fillStyle = stroke.color;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    const widthAt = (p) => stroke.width * (stroke.tool === 'highlighter' ? 1 : 0.35 + 0.9 * p);

    if (pts.length === 1) {
        ctx.beginPath();
        ctx.arc(pts[0][0], pts[0][1], widthAt(pts[0][2]) / 2, 0, Math.PI * 2);
        ctx.fill();
    } else if (stroke.tool === 'highlighter') {
        // Highlighter: one path, constant width, so overlaps don't darken within a stroke.
        ctx.lineWidth = stroke.width;
        ctx.lineCap = 'butt';
        ctx.beginPath();
        tracePath(ctx, pts);
        ctx.stroke();
    } else {
        for (let i = 1; i < pts.length; i++) {
            const p0 = pts[i - 1];
            const p1 = pts[i];
            const m0 = i === 1 ? p0 : mid(pts[i - 2], p0);
            const m1 = mid(p0, p1);
            ctx.lineWidth = (widthAt(p0[2]) + widthAt(p1[2])) / 2;
            ctx.beginPath();
            ctx.moveTo(m0[0], m0[1]);
            ctx.quadraticCurveTo(p0[0], p0[1], m1[0], m1[1]);
            if (i === pts.length - 1) ctx.lineTo(p1[0], p1[1]);
            ctx.stroke();
        }
    }
    ctx.restore();
}

function tracePath(ctx, pts) {
    ctx.moveTo(pts[0][0], pts[0][1]);
    for (let i = 1; i < pts.length - 1; i++) {
        const m = mid(pts[i], pts[i + 1]);
        ctx.quadraticCurveTo(pts[i][0], pts[i][1], m[0], m[1]);
    }
    const last = pts[pts.length - 1];
    ctx.lineTo(last[0], last[1]);
}

function drawLaser(ctx, laser, opacity, untilT) {
    const pts = visiblePoints(laser, untilT);
    if (pts.length === 0) return;
    ctx.save();
    ctx.globalAlpha = opacity;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.shadowColor = 'rgba(198, 40, 40, 0.8)';
    ctx.shadowBlur = 14;
    ctx.strokeStyle = '#E53935';
    ctx.lineWidth = TOOLS.laser.width;
    ctx.beginPath();
    tracePath(ctx, pts.length === 1 ? [pts[0], pts[0]] : pts);
    ctx.stroke();
    // Bright dot at the tip.
    const tip = pts[pts.length - 1];
    ctx.fillStyle = '#FF5252';
    ctx.beginPath();
    ctx.arc(tip[0], tip[1], 9, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
}

function mid(a, b) {
    return [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2];
}

/*
 * Typed text and equations. A light, safe notation (the same as in notes):
 *   x^2  x^{n+1}  H_2O  CO_{2}   superscript / subscript
 *   ->  =>  <=  >=  !=  +-  sqrt  *   become  →  ⇒  ≤  ≥  ≠  ±  √  ×
 *   \alpha \Delta \deg \pi \therefore ...   symbols;  frac{a}{b}  becomes (a)/(b)
 * During replay the text appears letter by letter from the moment it was typed.
 */
const TYPE_MS_PER_CHAR = 35;
const SYMBOLS = [['<=>', '⇌'], ['->', '→'], ['=>', '⇒'], ['<=', '≤'], ['>=', '≥'], ['!=', '≠'], ['+-', '±'], ['sqrt', '√'], ['*', '×'], ['deg', '°']];

/** \alpha → α, \deg → °, ... The same list as src/Support/Symbols.php (WORDS). */
export const SYMBOL_WORDS = { alpha: 'α', beta: 'β', gamma: 'γ', delta: 'δ', epsilon: 'ε', theta: 'θ', lambda: 'λ', mu: 'μ', pi: 'π', rho: 'ρ', sigma: 'σ', tau: 'τ', phi: 'φ', omega: 'ω', eta: 'η', Delta: 'Δ', Sigma: 'Σ', Omega: 'Ω', Theta: 'Θ', Phi: 'Φ', Pi: 'Π', Lambda: 'Λ', times: '×', div: '÷', pm: '±', neq: '≠', approx: '≈', equiv: '≡', leq: '≤', geq: '≥', infty: '∞', propto: '∝', sqrt: '√', cbrt: '∛', deg: '°', angle: '∠', perp: '⊥', parallel: '∥', therefore: '∴', because: '∵', triangle: '△', sum: 'Σ', cdot: '·', in: '∈', notin: '∉', subset: '⊂', union: '∪', intersect: '∩', empty: '∅', xi: 'ξ', half: '½', third: '⅓', quarter: '¼', prime: '′', to: '→', gets: '←', rightarrow: '→', leftarrow: '←', eqm: '⇌', implies: '⇒', iff: '⇔', up: '↑', down: '↓', plus: '⁺', minus: '⁻', ohm: 'Ω', micro: 'µ', celsius: '°C', tick: '✓', star: '★', para: '¶', section: '§', ldquo: '“', rdquo: '”', dash: '—' };

export function prettify(text) {
    let s = text.indexOf('\\') === -1 ? text : text.replace(/\\([A-Za-z]+)/g, (m, w) => (Object.prototype.hasOwnProperty.call(SYMBOL_WORDS, w) ? SYMBOL_WORDS[w] : m));
    s = s.replace(/frac\{([^{}]{1,40})\}\{([^{}]{1,40})\}/g, '($1)/($2)');
    for (const [from, to] of SYMBOLS) s = s.split(from).join(to);
    return s;
}

/** Splits text into runs: { text, shift: 0 | 1 (superscript) | -1 (subscript) }. */
export function textRuns(text) {
    // Same rules as notes: x^2, x^{n+1}, CO_{2}; an unbraced subscript is digits only (H_2O).
    const runs = [];
    const re = /\^\{([^}]{1,20})\}|\^(-?[0-9A-Za-z+]{1,6})|_\{([^}]{1,20})\}|_([0-9]{1,3})/g;
    let last = 0;
    let m;
    while ((m = re.exec(text)) !== null) {
        if (m.index > last) runs.push({ text: text.slice(last, m.index), shift: 0 });
        const sup = m[1] !== undefined || m[2] !== undefined;
        runs.push({ text: m[1] ?? m[2] ?? m[3] ?? m[4], shift: sup ? 1 : -1 });
        last = re.lastIndex;
    }
    if (last < text.length) runs.push({ text: text.slice(last), shift: 0 });
    return runs;
}

function font(size, weight) {
    return `${weight === 'bold' ? '700 ' : ''}${size}px Inter, system-ui, sans-serif`;
}

function textWidth(ctx, runs, size, weight) {
    let w = 0;
    for (const r of runs) {
        ctx.font = font(r.shift ? Math.round(size * 0.62) : size, weight);
        w += ctx.measureText(r.text).width;
    }
    return w;
}

export function drawText(ctx, item, untilT = Infinity) {
    let text = prettify(item.text);
    if (untilT !== Infinity && item.instant) {
        if (untilT < item.t) return;
    } else if (untilT !== Infinity) {
        const shown = Math.floor((untilT - item.t) / TYPE_MS_PER_CHAR) + 1;
        if (shown <= 0) return;
        text = text.slice(0, shown);
    }
    const runs = textRuns(text);
    ctx.save();
    if (item.rot) {
        ctx.translate(item.x, item.y);
        ctx.rotate(item.rot);
        ctx.translate(-item.x, -item.y);
    }
    ctx.fillStyle = item.color;
    ctx.textBaseline = 'alphabetic';
    // Centre on the whole text, so it does not shift while it types out during replay.
    let x = item.align === 'center' ? item.x - textWidth(ctx, textRuns(prettify(item.text)), item.size, item.weight) / 2 : item.x;
    for (const r of runs) {
        const size = r.shift ? Math.round(item.size * 0.62) : item.size;
        ctx.font = font(size, item.weight);
        const dy = r.shift === 1 ? -item.size * 0.42 : r.shift === -1 ? item.size * 0.22 : 0;
        ctx.fillText(r.text, x, item.y + dy);
        x += ctx.measureText(r.text).width;
    }
    ctx.restore();
}

/** A ready-made illustration: all its lines at once, plus any labels (A, V, N, S...). */
export function drawShape(ctx, shape, untilT = Infinity) {
    if (untilT !== Infinity && untilT < shape.t) return;
    ctx.save();
    ctx.strokeStyle = shape.color;
    ctx.fillStyle = shape.color;
    ctx.lineWidth = shape.width;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    for (const f of shape.fills || []) {
        ctx.globalAlpha = f.alpha;
        ctx.fillStyle = f.color || shape.color;
        ctx.beginPath();
        f.pts.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)));
        ctx.fill();
    }
    ctx.globalAlpha = 1;
    ctx.fillStyle = shape.color;
    for (const path of shape.paths) {
        if (path.length === 0) continue;
        ctx.beginPath();
        ctx.moveTo(path[0][0], path[0][1]);
        for (let i = 1; i < path.length; i++) ctx.lineTo(path[i][0], path[i][1]);
        if (path.length === 1) ctx.lineTo(path[0][0] + 0.1, path[0][1]);
        ctx.stroke();
    }
    for (const label of shape.labels || []) {
        const flow = label.align === 'left';
        ctx.font = font(label.size, flow ? 'normal' : 'bold');
        ctx.textAlign = flow ? 'left' : 'center';
        ctx.textBaseline = flow ? 'alphabetic' : 'middle';
        ctx.fillText(label.text, label.x, label.y);
    }
    ctx.restore();
}

/** Distance from point to a stroke (for the stroke eraser). */
export function hitsStroke(stroke, x, y, radius) {
    if (stroke.type === 'text') {
        const [l, t, r, b] = bounds([stroke]);
        return x >= l - radius && x <= r + radius && y >= t - radius && y <= b + radius;
    }
    if (stroke.type === 'shape') {
        const rr = radius + stroke.width / 2;
        return stroke.paths.some((path) => path.some((a, i) => {
            const b = path[i + 1] || a;
            return distToSegment(x, y, a[0], a[1], b[0], b[1]) <= rr;
        }));
    }
    const r = radius + stroke.width / 2;
    const pts = stroke.points;
    for (let i = 0; i < pts.length; i++) {
        const a = pts[i];
        const b = pts[i + 1] || a;
        if (distToSegment(x, y, a[0], a[1], b[0], b[1]) <= r) return true;
    }
    return false;
}
