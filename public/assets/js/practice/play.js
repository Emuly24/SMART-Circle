/**
 * The playground of the school subjects. Its questions come from pages the student has open: the same question cards as in the
 * practice library, the words, and the steps to order. Results stay on this device (english/store.js keeps them).
 */
import { MARKS, ask, el, matchBoard, on, orderBoard, words } from '../play-ui.js';
import { mastery, shuffle } from '../english/questions.js';
import { change, load } from '../english/store.js';
import { article, enhance, marked as auto } from './item.js';

const SECONDS = { word: 20, item: 60 };   // for each mark of a question in a sprint
export const MODES = {
    mastery: ['Mastery', 'One at a time. What you miss comes back until you have it.'],
    trio: ['Find what they share', 'Three words belong together. To what?'],
    match: ['Match', 'Join each word to its meaning.'],
    explore: ['Explore', 'Turn the cards, one at a time. No marks.'],
    sprint: ['Exam sprint', 'A mix against the clock. You see the answers at the end.'],
};
export const key = (topic) => `practice:${topic}`;

/** What a page (or a piece of one) holds. Parts that wait for a lesson or notes are left out. */
export function collect(root) {
    const pool = { items: [], sets: [], orders: [] };
    root.querySelectorAll('.ppart:not([data-waits])').forEach((part) => {
        const topic = part.dataset.topic;
        part.querySelectorAll('.pitem[data-item]:not(.pitem--made)').forEach((a) => pool.items.push({ topic, id: a.id, article: a.cloneNode(true), ...JSON.parse(a.dataset.item) }));
        part.querySelectorAll('[data-words]').forEach((s) => pool.sets.push({ topic, title: s.dataset.words, rows: [...s.querySelectorAll('dl > div')].map((d) => ({ term: d.children[0].innerHTML, meaning: d.children[1].innerHTML })) }));
        part.querySelectorAll('[data-order]').forEach((o) => pool.orders.push({ topic, title: o.querySelector('h4').innerHTML, rows: [...o.querySelectorAll('li')].map((li) => li.innerHTML) }));
    });
    return pool;
}

/* ---------- Questions ---------- */

const others = (list, not, n) => shuffle([...new Set(list)].filter((x) => x !== not)).slice(0, n);
const same = (row) => `${row.term}: ${row.meaning}`;
const wordId = (term) => `w:${term.replace(/<[^>]+>/g, '').toLowerCase()}`;

export function wordQuestion(set, row, sets, turn) {
    const near = [...set.rows, ...sets.flatMap((s) => s.rows)].filter((r) => r.meaning !== row.meaning && r.term !== row.term);
    const own = turn ? 'term' : 'meaning';
    // Words of the same set first: they are the ones that get mixed up.
    const wrong = [...others(set.rows.filter((r) => near.includes(r)).map((r) => r[own]), row[own], 3)];
    wrong.push(...others(near.map((r) => r[own]).filter((x) => !wrong.includes(x)), row[own], 3 - wrong.length));
    return { type: 'choose', html: true, topic: set.topic, ids: [wordId(row.term)], ask: turn ? 'Which word fits this meaning?' : 'What does this mean?', text: turn ? row.meaning : `<strong>${row.term}</strong>`,
        options: shuffle([row[own], ...wrong]), answer: row[own], why: same(row), size: 'word' };
}

export function trios(sets, count) {
    const good = sets.filter((s) => s.rows.length >= 3);
    const titles = [...new Set(good.map((s) => s.title))];
    if (titles.length < 2) return [];
    return shuffle(good).slice(0, count).map((s) => {
        const three = shuffle(s.rows).slice(0, 3);
        return { type: 'choose', html: true, topic: s.topic, ids: three.map((r) => wordId(r.term)), ask: 'What do these three share?', lines: three.map((r) => r.term), options: shuffle([s.title, ...others(titles, s.title, 3)]).map(escape), answer: escape(s.title), why: three.map(same).join('<br>'), size: 'word' };
    });
}
const escape = (t) => { const n = document.createElement('i'); n.textContent = t; return n.innerHTML; };

const matches = (sets, count) => shuffle(sets.filter((s) => s.rows.length >= 3)).slice(0, Math.max(1, Math.ceil(count / 5))).map((s) => {
    const pairs = shuffle(s.rows).slice(0, 5).map((r) => ({ left: r.term, right: r.meaning, id: wordId(r.term), why: same(r) }));
    return { type: 'match', html: true, topic: s.topic, ask: 'Join each word to its meaning', pairs, rights: shuffle(pairs.map((p) => p.right)), ids: pairs.map((p) => p.id) };
});

const itemQuestion = (i) => ({ type: 'item', topic: i.topic, ids: [i.id], item: i, html: true, size: 'item', marks: i.marks });

/** At most count questions; what was "Not yet" before comes first. */
export function make(pool, mode, count, only = null) {
    if (mode === 'trio') return trios(pool.sets, count);
    if (mode === 'match') return matches(pool.sets, count);
    const sprint = mode === 'sprint';
    const items = pool.items.filter((i) => !sprint || auto(i.type)).map(itemQuestion);
    const enough = pool.sets.flatMap((s) => s.rows).length > 2;
    const wordy = (enough ? pool.sets.flatMap((s) => s.rows.map((r) => [s, r])) : []).map(([s, r]) => wordQuestion(s, r, pool.sets, Math.random() < 0.5));
    const orders = sprint ? [] : pool.orders.map((o) => ({ type: 'order', html: true, topic: o.topic, ids: [`o:${o.title}`], ask: o.title.replace(/<[^>]+>/g, '') || 'Put the steps in order', steps: o.rows, options: shuffle(o.rows), answer: o.rows.join(' → '), text: '', why: '', size: 'item' }));
    let all = [...items, ...orders, ...wordy];
    if (only) return shuffle(all.filter((q) => q.ids.some((i) => only.includes(i)))).slice(0, 100);
    const again = new Set([...new Set(all.map((q) => q.topic))].flatMap((t) => load(key(t)).again));
    const first = shuffle(all.filter((q) => q.ids.some((i) => again.has(i))));
    // About half questions and half words, then new questions of the same kinds if there are not enough.
    const rest = [shuffle([...items, ...orders]), shuffle(wordy)].map((l) => l.filter((q) => !first.includes(q)));
    const line = [];
    while (rest[0].length || rest[1].length) line.push(...[rest[0].shift(), rest[1].shift()].filter(Boolean));
    all = [...first, ...line].slice(0, count);
    const drills = pool.items.filter((i) => i.drill);
    for (let n = 0; all.length < count && drills.length; n++) {
        const i = drills[n % drills.length];
        all.push({ ...itemQuestion(i), fresh: true });
    }
    return shuffle(all);
}

/* ---------- The screens ---------- */

/** @param {HTMLElement} root @param {{pool: () => Promise<object>|object, canSave: boolean}} given */
export function playground(root, given) {
    let choice = { mode: 'mastery', count: 10 };
    try { choice = { ...choice, ...JSON.parse(localStorage.getItem('sc-practice-choice') || '{}') }; } catch { /* the first time */ }
    const show = (...nodes) => {
        root.replaceChildren(...nodes.filter(Boolean));
        const first = root.querySelector('[data-focus]');
        if (first) { first.tabIndex = -1; first.focus({ preventScroll: true }); }
        if (root.getBoundingClientRect().top < 0) root.scrollIntoView({ block: 'start' });
    };
    let pool = null;

    function setup(message = '') {
        const rows = pool.sets.flatMap((s) => s.rows).length;
        const can = { mastery: true, trio: trios(pool.sets, 1).length > 0, match: pool.sets.some((s) => s.rows.length >= 3), explore: rows > 0, sprint: pool.items.some((i) => auto(i.type)) || rows > 3 };
        const modes = Object.keys(MODES).filter((m) => can[m]);
        if (pool.items.length + rows + pool.orders.length === 0) {
            show(el('div.card', el('p', 'There is nothing to ask yet. Finish the lesson or notes of a part first, and its questions join in here.')));
            return;
        }
        if (!modes.includes(choice.mode)) choice.mode = 'mastery';
        const picked = el('div.play-modes');
        picked.setAttribute('role', 'radiogroup');
        picked.setAttribute('aria-label', 'Way to practise');
        const counts = el('fieldset.play-count', el('legend.field__label', 'How many questions?'));
        counts.hidden = choice.mode === 'explore';
        modes.forEach((m) => {
            const input = el('input');
            Object.assign(input, { type: 'radio', name: 'mode', value: m, checked: m === choice.mode });
            input.addEventListener('change', () => { choice.mode = m; counts.hidden = m === 'explore'; });
            picked.append(el('label.play-mode', input, el('span.play-mode__name', MODES[m][0]), el('span.play-mode__what', MODES[m][1])));
        });
        const own = el('input');
        Object.assign(own, { type: 'number', min: 1, max: 60, inputMode: 'numeric', value: [5, 10, 20].includes(choice.count) ? '' : choice.count, placeholder: 'Your number' });
        own.setAttribute('aria-label', 'Your own number of questions');
        [5, 10, 20].forEach((n) => {
            const input = el('input');
            Object.assign(input, { type: 'radio', name: 'count', value: n, checked: n === choice.count });
            input.addEventListener('change', () => { choice.count = n; own.value = ''; });
            counts.append(el('label.choice', input, String(n)));
        });
        own.addEventListener('input', () => {
            const n = Math.round(Number(own.value));
            if (n >= 1) { choice.count = Math.min(60, n); counts.querySelectorAll('[type=radio]').forEach((r) => { r.checked = false; }); }
        });
        counts.append(own);
        show(message ? el('div.alert.alert--info', message) : null, picked, counts, el('p', on(el('button.btn.play-go', 'Start'), () => start())), el('p.note', 'Your results stay on this device.'));
    }

    function start(only = null) {
        try { localStorage.setItem('sc-practice-choice', JSON.stringify(choice)); } catch { /* private mode */ }
        if (choice.mode === 'explore') { explore(); return; }
        const mode = only ? 'mastery' : choice.mode;
        const list = make(pool, mode, choice.count, only);
        if (list.length === 0) { setup('There are not enough words for this yet. Choose another way.'); return; }
        round(list, mode);
    }

    function round(questions, mode) {
        const results = [];
        const sprint = mode === 'sprint';
        const line = mode === 'mastery' ? mastery(questions) : null;
        const total = questions.length;
        const end = Date.now() + questions.reduce((s, q) => s + (q.size === 'item' ? SECONDS.item * Math.max(1, q.marks ?? 1) : SECONDS.word), 0) * 1000;
        let at = 0;
        let timer = 0;
        const bar = el('progress.play-bar');
        bar.max = total;
        bar.setAttribute('aria-label', 'How far you are');
        const where = el('span');
        const clock = el('span.play-clock');
        const stage = el('div.play-stage');
        const finish = () => { clearInterval(timer); report(results, sprint ? total - results.length : 0); };
        const head = el('div.play-head', where, sprint ? clock : null, on(el('button.btn.btn--small.btn--ghost', 'Finish now'), finish));
        const next = () => {
            const q = line ? line.next() : questions[at];
            if (!q) { finish(); return; }
            bar.value = line ? total - line.left() : at;
            where.textContent = line ? `${line.left()} to go` : `${at + 1} of ${total}`;
            const answered = (result, given) => {
                if (!results.some((r) => r.q === q)) results.push({ q, result, given }); // the first try is the one that is kept
                line?.answered(result);
                at++;
            };
            if (q.type === 'match') matchBoard(stage, q, (pairs) => { pairs.forEach((p) => results.push({ ...p, q: { ...p.q, topic: q.topic } })); at++; next(); });
            else if (q.type === 'order') orderBoard(stage, { ...q, options: shuffle(q.steps) }, (r) => { answered(r, ''); next(); });
            else if (q.type === 'item') item(stage, q, sprint, answered, next, () => (line ? line.left() === 0 : at >= total));
            else ask(stage, q, sprint, answered, next, () => (line ? line.left() === 0 : at >= total));
        };
        show(head, bar, stage);
        if (sprint) {
            const tick = () => {
                const left = Math.max(0, Math.round((end - Date.now()) / 1000));
                clock.textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
                clock.classList.toggle('is-short', left <= 30);
                if (left === 0) finish();
            };
            timer = setInterval(tick, 500);
            tick();
        }
        next();
    }

    /** A question card. One that comes back, or is added to make the round longer, has new numbers when it can. */
    function item(stage, q, sprint, answered, next, last) {
        const node = (q.fresh || q.met) && q.item.drill ? article(q.item.drill) : q.item.article.cloneNode(true);
        q.met = true;
        node.removeAttribute('id');
        q.text = node.querySelector('.pitem__ask').innerHTML;
        q.answer = node.querySelector('.pitem__key .note-prose').innerHTML;
        q.why = node.querySelector('.pitem__steps .note-prose')?.innerHTML ?? '';
        enhance(node, { sprint, done: (result, given) => {
            answered(result, given);
            if (sprint) { next(); return; }
            const go = on(el('button.btn', last() ? 'See how it went' : 'Next'), next);
            stage.append(el('p.play-next', go));
        } });
        stage.replaceChildren(node);
        const first = node.querySelector('.pitem__ask');
        first.tabIndex = -1;
        first.focus({ preventScroll: true });
        if (stage.getBoundingClientRect().top < 0) stage.scrollIntoView({ block: 'start' });
    }

    function report(results, missed) {
        const n = { got_it: 0, partly: 0, not_yet: 0 };
        results.forEach((r) => { n[r.result]++; });
        const topics = [...new Set(results.map((r) => r.q.topic))];
        topics.forEach((t) => change(key(t), (s) => {
            const mine = results.filter((r) => r.q.topic === t);
            const fine = new Set(mine.filter((r) => r.result === 'got_it').flatMap((r) => r.q.ids));
            s.answered += mine.length;
            s.got += mine.filter((r) => r.result === 'got_it').length;
            s.partly += mine.filter((r) => r.result === 'partly').length;
            s.again = [...new Set([...mine.filter((r) => r.result === 'not_yet').flatMap((r) => r.q.ids), ...s.again.filter((i) => !fine.has(i))])].slice(0, 200);
        }));
        if (results.length) change('practice', (s) => { s.since = 0; s.later = 0; });
        const again = [...new Set(results.filter((r) => r.result === 'not_yet').flatMap((r) => r.q.ids))];
        const title = el('h2.h3', results.length === 0 ? 'Stopped before the first answer' : n.not_yet + n.partly === 0 ? 'You have all of them!' : 'How it went');
        title.dataset.focus = '1';
        const list = el('ol.play-results', ...results.map((r) => el('li', el(`span.fb.fb--${r.result}`, MARKS[r.result]), ' ',
            el('div.note-prose', words(r.q.text || (r.q.lines ? r.q.lines.join(' / ') : escape(r.q.ask)), true)),
            el('div.note-prose.play-results__answer', words(r.q.answer, true)),
            r.given && r.result === 'not_yet' ? el('p.muted', `You answered: ${r.q.html && r.q.type !== 'item' ? words(r.given, true).textContent : r.given}`) : null,
            r.q.why ? el('details.pitem__more', el('summary', 'Why'), el('div.note-prose', words(r.q.why, true))) : null)));
        show(title, results.length ? el('div.play-tiles', ...Object.entries(MARKS).map(([k, label]) => el(`div.play-tile.fb--${k}`, el('strong', String(n[k])), label))) : null,
            missed > 0 && results.length ? el('p.note', `The time ended, or you stopped, before ${missed} question${missed === 1 ? '' : 's'}. That is fine: a sprint gets easier each time.`) : null,
            el('p.play-next', on(el('button.btn', 'Practise again'), () => setup()), again.length ? on(el('button.btn.btn--ghost', 'Practise what was “Not yet”'), () => start(again)) : null),
            given.canSave && results.length ? saving(topics) : null, results.length ? el('h3', 'Answers and reasons') : null, results.length ? list : null);
    }

    function saving(topics) {
        const say = el('span.muted');
        say.setAttribute('role', 'status');
        const b = on(el('button.btn.btn--small.btn--ghost', 'Save to my progress'), async () => {
            b.disabled = true;
            try {
                const { send } = await import('../outbox.js');
                const all = await Promise.all(topics.map((t) => { const s = load(key(t)); return send('/playground/progress', { topic: Number(t), answered: s.answered, got_it: s.got, partly: s.partly }); }));
                const no = all.find((r) => r.state === 'refused');
                say.textContent = no ? ` ${no.body?.error ?? 'Not saved.'}` : all.some((r) => r.state === 'waiting') ? ' Kept on this device. It is sent when you have internet.' : ' Saved.';
                b.disabled = !no;
            } catch {
                say.textContent = ' Not saved. Try again.';
                b.disabled = false;
            }
        });
        return el('p.note', b, say, el('br'), 'Saves only your totals, so that you see them on your other devices and your tutor can encourage you.');
    }

    function explore() {
        const select = el('select');
        const all = pool.sets.flatMap((s) => s.rows);
        select.append(new Option(`All words (${all.length})`, ''));
        pool.sets.forEach((s, i) => select.append(new Option(`${s.title} (${s.rows.length})`, i)));
        const card = el('div.play-card');
        card.setAttribute('aria-live', 'polite');
        const where = el('span.muted');
        let list = all;
        let at = 0;
        const draw = () => {
            where.textContent = `${at + 1} of ${list.length}`;
            const back = el('p.word__meaning', words(list[at].meaning, true));
            back.hidden = true;
            const turn = on(el('button.btn.btn--small', 'Show the meaning'), () => { back.hidden = false; turn.remove(); });
            card.replaceChildren(el('p.play-card__term', words(list[at].term, true)), turn, back);
        };
        const go = (d) => { at = (at + d + list.length) % list.length; draw(); };
        select.addEventListener('change', () => { list = select.value === '' ? all : pool.sets[Number(select.value)].rows; at = 0; draw(); });
        const title = el('h2.h3', 'Explore');
        title.dataset.focus = '1';
        show(title, el('label.field', el('span.field__label', 'Show'), select), card, el('p.play-next', on(el('button.btn.btn--ghost', 'Previous'), () => go(-1)), where, on(el('button.btn', 'Next card'), () => go(1))),
            el('p', on(el('button.btn.btn--small.btn--ghost', 'Choose another way'), () => setup())));
        draw();
    }

    return { async open() {
        try { pool = await given.pool(); } catch { show(el('div.alert.alert--info', 'These questions are not on this device and there is no internet now. Open a topic that you saved for offline, or try again later.')); return; }
        setup();
    } };
}
