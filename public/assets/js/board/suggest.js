/**
 * "Make a circle?" After a short rest of the pen, the studio offers a tidy shape or symbol for what was just drawn.
 * Nothing changes until the author taps the offer; undo, or "My drawing" on the chosen shape, brings the ink back.
 * Choosing ink and pressing "Tidy" offers more, letters and digits too, and there the studio learns the author's hand:
 * samples stay on this device.
 */
import { bounds, overlap, round1 } from './board-geom.js';
import { newId } from './board-input.js';
import { cloud, ALL } from './symbols.js';
import { $, el, say, setting } from './studio-ui.js';

const REST_MS = 350;
const TOGETHER_MS = 1400;    // strokes further apart in time are different things
const MANY_IGNORED = 5;
const QUIET_MS = 120000;
const SIMPLE = ['line', 'circle', 'ellipse', 'rectangle', 'square', 'triangle', 'right-triangle', 'equilateral-triangle', 'arrow'];
const HAND = 'sc-board-hand';

const readHand = () => {
    try {
        const list = JSON.parse(localStorage.getItem(HAND) || '[]');
        return Array.isArray(list) ? list.filter((s) => typeof s.text === 'string' && Array.isArray(s.points)) : [];
    } catch {
        return [];
    }
};

/** Answers from the worker; in a browser without module workers, from this thread. */
class Recogniser {
    constructor() {
        this.waiting = new Map();
        this.next = 1;
    }

    start() {
        if (this.worker !== undefined) return;
        const here = () => {
            this.worker = null;
            this.waiting.forEach(({ data }, id) => this.locally(id, data));
        };
        try {
            this.worker = new Worker(new URL('./recogniser.js', import.meta.url), { type: 'module' });
            this.worker.onmessage = ({ data }) => this.finish(data.id, data);
            this.worker.onerror = here;
        } catch {
            here();
        }
    }

    async locally(id, data) {
        try {
            const { recognise } = await import('./recogniser.js');
            this.finish(id, recognise(data));
        } catch {
            // No internet before it was ever loaded: no offers now, and a new start with the next stroke.
            this.worker = undefined;
            this.finish(id, { shapes: [], symbols: [] });
        }
    }

    finish(id, answer) {
        this.waiting.get(id)?.resolve(answer);
        this.waiting.delete(id);
    }

    ask(data) {
        this.start();
        const id = this.next++;
        return new Promise((resolve) => {
            this.waiting.set(id, { resolve, data });
            if (this.worker) this.worker.postMessage({ id, ...data });
            else this.locally(id, data);
        });
    }
}

export function setUpSuggestions({ input, renderer, canvas }) {
    const chip = $('#suggest');
    const recogniser = new Recogniser();
    let own = readHand();
    let group = [];             // strokes that may belong together
    let last = 0;
    let timer = null;
    let turn = 0;
    let ignored = 0;
    let quietUntil = 0;
    let on = true;
    let byItself = false;
    setting('suggest', $('#suggest-on'), (v) => {
        on = v;
        ignored = quietUntil = 0;
        if (!v) hide(false);
    });
    setting('auto-shapes', $('#suggest-auto'), (v) => { byItself = v; });

    const alive = (item) => !input.state.removed.has(item.id) && input.state.strokes.includes(item);

    /* ---------- Changing ink ---------- */

    const shapeItem = (from, s) => ({
        type: 'shape', id: newId(), t: input.now, key: s.name, color: from[0].color, width: Math.max(3, Math.round((from[0].width || 7) * 0.7)),
        paths: s.paths, labels: s.labels || [], raw: from.map((i) => i.id),
    });

    /** The symbol in print, as large as it was written and in the same place. */
    function symbolItem(from, text) {
        const [l, t, r, b] = bounds(from.map((i) => ({ ...i, width: 0 })));
        const ctx = document.createElement('canvas').getContext('2d');
        ctx.font = '100px Inter, system-ui, sans-serif';
        const m = ctx.measureText(text);
        const w = m.actualBoundingBoxLeft + m.actualBoundingBoxRight || 60;
        const h = m.actualBoundingBoxAscent + m.actualBoundingBoxDescent || 70;
        // Long flat signs follow their width, tall ones their height.
        const size = Math.round(Math.max(18, Math.min(260, 100 * (w > h * 1.6 ? (r - l) / w : (b - t) / h))));
        const k = size / 100;

        return {
            type: 'text', id: newId(), t: input.now, instant: true, text, size, em: Math.round(m.width) / 100, color: from[0].color, align: 'left', raw: from.map((i) => i.id),
            x: round1((l + r) / 2 - ((m.actualBoundingBoxRight - m.actualBoundingBoxLeft) / 2) * k), y: round1((t + b) / 2 + ((m.actualBoundingBoxAscent - m.actualBoundingBoxDescent) / 2) * k),
        };
    }

    function change(from, item, choose = false) {
        const now = from.filter(alive);
        if (now.length !== from.length) return;
        input.swap(from.map((i) => i.id), [item], { settle: true });
        group = [];
        ignored = 0;
        if (choose) input.select([item]);
    }

    /* ---------- The offer beside the pen ---------- */

    function hide(counts = true) {
        clearTimeout(timer);
        turn++;
        if (chip.hidden) return;
        chip.hidden = true;
        if (counts && !chip.dataset.done && ++ignored >= MANY_IGNORED) {
            // Somebody who never takes an offer is busy: leave them in peace for a while.
            ignored = 0;
            quietUntil = performance.now() + QUIET_MS;
        }
    }

    function show(from, buttons, done = false) {
        const close = el('button', 'suggest__close', '×');
        close.type = 'button';
        close.setAttribute('aria-label', 'No, leave it as I drew it');
        close.addEventListener('click', () => {
            hide();
            group = [];
        });
        chip.replaceChildren(...buttons.map(([label, act]) => {
            const b = el('button', 'suggest__btn', label);
            b.type = 'button';
            b.addEventListener('click', () => {
                chip.dataset.done = '1';
                hide(false);
                act();
            });
            return b;
        }), close);
        if (done) chip.dataset.done = '1';
        else delete chip.dataset.done;
        chip.hidden = false;

        // Under the drawing, or above it when there is no room; never on it.
        const [l, t, r, b] = bounds(from);
        const { view } = input.state.page;
        const k = input.pixelsPerUnit();
        const x = renderer.offsetX / renderer.dpr + canvas.offsetLeft + ((l + r) / 2 - view.x) * k;
        const y = (v) => renderer.offsetY / renderer.dpr + canvas.offsetTop + (v - view.y) * k;
        const room = canvas.offsetTop + canvas.clientHeight;
        chip.style.left = `${Math.max(8, Math.min(canvas.offsetLeft + canvas.clientWidth - chip.offsetWidth - 8, x - chip.offsetWidth / 2))}px`;
        chip.style.top = `${y(b) + 14 + chip.offsetHeight < room ? y(b) + 14 : Math.max(8, y(t) - chip.offsetHeight - 14)}px`;
    }

    async function look() {
        const mine = ++turn;
        const strokes = group.filter(alive);
        if (strokes.length === 0) return;
        const points = (list) => list.map((i) => i.points.map((p) => [p[0], p[1]]));
        const box = bounds(strokes);
        const large = Math.hypot(box[2] - box[0], box[3] - box[1]) > 220;
        let from = strokes;
        let found = await recogniser.ask({ strokes: points(from), own, symbols: from.length <= 4 && !large });
        if (found.shapes.length === 0 && from.length > 1 && !found.symbols[0]?.sure) {
            // Not all of it together: perhaps only what was drawn last.
            from = strokes.slice(-1);
            found = { ...(await recogniser.ask({ strokes: points(from), symbols: false })) };
        }
        if (mine !== turn || !from.every(alive) || input.active.size) return;
        const shapes = found.shapes.filter((s) => s.score >= 0.25);
        const [best] = shapes;
        if (byItself && best && best.score >= 0.55 && SIMPLE.includes(best.name)) {
            change(from, shapeItem(from, best));
            show(from, [['Back to my drawing', () => input.undo()]], true);
            timer = setTimeout(() => hide(false), 5000);
            return;
        }
        const offers = shapes.filter((s) => s.score >= best.score - 0.2).slice(0, 2).map((s) => [s.ask, () => change(from, shapeItem(from, s))]);
        offers.unshift(...found.symbols.filter((s) => s.sure && s.special).slice(0, 2).map((s) => [`Write ${s.text} ?`, () => change(from, symbolItem(from, s.text))]));
        if (offers.length) show(from, offers.slice(0, 3));
    }

    input.onDown = () => hide();
    input.onStroke = (item) => {
        if (!on || performance.now() < quietUntil) return;
        const now = performance.now();
        const box = bounds([item]);
        const before = group.filter(alive);
        const began = now - (item.points[item.points.length - 1][3] - item.points[0][3]);
        const old = before.length ? bounds(before) : null;
        const by = old ? Math.max(40, Math.hypot(old[2] - old[0], old[3] - old[1]) * 0.35) : 0;
        const near = old && overlap([old[0] - by, old[1] - by, old[2] + by, old[3] + by], box);
        group = near && began - last < TOGETHER_MS && before.length < 24 ? [...before, item] : [item];
        last = now;
        clearTimeout(timer);
        timer = setTimeout(look, REST_MS);
    };

    /* ---------- "Tidy" for chosen ink ---------- */

    const panel = $('#tidy-panel');
    const isInk = (i) => i.type === 'stroke' && i.tool === 'pen';
    let chosen = [];

    function learn(from, text) {
        own = [...own.filter((s) => s.text !== text), ...own.filter((s) => s.text === text).slice(-3), { text, points: cloud(from.map((i) => i.points)), strokes: from.length }].slice(-240);
        try {
            localStorage.setItem(HAND, JSON.stringify(own));
        } catch {
            // No room or private mode: known until the page closes.
        }
    }

    const symbolButton = (text, first) => {
        const b = el('button', 'tidy__symbol', text);
        b.type = 'button';
        b.addEventListener('click', () => {
            const from = chosen;
            if (text !== first) learn(from, text);
            panel.hidden = true;
            change(from, symbolItem(from, text), true);
            say(text === first ? 'Done. Undo brings your drawing back.' : `Done. The studio will know your ${text} next time.`);
        });
        return b;
    };

    $('#select-tidy').addEventListener('click', async () => {
        chosen = (input.selection?.items || []).filter(isInk);
        if (chosen.length === 0) return;
        const from = chosen;
        const { shapes, symbols } = await recogniser.ask({ strokes: from.map((i) => i.points.map((p) => [p[0], p[1]])), own });
        $('#tidy-shapes').replaceChildren(...shapes.map((s) => {
            const b = el('button', 'btn btn--small', s.ask.replace(/\?$/, ''));
            b.type = 'button';
            b.addEventListener('click', () => {
                panel.hidden = true;
                change(from, shapeItem(from, s), true);
            });
            return b;
        }));
        $('#tidy-none').hidden = shapes.length > 0;
        $('#tidy-symbols').replaceChildren(...symbols.map((s) => symbolButton(s.text, symbols[0].text)));
        $('#tidy-all').replaceChildren(...ALL.map((t) => symbolButton(t, symbols[0]?.text)));
        $('#tidy-write').hidden = symbols.length === 0;
        $('#tidy-forget').hidden = own.length === 0;
        panel.hidden = false;
        panel.querySelector('button').focus();
    });
    $('#tidy-forget').addEventListener('click', () => {
        own = [];
        localStorage.removeItem(HAND);
        $('#tidy-forget').hidden = true;
        say('The studio has forgotten your samples.');
    });
    panel.querySelector('[data-close]').addEventListener('click', () => { panel.hidden = true; });

    const rawOf = (selection) => {
        const [item] = selection?.items || [];
        if (selection?.items.length !== 1 || !item.raw) return [];
        const raw = input.state.strokes.filter((s) => item.raw.includes(s.id));
        return raw.length === item.raw.length ? raw : [];
    };
    $('#select-raw').addEventListener('click', () => {
        const raw = rawOf(input.selection);
        if (raw.length === 0) return;
        const copies = raw.map((i) => ({ ...i, id: newId(), t: input.now, points: i.points.map(([x, y, p]) => [x, y, p, input.now]) }));
        input.swap(input.selection.ids, copies);
        input.select(copies);
    });

    /** Which buttons the bar of the selection shows. */
    return {
        onSelect(selection) {
            $('#select-tidy').hidden = !selection?.items.some(isInk);
            $('#select-raw').hidden = rawOf(selection).length === 0;
            if (!selection) panel.hidden = true;
        },
    };
}
