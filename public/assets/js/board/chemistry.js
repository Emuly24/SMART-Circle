/** Reads chemical equations, counts atoms and charge, and balances. Pure. */

const ELEMENTS = new Set('H He Li Be B C N O F Ne Na Mg Al Si P S Cl Ar K Ca Sc Ti V Cr Mn Fe Co Ni Cu Zn Ga Ge As Se Br Kr Rb Sr Y Zr Nb Mo Tc Ru Rh Pd Ag Cd In Sn Sb Te I Xe Cs Ba La Ce Pr Nd Pm Sm Eu Gd Tb Dy Ho Er Tm Yb Lu Hf Ta W Re Os Ir Pt Au Hg Tl Pb Bi Po At Rn Fr Ra Ac Th Pa U Np Pu Am'.split(' '));
export const STATES = ['', 's', 'l', 'g', 'aq'];

/** The two sides of what was typed in one box: "2H2 + O2 -> 2H2O". */
export const sides = (text) => String(text).split(/<=>|⇌|-+>|→|=/).map((s) => s.trim());

const plain = (s) => s.replace(/[₀-₉]/g, (c) => String(c.charCodeAt(0) - 0x2080)).replace(/⁺/g, '^+').replace(/⁻/g, '^-').replace(/−/g, '-').replace(/[·•]/g, '.');

/** Counts the atoms of a formula without its charge. Throws with a reason a student understands. */
function count(formula) {
    const total = {};
    const add = (to, from, k) => Object.entries(from).forEach(([e, n]) => { to[e] = (to[e] || 0) + n * k; });
    for (const part of formula.split('.')) {
        const [, times, body] = part.match(/^(\d*)(.*)$/);
        const stack = [{}];
        const re = /([A-Z][a-z]?)(\d*)|([([])|([)\]])(\d*)|(.)/g;
        for (let m; (m = re.exec(body));) {
            if (m[1]) {
                if (!ELEMENTS.has(m[1])) throw new Error(`“${m[1]}” is not an element. Check the capital letters.`);
                add(stack[stack.length - 1], { [m[1]]: 1 }, Number(m[2] || 1));
            } else if (m[3]) stack.push({});
            else if (m[4]) {
                if (stack.length < 2) throw new Error(`A bracket is missing in ${formula}.`);
                const inner = stack.pop();
                add(stack[stack.length - 1], inner, Number(m[5] || 1));
            } else throw new Error(`“${m[6]}” can not be read in ${formula}.`);
        }
        if (stack.length > 1) throw new Error(`A bracket is not closed in ${formula}.`);
        add(total, stack[0], Number(times || 1));
    }
    return total;
}

/** One substance: "2SO4^2-(aq)" → { n, formula, charge, state, gas, atoms }. */
export function species(text) {
    let s = plain(text.trim());
    let gas = '';
    s = s.replace(/\s*([↑↓])/, (_, a) => ((gas = a), ''));
    let state = '';
    s = s.replace(/\s*\((s|l|g|aq)\)\s*$/, (_, a) => ((state = a), ''));
    const [, n, rest] = s.match(/^(\d*)\s*(.*)$/);
    let formula = rest.replace(/\s+/g, '');
    let charge = 0;
    const ion = formula.match(/\^\{?(\d*)([+-])\}?$/) || formula.match(/()([+-])$/);
    if (ion) {
        charge = Number(ion[1] || 1) * (ion[2] === '+' ? 1 : -1);
        formula = formula.slice(0, ion.index);
    }
    if (!formula) throw new Error('A substance is missing.');

    return { n: Number(n || 1), formula, charge, state, gas, atoms: formula === 'e' ? {} : count(formula) };
}

/** "Na+(aq) + Cl-(aq)": a plus between substances, not the charge of an ion. */
export const side = (text) => plain(String(text)).split(/\s\+\s|\+(?=\s*\d*\s*(?:[A-Z[]|\((?!(?:s|l|g|aq)\))|e\b))/).map((s) => s.trim()).filter(Boolean).map(species);

export function write(list) {
    return list.map((s) => `${s.n > 1 ? s.n : ''}${s.formula}${s.charge ? `^${Math.abs(s.charge) > 1 ? Math.abs(s.charge) : ''}${s.charge > 0 ? '+' : '-'}` : ''}${s.state ? `(${s.state})` : ''}${s.gas}`).join(' + ');
}

/** In the notation of formula.js. */
export function pretty(s) {
    const body = s.formula.replace(/([A-Za-z)\]])(\d+)/g, '$1_{$2}').replace(/\./g, '·');
    const charge = s.charge ? `^{${Math.abs(s.charge) > 1 ? Math.abs(s.charge) : ''}${s.charge > 0 ? '+' : '−'}}` : '';
    return { count: s.n > 1 ? String(s.n) : '', body: body + charge, state: s.state ? `(${s.state})` : '', gas: s.gas };
}

/** Atoms and charge on both sides: [{ what, left, right }]. */
export function tally(left, right) {
    const names = [...new Set([...left, ...right].flatMap((s) => Object.keys(s.atoms)))];
    const sum = (list, f) => list.reduce((t, s) => t + s.n * f(s), 0);
    const rows = names.map((e) => ({ what: e, left: sum(left, (s) => s.atoms[e] || 0), right: sum(right, (s) => s.atoms[e] || 0) }));
    if ([...left, ...right].some((s) => s.charge)) rows.push({ what: 'charge', left: sum(left, (s) => s.charge), right: sum(right, (s) => s.charge) });
    return rows;
}
export const isBalanced = (left, right) => left.length > 0 && right.length > 0 && tally(left, right).every((r) => r.left === r.right);

const gcd = (a, b) => (b ? gcd(b, a % b) : Math.abs(a));

/** The smallest whole numbers that balance, or null when there are none (or more than one way). */
export function balance(left, right) {
    const all = [...left, ...right];
    const names = [...new Set(all.flatMap((s) => Object.keys(s.atoms)))];
    const sign = (i) => (i < left.length ? 1 : -1);
    const m = names.map((e) => all.map((s, i) => sign(i) * (s.atoms[e] || 0)));
    m.push(all.map((s, i) => sign(i) * s.charge));
    // Elimination with whole numbers only.
    const pivots = [];
    let r = 0;
    for (let c = 0; c < all.length && r < m.length; c++) {
        const p = m.findIndex((line, i) => i >= r && line[c] !== 0);
        if (p < 0) continue;
        [m[r], m[p]] = [m[p], m[r]];
        for (let i = 0; i < m.length; i++) {
            if (i === r || m[i][c] === 0) continue;
            const [a, b] = [m[r][c], m[i][c]];
            m[i] = m[i].map((v, k) => v * a - m[r][k] * b);
            const g = m[i].reduce((x, y) => gcd(x, y), 0) || 1;
            m[i] = m[i].map((v) => v / g);
        }
        pivots.push(c);
        r++;
    }
    if (pivots.length !== all.length - 1) return null;
    const free = all.findIndex((_, c) => !pivots.includes(c));
    const scale = pivots.reduce((s, c, i) => (s * Math.abs(m[i][c])) / (gcd(s, m[i][c]) || 1), 1);
    const out = all.map((_, c) => (c === free ? scale : (-m[pivots.indexOf(c)][free] * scale) / m[pivots.indexOf(c)][c]));
    const g = out.reduce((x, y) => gcd(x, y), 0) || 1;
    const result = out.map((v) => v / g);

    return result.every((v) => v > 0 && Number.isInteger(v)) ? result : null;
}
