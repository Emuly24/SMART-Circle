/**
 * Geometry for the board: smoothing, thinning, bounds, moving and selecting. Pure functions, tested with node.
 * Points are [x, y, pressure, t]; a matrix is [a, b, c, d, e, f] as in canvas transforms.
 */

export const round1 = (v) => Math.round(v * 10) / 10;

/** 1€ filter (Casiez et al.): steadies a slow hand, adds no lag to a fast one. One per coordinate. */
export class OneEuro {
    constructor(minCutoff = 1.6, beta = 0.012) {
        this.minCutoff = minCutoff;
        this.beta = beta;
        this.last = null;
    }

    next(value, t) {
        if (this.last === null) {
            this.last = { raw: value, value, slope: 0, t };
            return value;
        }
        const dt = Math.max(1, t - this.last.t) / 1000;
        const mix = (cutoff) => 1 / (1 + 1 / (2 * Math.PI * cutoff * dt));
        const slope = this.last.slope + mix(1) * ((value - this.last.raw) / dt - this.last.slope);
        const smooth = this.last.value + mix(this.minCutoff + this.beta * Math.abs(slope)) * (value - this.last.value);
        this.last = { raw: value, value: smooth, slope, t };
        return smooth;
    }
}

/** Ramer-Douglas-Peucker: drops points that the curve does not need. Pressure changes are kept too. */
export function simplify(points, tolerance = 0.6) {
    if (points.length < 3) return points.slice();
    const keep = new Uint8Array(points.length);
    keep[0] = keep[points.length - 1] = 1;
    const todo = [[0, points.length - 1]];
    while (todo.length) {
        const [from, to] = todo.pop();
        let far = 0;
        let at = -1;
        for (let i = from + 1; i < to; i++) {
            const k = (i - from) / (to - from);
            const pressure = Math.abs(points[i][2] - (points[from][2] + (points[to][2] - points[from][2]) * k)) * 6;
            const d = Math.max(distToSegment(points[i][0], points[i][1], points[from][0], points[from][1], points[to][0], points[to][1]), pressure);
            if (d > far) {
                far = d;
                at = i;
            }
        }
        // A pause in the middle of a stroke is kept as well, or the replay would run ahead of the voice.
        if (at < 0 && to - from > 1) at = (from + to) >> 1;
        if (at > 0 && (far > tolerance || points[to][3] - points[from][3] > 400)) {
            keep[at] = 1;
            todo.push([from, at], [at, to]);
        }
    }
    return points.filter((_, i) => keep[i]);
}

export function distToSegment(px, py, ax, ay, bx, by) {
    const dx = bx - ax;
    const dy = by - ay;
    const len2 = dx * dx + dy * dy;
    const t = len2 === 0 ? 0 : Math.max(0, Math.min(1, ((px - ax) * dx + (py - ay) * dy) / len2));
    return Math.hypot(px - (ax + t * dx), py - (ay + t * dy));
}

/** Width of typed text in page units; about right without a canvas to measure on. */
export const textWidthOf = (item) => (item.em ? item.em * item.size : 0) || item.w || String(item.text).replace(/[\^_]\{?|\}|\\[A-Za-z]+/g, (m) => (m[0] === '\\' ? 'W' : '')).length * item.size * 0.55;

/** The corners and points that make up an item. */
export function outline(item) {
    if (item.type === 'text') {
        const w = textWidthOf(item);
        const left = item.align === 'center' ? -w / 2 : 0;
        const m = [Math.cos(item.rot || 0), Math.sin(item.rot || 0), -Math.sin(item.rot || 0), Math.cos(item.rot || 0), item.x, item.y];
        return [[left, -item.size], [left + w, -item.size], [left + w, item.size * 0.3], [left, item.size * 0.3]].map(([x, y]) => apply(m, x, y));
    }
    if (item.type === 'shape') {
        const labels = (item.labels || []).flatMap((l) => {
            // Labels of objects start at x and stand on y; those of ready-made shapes have their middle there.
            if (l.align === 'left') return [[l.x, l.y - l.size * 0.76], [l.x + String(l.text).length * l.size * 0.56, l.y + l.size * 0.22]];
            const w = Math.max(l.size, String(l.text).length * l.size * 0.6) / 2;
            return [[l.x - w, l.y - l.size / 2], [l.x + w, l.y + l.size / 2]];
        });
        return item.paths.flat().concat(labels);
    }
    return item.points || [];
}

/** [left, top, right, bottom] round some items, or null when there is nothing. */
export function bounds(items) {
    let box = null;
    for (const item of items) {
        const pad = item.type === 'text' ? 0 : (item.width || 0) / 2;
        for (const [x, y] of outline(item)) {
            box = box === null ? [x - pad, y - pad, x + pad, y + pad]
                : [Math.min(box[0], x - pad), Math.min(box[1], y - pad), Math.max(box[2], x + pad), Math.max(box[3], y + pad)];
        }
    }
    return box;
}

export const apply = (m, x, y) => [m[0] * x + m[2] * y + m[4], m[1] * x + m[3] * y + m[5]];
export const multiply = (a, b) => [
    a[0] * b[0] + a[2] * b[1], a[1] * b[0] + a[3] * b[1],
    a[0] * b[2] + a[2] * b[3], a[1] * b[2] + a[3] * b[3],
    a[0] * b[4] + a[2] * b[5] + a[4], a[1] * b[4] + a[3] * b[5] + a[5],
];
export const translate = (x, y) => [1, 0, 0, 1, x, y];
/** Scale and turn round a fixed point. */
export const spin = (cx, cy, k, angle) => {
    const c = Math.cos(angle) * k;
    const s = Math.sin(angle) * k;
    return [c, s, -s, c, cx - c * cx + s * cy, cy - s * cx - c * cy];
};

/** A copy of an item moved, scaled and turned. */
export function transformed(item, m, id, t) {
    const k = Math.hypot(m[0], m[1]);
    const at = (x, y) => apply(m, x, y).map(round1);
    const copy = { ...item, id, t };
    if (item.type === 'text') {
        [copy.x, copy.y] = at(item.x, item.y);
        copy.size = Math.max(8, round1(item.size * k));
        const rot = (item.rot || 0) + Math.atan2(m[1], m[0]);
        if (Math.abs(rot) > 0.001) copy.rot = Math.round(rot * 1000) / 1000;
        else delete copy.rot;
        copy.instant = true;
    } else if (item.type === 'shape') {
        copy.paths = item.paths.map((path) => path.map(([x, y]) => at(x, y)));
        copy.labels = (item.labels || []).map((l) => {
            const [x, y] = at(l.x, l.y);
            return { ...l, x, y, size: Math.max(8, round1(l.size * k)) };
        });
        if (item.fills) copy.fills = item.fills.map((f) => ({ ...f, pts: f.pts.map(([x, y]) => at(x, y)) }));
        copy.width = Math.max(1, round1(item.width * Math.sqrt(k)));
        if (item.object) copy.object = { ...item.object, m: multiply(m, item.object.m || [1, 0, 0, 1, 0, 0]).map((v) => Math.round(v * 1000) / 1000) };
    } else {
        // Ink that was moved is simply there: it is not written again letter by letter.
        copy.points = item.points.map(([x, y, p]) => [...at(x, y), p, t]);
        if (item.width) copy.width = Math.max(1, round1(item.width * k));
    }
    if (item.rubs) copy.rubs = item.rubs.map((r) => ({ width: round1(r.width * k), points: r.points.map(([x, y, p]) => [...at(x, y), p, 0]) }));
    return copy;
}

/** Point in polygon (even-odd). */
export function inside(polygon, x, y) {
    let odd = false;
    for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        const [xi, yi] = polygon[i];
        const [xj, yj] = polygon[j];
        if ((yi > y) !== (yj > y) && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi) odd = !odd;
    }
    return odd;
}

/** Most of the item lies inside the loop. */
export function caught(item, polygon) {
    const pts = outline(item);
    if (pts.length === 0) return false;
    const step = Math.max(1, Math.floor(pts.length / 60));
    let all = 0;
    let within = 0;
    for (let i = 0; i < pts.length; i += step) {
        all++;
        if (inside(polygon, pts[i][0], pts[i][1])) within++;
    }
    return within / all >= 0.6;
}

/** Two boxes [l, t, r, b] overlap. */
export const overlap = (a, b) => a !== null && b !== null && a[0] < b[2] && b[0] < a[2] && a[1] < b[3] && b[1] < a[3];
