/** Circuits, rays, forces and motion. See objects.js. */
import { between, linesOf, num, numbers, polar } from './kit.js';

const E = 'Physics · Electricity';
const L = 'Physics · Light';
const M = 'Physics · Forces and motion';
const text = (id, label, value, hint = '') => ({ id, label, type: 'text', value, hint });
const number = (id, label, value, min, max, step = 1) => ({ id, label, type: 'number', value, min, max, step });
const choice = (id, label, value, options) => ({ id, label, type: 'choice', value, options });
const check = (id, label, value) => ({ id, label, type: 'check', value });

/* ---------- Circuits ---------- */

export function circuit(v) {
    const r = numbers(v.resistors).filter((n) => n > 0).slice(0, 5);
    if (r.length === 0) throw new Error('Type the resistances, for example 2, 4.');
    const total = v.kind === 'series' ? r.reduce((a, b) => a + b, 0) : 1 / r.reduce((a, b) => a + 1 / b, 0);
    const volts = v.cells * v.volts;
    return { r, total, volts, current: volts / total, each: r.map((x) => (v.kind === 'series' ? { V: (volts / total) * x, I: volts / total } : { V: volts, I: volts / x })) };
}

/** A part on a level wire, its middle at (x, y), 30 to each side. */
const parts = {
    resistor: (s, x, y) => s.box(x - 30, y - 11, 60, 22),
    lamp: (s, x, y) => { s.circle(x, y, 22).line([x - 15.5, y - 15.5], [x + 15.5, y + 15.5]).line([x + 15.5, y - 15.5], [x - 15.5, y + 15.5]); s.line([x - 30, y], [x - 22, y]).line([x + 22, y], [x + 30, y]); },
    ammeter: (s, x, y) => { s.circle(x, y, 22).text(x, y, 'A', 26).line([x - 30, y], [x - 22, y]).line([x + 22, y], [x + 30, y]); },
    open: (s, x, y) => { s.dot(x - 24, y, 4).dot(x + 24, y, 4).line([x - 30, y], [x - 24, y], [x + 18, y - 24]).line([x + 24, y], [x + 30, y]); },
    closed: (s, x, y) => { s.dot(x - 24, y, 4).dot(x + 24, y, 4).line([x - 30, y], [x + 30, y]); },
};
const upright = (s, x, y0, y1) => s.line([x, y0], [x, y1]);

function drawCircuit(s, v) {
    const { r, volts, current, total, each } = circuit(v);
    const [w, h] = [Math.max(460, v.kind === 'series' ? r.length * 140 + 40 : r.length * 120 + 120), 300];
    // Cells along the top: the long line is +.
    const cells = Math.round(v.cells);
    const half = cells * 14;
    const x0 = w * 0.3;
    s.line([0, 0], [x0 - half + 7, 0]);
    for (let i = 0; i < cells; i++) {
        const x = x0 - half + i * 28 + 7;
        s.line([x, -26], [x, 26]).line([x + 14, -13], [x + 14, 13]);
        if (i < cells - 1) s.line([x + 14, 0], [x + 28, 0]);
    }
    const end = x0 - half + (cells - 1) * 28 + 21;
    s.text(x0, -48, `${num(volts)} V`, 26).text(x0 - half - 14, -24, '+', 24);
    const sw = w * 0.72;
    s.line([end, 0], [sw - 30, 0]).line([sw + 30, 0], [w, 0]);
    parts[v.switch](s, sw, 0);
    const meter = v.meters;
    if (meter) {
        // The ammeter stands in the left side.
        s.line([0, 0], [0, 120]).circle(0, 142, 22).text(0, 142, 'A', 26).line([0, 164], [0, h]);
        if (v.answers) s.text(-32, 142, v.switch === 'open' ? '0 A' : `${num(current)} A`, 24, 'right');
    } else upright(s, 0, 0, h);
    const flows = v.switch === 'closed';
    if (flows) s.midArrow([0, 0], [0, 100], 14, 0.55).text(24, 56, 'I', 26);
    const value = (i) => `${num(r[i])} Ω`;
    if (v.kind === 'series') {
        upright(s, w, 0, h);
        let x = 0;
        r.forEach((_, i) => {
            const m = ((i + 0.5) * w) / r.length;
            s.line([x, h], [m - 30, h]);
            parts[v.part](s, m, h);
            s.text(m, h - 40, value(i), 24);
            if (meter) {
                s.line([m - 46, h], [m - 46, h + 66], [m - 22, h + 66]).line([m + 46, h], [m + 46, h + 66], [m + 22, h + 66]).circle(m, h + 66, 22).text(m, h + 66, 'V', 26);
                if (v.answers) s.text(m, h + 108, flows ? `${num(each[i].V)} V` : '0 V', 22);
            }
            x = m + 30;
        });
        s.line([x, h], [w, h]);
    } else {
        // Branches between the two level wires at y = 130 and y = h.
        const xs = r.map((_, i) => (r.length === 1 ? w : 130 + ((w - 130) * i) / (r.length - 1)));
        s.line([w, 0], [w, 90]).line([xs[0], 90], [w, 90]).line([0, h], [w, h]);
        xs.forEach((x, i) => {
            if (v.part === 'lamp') { s.line([x, 90], [x, 170]).line([x, 214], [x, h]).circle(x, 192, 22).line([x - 15.5, 176.5], [x + 15.5, 207.5]).line([x + 15.5, 176.5], [x - 15.5, 207.5]); }
            else s.line([x, 90], [x, 162]).box(x - 11, 162, 22, 60).line([x, 222], [x, h]);
            s.text(x + 28, 180, value(i), 22, 'left');
            if (v.answers) s.text(x + 28, 208, flows ? `${num(each[i].I)} A` : '0 A', 22, 'left');
            if (i < xs.length - 1) s.dot(x, h, 5);
            if (i > 0 && i < xs.length - 1) s.dot(x, 90, 5);
            if (i === xs.length - 1 && r.length > 1) s.dot(x, 90, 5);
        });
    }
    if (v.answers) s.text(w / 2, h + (v.kind === 'series' && meter ? 154 : 50), `total resistance ${num(total)} Ω`, 24);
}

/* ---------- Rays ---------- */

/** Where the image is: v > 0 on the far side of a lens (in front of a mirror) and real. */
export function image(kind, f, u) {
    const F = kind === 'convexlens' || kind === 'concavemirror' ? f : -f;
    if (Math.abs(u - F) < 1e-9) return null;
    const at = (u * F) / (u - F);
    return { at, size: -at / u, real: at > 0 };
}
const words = (i) => (i ? `${i.real ? 'real' : 'virtual'}, ${i.size < 0 ? 'upside down' : 'upright'}, ${Math.abs(Math.abs(i.size) - 1) < 0.01 ? 'same size' : Math.abs(i.size) > 1 ? 'larger' : 'smaller'}` : 'no image: the rays leave parallel');

function drawRays(s, v) {
    const lens = v.kind.endsWith('lens');
    const img = image(v.kind, v.f, v.u);
    const reach = Math.max(v.u, 2 * v.f, img ? Math.min(Math.abs(img.at), v.u * 4) : 0) * 1.12;
    const k = 440 / reach;
    // Larger images need a smaller object.
    const h = Math.min(100, 190 / Math.max(1, Math.abs(img?.size ?? 1)));
    const u = v.u * k;
    const f = v.f * k;
    const side = lens ? 1 : -1;        // which way the image distance is measured
    s.line([-470, 0], [470, 0]);
    const H = 210;
    if (v.kind === 'convexlens') {
        const c = (dir) => Array.from({ length: 21 }, (_, i) => { const y = -H + i * (H / 10); return [dir * 22 * (1 - (y / H) ** 2), y]; });
        s.line(...c(-1)).line(...c(1));
    } else if (v.kind === 'concavelens') {
        const c = (dir) => Array.from({ length: 21 }, (_, i) => { const y = -H + i * (H / 10); return [dir * (8 + 14 * (y / H) ** 2), y]; });
        s.poly(...c(-1), ...c(1).reverse());
    } else {
        // Concave: the hollow side faces the object, on the left.
        const bend = v.kind === 'concavemirror' ? -26 : 26;
        const c = Array.from({ length: 21 }, (_, i) => { const y = -H + i * (H / 10); return [bend * (y / H) ** 2, y]; });
        s.line(...c);
        c.filter((_, i) => i % 2 === 0).forEach(([x, y]) => s.line([x, y], [x + 14, y - 12]));
    }
    s.dash([0, -H], [0, H], 5, 9);
    for (const [x, name] of [[-f, 'F'], [f, 'F'], [-2 * f, lens ? '2F' : 'C'], [2 * f, lens ? '2F' : 'C']]) {
        if (Math.abs(x) > 460 || (!lens && (v.kind === 'concavemirror') !== x < 0)) continue;
        s.dot(x, 0, 5).text(x, 24, name, 22);
    }
    const top = [-u, -h];
    s.arrow([-u, 0], top, 18).text(-u, 48, 'object', 20).text(-u, -h - 18, 'O', 22);
    const tip = img ? [side * img.at * k, -h * img.size] : null;
    const to = (from, dir, x) => [x, from[1] + (dir[1] / dir[0]) * (x - from[0])];
    const ray = (hit) => {
        s.line(top, hit).midArrow(top, hit);
        // After the lens or mirror the ray goes through the image, or as if it came from it.
        const out = 460 * side;
        // At the focus both leave parallel, the way the ray through F goes.
        const dir = tip ? [tip[0] - hit[0], tip[1] - hit[1]] : [side * f, h];
        let far = to(hit, dir, out);
        if (Math.abs(far[1]) > 250) far = [hit[0] + (dir[0] / dir[1]) * (Math.sign(far[1]) * 250 - hit[1]), Math.sign(far[1]) * 250];
        s.line(hit, far).midArrow(hit, far);
        if (tip && !img.real) s.dash(hit, tip, 9, 8);
    };
    ray([0, -h]);
    ray([0, 0]);
    if (tip && Math.abs(tip[0]) < 470) {
        if (img.real) s.line([tip[0], 0], tip);
        else s.dash([tip[0], 0], tip, 8, 6);
        const near = Math.abs(tip[0] + u) < 74 ? 72 : 48;
        s.head([tip[0], 0], tip, 18).text(tip[0], tip[1] < 0 ? near : -22, 'image', 20);
    }
    if (v.words) s.text(0, 262, words(img), 26);
}

/* ---------- Forces ---------- */

const WAYS = { up: 90, down: 270, left: 180, right: 0 };
export function forces(src) {
    return linesOf(src).map((l) => {
        const m = l.match(/^(.*?)[,:]?\s+(up|down|left|right|-?\d+(?:\.\d+)?\s*°)\s*[,:]?\s*(\d+(?:\.\d+)?)?\s*N?\s*$/i);
        if (!m) throw new Error(`“${l}” can not be read. Write it like: weight, down, 20`);
        return { name: m[1].replace(/[,:]\s*$/, '').trim(), at: WAYS[m[2].toLowerCase()] ?? parseFloat(m[2]), size: m[3] === undefined ? null : Number(m[3]) };
    });
}
export function resultant(list) {
    const x = list.reduce((t, f) => t + (f.size || 0) * Math.cos((f.at * Math.PI) / 180), 0);
    const y = list.reduce((t, f) => t + (f.size || 0) * Math.sin((f.at * Math.PI) / 180), 0);
    const size = Math.hypot(x, y);
    return { size: size < 1e-6 ? 0 : size, at: ((Math.atan2(y, x) * 180) / Math.PI + 360) % 360 };
}
const way = (a) => Object.keys(WAYS).find((w) => Math.abs(WAYS[w] - a) < 0.5) || `at ${num(a, 1)}° from the right, anticlockwise`;

function drawForces(s, v) {
    const list = forces(v.forces);
    if (list.length === 0) throw new Error('Type at least one force.');
    const [w, h] = [130, 84];
    if (v.body === 'dot') s.dot(0, 0, 9);
    else s.box(-w / 2, -h / 2, w, h).text(0, 0, v.name, 26);
    if (v.ground) {
        s.line([-190, h / 2], [190, h / 2]);
        for (let x = -180; x < 190; x += 24) s.line([x, h / 2], [x - 12, h / 2 + 14]);
    }
    const most = Math.max(...list.map((f) => f.size || 0), 1e-9);
    const draw = (f, extra = 0) => {
        const a = (f.at * Math.PI) / 180;
        const edge = v.body === 'dot' ? 10 : Math.min(w / 2 / Math.max(1e-9, Math.abs(Math.cos(a))), h / 2 / Math.max(1e-9, Math.abs(Math.sin(a))));
        const len = 60 + 120 * ((f.size ?? most * 0.6) / most);
        const [p, q] = [polar(0, 0, edge, f.at), polar(0, 0, edge + len, f.at)];
        s.arrow(p, q, 20);
        const label = `${f.name}${f.size === null ? '' : ` ${num(f.size)} N`}`;
        const c = Math.cos(a);
        if (Math.abs(c) < 0.5) s.text(q[0], q[1] + (Math.sin(a) > 0 ? -24 : 26), label, 26);
        else s.text(q[0] + (c > 0 ? 12 : -12), q[1] + extra, label, 26, c > 0 ? 'left' : 'right');
    };
    list.forEach((f) => draw(f));
    if (v.answers && list.every((f) => f.size !== null)) {
        const r = resultant(list);
        const low = Math.max(...s.paths.flat().map((p) => p[1]), h / 2);
        s.text(0, low + 74, r.size === 0 ? 'The forces balance: resultant 0 N' : `Resultant ${num(r.size)} N ${way(r.at)}`, 26);
    }
}

/* ---------- Motion graphs ---------- */

export function motion(v) {
    const pts = linesOf(v.points.replace(/[;]/g, '\n')).flatMap((l) => (l.match(/-?\d+(?:\.\d+)?\s*,\s*-?\d+(?:\.\d+)?/g) || [])).map((p) => p.split(',').map(Number));
    if (pts.length < 2 || pts.some((p, i) => i && p[0] <= pts[i - 1][0])) throw new Error('Type at least two points as time, value. The time must grow.');
    const parts_ = pts.slice(1).map((p, i) => ({ slope: (p[1] - pts[i][1]) / (p[0] - pts[i][0]), area: ((p[1] + pts[i][1]) / 2) * (p[0] - pts[i][0]) }));
    return { pts, parts: parts_, area: parts_.reduce((t, p) => t + p.area, 0) };
}

function drawMotion(s, v) {
    const { pts, parts: list, area } = motion(v);
    const ys = pts.map((p) => p[1]);
    const speed = v.kind === 'vt';
    const at = s.axes({ x: [0, Math.max(...pts.map((p) => p[0]))], y: [Math.min(0, ...ys), Math.max(...ys, 1) * 1.05], w: 560, h: 340, grid: v.grid, xName: 'time (s)', yName: speed ? 'velocity (m/s)' : 'distance (m)' });
    if (speed && v.area) s.fill([at(pts[0][0], 0), ...pts.map((p) => at(...p)), at(pts[pts.length - 1][0], 0)], '', 0.2);
    s.line(...pts.map((p) => at(...p)));
    pts.forEach((p) => s.dot(...at(...p), 5));
    if (!v.answers) return;
    list.forEach((p, i) => {
        const [x, y] = between(at(...pts[i]), at(...pts[i + 1]));
        const side = p.slope > 0 ? 'right' : p.slope < 0 ? 'left' : 'center';
        s.text(x + { right: -14, left: 14, center: 0 }[side], y - (side === 'center' ? 24 : 10), `${num(p.slope)} ${speed ? 'm/s^2' : 'm/s'}`, 20, side);
    });
    if (speed) s.text(280, 404, `distance = area under the graph = ${num(area)} m`, 26);
}

const answers = check('answers', 'Show the answers', true);

export const PHYSICS = {
    circuit: {
        group: E, name: 'Circuit', fields: [choice('kind', 'Parts are', 'series', [['series', 'In series'], ['parallel', 'In parallel']]), choice('part', 'Parts', 'resistor', [['resistor', 'Resistors'], ['lamp', 'Lamps']]), text('resistors', 'Resistances in Ω', '2, 4'), number('cells', 'Cells', 2, 1, 6), number('volts', 'Volts of each cell', 1.5, 0.1, 100, 0.1), choice('switch', 'Switch', 'closed', [['closed', 'Closed'], ['open', 'Open']]), check('meters', 'With meters', true), answers],
        draw: drawCircuit, note: (v) => { const c = circuit(v); return `Total ${num(c.total)} Ω; with the switch closed ${num(c.current)} A flows.`; },
    },
    rays: {
        group: L, name: 'Ray diagram', fields: [choice('kind', 'Lens or mirror', 'convexlens', [['convexlens', 'Convex (converging) lens'], ['concavelens', 'Concave (diverging) lens'], ['concavemirror', 'Concave mirror'], ['convexmirror', 'Convex mirror']]), number('f', 'Focal length (cm)', 10, 0.5, 1000, 0.5), number('u', 'Object distance (cm)', 25, 0.5, 5000, 0.5), check('words', 'Describe the image', true)],
        draw: drawRays, note: (v) => { const i = image(v.kind, v.f, v.u); return i ? `Image ${num(Math.abs(i.at))} cm from the ${v.kind.endsWith('lens') ? 'lens' : 'mirror'}: ${words(i)}. Magnification ${num(Math.abs(i.size))}.` : 'The object is at the focus: no image forms.'; },
    },
    freebody: { group: M, name: 'Forces on a body', fields: [{ id: 'forces', label: 'One force on each line: name, direction, newtons', type: 'lines', value: 'weight, down, 20\nreaction, up, 20\npull, right, 12\nfriction, left, 5', hint: 'Direction: up, down, left, right, or an angle such as 30°.' }, choice('body', 'Body', 'box', [['box', 'Box'], ['dot', 'Dot']]), text('name', 'Its name', 'box'), check('ground', 'On the ground', false), answers], draw: drawForces },
    motiongraph: { group: M, name: 'Motion graph', fields: [choice('kind', 'Graph', 'vt', [['vt', 'Velocity and time'], ['dt', 'Distance and time']]), { id: 'points', label: 'Points: time, value', type: 'lines', value: '0, 0\n4, 12\n10, 12\n16, 0', hint: '' }, check('area', 'Shade the area (velocity)', true), check('grid', 'With a grid', true), answers], draw: drawMotion },
};
