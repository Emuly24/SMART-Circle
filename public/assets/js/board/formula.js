/**
 * Lays out mathematics as lines and labels: fractions, powers, indices, roots, limits, sums, integrals, matrices and
 * systems of equations. The same easy notation as in notes (x^2, H_2O, \alpha, <=), and these words with braces:
 *   frac{a}{b}  sqrt{x}  cbrt{x}  root{n}{x}  lim_{x->0}  sum_{i=1}^{n}  int_{0}^{1}  matrix{1,2;3,4}  det{..}  cases{..;..}
 * Pure: letter widths come from a table (Inter), so it works in tests and on any device.
 */
import { prettify } from './board-core.js';

const WIDTHS = { 0.24: 'ijl′', 0.28: " !',.:I·", 0.32: ';`t|', 0.36: '()/[\\]fr∫', 0.4: '1', 0.44: '-_{}°₀²³', 0.48: '"^', 0.52: '*?sε∮–', 0.56: '7JLackvxyzγ', 0.68: '+<=>AKVXY~αΔΣ−×÷±≠≈≤≥∅¬∀∇', 0.72: 'CDφ∝∪∩∧∨∏', 0.76: 'GHNOQUΩ', 0.8: 'wω', 0.84: '∓⇌⊂⊆↑↓½', 0.88: 'm∈∉', 0.92: 'M∞', 0.96: '@→←⇒', 1: '%W—', 1.36: '⇔' };
const WIDE = new Map(Object.entries(WIDTHS).flatMap(([w, chars]) => [...chars].map((c) => [c, Number(w)])));
export const widthOf = (text, size) => [...text].reduce((w, c) => w + (WIDE.get(c) ?? 0.62), 0) * size;

/* ---------- Reading ---------- */

const WORDS = { frac: 2, sqrt: 1, cbrt: 1, root: 2, matrix: 1, det: 1, cases: 1, bar: 1, vec: 1, lim: 0, sum: 0, prod: 0, int: 0, oint: 0 };
const BIG = { lim: 'lim', sum: '∑', prod: '∏', int: '∫', oint: '∮' };

/** The text between the brace at `i` and its partner; [inside, next place]. */
function braced(src, i) {
    let depth = 0;
    for (let k = i; k < src.length; k++) {
        if (src[k] === '{') depth++;
        else if (src[k] === '}' && --depth === 0) return [src.slice(i + 1, k), k + 1];
    }
    return [src.slice(i + 1), src.length];
}

/** Splits at a character that is not inside braces. */
export function splitOutside(src, mark) {
    const out = [''];
    let depth = 0;
    for (const c of src) {
        if (c === '{') depth++;
        if (c === '}') depth--;
        if (c === mark && depth <= 0) out.push('');
        else out[out.length - 1] += c;
    }
    return out;
}

function read(src) {
    const atoms = [];
    let text = '';
    const flush = () => {
        if (text) atoms.push({ kind: 'text', text: prettify(text) });
        text = '';
    };
    for (let i = 0; i < src.length;) {
        const rest = src.slice(i);
        const word = rest.match(/^\\?(frac|sqrt|cbrt|root|matrix|det|cases|bar|vec|lim|sum|prod|oint|int)(?![A-Za-z])/);
        const before = src[i - 1] || ' ';
        if (word && !/[A-Za-z]/.test(before) && (WORDS[word[1]] === 0 || src[i + word[0].length] === '{')) {
            flush();
            i += word[0].length;
            const args = [];
            for (let n = 0; n < WORDS[word[1]]; n++) {
                if (src[i] !== '{') break;
                const [inside, next] = braced(src, i);
                args.push(inside);
                i = next;
            }
            atoms.push(WORDS[word[1]] === 0 ? { kind: 'big', name: word[1] } : { kind: word[1], args });
            continue;
        }
        // (a+b)/(c), (a+b)/2 and 3/4 are fractions; m/s is not.
        const over = rest.match(/^(?:\(([^()]+)\)|(\d+))\/(?:\(([^()]+)\)|(\d+))/);
        if (over && !/[\w.)\]}]/.test(before)) {
            flush();
            atoms.push({ kind: 'frac', args: [over[1] ?? over[2], over[3] ?? over[4]] });
            i += over[0].length;
            continue;
        }
        if ((src[i] === '^' || src[i] === '_') && i + 1 < src.length) {
            const up = src[i] === '^';
            let inside;
            if (src[i + 1] === '{') [inside, i] = braced(src, i + 1);
            else {
                inside = rest.slice(1).match(up ? /^(?:[-−]?[0-9A-Za-z+]{1,6}|[-−+])/ : /^([0-9]{1,3}|[A-Za-z])/)?.[0];
                if (!inside) {
                    text += src[i++];
                    continue;
                }
                i += 1 + inside.length;
            }
            // Only the last letter carries the script.
            const last = [...text].pop();
            if (text) {
                const all = prettify(text);
                text = all.slice(0, all.length - [...all].pop().length);
                const base = [...all].pop();
                flush();
                atoms.push({ kind: 'text', text: base || last });
            }
            const owner = atoms[atoms.length - 1] || (atoms.push({ kind: 'text', text: '' }), atoms[0]);
            owner[up ? 'sup' : 'sub'] = inside;
            continue;
        }
        text += src[i++];
    }
    flush();

    return atoms;
}

/* ---------- Laying out ---------- */

/** A box: width, height above and depth below the baseline, and how to put it at (x, baseline). */
const empty = { w: 0, a: 0, d: 0, put() {} };

function row(boxes) {
    return {
        w: boxes.reduce((w, b) => w + b.w, 0), a: Math.max(0, ...boxes.map((b) => b.a)), d: Math.max(0, ...boxes.map((b) => b.d)),
        put(out, x, y) {
            for (const b of boxes) {
                b.put(out, x, y);
                x += b.w;
            }
        },
    };
}
const letters = (text, size) => ({
    w: widthOf(text, size), a: size * 0.76, d: size * 0.22,
    put: (out, x, y) => { if (text.trim()) out.labels.push({ x, y, text, size, align: 'left' }); },
});

function tall(name, a, d, size) {
    // Brackets as high as what they hold.
    const w = size * (name === '{' ? 0.42 : 0.26);
    const h = a + d;
    const shapes = {
        '[': [[1, 0], [0.3, 0], [0.3, 1], [1, 1]], ']': [[0, 0], [0.7, 0], [0.7, 1], [0, 1]], '|': [[0.5, 0], [0.5, 1]],
        '(': Array.from({ length: 13 }, (_, i) => [1 - 0.8 * Math.sin((Math.PI * i) / 12), i / 12]), ')': Array.from({ length: 13 }, (_, i) => [0.8 * Math.sin((Math.PI * i) / 12), i / 12]),
        '{': [[0.95, 0], [0.62, 0.02], [0.5, 0.08], [0.5, 0.42], [0.4, 0.48], [0.1, 0.5], [0.4, 0.52], [0.5, 0.58], [0.5, 0.92], [0.62, 0.98], [0.95, 1]],
    };
    return { w, a, d, put: (out, x, y) => out.paths.push(shapes[name].map(([u, v]) => [x + u * w, y - a + v * h])) };
}

function table(rows, size, { left = false, gap = 0.9 } = {}) {
    const cells = rows.map((r) => r.map((c) => layout(c, size)));
    const cols = Array.from({ length: Math.max(...cells.map((r) => r.length)) }, (_, i) => Math.max(...cells.map((r) => r[i]?.w || 0)));
    const heights = cells.map((r) => ({ a: Math.max(size * 0.76, ...r.map((c) => c.a)), d: Math.max(size * 0.22, ...r.map((c) => c.d)) }));
    const between = size * 0.28;
    const h = heights.reduce((s, r) => s + r.a + r.d, 0) + between * (rows.length - 1);
    const axis = size * 0.3;

    return {
        w: cols.reduce((s, c) => s + c, 0) + size * gap * (cols.length - 1), a: h / 2 + axis, d: h / 2 - axis,
        put(out, x, y) {
            let top = y - h / 2 - axis;
            cells.forEach((r, i) => {
                let at = x;
                cols.forEach((w, k) => {
                    if (r[k]) r[k].put(out, left ? at : at + (w - r[k].w) / 2, top + heights[i].a);
                    at += w + size * gap;
                });
                top += heights[i].a + heights[i].d + between;
            });
        },
    };
}

function root(inside, size, index = '') {
    const box = layout(inside, size);
    const sign = size * 0.55;
    const small = index ? layout(index, size * 0.5) : empty;
    const lead = Math.max(0, small.w - sign * 0.45);
    const a = box.a + size * 0.16;

    return {
        w: lead + sign + box.w + size * 0.12, a: a + (index ? size * 0.05 : 0), d: box.d,
        put(out, x, y) {
            const l = x + lead;
            const foot = y + box.d * 0.8;
            out.paths.push([[l, y - size * 0.22], [l + sign * 0.22, y - size * 0.3], [l + sign * 0.5, foot], [l + sign * 0.92, y - a], [l + sign + box.w + size * 0.1, y - a]]);
            small.put(out, x, y - size * 0.42);
            box.put(out, l + sign, y);
        },
    };
}

function one(atom, size) {
    const small = Math.max(size * 0.62, 12);
    const args = atom.args || [];
    switch (atom.kind) {
        case 'frac': {
            const [top, low] = [layout(args[0] ?? '', size * 0.86), layout(args[1] ?? '', size * 0.86)];
            const w = Math.max(top.w, low.w) + size * 0.3;
            const axis = size * 0.28;
            const gap = size * 0.12;
            return {
                w: w + size * 0.16, a: axis + gap + top.a + top.d, d: gap + low.a + low.d - axis,
                put(out, x, y) {
                    x += size * 0.08;
                    out.paths.push([[x, y - axis], [x + w, y - axis]]);
                    top.put(out, x + (w - top.w) / 2, y - axis - gap - top.d);
                    low.put(out, x + (w - low.w) / 2, y - axis + gap + low.a);
                },
            };
        }
        case 'sqrt': return root(args[0] ?? '', size);
        case 'cbrt': return root(args[0] ?? '', size, '3');
        case 'root': return root(args[1] ?? '', size, args[0]);
        case 'matrix': case 'det': {
            const t = table(splitOutside(args[0] ?? '', ';').map((r) => splitOutside(r, ',').map((c) => c.trim())), size);
            const [l, r] = atom.kind === 'det' ? ['|', '|'] : ['(', ')'];
            return row([tall(l, t.a, t.d, size), t, tall(r, t.a, t.d, size)]);
        }
        case 'cases': {
            const t = table(splitOutside(args[0] ?? '', ';').map((r) => [r.trim()]), size, { left: true });
            return row([tall('{', t.a, t.d, size), { w: size * 0.15, a: 0, d: 0, put() {} }, t]);
        }
        case 'bar': case 'vec': {
            const box = layout(args[0] ?? '', size);
            const y0 = box.a + size * 0.1;
            return {
                w: box.w, a: y0 + size * 0.1, d: box.d,
                put(out, x, y) {
                    box.put(out, x, y);
                    out.paths.push([[x, y - y0], [x + box.w, y - y0]]);
                    if (atom.kind === 'vec') out.paths.push([[x + box.w - size * 0.16, y - y0 - size * 0.1], [x + box.w, y - y0], [x + box.w - size * 0.16, y - y0 + size * 0.1]]);
                },
            };
        }
        case 'big': {
            const under = atom.name !== 'int' && atom.name !== 'oint';
            const sign = letters(BIG[atom.name], atom.name === 'lim' ? size : size * 1.5);
            const [up, low] = [atom.sup ? layout(atom.sup, small) : empty, atom.sub ? layout(atom.sub, small) : empty];
            const drop = atom.name === 'lim' ? 0 : size * 0.2;
            const space = size * 0.16;
            if (!under) {
                return {
                    w: sign.w + Math.max(up.w, low.w) + space, a: sign.a - drop + up.a * 0.4, d: sign.d + drop + low.a * 0.5,
                    put(out, x, y) {
                        sign.put(out, x, y + drop);
                        up.put(out, x + sign.w, y - sign.a + drop + up.a * 0.6);
                        low.put(out, x + sign.w * 0.8, y + drop + sign.d);
                    },
                };
            }
            const w = Math.max(sign.w, up.w, low.w);
            return {
                w: w + space, a: sign.a - drop + (atom.sup ? up.a + up.d : 0), d: sign.d + drop + (atom.sub ? low.a + low.d * 0.6 : 0),
                put(out, x, y) {
                    sign.put(out, x + (w - sign.w) / 2, y + drop);
                    up.put(out, x + (w - up.w) / 2, y - sign.a + drop - up.d);
                    low.put(out, x + (w - low.w) / 2, y + drop + sign.d + low.a * 0.8);
                },
            };
        }
        default: return letters(atom.text, size);
    }
}

export function layout(src, size) {
    return row(read(String(src)).map((atom) => {
        const box = one(atom, size);
        if (atom.kind === 'big' || (atom.sup === undefined && atom.sub === undefined)) return box;
        const small = Math.max(size * 0.62, 12);
        const [up, low] = [atom.sup !== undefined ? layout(atom.sup, small) : empty, atom.sub !== undefined ? layout(atom.sub, small) : empty];
        const high = Math.max(size * 0.42, box.a - size * 0.34);
        const deep = Math.max(size * 0.2, box.d);
        return {
            w: box.w + Math.max(up.w, low.w) + size * 0.03, a: Math.max(box.a, up.w ? high + up.a : 0), d: Math.max(box.d, low.w ? deep + low.d : 0),
            put(out, x, y) {
                box.put(out, x, y);
                up.put(out, x + box.w + size * 0.02, y - high);
                low.put(out, x + box.w + size * 0.02, y + deep);
            },
        };
    }));
}
