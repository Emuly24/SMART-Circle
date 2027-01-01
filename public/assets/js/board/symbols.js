/**
 * Reads one handwritten symbol. Each symbol is known by a few drawings of its strokes; the ink is compared with them as a
 * cloud of points, so the order and direction of the strokes do not matter (the $P method: Vatavu, Anthony, Wobbrock).
 * Nothing is downloaded and nothing leaves the device. The author's own samples, kept on the device, count as well.
 * Pure, so it runs in a worker and in tests.
 */
import { resample } from './shapes.js';

const POINTS = 32;

/*
 * The drawings: "x,y x,y" on any scale, y downwards; "/" between strokes; "~" in front makes a stroke a smooth curve.
 * Several ways of writing one symbol are separated by "|".
 */
const DRAWN = {
    // digits
    0: '~30,0 10,15 0,50 10,85 30,100 50,85 60,50 50,15 30,0',
    1: '0,0 0,100|0,20 20,0 20,100',
    2: '~0,20 15,2 40,0 55,20 45,45 20,75 0,100 60,100|~0,20 15,2 40,0 55,20 45,45 20,75 0,98/0,100 60,100',
    3: '~0,10 25,0 50,12 45,38 20,47 50,58 55,82 30,100 0,90',
    4: '35,0 0,65 60,65/42,35 42,100|0,0 0,50 50,50/45,0 45,100',
    5: '~50,0 5,0 2,45 30,38 55,60 45,92 15,100 0,90|~5,0 2,45 30,38 55,60 45,92 15,100 0,90/5,0 50,0',
    6: '~45,0 15,25 0,65 15,97 42,95 52,70 35,52 8,62',
    7: '0,0 55,0 20,100|0,0 55,0 20,100/10,50 50,50',
    8: '~50,15 25,0 5,20 28,45 55,75 30,100 2,78 25,48 52,20 50,15',
    9: '~50,20 25,0 2,22 20,48 48,30 50,15 50,60 45,100',
    // Latin letters
    a: '~50,15 25,0 2,40 20,85 48,55 50,5 50,80 60,90', b: '0,0 0,100/~0,60 25,42 45,65 30,98 0,92', c: '~50,15 25,0 0,45 20,95 52,85',
    d: '~45,55 20,42 0,70 18,100 45,85/45,0 45,100', e: '~3,50 50,45 35,3 5,25 5,75 30,98 55,82', f: '~45,8 25,0 15,25 15,100/0,40 38,40',
    g: '~45,10 20,0 0,30 18,55 45,35 45,10 45,80 25,100 0,88', h: '0,0 0,100/~0,60 20,42 40,55 42,100', i: '0,30 0,100/0,0 1,2', j: '~20,25 20,85 0,100/20,0 21,2',
    k: '0,0 0,100/38,40 0,70 40,100', l: '~0,0 0,85 15,100', m: '0,10 0,100/~0,40 20,8 35,30 35,100/~35,40 55,8 72,30 72,100', n: '0,10 0,100/~0,40 25,8 45,30 45,100',
    o: '~25,0 5,12 0,28 10,48 28,52 48,40 50,20 40,5 25,0', p: '0,0 0,100/~0,8 28,0 45,25 28,52 0,45', q: '~45,8 20,0 0,25 18,52 45,40/45,0 45,100 60,88',
    r: '0,10 0,100/~0,45 15,15 40,12', s: '~45,10 20,0 3,20 25,45 48,70 25,100 0,88', t: '~20,0 20,80 38,98/0,30 42,30', u: '~0,0 2,75 25,98 48,70 50,0 50,100',
    v: '0,0 25,100 50,0', w: '0,0 20,100 40,30 60,100 80,0', x: '0,0 50,100/50,0 0,100|~0,10 15,5 28,50 45,95 60,88/~60,8 45,5 28,50 15,95 0,90', y: '0,0 25,50/50,0 10,100|~0,0 5,40 28,50 45,0 45,80 20,100 5,88', z: '0,0 50,0 0,100 50,100',
    A: '30,0 0,100/30,0 60,100/12,60 48,60', B: '0,0 0,100/~0,0 40,5 40,42 0,48/~0,48 50,55 48,95 0,100', D: '0,0 0,100/~0,0 45,12 55,50 45,88 0,100', E: '50,0 0,0 0,100 50,100/0,50 40,50',
    F: '50,0 0,0 0,100/0,48 38,48', G: '~55,12 30,0 2,40 15,92 45,98 58,65/35,62 60,62 60,100', H: '0,0 0,100/55,0 55,100/0,50 55,50', I: '0,0 40,0/20,0 20,100/0,100 40,100',
    K: '0,0 0,100/50,0 0,55 52,100', L: '0,0 0,100 50,100', M: '0,100 5,0 35,65 65,0 70,100', N: '0,100 0,0 55,100 55,0', P: '0,0 0,100/~0,0 45,5 45,45 0,52', Q: '~30,0 5,20 0,50 12,88 35,98 58,75 60,40 48,8 30,0/38,70 65,105',
    R: '0,0 0,100/~0,0 45,5 42,42 0,50/10,50 52,100', T: '0,0 60,0/30,0 30,100', U: '~0,0 2,70 25,100 50,72 52,0', Y: '0,0 28,48 56,0/28,48 28,100',
    // Greek
    α: '~60,5 40,45 20,60 3,40 15,8 35,25 45,55 65,62', β: '~0,130 5,20 25,0 45,15 40,42 15,50 45,55 52,80 30,102 5,88', γ: '~0,10 15,5 28,40 25,95 15,100 18,75 50,0',
    δ: '~50,12 28,0 12,15 45,50 40,90 18,100 2,78 12,50 35,45', ε: '~45,10 20,0 5,20 28,45 5,60 5,88 28,100 50,88', θ: '~30,0 8,20 0,50 10,85 30,100 52,82 60,50 50,15 30,0/2,50 58,50',
    λ: '~0,0 12,5 25,35 50,100/25,40 0,100', μ: '~5,0 5,60 0,130/~5,50 22,70 42,50 45,0 45,60 55,68', π: '~0,8 15,0 75,0/20,0 15,80/~52,0 50,65 65,78', ρ: '~0,130 5,40 25,0 48,20 40,58 18,65 6,45',
    σ: '~75,0 25,2 2,35 15,72 40,70 52,40 38,8 25,2', φ: '~28,25 5,35 0,62 20,82 48,72 55,45 40,25 28,25/28,0 28,120', ω: '~10,0 0,40 12,72 32,50 35,20 38,55 58,72 72,40 60,0',
    Δ: '40,0 0,80 80,80 40,0', Σ: '60,0 0,0 35,50 0,100 60,100', Ω: '~0,100 25,98 25,85 2,45 20,5 45,0 70,8 85,45 62,85 62,98 88,100',
    // operators
    '+': '0,50 100,50/50,0 50,100', '−': '0,0 100,0', '×': '0,0 100,100/100,0 0,100', '÷': '0,50 100,50/50,18 52,20/50,82 52,84', '±': '0,40 80,40/40,0 40,80/0,105 80,105', '∓': '0,0 80,0/0,65 80,65/40,25 40,105',
    '=': '0,0 100,0/0,35 100,35', '≠': '0,20 100,20/0,55 100,55/75,-15 25,90', '≈': '~0,18 25,0 60,22 90,5/~0,50 25,32 60,54 90,37', '≡': '0,0 100,0/0,30 100,30/0,60 100,60',
    '<': '80,0 0,40 80,80', '>': '0,0 80,40 0,80', '≤': '80,0 0,35 80,70/0,95 80,95', '≥': '0,0 80,35 0,70/0,95 80,95',
    '∝': '~95,0 60,25 25,60 3,45 3,15 25,0 60,35 95,60', '∞': '~60,30 30,2 2,30 30,58 60,30 90,2 118,30 90,58 60,30',
    '→': '0,30 120,30/90,0 120,30 90,60|0,30 120,30/120,30 90,0/120,30 90,60', '⇒': '0,15 95,15/0,45 95,45/75,-10 115,30 75,70', '⇔': '20,15 95,15/20,45 95,45/40,-10 0,30 40,70/75,-10 115,30 75,70', '⇌': '0,20 110,20 85,0/110,50 0,50 25,70',
    // sets and logic
    '∈': '~75,0 25,5 0,40 25,75 75,80/0,40 65,40', '∉': '~75,0 25,5 0,40 25,75 75,80/0,40 65,40/65,-15 20,95', '⊂': '~85,0 30,0 0,35 30,70 85,70', '⊆': '~85,0 30,0 0,30 30,60 85,60/0,85 85,85', '⊃': '~0,0 55,0 85,35 55,70 0,70',
    '∪': '~0,0 0,50 35,85 70,50 70,0', '∩': '~0,85 0,35 35,0 70,35 70,85', '∅': '~40,0 10,12 0,42 12,72 40,82 70,70 80,40 68,10 40,0/80,-10 0,92',
    '∧': '0,80 40,0 80,80', '∨': '0,0 40,80 80,0', '¬': '0,0 90,0 90,40', '∀': '0,0 40,100 80,0/15,38 65,38', '∃': '0,0 60,0 60,100 0,100/60,50 8,50',
    // calculus and roots
    '∫': '~55,8 42,0 32,15 25,100 15,190 5,198 -8,185', '∮': '~55,8 42,0 32,15 25,100 15,190 5,198 -8,185/~25,78 5,88 5,110 25,122 45,110 45,88 25,78', '∏': '0,0 90,0/18,0 18,100/72,0 72,100',
    '∂': '~10,10 35,0 52,30 48,75 25,100 3,85 5,55 28,42 50,55', '∇': '0,0 80,0 40,80 0,0', '√': '0,55 15,45 40,100 75,0 140,0|0,55 15,45 40,100 75,0', '∛': '0,55 15,45 40,100 75,0 140,0/~5,0 20,2 12,14 22,24 5,30',
    // braces and marks
    '{': '~35,0 18,10 20,38 0,50 20,62 18,90 35,100', '}': '~0,0 17,10 15,38 35,50 15,62 17,90 0,100', '[': '30,0 0,0 0,100 30,100', ']': '0,0 30,0 30,100 0,100', '(': '~25,0 5,25 0,50 5,75 25,100', ')': '~0,0 20,25 25,50 20,75 0,100',
    '∠': '70,0 0,60 85,60', '⊥': '0,80 90,80/45,80 45,0', '∥': '0,0 0,90/28,0 28,90', '∴': '40,0 42,2/0,60 2,62/80,60 82,62', '°': '~12,0 0,12 12,24 24,12 12,0', '✓': '0,40 25,70 80,0', '?': '~0,20 20,0 45,12 40,38 22,55 22,75/22,98 23,100',
};

/** Worth offering while the author just writes: these are slow to write neatly and never part of ordinary words. */
const SPECIAL = new Set([...'αβγδεθλμπρσφωΔΣΩ÷±∓≠≈≡≤≥∝∞⇒⇔⇌∈∉⊂⊆⊃∪∩∅∀∃∫∮∏∂∇√∛{}∠⊥∴']);
export const ALL = Object.keys(DRAWN);

function curve(pts) {
    const out = [];
    for (let i = 0; i < pts.length - 1; i++) {
        const [a, b, c, d] = [pts[i - 1] || pts[i], pts[i], pts[i + 1], pts[i + 2] || pts[i + 1]];
        for (let k = 0; k < 8; k++) {
            const t = k / 8;
            out.push([0, 1].map((j) => 0.5 * (2 * b[j] + (c[j] - a[j]) * t + (2 * a[j] - 5 * b[j] + 4 * c[j] - d[j]) * t * t + (3 * b[j] - a[j] - 3 * c[j] + d[j]) * t ** 3)));
        }
    }
    out.push(pts[pts.length - 1]);

    return out;
}
export const drawn = (text) => text.split('/').map((s) => {
    const pts = s.replace('~', '').trim().split(/\s+/).map((p) => p.split(',').map(Number));
    return s.startsWith('~') ? curve(pts) : pts;
});

const len = (s) => s.reduce((sum, p, i) => (i ? sum + Math.hypot(p[0] - s[i - 1][0], p[1] - s[i - 1][1]) : 0), 0);

/** Points spread evenly over all strokes, the size of the symbol 1, its middle at 0. */
export function cloud(strokes) {
    const sizes = strokes.map(len);
    const total = sizes.reduce((a, b) => a + b, 0) || 1;
    // Every stroke gets a point or two, dots too.
    const share = sizes.map((s) => Math.max(1, Math.round((s / total) * (POINTS - strokes.length)) + 1));
    while (share.reduce((a, b) => a + b, 0) > POINTS) share[share.indexOf(Math.max(...share))]--;
    while (share.reduce((a, b) => a + b, 0) < POINTS) share[share.indexOf(Math.max(...share))]++;
    const pts = strokes.flatMap((s, i) => (share[i] === 1 ? [s[s.length >> 1].slice(0, 2)] : resample(s, share[i])));
    const xs = pts.map((p) => p[0]);
    const ys = pts.map((p) => p[1]);
    const size = Math.max(Math.max(...xs) - Math.min(...xs), Math.max(...ys) - Math.min(...ys)) || 1;
    const [cx, cy] = [xs.reduce((a, b) => a + b, 0) / pts.length, ys.reduce((a, b) => a + b, 0) / pts.length];

    return pts.map(([x, y]) => [Math.round(((x - cx) / size) * 1000) / 1000, Math.round(((y - cy) / size) * 1000) / 1000]);
}

/** One greedy match, the first points counting most; gives up as soon as it can not beat `best`. */
function oneWay(a, b, start, best) {
    const free = new Uint8Array(b.length).fill(1);
    let sum = 0;
    for (let n = 0; n < a.length; n++) {
        const p = a[(start + n) % a.length];
        let near = Infinity;
        let at = 0;
        for (let j = 0; j < b.length; j++) {
            if (!free[j]) continue;
            const d = (p[0] - b[j][0]) ** 2 + (p[1] - b[j][1]) ** 2;
            if (d < near) {
                near = d;
                at = j;
            }
        }
        free[at] = 0;
        sum += (1 - n / a.length) * Math.sqrt(near);
        if (sum >= best) return Infinity;
    }

    return sum;
}

export function difference(a, b) {
    let best = Infinity;
    for (let i = 0; i < a.length; i += 5) best = Math.min(best, oneWay(a, b, i, best), oneWay(b, a, i, best));

    return best / (POINTS / 2);
}

let known = null;
const templates = () => (known ??= Object.entries(DRAWN).flatMap(([text, ways]) => ways.split('|').map((w) => {
    const strokes = drawn(w);
    return { text, points: cloud(strokes), strokes: strokes.length };
})));

/**
 * @param {number[][][]} strokes
 * @param {{text: string, points: number[][]}[]} own the author's samples
 * @returns {{text: string, score: number, special: boolean, sure: boolean}[]} best first; `sure` when it is clearly this one.
 *   Two special signs may look alike (α and ∝): then both are sure, and the author picks.
 */
export function recogniseSymbol(strokes, own = [], many = 8) {
    const real = strokes.filter((s) => s.length);
    if (real.length === 0 || real.length > 6) return [];
    const ink = cloud(real);
    const best = new Map();
    for (const t of [...templates(), ...own]) {
        const samples = t.strokes && t.strokes !== real.length ? 0.012 : 0;       // another number of strokes: a little less likely
        const d = difference(ink, t.points) + samples;
        if (d < (best.get(t.text) ?? Infinity)) best.set(t.text, d);
    }
    const order = [...best].sort((a, b) => a[1] - b[1]).slice(0, many);
    const [first] = order;
    const special = SPECIAL.has(first[0]);
    const close = order.filter(([, d]) => d < first[1] / 0.82);
    const clear = first[1] < 0.1 && (close.length === 1 || (special && close.length <= 3 && close.every(([t]) => SPECIAL.has(t))));

    return order.map(([text, d], i) => ({
        text, score: Math.round(Math.max(0, 1 - d / 0.25) * 100) / 100, special: SPECIAL.has(text),
        sure: clear && i < close.length,
    }));
}
