/** Objects for number work and algebra. See objects.js. */
import { layout, widthOf } from './formula.js';
import { linesOf, num } from './kit.js';

const W = 'Mathematics · Working';
const A = 'Mathematics · Algebra';
const T = 'Mathematics · Sets and logic';
const text = (id, label, value, hint = '') => ({ id, label, type: 'text', value, hint });
const lines = (id, label, value, hint = '') => ({ id, label, type: 'lines', value, hint });
const number = (id, label, value, min, max, step = 1) => ({ id, label, type: 'number', value, min, max, step });
const choice = (id, label, value, options) => ({ id, label, type: 'choice', value, options });
const check = (id, label, value) => ({ id, label, type: 'check', value });

const S = 40;           // size of the figures
const C = S * 0.78;     // width of one figure in a column
const R = S * 1.35;     // from one line of working to the next
const whole = (v) => String(v).replace(/[\s,]/g, '');

/* ---------- Long division ---------- */

/** The steps of a long division of whole numbers or decimals by a whole number. */
export function longDivision(dividend, divisor, decimals = 0) {
    const [int, frac = ''] = whole(dividend).split('.');
    const d = Number(whole(divisor));
    if (!/^\d+$/.test(int) || !/^\d*$/.test(frac) || !Number.isInteger(d) || d <= 0) throw new Error('Type two whole numbers. The number inside may have a decimal point.');
    const all = int + frac.padEnd(decimals ? Math.max(decimals, frac.length) : frac.length, '0');
    if (all.length > 12 || String(d).length > 5) throw new Error('These numbers are too long for the board.');
    const steps = [];
    let rest = 0;
    let quotient = '';
    [...all].forEach((c, i) => {
        const now = rest * 10 + Number(c);
        const q = Math.floor(now / d);
        quotient += quotient === '' && q === 0 && i < int.length - 1 ? ' ' : String(q);
        if (q > 0 || (quotient.trim() === '0' && i === all.length - 1)) steps.push({ at: i, now, q, take: q * d, left: now - q * d });
        rest = now - q * d;
    });

    return { all, point: all.length > int.length ? int.length : 0, d, quotient, steps, rest };
}

function drawLong(s, v) {
    const { all, point, d, quotient, steps, rest } = longDivision(v.dividend, v.divisor, v.decimals);
    const gap = point ? C * 0.4 : 0;
    const x = (i) => (point && i >= point ? i * C + gap : i * C);
    const put = (value, end, y) => [...String(value)].reverse().forEach((c, k) => s.text(x(end - k) + C / 2, y, c, S));
    s.text(-26, 0, String(d), S, 'right');
    s.line(...Array.from({ length: 13 }, (_, i) => [-16 + 13 * Math.sin((Math.PI * i) / 12), 28 - (58 * i) / 12]), [x(all.length) + 8, -30]);
    [...all].forEach((c, i) => s.text(x(i) + C / 2, 0, c, S));
    if (point) s.text(x(point) - gap / 2 - 1, 0, '.', S);
    const shown = v.step;
    const upTo = shown >= steps.length ? all.length - 1 : shown > 0 ? steps[shown - 1].at : -1;
    [...quotient].forEach((c, i) => { if (i <= upTo && c !== ' ') s.text(x(i) + C / 2, -56, c, S); });
    if (point && upTo >= point - 1) s.text(x(point) - gap / 2 - 1, -56, '.', S);
    let y = 0;
    steps.slice(0, shown).forEach((step, i) => {
        y += R;
        put(step.take, step.at, y);
        const first = step.at - Math.max(String(step.take).length, String(step.now).length) + 1;
        s.text(x(first) - 14, y, '−', S * 0.8);
        s.line([x(first) - 4, y + S * 0.62], [x(step.at) + C, y + S * 0.62]);
        y += R;
        const next = steps[i + 1];
        const down = next ? next.at : all.length - 1;
        // What is left, with the next figures brought down.
        const brought = all.slice(step.at + 1, down + 1);
        const value = step.left === 0 && brought ? brought.replace(/^0+(?=\d)/, '') : `${step.left}${brought}`;
        put(i === shown - 1 && next ? String(step.left) : value, i === shown - 1 && next ? step.at : down, y);
    });
    if (shown >= steps.length && rest > 0) s.text(x(all.length) + 20, y || -56, point ? '' : y ? 'remainder' : `remainder ${rest}`, 26, 'left');
}

/* ---------- Polynomials ---------- */

/** "2x^3 - x + 5" → coefficients, highest power first. */
export function polynomial(src) {
    const s = String(src).replace(/\s|\*/g, '').replace(/−/g, '-').replace(/\^\{(\d+)\}/g, '^$1');
    const letter = s.match(/[a-z]/i)?.[0] || 'x';
    const out = [];
    let read = '';
    for (const m of s.matchAll(/([+-]?)(\d*\.?\d*)([a-z]?)(?:\^(\d+))?/gi)) {
        if (!m[0]) continue;
        read += m[0];
        if (m[3] && m[3] !== letter) throw new Error('Use one letter only, for example 2x^3 - x + 5.');
        const power = m[3] ? Number(m[4] || 1) : 0;
        if (power > 8) throw new Error('Powers up to 8 fit on the board.');
        out[power] = (out[power] || 0) + (m[1] === '-' ? -1 : 1) * (m[2] === '' ? 1 : Number(m[2]));
    }
    if (read !== s || out.length === 0) throw new Error('Type a polynomial, for example 2x^3 - x + 5.');
    const all = Array.from(out, (c) => c || 0).reverse();
    while (all.length > 1 && all[0] === 0) all.shift();

    return Object.assign(all, { letter });
}

const term = (c, power, letter, first) => {
    const size = Math.abs(c);
    const body = `${size === 1 && power > 0 ? '' : num(size)}${power > 0 ? letter : ''}${power > 1 ? `^{${power}}` : ''}`;
    return first ? `${c < 0 ? '−' : ''}${body}` : ` ${c < 0 ? '−' : '+'} ${body}`;
};
export const writePolynomial = (list, letter = 'x') => list.map((c, i) => [c, list.length - 1 - i]).filter(([c]) => Math.abs(c) > 1e-9).map(([c, p], i) => term(c, p, letter, i === 0)).join('') || '0';

export function dividePolynomials(top, by) {
    if (by.length < 2 && by[0] === 0) throw new Error('You can not divide by zero.');
    const rest = [...top];
    const quotient = [];
    const steps = [];
    for (let i = 0; i + by.length <= top.length; i++) {
        const q = rest[i] / by[0];
        quotient.push(q);
        const take = by.map((b) => b * q);
        take.forEach((v, k) => { rest[i + k] -= v; });
        if (Math.abs(q) > 1e-9) steps.push({ at: i, q, take, left: rest.slice(i + 1) });
    }
    return { quotient, steps, rest: rest.slice(top.length - by.length + 1) };
}

function drawPolynomials(s, v) {
    const [top, by] = [polynomial(v.dividend), polynomial(v.divisor)];
    const { steps } = dividePolynomials(top, by);
    const col = 108;
    const n = top.length;
    const at = (i) => i * col + col - 14;
    const put = (c, i, y, first) => { if (Math.abs(c) > 1e-9) s.text(at(i), y, term(c, n - 1 - i, top.letter, first), 34, 'right'); };
    const line = (list, from, y) => list.forEach((c, k) => put(c, from + k, y, list.slice(0, k).every((z) => Math.abs(z) < 1e-9)));
    s.text(-26, 0, writePolynomial(by, by.letter), 34, 'right');
    s.line(...Array.from({ length: 13 }, (_, i) => [-16 + 13 * Math.sin((Math.PI * i) / 12), 28 - (58 * i) / 12]), [n * col + 6, -30]);
    // A missing power keeps its place with 0.
    top.forEach((c, i) => s.text(at(i), 0, c === 0 ? ` + 0${n - 1 - i > 0 ? top.letter : ''}${n - 1 - i > 1 ? `^{${n - 1 - i}}` : ''}` : term(c, n - 1 - i, top.letter, i === 0), 34, 'right'));
    let y = 0;
    steps.slice(0, v.step).forEach((step, i) => {
        const place = step.at + by.length - 1;
        const power = n - 1 - place;
        s.text(at(place), -56, term(step.q, power, top.letter, i === 0), 34, 'right');
        y += 52;
        line(step.take, step.at, y);
        s.text(step.at * col - 6, y, '−(', 34, 'center');
        s.text(at(place) + 4, y, ')', 34, 'left');
        s.line([step.at * col - 14, y + 26], [(place + 1) * col, y + 26]);
        y += 52;
        const last = i === steps.length - 1;
        const end = last ? n : steps[i + 1].at + by.length;
        const left = step.left.slice(0, end - step.at - 1);
        if (left.some((c) => Math.abs(c) > 1e-9)) line(left, step.at + 1, y);
        else s.text(at(end - 1), y, '0', 34, 'right');
    });
}

function drawSynthetic(s, v) {
    const top = polynomial(v.dividend);
    const by = polynomial(v.divisor);
    if (by.length !== 2) throw new Error('Synthetic division needs a divisor such as x - 2.');
    const r = -by[1] / by[0];
    if (by[0] !== 1) throw new Error('Write the divisor with x alone, for example x - 2.');
    const col = 92;
    s.text(-44, 0, num(r), 36, 'right');
    s.line([-28, -30], [-28, 34], [-28 - 70, 34]);
    top.forEach((c, i) => s.text(i * col + 40, 0, num(c), 36));
    s.line([-6, 88], [top.length * col, 88]);
    let carry = 0;
    top.forEach((c, i) => {
        if (i >= v.step) return;
        const product = carry * r;
        if (i > 0) s.text(i * col + 40, 56, num(product), 36);
        carry = c + product;
        s.text(i * col + 40, 120, num(carry), 36);
    });
    if (v.step >= top.length) s.box((top.length - 1) * col + 4, 96, 74, 48);
}

/* ---------- Square root, long form ---------- */

export function squareRoot(value, decimals = 0) {
    const [int, frac = ''] = whole(value).split('.');
    if (!/^\d+$/.test(int) || !/^\d*$/.test(frac)) throw new Error('Type a positive number.');
    const a = int.length % 2 ? `0${int}` : int;
    const b = frac.padEnd(Math.max(decimals * 2, frac.length + (frac.length % 2)), '0');
    const pairs = (a + b).match(/../g) || [];
    if (pairs.length > 7) throw new Error('This number is too long for the board.');
    let rest = 0;
    let found = 0;
    const steps = pairs.map((pair) => {
        const now = rest * 100 + Number(pair);
        let q = 9;
        while ((found * 20 + q) * q > now) q--;
        const by = found * 20 + q;
        rest = now - by * q;
        found = found * 10 + q;
        return { pair, now, q, by, take: by * q, left: rest };
    });
    return { pairs, whole: a.length / 2, steps, rest };
}

function drawSquareRoot(s, v) {
    const { pairs, whole: intPairs, steps } = squareRoot(v.value, v.decimals);
    const col = C * 2 + 18;
    const end = (i) => i * col + C * 2;
    const put = (value, i, y) => [...String(value)].reverse().forEach((c, k) => s.text(end(i) - C / 2 - k * C - (k > 1 ? 18 * Math.floor(k / 2) : 0), y, c, S));
    s.line([-44, 0], [-34, -6], [-20, 28], [-6, -32], [pairs.length * col, -32]);
    pairs.forEach((p, i) => put(i === 0 ? String(Number(p)) : p, i, 0));
    let y = 0;
    steps.slice(0, v.step).forEach((step, i) => {
        s.text(end(i) - C, -60, String(step.q), S);
        if (i === intPairs - 1 && pairs.length > intPairs) s.text(end(i) + 9, -60, '.', S);
        y += R;
        put(step.take, i, y);
        if (i > 0) s.text(-40, y - R, `${step.by} × ${step.q}`, 30, 'right');
        s.line([Math.min(end(i) - C * String(step.take).length - 22, i * col), y + S * 0.62], [end(i) + 4, y + S * 0.62]);
        y += R;
        const next = steps[i + 1];
        if (next && i < v.step - 1) put(next.now, i + 1, y);
        else put(step.left, i, y);
    });
    if (pairs.length > intPairs) s.text(intPairs * col - 9, 0, '.', S);
}

/* ---------- Layouts for working ---------- */

/** Splits a line at its first relation sign that is not inside braces: [before, sign, after]. */
export function relation(line) {
    let depth = 0;
    for (let i = 0; i < line.length; i++) {
        if (line[i] === '{') depth++;
        else if (line[i] === '}') depth--;
        else if (depth === 0) {
            if (line.startsWith('->', i)) { i++; continue; }
            const m = line.slice(i).match(/^(<=>|=>|<=|>=|!=|[=<>≤≥≈⇒])/);
            if (m) return [line.slice(0, i).trim(), m[1], line.slice(i + m[1].length).trim()];
        }
    }
    return null;
}

/** Lines under each other with their first relation sign in one column. */
function aligned(s, list, size = 36, x = 0, y = 0) {
    const parts = list.map((l) => relation(l) || [null, '', l]);
    const left = Math.max(0, ...parts.map((p) => (p[0] === null ? 0 : layout(p[0], size).w)));
    parts.forEach(([a, sign, b]) => {
        const boxes = [layout(a ?? '', size), layout(b, size)];
        const [up, down] = [Math.max(size * 0.76, ...boxes.map((q) => q.a)), Math.max(size * 0.22, ...boxes.map((q) => q.d))];
        const base = y + up - size * 0.3;
        if (a === null) s.text(x, base, b, size, 'left');
        else {
            s.text(x + left, base, a, size, 'right');
            const w = s.write(x + left + 12, base, sign, size, 'left');
            s.text(x + left + 24 + w, base, b, size, 'left');
        }
        y += up + down + size * 0.42;
    });
    return y;
}

const shape = (values) => {
    // ax² + bx + c with whole or decimal numbers.
    const p = polynomial(values);
    if (p.length !== 3) throw new Error('Type a quadratic, for example x^2 + 6x + 5.');
    return p;
};
const sign = (v) => (v < 0 ? '−' : '+');

function drawWorking(s, list, step) { aligned(s, list.slice(0, step)); }

/** a/b in lowest terms, as text for formula.js. */
export function fraction(top, low) {
    if (Number.isInteger(top) && Number.isInteger(low) && low !== 0) {
        const g = ((a, b) => { while (b) [a, b] = [b, a % b]; return Math.abs(a); })(top, low);
        const [t, l] = [Math.abs(top) / g, Math.abs(low) / g];
        const minus = top * low < 0 ? '−' : '';
        return l === 1 ? `${minus}${t}` : `${minus}frac{${t}}{${l}}`;
    }
    return num(top / low, 3);
}

function squareSteps(src) {
    const p = shape(src);
    const [a, b, c] = p;
    const x = p.letter;
    const half = fraction(Math.abs(b), 2 * a);
    const [h, k] = [b / (2 * a), (b * b - 4 * a * c) / (4 * a * a)];
    const out = [`${writePolynomial(p, x)} = 0`];
    if (a !== 1) out.push(`${x}^{2} ${sign(b / a)} ${fraction(Math.abs(b), Math.abs(a))}${x} ${sign(c / a)} ${fraction(Math.abs(c), Math.abs(a))} = 0`);
    out.push(`${x}^{2} ${sign(b / a)} ${fraction(Math.abs(b), Math.abs(a))}${x} = ${fraction(-c, a)}`);
    const halfTidy = a < 0 ? fraction(Math.abs(b), Math.abs(2 * a)) : half;
    out.push(`${x}^{2} ${sign(b / a)} ${fraction(Math.abs(b), Math.abs(a))}${x} + (${halfTidy})^{2} = ${fraction(-c, a)} + (${halfTidy})^{2}`);
    out.push(`(${x} ${sign(h)} ${halfTidy})^{2} = ${fraction(b * b - 4 * a * c, 4 * a * a)}`);
    if (k < 0) out.push('No real answer: a square is never negative.');
    else {
        out.push(`${x} ${sign(h)} ${halfTidy} = ± sqrt{${fraction(b * b - 4 * a * c, 4 * a * a)}}`);
        const r = Math.sqrt(k);
        out.push(k === 0 ? `${x} = ${num(-h, 3)}` : `${x} = ${num(-h + r, 3)}  or  ${x} = ${num(-h - r, 3)}`);
    }
    return out;
}

function quadraticSteps(src) {
    const p = shape(src);
    const [a, b, c] = p;
    const x = p.letter;
    const d = b * b - 4 * a * c;
    const w = (v) => (v < 0 ? `(${num(v)})` : num(v));
    const out = [`${writePolynomial(p, x)} = 0`, `a = ${num(a)},  b = ${num(b)},  c = ${num(c)}`, `${x} = frac{−b ± sqrt{b^{2} − 4ac}}{2a}`, `${x} = frac{−${w(b)} ± sqrt{${w(b)}^{2} − 4 × ${w(a)} × ${w(c)}}}{2 × ${w(a)}}`, `${x} = frac{${num(-b)} ± sqrt{${num(d)}}}{${num(2 * a)}}`];
    if (d < 0) out.push('No real answer: the number under the root is negative.');
    else out.push(d === 0 ? `${x} = ${num(-b / (2 * a), 3)}` : `${x} = ${num((-b + Math.sqrt(d)) / (2 * a), 3)}  or  ${x} = ${num((-b - Math.sqrt(d)) / (2 * a), 3)}`);
    return out;
}

export function factors(n) {
    const out = [];
    for (let p = 2; p * p <= n; p++) while (n % p === 0) { out.push(p); n /= p; }
    if (n > 1) out.push(n);
    return out;
}

function drawTree(s, v) {
    const list = factors(v.number);
    let [x, y, n] = [0, 0, v.number];
    s.text(x, y, String(n), 36);
    list.slice(0, -1).forEach((p, i) => {
        if (i >= v.step) return;
        n /= p;
        const [l, r] = [[x - 62, y + 92], [x + 62, y + 92]];
        s.line([x - 10, y + 24], [l[0] + 8, l[1] - 26]).line([x + 10, y + 24], [r[0] - 8, r[1] - 26]);
        s.circle(l[0], l[1], 25).text(l[0], l[1], String(p), 32);
        s.text(r[0], r[1], String(n), 34);
        if (i === list.length - 2) s.circle(r[0], r[1], Math.max(25, widthOf(String(n), 34) / 2 + 8));
        [x, y] = r;
    });
    if (v.step >= list.length - 1) {
        const powers = [...new Set(list)].map((p) => [p, list.filter((q) => q === p).length]);
        s.text(0, y + 76, `${v.number} = ${powers.map(([p, k]) => (k > 1 ? `${p}^{${k}}` : p)).join(' × ')}`, 34);
    }
}

function drawShort(s, v) {
    const [n, d] = [whole(v.dividend), Number(whole(v.divisor))];
    if (!/^\d{1,12}$/.test(n) || !Number.isInteger(d) || d < 2 || d > 12) throw new Error('Type a whole number, and a divisor from 2 to 12.');
    const col = 58;
    s.text(-26, 0, String(d), S, 'right');
    s.line([-14, -34], [-14, 32], [n.length * col + 4, 32]);
    let rest = 0;
    let started = false;
    [...n].forEach((c, i) => {
        s.text(i * col + col * 0.66, 0, c, S);
        if (i >= v.step) return;
        if (rest > 0) s.text(i * col + col * 0.2, -16, String(rest), 22);
        const now = rest * 10 + Number(c);
        const q = Math.floor(now / d);
        rest = now % d;
        started ||= q > 0 || i === n.length - 1;
        if (started) s.text(i * col + col * 0.66, 62, String(q), S);
    });
    if (v.step >= n.length && rest > 0) s.text(n.length * col + 14, 62, `remainder ${rest}`, 26, 'left');
}

/* ---------- Inequalities, functions, sets ---------- */

export function inequalities(src) {
    const OPS = { '<=': '≤', '=<': '≤', '>=': '≥', '=>': '≥', '<': '<', '>': '>', '≤': '≤', '≥': '≥' };
    const FLIP = { '<': '>', '>': '<', '≤': '≥', '≥': '≤' };
    const n = '-?\\d+(?:\\.\\d+)?';
    const op = '<=|=<|>=|=>|<|>|≤|≥';
    return String(src).replace(/−/g, '-').split(/\bor\b|\n|;/).map((part) => {
        const s = part.replace(/\s/g, '');
        if (!s) return null;
        let m = s.match(new RegExp(`^(${n})(${op})[a-z](${op})(${n})$`, 'i'));
        if (m) {
            const [a, b] = [{ at: Number(m[1]), op: FLIP[OPS[m[2]]] }, { at: Number(m[4]), op: OPS[m[3]] }];
            const [low, high] = '>≥'.includes(a.op) ? [a, b] : [b, a];
            if (!'>≥'.includes(low.op) || !'<≤'.includes(high.op) || low.at >= high.at) throw new Error(`“${part.trim()}” has no numbers in it.`);
            return { low, high };
        }
        m = s.match(new RegExp(`^[a-z](${op})(${n})$`, 'i'));
        if (!m) throw new Error('Write it like x > 2, or −1 <= x < 4, or x < 0 or x >= 3.');
        const end = { at: Number(m[2]), op: OPS[m[1]] };
        return '>≥'.includes(end.op) ? { low: end, high: null } : { low: null, high: end };
    }).filter(Boolean);
}

function drawInequality(s, v) {
    const parts = inequalities(v.inequality);
    const ends = parts.flatMap((p) => [p.low?.at, p.high?.at]).filter((e) => e !== undefined);
    if (ends.length === 0) throw new Error('Write an inequality, for example x > 2.');
    const [from, to] = [Math.min(v.from, Math.floor(Math.min(...ends)) - 1), Math.max(v.to, Math.ceil(Math.max(...ends)) + 1)];
    if (to - from > 30) throw new Error('The numbers are too far apart for one line.');
    const gap = Math.max(34, Math.min(70, 900 / (to - from)));
    const x = (n) => (n - from) * gap;
    s.arrow([x(from) - 30, 0], [x(to) + 40, 0]).head([x(to), 0], [x(from) - 30, 0]);
    for (let n = from; n <= to; n++) s.line([x(n), -9], [x(n), 9]).text(x(n), 34, num(n), 24);
    for (const { low, high } of parts) {
        const [a, b] = [low ? x(low.at) : x(from) - 24, high ? x(high.at) : x(to) + 32];
        s.fill([[a, -46], [b, -46], [b, 0], [a, 0]]);
        s.line([a, -46], [b, -46]);
        if (!low) s.head([b, -46], [a, -46]);
        if (!high) s.head([a, -46], [b, -46]);
        for (const end of [low, high]) {
            if (!end) continue;
            s.line([x(end.at), -38], [x(end.at), -9]);
            if ('≤≥'.includes(end.op)) s.dot(x(end.at), -46, 9);
            else s.ring(x(end.at), -46, 9);
        }
    }
    s.text((x(from) + x(to)) / 2, -92, parts.map(({ low, high }) => (low && high ? `${num(low.at)} ${low.op === '>' ? '<' : '≤'} x ${high.op} ${num(high.at)}` : `x ${(low || high).op} ${num((low || high).at)}`)).join('  or  '), 32);
}

function drawMachine(s, v) {
    const rules = linesOf(v.rules);
    if (rules.length === 0 || rules.length > 4) throw new Error('Type one to four rules, each on its own line.');
    const inputs = linesOf(v.inputs.replace(/,/g, '\n'));
    const work = (value) => rules.reduce((n, r) => {
        const m = r.replace(/\s/g, '').replace(/[×x*]/, '*').replace(/[−–]/g, '-').match(/^([*+\-÷/^])(-?\d+(?:\.\d+)?)$/);
        if (!m || n === null) return null;
        const k = Number(m[2]);
        return { '*': n * k, '+': n + k, '-': n - k, '÷': n / k, '/': n / k, '^': n ** k }[m[1]];
    }, value);
    const h = Math.max(110, inputs.length * 44);
    let x = 0;
    inputs.forEach((n, i) => s.text(x, (i - (inputs.length - 1) / 2) * 44, n, 32));
    x += 40;
    rules.forEach((r) => {
        s.arrow([x, 0], [x + 60, 0]);
        const w = Math.max(110, layout(r, 32).w + 40);
        s.box(x + 68, -h / 2, w, h).text(x + 68 + w / 2, 0, r, 32);
        x += 68 + w + 6;
    });
    s.arrow([x, 0], [x + 60, 0]);
    inputs.forEach((n, i) => {
        const out = Number.isFinite(Number(n.replace('−', '-'))) ? work(Number(n.replace('−', '-'))) : null;
        s.text(x + 76, (i - (inputs.length - 1) / 2) * 44, !v.answers || out === null || !Number.isFinite(out) ? '?' : num(out, 3), 32, 'left');
    });
    s.text(0, -h / 2 - 34, 'in', 24);
    s.text(x + 86, -h / 2 - 34, 'out', 24);
}

function drawMapping(s, v) {
    const pairs = linesOf(v.pairs).map((l) => l.split(/->|→/).map((p) => p.trim())).filter((p) => p[0]);
    if (pairs.length === 0) throw new Error('Type one arrow per line, for example 2 -> 4.');
    const [a, b] = [0, 1].map((i) => [...new Set(pairs.flatMap((p) => (p[i] ? p[i].split(',').map((q) => q.trim()) : [])))]);
    const rows = Math.max(a.length, b.length);
    const h = rows * 58 + 60;
    const y = (list, i) => (i - (list.length - 1) / 2) * 58;
    [[a, 0, v.from], [b, 340, v.to]].forEach(([list, x, name]) => {
        s.arc(x, 0, 84, 0, 360, h / 2).text(x, -h / 2 - 32, name, 28);
        list.forEach((t, i) => s.text(x, y(list, i), t, 32));
    });
    pairs.forEach(([p, q]) => q?.split(',').forEach((t) => s.arrow([44, y(a, a.indexOf(p))], [296, y(b, b.indexOf(t.trim()))])));
}

function drawVenn(s, v) {
    const three = v.sets === '3';
    const r = 130;
    const at = three ? [[-78, -62], [78, -62], [0, 72]] : [[-78, 0], [78, 0]];
    const names = [v.a, v.b, v.c];
    const low = three ? 226 : 166;
    s.box(-300, -230, 600, low + 230 + 10).text(-272, -204, v.universal, 28);
    at.forEach(([x, y], i) => {
        s.circle(x, y, r);
        const spot = three ? [[-196, -176], [196, -176], [150, 172]][i] : [[-170, -138], [170, -138]][i];
        s.text(...spot, names[i], 30);
    });
    const put = (x, y, value, size = 28) => value.split(/\s*\n\s*/).forEach((l, i, all) => s.text(x, y + (i - (all.length - 1) / 2) * 32, l, size));
    if (three) {
        put(-130, -92, v.onlyA); put(130, -92, v.onlyB); put(0, 142, v.onlyC);
        put(0, -110, v.ab); put(-72, 16, v.ac); put(72, 16, v.bc); put(0, -18, v.abc);
    } else {
        put(-126, 0, v.onlyA); put(126, 0, v.onlyB); put(0, 0, v.ab);
    }
    put(244, low - 24, v.outside);
    const [A, B] = at;
    const shade = v.shade;
    const inA = (x, y) => Math.hypot(x - A[0], y - A[1]) < r;
    const inB = (x, y) => Math.hypot(x - B[0], y - B[1]) < r;
    const wanted = { ab: (x, y) => inA(x, y) && inB(x, y), aub: (x, y) => inA(x, y) || inB(x, y), onlya: (x, y) => inA(x, y) && !inB(x, y), nota: (x, y) => !inA(x, y) }[shade];
    if (!wanted) return;
    // Shading by slanted lines: clear in print too.
    const [x0, y0, x1, y1] = [-300, -230, 300, low + 10];
    for (let c = x0 + y0; c <= x1 + y1; c += 18) {
        let start = null;
        for (let x = Math.max(x0, c - y1); x <= Math.min(x1, c - y0) + 2; x += 2) {
            const on = x <= Math.min(x1, c - y0) && wanted(x, c - x);
            if (on && start === null) start = x;
            if (!on && start !== null) {
                s.fill([[start, c - start - 0.9], [x, c - x - 0.9], [x, c - x + 0.9], [start, c - start + 0.9]], '', 0.45);
                start = null;
            }
        }
    }
}

/* ---------- Truth tables ---------- */

/** "not p and (q or r)", "p -> q", "p ∧ ¬q" → a function of the letters. */
export function logic(src) {
    const s = ` ${src} `.replace(/<->|<=>|⇔/g, ' ↔ ').replace(/->|=>|⇒|→/g, ' → ').replace(/\band\b|&&?|\^/gi, ' ∧ ').replace(/\bor\b|\|\|?/gi, ' ∨ ').replace(/\bnot\b|~|!/gi, ' ¬ ');
    const tokens = s.match(/[A-Za-z]+|[∧∨¬→↔()]/g) || [];
    if (tokens.some((t) => /^[A-Za-z]{2,}$/.test(t)) || s.replace(/[A-Za-z∧∨¬→↔()\s]/g, '')) throw new Error('Use letters with and, or, not, -> and brackets, for example p and not q.');
    let i = 0;
    const need = (t) => { if (tokens[i++] !== t) throw new Error('A bracket is missing.'); };
    const unit = () => {
        const t = tokens[i++];
        if (t === '¬') { const a = unit(); return (v) => !a(v); }
        if (t === '(') { const a = level(0); need(')'); return a; }
        if (!t || !/^[A-Za-z]$/.test(t)) throw new Error('Something is missing in the statement.');
        return (v) => v[t];
    };
    const ops = [['↔', (a, b) => a === b], ['→', (a, b) => !a || b], ['∨', (a, b) => a || b], ['∧', (a, b) => a && b]];
    const level = (n) => {
        if (n === ops.length) return unit();
        let a = level(n + 1);
        while (tokens[i] === ops[n][0]) {
            i++;
            const [left, right] = [a, level(n + 1)];
            a = (v) => ops[n][1](left(v), right(v));
        }
        return a;
    };
    const run = level(0);
    if (i < tokens.length) throw new Error('The statement can not be read. Check the brackets.');

    return { run, letters: [...new Set(tokens.filter((t) => /^[A-Za-z]$/.test(t)))].sort(), text: tokens.join(' ').replace(/¬ /g, '¬').replace(/\( /g, '(').replace(/ \)/g, ')') };
}

function drawTruth(s, v) {
    const all = linesOf(v.statements).map(logic);
    const letters = [...new Set(all.flatMap((a) => a.letters))].sort();
    if (letters.length === 0 || letters.length > 4 || all.length > 5) throw new Error('Use one to four letters and at most five statements.');
    const heads = [...letters, ...all.map((a) => a.text)];
    const widths = heads.map((h) => Math.max(66, widthOf(h, 28) + 30));
    const rows = 2 ** letters.length;
    const h = 46;
    const total = widths.reduce((a, b) => a + b, 0);
    const mark = v.symbols === 'TF' ? ['F', 'T'] : ['0', '1'];
    for (let r = 0; r <= rows + 1; r++) s.line([0, r * h], [total, r * h]);
    let x = 0;
    heads.forEach((name, c) => {
        s.line([x, 0], [x, (rows + 1) * h]).text(x + widths[c] / 2, h / 2, name, 28);
        for (let r = 0; r < rows; r++) {
            const values = Object.fromEntries(letters.map((l, i) => [l, !((r >> (letters.length - 1 - i)) & 1)]));
            const k = c - letters.length;
            if (k < 0 || k < v.step) s.text(x + widths[c] / 2, (r + 1.5) * h, mark[Number(k < 0 ? values[name] : all[k].run(values))], 28);
        }
        x += widths[c];
    });
    s.line([total, 0], [total, (rows + 1) * h]);
}

const divisionFields = (a, b) => [text('dividend', 'Number inside', a), text('divisor', 'Divide by', b)];

export const MATHS = {
    formula: {
        group: W, name: 'Formula', fields: [lines('formula', 'Formula', 'x = frac{−b ± sqrt{b^2 − 4ac}}{2a}', 'frac{a}{b}  sqrt{x}  cbrt{x}  x^2  a_1  lim_{x->0}  sum_{i=1}^{n}  int_{0}^{1}  matrix{1,2;3,4}  cases{…;…}'), number('size', 'Size', 48, 20, 120, 4)],
        draw: (s, v) => { if (!v.formula.trim()) throw new Error('Type a formula.'); aligned(s, linesOf(v.formula), v.size); },
    },
    workings: {
        group: W, name: 'Lines of working', fields: [lines('lines', 'One line for each step', '3x + 5 = 20\n3x = 15\nx = 5', 'The equals signs come under each other.'), check('frame', 'With a frame', true)],
        steps: (v) => linesOf(v.lines).length,
        draw: (s, v) => {
            const list = linesOf(v.lines);
            if (list.length === 0) throw new Error('Type at least one line.');
            aligned(s, list.slice(0, v.step));
            if (!v.frame) return;
            // As large as all of it, so that the frame stays still while the lines appear.
            const full = Object.assign(Object.create(Object.getPrototypeOf(s)), { paths: [], labels: [], fills: [] });
            aligned(full, list);
            const [l, t, r, b] = full.extent();
            s.box(l - 24, t - 20, r - l + 48, b - t + 40);
        },
    },
    longdivision: {
        group: W, name: 'Long division', fields: [...divisionFields('7384', '26'), number('decimals', 'Decimal places in the answer', 0, 0, 6)],
        steps: (v) => longDivision(v.dividend, v.divisor, v.decimals).steps.length, draw: drawLong,
        note: (v) => { const r = longDivision(v.dividend, v.divisor, v.decimals); return r.rest ? `There is a remainder: ${r.rest}${r.point ? ' in the last place' : ''}.` : 'It divides exactly.'; },
    },
    shortdivision: { group: W, name: 'Short division', fields: divisionFields('9471', '7'), steps: (v) => whole(v.dividend).length, draw: drawShort },
    polydivision: {
        group: W, name: 'Polynomial long division', fields: divisionFields('2x^3 - 3x^2 + 4x - 5', 'x - 2'),
        steps: (v) => dividePolynomials(polynomial(v.dividend), polynomial(v.divisor)).steps.length, draw: drawPolynomials,
        note: (v) => { const top = polynomial(v.dividend); const r = dividePolynomials(top, polynomial(v.divisor)); return `Answer: ${writePolynomial(r.quotient, top.letter).replace(/\^\{(\d+)\}/g, '^$1')}, remainder ${writePolynomial(r.rest, top.letter).replace(/\^\{(\d+)\}/g, '^$1')}.`; },
    },
    synthetic: { group: W, name: 'Synthetic division', fields: divisionFields('2x^3 - 3x^2 + 4x - 5', 'x - 2'), steps: (v) => polynomial(v.dividend).length, draw: drawSynthetic },
    squareroot: {
        group: W, name: 'Square root, long form', fields: [text('value', 'Number', '1156'), number('decimals', 'Decimal places', 0, 0, 4)],
        steps: (v) => squareRoot(v.value, v.decimals).steps.length, draw: drawSquareRoot,
    },
    factortree: { group: W, name: 'Factor tree', fields: [number('number', 'Number', 360, 4, 99999)], steps: (v) => factors(Math.round(v.number)).length - 1, draw: (s, v) => drawTree(s, { ...v, number: Math.round(v.number) }), note: (v) => (factors(Math.round(v.number)).length === 1 ? 'This is a prime number: it has no factor tree.' : '') },
    completesquare: { group: A, name: 'Completing the square', fields: [text('quadratic', 'Quadratic = 0', 'x^2 + 6x + 5')], steps: (v) => squareSteps(v.quadratic).length, draw: (s, v) => drawWorking(s, squareSteps(v.quadratic), v.step) },
    quadratic: { group: A, name: 'Quadratic formula', fields: [text('quadratic', 'Quadratic = 0', '2x^2 - 5x - 3')], steps: (v) => quadraticSteps(v.quadratic).length, draw: (s, v) => drawWorking(s, quadraticSteps(v.quadratic), v.step) },
    system: {
        group: A, name: 'Simultaneous equations', fields: [lines('equations', 'One equation on each line', '2x + y = 7\nx − y = 2')],
        draw: (s, v) => {
            const list = linesOf(v.equations);
            if (list.length < 2) throw new Error('Type at least two equations.');
            aligned(s, list, 36, 40);
            const [, t, , b] = s.extent();
            const m = (t + b) / 2;
            s.line([28, t - 8], [14, t - 2], [10, t + 14], [10, m - 14], [6, m - 4], [-8, m], [6, m + 4], [10, m + 14], [10, b - 14], [14, b + 2], [28, b + 8]);
        },
    },
    inequality: { group: A, name: 'Inequality on a number line', fields: [text('inequality', 'Inequality', '-1 < x <= 4', 'Also: x < 0 or x >= 3'), number('from', 'Line from', -5, -100, 100), number('to', 'to', 6, -100, 100)], draw: drawInequality },
    machine: { group: A, name: 'Function machine', fields: [text('inputs', 'Numbers going in', '1, 2, 5, x'), lines('rules', 'One rule on each line', '× 3\n+ 2'), check('answers', 'Show what comes out', true)], draw: drawMachine },
    mapping: { group: A, name: 'Mapping diagram', fields: [text('from', 'Left name', 'Domain'), text('to', 'Right name', 'Range'), lines('pairs', 'One arrow on each line', '1 -> 3\n2 -> 5\n3 -> 7')], draw: drawMapping },
    venn: {
        group: T, name: 'Venn diagram', fields: [
            choice('sets', 'Sets', '2', [['2', 'Two sets'], ['3', 'Three sets']]), text('universal', 'Universal set', 'ξ'), text('a', 'First set', 'A'), text('b', 'Second set', 'B'), text('c', 'Third set', 'C'),
            text('onlyA', 'Only in the first', '5'), text('onlyB', 'Only in the second', '7'), text('ab', 'In first and second', '3'), text('outside', 'In none', '2'),
            text('onlyC', 'Only in the third', ''), text('ac', 'In first and third', ''), text('bc', 'In second and third', ''), text('abc', 'In all three', ''),
            choice('shade', 'Shade', '', [['', 'Nothing'], ['ab', 'A ∩ B'], ['aub', 'A ∪ B'], ['onlya', 'A but not B'], ['nota', 'Not A']]),
        ],
        draw: drawVenn,
    },
    truthtable: {
        group: T, name: 'Truth table', fields: [lines('statements', 'One statement on each line', 'p and q\np or not q\np -> q', 'and, or, not, ->, <-> and brackets'), choice('symbols', 'Write', 'TF', [['TF', 'T and F'], ['10', '1 and 0']])],
        steps: (v) => linesOf(v.statements).length, draw: drawTruth,
    },
};
