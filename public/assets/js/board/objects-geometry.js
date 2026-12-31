/** Objects for angles, triangles, circles and graphs. See objects.js. */
import { angleOf, between, num, numbers, polar } from './kit.js';

const A = 'Mathematics · Angles';
const G = 'Mathematics · Geometry';
const T = 'Mathematics · Trigonometry and graphs';
const text = (id, label, value, hint = '') => ({ id, label, type: 'text', value, hint });
const number = (id, label, value, min, max, step = 1) => ({ id, label, type: 'number', value, min, max, step });
const choice = (id, label, value, options) => ({ id, label, type: 'choice', value, options });
const check = (id, label, value) => ({ id, label, type: 'check', value });
const rad = (d) => (d * Math.PI) / 180;
const deg = (r) => (r * 180) / Math.PI;
const d0 = (v) => `${num(v, 1)}°`;
const show = (on, label) => (on ? label : '');

export const angleName = (a) => (a <= 0 ? 'no turn' : a < 90 ? 'acute angle' : a === 90 ? 'right angle' : a < 180 ? 'obtuse angle' : a === 180 ? 'straight angle' : a < 360 ? 'reflex angle' : 'full turn');

function drawAngle(s, v) {
    const a = v.size;
    const [o, len] = [[0, 0], 230];
    s.line(o, [len, 0]);
    if (a % 360 !== 0) s.line(o, polar(0, 0, len, a));
    s.dot(0, 0, 4);
    const r = a > 180 ? 64 : 58;
    if (a > 0) s.angle(o, 0, a, v.label || d0(a), a === 90 ? 64 : r, 30);
    if (v.name) s.text(60, 58 + (a > 180 ? 200 : 0), angleName(a), 28);
    if (v.letters.trim()) {
        const [p, q, c] = v.letters.replace(/[\s,]/g, '');
        if (p) s.text(...polar(0, 0, len + 24, a), p, 28);
        if (q) s.text(...polar(0, 0, a > 180 ? 50 : 30, a / 2 + 180), q, 28);
        if (c) s.text(len + 26, a === 360 ? -26 : 0, c, 28);
    }
}

function drawOpposite(s, v) {
    const a = v.size;
    const t = a / 2;
    s.line(polar(0, 0, 230, t), polar(0, 0, 230, t + 180)).line(polar(0, 0, 230, -t), polar(0, 0, 230, 180 - t));
    s.angle([0, 0], -t, t, d0(a), 60, 28).angle([0, 0], 180 - t, 180 + t, show(v.all, d0(a)) || 'x', 60, 28);
    if (v.all) s.angle([0, 0], t, 180 - t, d0(180 - a), 40, 28).angle([0, 0], 180 + t, 360 - t, d0(180 - a), 40, 28);
}

function drawParallel(s, v) {
    const a = v.size;
    const h = 170;
    const dx = h / Math.tan(rad(a));
    const [p, q] = [[dx / 2, -h / 2], [-dx / 2, h / 2]];
    for (const y of [-h / 2, h / 2]) s.line([-300, y], [300, y]).midArrow([-300, y], [300, y], 16, 0.88);
    const out = 100 / Math.sin(rad(a));
    s.line(polar(...p, out, a), polar(...q, out, a + 180));
    const mark = (at, from, to, value) => s.angle(at, from, to, value, 44, 26);
    const second = show(v.answer, d0(v.kind === 'cointerior' ? 180 - a : a)) || 'x';
    if (v.kind === 'corresponding') { mark(p, 0, a, d0(a)); mark(q, 0, a, second); }
    if (v.kind === 'alternate') { mark(p, 180, 180 + a, d0(a)); mark(q, 0, a, second); }
    if (v.kind === 'cointerior') { mark(q, 0, a, d0(a)); mark(p, 180 + a, 360, second); }
}

function drawPolygon(s, v) {
    const n = Math.round(v.sides);
    const [inside, outside] = [180 - 360 / n, 360 / n];
    const r = 170;
    const at = (i) => polar(0, 0, r, 90 + 180 / n + (360 * i) / n);
    const p = Array.from({ length: n }, (_, i) => at(i));
    s.poly(...p);
    const turn = (a, b) => angleOf(...a, ...b);
    for (let i = 0; i < (v.all ? n : 1); i++) {
        const [o, prev, next] = [p[i], p[(i + n - 1) % n], p[(i + 1) % n]];
        s.angle(o, turn(o, next), turn(o, next) + inside, i ? '' : show(v.answers, d0(inside)) || 'i', 34, 24);
        const far = between(prev, o, 1.5);
        s.dash(o, far, 10, 7);
        s.angle(o, turn(prev, o), turn(prev, o) + outside, i ? '' : show(v.answers, d0(outside)) || 'e', 40, 24);
    }
}

function drawBearing(s, v) {
    const b = ((v.bearing % 360) + 360) % 360;
    const math = 90 - b;
    s.arrow([0, 0], [0, -210]).text(0, -232, 'N', 30);
    const to = polar(0, 0, v.length, math);
    s.arrow([0, 0], to).dot(0, 0, 5).text(...polar(0, 0, 32, 270 - b / 2), v.from, 28).text(...polar(0, 0, v.length + 28, math), v.to, 28);
    if (b > 0) s.arc(0, 0, 60, math, 90).text(...polar(0, 0, 100, 90 - b / 2), `${String(Math.round(b)).padStart(3, '0')}°`, 28);
    if (v.back) {
        const back = (b + 180) % 360;
        s.arrow(to, [to[0], to[1] - 150]).text(to[0], to[1] - 172, 'N', 26);
        s.arc(...to, 44, 90 - back, 90).text(...polar(...to, 84, 90 - back / 2), `${String(Math.round(back)).padStart(3, '0')}°`, 26);
    }
}

function drawElevation(s, v) {
    const a = v.angle;
    const w = 420;
    const h = Math.min(420, w * Math.tan(rad(a)));
    const up = v.kind === 'elevation';
    const eye = up ? [0, 0] : [0, -h];
    const thing = up ? [w, -h] : [w, 0];
    s.line([-40, 0], [w + 60, 0]).dash(eye, thing);
    s.line([w, 0], [w, up ? -h : -14]).line([0, 0], [0, up ? 0 : -h]);
    if (up) s.angle([w, 0], 90, 180, '', 32);
    else s.dash([0, -h], [w, -h]).angle([0, 0], 0, 90, '', 32);
    s.angle(eye, up ? 0 : -a, up ? a : 0, d0(a), 80, 28);
    s.text(...(up ? [-26, -26] : [0, -h - 28]), v.eye, 26).text(...(up ? [w, -h - 28] : [w + 12, -24]), v.thing, 26, up ? 'center' : 'left');
    const height = v.distance * Math.tan(rad(a));
    s.text(w / 2, 30, `${num(v.distance)} m`, 26).text(...(up ? [w + 16, -h / 2] : [-16, -h / 2]), v.answer ? `${num(height, 1)} m` : 'h', 26, up ? 'left' : 'right');
}

function drawCompass(s) {
    const names = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
    names.forEach((n, i) => {
        const a = 90 - i * 45;
        const r = i % 2 ? 100 : 150;
        s.line([0, 0], polar(0, 0, r, a)).line(polar(0, 0, 30, a + 22.5), polar(0, 0, r, a), polar(0, 0, 30, a - 22.5));
        s.text(...polar(0, 0, r + 34, a), n, i % 2 ? 24 : 32);
        s.text(...polar(0, 0, r + (i % 2 ? 72 : 88), a), `${String(i * 45).padStart(3, '0')}°`, 20);
    });
}

/* ---------- Triangles ---------- */

/** A right-angled triangle from two of: a (opposite A), b (next to A), c (longest), A in degrees. */
export function solveRight({ a = 0, b = 0, c = 0, A: angle = 0 }) {
    const known = [a, b, c, angle].filter((x) => x > 0).length;
    if (known < 2) throw new Error('Give two of the four: two sides, or one side and the angle.');
    if (known > 2) throw new Error('Give only two. Empty the others and they are worked out.');
    if (angle >= 90) throw new Error('The angle must be smaller than 90°.');
    if (c > 0 && (a >= c || b >= c)) throw new Error('The hypotenuse is the longest side.');
    if (!angle) {
        if (!c) c = Math.hypot(a, b);
        else if (!a) a = Math.sqrt(c * c - b * b);
        else b = Math.sqrt(c * c - a * a);
        return { a, b, c, A: deg(Math.atan2(a, b)) };
    }
    if (c) return { a: c * Math.sin(rad(angle)), b: c * Math.cos(rad(angle)), c, A: angle };
    if (a) return { a, b: a / Math.tan(rad(angle)), c: a / Math.sin(rad(angle)), A: angle };
    return { a: b * Math.tan(rad(angle)), b, c: b / Math.cos(rad(angle)), A: angle };
}
const given = (v) => ({ a: Number(v.a) || 0, b: Number(v.b) || 0, c: Number(v.c) || 0, A: Number(v.angle) || 0 });

function drawRight(s, v) {
    const put = given(v);
    const t = solveRight(put);
    const k = Math.min(420 / t.b, 320 / t.a);
    const [w, h] = [Math.max(90, t.b * k), Math.max(70, t.a * k)];
    const [A, C, B] = [[0, 0], [w, 0], [w, -h]];
    s.poly(A, C, B).angle(C, 90, 180, '', 34);
    const unit = v.unit.trim() ? ` ${v.unit.trim()}` : '';
    const value = (name, n, u) => (put[name] || v.answers ? `${num(n, 2)}${u}` : { a: 'a', b: 'b', c: 'c', A: 'A' }[name]);
    s.text(w / 2, 30, value('b', t.b, unit), 28).text(w + 14, -h / 2, value('a', t.a, unit), 28, 'left').text(w / 2 - 16, -h / 2 - 24, value('c', t.c, unit), 28, 'right');
    s.angle(A, 0, deg(Math.atan2(h, w)), (put.A || v.answers ? d0(t.A) : 'A'), 62, 26);
    s.text(-22, 10, 'A', 28).text(w + 20, 24, 'C', 28).text(w + 6, -h - 26, 'B', 28);
    if (v.answers) s.text(...polar(...B, 74, 270 - (90 - deg(Math.atan2(h, w))) / 2), `${num(90 - t.A, 1)}°`, 22);
}

function drawTriangleAngles(s, v) {
    const [a, b] = [v.a, v.b];
    if (a + b >= 178) throw new Error('Two angles of a triangle add up to less than 180°.');
    const w = 420;
    const h = (w * Math.sin(rad(a)) * Math.sin(rad(b))) / Math.sin(rad(a + b));
    const top = [h / Math.tan(rad(a)), -h];
    s.poly([0, 0], [w, 0], top).line([w, 0], [w + 150, 0]);
    s.angle([0, 0], 0, a, d0(a), 50, 26).angle([w, 0], 180 - b, 180, d0(b), 50, 26);
    s.angle(top, 180 + a, 360 - b, v.answers ? d0(180 - a - b) : 'x', 44, 26);
    s.angle([w, 0], 0, 180 - b, v.answers ? d0(180 - b) : 'y', 70, 26);
}

function drawSimilar(s, v) {
    const [a, b, c] = numbers(v.sides);
    if (!c || a + b <= c || a + c <= b || b + c <= a) throw new Error('Type three sides that make a triangle, for example 3, 4, 5.');
    const k = v.scale;
    const one = 300 / (a * Math.max(1, k));
    let x = 0;
    for (const f of [1, k]) {
        const [w, l, r] = [a * one * f, b * one * f, c * one * f];
        const px = (w * w + l * l - r * r) / (2 * w);
        const py = Math.sqrt(Math.max(0, l * l - px * px));
        const left = Math.min(0, px);
        const o = x - left;
        const [P, Q, R] = [[o, 0], [o + w, 0], [o + px, -py]];
        s.poly(P, Q, R);
        s.text(o + w / 2, 28, num(a * f), 26).text(...between(P, R).map((q) => q - 14), num(b * f), 26, 'right').text(...between(Q, R).map((q, i) => q + (i ? -14 : 14)), num(c * f), 26, 'left');
        const an = [angleOf(...P, ...R), 180 - angleOf(...Q, ...R)];
        s.angle(P, 0, an[0], '', 26).angle(Q, 180 - an[1], 180, '', 26).arc(...Q, 33, 180 - an[1], 180);
        x = Math.max(o + w, o + px) + 130;
    }
    s.text(x / 2 - 60, 76, `scale factor ${num(k)}`, 28);
}

/* ---------- Circles ---------- */

const THEOREMS = [['centre', 'Angle at the centre is twice'], ['segment', 'Angles in the same segment'], ['semicircle', 'Angle in a semicircle'], ['cyclic', 'Cyclic quadrilateral'], ['tangent', 'Tangent and radius'], ['alternate', 'Alternate segment'], ['tangents', 'Two tangents from a point']];
const WORDS = {
    centre: 'The angle at the centre is twice the angle at the circumference.', segment: 'Angles in the same segment are equal.', semicircle: 'The angle in a semicircle is 90°.',
    cyclic: 'Opposite angles of a cyclic quadrilateral add up to 180°.', tangent: 'A tangent meets the radius at 90°.', alternate: 'The angle between tangent and chord equals the angle in the other segment.', tangents: 'Tangents from one point are equal in length.',
};

function drawCircle(s, v) {
    const r = 180;
    const a = Math.min(v.angle, ['centre', 'segment', 'alternate', 'tangents'].includes(v.theorem) ? 80 : v.theorem === 'semicircle' ? 80 : 140);
    const x = (value, letter) => (v.answers ? d0(value) : letter);
    const p = (at) => polar(0, 0, r, at);
    const name = (at, t) => s.text(...polar(0, 0, r + 24, at), t, 26);
    const corner = (o, one, two, label, size = 40) => {
        let [from, to] = [angleOf(...o, ...one), angleOf(...o, ...two)];
        if ((to - from + 360) % 360 > 180) [from, to] = [to, from];
        s.angle(o, from, to < from ? to + 360 : to, label, size, 24);
    };
    s.circle(0, 0, r);
    if (['centre', 'segment'].includes(v.theorem)) {
        const [A, B] = [p(270 - a), p(270 + a)];
        const C = p(v.theorem === 'centre' ? 76 : 112);
        s.line(A, C, B);
        corner(C, A, B, d0(a));
        name(270 - a, 'A'); name(270 + a, 'B'); name(v.theorem === 'centre' ? 76 : 112, 'C');
        if (v.theorem === 'centre') {
            s.line(A, [0, 0], B).dot(0, 0, 5).text(-22, -16, 'O', 26);
            s.angle([0, 0], 270 - a, 270 + a, x(2 * a, 'x'), 34, 24);
        } else {
            s.line(A, p(58), B);
            corner(p(58), A, B, x(a, 'x'));
            name(58, 'D');
        }
    } else if (v.theorem === 'semicircle') {
        const C = p(2 * a);
        s.line(p(180), p(0)).line(p(180), C, p(0)).dot(0, 0, 5).text(0, 26, 'O', 26);
        corner(p(180), p(0), C, d0(a), 56);
        corner(C, p(180), p(0), v.answers ? '90°' : 'x', 44);
        name(180, 'A'); name(0, 'B'); name(2 * a, 'C');
    } else if (v.theorem === 'cyclic') {
        // The angle at A stands on the arc BCD of 2a.
        const spots = [90, 90 + (360 - 2 * a) * 0.55, 90 + (360 - 2 * a) * 0.55 + a, 90 + (360 - 2 * a) * 0.55 + 2 * a];
        const q = spots.map(p);
        s.poly(...q);
        q.forEach((_, i) => name(spots[i], 'ABCD'[i]));
        corner(q[0], q[1], q[3], d0(a));
        corner(q[2], q[1], q[3], x(180 - a, 'x'));
    } else if (v.theorem === 'tangent') {
        s.line([0, 0], p(270)).line([-240, r], [240, r]).dot(0, 0, 5).text(-24, 0, 'O', 26).text(0, r + 28, 'T', 26);
        s.angle([0, r], 0, 90, '', 44);
        if (v.answers) s.text(64, r - 44, '90°', 24);
    } else if (v.theorem === 'alternate') {
        const [B, C] = [p(270 + 2 * a), p(270 + 2 * a + (360 - 2 * a) * 0.55)];
        const F = p(270);
        s.line([-240, r], [240, r]).poly(F, B, C).text(0, r + 28, 'T', 26);
        corner(F, [240, r], B, d0(a), 54);
        corner(C, F, B, x(a, 'x'), 44);
    } else {
        // Half the angle between the tangents: a / 2.
        const far = r / Math.sin(rad(a / 2));
        const at = 90 - a / 2;
        const P = [Math.min(far, 640), 0];
        const [T1, T2] = [p(at), p(-at)];
        s.line(T1, P, T2).line(T1, [0, 0], T2).dot(0, 0, 5).text(-24, 0, 'O', 26).text(P[0] + 22, 0, 'P', 26);
        corner(T1, [0, 0], P, '', 40); corner(T2, [0, 0], P, '', 40);
        s.angle(P, 180 - a / 2, 180 + a / 2, d0(a), 60, 24);
        for (const t of [T1, T2]) {
            const m = between(t, P);
            const n = angleOf(...t, ...P) + 90;
            s.line(polar(...m, 12, n), polar(...m, 12, n + 180));
        }
        s.angle([0, 0], -at, at, x(180 - a, 'x'), 34, 24);
    }
    if (v.words) s.text(0, r + (['tangent', 'alternate'].includes(v.theorem) ? 74 : 66), WORDS[v.theorem], 26);
}

function drawUnitCircle(s, v) {
    const r = 200;
    const a = v.angle;
    s.arrow([-r - 50, 0], [r + 60, 0]).arrow([0, r + 50], [0, -r - 60]).circle(0, 0, r).text(r + 80, 0, 'x', 26).text(0, -r - 80, 'y', 26);
    const P = polar(0, 0, r, a);
    s.line([0, 0], P).dash([P[0], 0], P, 8, 6).dot(...P, 7);
    if (a % 360) s.angle([0, 0], 0, a, d0(a), 46, 24);
    const [c, n] = [Math.cos(rad(a)), Math.sin(rad(a))];
    s.text(...polar(0, 0, r + 30, a), `(${num(c, 2)}, ${num(n, 2)})`, 24, c < -0.01 ? 'right' : 'left');
    if (n >= 0) s.text(P[0] / 2, 24, 'cos θ', 22);
    else if (Math.abs(c) > 0.75) s.text(P[0] * 0.66, -22, 'cos θ', 22);
    else s.text(P[0] + (c < 0 ? -10 : 10), -22, 'cos θ', 22, c < 0 ? 'right' : 'left');       // the arc fills the space at the centre
    // Beside the upright line, where there is room: inside the circle when it is far out.
    const out = Math.abs(c) < 0.6 === c >= 0;
    s.text(P[0] + (out ? 10 : -10), P[1] / 2, 'sin θ', 22, out ? 'left' : 'right');
}

/* ---------- Graphs ---------- */

const curveOf = (v) => {
    const c = numbers(v.curve);
    if (c.length < 2 || c.length > 4) throw new Error('Type 2 to 4 numbers: for y = x² − 2x + 1 type 1, −2, 1.');
    const f = (x) => c.reduce((y, k) => y * x + k, 0);
    const g = (x) => c.slice(0, -1).reduce((y, k, i) => y * x + k * (c.length - 1 - i), 0);
    const name = c.map((k, i) => [k, c.length - 1 - i]).filter(([k]) => k).map(([k, p], i) => `${k < 0 ? (i ? ' − ' : '−') : i ? ' + ' : ''}${Math.abs(k) === 1 && p ? '' : num(Math.abs(k))}${p ? 'x' : ''}${p > 1 ? `^{${p}}` : ''}`).join('') || '0';
    return { f, g, name };
};

function plot(s, v, extra = []) {
    const { f, name } = curveOf(v);
    if (v.to <= v.from) throw new Error('The second x must be larger than the first.');
    const xs = Array.from({ length: 81 }, (_, i) => v.from + ((v.to - v.from) * i) / 80);
    const ys = [...xs.map(f), ...extra, 0];
    const [lo, hi] = [Math.min(...ys), Math.max(...ys)];
    const pad = (hi - lo || 1) * 0.06;
    const range = [lo < 0 ? lo - pad : 0, hi > 0 ? hi + pad : 0];
    const at = s.axes({ x: [Math.min(0, v.from), Math.max(0, v.to)], y: range, w: 520, h: 420, grid: v.grid });
    s.line(...xs.map((x) => at(x, f(x))));
    s.text(260, -92, `y = ${name}`, 30);
    return { at, range };
}

function drawTangent(s, v) {
    const { f, g } = curveOf(v);
    if (v.x < v.from || v.x > v.to) throw new Error('The point must lie on the part of the curve that is drawn.');
    const { at, range } = plot(s, v);
    const [y, m] = [f(v.x), g(v.x)];
    const ends = [Math.min(0, v.from), Math.max(0, v.to)].map((x) => {
        const line = y + m * (x - v.x);
        const inside = Math.min(range[1], Math.max(range[0], line));
        return inside === line || m === 0 ? [x, line] : [v.x + (inside - y) / m, inside];
    });
    s.line(at(...ends[0]), at(...ends[1])).dot(...at(v.x, y), 7);
    if (v.answers) s.text(260, 486, `gradient at x = ${num(v.x)}:  ${num(m)}`, 28);
}

function drawSlope(s, v) {
    const [a, b] = [numbers(v.first), numbers(v.second)];
    if (a.length !== 2 || b.length !== 2) throw new Error('Type each point as two numbers, for example 1, 2.');
    const range = (i) => {
        const [lo, hi] = [Math.min(0, a[i], b[i]), Math.max(0, a[i], b[i])];
        const pad = Math.max(1, Math.ceil((hi - lo) * 0.15));
        return [lo < 0 ? lo - pad : 0, hi + pad];
    };
    const at = s.axes({ x: range(0), y: range(1), w: 520, h: 400, grid: v.grid });
    const [P, Q, R] = [at(...a), at(...b), at(b[0], a[1])];
    s.line(between(P, Q, -0.15), between(P, Q, 1.15)).dash(P, R).dash(R, Q).dot(...P, 7).dot(...Q, 7);
    const [dx, dy] = [b[0] - a[0], b[1] - a[1]];
    const right = Q[0] > P[0] ? 1 : -1;
    s.text((P[0] + R[0]) / 2, P[1] + (dy >= 0 ? 24 : -24), num(dx), 26).text(R[0] + 14 * right, (R[1] + Q[1]) / 2, num(dy), 26, right > 0 ? 'left' : 'right');
    s.text(P[0] - 12 * right, P[1] + (dy >= 0 ? -26 : 26), `(${num(a[0])}, ${num(a[1])})`, 22, right > 0 ? 'right' : 'left').text(Q[0] - 12 * right, Q[1] + (dy >= 0 ? -22 : 22), `(${num(b[0])}, ${num(b[1])})`, 22, right > 0 ? 'right' : 'left');
    if (v.answers) s.text(260, 480, dx === 0 ? 'The line is upright: it has no gradient.' : `gradient = frac{${num(dy)}}{${num(dx)}} = ${num(dy / dx)}`, 30);
}

const curveFields = [text('curve', 'Numbers of the curve', '1, -2, -3', '1, -2, -3 is y = x² − 2x − 3'), number('from', 'x from', -2, -50, 50, 0.5), number('to', 'x to', 4, -50, 50, 0.5), check('grid', 'With a grid', true)];
const answers = check('answers', 'Show the answers', true);

export const GEOMETRY = {
    angle: { group: A, name: 'Angle of any size', fields: [number('size', 'Degrees', 50, 0, 360), text('label', 'Label (empty: the size)', ''), text('letters', 'Letters', 'ABC'), check('name', 'Write what kind it is', true)], draw: drawAngle, note: (v) => `This is ${['a', 'e', 'i', 'o', 'u'].includes(angleName(v.size)[0]) ? 'an' : 'a'} ${angleName(v.size)}.` },
    opposite: { group: A, name: 'Vertically opposite angles', fields: [number('size', 'Degrees', 50, 15, 165), check('all', 'Show all four', true)], draw: drawOpposite },
    parallels: { group: A, name: 'Parallel lines', fields: [choice('kind', 'Angles', 'alternate', [['alternate', 'Alternate'], ['corresponding', 'Corresponding'], ['cointerior', 'Co-interior (add up to 180°)']]), number('size', 'Degrees', 65, 30, 150), check('answer', 'Show both sizes', true)], draw: drawParallel },
    triangleangles: { group: A, name: 'Angles of a triangle', fields: [number('a', 'Left angle', 55, 10, 160), number('b', 'Right angle', 60, 10, 160), answers], draw: drawTriangleAngles, note: () => 'The outside angle equals the two far inside angles together.' },
    polygon: { group: A, name: 'Angles of a regular polygon', fields: [number('sides', 'Sides', 6, 3, 12), check('all', 'Mark every corner', false), answers], draw: drawPolygon, note: (v) => `All inside angles together: ${(Math.round(v.sides) - 2) * 180}°.` },
    bearing: { group: A, name: 'Bearing', fields: [number('bearing', 'Bearing', 60, 0, 360), text('from', 'From', 'A'), text('to', 'To', 'B'), number('length', 'Length', 260, 120, 500, 10), check('back', 'With the back bearing', false)], draw: drawBearing },
    elevation: { group: A, name: 'Elevation and depression', fields: [choice('kind', 'Angle of', 'elevation', [['elevation', 'Elevation (looking up)'], ['depression', 'Depression (looking down)']]), number('angle', 'Degrees', 35, 5, 70), number('distance', 'Distance along the ground (m)', 20, 0.1, 100000, 0.1), text('eye', 'Who looks', 'eye'), text('thing', 'At what', 'top of the tree'), check('answer', 'Show the height', false)], draw: drawElevation },
    compass: { group: A, name: 'Compass rose', fields: [], draw: drawCompass },
    righttriangle: {
        group: G, name: 'Right-angled triangle solver', fields: [text('a', 'Side a (opposite A)', '3', 'Fill in two; leave the others empty.'), text('b', 'Side b (next to A)', '4'), text('c', 'Side c (hypotenuse)', ''), text('angle', 'Angle A in degrees', ''), text('unit', 'Unit', 'cm'), answers],
        draw: drawRight, note: (v) => { const t = solveRight(given(v)); return `a = ${num(t.a)}, b = ${num(t.b)}, c = ${num(t.c)}, A = ${num(t.A, 1)}°, B = ${num(90 - t.A, 1)}°.`; },
    },
    similar: { group: G, name: 'Similar triangles', fields: [text('sides', 'Sides of the first', '4, 3, 3.5'), number('scale', 'Scale factor', 1.5, 0.2, 5, 0.1)], draw: drawSimilar },
    circletheorem: { group: G, name: 'Circle theorems', fields: [choice('theorem', 'Theorem', 'centre', THEOREMS), number('angle', 'Degrees', 50, 20, 140), answers, check('words', 'Write the theorem', true)], draw: drawCircle },
    unitcircle: { group: T, name: 'Unit circle', fields: [number('angle', 'Degrees', 40, 0, 360)], draw: drawUnitCircle },
    graph: { group: T, name: 'Graph of a function', fields: curveFields, draw: (s, v) => { plot(s, v); } },
    tangent: { group: T, name: 'Tangent to a curve', fields: [...curveFields, number('x', 'Touches at x =', 2, -50, 50, 0.5), answers], draw: drawTangent },
    slope: { group: T, name: 'Slope triangle', fields: [text('first', 'First point', '1, 2'), text('second', 'Second point', '5, 8'), check('grid', 'With a grid', true), answers], draw: drawSlope },
};
