/* The English playground: asks only about entries read on this device, and keeps the results on this device. */
import { GAP, grade, makeQuestions, mastery, plain, shuffle } from './questions.js';
import { change, load, readIds } from './store.js';

const root = document.getElementById('playground');
const T = JSON.parse(root.dataset.topic);
const CHUNK = 100;
const FILES = 6;          // the most word files one round loads
const LEAST = 5;          // entries read before there is anything to ask
const SECONDS = 20;       // for each question of a sprint
const MARKS = { got_it: 'Got it', partly: 'Partly there', not_yet: 'Not yet' };

const MODES = {
    mastery: ['Mastery', 'One at a time. What you miss comes back until you have it.'],
    trio: ['Find the shared word', { tenses: 'Three sentences share one tense. Which?', registers: 'Three words share one field. Which?', 'question-tags': 'Three sentences share one tag. Which?' }[T.slug] ?? 'Three sentences miss the same word. Which?'],
    match: ['Match', 'Join each one on the left to its partner on the right.'],
    explore: ['Explore', 'Look again at what you have read, one card at a time. No marks.'],
    sprint: ['Exam sprint', 'A mix against the clock. You see the answers at the end.'],
};
const modes = Object.keys(MODES).filter((m) => !['trio', 'match'].includes(m) || T.asks.includes(m));

/** el('p.note', 'words', child ...) */
function el(what, ...inside) {
    const [tag, ...classes] = what.split('.');
    const n = document.createElement(tag);
    if (classes.length) n.className = classes.join(' ');
    if (tag === 'button') n.type = 'button';
    n.append(...inside.filter((x) => x !== null && x !== undefined && x !== ''));
    return n;
}
const on = (n, work) => { n.addEventListener('click', work); return n; };
/** Text with ** ** in bold and the gap as a line. */
function rich(text) {
    const n = document.createElement('span');
    String(text).split(/(\*\*[^*]+\*\*|\u0001)/).forEach((part) => {
        if (part === GAP) { const g = el('span.gap', '\u00a0'); g.setAttribute('role', 'img'); g.setAttribute('aria-label', 'missing words'); n.append(g); }
        else if (part.startsWith('**')) n.append(el('strong', plain(part)));
        else n.append(part);
    });
    return n;
}
/** Shows a screen and moves the reader of a screen to its start. */
function show(...nodes) {
    root.replaceChildren(...nodes.filter(Boolean));
    const first = root.querySelector('[data-focus]');
    if (first) { first.tabIndex = -1; first.focus({ preventScroll: true }); }
    if (root.getBoundingClientRect().top < 0) root.scrollIntoView({ block: 'start' });
}

/* ---------- The words: loaded in files of 100, kept for when there is no internet ---------- */

const files = new Map();
async function file(n) {
    if (files.has(n)) return files.get(n);
    const url = `/english/${T.slug}/data/${n}`;
    let list = null;
    try {
        const r = await fetch(url);
        if (r.ok) {
            if ('caches' in window) { const copy = r.clone(); caches.open('sc-offline-v1').then((c) => c.put(url, copy)).catch(() => {}); }
            list = await r.json();
        }
    } catch { /* no internet: the copy below */ }
    if (!Array.isArray(list)) {
        const kept = 'caches' in window ? await caches.match(url).catch(() => null) : null;
        if (!kept) throw new Error('offline');
        list = await kept.json();
    }
    files.set(n, list);
    return list;
}
const fileOf = (id) => Math.floor((id - 1) / CHUNK) + 1;

async function entries(ids) {
    const want = new Set(ids);
    const lists = await Promise.allSettled([...new Set(ids.map(fileOf))].map(file));
    const good = lists.filter((l) => l.status === 'fulfilled');
    if (good.length === 0) throw new Error('offline');
    const found = new Map(good.flatMap((l) => l.value).filter((e) => want.has(e.i)).map((e) => [e.i, e]));
    return ids.map((i) => found.get(i)).filter(Boolean);
}

/** Entries for a round: what was missed before comes first, and never more than a few files. */
function pick(read, count, mode) {
    const again = load(T.slug).again.filter((i) => read.includes(i));
    const line = [...shuffle(again), ...shuffle(read.filter((i) => !again.includes(i)))];
    const use = new Set();
    const size = new Map();
    read.forEach((i) => size.set(fileOf(i), (size.get(fileOf(i)) ?? 0) + 1));
    if (mode === 'trio') [...size].sort((a, b) => b[1] - a[1]).slice(0, FILES).forEach(([f]) => use.add(f));
    const out = [];
    for (const i of line) {
        if (!use.has(fileOf(i))) { if (use.size >= FILES) continue; use.add(fileOf(i)); }
        out.push(i);
    }
    return mode === 'trio' ? out : out.slice(0, Math.max(count * 2, 30));
}

/* ---------- Choosing ---------- */

let choice = { mode: 'mastery', count: 10 };
try { choice = { ...choice, ...JSON.parse(localStorage.getItem('sc-english-choice') || '{}') }; } catch { /* the first time */ }
if (!modes.includes(choice.mode)) choice.mode = 'mastery';

function setup(message = '') {
    const read = readIds(T.slug);
    if (read.length < LEAST) {
        const a = el('a.btn', `Read the ${T.many}`);
        a.href = `/english/${T.slug}`;
        show(el('div.card', el('h2.h3', 'Read a little first'), el('p', `The playground asks only about what you have read on this device. Open at least ${LEAST} ${T.many} first${read.length ? `; you have read ${read.length}` : ''}.`), el('p', a)));
        return;
    }
    const picked = el('div.play-modes');
    picked.setAttribute('role', 'radiogroup');
    picked.setAttribute('aria-label', 'Way to practise');
    modes.forEach((m) => {
        const input = el('input');
        Object.assign(input, { type: 'radio', name: 'mode', value: m, checked: m === choice.mode });
        input.addEventListener('change', () => { choice.mode = m; counts.hidden = m === 'explore'; });
        picked.append(el('label.play-mode', input, el('span.play-mode__name', MODES[m][0]), el('span.play-mode__what', MODES[m][1])));
    });
    const counts = el('fieldset.play-count', el('legend.field__label', 'How many questions?'));
    counts.hidden = choice.mode === 'explore';
    const own = el('input');
    Object.assign(own, { type: 'number', min: 1, max: 100, inputMode: 'numeric', value: [5, 10, 20].includes(choice.count) ? '' : choice.count, placeholder: 'Your number' });
    own.setAttribute('aria-label', 'Your own number of questions');
    [5, 10, 20].forEach((n) => {
        const input = el('input');
        Object.assign(input, { type: 'radio', name: 'count', value: n, checked: n === choice.count });
        input.addEventListener('change', () => { choice.count = n; own.value = ''; });
        counts.append(el('label.choice', input, String(n)));
    });
    own.addEventListener('input', () => {
        const n = Math.round(Number(own.value));
        if (n >= 1) { choice.count = Math.min(100, n); counts.querySelectorAll('[type=radio]').forEach((r) => { r.checked = false; }); }
    });
    counts.append(own);
    const go = on(el('button.btn.play-go', 'Start'), () => start(go));
    show(
        message ? el('div.alert.alert--info', message) : null,
        el('p', `You have read ${read.length.toLocaleString('en')} ${T.many} on this device. The questions come only from those.`),
        picked, counts, el('p', go),
        el('p.note', 'Your results stay on this device.'),
    );
}

async function start(button, again = null) {
    try { localStorage.setItem('sc-english-choice', JSON.stringify(choice)); } catch { /* private mode */ }
    if (choice.mode === 'explore' && !again) { explore(); return; }
    if (button) { button.disabled = true; button.textContent = 'Getting your words…'; }
    try {
        const list = await entries(again ?? pick(readIds(T.slug), choice.count, choice.mode));
        const mode = again && choice.mode === 'trio' ? 'mastery' : choice.mode;
        const questions = makeQuestions({ slug: T.slug, asks: T.asks, entries: list, mode, count: again ? Math.max(again.length, 1) : choice.count });
        if (questions.length === 0) {
            setup(mode === 'trio' ? 'There are not yet three that share a word among those you have read. Read a few more, or choose another way.' : 'There are not enough different words for this yet. Read a few more, or choose another way.');
            return;
        }
        round(questions, mode);
    } catch {
        setup('These words are not on this device and there is no internet now. Try again when you are connected.');
    }
}

/* ---------- A round ---------- */

function round(questions, mode) {
    const results = [];
    const sprint = mode === 'sprint';
    const line = mode === 'mastery' ? mastery(questions) : null;
    const total = questions.length;
    let at = 0;
    let timer = 0;
    const end = Date.now() + total * SECONDS * 1000;
    const bar = el('progress.play-bar');
    bar.max = total;
    bar.setAttribute('aria-label', 'How far you are');
    const where = el('span');
    const clock = el('span.play-clock');
    const stop = on(el('button.btn.btn--small.btn--ghost', 'Finish now'), () => finish());
    const head = el('div.play-head', where, sprint ? clock : null, stop);
    const stage = el('div.play-stage');
    const finish = () => { clearInterval(timer); report(results, sprint ? questions.slice(results.length) : [], mode); };

    const next = () => {
        const q = line ? line.next() : questions[at];
        if (!q) { finish(); return; }
        const done = line ? total - line.left() : at;
        bar.value = done;
        where.textContent = line ? `${line.left()} to go` : `${at + 1} of ${total}`;
        const answered = (result, given) => {
            // In mastery the first try is the one that is kept.
            if (!results.some((r) => r.q === q)) results.push({ q, result, given });
            if (line) line.answered(result);
            at++;
        };
        if (q.type === 'match') matchBoard(stage, q, (pairs) => { pairs.forEach((p) => results.push(p)); at++; next(); });
        else ask(stage, q, sprint, answered, next, () => (line ? line.left() === 0 : at >= total));
    };
    show(head, bar, stage);
    if (sprint) {
        const tick = () => {
            const left = Math.max(0, Math.round((end - Date.now()) / 1000));
            clock.textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
            clock.classList.toggle('is-short', left <= 15);
            if (left === 0) finish();
        };
        timer = setInterval(tick, 500);
        tick();
    }
    next();
}

function ask(stage, q, sprint, answered, next, last) {
    const title = el('h2.play-ask', q.ask);
    title.dataset.focus = '1';
    const say = el('div.play-say');
    say.setAttribute('aria-live', 'polite');
    const box = el('div.play-options');
    const parts = [title];
    if (q.lines) parts.push(el('ol.play-lines', ...q.lines.map((l) => el('li', rich(l)))));
    if (q.text) parts.push(el('p.play-text', rich(q.text)));
    if (q.help) parts.push(el('p.note', `Meaning: ${q.help}`));
    let tries = 0;
    const close = (result, given) => {
        box.querySelectorAll('button, input').forEach((b) => { b.disabled = true; });
        answered(result, given);
        if (sprint) { next(); return; }
        const go = on(el('button.btn', last() ? 'See how it went' : 'Next'), next);
        say.replaceChildren(el(`div.fb-note.fb-note--${{ got_it: 'did_well', partly: 'off_track', not_yet: 'next_step' }[result]}`,
            el('p.fb-note__title', MARKS[result]),
            result === 'got_it' ? null : el('p', 'The answer: ', el('strong', q.answer)),
            q.full ? el('p', rich(q.full)) : null,
            el('p', q.why)), el('p', go));
        go.focus({ preventScroll: true });
        say.scrollIntoView({ block: 'nearest' });
    };
    if (q.type === 'type') {
        const input = el('input.play-input');
        Object.assign(input, { type: 'text', autocomplete: 'off', autocapitalize: 'none', spellcheck: false, maxLength: 60 });
        input.setAttribute('aria-label', q.ask);
        const form = el('form.play-type', input, el('button.btn', 'Check'));
        form.lastChild.type = 'submit';
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const given = input.value.trim();
            if (given === '') return;
            tries++;
            const r = grade(q, given, tries);
            if (sprint || r !== 'not_yet' || tries > 1) { close(r, given); return; }
            say.replaceChildren(el('div.fb-note.fb-note--off_track', el('p', q.near?.some((n) => n.toLowerCase() === given.toLowerCase()) ? 'That is another form of this verb. Look at the question again.' : 'Not yet. Say the forms aloud and try once more.')));
            input.select();
        });
        box.append(form);
    } else {
        q.options.forEach((o) => {
            const b = on(el('button.play-option', o), () => {
                tries++;
                const r = grade(q, o, tries);
                b.classList.add(r === 'not_yet' ? 'is-other' : 'is-right');
                if (sprint || r !== 'not_yet' || tries > 1 || q.options.length < 3) {
                    if (!sprint && r === 'not_yet') box.querySelectorAll('button').forEach((x) => x.classList.toggle('is-right', x.textContent === q.answer));
                    close(r, o);
                    return;
                }
                b.disabled = true;
                say.replaceChildren(el('div.fb-note.fb-note--off_track', el('p', 'Not that one. Look again and try once more.')));
            });
            box.append(b);
        });
    }
    stage.replaceChildren(...parts, box, say);
    (q.type === 'type' ? box.querySelector('input') : title).focus({ preventScroll: true });
}

/** Two columns: touch one on the left, then its partner. */
function matchBoard(stage, q, done) {
    const tries = new Map();
    let left = null;
    const say = el('p.note');
    say.setAttribute('aria-live', 'polite');
    say.textContent = 'Choose one on the left, then its partner on the right.';
    const choose = (b) => {
        left = b;
        lefts.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    };
    const lefts = q.pairs.map((p) => { const b = on(el('button.play-option', p.left), () => choose(b)); b.setAttribute('aria-pressed', 'false'); b.pair = p; return b; });
    const joined = [];
    const rights = q.rights.map((r) => {
        const b = on(el('button.play-option', r), () => {
            if (!left) { say.textContent = 'First choose one on the left.'; return; }
            const p = left.pair;
            tries.set(p, (tries.get(p) ?? 0) + 1);
            if (p.right !== r) { say.textContent = `Not that one for “${p.left}”. Look again.`; return; }
            joined.push(p);
            [left, b].forEach((x) => { x.disabled = true; x.classList.add('is-right'); x.prepend(el('span.play-pair', String(joined.length))); });
            left.setAttribute('aria-pressed', 'false');
            left = null;
            say.textContent = p.why;
            if (joined.length === q.pairs.length) {
                const go = on(el('button.btn', 'Next'), () => done(q.pairs.map((x) => {
                    const n = tries.get(x) ?? 1;
                    return { q: { ask: q.ask, text: x.left, answer: x.right, why: x.why, ids: [x.id] }, result: n === 1 ? 'got_it' : n === 2 ? 'partly' : 'not_yet', given: '' };
                })));
                stage.append(el('p', go));
                go.focus({ preventScroll: true });
            }
        });
        return b;
    });
    const title = el('h2.play-ask', q.ask);
    title.tabIndex = -1;
    stage.replaceChildren(title, el('div.play-match', el('div', ...lefts), el('div', ...rights)), say);
    title.focus({ preventScroll: true });
}

/* ---------- How it went ---------- */

function report(results, missed, mode) {
    const n = { got_it: 0, partly: 0, not_yet: 0 };
    results.forEach((r) => { n[r.result]++; });
    const again = [...new Set(results.filter((r) => r.result === 'not_yet').flatMap((r) => r.q.ids))];
    if (results.length > 0) {
        const fine = new Set(results.filter((r) => r.result === 'got_it').flatMap((r) => r.q.ids));
        change(T.slug, (s) => {
            s.answered += results.length;
            s.got += n.got_it;
            s.partly += n.partly;
            s.since = 0;
            s.later = 0;
            s.again = [...new Set([...again, ...s.again.filter((i) => !fine.has(i))])].slice(0, 200);
        });
    }
    const title = el('h2.h3', results.length === 0 ? 'Stopped before the first answer' : n.not_yet + n.partly === 0 ? 'You have all of them!' : 'How it went');
    title.dataset.focus = '1';
    const tiles = el('div.play-tiles', ...Object.entries(MARKS).map(([k, label]) => el(`div.play-tile.fb--${k}`, el('strong', String(n[k])), label)));
    const list = el('ol.play-results', ...results.map((r) => el('li', el(`span.fb.fb--${r.result}`, MARKS[r.result]), ' ', r.q.text ? rich(r.q.text) : r.q.lines ? rich(r.q.lines.join(' / ')) : r.q.ask,
        el('br'), el('strong', r.q.answer), r.given && r.result === 'not_yet' ? el('span.muted', ` (you chose: ${r.given})`) : null, el('p.note', r.q.why))));
    const save = T.canSave && results.length > 0 ? saving() : null;
    show(title, results.length ? tiles : null,
        missed.length && results.length ? el('p.note', `The time ended before ${missed.length} question${missed.length === 1 ? '' : 's'}. That is fine: a sprint gets easier each time.`) : null,
        el('p.play-next', on(el('button.btn', 'Practise again'), () => setup()), again.length ? on(el('button.btn.btn--ghost', 'Practise what was “Not yet”'), (e) => { choice.mode = mode === 'explore' ? 'mastery' : mode; start(e.target, again); }) : null),
        save, results.length ? el('h3', 'Answers and reasons') : null, results.length ? list : null);
}

function saving() {
    const say = el('span.muted');
    say.setAttribute('role', 'status');
    const b = on(el('button.btn.btn--small.btn--ghost', 'Save to my progress'), async () => {
        b.disabled = true;
        const s = load(T.slug);
        try {
            const { send } = await import('../outbox.js');
            const r = await send('/english/progress', { topic: T.slug, read: readIds(T.slug).length, answered: s.answered, got_it: s.got, partly: s.partly });
            say.textContent = r.state === 'waiting' ? ' Kept on this device. It is sent when you have internet.' : r.state === 'refused' ? ` ${r.body?.error ?? 'Not saved.'}` : ' Saved.';
            if (r.state === 'refused') b.disabled = false;
        } catch {
            say.textContent = ' Not saved. Try again.';
            b.disabled = false;
        }
    });
    return el('p.note', b, say, el('br'), 'Saves only your totals, so that you see them on your other devices and your tutor can encourage you.');
}

/* ---------- Explore: cards, no marks ---------- */

function explore() {
    const read = readIds(T.slug);
    const groupOf = (i) => T.groups.findIndex((g) => i >= g.from && i < g.from + g.count);
    const select = el('select');
    select.append(new Option(`Everything you have read (${read.length})`, ''));
    T.sets.forEach((s, n) => { const k = read.filter((i) => s.ids.includes(i)).length; if (k) select.append(new Option(`${s.name} (${k})`, `s${n}`)); });
    T.groups.forEach((g, n) => { const k = read.filter((i) => groupOf(i) === n).length; if (k) select.append(new Option(`${T.group === 'Letter' ? 'Letter ' : ''}${g.name} (${k})`, `g${n}`)); });
    const card = el('div.play-card');
    card.setAttribute('aria-live', 'polite');
    const where = el('span.muted');
    let list = read;
    let at = 0;
    const draw = async () => {
        where.textContent = `${at + 1} of ${list.length}`;
        let e;
        try { [e] = await entries([list[at]]); } catch { card.replaceChildren(el('p', 'This card is not on this device and there is no internet now.')); return; }
        if (!e) { card.replaceChildren(el('p', 'This entry is no longer in the list.')); return; }
        const back = el('div', e.f ? el('p', `${e.f[0]}, ${e.f[1]}, ${e.f[2]}, ${e.f[3]}`) : null, el('p.word__meaning', e.m), e.x ? el('p.word__example', rich(e.x)) : null, e.n && !e.f ? el('p.note', e.n) : null);
        back.hidden = true;
        const turn = on(el('button.btn.btn--small', 'Show the meaning'), () => { back.hidden = false; turn.remove(); });
        card.replaceChildren(el('p.play-card__term', e.t), turn, back);
    };
    const go = (d) => { at = (at + d + list.length) % list.length; draw(); };
    select.addEventListener('change', () => {
        const n = Number(select.value.slice(1));
        list = select.value === '' ? read : read.filter((i) => (select.value[0] === 's' ? T.sets[n].ids.includes(i) : groupOf(i) === n));
        at = 0;
        draw();
    });
    const title = el('h2.h3', 'Explore');
    title.dataset.focus = '1';
    show(title, el('label.field', el('span.field__label', 'Show'), select), card,
        el('p.play-next', on(el('button.btn.btn--ghost', 'Previous'), () => go(-1)), where, on(el('button.btn', 'Next card'), () => go(1))),
        el('p', on(el('button.btn.btn--small.btn--ghost', 'Choose another way'), () => setup())));
    draw();
}

setup();
