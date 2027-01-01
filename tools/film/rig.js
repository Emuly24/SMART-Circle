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

/** Slow movement that never repeats exactly: nobody stands like a statue, and nobody swings like a clock. */
export const drift = (t, s) => Math.sin(t * .73 + s) * .55 + Math.sin(t * 1.27 + s * 2.3) * .3 + Math.sin(t * .31 + s * .7) * .35;
/** A soft start and a soft stop, as an arm moves. */
const reach = (u) => { u = clamp(u); return u * u * u * (u * (u * 6 - 15) + 10); };

/**
 * A pose: where each hand is [x, y, z (towards us), shape, direction of the fingers or null: as the arm points], the small movement that belongs
 * to it (on x and y: left, left, right, right), what the hands hold, and how far the head looks down.
 * The right hand of this list is on the right of the picture. Written for somebody who stands at 0,0 and is 250 high.
 */
const PI = Math.PI, HANG = [-35, -85, 5, 'relax', null], HUNG = [35, -85, 5, 'relax', null];
const writes = (t) => { const u = (t * .42) % 1, x = u < .86 ? u / .86 : 1 - (u - .86) / .14; return [0, 0, x * 15 - 7 + Math.sin(t * 15) * 1.1, Math.cos(t * 19) * 1.2 - (u > .86 ? 3 : 0)]; };
export const POSES = {
    sides: { l: HANG, r: HUNG },
    clasp: { l: [-3, -104, 24, 'relax', .3], r: [4, -106, 27, 'flat', PI - .35] },
    cradle: { l: [-34, -86, 6, 'relax', null], r: [-26, -113, 25, 'grip', PI - .1] },
    behind: { l: [-12, -102, -22, 'relax', 0], r: [12, -102, -22, 'relax', PI] },
    hip: { l: HANG, r: [31, -106, 3, 'fist', 2.5] },
    sad: { l: [-31, -84, 8, 'relax', null], r: [-24, -111, 25, 'grip', PI - .1], down: .8 },
    think: { l: [4, -117, 20, 'flat', .1], r: [9, -171, 30, 'fist', -1.9], move: (t) => [0, 0, 0, Math.sin(t * 1.3) * 1.2] },
    head: { l: [-25, -206, 16, 'flat', -1.15], r: [25, -206, 16, 'flat', -1.99], down: .45, move: (t) => [0, Math.sin(t * 1.9) * 1.5, 0, Math.sin(t * 1.9) * 1.5] },
    book: { l: [-25, -113, 30, 'hidden', null], r: [25, -113, 30, 'hidden', null], hold: 'book', down: .9 },
    phone: { l: HANG, r: [13, -126, 32, 'hidden', null], hold: 'phone', down: .8 },
    /** One hand holds the phone, a finger of the other one draws on its screen: we see the finger move behind the phone. */
    swipe: { l: [-12, -132, 27, 'point', -.35], r: [14, -124, 32, 'hidden', null], hold: 'phone', down: .9, move: (t) => [Math.sin(t * 2.6) * 5 + Math.sin(t * 1.1) * 3, Math.cos(t * 2.1) * 4, 0, 0] },
    type: { l: [-9, -122, 32, 'hidden', null], r: [9, -122, 32, 'hidden', null], hold: 'phone2', down: .95 },
    write: { l: [17, -108, 26, 'hidden', null], r: [6, -139, 24, 'pen', 2.3], hold: 'pad', down: .95, move: writes },
    desk: { l: [-25, -131, 30, 'flat', .25], r: [13, -136, 30, 'pen', 2.3], down: .95, move: writes },
    lean: { l: [-10, -131, 30, 'flat', .1], r: [22, -184, 20, 'fist', -1.7], down: .55, tilt: .1 },
    raise: { l: [-8, -112, 24, 'relax', .2], r: [39, -222, 10, 'flat', -1.45], move: (t) => [0, 0, Math.sin(t * 2.3) * 2, 0] },
    wave: { l: HANG, r: [50, -194, 18, 'open', -1.35], move: (t) => [0, 0, Math.sin(t * 9.5) * 8, Math.abs(Math.cos(t * 9.5)) * -2] },
    up: { l: [-45, -216, 10, 'fist', -1.75], r: [45, -216, 10, 'fist', -1.4], move: (t) => [Math.sin(t * 7) * 2, Math.sin(t * 9) * 4, Math.sin(t * 7 + 1) * 2, Math.sin(t * 9 + .5) * 4] },
    pump: { l: HANG, r: [33, -172, 24, 'fist', -1.5], move: (t) => [0, 0, 0, Math.max(0, Math.sin(t * 7)) * 7] },
    joy: { l: [-4, -141, 27, 'flat', -1.1], r: [4, -141, 29, 'flat', -2.05], move: (t) => [0, Math.sin(t * 2.2), 0, Math.sin(t * 2.2)] },
    chest: { l: HANG, r: [4, -140, 24, 'flat', PI + .2] },
    open: { l: [-46, -116, 28, 'open', PI + .45], r: [46, -116, 28, 'open', -.45] },
    shrug: { l: [-47, -131, 24, 'open', PI + .6], r: [47, -131, 24, 'open', -.6] },
    offer: { l: HANG, r: [46, -121, 34, 'flat', -.2] },
    beat: { l: [-7, -108, 22, 'relax', .2], r: [27, -131, 36, 'pinch', -1.0] },
    count: { l: [-5, -120, 30, 'flat', .15], r: [6, -131, 33, 'point', 2.3], move: (t) => [0, 0, 0, Math.max(0, Math.sin(t * 5)) * 4] },
    small: { l: [-14, -114, 30, 'relax', .5], r: [17, -119, 32, 'open', -.9] },
    me: { l: [-8, -108, 20, 'relax', .2], r: [3, -139, 24, 'flat', PI + .2] },
    point: { l: HANG, r: [84, -178, 18, 'point', -.35] },
    present: { l: HANG, r: [78, -146, 20, 'flat', -.25] },
    throw: { l: [-25, -131, 30, 'flat', .25], r: [72, -186, 20, 'open', -.5] },
    /* Between two people. R: to the right of the picture, L: to the left. fixed: never mirrored. */
    touchR: { l: HANG, r: [74, -150, 14, 'flat', .25], fixed: 1 }, touchL: { l: [-74, -150, 14, 'flat', PI - .25], r: HUNG, fixed: 1 },
    giveR: { l: HANG, r: [66, -128, 30, 'flat', -.12], fixed: 1 }, giveL: { l: [-66, -128, 30, 'flat', PI + .12], r: HUNG, fixed: 1 },
    hugR: { l: [26, -126, 32, 'flat', .1], r: [70, -146, 20, 'flat', .15], fixed: 1 }, hugL: { l: [-70, -146, 20, 'flat', PI - .15], r: [-26, -126, 32, 'flat', PI - .1], fixed: 1 },
    pointL: { l: [-84, -172, 18, 'point', PI + .3], r: HUNG, fixed: 1 }, pointR: { l: HANG, r: [84, -172, 18, 'point', -.3], fixed: 1 },
    thumbR: { l: HANG, r: [30, -140, 34, 'point', -.1], fixed: 1 },
    stir: { l: HANG, r: [44, -104, 30, 'fist', .9], fixed: 1, down: .5, move: (t) => [0, 0, Math.cos(t * 4) * 9, Math.sin(t * 4) * 3] },
    dry: { l: [-8, -104, 30, 'flat', .3], r: [9, -106, 32, 'flat', PI - .3], move: (t) => [Math.sin(t * 9) * 4, 0, -Math.sin(t * 9) * 4, 0] },
    ear: { l: [-4, -108, 22, 'relax', .3], r: [29, -199, 14, 'fist', -1.5], hold: 'ear' },
    lift: { l: [-31, -231, 20, 'pinch', -1.3], r: [31, -231, 24, 'pinch', -1.85], fixed: 1 },
    show: { l: HANG, r: [50, -138, 34, 'pinch', -1.3], fixed: 1 },
    flat: { l: [-24, -131, 30, 'flat', .25], r: [20, -131, 30, 'flat', PI - .25], fixed: 1 },
    cover: { l: [-26, -131, 30, 'flat', .25], r: [-4, -133, 34, 'flat', PI - .1], fixed: 1, down: .4 },
    place: { l: [-24, -131, 30, 'flat', .25], r: [34, -136, 34, 'pinch', .9], fixed: 1, down: .6, move: (t) => [0, 0, Math.sin(t * 2.6) * 16, -Math.max(0, Math.cos(t * 5.2)) * 9] },
    hands: { l: [-36, -222, 10, 'open', -1.75], r: HUNG, fixed: 1 },
    clap: { l: [-8, -134, 32, 'flat', -.95], r: [8, -134, 32, 'flat', -2.2], move: (t) => { const d = Math.max(0, Math.sin(t * 13)) * 11; return [-d, 0, d, 0]; } },
};
/** What people do with their hands while they speak, one after the other, and what a short word of the direction means for different people. */
const TALK = ['beat', 'offer', 'small', 'count', 'open', 'beat', 'me', 'small'];
export const WAYS = {
    student: { rest: ['sides', 'clasp', 'cradle', 'sides'], heart: ['joy', 'clasp', 'chest'], glad: ['pump', 'joy', 'clap'] },
    grown: { rest: ['clasp', 'behind', 'hip', 'sides'], heart: ['clasp', 'chest', 'clasp'], glad: ['clap', 'pump', 'clap'] },
};
const STUDENTS = ['limbani', 'alice', 'tadala', 'mate1', 'mate2', 'mate3', 'mate4'];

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

/** The elbow in space: it points down, outwards and a little back, as real elbows do, so an arm never bends the wrong way. */
function elbow(side, s, h, l1, l2) {
    let u = [h[0] - s[0], h[1] - s[1], h[2]], d = Math.hypot(...u) || 1; const far = Math.min(d, l1 + l2 - .4);
    u = u.map((v) => v / d); d = far;
    const pole = [side * .62, .7, -.42], on = pole[0] * u[0] + pole[1] * u[1] + pole[2] * u[2]; let w = pole.map((v, i) => v - u[i] * on); const n = Math.hypot(...w) || 1; w = w.map((v) => v / n);
    const m = (l1 * l1 - l2 * l2 + d * d) / (2 * d), b = Math.sqrt(Math.max(0, l1 * l1 - m * m));
    return [[s[0] + u[0] * m + w[0] * b, s[1] + u[1] * m + w[1] * b], [s[0] + u[0] * d, s[1] + u[1] * d]];
}

/** A limb that gets thinner towards its end. */
function taper(g, a, b, ra, rb, color) {
    const q = Math.atan2(b[1] - a[1], b[0] - a[0]); g.fillStyle = color; g.beginPath();
    g.arc(a[0], a[1], ra, q + PI / 2, q - PI / 2); g.arc(b[0], b[1], rb, q - PI / 2, q + PI / 2); g.closePath(); g.fill();
}

/** A hand with fingers. a: where the fingers point; thumb: on which side the thumb is. */
function hand(g, x, y, a, shape, skin, shade, thumb) {
    if (shape === 'hidden') return;
    g.save(); g.translate(x, y); g.rotate(a); g.scale(1, thumb); g.lineCap = 'round';
    for (const more of [1.7, 0]) fingers(g, shape, more ? shade : skin, shade, more); // first a thin edge, so that a hand is seen in front of an arm or a face
    g.restore();
}
function fingers(g, shape, skin, shade, more) {
    const dot = (o, x, y, rx, color, ry) => { o.fillStyle = color; o.beginPath(); o.ellipse(x, y, rx + more / 2, ry + more / 2, 0, 0, TAU); o.fill(); };
    const finger = (pts, w = 3.9) => limb(g, pts, skin, w + more), crease = (pts) => { if (!more) limb(g, pts, shade, .9); };
    if (shape === 'open') { dot(g, 4.5, 0, 6.4, skin, 5.9); finger([[7, -3.8], [14.6, -6.4]]); finger([[8, -1.3], [17, -2.2]]); finger([[8, 1.5], [16.4, 2.2]]); finger([[7, 3.9], [13.6, 6.2]], 3.5); finger([[3, -4], [7, -10.5]], 4.2); }
    else if (shape === 'flat') { dot(g, 4.5, 0, 6.2, skin, 5.3); g.fillStyle = skin; g.beginPath(); g.roundRect(4 - more / 2, -4.9 - more / 2, 13 + more, 9.8 + more, 4.2); g.fill(); crease([[10, -1.7], [15, -1.6]]); crease([[10, 1.6], [14.6, 1.6]]); finger([[3, -3.4], [9, -7]], 4); }
    else if (shape === 'point') { dot(g, 4.6, .6, 6.2, skin, 5.6); finger([[7, -3], [18, -3.4]], 4); crease([[7, .4], [10.4, .6]]); crease([[6.6, 3], [9.8, 3.2]]); finger([[3, -3.4], [8, -.6]], 3.8); }
    else if (shape === 'pinch') { dot(g, 4.5, .6, 6, skin, 5.4); finger([[7, -3], [12.6, -5.6], [14.4, -9]], 3.8); finger([[4, -4], [9, -9.4], [13, -9.8]], 3.8); finger([[8, 1.4], [12.4, .6]], 3.8); finger([[7, 4], [11, 3.8]], 3.5); }
    else if (shape === 'relax') { dot(g, 4, 0, 5.9, skin, 5.1); finger([[6, -2.4], [12.2, -1.6], [14, 1]], 4); finger([[6, 1.6], [11.4, 2.6], [12.2, 4.4]], 4); crease([[8.6, .2], [12.4, 1.2]]); finger([[3, -3.4], [8.6, -5]], 3.9); }
    else { dot(g, 5, 0, 6.6, skin, 6); crease([[6, -2.4], [10.4, -2.2]]); crease([[6.4, .2], [11, .3]]); crease([[6, 2.8], [10.2, 2.8]]); finger([[3.4, -4.4], [8, -4.6]], 3.8); }
}

export class Actor {
    /** d: tracks by name; pose: [[time, name], …]; says: the lines this person speaks */
    constructor(key, d, says = []) {
        this.key = key; this.look = LOOKS[key]; this.says = says; this.seed = [...key].reduce((n, c) => n + c.charCodeAt(0), 0) % 97;
        this.d = { x: 0, y: 600, k: 1.42, turn: null, lean: 0, tilt: 0, smile: .3, worry: 0, brow: 0, lid: 0, eyeX: 0, eyeY: 0, sit: 0, hop: 0, cheek: 0, nod: 0, pose: [[0, 'rest']], ...d };
        this.others = []; // what everybody else says: meanwhile this mouth stays closed
        this.keys = this.plan(); this.lefty = this.seed % 3 === 1;
    }

    v(name, t) { return track(this.d[name], t); }

    /** The direction says "rest", "tell" or "glad"; here each person gets an own way to do it. Speaking becomes a row of gestures with pauses. */
    plan() {
        const ways = WAYS[STUDENTS.includes(this.key) ? 'student' : 'grown'], keys = this.d.pose, out = [], pick = (l, i) => l[(this.seed + i) % l.length], leaps = typeof this.d.hop !== 'number';
        keys.forEach(([at, name], i) => {
            const end = keys[i + 1]?.[0] ?? 1e9;
            if (name === 'cheer') return out.push([at, leaps ? 'up' : pick(ways.glad, i)]);
            if (ways[name]) return out.push([at, pick(ways[name], i)]);
            if (name !== 'tell') return out.push([at, name]);
            const lines = this.says.filter((l) => l.b > at && l.a < end);
            if (!lines.length) return out.push([at, pick(ways.rest, i)]);
            lines.forEach((l, j) => {
                let t = Math.max(at, l.a - .15), n = 0;
                while (t < Math.min(l.b - .5, end)) { out.push([t, TALK[(this.seed + i * 3 + j * 2 + n) % TALK.length]]); t += 1.5 + rnd(this.seed + n * 7 + i + j) * 1.1; n++; }
                if (n === 0) out.push([t, 'small']);
                if (l.b < end) out.push([l.b + .1, pick(ways.rest, i + j)]);
            });
        });
        return out.sort((a, b) => a[0] - b[0]);
    }

    now(t) { let i = 0; while (i + 1 < this.keys.length && t >= this.keys[i + 1][0]) i++; return i; }

    /** Both hands now: [x, y, z, shape, angle, still going: 0 … 1], from the pose before to this one, each hand in its own time. */
    hands(t, i = this.now(t), open = 0) {
        const [start, name] = this.keys[i], p = POSES[name], turned = this.lefty && !p.hold && !p.fixed && !['desk', 'lean', 'think', 'point', 'present', 'throw', 'raise'].includes(name), m = p.move ? p.move(t + this.seed * .1) : [0, 0, 0, 0], s = this.seed + i;
        const flip = ([x, y, z, h, a]) => [-x, y, z, h, a === null ? null : PI - a], L = turned ? flip(p.r) : p.l, R = turned ? flip(p.l) : p.r, mv = turned ? [-m[2], m[3], -m[0], m[1]] : m;
        const life = (q, n) => (q[3] === 'hidden' || q[2] < 0 ? [0, 0] : [drift(t * 1.1, s + n) * 1.5, drift(t * .9, s + n + 4) * 1.3]);
        const to = [[L, mv[0], mv[1]], [R, mv[2], mv[3]]].map(([q, x, y], n) => { const [lx, ly] = life(q, n); return [q[0] + x + lx, q[1] + y + ly - (TALK.includes(name) && q[1] < -112 ? open * 4 : 0), q[2], q[3], q[4]]; });
        if (i === 0) return to;
        const lag = [(this.seed % 2) * .07, ((this.seed + 1) % 2) * .07];
        if (t > start + 1.1) return to;
        const from = this.hands(t, i - 1, open);
        return to.map((q, n) => {
            const a = from[n], far = Math.hypot(q[0] - a[0], q[1] - a[1]), u = reach((t - start - lag[n]) / (.34 + far / 210)), out = Math.sin(u * PI) * Math.min(12, far * .16);
            if (u >= 1) return q; if (u <= 0) return a;
            return [lerp(a[0], q[0], u) + (n ? out : -out), lerp(a[1], q[1], u), lerp(a[2], q[2], u) + out, far < 3 ? q[3] : u < .5 ? (a[3] === 'hidden' ? 'fist' : a[3]) : (u < .93 && q[3] === 'hidden' ? 'relax' : q[3]), a[4] === null || q[4] === null ? null : a[4] + Math.atan2(Math.sin(q[4] - a[4]), Math.cos(q[4] - a[4])) * u];
        });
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
        const stride = ease(clamp(Math.abs(vx) / 60)), phase = x / k / 104 * (this.d.flip ? -1 : 1);
        const F = this.d.flip ? -1 : 1, turn = F * (this.d.turn === null ? clamp(vx / 60, -1, 1) * .85 : clamp(this.v('turn', t) + clamp(vx / 60, -1, 1) * .6, -1, 1));
        const [open, round, talking] = this.voice(t);
        const sit = this.v('sit', t), hop = this.v('hop', t), breath = Math.sin(t * 1.55 + s) * 1.3;
        const i = this.now(t), pose = POSES[this.keys[i][1]], since = ease((t - this.keys[i][0]) / .5), was = POSES[this.keys[Math.max(0, i - 1)][1]];
        const down = lerp(was.down || 0, pose.down || 0, since), hips = (1 - stride) * (1 - sit) * track(this.weight ??= [...Array(30).keys()].map((n) => [n * (2.6 + rnd(s) * 1.6) + rnd(n + s) * 1.2, (n % 2 ? 1 : -1) * (2.2 + rnd(n * 3 + s) * 3.4)]), t); // the weight moves from one leg to the other, the feet stay
        const step = (Math.abs(Math.sin(phase * TAU)) * 5 - 3) * stride - Math.abs(hips) * .12;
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
            const f = ((phase * dir + n * .5) % 1 + 1) % 1, S = 31.2 * stride * dir, stand = n ? 11 : -11;
            const walk = f < .6 ? [lerp(S, -S, f / .6), 0] : [lerp(-S, S, ease((f - .6) / .4)), -Math.sin((f - .6) / .4 * Math.PI) * 13 * stride];
            return [lerp(stand, walk[0] + stand * .25, stride), -8 + walk[1] + clamp(hop / 9, 0, 6)];
        };
        for (const n of turn > 0 ? [0, 1] : [1, 0]) {
            const [fx, fy] = foot(n), hx = (n ? 11 : -11) + hips, hy = -98 + up;
            const [knee, end] = sit > .4 ? [[hx * 1.5, -54], [hx * 1.5, -8]] : joint(hx, hy, fx, fy, 48, 47, -(stride > .2 ? dir : n ? -1 : 1) * clamp(stride + Math.abs(up) / 30 + .3));
            knees.push(knee[0]);
            const leg = skirt ? skin : C['fig-trousers'], [r1, r2, r3] = skirt ? [7.4, 6.6, 5] : [11, 9.4, 7.6];
            if (sit <= .4) taper(g, [hx, hy], knee, r1, r2, leg);
            taper(g, knee, end, r2, r3, leg);
            if (skirt && !long) limb(g, [[end[0], end[1] - 10], [end[0], end[1] - 2]], C['fig-white'], 14);
            g.save(); g.translate(end[0], end[1]);
            g.rotate((fy + 8 < -3 ? .35 : 0) * dir * stride);
            const toe = clamp(turn * 1.3, -1, 1);
            g.fillStyle = C['fig-ink']; g.beginPath(); g.ellipse(toe * 6 + (n ? 3 : -3) * (1 - Math.abs(toe)), 4, 11.5 + Math.abs(toe) * 3, 6, 0, 0, TAU); g.fill();
            g.restore();
        }

        g.translate(hips, up);
        g.translate(0, -98); g.rotate(this.v('lean', t) * F + turn * stride * .07 + drift(t * .6, s) * .008 - hips * .004); g.translate(0, 98);
        const sway = F * clamp((this.v('x', t - .12) - x) / k * .35, -14, 14) + drift(t, s) * 1.6;
        const hair = C['fig-hair'];
        const headShift = turn * 3, calmOpen = [0, 1, 2, 3].reduce((n, q) => n + this.voice(t - q * .07)[0], 0) / 4, tilt = this.v('tilt', t) + lerp(was.tilt || 0, pose.tilt || 0, since) + drift(t * 1.3, s + 9) * (talking ? .045 : .022) + calmOpen * .03;
        const nod = calmOpen * 2.6 + down * 4 + this.v('nod', t) * 5;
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

        const H = this.hands(t, i, calmOpen), hb = -breath * .6, arms = [null, null];
        const swing = (n) => Math.sin(phase * TAU * dir) * 24 * stride * (n ? -1 : 1) * (pose.hold ? .15 : 1);
        const solve = (n) => { const side = n ? 1 : -1, [x0, y0, z0] = H[n], close = 1 - Math.abs(turn) * stride * .7, sx = side * 26 * (1 - Math.abs(turn) * stride * .42), sy = -155 + hb, w = swing(n); return elbow(side, [sx, sy], [x0 * close + w, y0 + hb - Math.abs(w) * .16, z0], 38, 37).concat([[sx, sy]]); };
        const sleeve = ['uniform', 'coat', 'boy', 'chitenje'].includes(look.top) ? '#F4F7FB' : wear, edge = ['uniform', 'coat', 'boy', 'chitenje'].includes(look.top) ? '#D9E1EC' : 'rgba(20,33,61,.22)';
        const arm = (n) => {
            const side = n ? 1 : -1, [el, wrist, sh] = solve(n), full = ['coat', 'suit'].includes(look.top), at = H[n];
            const a = at[4] === null ? Math.atan2(wrist[1] - el[1], wrist[0] - el[0]) : at[4];
            arms[n] = wrist;
            taper(g, el, wrist, full ? 7.6 : 6.6, full ? 7 : 4.9, full ? sleeve : skin);
            if (full) dot(g, wrist[0], wrist[1], 4.9, skin);
            hand(g, wrist[0], wrist[1], a, at[3] === 'pen' || at[3] === 'grip' ? 'fist' : at[3], skin, shade, at[3] === 'relax' ? side : -side * -1 * (Math.cos(a) * side < -.2 ? -1 : 1));
            if (at[3] === 'pen') { limb(g, [[wrist[0] - 9, wrist[1] + 11], [wrist[0] + 3, wrist[1] - 12]], C['fig-amber'], 3.2); limb(g, [[wrist[0] - 9, wrist[1] + 11], [wrist[0] - 8, wrist[1] + 9]], C['fig-ink'], 3.2); }
            taper(g, sh, el, 8, full ? 7.8 : 6.7, full ? sleeve : skin);
            if (!full) { const e = [lerp(sh[0], el[0], .62), lerp(sh[1], el[1], .62)]; taper(g, sh, e, 9.6, 9, sleeve); }
            g.save(); g.globalAlpha *= .55; limb(g, [[sh[0] - side * 7, sh[1] + 7], [lerp(sh[0], el[0], .6) - side * 8, lerp(sh[1], el[1], .6) + 3]], edge, 1.4); g.restore(); // a thin shadow, so that the arm stands out from the body
        };
        const farSide = turn > 0 ? 0 : 1, front = Math.abs(turn) < .35, late = (n) => this.d.table && H[n][1] < -100;
        for (const n of [0, 1]) if (H[n][2] < -4 || (!front && stride > .2 && n === farSide)) arm(n);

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
            const fx = turn * 8, worry = this.v('worry', t), hush = this.others.reduce((n, l) => Math.max(n, during(t, l.a - .3, l.b + .15, .25)), 0), smile = lerp(this.v('smile', t), Math.min(.74, this.v('smile', t)), hush), brow = this.v('brow', t);
            if (look.hair !== 'scarf') { dot(g, -26 + Math.max(0, turn) * 6, -204, 5.5, skin); dot(g, 26 + Math.min(0, turn) * 6, -204, 5.5, skin); }
            fill(g, 'M-26 -210q0 -32 26 -32t26 32q0 34 -26 35 -26 -1 -26 -35Z', skin);
            const cap = { flat: 'M-26 -212q-3 -18 0 -38h52q3 20 0 38 -4 -14 -8 -16h-36q-4 2 -8 16Z', grey: 'M-26 -206q-4 -38 26 -39 30 1 26 39 -4 -20 -12 -24h-28q-8 4 -12 24Z' }[look.hair] || 'M-27 -208q-4 -36 27 -37 31 1 27 37 -4 -16 -10 -19 -17 -6 -34 0 -6 3 -10 19Z';
            g.save(); g.translate(-turn * 2, 0);
            if (look.hair === 'scarf') fill(g, 'M-27 -208q-2 -34 27 -35 29 1 27 35 -6 -20 -27 -21 -21 1 -27 21Z', wear);
            else if (look.hair === 'cap') { fill(g, 'M-27 -218q2 -26 27 -27 25 1 27 27Z', C['fig-trousers']); fill(g, 'M-29 -221h66q2 6 -6 6H-29Z', C['fig-trousers']); }
            else if (look.hair === 'wrap') { const w = look.color === 'amber' ? C['fig-orange'] : C['fig-amber']; fill(g, 'M-28 -212q-4 -30 20 -38 20 -10 34 6 8 12 2 32 -28 -12 -56 0Z', w); line(g, 'M-22 -226q20 -14 44 -6M-14 -240q14 -6 30 0', 'rgba(20,33,61,.5)', 2.4); fill(g, 'M20 -244q16 -12 18 2 -4 10 -16 6Z', w); }
            else fill(g, cap, look.hair === 'grey' ? C['fig-grey'] : hair);
            g.restore();
            const slot = Math.floor((t + s) / 2.7), b = t + s - slot * 2.7 - rnd(slot + s) * 2.3, blink = Math.max(b > 0 && b < .17 ? Math.sin(b / .17 * Math.PI) : 0, this.v('lid', t), down * .32);
            const ex = F * this.v('eyeX', t) * (1 - down * .7) + turn * .5, ey = Math.max(this.v('eyeY', t), down * .95);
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

        this.rest = { arm, arms, pose, was, since, skin, shade, late };
        const after = () => {
            const two = (pose.hold || '') !== '' && since > .55, hold = two ? pose.hold : since < .45 ? was.hold : null;
            if (hold === 'pad' && !arms[1]) arm(1);
            for (const n of [0, 1]) if (!arms[n]) arm(n);
            if (hold) this.prop(g, t, hold, arms, skin, shade);
        };
        if (this.d.table) { const m = g.getTransform(), alpha = g.globalAlpha; this.later = (o) => { o.save(); o.setTransform(m); o.globalAlpha = alpha; after(); o.restore(); }; } else after();
        g.restore();
    }

    /** The arms of somebody at a table, painted after the table: they lie on it. */
    arms(g) { this.later?.(g); this.later = null; }

    /** What people hold is turned to them, not to us: we see the back of a phone, the cover of a book and the board under the paper. */
    prop(g, t, name, [l, r], skin, shade) {
        const wrap = (x, y, side, n, step, len) => { for (let i = 0; i < n; i++) { limb(g, [[x, y + i * step], [x - side * len, y + i * step - 1.4]], skin, 4.3); if (i) limb(g, [[x, y + i * step - step / 2], [x - side * (len - 1), y + i * step - step / 2 - 1.4]], shade, .7); } };
        g.save();
        if (name === 'phone' || name === 'phone2') {
            const both = name === 'phone2', x = both ? (l[0] + r[0]) / 2 : r[0] - 4, y = (both ? (l[1] + r[1]) / 2 : r[1]) - 11, ring = this.d.ring && t > this.d.ring[0] && t < this.d.ring[1];
            g.translate(x, y); g.rotate((both ? 0 : .1) + (ring ? Math.sin(t * 55) * .07 : 0));
            g.fillStyle = 'rgba(190,220,255,.5)'; g.beginPath(); g.roundRect(-9.8, -18.5, 19.6, 4, 2); g.fill();
            box(g, -9.5, -17, 19, 35, 4, C['fig-ink']); box(g, -8.3, -15.8, 16.6, 32.6, 3.2, '#2C3A5A'); box(g, -6.6, -14, 7, 8.5, 2.4, C['fig-ink']); dot(g, -3.1, -11.8, 1.5, '#8FB4DC'); dot(g, -3.1, -8, 1.5, '#8FB4DC');
            if (both) { wrap(-10, 3, -1, 3, 5, 8); wrap(10, 3, 1, 3, 5, 8); dot(g, -11, 9, 5.5, skin, 8); dot(g, 11, 9, 5.5, skin, 8); const tap = Math.max(0, Math.sin(t * 8)) * 1.6; limb(g, [[11, 2], [8.5, -18 + tap]].map(([a, b]) => [a, Math.max(b, -4 + tap)]), skin, 4); }
            else { dot(g, 10, 9, 6, skin, 8.5); wrap(10, 1, 1, 4, 4.9, 11); limb(g, [[-9, 8], [-10.4, 0]], skin, 4); }
        } else if (name === 'ear') { g.translate(r[0] + 1, r[1] - 8); g.rotate(.12); box(g, -5, -17, 10, 34, 4, C['fig-ink']); wrap(6, -4, 1, 4, 4.6, 10);
        } else if (name === 'book') {
            const x = (l[0] + r[0]) / 2, y = (l[1] + r[1]) / 2 - 9, f = (t * .17 + this.seed * .1) % 1; g.translate(x, y);
            fill(g, 'M-29 -17Q-14 -23 0 -15Q14 -23 29 -17V-12H-29Z', '#F7F9FC'); line(g, 'M-27 -17.6Q-14 -22 0 -14.6Q14 -22 27 -17.6', C['fig-line'], 1.2);
            if (f < .12) { const u = f / .12, px = Math.cos(u * PI) * 26; g.fillStyle = '#fff'; g.strokeStyle = C['fig-line']; g.lineWidth = 1; g.beginPath(); g.moveTo(0, -14); g.quadraticCurveTo(px * .5, -18 - Math.sin(u * PI) * 20, px, -17 - Math.sin(u * PI) * 12); g.lineTo(px * .96, -12); g.lineTo(0, -10); g.fill(); g.stroke(); }
            fill(g, 'M-31 -14L-2 -11V21L-28 17Q-31 16 -31 13Z', C['fig-blue']); fill(g, 'M31 -14L2 -11V21L28 17Q31 16 31 13Z', C['fig-blue']); fill(g, 'M-3 -11.4H3V21.4H-3Z', 'rgba(20,33,61,.55)'); fill(g, 'M3 -11.4L31 -14V13Q31 16 28 17L3 20.6Z', 'rgba(255,255,255,.1)');
            box(g, 9, -5, 14, 3, 1.5, 'rgba(255,255,255,.85)'); box(g, 9, 1, 10, 2.4, 1.2, C['fig-amber']);
            for (const q of [-1, 1]) { dot(g, q * 27, 15, 5.4, skin, 6.4); wrap(q * 29, 6, q, 3, 4.6, 9); }
        } else if (name === 'pad') {
            g.translate(1, -117 + Math.sin(t * 1.55 + this.seed) * .6);
            fill(g, 'M-23 -14H23V-9H-23Z', '#F7F9FC'); fill(g, 'M-25 -11H25L22 17Q22 19 19 19H-19Q-22 19 -22 17Z', '#9C6535'); fill(g, 'M-25 -11H25L24.6 -7H-24.6Z', '#7A4A26'); fill(g, 'M-19 -4H19L17 13H-17Z', 'rgba(255,255,255,.08)');
            dot(g, 21, 11, 5.4, skin, 6); wrap(23, 3, 1, 4, 4.5, 9);
        }
        g.restore();
    }
}
