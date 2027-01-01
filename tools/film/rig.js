/*
 * The people of the film, drawn with joints: they walk, sit, point, blink, look around and speak. Looks follow brand/characters.md.
 * Feet stand at 0,0; an adult is 250 high. Everything depends on the time alone, so every run gives the same pictures.
 */
export const C = {}; // colours, read from app.css by stage.js: C['fig-blue'], C.green …
export const TAU = Math.PI * 2;
export const clamp = (v, a = 0, b = 1) => Math.max(a, Math.min(b, v));
export const lerp = (a, b, t) => a + (b - a) * t;
export const ease = (t) => { t = clamp(t); return t * t * (3 - 2 * t); };
export const back = (t) => { t = clamp(t); const c = 1.4; return 1 + (c + 1) * (t - 1) ** 3 + c * (t - 1) ** 2; };
export const bounce = (t) => { t = clamp(t); return 1 - Math.cos(t * 9) * Math.exp(-t * 5); };
export const between = (t, a, b) => clamp((t - a) / (b - a || 1e-6));
/** up from a, down before b */
export const during = (t, a, b, d = .3) => ease(between(t, a, a + d)) * (1 - ease(between(t, b - d, b)));
export const rnd = (n) => { const s = Math.sin(n * 127.1 + 311.7) * 43758.5453; return s - Math.floor(s); };

/** Value of a track [[time, value], …] with soft starts and stops. */
export function track(keys, t, how = ease) {
    if (typeof keys === 'number') return keys;
    if (t <= keys[0][0]) return keys[0][1];
    for (let i = 1; i < keys.length; i++) if (t < keys[i][0]) return lerp(keys[i - 1][1], keys[i][1], how(between(t, keys[i - 1][0], keys[i][0])));
    return keys[keys.length - 1][1];
}

/** Everyone of Cast.php is added by film.js. These are classmates without a name. */
export const LOOKS = {
    mate1: { size: .94, skin: 2, hair: 'afro', top: 'uniform', color: 'green' },
    mate2: { size: .96, skin: 3, hair: 'flat', top: 'boy', color: 'green' },
    mate3: { size: .92, skin: 1, hair: 'puffs', top: 'uniform', color: 'green' },
    mate4: { size: .95, skin: 3, hair: 'short', top: 'boy', color: 'green' },
};

/** Where the hands go: left [x, y], right [x, y]; move: a small movement that belongs to the pose. */
const POSES = {
    rest: [[-35, -80], [35, -80]],
    sad: [[-29, -76], [29, -76]],
    think: [[14, -112], [13, -172], (t) => [0, 0, Math.sin(t * 2.6) * 2, Math.abs(Math.sin(t * 5)) * 3]],
    head: [[-24, -214], [24, -214], (t) => [Math.sin(t * 6) * 3, 0, Math.sin(t * 6) * 3, 0]],
    book: [[-20, -120], [20, -120], (t) => [0, Math.sin(t * 1.9) * 2, 0, Math.sin(t * 1.9 + .6) * 2]],
    phone: [[-14, -112], [15, -128], (t) => [0, Math.sin(t * 2) * 2, 0, Math.sin(t * 2) * 2]],
    type: [[6, -122], [17, -126], (t) => [Math.sin(t * 11) * 4, Math.abs(Math.sin(t * 15)) * 5, 0, 0]],
    write: [[-16, -112], [10, -124], (t) => [0, 0, Math.sin(t * 13) * 4 + Math.sin(t * 2.3) * 9, Math.cos(t * 17) * 2 + Math.sin(t * 1.1) * 5]],
    desk: [[-28, -122], [16, -122], (t) => [0, 0, Math.sin(t * 13) * 5 + Math.sin(t * 2.3) * 9, Math.cos(t * 17) * 2]],
    lean: [[-20, -122], [18, -176], (t) => [Math.sin(t * 9) * 2, 0, 0, Math.sin(t * 1.4) * 2]],
    raise: [[-30, -98], [40, -236], (t) => [0, 0, Math.sin(t * 7) * 6, Math.sin(t * 9) * 4]],
    wave: [[-35, -84], [62, -208], (t) => [0, 0, Math.sin(t * 11) * 14, Math.cos(t * 11) * 3]],
    cheer: [[-50, -228], [50, -228], (t) => [Math.sin(t * 12) * 6, Math.cos(t * 12) * 5, Math.sin(t * 12 + 1) * 6, Math.cos(t * 12 + 1) * 5]],
    open: [[-56, -120], [56, -120], (t) => [Math.sin(t * 4) * 5, Math.cos(t * 5) * 6, Math.sin(t * 4 + 1) * 5, Math.cos(t * 5 + 1) * 6]],
    shrug: [[-60, -152], [60, -152], (t) => [Math.sin(t * 5) * 4, Math.cos(t * 4) * 6, Math.sin(t * 5 + 2) * 4, Math.cos(t * 4 + 1) * 6]],
    tell: [[-34, -84], [54, -144], (t) => [0, 0, Math.sin(t * 4.4) * 8, Math.cos(t * 5.2) * 9]],
    point: [[-34, -84], [88, -182], (t) => [0, 0, Math.sin(t * 5) * 4, Math.cos(t * 6) * 4]],
    heart: [[-8, -140], [9, -136], (t) => [0, Math.sin(t * 4) * 2, 0, Math.sin(t * 4) * 2]],
    clap: [[-9, -146], [9, -146], (t) => { const d = Math.abs(Math.sin(t * 12)) * 16; return [-d, 0, d, 0]; }],
    hold: [[-33, -130], [33, -130], (t) => [0, Math.sin(t * 2.4) * 3, 0, Math.sin(t * 2.4) * 3]],
    throw: [[-30, -90], [84, -196]],
    shoulder: [[-34, -84], [70, -148]],
};
/** What a pose holds in the hands. */
const HOLDS = { phone: 'phone', type: 'phone', book: 'book', write: 'pad', desk: 'pen' };

const P = {};
const path = (d) => (P[d] ??= new Path2D(d));
export function fill(g, d, color) { g.fillStyle = color; g.fill(path(d)); }
export function line(g, d, color, w = 2) { g.strokeStyle = color; g.lineWidth = w; g.lineCap = g.lineJoin = 'round'; g.stroke(path(d)); }
export function dot(g, x, y, r, color, ry = r) { g.fillStyle = color; g.beginPath(); g.ellipse(x, y, Math.max(0, r), Math.max(0, ry), 0, 0, TAU); g.fill(); }
export function box(g, x, y, w, h, r, color) { g.fillStyle = color; g.beginPath(); g.roundRect(x, y, w, h, r); g.fill(); }
export function limb(g, pts, color, w) { g.strokeStyle = color; g.lineWidth = w; g.lineCap = g.lineJoin = 'round'; g.beginPath(); pts.forEach(([x, y], i) => (i ? g.lineTo(x, y) : g.moveTo(x, y))); g.stroke(); }

/** The joint between two bones. side: where it bends to, between -1 and 1 (0 = straight). */
function joint(ax, ay, bx, by, l1, l2, side) {
    let dx = bx - ax, dy = by - ay, d = Math.hypot(dx, dy) || 1;
    const far = Math.min(d, l1 + l2 - .5);
    dx /= d; dy /= d; d = far;
    const m = (l1 * l1 - l2 * l2 + d * d) / (2 * d), h = Math.sqrt(Math.max(0, l1 * l1 - m * m)) * side;
    return [[ax + dx * m - dy * h, ay + dy * m + dx * h], [ax + dx * d, ay + dy * d]];
}

/** Which way an elbow points: outwards, and down when it can. Changes softly. */
function elbowSide(s, sx, sy, hx, hy) {
    const dx = hx - sx, dy = hy - sy; // the normal is (-dy, dx)
    return Math.tanh((-dy * s * 1 + dx * .55) / 14);
}

export class Actor {
    /** d: tracks by name; pose: [[time, name], …]; says: the lines this person speaks */
    constructor(key, d, says = []) {
        this.key = key; this.look = LOOKS[key]; this.says = says; this.seed = [...key].reduce((n, c) => n + c.charCodeAt(0), 0) % 97;
        this.d = { x: 0, y: 600, k: 1.42, turn: null, lean: 0, tilt: 0, smile: .3, worry: 0, brow: 0, lid: 0, eyeX: 0, eyeY: 0, sit: 0, hop: 0, cheek: 0, pose: [[0, 'rest']], ...d };
    }

    v(name, t) { return track(this.d[name], t); }

    pose(t) { let i = 0; const keys = this.d.pose; while (i + 1 < keys.length && t >= keys[i + 1][0]) i++; return keys[i][1]; }

    hands(t) {
        const keys = this.d.pose;
        let i = 0;
        while (i + 1 < keys.length && t >= keys[i + 1][0]) i++;
        const at = ([start, name]) => { const [l, r, move] = POSES[name], m = move ? move(t + this.seed) : [0, 0, 0, 0]; return [l[0] + m[0], l[1] + m[1], r[0] + m[2], r[1] + m[3]]; };
        const now = at(keys[i]);
        if (i === 0) return now;
        const was = at(keys[i - 1]), b = back(between(t, keys[i][0], keys[i][0] + .42));
        return now.map((n, j) => lerp(was[j], n, b));
    }

    /** How far the mouth is open now, and how round. */
    voice(t) {
        for (const l of this.says) {
            if (t < l.a || t > l.b || !l.env) continue;
            const f = (t - l.a) * 30, i = Math.floor(f), e = (n) => l.env[clamp(n, 0, l.env.length - 1)] || [0, 0];
            return [lerp(e(i)[0], e(i + 1)[0], f - i), lerp(e(i)[1], e(i + 1)[1], f - i), 1];
        }
        return [0, 0, 0];
    }

    draw(g, t) {
        const { look } = this, k = look.size * this.v('k', t), s = this.seed;
        const x = this.v('x', t), vx = (this.v('x', t + .04) - this.v('x', t - .04)) / .08 / k;
        const stride = clamp(Math.abs(vx) / 70), phase = x / k / 78 * (this.d.flip ? -1 : 1);
        const F = this.d.flip ? -1 : 1, turn = F * (this.d.turn === null ? clamp(vx / 60, -1, 1) * .85 : clamp(this.v('turn', t) + clamp(vx / 60, -1, 1) * .6, -1, 1));
        const [open, round, talking] = this.voice(t);
        const sit = this.v('sit', t), hop = this.v('hop', t), breath = Math.sin(t * 2 + s) * 1.3;
        const step = Math.abs(Math.sin(phase * TAU)) * 5 * stride;
        const skin = C['fig-skin-' + look.skin], shade = C[`fig-skin-${look.skin}-shade`], wear = C['fig-' + look.color];
        g.save();
        g.translate(x, this.v('y', t));
        g.scale(k * F, k);
        g.globalAlpha *= .9;
        dot(g, 0, 2, 44 - clamp(hop / 4, 0, 22), 'rgba(20,33,61,.2)', 6);
        g.globalAlpha /= .9;
        g.translate(0, -hop);
        const drop = sit * 42, up = -step + drop, dir = vx * F < 0 ? -1 : 1;

        // Legs, from the hips to where the feet are in this step.
        const long = ['dress', 'chitenje'].includes(look.top), skirt = look.top === 'uniform' || long, knees = [];
        const foot = (n) => {
            const f = ((phase * dir + n * .5) % 1 + 1) % 1, S = 24 * stride * dir, stand = n ? 11 : -11;
            const walk = f < .6 ? [lerp(S, -S, f / .6), 0] : [lerp(-S, S, ease((f - .6) / .4)), -Math.sin((f - .6) / .4 * Math.PI) * 15 * stride];
            return [lerp(stand, walk[0] + stand * .25, stride), -8 + walk[1] + clamp(hop / 9, 0, 6)];
        };
        for (const n of turn > 0 ? [0, 1] : [1, 0]) {
            const [fx, fy] = foot(n), hx = n ? 11 : -11, hy = -98 + up;
            const [knee, end] = sit > .4 ? [[hx * 1.5, -54], [hx * 1.5, -8]] : joint(hx, hy, fx, fy, 48, 47, -dir * clamp(stride + Math.abs(up) / 30 + .25));
            knees.push(knee[0]);
            limb(g, sit > .4 ? [knee, end] : [[hx, hy], knee, end], skirt ? skin : C['fig-trousers'], skirt ? 13 : 20);
            if (skirt && !long) limb(g, [[end[0], end[1] - 10], [end[0], end[1] - 2]], C['fig-white'], 14);
            g.save(); g.translate(end[0], end[1]);
            g.rotate((fy + 8 < -3 ? .35 : 0) * dir * stride);
            const toe = clamp(turn * 1.3, -1, 1);
            g.fillStyle = C['fig-ink']; g.beginPath(); g.ellipse(toe * 5 + (n ? 2 : -2) * (1 - Math.abs(toe)), 4, 13, 6.5, 0, 0, TAU); g.fill();
            g.restore();
        }

        g.translate(0, up);
        g.translate(0, -98); g.rotate(this.v('lean', t) * F + turn * stride * .05); g.translate(0, 98);
        const sway = F * clamp((this.v('x', t - .12) - x) / k * .35, -14, 14) + Math.sin(t * 1.7 + s) * 1.5;
        const hair = C['fig-hair'];
        const headShift = turn * 3, tilt = this.v('tilt', t) + (talking ? Math.sin(t * 3.1 + s) * .035 + open * .03 : 0) + Math.sin(t * .9 + s) * .015;
        const nod = talking ? open * 1.6 : 0;
        const onHead = (fn) => { g.save(); g.translate(headShift, -172 + nod - breath * .5); g.rotate(tilt); g.translate(0, 172); fn(); g.restore(); };
        onHead(() => {
            if (look.hair === 'braids') {
                fill(g, 'M-27 -222q-3 20 -4 34h62q-1 -14 -4 -34Z', hair);
                for (const b of [-1, -.62, .62, 1]) {
                    const bx = b * 27, end = [bx + b * 4 + sway * 1.3, -156 - Math.abs(sway) * .4];
                    g.strokeStyle = hair; g.lineWidth = 9; g.lineCap = 'round'; g.beginPath(); g.moveTo(bx, -204); g.quadraticCurveTo(bx + b * 4 + sway * .3, -178, ...end); g.stroke();
                    dot(g, end[0], end[1] + 2, 4, C['fig-amber']);
                }
            } else if (look.hair === 'scarf') { g.save(); g.translate(sway * .2, 0); fill(g, 'M-29 -214q0 -32 29 -32t29 32q2 30 8 46 -16 14 -37 14t-37 -14q6 -16 8 -46Z', wear); g.restore(); } else if (look.hair === 'afro') dot(g, 0, -214, 38, hair);
            else if (look.hair === 'puffs') { dot(g, -27 + sway * .2, -232, 14, hair); dot(g, 27 + sway * .2, -232, 14, hair); }
            else if (look.hair === 'bun') dot(g, sway * .2 - turn * 5, -247, 14, hair);
        });

        const H = this.hands(t), hb = -breath * .6;
        const arm = (side) => {
            const sx = side * 27, sy = -156 + hb, hx0 = H[side < 0 ? 0 : 2] + (stride > .05 ? Math.sin(phase * TAU * dir) * 22 * stride * side * -1 * (this.d.still ? 0 : 1) : 0), hy0 = H[side < 0 ? 1 : 3] + hb;
            const [el, hand] = joint(sx, sy, hx0, hy0, 41, 41, elbowSide(side, sx, sy, hx0, hy0));
            limb(g, [[sx, sy], el, hand], skin, 12);
            const full = ['coat', 'suit'].includes(look.top);
            limb(g, full ? [[sx, sy], el, [lerp(el[0], hand[0], .78), lerp(el[1], hand[1], .78)]] : [[sx, sy], [lerp(sx, el[0], .72), lerp(sy, el[1], .72)]], ['uniform', 'coat', 'boy', 'chitenje'].includes(look.top) ? '#F4F7FB' : wear, 16);
            dot(g, hand[0], hand[1], 7.6, skin);
            return hand;
        };
        const farSide = turn > 0 ? -1 : 1, front = Math.abs(turn) < .35;
        const has = HOLDS[this.pose(t)], held = this.d.holds || {};
        let handL, handR;
        if (!front && stride > .2) { if (farSide < 0) handL = arm(-1); else handR = arm(1); }

        // The body, a little narrower when it turns.
        g.save(); g.scale(1 - Math.abs(turn) * .1, 1 + breath * .002);
        fill(g, 'M-9 -184h18v20q-9 8 -18 0Z', shade);
        const robe = (waist, hem, half) => { const a = Math.min(-half, ...knees.map((n) => n - 9)), b = Math.max(half, ...knees.map((n) => n + 9)), y = hem - sit * 22; g.fillStyle = wear; g.beginPath(); g.moveTo(-26, waist); g.lineTo(26, waist); g.quadraticCurveTo(32, waist / 2, b + sway * .4, y); g.quadraticCurveTo(0, y + 9, a + sway * .4, y); g.quadraticCurveTo(-32, waist / 2, -26, waist); g.fill(); };
        const top = 'M-30 -158q4 -12 18 -13l12 6 12 -6q14 1 18 13l-3 68H-27Z';
        if (look.top === 'uniform') {
            fill(g, 'M-30 -158q4 -12 18 -13l12 6 12 -6q14 1 18 13l-3 60H-27Z', '#F7F9FC');
            const hem = -50 - sit * 30, a = Math.min(-34, ...knees.map((n) => n - 9)) * (1 - sit * .1), b = Math.max(34, ...knees.map((n) => n + 9)) * (1 - sit * .1);
            g.fillStyle = wear; g.beginPath(); g.moveTo(-28, -106); g.lineTo(28, -106); g.quadraticCurveTo(32, -76, b, hem); g.quadraticCurveTo(0, hem + 8, a, hem); g.quadraticCurveTo(-32, -76, -28, -106); g.fill();
            line(g, 'M-12 -102l-4 44M12 -102l4 44', 'rgba(20,33,61,.18)', 2);
            g.save(); g.translate(turn * 5, 0); fill(g, 'M-4 -164h8l3 36 -7 9 -7 -9Z', wear); line(g, 'M-12 -171l12 10 12 -10', C['fig-line'], 2); g.restore();
        } else if (look.top === 'boy') {
            fill(g, 'M-30 -158q4 -12 18 -13l12 6 12 -6q14 1 18 13l-3 64H-27Z', '#F7F9FC');
            g.save(); g.translate(turn * 5, 0); fill(g, 'M-4 -164h8l3 36 -7 9 -7 -9Z', wear); line(g, 'M-12 -171l12 10 12 -10', C['fig-line'], 2); g.restore();
            fill(g, 'M-27 -100H27v10H-27Z', C['fig-trousers']);
        } else if (look.top === 'coat') {
            fill(g, 'M-22 -170h44v84h-44Z', wear);
            fill(g, 'M-33 -158q4 -12 20 -13l8 30v82h-32ZM33 -158q-4 -12 -20 -13l-8 30v82h32Z', '#F7F9FC');
            line(g, 'M-5 -141l-8 -30M5 -141l8 -30M14 -124h10', C['fig-line'], 2); box(g, 15, -134, 3, 11, 1, C['fig-amber']);
        } else if (look.top === 'dress') {
            fill(g, 'M-29 -158q4 -12 17 -13 12 10 24 0 13 1 17 13l-5 46H-24Z', wear); robe(-114, -26, 36); fill(g, 'M-25 -117H25l1 7H-26Z', C['fig-ink']);
        } else if (look.top === 'chitenje') {
            fill(g, 'M-29 -158q4 -12 17 -13 12 10 24 0 13 1 17 13l-5 46H-24Z', '#F7F9FC'); robe(-116, -26, 35);
            line(g, 'M-28 -96l8 -10 8 10 8 -10 8 10 8 -10 8 10 8 -10M-31 -70l9 -10 9 10 9 -10 9 10 9 -10 9 10 9 -10M-34 -44l10 -10 10 10 10 -10 10 10 10 -10 10 10 10 -10', 'rgba(20,33,61,.5)', 2.4);
        } else if (look.top === 'suit') {
            fill(g, 'M-14 -172h28l-8 60H-6Z', '#F7F9FC'); fill(g, 'M-32 -158q4 -12 19 -14l11 46v42h-31ZM32 -158q-4 -12 -19 -14l-11 46v42h31Z', wear); g.save(); g.translate(turn * 4, 0); fill(g, 'M-3 -163h6l2 26 -5 7 -5 -7Z', C['fig-amber']); g.restore();
        } else {
            fill(g, top, wear);
            if (look.top === 'tee') { g.strokeStyle = '#fff'; g.lineWidth = 3; g.beginPath(); g.arc(turn * 5, -130, 11, 0, TAU); g.stroke(); dot(g, turn * 5, -130, 4, C['fig-amber']); }
            else { g.save(); g.translate(turn * 5, 0); line(g, 'M0 -164V-94', 'rgba(255,255,255,.4)', 2); fill(g, 'M-13 -172l13 10 13 -10 -4 -3 -9 6 -9 -6Z', '#F7F9FC'); g.restore(); fill(g, 'M-27 -98H27v8H-27Z', C['fig-ink']); }
        }
        g.restore();
        if (this.d.bag) { limb(g, [[-20, -168], [26 * (turn >= 0 ? -1 : 1) * .6, -110]], '#A65A1F', 5); box(g, turn >= 0 ? -42 : 16, -124, 27, 36, 7, '#A65A1F'); box(g, turn >= 0 ? -40 : 18, -122, 23, 15, 5, '#C4712C'); }

        // The head and its face.
        onHead(() => {
            const fx = turn * 8, worry = this.v('worry', t), smile = this.v('smile', t), brow = this.v('brow', t);
            if (look.hair !== 'scarf') { dot(g, -26 + Math.max(0, turn) * 6, -204, 5.5, skin); dot(g, 26 + Math.min(0, turn) * 6, -204, 5.5, skin); }
            fill(g, 'M-26 -210q0 -32 26 -32t26 32q0 34 -26 35 -26 -1 -26 -35Z', skin);
            const cap = { flat: 'M-26 -212q-3 -18 0 -38h52q3 20 0 38 -4 -14 -8 -16h-36q-4 2 -8 16Z', grey: 'M-26 -206q-4 -38 26 -39 30 1 26 39 -4 -20 -12 -24h-28q-8 4 -12 24Z' }[look.hair] || 'M-27 -208q-4 -36 27 -37 31 1 27 37 -4 -16 -10 -19 -17 -6 -34 0 -6 3 -10 19Z';
            g.save(); g.translate(-turn * 2, 0);
            if (look.hair === 'scarf') fill(g, 'M-27 -208q-2 -34 27 -35 29 1 27 35 -6 -20 -27 -21 -21 1 -27 21Z', wear);
            else if (look.hair === 'cap') { fill(g, 'M-27 -218q2 -26 27 -27 25 1 27 27Z', C['fig-trousers']); fill(g, 'M-29 -221h66q2 6 -6 6H-29Z', C['fig-trousers']); }
            else if (look.hair === 'wrap') { const w = look.color === 'amber' ? C['fig-orange'] : C['fig-amber']; fill(g, 'M-28 -212q-4 -30 20 -38 20 -10 34 6 8 12 2 32 -28 -12 -56 0Z', w); line(g, 'M-22 -226q20 -14 44 -6M-14 -240q14 -6 30 0', 'rgba(20,33,61,.5)', 2.4); fill(g, 'M20 -244q16 -12 18 2 -4 10 -16 6Z', w); }
            else fill(g, cap, look.hair === 'grey' ? C['fig-grey'] : hair);
            g.restore();
            const b = (t + s * .37) % 3.4, blink = Math.max(b < .16 ? Math.sin(b / .16 * Math.PI) : 0, this.v('lid', t));
            const ex = F * this.v('eyeX', t) + turn * .5, ey = this.v('eyeY', t);
            for (const e of [-1, 1]) {
                const cx = e * 11 + fx * (e * turn > 0 ? .75 : 1.05), cy = -207;
                g.save(); g.beginPath(); g.ellipse(cx, cy, 6.3, 7.2, 0, 0, TAU); g.fillStyle = '#fff'; g.fill(); g.clip();
                dot(g, cx + clamp(ex, -1, 1) * 2.6, cy + clamp(ey, -1, 1) * 3 + .4, 3.9, C['fig-face']); dot(g, cx + clamp(ex, -1, 1) * 2.6 + 1.3, cy + clamp(ey, -1, 1) * 3 - 1.2, 1.2, '#fff');
                g.fillStyle = skin; const low = cy - 8 + blink * 15; g.beginPath(); g.moveTo(cx - 9, cy - 11); g.lineTo(cx + 9, cy - 11); g.lineTo(cx + 9, low + (e > 0 ? worry : 0) * 2.2); g.lineTo(cx - 9, low + (e < 0 ? worry : 0) * 2.2); g.fill();
                g.restore();
                if (blink > .8) { g.strokeStyle = C['fig-face']; g.lineWidth = 2; g.beginPath(); g.arc(cx, cy - 3, 6, .35, Math.PI - .35); g.stroke(); }
                const by = -220 - brow * 4;
                g.strokeStyle = C['fig-face']; g.lineWidth = 2.6; g.lineCap = 'round'; g.beginPath(); g.moveTo(cx - e * 5, by - worry * 4.5 + (1 - worry) * .5); g.quadraticCurveTo(cx, by - 2.5 + worry * 1.5, cx + e * 6, by + worry * 2.5 + 1); g.stroke();
            }
            if (look.glasses) { g.strokeStyle = 'rgba(255,255,255,.95)'; g.lineWidth = 2; for (const e of [-1, 1]) { g.beginPath(); g.arc(e * 11 + fx, -207, 9, 0, TAU); g.stroke(); } limb(g, [[-2 + fx, -208], [2 + fx, -208]], '#fff', 2); }
            g.strokeStyle = shade; g.lineWidth = 2.2; g.beginPath(); g.moveTo(fx * 1.25 - 2, -199); g.quadraticCurveTo(fx * 1.25 + turn * 3, -196.5, fx * 1.25 + 2.5, -199); g.stroke();
            const ch = this.v('cheek', t); if (ch > 0) { g.globalAlpha *= .3 * ch; dot(g, -17 + fx * .8, -196, 5, C['fig-orange']); dot(g, 17 + fx * .8, -196, 5, C['fig-orange']); g.globalAlpha /= .3 * ch; }
            // The mouth: corners follow the mood, the opening follows the voice.
            const w = 9.5 * (1 - round * .42) + Math.max(0, smile) * 2, my = -190.5 + (smile < 0 ? 1.5 : 0), cy = my - smile * 2.6, laugh = Math.max(0, smile - .75) * 3.2, h = Math.max(open * 12, laugh * 9 * (1 - talking * .5)), m = fx * 1.05;
            const lips = new Path2D(), low = my + smile * 3 + h * 1.15;
            lips.moveTo(m - w, cy); lips.quadraticCurveTo(m, my + smile * 4.5 - h * .15, m + w, cy);
            if (h > .9) {
                lips.quadraticCurveTo(m + w * .6, low, m, low); lips.quadraticCurveTo(m - w * .6, low, m - w, cy); lips.closePath();
                g.fillStyle = '#4A1620'; g.fill(lips); g.save(); g.clip(lips); if (h > 3) box(g, m - w * .75, my + smile * 2 - 4, w * 1.5, 5.6, 2, '#fff'); dot(g, m, low + h * .05, w * .6, '#D9646B', h * .42); g.restore();
            }
            g.strokeStyle = C['fig-face']; g.lineWidth = 2.1; g.lineJoin = g.lineCap = 'round'; g.stroke(lips);
        });

        handL ??= arm(-1); handR ??= arm(1);
        if (has === 'phone') { g.save(); g.translate(handR[0] - 3, handR[1] - 12 + 0); g.rotate(-.12 + (this.d.ring && t > this.d.ring[0] && t < this.d.ring[1] ? Math.sin(t * 60) * .12 : 0)); box(g, -12, -21, 24, 41, 5, C['fig-ink']); box(g, -9.5, -17, 19, 31, 2, C['fig-screen']); box(g, -7, -12 + Math.sin(t * 1.3) * 3, 14, 6, 1.5, C['fig-blue']); box(g, -7, -2 + Math.sin(t * 1.3) * 3, 10, 2.5, 1, C['fig-line']); g.restore(); dot(g, handR[0] + 1, handR[1], 5.5, skin); }
        if (has === 'book') { g.save(); g.translate((handL[0] + handR[0]) / 2, (handL[1] + handR[1]) / 2 - 8); fill(g, 'M-30 -14q15 -7 30 2 15 -9 30 -2v30q-15 -6 -30 3 -15 -9 -30 -3Z', '#F7F9FC'); line(g, 'M0 -12v30M-24 -6q11 -4 18 1M-24 2q11 -4 18 1M6 -5q9 -5 18 -1M6 3q9 -5 18 -1', C['fig-line'], 1.8); const f = (t * .32) % 1; if (f < .22) { const u = f / .22, x = Math.cos(u * Math.PI) * 29; g.fillStyle = '#fff'; g.strokeStyle = C['fig-line']; g.lineWidth = 1.4; g.beginPath(); g.moveTo(0, -12); g.quadraticCurveTo(x * .5, -12 - Math.sin(u * Math.PI) * 16, x, -14 - Math.sin(u * Math.PI) * 8); g.lineTo(x, 16 - Math.sin(u * Math.PI) * 8); g.quadraticCurveTo(x * .5, 18 - Math.sin(u * Math.PI) * 16, 0, 19); g.closePath(); g.fill(); g.stroke(); } fill(g, 'M-33 15q17 -6 33 3 16 -9 33 -3v6q-17 -5 -33 3 -16 -8 -33 -3Z', C['fig-blue']); g.restore(); dot(g, handL[0], handL[1], 6.5, skin); dot(g, handR[0], handR[1], 6.5, skin); }
        if (has === 'pad') { g.save(); g.translate(2, -112); g.rotate(-.08); box(g, -24, -22, 46, 40, 3, '#F7F9FC'); box(g, -27, 14, 52, 6, 3, C['fig-blue']); for (let i = 0; i < 4; i++) box(g, -18, -15 + i * 7, Math.max(2, ((t * 9 + i * 5) % 32)), 2, 1, C['fig-line']); g.restore(); dot(g, handL[0], handL[1] + 2, 6.5, skin); }
        if (has === 'pad' || has === 'pen') { limb(g, [[handR[0] - 7, handR[1] + 7], [handR[0] + 8, handR[1] - 17]], C['fig-amber'], 4); dot(g, handR[0], handR[1], 7, skin); }
        if (held.both) { g.save(); g.translate((handL[0] + handR[0]) / 2, (handL[1] + handR[1]) / 2); held.both(g, t); g.restore(); }
        if (held.right) { g.save(); g.translate(...handR); held.right(g, t); g.restore(); }
        if (held.left) { g.save(); g.translate(...handL); held.left(g, t); g.restore(); }
        if (held.both || held.right) { dot(g, handR[0], handR[1], 6, skin); if (held.both) dot(g, handL[0], handL[1], 6, skin); }
        g.restore();
    }
}
