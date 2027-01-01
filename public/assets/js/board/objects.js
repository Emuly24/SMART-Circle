/**
 * Objects the author can change after placing them: "Change the numbers and the drawing follows".
 * An object is a 'shape' event with `object: { key, v, m }`: what it is, its values and where it stands. The lines are
 * saved with it, so replays and handouts never need this file.
 *
 * To add one: an entry with group ("Subject · Topic"), name, fields and draw(sheet, values). Optional: note(values) says
 * something useful under the form, steps(values) lets the author reveal the working step by step.
 */
import { transformed } from './board-geom.js';
import { MATHS } from './objects-maths.js';
import { GEOMETRY } from './objects-geometry.js';
import { CHEMISTRY } from './objects-chemistry.js';
import { PHYSICS } from './objects-physics.js';
import { Sheet } from './kit.js';

export const OBJECTS = { ...MATHS, ...GEOMETRY, ...CHEMISTRY, ...PHYSICS };
export const OBJECT_GROUPS = [...new Set(Object.values(OBJECTS).map((o) => o.group))];

const COLOURS = { white: '#FFFFFF', red: '#C62828', orange: '#EF6C00', yellow: '#F2A900', green: '#157A52', blue: '#1D4E89', purple: '#7B3FA0', lilac: '#B39DDB', pink: '#EC407A', brown: '#7A4B2A', black: '#14213D' };
export const COLOUR_NAMES = Object.keys(COLOURS).filter((c) => c !== 'white');

export const defaults = (key) => Object.fromEntries(OBJECTS[key].fields.map((f) => [f.id, f.value]));

/** Values as the drawing may use them: known fields only, numbers inside their limits. */
export function clean(key, values) {
    const out = {};
    for (const f of OBJECTS[key].fields) {
        let v = values?.[f.id] ?? f.value;
        if (f.type === 'number') {
            v = v === '' || !Number.isFinite(Number(v)) ? f.value : Number(v);
            v = Math.min(f.max ?? Infinity, Math.max(f.min ?? -Infinity, v));
        } else if (f.type === 'check') v = Boolean(v);
        else if (f.type === 'choice') v = f.options.some(([o]) => o === v) ? v : f.value;
        else v = String(v).slice(0, 600);
        out[f.id] = v;
    }
    if (Number.isInteger(values?.step)) out.step = Math.max(0, values.step);

    return out;
}

/** How many steps of the working there are (0: none) and how many are shown. */
export function stepsOf(key, values) {
    const v = clean(key, values);
    const all = OBJECTS[key].steps ? OBJECTS[key].steps(v) : 0;
    return { all, shown: Math.min(all, v.step ?? all) };
}

/** The drawing in its own measure. Throws an Error with a sentence for the author when the values make no sense. */
export function drawObject(key, values) {
    const v = clean(key, values);
    const sheet = new Sheet();
    OBJECTS[key].draw(sheet, { ...v, step: stepsOf(key, v).shown });
    const r1 = (n) => Math.round(n * 10) / 10;
    const round = (pts) => pts.map(([x, y]) => [r1(x), r1(y)]);

    return {
        v,
        box: sheet.extent(),
        paths: sheet.paths.map(round),
        fills: sheet.fills.map((f) => ({ pts: round(f.pts), alpha: f.alpha, ...(f.color ? { color: COLOURS[f.color] || f.color } : {}) })),
        labels: sheet.labels.map((l) => ({ ...l, x: r1(l.x), y: r1(l.y), size: r1(l.size) })),
    };
}

/** The item for the board. `m` is where it stands; without it, its middle comes to `at`. */
export function makeObject(key, values, { at = [800, 500], m = null, color, width, id, t }) {
    const { v, box, paths, fills, labels } = drawObject(key, values);
    // Larger than the page: as large as fits.
    const fit = Math.min(1, 1480 / (box[2] - box[0]), 940 / (box[3] - box[1]));
    const place = m || [fit, 0, 0, fit, at[0] - (fit * (box[0] + box[2])) / 2, at[1] - (fit * (box[1] + box[3])) / 2];
    const item = transformed({ type: 'shape', key, color, width, paths, labels, fills, object: { key, v } }, place, id, t);
    item.width = width;

    return item;
}

