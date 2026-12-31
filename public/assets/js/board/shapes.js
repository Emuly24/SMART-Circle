/**
 * Which tidy shape did the hand mean? Geometry only, no model: every candidate is fitted to the ink and the closest,
 * simplest one wins. Pure, so it runs in a worker and in tests.
 *
 * Input: strokes, each a list of [x, y] in page units. Output: suggestions, best first:
 *   { name, ask, score, paths, labels? }
 */

const dist = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1]);
const deg = (r) => (r * 180) / Math.PI;
const rad = (d) => (d * Math.PI) / 180;
const r1 = (v) => Math.round(v * 10) / 10;
const tidy = (paths) => paths.map((p) => p.map(([x, y]) => [r1(x), r1(y)]));
const length = (pts) => pts.reduce((s, p, i) => (i ? s + dist(p, pts[i - 1]) : 0), 0);
const mean = (list) => list.reduce((s, v) => s + v, 0) / (list.length || 1);

/** Smaller than this it is a letter, not a diagram. */
const SMALL = 80;

export function resample(pts, n) {
    const total = length(pts);
    if (total === 0) return Array.from({ length: n }, () => pts[0].slice(0, 2));
    const step = total / (n - 1);
    const out = [pts[0].slice(0, 2)];
    let walked = 0;
    let from = pts[0];
    for (let i = 1; i < pts.length && out.length < n;) {
        const d = dist(from, pts[i]);
        if (walked + d >= step && d > 0) {
            const k = (step - walked) / d;
            from = [from[0] + (pts[i][0] - from[0]) * k, from[1] + (pts[i][1] - from[1]) * k];
            out.push(from);
            walked = 0;
        } else {
            walked += d;
            from = pts[i];
            i++;
        }
    }
    while (out.length < n) out.push(pts[pts.length - 1].slice(0, 2));

    return out;
}

export function box(pts) {
    const xs = pts.map((p) => p[0]);
    const ys = pts.map((p) => p[1]);
    const [l, t, r, b] = [Math.min(...xs), Math.min(...ys), Math.max(...xs), Math.max(...ys)];
    return { l, t, r, b, w: r - l, h: b - t, d: Math.hypot(r - l, b - t), cx: (l + r) / 2, cy: (t + b) / 2 };
}

function toSegment(p, a, b) {
    const dx = b[0] - a[0];
    const dy = b[1] - a[1];
    const len = dx * dx + dy * dy;
    const t = len === 0 ? 0 : Math.max(0, Math.min(1, ((p[0] - a[0]) * dx + (p[1] - a[1]) * dy) / len));
    return Math.hypot(p[0] - a[0] - t * dx, p[1] - a[1] - t * dy);
}
const toPath = (p, path) => {
    let best = Infinity;
    for (let i = 1; i < path.length; i++) best = Math.min(best, toSegment(p, path[i - 1], path[i]));
    return best;
};
/** How far ink and outline are from each other on average, as a share of the size. Both ways: nothing missing, nothing over. */
const misfit = (ink, path, d) => Math.max(mean(ink.map((p) => toPath(p, path))), mean(resample(path, 48).map((p) => toPath(p, ink)))) / d;

/** The corners of a line drawn by hand. */
export function corners(pts, tolerance) {
    const keep = [0, pts.length - 1];
    const split = (a, b) => {
        let far = tolerance;
        let at = -1;
        for (let i = a + 1; i < b; i++) {
            const d = toSegment(pts[i], pts[a], pts[b]);
            if (d > far) {
                far = d;
                at = i;
            }
        }
        if (at > 0) {
            keep.push(at);
            split(a, at);
            split(at, b);
        }
    };
    split(0, pts.length - 1);

    return keep.sort((a, b) => a - b).map((i) => pts[i]);
}

/** The angle at b, 0 to 180. */
const angleAt = (a, b, c) => {
    const d = Math.abs(Math.atan2(a[1] - b[1], a[0] - b[0]) - Math.atan2(c[1] - b[1], c[0] - b[0]));
    return deg(Math.min(d, 2 * Math.PI - d));
};
const heading = (a, b) => deg(Math.atan2(b[1] - a[1], b[0] - a[0]));
/** Difference of two directions, sense ignored: 0 to 90. */
const slant = (a, b) => {
    const d = Math.abs(a - b) % 180;
    return Math.min(d, 180 - d);
};

/** Corners of a closed line, without the ones that hardly turn, and with the side through the start straightened. */
function closedCorners(pts, tolerance) {
    let list = corners(pts, tolerance).slice(0, -1);
    for (let changed = true; changed && list.length > 3;) {
        changed = false;
        for (let i = 0; i < list.length && list.length > 3; i++) {
            const a = list[(i + list.length - 1) % list.length];
            const c = list[(i + 1) % list.length];
            if (angleAt(a, list[i], c) > 156 || dist(a, list[i]) < tolerance * 2.2) {
                list = list.filter((_, k) => k !== i);
                changed = true;
                break;
            }
        }
    }

    return list;
}

const ring = (cx, cy, a, b, turn = 0, from = 0, to = 360, n = 48) => Array.from({ length: n + 1 }, (_, i) => {
    const t = rad(from + ((to - from) * i) / n);
    const [x, y] = [a * Math.cos(t), b * Math.sin(t)];
    const c = Math.cos(turn);
    const s = Math.sin(turn);
    return [cx + x * c - y * s, cy + x * s + y * c];
});
const close = (pts) => [...pts, pts[0]];
const head = (tip, from, size) => {
    const a = Math.atan2(tip[1] - from[1], tip[0] - from[0]);
    return [0.45, -0.45].map((d) => [tip[0] - size * Math.cos(a + d), tip[1] - size * Math.sin(a + d)]);
};
const headed = (tip, from, size) => {
    const [a, b] = head(tip, from, size);
    return [a, tip, b];
};

/** Level, upright or 45 degrees when nearly so. */
function straight(a, b) {
    const len = dist(a, b);
    const at = heading(a, b);
    const near = Math.round(at / 45) * 45;
    if (Math.abs(at - near) > 7) return [a, b];
    const m = [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2];
    const v = [(Math.cos(rad(near)) * len) / 2, (Math.sin(rad(near)) * len) / 2];

    return [[m[0] - v[0], m[1] - v[1]], [m[0] + v[0], m[1] + v[1]]];
}

/** Turns a polygon a little, so that its flattest side lies level (or stands upright). */
function level(pts, sides = pts.length) {
    let best = null;
    for (let i = 0; i < sides; i++) {
        const at = heading(pts[i], pts[(i + 1) % pts.length]);
        const off = at - Math.round(at / 90) * 90;
        if (Math.abs(off) < 9 && (best === null || Math.abs(off) < Math.abs(best))) best = off;
    }
    if (!best) return pts;
    const c = [mean(pts.map((p) => p[0])), mean(pts.map((p) => p[1]))];
    const [cos, sin] = [Math.cos(rad(-best)), Math.sin(rad(-best))];

    return pts.map(([x, y]) => [c[0] + (x - c[0]) * cos - (y - c[1]) * sin, c[1] + (x - c[0]) * sin + (y - c[1]) * cos]);
}

const isLine = (pts) => {
    const chord = dist(pts[0], pts[pts.length - 1]);
    // On a short tick the shake of the hand counts for more.
    return chord > 0 && (chord < 60 || length(pts) < chord * 1.18) && Math.max(...pts.map((p) => toSegment(p, pts[0], pts[pts.length - 1]))) < Math.max(chord * 0.06, 4);
};

/* ---------- Closed shapes ---------- */

const POLYGONS = { 5: 'pentagon', 6: 'hexagon', 7: 'heptagon', 8: 'octagon' };
const rightMark = (a, b, c, s) => {
    const to = (p) => [(p[0] - b[0]) / dist(p, b), (p[1] - b[1]) / dist(p, b)];
    const [u, v] = [to(a), to(c)];
    return [[b[0] + u[0] * s, b[1] + u[1] * s], [b[0] + (u[0] + v[0]) * s, b[1] + (u[1] + v[1]) * s], [b[0] + v[0] * s, b[1] + v[1] * s]];
};

function triangle(raw) {
    const p = level(raw);
    const angles = p.map((q, i) => angleAt(p[(i + 2) % 3], q, p[(i + 1) % 3]));
    const right = angles.findIndex((a) => Math.abs(a - 90) < 7);
    if (right >= 0) {
        // The corner becomes exactly square: the shorter leg moves.
        const [b, a, c] = [p[right], p[(right + 2) % 3], p[(right + 1) % 3]];
        const u = heading(b, a);
        const side = Math.sign((a[0] - b[0]) * (c[1] - b[1]) - (a[1] - b[1]) * (c[0] - b[0])) || 1;
        const len = dist(b, c);
        const c2 = [b[0] + len * Math.cos(rad(u + 90 * side)), b[1] + len * Math.sin(rad(u + 90 * side))];
        return { name: 'right-triangle', ask: 'Right-angled triangle?', paths: [close([a, b, c2]), rightMark(a, b, c2, Math.min(dist(a, b), len) * 0.13)] };
    }
    if (angles.every((a) => Math.abs(a - 60) < 8)) {
        const c = [mean(p.map((q) => q[0])), mean(p.map((q) => q[1]))];
        const size = mean(p.map((q) => dist(q, c)));
        const at = heading(c, p[0]);
        return { name: 'equilateral-triangle', ask: 'Equilateral triangle?', paths: [close(level([0, 120, 240].map((d) => [c[0] + size * Math.cos(rad(at + d)), c[1] + size * Math.sin(rad(at + d))])))] };
    }

    return { name: 'triangle', ask: 'Tidy triangle?', paths: [close(p)] };
}

function fourSides(raw) {
    const p = level(raw);
    const side = p.map((q, i) => dist(q, p[(i + 1) % 4]));
    const angles = p.map((q, i) => angleAt(p[(i + 3) % 4], q, p[(i + 1) % 4]));
    const same = (a, b, k) => Math.abs(a - b) < Math.max(a, b) * k;
    const c = [mean(p.map((q) => q[0])), mean(p.map((q) => q[1]))];
    if (angles.every((a) => Math.abs(a - 90) < 15)) {
        const w = (side[0] + side[2]) / 2;
        const h = (side[1] + side[3]) / 2;
        const square = same(w, h, 0.13);
        const at = Math.atan2(p[1][1] - p[0][1] + p[2][1] - p[3][1], p[1][0] - p[0][0] + p[2][0] - p[3][0]);
        const [a, b] = square ? [(w + h) / 4, (w + h) / 4] : [w / 2, h / 2];
        const at4 = Math.abs(deg(at) - Math.round(deg(at) / 90) * 90) < 9 ? rad(Math.round(deg(at) / 90) * 90) : at;
        const put = ([x, y]) => [c[0] + x * Math.cos(at4) - y * Math.sin(at4), c[1] + x * Math.sin(at4) + y * Math.cos(at4)];
        return { name: square ? 'square' : 'rectangle', ask: square ? 'Make a square?' : 'Make a rectangle?', paths: [close([[-a, -b], [a, -b], [a, b], [-a, b]].map(put))] };
    }
    const lean = (i, j) => slant(heading(p[i], p[(i + 1) % 4]), heading(p[j], p[(j + 1) % 4])) < 11;
    if (lean(0, 2) && lean(1, 3)) {
        // Half of each diagonal from the middle: exactly parallel sides.
        const u = [(p[0][0] - p[2][0]) / 2, (p[0][1] - p[2][1]) / 2];
        const v = [(p[1][0] - p[3][0]) / 2, (p[1][1] - p[3][1]) / 2];
        const rhombus = same(side[0] + side[2], side[1] + side[3], 0.12);
        return { name: rhombus ? 'rhombus' : 'parallelogram', ask: rhombus ? 'Make a rhombus?' : 'Make a parallelogram?', paths: [close([[c[0] + u[0], c[1] + u[1]], [c[0] + v[0], c[1] + v[1]], [c[0] - u[0], c[1] - u[1]], [c[0] - v[0], c[1] - v[1]]])] };
    }
    if (lean(0, 2) || lean(1, 3)) {
        const k = lean(0, 2) ? 0 : 1;
        // The other parallel side is turned about its middle to match.
        const at = rad(heading(p[k], p[(k + 1) % 4]));
        const [i, j] = [(k + 2) % 4, (k + 3) % 4];
        const m = [(p[i][0] + p[j][0]) / 2, (p[i][1] + p[j][1]) / 2];
        const half = dist(p[i], p[j]) / 2;
        const q = p.slice();
        q[i] = [m[0] + half * Math.cos(at), m[1] + half * Math.sin(at)];
        q[j] = [m[0] - half * Math.cos(at), m[1] - half * Math.sin(at)];
        return { name: 'trapezium', ask: 'Make a trapezium?', paths: [close(q)] };
    }

    return { name: 'quadrilateral', ask: 'Straighten the sides?', paths: [close(p)] };
}

function manySides(p) {
    const n = p.length;
    const c = [mean(p.map((q) => q[0])), mean(p.map((q) => q[1]))];
    const radii = p.map((q) => dist(q, c));
    const size = mean(radii);
    const sides = p.map((q, i) => dist(q, p[(i + 1) % n]));
    if (radii.every((r) => Math.abs(r - size) < size * 0.2) && sides.every((s) => Math.abs(s - mean(sides)) < mean(sides) * 0.32)) {
        const at = heading(c, p[0]);
        const turn = Math.sign((p[1][0] - p[0][0]) * (c[1] - p[0][1]) - (p[1][1] - p[0][1]) * (c[0] - p[0][0])) || 1;
        return { name: POLYGONS[n], ask: `Make a regular ${POLYGONS[n]}?`, paths: [close(level(p.map((_, i) => [c[0] + size * Math.cos(rad(at + (turn * 360 * i) / n)), c[1] + size * Math.sin(rad(at + (turn * 360 * i) / n))])))] };
    }

    return { name: 'polygon', ask: 'Straighten the sides?', paths: [close(p)] };
}

function closedShape(pts) {
    const b = box(pts);
    if (Math.min(b.w, b.h) < b.d * 0.08) return [];
    const loop = close(pts);
    const ink = resample(loop, 72);
    const found = [];

    // Circle or oval: the direction of the longest axis, then the size along and across it.
    const c = [mean(ink.map((p) => p[0])), mean(ink.map((p) => p[1]))];
    const [xx, yy, xy] = [mean(ink.map((p) => (p[0] - c[0]) ** 2)), mean(ink.map((p) => (p[1] - c[1]) ** 2)), mean(ink.map((p) => (p[0] - c[0]) * (p[1] - c[1])))];
    let turn = Math.atan2(2 * xy, xx - yy) / 2;
    if (Math.abs(deg(turn) - Math.round(deg(turn) / 90) * 90) < 10) turn = rad(Math.round(deg(turn) / 90) * 90);
    const along = ink.map((p) => (p[0] - c[0]) * Math.cos(turn) + (p[1] - c[1]) * Math.sin(turn));
    const across = ink.map((p) => -(p[0] - c[0]) * Math.sin(turn) + (p[1] - c[1]) * Math.cos(turn));
    const mid = [(Math.max(...along) + Math.min(...along)) / 2, (Math.max(...across) + Math.min(...across)) / 2];
    const centre = [c[0] + mid[0] * Math.cos(turn) - mid[1] * Math.sin(turn), c[1] + mid[0] * Math.sin(turn) + mid[1] * Math.cos(turn)];
    let ra = (Math.max(...along) - Math.min(...along)) / 2;
    let rb = (Math.max(...across) - Math.min(...across)) / 2;
    const round = Math.abs(ra - rb) < Math.max(ra, rb) * 0.14;
    if (round) ra = rb = (ra + rb) / 2;
    const oval = ring(...centre, ra, rb, turn);
    found.push({ name: round ? 'circle' : 'ellipse', ask: round ? 'Make a circle?' : 'Make an oval?', paths: [oval], error: misfit(ink, oval, b.d) });

    // Straight sides.
    for (const tolerance of [0.05, 0.075]) {
        const p = closedCorners(loop, b.d * tolerance);
        const shape = p.length === 3 ? triangle(p) : p.length === 4 ? fourSides(p) : POLYGONS[p.length] ? manySides(p) : null;
        if (!shape || found.some((f) => f.name === shape.name)) continue;
        // Free-form sides are likelier an accident than a circle or a known shape.
        found.push({ ...shape, error: misfit(ink, shape.paths[0], b.d) + p.length * 0.0012 + (['quadrilateral', 'polygon'].includes(shape.name) ? 0.012 : 0) });
    }

    // A box with round corners.
    const corner = Math.min(b.w, b.h) * 0.24;
    if (corner > 14) {
        const { l, t, r, b: low } = b;
        const soft = [[r - corner, t + corner, -90], [r - corner, low - corner, 0], [l + corner, low - corner, 90], [l + corner, t + corner, 180]]
            .flatMap(([x, y, from]) => ring(x, y, corner, corner, 0, from, from + 90, 8));
        found.push({ name: 'rounded-rectangle', ask: 'Make a box with round corners?', paths: [close(soft)], error: misfit(ink, close(soft), b.d) + 0.008 });
    }

    return found.filter((f) => f.error < 0.05);
}

/* ---------- Open lines ---------- */

/** A circle through points: [cx, cy, r]. */
function circleFit(pts) {
    const mx = mean(pts.map((p) => p[0]));
    const my = mean(pts.map((p) => p[1]));
    let [suu, svv, suv, suuu, svvv, suvv, svuu] = [0, 0, 0, 0, 0, 0, 0];
    for (const [x, y] of pts) {
        const [u, v] = [x - mx, y - my];
        suu += u * u; svv += v * v; suv += u * v; suuu += u ** 3; svvv += v ** 3; suvv += u * v * v; svuu += v * u * u;
    }
    const det = 2 * (suu * svv - suv * suv);
    if (Math.abs(det) < 1e-6) return null;
    const uc = (svv * (suuu + suvv) - suv * (svvv + svuu)) / det;
    const vc = (suu * (svvv + svuu) - suv * (suuu + suvv)) / det;

    return [uc + mx, vc + my, Math.sqrt(uc * uc + vc * vc + (suu + svv) / pts.length)];
}

const arrowPaths = (path, both) => {
    const size = Math.min(34, Math.max(16, length(path) * 0.16));
    const back = (p, end) => p.find((q) => dist(q, end) > size * 0.7) || p[p.length - 1];
    const tip = path[path.length - 1];
    const out = [path, headed(tip, back([...path].reverse(), tip), size)];
    if (both) out.push(headed(path[0], back(path, path[0]), size));

    return out;
};

/** The angle between two rays from one point, with its size written in. */
export function angleShape(a, b, c) {
    const size = Math.round(angleAt(a, b, c));
    const s = Math.min(dist(a, b), dist(b, c));
    const from = heading(b, a);
    let sweep = heading(b, c) - from;
    sweep = ((sweep + 540) % 360) - 180;
    const reach = Math.min(70, s * 0.3);
    const middle = rad(from + sweep / 2);
    const away = reach + (size < 35 ? 46 : 30);
    const square = Math.abs(size - 90) <= 3;

    return {
        name: 'angle', ask: square ? 'Right angle?' : `Angle of ${size}°?`,
        paths: [[a, b, c], square ? rightMark(a, b, c, reach * 0.7) : ring(b[0], b[1], reach, reach, 0, from, from + sweep, 20)],
        labels: [{ x: r1(b[0] + away * Math.cos(middle)), y: r1(b[1] + away * Math.sin(middle)), text: `${square ? 90 : size}°`, size: 30 }],
    };
}

function openShape(raw) {
    const pts = resample(raw, 72);
    const b = box(pts);
    const [first, last] = [pts[0], pts[pts.length - 1]];
    if (isLine(pts)) return b.d < 110 ? [] : [{ name: 'line', ask: 'Straighten?', paths: [straight(first, last)], error: 0.004 }];

    const found = [];
    const p = corners(pts, b.d * 0.05);
    // An arrow in one go: a long line, then a short turn back on one or both sides of the tip.
    if (p.length >= 3 && p.length <= 6) {
        const shaft = dist(p[0], p[1]);
        const rest = p.slice(1);
        if (rest.length >= 2 && rest.every((q) => dist(q, p[1]) < shaft * 0.42) && angleAt(p[0], p[1], p[2]) < 65 && isLine([p[0], p[1]])) {
            found.push({ name: 'arrow', ask: 'Make an arrow?', paths: arrowPaths(straight(p[0], p[1]), false), error: 0.006 });
        }
    }
    const polyline = misfit(pts, p, b.d);
    const [cx, cy, r] = circleFit(pts) || [0, 0, Infinity];
    if (r < b.d * 3) {
        const off = mean(pts.map((q) => Math.abs(dist(q, [cx, cy]) - r))) / b.d;
        const from = heading([cx, cy], first);
        let sweep = 0;
        for (let i = 1; i < pts.length; i++) sweep += ((heading([cx, cy], pts[i]) - heading([cx, cy], pts[i - 1]) + 540) % 360) - 180;
        if (off < 0.022 && Math.abs(sweep) > 35) found.push({ name: 'arc', ask: 'Make an arc?', paths: [ring(cx, cy, r, r, 0, from, from + sweep, 36)], error: off + 0.004 });
    }
    if (p.length === 3 && Math.min(dist(p[0], p[1]), dist(p[1], p[2])) > b.d * 0.25 && polyline < 0.02) {
        found.push({ ...angleShape(...p), error: polyline + 0.004 });
        const right = Math.abs(angleAt(...p) - 90) < 12;
        const [up, along] = Math.abs(p[0][0] - p[1][0]) < Math.abs(p[2][0] - p[1][0]) ? [p[0], p[2]] : [p[2], p[0]];
        if (right && Math.abs(up[0] - p[1][0]) < b.w * 0.15 && up[1] < p[1][1] && along[0] > p[1][0] && b.d > 260) found.push({ ...axes([p[1][0], p[1][1]], 0, b.w, b.h, 0), error: polyline + 0.002 });
        // Down (or up) on the left and along the top: the house of a long division.
        const corner = p[1];
        if (right && Math.abs(up[0] - corner[0]) < b.w * 0.3 && up[1] > corner[1] && along[0] > corner[0] && b.w > b.h) found.push({ ...house(corner, b.w, b.h), error: polyline + 0.001 });
    }
    if (p.length >= 3 && p.length <= 8 && polyline < 0.02) found.push({ name: 'polyline', ask: 'Straighten the lines?', paths: [p], error: polyline + 0.006 + p.length * 0.001 });

    return found.filter((f) => f.error < 0.04);
}

/* ---------- Shapes of several strokes ---------- */

/** Coordinate axes with arrows. `left` and `down` are how far they go past the origin. */
function axes(origin, left, right, up, down) {
    const [x, y] = origin;
    const s = 20;
    return {
        name: 'axes', ask: 'Make axes?',
        paths: [[[x - left, y], [x + right, y]], headed([x + right, y], [x, y], s), [[x, y + down], [x, y - up]], headed([x, y - up], [x, y], s)],
        labels: [{ x: r1(x + right + 22), y: r1(y + 4), text: 'x', size: 30 }, { x: r1(x), y: r1(y - up - 24), text: 'y', size: 30 }, { x: r1(x - 18), y: r1(y + 22), text: '0', size: 24 }],
    };
}

/** The long-division bracket: divisor outside on the left, the number to divide inside. */
export function house([x, y], w, h) {
    const bend = Math.min(h * 0.22, 26);
    const curve = Array.from({ length: 17 }, (_, i) => [x + bend * Math.sin((Math.PI * i) / 16) - bend * 0.1, y + (h * (16 - i)) / 16]);
    return { name: 'division', ask: 'Long-division bracket?', paths: [[...curve, [x, y], [x + w, y]]] };
}

const lineOf = (pts) => ({ a: pts[0], b: pts[pts.length - 1], len: dist(pts[0], pts[pts.length - 1]), at: heading(pts[0], pts[pts.length - 1]) });
const flat = (l) => slant(l.at, 0) < 14;
const upright = (l) => slant(l.at, 90) < (l.len < 60 ? 28 : 14);

function together(strokes) {
    const all = strokes.flat();
    const b = box(all);
    const lines = strokes.map((s) => (isLine(s) ? lineOf(s) : null));
    const found = [];

    // Sides drawn one by one that meet at their ends.
    if (lines.every(Boolean) && strokes.length >= 2) {
        const left = lines.slice(1).map((l) => [l.a, l.b]);
        const path = [lines[0].a, lines[0].b];
        const near = b.d * 0.13;
        while (left.length) {
            const end = path[path.length - 1];
            const i = left.findIndex(([a, z]) => dist(a, end) < near || dist(z, end) < near);
            if (i < 0) break;
            const [[a, z]] = left.splice(i, 1);
            const [from, to] = dist(a, end) < near ? [a, z] : [z, a];
            path[path.length - 1] = [(from[0] + end[0]) / 2, (from[1] + end[1]) / 2];
            path.push(to);
        }
        if (left.length === 0 && path.length >= 4 && dist(path[0], path[path.length - 1]) < near) found.push(...closedShape(path.slice(0, -1).flatMap((p, i) => resample([p, path[i + 1]], 24).slice(0, -1))));
        if (left.length === 0 && path.length === 3) found.push(...openShape(path));
    }

    // Two long lines across each other, or a few that cross many.
    if (lines.every(Boolean)) {
        const level_ = lines.filter(flat);
        const standing = lines.filter(upright);
        if (level_.length === 1 && standing.length === 1 && strokes.length === 2 && b.d > 260) {
            const y = (level_[0].a[1] + level_[0].b[1]) / 2;
            const x = (standing[0].a[0] + standing[0].b[0]) / 2;
            const [l, r] = [Math.min(level_[0].a[0], level_[0].b[0]), Math.max(level_[0].a[0], level_[0].b[0])];
            const [t, low] = [Math.min(standing[0].a[1], standing[0].b[1]), Math.max(standing[0].a[1], standing[0].b[1])];
            if (x > l - 30 && x < r - (r - l) * 0.25 && y > t + (low - t) * 0.25 && y < low + 30) found.push({ ...axes([x, y], Math.max(0, x - l), r - x, y - t, Math.max(0, low - y)), error: 0.006 });
        }
        const ticks = standing.filter((s) => s.len < b.w * 0.2);
        if (level_.length === 1 && ticks.length === standing.length && ticks.length >= 3 && strokes.length === ticks.length + 1) {
            const y = (level_[0].a[1] + level_[0].b[1]) / 2;
            const xs = ticks.map((s) => (s.a[0] + s.b[0]) / 2).sort((m, n) => m - n);
            const gap = (xs[xs.length - 1] - xs[0]) / (xs.length - 1);
            if (ticks.every((s) => Math.min(s.a[1], s.b[1]) < y + 14 && Math.max(s.a[1], s.b[1]) > y - 14) && xs.every((x, i) => Math.abs(x - xs[0] - i * gap) < gap * 0.35)) {
                const [l, r] = [Math.min(b.l, xs[0] - gap * 0.6), Math.max(b.r, xs[xs.length - 1] + gap * 0.6)];
                found.push({
                    name: 'number-line', ask: 'Make a number line?', error: 0.004,
                    paths: [[[l, y], [r, y]], headed([r, y], [l, y], 16), headed([l, y], [r, y], 16), ...xs.map((_, i) => [[xs[0] + i * gap, y - 12], [xs[0] + i * gap, y + 12]])],
                    labels: xs.map((_, i) => ({ x: r1(xs[0] + i * gap), y: r1(y + 36), text: String(i), size: 26 })),
                });
            }
        }
        if (level_.length >= 2 && standing.length >= 2 && level_.length + standing.length === lines.length && lines.length >= 5
            && level_.every((s) => s.len > b.w * 0.7) && standing.every((s) => s.len > b.h * 0.7)) {
            const [rows, cols] = [level_.length - 1, standing.length - 1];
            found.push({
                name: 'grid', ask: 'Make an even grid?', error: 0.005,
                paths: [...level_.map((_, i) => [[b.l, b.t + (b.h * i) / rows], [b.r, b.t + (b.h * i) / rows]]), ...standing.map((_, i) => [[b.l + (b.w * i) / cols, b.t], [b.l + (b.w * i) / cols, b.b]])],
            });
        }
    }

    // A long line with short ones at an end: an arrow.
    const lengths = strokes.map(length);
    const main = lengths.indexOf(Math.max(...lengths));
    const others = strokes.filter((_, i) => i !== main);
    const arrowShaft = strokes[main];
    const shaft = isLine(arrowShaft) ? straight(arrowShaft[0], arrowShaft[arrowShaft.length - 1]) : openShape(arrowShaft).find((f) => ['arc', 'polyline'].includes(f.name))?.paths[0];
    if (shaft && others.length <= 4 && lengths[main] > 90) {
        const near = lengths[main] * 0.34;
        const ends = [shaft[0], shaft[shaft.length - 1]];
        const at = others.map((s) => ends.map((e) => s.every((p) => dist(p, e) < near) && Math.min(...s.map((p) => dist(p, e))) < near * 0.45));
        // The strokes of a head lie beside the line: one bent stroke, or two straight ones.
        const heads = [0, 1].map((e) => others.filter((s, i) => at[i][e]));
        const real = (list) => list.length === 2 || (list.length === 1 && !isLine(list[0]) && corners(resample(list[0], 32), box(list[0]).d * 0.12).length === 3);
        if (at.every(([p, q]) => p !== q) && heads.every((h) => h.length === 0 || real(h)) && heads.some((h) => h.length)) {
            const path = heads[1].length ? shaft : [...shaft].reverse();
            const both = heads[0].length > 0 && heads[1].length > 0;
            found.push({ name: both ? 'double-arrow' : 'arrow', ask: both ? 'Arrow both ways?' : 'Make an arrow?', paths: arrowPaths(path, both), error: 0.005 });
        }
    }

    // A curve or upright on the left end of a line along the top.
    if (strokes.length === 2) {
        const top = lines.findIndex((l) => l && flat(l));
        const side = strokes[1 - top];
        if (top >= 0) {
            const l = lines[top];
            const [x0, x1] = [Math.min(l.a[0], l.b[0]), Math.max(l.a[0], l.b[0])];
            const y = (l.a[1] + l.b[1]) / 2;
            const s = box(side);
            const upper = side[0][1] < side[side.length - 1][1] ? side[0] : side[side.length - 1];
            if (s.h > 35 && s.w < s.h * 0.45 && s.h < l.len && dist(upper, [x0, y]) < Math.max(24, s.h * 0.35) && s.t > y - s.h * 0.25 && length(side) < s.h * 1.5) found.push({ ...house([x0, y], x1 - x0, s.b - y), error: 0.003 });
        }
    }

    return found;
}

/**
 * @param {number[][][]} strokes
 * @returns {{name: string, ask: string, score: number, paths: number[][][], labels?: object[]}[]} at most four, best first
 */
export function recogniseShapes(strokes) {
    const all = strokes.filter((s) => s.length > 0).map((s) => s.map((p) => [p[0], p[1]]));
    if (all.length === 0 || all.length > 40) return [];
    const b = box(all.flat());
    if (b.d < SMALL) return [];
    let found;
    if (all.length === 1) {
        const [s] = all;
        const gap = dist(s[0], s[s.length - 1]);
        const total = length(s);
        // Nearly closed counts as closed; the pen often overshoots a little too.
        found = gap < Math.min(total * 0.16, b.d * 0.28) && total > b.d * 1.9 ? closedShape(resample(s, 120)) : openShape(s);
    } else {
        found = together(all.map((s) => (s.length > 1 ? resample(s, 48) : [s[0], s[0]])));
    }
    const seen = new Set();

    return found.sort((p, q) => p.error - q.error).filter((f) => !seen.has(f.name) && seen.add(f.name)).slice(0, 4)
        .map(({ error, ...f }) => ({ ...f, paths: tidy(f.paths), score: Math.round(Math.max(0, 1 - error / 0.06) * 100) / 100 }));
}
