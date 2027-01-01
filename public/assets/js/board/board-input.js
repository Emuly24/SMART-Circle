/**
 * Turns Pencil / finger / mouse input on the canvas into board events.
 *
 * - Apple Pencil (pointerType "pen") uses real pressure; fingers and mice get a width from drawing speed.
 * - Palm rejection: once a Pencil has been used, fingers stop drawing (unless "fingers draw" is switched on),
 *   and touches are ignored while the Pencil is down.
 * - Two fingers always move and zoom the page and never draw; a two-finger tap undoes, a three-finger tap redoes.
 * - Holding a finger still points at the line below it (laser and focus ring), whatever the tool.
 * - The eraser takes away exactly the ink it touches; notes are on another layer and stay whole.
 */

import { BoardState, clampView, COLORS, drawItem, hitsStroke, PAGE_H, PAGE_W, RUB, TOOLS } from './board-core.js';
import { bounds, caught, OneEuro, overlap, round1, simplify, spin, transformed, translate } from './board-geom.js';

let nextId = 1;
export const newId = () => `s${Date.now().toString(36)}${(nextId++).toString(36)}`;

const HISTORY = 400;        // steps that can be undone, over all pages and parts
const HOLD_MS = 450;        // a finger held still this long is a pointer
const TAP_MS = 260;
const PEN_REST_MS = 600;    // a palm often lifts just after the Pencil
const VIEW_EVERY_MS = 90;

export class BoardInput {
    /**
     * @param {HTMLCanvasElement} canvas
     * @param {import('./board-core.js').Renderer} renderer
     * @param {() => number} clock   current lesson time in ms
     * @param {(event: object) => void} emit   receives every finished event
     */
    constructor(canvas, renderer, clock, emit) {
        this.canvas = canvas;
        this.renderer = renderer;
        this.clock = clock;
        this.emit = emit;
        this.state = new BoardState();
        this.state.motion = true;

        this.tool = 'pen';
        this.color = COLORS.ink;
        this.penWidth = TOOLS.pen.width;
        this.fingersDraw = true;     // until a Pencil is seen
        this.pencilSeen = false;
        this.penAt = -Infinity;      // when the Pencil last touched
        this.pointing = false;       // the pointer key is held

        this.active = new Map();     // pointerId -> what it is doing
        this.touches = new Map();    // pointerId -> last place of every finger
        this.gesture = null;         // two or more fingers
        this.history = [];           // { page, undo: [events], redo: [events] }
        this.redoStack = [];
        this.selection = null;       // { ids, items, box, m }

        this.onChange = () => {};
        /** Called with a page point when the Type tool is tapped; the page shows a text box. */
        this.onTextRequest = () => {};
        /** Called with each finished pen stroke (shape suggestions). */
        this.onStroke = () => {};
        /** Called when a pointer comes down on the board. */
        this.onDown = () => {};
        /** Called when a selection starts, moves or ends. */
        this.onSelect = () => {};
        /** Called when a tap needs a tool to be explained (nothing to undo, and so on). */
        this.onHint = () => {};
        this.textCentred = true;
        this.textSize = 0;           // 0 = follow the pen size
        this.stampKey = null;        // the illustration placed by the Shapes tool
        this.stampBox = 220;         // its width in page units
        this.paint = this.paint.bind(this);
        this.bind();
    }

    get now() {
        return Math.round(this.clock());
    }

    bind() {
        const c = this.canvas;
        c.addEventListener('pointerdown', (e) => this.down(e));
        c.addEventListener('pointermove', (e) => this.move(e));
        c.addEventListener('pointerup', (e) => this.up(e));
        c.addEventListener('pointercancel', (e) => this.up(e, true));
        c.addEventListener('wheel', (e) => this.wheel(e), { passive: false });
        // Stop iOS from scrolling, zooming or showing the text-selection loupe.
        c.addEventListener('touchstart', (e) => e.preventDefault(), { passive: false });
        c.addEventListener('contextmenu', (e) => e.preventDefault());
    }

    /* ---------- Pointers ---------- */

    accepts(e) {
        if (e.pointerType === 'pen') {
            if (!this.pencilSeen) {
                this.pencilSeen = true;
                this.fingersDraw = false; // palm rejection kicks in
                this.onChange();
            }
            return true;
        }
        if (e.pointerType === 'touch') return this.fingersDraw;
        return e.button === 0 || e.buttons === 1;
    }

    /** A palm: any touch while the Pencil writes or just after it. */
    isPalm(e) {
        return e.pointerType === 'touch' && this.pencilSeen
            && (performance.now() - this.penAt < PEN_REST_MS || [...this.active.values()].some((a) => a.pen));
    }

    point(e, prev, filter) {
        let [x, y] = this.renderer.toPage(e.clientX, e.clientY);
        const t = this.now;
        if (filter) {
            x = filter.x.next(x, e.timeStamp);
            y = filter.y.next(y, e.timeStamp);
        }
        let pressure;
        if (e.pointerType === 'pen' && e.pressure > 0) {
            // A slanted Pencil draws a little wider, as a real one does.
            const tilt = Math.min(1, Math.hypot(e.tiltX || 0, e.tiltY || 0) / 60);
            pressure = Math.min(1, e.pressure * (1 + tilt * 0.25));
        } else {
            // Simulated pressure from speed (page units per ms).
            const speed = prev ? Math.hypot(x - prev[0], y - prev[1]) / Math.max(1, t - prev[3]) : 0;
            const target = Math.max(0.25, Math.min(0.85, 0.85 - speed * 0.35));
            pressure = prev ? prev[2] * 0.6 + target * 0.4 : 0.6;
        }
        return [round1(clamp(x, 0, PAGE_W)), round1(clamp(y, 0, this.state.page.h)), Math.round(pressure * 100) / 100, t];
    }

    down(e) {
        if (this.isPalm(e)) return;
        e.preventDefault();
        this.onDown();
        if (e.pointerType === 'touch') {
            this.touches.set(e.pointerId, { x: e.clientX, y: e.clientY });
            if (this.touches.size >= 2) {
                this.startGesture();
                return;
            }
        }
        if (e.pointerType === 'pen') this.penAt = performance.now();
        if (e.pointerType !== 'touch' && e.button === 1) return;
        const draws = this.accepts(e);
        if (!draws && e.pointerType !== 'touch') return;
        try {
            // Keep receiving moves even if the Pencil slides off the canvas edge.
            this.canvas.setPointerCapture(e.pointerId);
        } catch {
            // The pointer may already be gone (very quick taps); drawing still works without capture.
        }
        if (!draws) {
            // Only the Pencil draws: one finger scrolls a long page, or points when held still.
            this.active.set(e.pointerId, { type: 'scroll', x: e.clientX, y: e.clientY, view: { ...this.state.page.view } });
            this.waitForHold(e);
            return;
        }
        const p = this.point(e, null);
        if (this.pointing || this.tool === 'point') {
            this.startPointing(e.pointerId, p);
            return;
        }
        if (this.tool !== 'select' && this.selection) this.select(null);

        if (this.tool === 'text') {
            this.onTextRequest(p, e.clientX, e.clientY);
            return;
        }
        if (this.tool === 'stamp') {
            this.addShape(p);
            return;
        }
        if (this.tool === 'select') {
            this.active.set(e.pointerId, this.startSelecting(p));
            return;
        }
        if (DRAG_TOOLS.includes(this.tool)) {
            // Line, arrow, box or circle: drag from one corner to the other.
            const shape = { type: 'shape', id: newId(), t: p[3], key: this.tool, color: this.color, width: Math.max(3, Math.round(this.penWidth * 0.7)), paths: [], labels: [], from: [p[0], p[1]], live: true };
            this.active.set(e.pointerId, { type: 'shape', item: shape });
            this.state.apply(shape);
            this.redraw();
            return;
        }

        const kind = this.tool === 'laser' ? 'laser' : this.tool === 'eraser' ? 'rub' : 'stroke';
        const item = { type: kind, id: newId(), t: p[3], points: [p], live: true };
        if (kind === 'laser') item.keep = true;
        if (kind === 'rub') item.width = RUB.width * (this.penWidth <= 4 ? 0.5 : this.penWidth >= 12 ? 2 : 1);
        if (kind === 'stroke') {
            item.tool = this.tool;
            item.color = this.tool === 'highlighter' ? highlighterColor(this.color) : this.color;
            item.width = this.tool === 'highlighter' ? TOOLS.highlighter.width : this.penWidth;
        }
        const pen = e.pointerType === 'pen';
        this.active.set(e.pointerId, { type: 'ink', item, pen, filter: { x: new OneEuro(pen ? 6 : 1.6), y: new OneEuro(pen ? 6 : 1.6) }, start: [e.clientX, e.clientY] });
        this.active.get(e.pointerId).filter.x.next(p[0], e.timeStamp);
        this.active.get(e.pointerId).filter.y.next(p[1], e.timeStamp);
        this.state.apply(item);
        this.redraw();
        if (e.pointerType === 'touch') this.waitForHold(e);
    }

    move(e) {
        if (this.touches.has(e.pointerId)) {
            this.touches.set(e.pointerId, { x: e.clientX, y: e.clientY });
            if (this.gesture) {
                e.preventDefault();
                this.moveGesture();
                return;
            }
        }
        const doing = this.active.get(e.pointerId);
        if (!doing) {
            if (this.pointing && e.pointerType === 'mouse') this.pointAt(this.point(e, null));
            return;
        }
        e.preventDefault();
        if (e.pointerType === 'pen') this.penAt = performance.now();
        if (this.hold && Math.hypot(e.clientX - this.hold.x, e.clientY - this.hold.y) > 9) this.stopHold();

        if (doing.type === 'point') {
            this.pointAt(this.point(e, null));
        } else if (doing.type === 'scroll') {
            const k = this.pixelsPerUnit();
            this.setView({ ...doing.view, x: doing.view.x - (e.clientX - doing.x) / k, y: doing.view.y - (e.clientY - doing.y) / k });
        } else if (doing.type === 'shape') {
            const p = this.point(e, null);
            doing.item.paths = dragPaths(doing.item.key, doing.item.from, [p[0], p[1]]);
        } else if (doing.type === 'loop' || doing.type === 'transform') {
            this.moveSelecting(doing, this.point(e, null), e.shiftKey);
        } else {
            const pts = doing.item.points;
            // Coalesced events give the Pencil's full 240 Hz detail where supported.
            const events = typeof e.getCoalescedEvents === 'function' ? e.getCoalescedEvents() : [e];
            for (const ev of events.length ? events : [e]) {
                const prev = pts[pts.length - 1];
                const p = this.point(ev, prev, doing.filter);
                // Skip points closer than half a unit: saves data without visible loss.
                if (Math.hypot(p[0] - prev[0], p[1] - prev[1]) >= 0.5) pts.push(p);
            }
            // Where the pen is about to be: drawn now, so ink keeps up with the hand, and never stored.
            const ahead = doing.item.type === 'stroke' && typeof e.getPredictedEvents === 'function' ? e.getPredictedEvents().slice(0, 3) : [];
            doing.item.ahead = ahead.map((ev) => [...this.renderer.toPage(ev.clientX, ev.clientY), pts[pts.length - 1][2], pts[pts.length - 1][3]]);
        }
        this.redraw();
    }

    up(e, cancelled = false) {
        const finger = this.touches.delete(e.pointerId);
        if (finger && this.gesture) {
            if (this.touches.size === 0) this.endGesture();
            return;
        }
        this.stopHold();
        const doing = this.active.get(e.pointerId);
        if (!doing) return;
        this.active.delete(e.pointerId);
        if (e.pointerType === 'pen') this.penAt = performance.now();

        if (doing.type === 'loop' || doing.type === 'transform') {
            this.endSelecting(doing);
            return;
        }
        if (doing.type === 'scroll') {
            this.recordView();
            return;
        }
        if (!doing.item) return;
        const item = doing.item;
        delete item.live;
        delete item.ahead;
        if (cancelled) {
            this.drop(item);
            return;
        }
        if (item.type === 'shape') {
            const [x0, y0] = item.from;
            const extent = item.paths.flat().reduce((m, [x, y]) => Math.max(m, Math.abs(x - x0), Math.abs(y - y0)), 0);
            delete item.from;
            if (extent < 4) {           // a tap, not a drag: nothing to draw
                this.drop(item);
                return;
            }
        } else {
            // The filter trails by a hair: finish where the pen really lifted.
            const end = this.point(e, item.points[item.points.length - 1]);
            const last = item.points[item.points.length - 1];
            if (Math.hypot(end[0] - last[0], end[1] - last[1]) > 1.5) item.points.push([end[0], end[1], last[2], end[3]]);
            if (item.type === 'rub' && !this.touchesInk(item)) {
                this.drop(item);
                return;
            }
            item.points = simplify(item.points, item.type === 'rub' ? 1.5 : 0.6);
        }
        this.remember({ undo: [{ type: 'undo', ids: [item.id] }], redo: [{ type: 'redo', ids: [item.id] }] });
        this.emit(item);
        this.state.version++;
        this.redraw();
        if (item.type === 'stroke' && item.tool === 'pen') this.onStroke(item);
    }

    /** Take back something that was begun but not meant. */
    drop(item) {
        const page = this.state.strokes;
        const i = page.indexOf(item);
        if (i >= 0) page.splice(i, 1);
        this.state.version++;
        this.redraw();
    }

    touchesInk(rub) {
        const box = bounds([rub]);
        // A quick wipe has few points, so look along the way between them as well.
        const way = rub.points.flatMap((p, i) => {
            const q = rub.points[i + 1] || p;
            const steps = Math.max(1, Math.ceil(Math.hypot(q[0] - p[0], q[1] - p[1]) / (rub.width / 2)));
            return Array.from({ length: steps }, (_, k) => [p[0] + ((q[0] - p[0]) * k) / steps, p[1] + ((q[1] - p[1]) * k) / steps]);
        });
        return this.state.strokes.some((s) => s !== rub && s.type !== 'rub' && !this.state.removed.has(s.id) && overlap(bounds([s]), box)
            && way.some((p) => hitsStroke(s, p[0], p[1], rub.width / 2)));
    }

    /* ---------- Speaking pointer: a laser dot and a ring round the line being explained ---------- */

    waitForHold(e) {
        this.stopHold();
        this.hold = { x: e.clientX, y: e.clientY, timer: setTimeout(() => {
            this.hold = null;
            const doing = this.active.get(e.pointerId);
            if (!doing || this.gesture) return;
            if (doing.item) {
                delete doing.item.live;
                this.drop(doing.item);
            }
            this.startPointing(e.pointerId, this.point(e, null));
        }, HOLD_MS) };
    }

    stopHold() {
        if (this.hold) clearTimeout(this.hold.timer);
        this.hold = null;
    }

    startPointing(pointerId, p) {
        this.active.set(pointerId, { type: 'point' });
        this.lastFocus = null;
        this.pointAt(p);
    }

    pointAt(p) {
        const now = performance.now();
        const at = [Math.round(p[0]), Math.round(p[1])];
        const rect = this.lineAt(p[0], p[1]);
        const last = this.lastFocus;
        const same = last && String(last.rect) === String(rect);
        if (same && (now - last.now < 60 || Math.hypot(at[0] - last.at[0], at[1] - last.at[1]) < 6)) return;
        const event = { type: 'focus', id: newId(), t: this.now, rect, at };
        const from = this.state.page.focus?.from;
        this.state.apply(event);
        if (same && from !== undefined) this.state.page.focus.from = from;   // the ring pulses once per line
        this.lastFocus = { now, at, rect };
        this.emit(event);
        this.redraw();
    }

    /** The line of the notes, or the typed text or diagram, at a point: [x, y, w, h]. */
    lineAt(x, y) {
        const items = this.state.strokes.filter((s) => (s.type === 'text' || s.type === 'shape') && !this.state.removed.has(s.id));
        let best = null;
        for (const item of items) {
            const [l, t, r, b] = bounds([item]);
            if (x > l - 12 && x < r + 12 && y > t - 12 && y < b + 12 && (!best || (r - l) * (b - t) < best[2] * best[3])) best = [l, t, r - l, b - t].map(Math.round);
        }
        return best || this.renderer.paper?.blockAt(x, y) || null;
    }

    /* ---------- Two fingers and the wheel: move and zoom ---------- */

    startGesture() {
        this.stopHold();
        for (const [id, doing] of this.active) {
            if (doing.pen) continue;
            if (doing.item) {
                delete doing.item.live;
                this.drop(doing.item);
            }
            this.active.delete(id);
        }
        const g = this.fingers();
        this.gesture = { began: this.gesture?.began ?? performance.now(), count: Math.max(this.touches.size, this.gesture?.count ?? 0), moved: this.gesture?.moved ?? 0, ...g, view: { ...this.state.page.view } };
    }

    fingers() {
        const list = [...this.touches.values()].slice(0, 2);
        const [a, b] = [list[0], list[1] || list[0]];
        return { cx: (a.x + b.x) / 2, cy: (a.y + b.y) / 2, spread: Math.hypot(a.x - b.x, a.y - b.y) };
    }

    moveGesture() {
        if (this.touches.size < 2) return;
        const g = this.gesture;
        const now = this.fingers();
        g.moved = Math.max(g.moved, Math.hypot(now.cx - g.cx, now.cy - g.cy), Math.abs(now.spread - g.spread));
        if (g.moved < 8) return;
        const zoom = g.spread > 20 && Math.abs(now.spread / g.spread - 1) > 0.06 ? now.spread / g.spread : 1;
        this.zoomTo(g.view, clamp(g.view.z * zoom, 1, 4), g.cx, g.cy, now.cx, now.cy);
    }

    endGesture() {
        const g = this.gesture;
        this.gesture = null;
        if (g.moved < 8 && performance.now() - g.began < TAP_MS) {
            if (g.count === 2) this.undo();
            else if (g.count === 3) this.redo();
            return;
        }
        this.recordView();
    }

    wheel(e) {
        e.preventDefault();
        const { view } = this.state.page;
        const step = e.deltaMode === 1 ? 30 : 1;
        if (e.ctrlKey || e.metaKey) {
            this.zoomTo(view, clamp(view.z * Math.exp(-e.deltaY * step * 0.0022), 1, 4), e.clientX, e.clientY, e.clientX, e.clientY);
        } else {
            const k = this.pixelsPerUnit();
            this.setView({ ...view, x: view.x + ((e.shiftKey ? e.deltaY : e.deltaX) * step) / k, y: view.y + ((e.shiftKey ? 0 : e.deltaY) * step) / k });
        }
        clearTimeout(this.wheelEnd);
        this.wheelEnd = setTimeout(() => this.recordView(), 140);
    }

    pixelsPerUnit(z = this.state.page.view.z) {
        return (this.renderer.scale * z) / this.renderer.dpr;
    }

    /** New zoom, keeping what was under (fromX, fromY) at (toX, toY). */
    zoomTo(view, z, fromX, fromY, toX, toY) {
        const rect = this.canvas.getBoundingClientRect();
        const ox = rect.left + this.renderer.offsetX / this.renderer.dpr;
        const oy = rect.top + this.renderer.offsetY / this.renderer.dpr;
        const px = view.x + (fromX - ox) / this.pixelsPerUnit(view.z);
        const py = view.y + (fromY - oy) / this.pixelsPerUnit(view.z);
        this.setView({ x: px - (toX - ox) / this.pixelsPerUnit(z), y: py - (toY - oy) / this.pixelsPerUnit(z), z });
    }

    setView(view) {
        const next = clampView(view, this.state.page.h, this.renderer.tall);
        this.state.apply({ type: 'view', quick: true, ...next });
        if (performance.now() - (this.viewSent || 0) > VIEW_EVERY_MS) this.recordView();
        this.redraw();
    }

    /** Replays follow the page, so scrolling is part of the lesson. */
    recordView() {
        const { view } = this.state.page;
        const key = `${this.state.pageIndex}|${view.x}|${view.y}|${view.z}`;
        if (key === this.viewKey) return;
        this.viewKey = key;
        this.viewSent = performance.now();
        this.emit({ type: 'view', t: this.now, ...view });
        this.onChange();
    }

    /** Scroll by a part of what is seen (buttons and keys). */
    scrollBy(share) {
        const { view, h } = this.state.page;
        const next = clampView({ ...view, y: view.y + (this.renderer.tall / view.z) * share }, h, this.renderer.tall);
        if (next.y === view.y) return false;
        this.state.apply({ type: 'view', ...next });
        this.recordView();
        this.redraw();
        return true;
    }

    zoomBy(k) {
        const rect = this.canvas.getBoundingClientRect();
        const x = rect.left + rect.width / 2;
        const y = rect.top + rect.height / 2;
        this.zoomTo(this.state.page.view, k === 0 ? 1 : clamp(this.state.page.view.z * k, 1, 4), x, y, x, y);
        this.recordView();
    }

    /* ---------- Selecting: move, scale, turn, copy, restyle, delete ---------- */

    startSelecting(p) {
        const s = this.selection;
        if (s) {
            const handle = this.handleAt(p);
            const [l, t, r, b] = s.box;
            if (handle || (p[0] >= l && p[0] <= r && p[1] >= t && p[1] <= b)) return { type: 'transform', handle: handle || 'move', from: p, box: s.box };
            this.select(null);
        }
        return { type: 'loop', points: [p] };
    }

    /** Corners scale, the knob above turns. */
    handles(box) {
        const [l, t, r, b] = box;
        return { nw: [l, t], ne: [r, t], sw: [l, b], se: [r, b], turn: [(l + r) / 2, t - 60 / this.state.page.view.z] };
    }

    handleAt(p) {
        const reach = 34 / this.state.page.view.z;
        return Object.entries(this.handles(this.selection.box)).find(([, h]) => Math.hypot(h[0] - p[0], h[1] - p[1]) < reach)?.[0] || null;
    }

    moveSelecting(doing, p, free) {
        if (doing.type === 'loop') {
            const last = doing.points[doing.points.length - 1];
            if (Math.hypot(p[0] - last[0], p[1] - last[1]) > 4) doing.points.push(p);
            this.loop = doing.points;
            return;
        }
        const [l, t, r, b] = doing.box;
        const c = [(l + r) / 2, (t + b) / 2];
        if (doing.handle === 'move') {
            this.selection.m = translate(p[0] - doing.from[0], p[1] - doing.from[1]);
        } else if (doing.handle === 'turn') {
            let a = Math.atan2(p[1] - c[1], p[0] - c[0]) + Math.PI / 2;
            const step = Math.PI / 12;
            if (!free && Math.abs(a - Math.round(a / step) * step) < 0.06) a = Math.round(a / step) * step;
            this.selection.m = spin(c[0], c[1], 1, a);
        } else {
            const anchor = { nw: [r, b], ne: [l, b], sw: [r, t], se: [l, t] }[doing.handle];
            const size = Math.hypot(r - l, b - t) || 1;
            this.selection.m = spin(anchor[0], anchor[1], clamp(Math.hypot(p[0] - anchor[0], p[1] - anchor[1]) / size, 0.1, 12), 0);
        }
        this.onSelect(this.selection);
    }

    endSelecting(doing) {
        if (doing.type === 'loop') {
            this.loop = null;
            const visible = this.state.strokes.filter((s) => s.type !== 'rub' && !this.state.removed.has(s.id));
            const box = bounds([{ points: doing.points }]);
            const tap = Math.hypot(box[2] - box[0], box[3] - box[1]) < 14;
            const hit = tap ? visible.filter((s) => hitsStroke(s, doing.points[0][0], doing.points[0][1], 16)).slice(-1) : visible.filter((s) => caught(s, doing.points));
            this.select(hit);
            if (hit.length === 0 && !tap) this.onHint('Draw a loop round what you wrote to choose it. Notes stay where they are.');
            return;
        }
        const { m } = this.selection;
        this.selection.m = null;
        if (m && m.some((v, i) => Math.abs(v - [1, 0, 0, 1, 0, 0][i]) > 0.001)) this.replaceSelection(m);
        else this.select(this.selection.items);
    }

    /** @param {object[]|null} items */
    select(items) {
        this.selection = items && items.length ? { items, ids: items.map((i) => i.id), box: grow(bounds(items), 14), m: null } : null;
        this.onSelect(this.selection);
        this.redraw();
    }

    /** What the eraser took from an item goes with it when it moves. */
    withRubs(item) {
        const page = this.state.strokes;
        const box = bounds([item]);
        const later = page.slice(page.indexOf(item) + 1).filter((r) => r.type === 'rub' && !this.state.removed.has(r.id) && overlap(bounds([r]), box));
        return later.length ? { ...item, rubs: [...(item.rubs || []), ...later.map((r) => ({ width: r.width, points: r.points }))] } : item;
    }

    replaceSelection(m, change = (i) => i) {
        const items = this.selection.items.map((i) => change(transformed(this.withRubs(i), m, newId(), this.now)));
        this.swap(this.selection.ids, items);
        this.select(items);
    }

    /** Items leave and others take their place, as one step. `settle`: ink melting into its tidy shape. */
    swap(hide, items, { settle = false } = {}) {
        const ids = items.map((i) => i.id);
        this.commit({ type: 'swap', t: this.now, hide, items, ...(settle ? { settle } : {}) });
        this.remember({ undo: [{ type: 'undo', ids }, { type: 'redo', ids: hide }], redo: [{ type: 'undo', ids: hide }, { type: 'redo', ids }] });
    }

    deleteSelection() {
        if (!this.selection) return;
        const { ids } = this.selection;
        this.select(null);
        this.commit({ type: 'erase', t: this.now, ids });
        this.remember({ undo: [{ type: 'redo', ids }], redo: [{ type: 'undo', ids }] });
    }

    duplicateSelection() {
        if (!this.selection) return;
        const items = this.selection.items.map((i) => transformed(this.withRubs(i), translate(40, 40), newId(), this.now));
        this.swap([], items);
        this.select(items);
    }

    restyleSelection({ color, width }) {
        if (!this.selection) return;
        this.replaceSelection([1, 0, 0, 1, 0, 0], (i) => ({
            ...i,
            ...(color && i.type !== 'laser' ? { color: i.tool === 'highlighter' ? highlighterColor(color) : color } : {}),
            ...(width && i.type === 'stroke' && i.tool !== 'highlighter' ? { width } : {}),
            ...(width && i.type === 'shape' ? { width: Math.max(3, Math.round(width * 0.7)) } : {}),
        }));
    }

    drawSelection(ctx) {
        const unit = 1 / this.state.page.view.z;
        ctx.save();
        ctx.strokeStyle = COLORS.blue;
        ctx.lineWidth = 3 * unit;
        ctx.setLineDash([12 * unit, 9 * unit]);
        if (this.loop) {
            ctx.beginPath();
            this.loop.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)));
            ctx.stroke();
        }
        const s = this.selection;
        if (s) {
            if (s.m) {
                ctx.transform(...s.m);
                s.items.forEach((i) => drawItem(ctx, i));
            }
            const [l, t, r, b] = s.box;
            ctx.strokeRect(l, t, r - l, b - t);
            ctx.setLineDash([]);
            ctx.fillStyle = '#FFFFFF';
            for (const [name, [x, y]] of Object.entries(this.handles(s.box))) {
                ctx.beginPath();
                if (name === 'turn') {
                    ctx.moveTo((l + r) / 2, t);
                    ctx.lineTo(x, y);
                    ctx.stroke();
                    ctx.beginPath();
                }
                ctx.arc(x, y, 11 * unit, 0, Math.PI * 2);
                ctx.fill();
                ctx.stroke();
            }
        }
        ctx.restore();
    }

    /* ---------- Adding ---------- */

    /** Puts one finished item on the page, as a step that can be undone. */
    add(item) {
        this.commit(item);
        this.remember({ undo: [{ type: 'undo', ids: [item.id] }], redo: [{ type: 'redo', ids: [item.id] }] });
        return item;
    }

    /**
     * Adds typed text (or equations) at a page point; centred on the page when textCentred is on.
     * Several lines are placed one under another.
     */
    addText(text, p) {
        const lines = String(text).replace(/\r\n/g, '\n').split('\n').map((l) => l.replace(/\s+/g, ' ').trim().slice(0, 200));
        const size = this.textSize || (this.penWidth <= 4 ? 30 : this.penWidth >= 12 ? 60 : 42);
        let y = p[1];
        const ids = [];
        for (const clean of lines) {
            if (clean !== '') {
                const item = {
                    type: 'text',
                    id: newId(),
                    t: this.now,
                    x: this.textCentred ? PAGE_W / 2 : round1(p[0]),
                    y: round1(Math.max(y, size)),
                    text: clean,
                    size,
                    color: this.color,
                    align: this.textCentred ? 'center' : 'left',
                };
                ids.push(item.id);
                if (item.y + size > this.state.page.h) this.commit({ type: 'space', t: this.now, h: Math.ceil(item.y + size * 2) });
                this.commit(item);
            }
            y += size * 1.45;
        }
        if (ids.length) this.remember({ undo: [{ type: 'undo', ids }], redo: [{ type: 'redo', ids }] });
    }

    /** Places the chosen illustration (Shapes tool) centred on a page point. */
    addShape(p) {
        if (!this.stampKey || !this.buildShape) return;
        const shape = this.buildShape(this.stampKey, p[0], p[1], this.stampBox, this.color, Math.max(3, Math.round(this.penWidth * 0.7)), newId(), this.now);
        if (shape) this.add(shape);
    }

    /** The part of the page on the screen: [left, top, right, bottom]. */
    visible() {
        const { x, y, z } = this.state.page.view;
        return [x, y, x + PAGE_W / z, y + this.renderer.tall / z];
    }

    /** Lowest thing on the page, so that new content goes under it. */
    contentBottom() {
        const notes = this.state.notes.map((n) => n.y + n.h);
        const box = bounds(this.state.strokes.filter((s) => s.type !== 'rub' && s.type !== 'laser' && !this.state.removed.has(s.id)));
        return Math.max(0, box ? box[3] : 0, ...notes);
    }

    /** Notes, a slide or a picture on the paper of this page. */
    addNotes({ html, h, title, src }) {
        const y = this.state.isBlank ? 0 : Math.ceil(this.contentBottom() + 20);
        const item = this.add({ type: 'notes', id: newId(), t: this.now, html, y, h, title, ...(src ? { src } : {}) });
        if (y > 0) {
            const { view, h: height } = this.state.page;
            this.state.apply({ type: 'view', ...clampView({ ...view, y: y - 60 }, height, this.renderer.tall) });
            this.recordView();
        }
        return item;
    }

    /** Blank paper under what is there. */
    addSpace() {
        this.commit({ type: 'space', t: this.now, h: this.state.page.h + 700 });
        this.scrollBy(0.7);
    }

    showNotes(show) {
        this.commit({ type: 'paper', t: this.now, show });
        this.remember({ undo: [{ type: 'paper', show: !show }], redo: [{ type: 'paper', show }] });
    }

    /* ---------- Clearing, pages, undo ---------- */

    /** @param {'marks'|'ink'|'page'} what highlights and pointer lines, everything drawn, or the whole page */
    clear(what) {
        const event = { type: 'clear', t: this.now, ...(what === 'marks' ? { only: 'marks' } : {}), ...(what === 'page' ? { notes: true } : {}) };
        const ids = this.state.clearable(event);
        if (ids.length === 0 && !this.state.page.focus) return false;
        this.select(null);
        this.commit(event);
        if (ids.length) this.remember({ undo: [{ type: 'redo', ids }], redo: [{ type: 'undo', ids }] });
        return true;
    }

    goToPage(index) {
        if (index < 0 || index === this.state.pageIndex) return;
        this.select(null);
        this.recordView();
        this.commit({ type: 'page', t: this.now, index });
        this.viewKey = '';
    }

    remember(step) {
        this.history.push({ page: this.state.pageIndex, ...step });
        if (this.history.length > HISTORY) this.history.shift();
        this.redoStack = [];
        this.onChange();
    }

    /** The last step on this page; when this page has none, the last step of all (its page opens first). */
    step(from, to, way) {
        let i = from.length - 1;
        while (i >= 0 && from[i].page !== this.state.pageIndex) i--;
        if (i < 0) i = from.length - 1;
        if (i < 0) return false;
        const [step] = from.splice(i, 1);
        this.select(null);
        this.goToPage(step.page);
        for (const event of step[way]) this.commit({ ...event, t: this.now });
        to.push(step);
        this.onChange();
        return true;
    }

    undo() {
        return this.step(this.history, this.redoStack, 'undo');
    }

    redo() {
        return this.step(this.redoStack, this.history, 'redo');
    }

    /** The board as the start of a new part; what "undo" may bring back goes along. */
    asEvents() {
        const known = new Set([...this.history, ...this.redoStack].flatMap((s) => [...s.undo, ...s.redo].flatMap((e) => e.ids || [])));
        return boardAsEvents(this.state, known);
    }

    /** Start again with an empty board, or with these events. */
    load(events = []) {
        this.state.reset();
        this.state.motion = false;
        events.forEach((ev) => this.state.apply(ev));
        this.state.motion = true;
        this.selection = null;
        this.viewKey = '';
        if (events.length === 0) {
            this.history = [];
            this.redoStack = [];
        }
        this.redraw();
    }

    commit(event) {
        this.state.apply(event);
        this.emit(event);
        this.redraw();
    }

    /** One repaint per screen frame, and more while something moves. */
    redraw() {
        if (this.queued) return;
        this.queued = true;
        requestAnimationFrame(this.paint);
    }

    paint() {
        this.queued = false;
        const s = this.selection;
        // While a selection is dragged its originals step aside.
        const aside = s?.m ? s.ids.filter((id) => !this.state.removed.has(id)) : [];
        if (aside.length) this.state.hide(aside);
        this.renderer.render(this.state, Infinity, this.clock());
        aside.forEach((id) => this.state.removed.delete(id));
        if (aside.length) this.state.version++;
        if (s || this.loop) this.renderer.over((ctx) => this.drawSelection(ctx));
        this.onChange();
        if (this.state.moving) this.redraw();
    }
}

/**
 * The board as it is now, as events at the start of a lesson: a recording can begin from it.
 * @param {Set<string>} known hidden items that "undo" could still bring back
 */
export function boardAsEvents(state, known = new Set()) {
    const out = [];
    const stays = (i) => !state.removed.has(i.id) || known.has(i.id);
    const still = (item) => {
        const copy = { ...item, t: 0 };
        delete copy.live;
        if (copy.points) copy.points = copy.points.map(([x, y, p]) => [x, y, p, 0]);
        if (copy.type === 'text') copy.instant = true;
        return copy;
    };
    state.pages.forEach((items, index) => {
        const meta = state.meta[index];
        out.push({ type: 'page', t: 0, index });
        meta.notes.filter(stays).forEach((n) => out.push({ ...n, t: 0 }));
        items.filter(stays).forEach((i) => out.push(still(i)));
        const hidden = [...meta.notes, ...items].filter((i) => stays(i) && state.removed.has(i.id)).map((i) => i.id);
        if (hidden.length) out.push({ type: 'erase', t: 0, ids: hidden });
        if (meta.h > PAGE_H) out.push({ type: 'space', t: 0, h: meta.h });
        if (!meta.paper) out.push({ type: 'paper', t: 0, show: false });
        if (meta.view.y || meta.view.x || meta.view.z !== 1) out.push({ type: 'view', t: 0, ...meta.view });
    });
    if (state.pageIndex !== state.pages.length - 1) out.push({ type: 'page', t: 0, index: state.pageIndex });
    return out;
}

/** Tools drawn by dragging, saved as 'shape' events. */
export const DRAG_TOOLS = ['line', 'arrow', 'rect', 'ellipse'];

/**
 * The lines of a dragged shape from point a to point b. Lines and arrows snap to level, upright or 45° when
 * close (tidy circuit wires); a box or ellipse that is nearly square becomes a square or circle. Pure.
 */
export function dragPaths(kind, a, b) {
    let [x1, y1] = a;
    let [x2, y2] = b;
    const r1 = (v) => Math.round(v * 10) / 10;
    if (kind === 'line' || kind === 'arrow') {
        const len = Math.hypot(x2 - x1, y2 - y1);
        let ang = Math.atan2(y2 - y1, x2 - x1);
        const step = Math.PI / 4;
        const snapped = Math.round(ang / step) * step;
        if (Math.abs(ang - snapped) < 0.12) ang = snapped;
        x2 = x1 + len * Math.cos(ang);
        y2 = y1 + len * Math.sin(ang);
        const paths = [[[r1(x1), r1(y1)], [r1(x2), r1(y2)]]];
        if (kind === 'arrow' && len > 1) {
            const h = Math.min(28, Math.max(14, len * 0.25));
            const p = (da) => [r1(x2 - h * Math.cos(ang + da)), r1(y2 - h * Math.sin(ang + da))];
            paths.push([p(0.45), [r1(x2), r1(y2)], p(-0.45)]);
        }
        return paths;
    }
    let w = x2 - x1;
    let h = y2 - y1;
    if (Math.abs(Math.abs(w) - Math.abs(h)) < 0.08 * Math.max(Math.abs(w), Math.abs(h))) {
        const side = Math.max(Math.abs(w), Math.abs(h));
        w = Math.sign(w || 1) * side;
        h = Math.sign(h || 1) * side;
    }
    x2 = x1 + w;
    y2 = y1 + h;
    if (kind === 'rect') {
        return [[[r1(x1), r1(y1)], [r1(x2), r1(y1)], [r1(x2), r1(y2)], [r1(x1), r1(y2)], [r1(x1), r1(y1)]]];
    }
    const cx = (x1 + x2) / 2;
    const cy = (y1 + y2) / 2;
    const pts = [];
    for (let i = 0; i <= 48; i++) {
        const t = (i / 48) * Math.PI * 2;
        pts.push([r1(cx + (w / 2) * Math.cos(t)), r1(cy + (h / 2) * Math.sin(t))]);
    }
    return [pts];
}

function highlighterColor(color) {
    // Highlighters read best in bright colours; dark ink becomes yellow.
    return color === COLORS.ink || color === COLORS.blue ? '#FFD54F' : color;
}

const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));
const grow = ([l, t, r, b], by) => [l - by, t - by, r + by, b + by];
