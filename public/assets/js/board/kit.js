/**
 * What the ready-made objects are drawn with. Angles are in degrees as in a maths lesson: anticlockwise, 0 to the right.
 * Places are in page units, y downwards.
 */
import { layout, widthOf } from './formula.js';

const rad = (d) => (d * Math.PI) / 180;
export const polar = (x, y, r, a) => [x + r * Math.cos(rad(a)), y - r * Math.sin(rad(a))];
/** The direction from one point to another, 0 to 360. */
export const angleOf = (x0, y0, x1, y1) => ((Math.atan2(y0 - y1, x1 - x0) * 180) / Math.PI + 360) % 360;
export const between = (a, b, k = 0.5) => [a[0] + (b[0] - a[0]) * k, a[1] + (b[1] - a[1]) * k];
/** A number as a teacher writes it: at most `places` decimals, a real minus sign. */
export const num = (v, places = 2) => String(Number(v.toFixed(places))).replace(/^-0$/, '0').replace('-', '−');
/** Numbers typed by hand: "2, 3.5  4" → [2, 3.5, 4]. */
export const numbers = (text) => (String(text).replace(/−/g, '-').match(/-?\d+(\.\d+)?/g) || []).map(Number);
export const linesOf = (text) => String(text).split('\n').map((l) => l.trim()).filter(Boolean);

export class Sheet {
    constructor() {
        this.paths = [];
        this.labels = [];
        this.fills = [];
    }

    line(...pts) { this.paths.push(pts); return this; }
    poly(...pts) { return this.line(...pts, pts[0]); }
    box(x, y, w, h) { return this.poly([x, y], [x + w, y], [x + w, y + h], [x, y + h]); }
    arc(x, y, r, from = 0, to = 360, ry = r) { this.paths.push(Sheet.arcPoints(x, y, r, from, to, ry)); return this; }
    circle(x, y, r) { return this.arc(x, y, r); }
    dot(x, y, r = 5) { this.fills.push({ pts: Sheet.arcPoints(x, y, r), alpha: 1 }); return this; }
    ring(x, y, r = 8) { this.fills.push({ pts: Sheet.arcPoints(x, y, r), color: 'white', alpha: 1 }); return this.arc(x, y, r); }

    static arcPoints(x, y, r, from = 0, to = 360, ry = r) {
        const n = Math.max(3, Math.ceil((Math.abs(to - from) / 360) * (r > 60 ? 56 : 32)));
        return Array.from({ length: n + 1 }, (_, i) => {
            const a = rad(from + ((to - from) * i) / n);
            return [x + r * Math.cos(a), y - ry * Math.sin(a)];
        });
    }

    dash(a, b, on = 14, off = 10) {
        const len = Math.hypot(b[0] - a[0], b[1] - a[1]);
        for (let at = 0; at < len; at += on + off) this.line(between(a, b, at / len), between(a, b, Math.min(1, (at + on) / len)));
        return this;
    }

    /** The point of an arrow only. */
    head(from, to, size = 16) {
        const a = Math.atan2(to[1] - from[1], to[0] - from[0]);
        const side = (d) => [to[0] - size * Math.cos(a + d), to[1] - size * Math.sin(a + d)];
        return this.line(side(0.45), to, side(-0.45));
    }

    arrow(a, b, size = 16) { return this.line(a, b).head(a, b, size); }
    /** Arrow heads in the middle: a ray, or parallel lines. */
    midArrow(a, b, size = 14, at = 0.55) { return this.head(a, between(a, b, at), size); }

    fill(pts, color = '', alpha = 0.18) { this.fills.push({ pts, color, alpha }); return this; }

    text(x, y, text, size = 28, align = 'center') { this.write(x, y, text, size, align); return this; }

    /** Text or mathematics; its middle line at y. Returns its width. */
    write(x, y, text, size = 28, align = 'center') {
        const box = layout(text, size);
        box.put(this, align === 'center' ? x - box.w / 2 : align === 'right' ? x - box.w : x, y + size * 0.3);
        return box.w;
    }

    /** A name with a thin line to the thing it names. */
    tag(at, to, text, size = 24) {
        this.line(at, to);
        const right = to[0] >= at[0];
        this.text(to[0] + (right ? 8 : -8), to[1], text, size, right ? 'left' : 'right');
        return this;
    }

    /** The mark of an angle at p between two directions, with its label. */
    angle(p, from, to, label = '', r = 44, size = 24) {
        while (to < from) to += 360;
        if (Math.abs(to - from - 90) < 0.01) this.line(polar(...p, r * 0.6, from), polar(...polar(...p, r * 0.6, from), r * 0.6, to), polar(...p, r * 0.6, to));
        else this.arc(...p, r, from, to);
        if (label) this.text(...polar(...p, r + Math.max(18, widthOf(label, size) * 0.5 + 8) + (to - from < 30 ? 26 : 0), (from + to) / 2), label, size);
        return this;
    }

    /** Coordinate axes with numbers. Returns how a value becomes a place. */
    axes({ x = [0, 10], y = [0, 10], w = 460, h = 320, xName = 'x', yName = 'y', grid = false, ox = 0, oy = 0 }) {
        const [px, py] = [(v) => ox + ((v - x[0]) / (x[1] - x[0])) * w, (v) => oy + h - ((v - y[0]) / (y[1] - y[0])) * h];
        const [x0, y0] = [px(Math.min(Math.max(0, x[0]), x[1])), py(Math.min(Math.max(0, y[0]), y[1]))];
        const [sx, sy] = [niceStep((x[1] - x[0]) / 6), niceStep((y[1] - y[0]) / 5)];
        const ticks = ([a, b], s) => Array.from({ length: Math.floor((b - Math.ceil(a / s) * s) / s + 1e-6) + 1 }, (_, i) => (Math.ceil(a / s) + i) * s);
        for (const v of ticks(x, sx)) {
            if (grid) this.fill([[px(v) - 0.7, oy], [px(v) + 0.7, oy], [px(v) + 0.7, oy + h], [px(v) - 0.7, oy + h]], '', 0.25);
            if (Math.abs(v) < 1e-9 && y[0] < 0) continue;
            this.line([px(v), y0 - 6], [px(v), y0 + 6]).text(px(v), y0 + 24, num(v), 20);
        }
        for (const v of ticks(y, sy)) {
            if (grid) this.fill([[ox, py(v) - 0.7], [ox + w, py(v) - 0.7], [ox + w, py(v) + 0.7], [ox, py(v) + 0.7]], '', 0.25);
            if (Math.abs(v) < 1e-9) continue;
            this.line([x0 - 6, py(v)], [x0 + 6, py(v)]).text(x0 - 12, py(v), num(v), 20, 'right');
        }
        this.arrow([ox - (x[0] < 0 ? 16 : 0), y0], [ox + w + 26, y0]).arrow([x0, oy + h + (y[0] < 0 ? 16 : 0)], [x0, oy - 26]);
        this.text(ox + w + 34, y0, xName, 24, 'left');
        this.text(x0, oy - 44, yName, 24);
        return (a, b) => [px(a), py(b)];
    }

    extent() {
        const xs = [];
        const ys = [];
        for (const p of [...this.paths, ...this.fills.map((f) => f.pts)]) {
            for (const [x, y] of p) {
                xs.push(x);
                ys.push(y);
            }
        }
        for (const l of this.labels) {
            xs.push(l.x, l.x + widthOf(l.text, l.size));
            ys.push(l.y - l.size * 0.76, l.y + l.size * 0.22);
        }
        return xs.length ? [Math.min(...xs), Math.min(...ys), Math.max(...xs), Math.max(...ys)] : [0, 0, 1, 1];
    }
}

/** 1, 2 or 5 times a power of ten, not smaller than v. */
export function niceStep(v) {
    const p = 10 ** Math.floor(Math.log10(Math.max(v, 1e-9)));
    return [1, 2, 5, 10].map((k) => k * p).find((s) => s >= v - 1e-12);
}
