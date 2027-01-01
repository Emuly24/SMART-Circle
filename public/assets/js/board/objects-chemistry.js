/** The equation editor and apparatus for practicals. See objects.js. */
import { balance, isBalanced, pretty, side, sides, tally } from './chemistry.js';
import { layout } from './formula.js';
import { linesOf, numbers, Sheet } from './kit.js';

const E = 'Chemistry · Equations';
const P = 'Chemistry · Practicals';
const text = (id, label, value, hint = '') => ({ id, label, type: 'text', value, hint });
const number = (id, label, value, min, max, step = 1) => ({ id, label, type: 'number', value, min, max, step });
const choice = (id, label, value, options) => ({ id, label, type: 'choice', value, options });
const colour = (id, label, value) => ({ id, label, type: 'choice', value, options: ['', 'red', 'orange', 'yellow', 'green', 'blue', 'purple', 'lilac', 'pink', 'brown', 'black'].map((c) => [c, c || 'colourless']) });
const labels = { id: 'labels', label: 'Show the names', type: 'check', value: true };

/* ---------- Equation ---------- */

/** Both boxes may be filled, or the whole equation typed in the first. */
export function readEquation(v) {
    const [left, more] = sides(v.left);
    return { left: side(left), right: side(more || v.right) };
}

function drawEquation(s, v) {
    const { left, right } = readEquation(v);
    if (left.length === 0 || right.length === 0) throw new Error('Type what reacts and what is made.');
    const size = 44;
    let x = 0;
    const put = (t, k = size) => { x += s.write(x, 0, t, k, 'left'); };
    const part = (list) => list.forEach((q, i) => {
        if (i) { x += 14; put('+'); x += 14; }
        const p = pretty(q);
        if (p.count) { put(p.count); x += 5; }
        put(p.body);
        if (p.state) { x += 3; put(p.state, 26); }
        if (p.gas) { x += 6; put(p.gas); }
    });
    part(left);
    x += 22;
    const w = Math.max(96, ...[v.above, v.below].map((t) => layout(t, 24).w + 28));
    if (v.arrow === 'both') {
        s.line([x, -6], [x + w, -6], [x + w - 16, -17]).line([x + w, 6], [x, 6], [x + 16, 17]);
    } else s.arrow([x, 0], [x + w, 0]);
    if (v.above) s.text(x + w / 2, -34, v.above, 24);
    if (v.below) s.text(x + w / 2, 34, v.below, 24);
    x += w + 22;
    part(right);
}

function equationNote(v) {
    const { left, right } = readEquation(v);
    if (isBalanced(left, right)) return '✓ Balanced: the same atoms and charge on both sides.';
    const off = tally(left, right).filter((r) => r.left !== r.right).map((r) => `${r.what}: ${r.left} left, ${r.right} right`);
    return `Not balanced yet. ${off.join('; ')}.${balance(left, right) ? '' : ' No numbers can balance it as it stands: check the formulas.'}`;
}

/* ---------- Apparatus ---------- */

/** Wavy surface and what is under it. */
const liquid = (s, pts, y, x0, x1, tint) => {
    s.line([x0, y], [x1, y]);
    s.fill(pts, tint, tint ? 0.45 : 0.1);
};
const beaker = (s, x, y, w, h, fill = 0.5, tint = '') => {
    s.line([x - 8, y - 6], [x, y], [x, y + h], [x + w, y + h], [x + w, y], [x + w + 8, y - 6]);
    const t = y + h * (1 - fill);
    if (fill > 0) liquid(s, [[x, t], [x + w, t], [x + w, y + h], [x, y + h]], t, x, x + w, tint);
    return t;
};
const tube = (s, x, y, w, h, fill = 0.35, tint = '') => {
    const r = w / 2;
    s.line([x - 5, y], [x, y], [x, y + h - r]).arc(x + r, y + h - r, r, 180, 360).line([x + w, y + h - r], [x + w, y], [x + w + 5, y]);
    const t = y + h * (1 - fill);
    if (fill > 0) liquid(s, [[x, t], [x + w, t], ...Sheet.arcPoints(x + r, y + h - r, r, 360, 180)], t, x, x + w, tint);
    return t;
};
const conical = (s, x, y, w, h, fill = 0.35, tint = '') => {
    // x, y: the middle of the neck at the top.
    const [n, neck] = [w * 0.16, h * 0.28];
    s.line([x - n - 5, y], [x - n, y], [x - n, y + neck], [x - w / 2, y + h], [x + w / 2, y + h], [x + n, y + neck], [x + n, y], [x + n + 5, y]);
    const t = y + h * (1 - fill);
    const half = n + ((w / 2 - n) * (t - y - neck)) / (h - neck);
    if (fill > 0) liquid(s, [[x - half, t], [x + half, t], [x + w / 2, y + h], [x - w / 2, y + h]], t, x - half, x + half, tint);
    return t;
};
const flask = (s, x, y, r, fill = 0.45, tint = '', neck = r * 0.9) => {
    // Round-bottomed: x, y is the middle of the round part.
    const n = r * 0.28;
    const open = (Math.asin(n / r) * 180) / Math.PI;
    s.arc(x, y, r, 90 + open, 450 - open).line([x - n, y - r * 0.96], [x - n, y - r - neck]).line([x + n, y - r * 0.96], [x + n, y - r - neck]);
    if (fill > 0) {
        const t = y + r - 2 * r * fill;
        const a = (Math.asin((y - t) / r) * 180) / Math.PI;
        liquid(s, Sheet.arcPoints(x, y, r, 180 - a, 360 + a), t, x - r * Math.cos((a * Math.PI) / 180), x + r * Math.cos((a * Math.PI) / 180), tint);
    }
    return y - r - neck;
};
const flamePts = (x, y, h) => [[x, y], [x - h * 0.2, y - h * 0.22], [x - h * 0.17, y - h * 0.5], [x, y - h], [x + h * 0.17, y - h * 0.5], [x + h * 0.2, y - h * 0.22], [x, y]];
const bunsen = (s, x, y, h = 110, tint = 'blue', flame = 60) => {
    // x, y: the middle of the foot.
    s.line([x - 38, y], [x + 38, y], [x + 24, y - 12], [x + 8, y - 16], [x + 8, y - h], [x - 8, y - h], [x - 8, y - 16], [x - 24, y - 12], [x - 38, y]);
    s.box(x - 11, y - 38, 22, 12).line([x + 24, y - 6], [x + 62, y - 6]);
    s.line(...flamePts(x, y - h - 2, flame)).fill(flamePts(x, y - h - 2, flame), tint, 0.55);
};
const tripod = (s, x, y, w, h) => {
    s.line([x - w / 2, y], [x + w / 2, y]).line([x - w / 2 + 8, y], [x - w / 2 - 4, y + h]).line([x + w / 2 - 8, y], [x + w / 2 + 4, y + h]);
    for (let i = -w / 2 + 12; i < w / 2 - 8; i += 14) s.line([x + i, y - 4], [x + i + 8, y - 4]);
};
const funnel = (s, x, y, w, stem) => {
    // x, y: the tip of the cone.
    const h = w * 0.62;
    s.line([x - 6, y + stem], [x - 6, y], [x - w / 2, y - h], [x + w / 2, y - h], [x + 6, y], [x + 6, y + stem - 10], [x - 6, y + stem]);
};
const stand = (s, x, y, h, armY, reach) => {
    s.line([x - 60, y], [x + 60, y]).line([x - 60, y - 6], [x + 60, y - 6]).line([x, y - 6], [x, y - h]);
    if (armY !== undefined) s.line([x, armY], [x + reach, armY]).box(x - 7, armY - 7, 14, 14);
};
const bung = (s, x, y, w) => { s.poly([x - w / 2 - 3, y - 12], [x + w / 2 + 3, y - 12], [x + w / 2 - 2, y + 12], [x - w / 2 + 2, y + 12]); };
const pipe = (s, pts) => {
    // A delivery tube: two parallel lines around a path of level and upright pieces.
    const g = 4;
    const off = (side) => pts.map((p, i) => {
        const dir = (a, b) => { const d = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1; return [(b[0] - a[0]) / d, (b[1] - a[1]) / d]; };
        const u = i ? dir(pts[i - 1], p) : dir(p, pts[i + 1]);
        const w = i < pts.length - 1 ? dir(p, pts[i + 1]) : u;
        const n = [-(u[1] + w[1]) / 2, (u[0] + w[0]) / 2];
        const k = (side * g) / (n[0] ** 2 + n[1] ** 2 || 1);
        return [p[0] + n[0] * k, p[1] + n[1] * k];
    });
    s.line(...off(1)).line(...off(-1));
};
const bubbles = (s, x, y, n = 4, step = 16) => { for (let i = 0; i < n; i++) s.arc(x + (i % 2 ? 5 : -4), y - i * step, 4); };
const thermometer = (s, x, top, low) => { s.line([x - 4, low - 6], [x - 4, top], [x + 4, top], [x + 4, low - 6]).circle(x, low, 7).dot(x, low, 5).line([x, low - 6], [x, (top + low * 2) / 3]); };
const tags = (s, v, list) => { if (v.labels) list.forEach(([at, to, t]) => t && s.tag(at, to, t)); };

function drawTitration(s, v) {
    stand(s, 0, 560, 560, 90, 118);
    const x = 130;
    s.line([x - 13, 0], [x - 13, 330], [x - 5, 344], [x - 5, 384], [x, 396], [x + 5, 384], [x + 5, 344], [x + 13, 330], [x + 13, 0]);
    s.box(x - 9, 350, 18, 14).line([x + 9, 357], [x + 26, 357]).line([x + 26, 349], [x + 26, 365]);
    for (let y = 20; y <= 320; y += 15) s.line([x - 13, y], [x - 13 + (((y - 20) / 15) % 5 === 0 ? 14 : 8), y]);
    liquid(s, [[x - 13, 50], [x + 13, 50], [x + 13, 330], [x - 13, 330]], 50, x - 13, x + 13, v.top);
    s.dot(x, 410, 3);
    conical(s, x, 420, 130, 132, 0.32, v.flaskColour);
    s.box(x - 80, 553, 160, 7);
    tags(s, v, [[[x + 13, 140], [x + 90, 110], `burette: ${v.burette}`], [[x + 26, 357], [x + 90, 330], 'tap'], [[x + 40, 520], [x + 90, 470], `conical flask: ${v.flask}`], [[x + 70, 557], [x + 90, 540], 'white tile'], [[0, 200], [-40, 180], 'stand and clamp']]);
    if (v.indicator && v.labels) s.text(x + 98, 502, `with ${v.indicator}`, 24, 'left');
}

function drawElectrolysis(s, v) {
    beaker(s, -70, 120, 460, 230, 0.74, v.tint);
    for (const x of [90, 230]) s.box(x - 9, 50, 18, 230);
    s.text(66, 10, 'e^−', 24).text(256, 10, 'e^−', 24);
    s.line([90, 50], [90, -30], [142, -30]).line([230, 50], [230, -30], [178, -30]);
    // The longer line of a cell is +.
    s.line([142, -58], [142, -2]).line([152, -44], [152, -16]).line([168, -58], [168, -2]).line([178, -44], [178, -16]);
    s.text(120, -54, '+', 28).text(200, -54, '−', 28);
    s.midArrow([90, 40], [90, -30], 14, 0.6).midArrow([230, -30], [230, 40], 14, 0.6);
    if (v.gasLeft) bubbles(s, 62, 260);
    if (v.gasRight) bubbles(s, 258, 260);
    s.text(116, 322, `← ${v.minus}`, 24, 'right').text(204, 322, `${v.plus} →`, 24, 'left');
    tags(s, v, [[[81, 90], [-20, 64], 'anode (+)'], [[239, 90], [340, 64], 'cathode (−)'], [[360, 260], [420, 230], v.electrolyte]]);
    if (v.atAnode) s.text(-70, 392, `At the anode:  ${v.atAnode}`, 26, 'left');
    if (v.atCathode) s.text(-70, 436, `At the cathode:  ${v.atCathode}`, 26, 'left');
}

const FLAMES = [['Li^+', 'lithium', 'red', 'crimson red'], ['Na^+', 'sodium', 'yellow', 'golden yellow'], ['K^+', 'potassium', 'lilac', 'lilac'], ['Ca^{2+}', 'calcium', 'orange', 'brick red'], ['Sr^{2+}', 'strontium', 'red', 'red'], ['Ba^{2+}', 'barium', 'green', 'apple green'], ['Cu^{2+}', 'copper(II)', 'green', 'blue-green']];

function drawFlame(s, v) {
    const [ion, , tint, words] = FLAMES.find((f) => f[1] === v.metal);
    bunsen(s, 0, 300, 160, tint, 150);
    s.line([14, 46], [150, 6]).box(150, -2, 90, 16).arc(8, 48, 7);
    tags(s, v, [[[100, 21], [150, -40], 'wire loop with the salt'], [[8, 230], [90, 220], 'Bunsen burner']]);
    if (v.answer) s.text(-60, 60, ion, 36, 'right').text(-60, 104, words, 28, 'right');
    else s.text(-60, 80, '?', 40, 'right');
}

function drawTubes(s, v) {
    const list = linesOf(v.tubes).slice(0, 8).map((l) => l.split('|').map((p) => p.trim()));
    if (list.length === 0) throw new Error('Type one line for each test tube.');
    const gap = Math.max(130, ...list.flatMap(([name, tint = '', sign = '']) => [layout(name, 24).w, layout(sign, 22).w, layout(tint, 20).w])) + 22;
    const known = ['red', 'orange', 'yellow', 'green', 'blue', 'purple', 'lilac', 'pink', 'brown', 'black'];
    list.forEach(([name, tint = '', sign = '', below = ''], i) => {
        const x = i * gap;
        tube(s, x, 0, 44, 210, 0.45, known.find((c) => tint.toLowerCase().includes(c)) || '');
        if (/bubble|gas|fizz/i.test(sign)) bubbles(s, x + 22, 190, 5);
        if (/precipitate|solid/i.test(sign)) for (let k = 0; k < 9; k++) s.dot(x + 10 + (k % 5) * 6, 200 - Math.floor(k / 5) * 7 - (k % 2) * 4, 2.5);
        s.text(x + 22, -32, name, 24).text(x + 22, 244, sign, 22).text(x + 22, 274, below || tint, 20);
    });
    if (v.rack) s.line([-40, 60], [(list.length - 1) * gap + 84, 60]).line([-40, 74], [(list.length - 1) * gap + 84, 74]);
}

function drawGas(s, v) {
    conical(s, 0, 120, 170, 190, 0.3, '');
    bung(s, 0, 122, 54);
    // The thistle funnel goes below the liquid.
    s.line([-15, 296], [-15, 40]).line([-9, 296], [-9, 40]).line([-15, 40], [-34, 10], [10, 10], [-9, 40]);
    for (let k = 0; k < 7; k++) s.dot(-40 + k * 13, 303, 5);
    if (v.method === 'water') {
        pipe(s, [[14, 130], [14, 70], [160, 70], [160, 290], [300, 290], [300, 262]]);
        s.line([190, 170], [190, 320], [470, 320], [470, 170]);
        liquid(s, [[190, 196], [470, 196], [470, 320], [190, 320]], 196, 190, 470, '');
        s.line([264, 250], [264, 60], [336, 60], [336, 250]).line([264, 130], [336, 130]);
        s.line([236, 252], [286, 252]).line([314, 252], [364, 252]).line([240, 252], [240, 280]).line([360, 252], [360, 280]);
        bubbles(s, 300, 240, 6, 18);
        tags(s, v, [[[336, 90], [400, 60], v.gas], [[336, 150], [400, 120], 'gas jar'], [[440, 230], [500, 200], 'water'], [[362, 262], [500, 270], 'beehive shelf']]);
    } else {
        const up = v.method === 'downward';
        pipe(s, up ? [[14, 130], [14, 70], [300, 70], [300, -80]] : [[14, 130], [14, 70], [300, 70], [300, 270]]);
        const [t, b] = up ? [-110, 60] : [120, 300];
        s.line([258, up ? b : t], [258, up ? t : b], [342, up ? t : b], [342, up ? b : t]);
        tags(s, v, [[[342, (t + b) / 2], [400, (t + b) / 2 - 24], `gas jar: ${v.gas}`]]);
        s.text(300, up ? 100 : 332, up ? 'the gas is lighter than air' : 'the gas is heavier than air', 22);
    }
    tags(s, v, [[[-20, 24], [-70, 0], v.liquid], [[-45, 303], [-110, 280], v.solid], [[90, 66], [90, 24], 'delivery tube']]);
}

function drawFiltration(s, v) {
    funnel(s, 0, 150, 190, 90);
    s.line([-80, 36], [0, 138], [80, 36]);
    liquid(s, [[-60, 64], [60, 64], [2, 136], [-2, 136]], 64, -60, 60, v.tint);
    for (let k = 0; k < 7; k++) s.dot(-14 + (k % 4) * 9, 122 - Math.floor(k / 4) * 9, 3);
    conical(s, 0, 210, 170, 170, 0.28, v.tint);
    s.line([-190, -86], [-150, -70], [-46, 40]).line([-60, -120], [-40, 34]);
    tags(s, v, [[[70, 48], [130, 20], 'filter paper'], [[16, 118], [130, 80], `residue: ${v.residue}`], [[40, 100], [130, 130], 'funnel'], [[50, 350], [130, 320], `filtrate: ${v.filtrate}`], [[-56, -80], [-10, -100], 'glass rod']]);
}

function drawDistillation(s, v) {
    const top = flask(s, 0, 230, 80, 0.45, v.tint, 110);
    bung(s, 0, top - 2, 44);
    thermometer(s, 0, top - 90, top + 62);
    // The side arm and the condenser slope down to the beaker.
    const slope = (x) => 90 + (x - 22) * 0.42;
    s.line([22, slope(22)], [470, slope(470)]).line([22, slope(22) + 13], [462, slope(462) + 13]);
    s.poly([140, slope(140) - 24], [390, slope(390) - 24], [390, slope(390) + 38], [140, slope(140) + 38]);
    if (v.fractional) {
        for (let k = 0; k < 6; k++) s.circle(-8 + (k % 2) * 16, top + 74 + k * 6, 5);
    }
    s.line([360, slope(360) + 38], [360, slope(360) + 74]).line([370, slope(370) + 38], [370, slope(370) + 74]).arrow([365, slope(365) + 122], [365, slope(365) + 80]);
    s.line([160, slope(160) - 24], [160, slope(160) - 54]).line([170, slope(170) - 24], [170, slope(170) - 54]).arrow([165, slope(165) - 58], [165, slope(165) - 96]);
    beaker(s, 430, 330, 110, 110, 0.35, '');
    s.dot(468, slope(468) + 24, 3);
    tripod(s, 0, 316, 150, 180);
    bunsen(s, 0, 496, 90, 'blue', 60);
    tags(s, v, [[[4, top - 60], [60, top - 90], 'thermometer'], [[260, slope(260) - 24], [300, slope(260) - 80], 'condenser'], [[-60, 250], [-110, 230], v.mixture], [[540, 400], [580, 380], `distillate: ${v.distillate}`]]);
    if (v.labels) s.text(350, slope(365) + 110, 'cold water in', 22, 'right').text(165, slope(165) - 116, 'water out', 22);
}

function drawCrystals(s, v) {
    s.arc(0, 0, 100, 180, 360, 62).line([-112, 0], [112, 0]);
    s.fill(Sheet.arcPoints(0, 0, 92, 200, 340, 56), v.tint, v.tint ? 0.45 : 0.1);
    beaker(s, -80, 60, 160, 130, 0.5, '');
    bubbles(s, -30, 180, 3); bubbles(s, 30, 180, 3);
    tripod(s, 0, 196, 200, 170);
    bunsen(s, 0, 366, 90, 'blue', 56);
    for (const x of [-50, 0, 50]) s.line([x, -20], [x + 8, -34], [x - 6, -48], [x + 4, -66]);
    // Afterwards: crystals in a dish.
    s.arrow([160, 60], [250, 60]).text(205, 30, 'leave to cool', 22);
    s.line([290, 40], [300, 92], [500, 92], [510, 40]);
    for (let k = 0; k < 7; k++) {
        const x = 318 + k * 26;
        const pts = [[x, 88], [x - 9, 74], [x, 56 + (k % 3) * 6], [x + 9, 74]];
        s.poly(...pts).fill(pts, v.tint, 0.4);
    }
    tags(s, v, [[[-80, 24], [-140, 0], 'evaporating dish'], [[-60, 150], [-140, 130], 'water bath'], [[420, 74], [470, 0], v.crystals]]);
}

function drawChromatography(s, v) {
    const spots = linesOf(v.spots).slice(0, 6).map((l) => {
        const [name, list = ''] = l.split(':');
        return [name.trim(), numbers(list).map((n) => Math.min(1, Math.max(0, n)))];
    });
    if (spots.length === 0) throw new Error('Type one line for each spot, for example Ink: 0.3, 0.7.');
    const w = Math.max(220, spots.length * 104 + 40);
    s.line([-40, 0], [-40, 420], [w + 40, 420], [w + 40, 0]);
    liquid(s, [[-40, 384], [w + 40, 384], [w + 40, 420], [-40, 420]], 384, -40, w + 40, '');
    s.line([-60, -10], [w + 60, -10]).box(0, -10, w, 412);
    const [base, front] = [350, 50];
    s.line([0, base], [w, base]).dash([0, front], [w, front]);
    spots.forEach(([name, list], i) => {
        const x = 20 + (i + 0.5) * ((w - 40) / spots.length);
        s.dot(x, base, 5).text(x, base + 20, name, 18);
        list.forEach((f) => {
            const y = base - f * (base - front);
            s.arc(x, y, 15, 0, 360, 10).fill(Sheet.arcPoints(x, y, 15, 0, 360, 10), '', 0.35);
            if (v.values) s.text(x + 20, y, String(f), 18, 'left');
        });
    });
    tags(s, v, [[[w, front], [w + 80, front - 10], 'solvent front'], [[w, base], [w + 80, base - 30], 'start line (pencil)'], [[w + 20, 400], [w + 80, 396], v.solvent], [[w, 180], [w + 80, 170], 'filter paper']]);
}

function drawSeparating(s, v) {
    const pear = (y0, y1) => {
        const half = (y) => (y < 60 ? 14 + ((y - 20) / 40) * 40 : y < 130 ? 54 + ((y - 60) / 70) * 34 : 88 - ((y - 130) / 170) * 80);
        const ys = Array.from({ length: 24 }, (_, i) => y0 + ((y1 - y0) * i) / 23);
        return [...ys.map((y) => [half(y), y]), ...ys.reverse().map((y) => [-half(y), y])];
    };
    const all = pear(20, 300);
    s.line([14, -14], ...all.slice(0, 24), [8, 400]).line([-14, -14], ...all.slice(24).reverse(), [-8, 390], [8, 400]);
    s.box(-20, -34, 40, 20).box(-15, 318, 30, 20).line([15, 328], [44, 328]).line([44, 318], [44, 338]);
    s.fill(pear(100, 170), v.upperColour, v.upperColour ? 0.45 : 0.12).fill(pear(170, 300), v.lowerColour, v.lowerColour ? 0.45 : 0.28);
    s.line([-81, 100], [81, 100]).line([-69, 170], [69, 170]);
    beaker(s, -70, 420, 140, 110, 0.3, v.lowerColour);
    tags(s, v, [[[76, 130], [130, 110], v.upper], [[50, 220], [130, 210], v.lower], [[44, 328], [130, 320], 'tap'], [[20, -24], [130, -30], 'stopper']]);
}

const solution = 'dilute hydrochloric acid';

export const CHEMISTRY = {
    equation: {
        group: E, name: 'Chemical equation', editor: 'equation',
        fields: [text('left', 'Reacting', 'H2 + O2', 'Or the whole equation: H2 + O2 -> H2O. Ions: Fe^3+, SO4^2-'), text('right', 'Made', 'H2O'), choice('arrow', 'Arrow', 'one', [['one', '→ goes to'], ['both', '⇌ goes both ways']]), text('above', 'Above the arrow', ''), text('below', 'Below the arrow', '')],
        draw: drawEquation, note: equationNote,
    },
    titration: { group: P, name: 'Titration', fields: [text('burette', 'In the burette', solution), text('flask', 'In the flask', 'sodium hydroxide'), text('indicator', 'Indicator', 'phenolphthalein'), colour('top', 'Colour in the burette', ''), colour('flaskColour', 'Colour in the flask', 'pink'), labels], draw: drawTitration },
    electrolysis: {
        group: P, name: 'Electrolysis cell',
        fields: [text('electrolyte', 'Electrolyte', 'copper(II) sulfate solution'), colour('tint', 'Its colour', 'blue'), text('minus', 'Negative ions', 'SO_4^{2−}, OH^−'), text('plus', 'Positive ions', 'Cu^{2+}, H^+'), text('atAnode', 'At the anode', '4OH^− → 2H_2O + O_2 + 4e^−'), text('atCathode', 'At the cathode', 'Cu^{2+} + 2e^− → Cu'),
            { id: 'gasLeft', label: 'Gas at the anode', type: 'check', value: true }, { id: 'gasRight', label: 'Gas at the cathode', type: 'check', value: false }, labels],
        draw: drawElectrolysis, note: () => 'These values are for electrodes of carbon or platinum. With copper electrodes the anode dissolves instead.',
    },
    flametest: { group: P, name: 'Flame test', fields: [choice('metal', 'Metal ion', 'sodium', FLAMES.map((f) => [f[1], f[1]])), { id: 'answer', label: 'Show the colour in words', type: 'check', value: true }, labels], draw: drawFlame },
    testtubes: { group: P, name: 'Test tube reactions', fields: [{ id: 'tubes', label: 'One line for each tube: name | colour | what happens', type: 'lines', value: 'Fe^{2+} + NaOH | green | precipitate\nFe^{3+} + NaOH | brown | precipitate\nCu^{2+} + NaOH | blue | precipitate\nCO_3^{2−} + acid | colourless | bubbles', hint: '“precipitate” and “bubbles” are drawn.' }, { id: 'rack', label: 'In a rack', type: 'check', value: true }], draw: drawTubes },
    gasprep: { group: P, name: 'Preparing a gas', fields: [choice('method', 'Collect the gas', 'water', [['water', 'Over water'], ['upward', 'In a jar standing up (heavier than air)'], ['downward', 'In a jar upside down (lighter than air)']]), text('gas', 'Gas', 'hydrogen'), text('liquid', 'Liquid', solution), text('solid', 'Solid', 'zinc'), labels], draw: drawGas },
    filtration: { group: P, name: 'Filtration', fields: [text('residue', 'Residue', 'sand'), text('filtrate', 'Filtrate', 'salt solution'), colour('tint', 'Colour of the liquid', ''), labels], draw: drawFiltration },
    distillation: { group: P, name: 'Distillation', fields: [text('mixture', 'Mixture', 'salt solution'), text('distillate', 'Distillate', 'pure water'), colour('tint', 'Colour of the mixture', ''), { id: 'fractional', label: 'Fractional: beads in the neck', type: 'check', value: false }, labels], draw: drawDistillation },
    crystallisation: { group: P, name: 'Crystallisation', fields: [text('crystals', 'Crystals', 'copper(II) sulfate crystals'), colour('tint', 'Colour', 'blue'), labels], draw: drawCrystals },
    chromatography: { group: P, name: 'Paper chromatography', fields: [{ id: 'spots', label: 'One line for each spot: name: how far (0 to 1)', type: 'lines', value: 'red: 0.8\nblue: 0.45\nblack: 0.45, 0.8', hint: 'How far a colour moved, divided by how far the solvent moved (R_f).' }, text('solvent', 'Solvent', 'water'), { id: 'values', label: 'Write the R_f values', type: 'check', value: true }, labels], draw: drawChromatography },
    separating: { group: P, name: 'Separating funnel', fields: [text('upper', 'Upper liquid', 'oil'), text('lower', 'Lower liquid', 'water'), colour('upperColour', 'Colour of the upper', 'yellow'), colour('lowerColour', 'Colour of the lower', ''), labels], draw: drawSeparating },
};
