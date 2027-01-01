/**
 * Makes the questions of the English playground from entries the student has read. No page and no storage here, so that it can
 * be tested on its own (tests/js/english.test.mjs).
 *
 * A question: { type: 'choose' | 'type' | 'match', ask, text?, lines?, help?, options?, answer, accept?, near?, pairs?, why, full?, ids }
 * In text and lines, GAP stands for the missing words.
 */

export const GAP = '\u0001';
export const plain = (s) => String(s ?? '').replaceAll('**', '');
const same = (a, b) => String(a).trim().toLowerCase() === String(b).trim().toLowerCase();
const SMALL = new Set('a an and are as at be been but by did do for from had has have he her him his i in is it its me my no not of off on or our out she so than that the their them they this to too up us was we were will with you your'.split(' '));

/** Random numbers that can be repeated in a test. */
export function seeded(seed) {
    let a = seed >>> 0;
    return () => {
        a = (a + 0x6D2B79F5) >>> 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

export function shuffle(list, random = Math.random) {
    const a = [...list];
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(random() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
}

const bolds = (x) => [...String(x ?? '').matchAll(/\*\*([^*]+)\*\*/g)];

/** The word of an entry that can be taken out of its example: the shared word when it is there, else the longest. */
function keyWord(e) {
    const words = bolds(e.x).flatMap((m) => m[1].split(/[^\p{L}'-]+/u)).filter(Boolean);
    if (e.k && words.some((w) => same(w, e.k))) return words.find((w) => same(w, e.k));
    return words.filter((w) => !SMALL.has(w.toLowerCase()) && !w.includes("'")).sort((a, b) => b.length - a.length)[0] ?? null;
}

/** Takes words out of the bold part of an example; null when they are not there. */
function without(x, words) {
    const escaped = words.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const find = new RegExp(`(?<![\\p{L}-])${escaped}(?![\\p{L}-])`, 'iu');
    let done = null;
    const text = String(x).replace(/\*\*([^*]+)\*\*/g, (all, inner) => {
        // The small word of "give up" is the last one: the last bold part that has it wins.
        if (find.test(inner)) done = inner;
        return all;
    });
    if (done === null) return null;
    const at = text.lastIndexOf(`**${done}**`);
    const words2 = done.match(find)[0];
    return { text: plain(text.slice(0, at)) + done.replace(find, GAP) + plain(text.slice(at + done.length + 4)), answer: words2 };
}

/** What is missing in the example of an entry, for its topic. */
export function gapOf(slug, e) {
    if (!bolds(e.x).length) return null;
    if (slug === 'phrasal-verbs') return e.k ? without(e.x, e.k) : null;
    if (slug === 'idioms') { const w = keyWord(e); return w ? without(e.x, w) : null; }
    const b = bolds(e.x)[0];
    return { text: plain(e.x.slice(0, b.index)) + GAP + plain(e.x.slice(b.index + b[0].length)), answer: b[1] };
}

/** Small words that often fit the same gap: never right and wrong in one question. */
const TWINS = ['about around round', 'in into inside within', 'on onto upon', 'off away out from', 'by near beside alongside', 'to toward towards until till', 'under underneath below beneath', 'over above across',
    'through throughout', 'between among amongst betwixt', 'for since during'].map((g) => g.split(' '));
const twins = (a, b) => TWINS.some((g) => g.includes(a.toLowerCase()) && g.includes(b.toLowerCase()));

/** Up to n different others, none the same as the answer; words as long as the answer first. */
function others(pool, answer, n, random) {
    const out = [];
    const size = (w) => Math.abs(w.split(' ').length - answer.split(' ').length);
    const line = shuffle(pool.filter(Boolean), random);
    if (answer.split(' ').length <= 3) line.sort((a, b) => Math.min(1, size(a)) - Math.min(1, size(b)));
    for (const p of line) {
        if (!same(p, answer) && !twins(p, answer) && !out.some((o) => same(o, p))) out.push(p);
        if (out.length === n) break;
    }
    return out;
}

/** Meanings that say nearly the same must not stand beside each other as right and wrong. */
function alike(a, b) {
    const w = (s) => new Set(s.toLowerCase().split(/[^\p{L}]+/u).filter((x) => x.length > 2 && !SMALL.has(x)));
    const [x, y] = [w(a), w(b)];
    return [...x].some((i) => y.has(i));
}

function choose(question, wrong, random) {
    if (wrong.length === 0) return null;
    return { type: 'choose', ...question, options: shuffle([question.answer, ...wrong], random) };
}

/** Why the answer is right, in one or two sentences. */
export function why(slug, e) {
    if (slug === 'verb-forms') return `${e.t}, ${e.f[0]}, ${e.f[1]}, ${e.f[2]}, ${e.f[3]}: ${e.m}.`;
    if (slug === 'question-tags') return e.m;
    if (slug === 'tenses') return e.m;
    if (slug === 'adjective-order') return e.n;
    if (slug === 'confusable-words') return `“${e.t}” means ${e.m}. ${e.n ?? ''}`.trim();
    return `“${e.t}” means: ${e.m}.`;
}

const FORMS = ['-s form', 'past simple', 'past participle', '-ing form'];
const KIND = { tenses: 'Which tense is this?', registers: 'Which field does this word belong to?' };

const MAKE = {
    gap(slug, e, all, random) {
        const g = gapOf(slug, e);
        if (!g) return null;
        const pool = e.o ?? all.filter((x) => x.i !== e.i && !(slug === 'idioms' || slug === 'registers') || !alike(x.m, e.m)).map((x) => (slug === 'phrasal-verbs' || slug === 'prepositions' ? x.k : gapOf(slug, x)?.answer));
        const lower = g.text.startsWith(GAP) ? (s) => s[0].toUpperCase() + s.slice(1) : (s) => s;
        const wrong = others(pool, g.answer, 3, random).map(lower);
        const ask = { tenses: 'Choose the right form of the verb.', 'question-tags': 'Choose the right question tag.' }[slug] ?? 'What is missing?';
        return choose({ ask, text: g.text, help: ['tenses', 'question-tags'].includes(slug) ? '' : e.m, answer: lower(g.answer), full: e.x, why: why(slug, e), ids: [e.i] }, wrong, random);
    },
    meaning(slug, e, all, random) {
        const wrong = others(all.filter((x) => !alike(x.m, e.m)).map((x) => x.m), e.m, 3, random);
        return choose({ ask: 'What does it mean?', text: e.t, answer: e.m, full: e.x ?? '', why: why(slug, e), ids: [e.i] }, wrong, random);
    },
    term(slug, e, all, random) {
        const wrong = others(all.filter((x) => !alike(x.m, e.m)).map((x) => x.t), e.t, 3, random);
        return choose({ ask: 'Which one means this?', text: e.m, answer: e.t, full: e.x ?? '', why: why(slug, e), ids: [e.i] }, wrong, random);
    },
    kind(slug, e, all, random) {
        const wrong = others(all.map((x) => x.k), e.k, 3, random);
        return choose({ ask: KIND[slug], text: slug === 'registers' ? e.t : plain(e.x), answer: e.k, full: e.x, why: slug === 'registers' ? `${why(slug, e)} It is used in: ${e.k}.` : why(slug, e), ids: [e.i] }, wrong, random);
    },
    order(slug, e, all, random) {
        return choose({ ask: 'Which is in the right order?', answer: e.t, full: e.x, why: why(slug, e), ids: [e.i] }, e.o ?? [], random);
    },
    forms(slug, e, all, random) {
        const n = [1, 2, 1, 2, 3, 0][Math.floor(random() * 6)];
        return { type: 'type', ask: `Write the ${FORMS[n]} of “${e.t}”.`, help: e.m, answer: e.f[n].replace('/', ' or '), accept: e.f[n].split('/'), near: [e.t, ...e.f.flatMap((f) => f.split('/'))], why: why(slug, e), ids: [e.i] };
    },
};

/** Three entries that share a word (or a tense, a field ...). */
function trios(slug, entries, random) {
    const by = new Map();
    entries.forEach((e) => { if (e.k) by.set(e.k, [...(by.get(e.k) ?? []), e]); });
    const names = [...by.keys()];
    const out = [];
    for (const k of shuffle(names, random)) {
        const label = ['tenses', 'registers'].includes(slug);
        const some = shuffle(by.get(k), random).map((e) => {
            if (slug === 'registers') return { e, line: e.t };
            if (slug === 'tenses') return { e, line: plain(e.x) };
            const g = slug === 'collocations' || slug === 'question-tags' || slug === 'prepositions' ? gapOf(slug, e) : without(e.x, k);
            return { e, line: g?.text };
        }).filter((x) => x.line);
        const wrong = others(names, k, 3, random);
        for (let i = 0; i + 3 <= some.length && i < 6; i += 3) {
            const three = some.slice(i, i + 3);
            const q = choose({
                ask: { tenses: 'Which tense do all three share?', registers: 'Which field do all three belong to?', 'question-tags': 'Which tag fits all three?' }[slug] ?? 'One word is missing in all three. Which?',
                lines: three.map((x) => x.line), answer: k, full: '',
                help: slug === 'collocations' ? 'It may have a different form in each sentence.' : '',
                why: label ? three.map((x) => why(slug, x.e)).filter((w, n, a) => a.indexOf(w) === n).join(' ') : three.map((x) => plain(x.e.x)).join(' '), ids: three.map((x) => x.e.i),
            }, wrong, random);
            if (q) out.push(q);
        }
    }
    return shuffle(out, random);
}

const PAIRS = {
    'verb-forms': ['Match each verb to its past simple.', (e) => e.f[1].replace('/', ' or ')],
    'question-tags': ['Match each sentence to its tag.', (e) => e.k],
    tenses: ['Match each sentence to its tense.', (e) => e.k],
};

/** Boards of five: left and right, every right side different. */
function matches(slug, entries, random) {
    const [ask, right] = PAIRS[slug] ?? ['Match each one to its meaning.', (e) => e.m];
    const out = [];
    let board = [];
    for (const e of shuffle(entries, random)) {
        const r = right(e);
        if (!r || board.some((p) => same(p.right, r) || same(p.left, e.t) || (!PAIRS[slug] && alike(p.right, r)))) continue;
        board.push({ left: e.t, right: r, id: e.i, why: why(slug, e) });
        if (board.length === 5) { out.push(board); board = []; }
    }
    if (out.length === 0 && board.length >= 3) out.push(board);
    return out.map((pairs) => ({ type: 'match', ask, pairs, rights: shuffle(pairs.map((p) => p.right), random), ids: pairs.map((p) => p.id) }));
}

/**
 * @param {{slug: string, asks: string[], entries: object[], mode: string, count: number, random?: () => number}} o
 *   entries: what was read, the ones to ask first at the front; mode: mastery, trio, match or sprint
 * @returns {object[]} at most count questions (a match counts as its pairs)
 */
export function makeQuestions({ slug, asks, entries, mode, count, random = Math.random }) {
    if (mode === 'trio') return trios(slug, entries, random).slice(0, count);
    if (mode === 'match') return matches(slug, entries, random).slice(0, Math.max(1, Math.ceil(count / 5)));
    const kinds = asks.filter((a) => MAKE[a]);
    const out = [];
    let turn = Math.floor(random() * kinds.length);
    for (let round = 0; round < 2 && out.length < count; round++) {
        for (const e of entries) {
            if (out.length >= count) break;
            for (let i = 0; i < kinds.length; i++) {
                const q = MAKE[kinds[(turn + i) % kinds.length]](slug, e, entries, random);
                if (q && !out.some((x) => x.ids[0] === e.i && x.ask === q.ask && x.answer === q.answer)) { out.push(q); turn += i + 1; break; }
            }
        }
    }
    // An exam sprint mixes in questions about three sentences.
    if (mode === 'sprint' && asks.includes('trio')) {
        trios(slug, entries, random).slice(0, Math.floor(count / 5)).forEach((q, n) => { if (out[n * 5 + 4]) out[n * 5 + 4] = q; });
    }
    return shuffle(out, random);
}

/** One letter wrong, missing, extra or swapped. */
export function nearly(a, b) {
    [a, b] = [a.toLowerCase().trim(), b.toLowerCase().trim()];
    if (a === b || Math.abs(a.length - b.length) > 1 || b.length < 4) return false;
    let i = 0;
    while (i < a.length && a[i] === b[i]) i++;
    const [x, y] = [a.slice(i), b.slice(i)];
    return x.slice(1) === y.slice(1) || x.slice(1) === y || x === y.slice(1) || (x[0] === y[1] && x[1] === y[0] && x.slice(2) === y.slice(2));
}

/** got_it, partly (a near miss, or right at the second try) or not_yet. */
export function grade(q, answer, tries = 1) {
    if (q.type === 'type') {
        if (q.accept.some((a) => same(a, answer))) return tries === 1 ? 'got_it' : 'partly';
        return q.accept.some((a) => nearly(answer, a)) ? 'partly' : 'not_yet';
    }
    return same(answer, q.answer) ? (tries === 1 ? 'got_it' : 'partly') : 'not_yet';
}

/**
 * The line of questions in Mastery: one that was missed comes back a few places later, and stays until it has been right twice.
 */
export function mastery(questions) {
    const line = questions.map((q) => ({ q, need: 1 }));
    return {
        next: () => line[0]?.q ?? null,
        left: () => line.length,
        answered(result) {
            const item = line.shift();
            if (!item) return;
            item.need = result === 'got_it' ? item.need - 1 : 2;
            if (item.need > 0) line.splice(Math.min(3, line.length), 0, item);
        },
    };
}
