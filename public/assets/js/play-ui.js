/**
 * The screens that the English playground and the playground of the school subjects share: one question at a time, joining
 * pairs, and putting steps in order. A question is { type, ask, text, lines, options, answer, why, html }; with `html` its
 * words were made safe by the server (NoteMarkup) or by markup.js, and may hold small letters, fractions and signs.
 */
import { GAP, grade, plain } from './english/questions.js';

export const MARKS = { got_it: 'Got it', partly: 'Partly there', not_yet: 'Not yet' };

/** el('p.note', 'words', child ...) */
export function el(what, ...inside) {
    const [tag, ...classes] = what.split('.');
    const n = document.createElement(tag);
    if (classes.length) n.className = classes.join(' ');
    if (tag === 'button') n.type = 'button';
    n.append(...inside.filter((x) => x !== null && x !== undefined && x !== ''));
    return n;
}
export const on = (n, work) => { n.addEventListener('click', work); return n; };
/** Text with ** ** in bold and the gap as a line. */
export function rich(text) {
    const n = document.createElement('span');
    String(text).split(/(\*\*[^*]+\*\*|\u0001)/).forEach((part) => {
        if (part === GAP) { const g = el('span.gap', '\u00a0'); g.setAttribute('role', 'img'); g.setAttribute('aria-label', 'missing words'); n.append(g); }
        else if (part.startsWith('**')) n.append(el('strong', plain(part)));
        else n.append(part);
    });
    return n;
}
export function words(text, html = false) {
    if (!html) return rich(text);
    const n = document.createElement('span');
    n.innerHTML = text;
    return n;
}

export function ask(stage, q, sprint, answered, next, last) {
    const title = el('h2.play-ask', q.ask);
    title.dataset.focus = '1';
    const say = el('div.play-say');
    say.setAttribute('aria-live', 'polite');
    const box = el('div.play-options');
    const parts = [title];
    if (q.lines) parts.push(el('ol.play-lines', ...q.lines.map((l) => el('li', words(l, q.html)))));
    if (q.text) parts.push(el('p.play-text', words(q.text, q.html)));
    if (q.help) parts.push(el('p.note', `Meaning: ${q.help}`));
    let tries = 0;
    const close = (result, given) => {
        box.querySelectorAll('button, input').forEach((b) => { b.disabled = true; });
        answered(result, given);
        if (sprint) { next(); return; }
        const go = on(el('button.btn', last() ? 'See how it went' : 'Next'), next);
        say.replaceChildren(el(`div.fb-note.fb-note--${{ got_it: 'did_well', partly: 'off_track', not_yet: 'next_step' }[result]}`,
            el('p.fb-note__title', MARKS[result]),
            result === 'got_it' ? null : el('p', 'The answer: ', el('strong', words(q.answer, q.html))),
            q.full ? el('p', words(q.full, q.html)) : null,
            q.why ? el('p', words(q.why, q.html)) : null), el('p', go));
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
            const b = on(el('button.play-option', words(o, q.html)), () => {
                tries++;
                const r = grade(q, o, tries);
                b.classList.add(r === 'not_yet' ? 'is-other' : 'is-right');
                if (r === 'got_it') b.dispatchEvent(new CustomEvent('sc:right', { bubbles: true })); // sparks: alive.js
                if (sprint || r !== 'not_yet' || tries > 1 || q.options.length < 3) {
                    if (!sprint && r === 'not_yet') box.querySelectorAll('button').forEach((x) => x.classList.toggle('is-right', x.value_ === q.answer));
                    close(r, o);
                    return;
                }
                b.disabled = true;
                say.replaceChildren(el('div.fb-note.fb-note--off_track', el('p', 'Not that one. Look again and try once more.')));
            });
            b.value_ = o;
            box.append(b);
        });
    }
    stage.replaceChildren(...parts, box, say);
    (q.type === 'type' ? box.querySelector('input') : title).focus({ preventScroll: true });
}

/** Two columns: touch one on the left, then its partner. */
export function matchBoard(stage, q, done) {
    const tries = new Map();
    let left = null;
    const say = el('p.note');
    say.setAttribute('aria-live', 'polite');
    say.textContent = 'Choose one on the left, then its partner on the right.';
    const choose = (b) => {
        left = b;
        lefts.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    };
    const lefts = q.pairs.map((p) => { const b = on(el('button.play-option', words(p.left, q.html)), () => choose(b)); b.setAttribute('aria-pressed', 'false'); b.pair = p; return b; });
    const joined = [];
    const rights = q.rights.map((r) => {
        const b = on(el('button.play-option', words(r, q.html)), () => {
            if (!left) { say.textContent = 'First choose one on the left.'; return; }
            const p = left.pair;
            tries.set(p, (tries.get(p) ?? 0) + 1);
            if (p.right !== r) { say.replaceChildren('Not that one for “', words(p.left, q.html), '”. Look again.'); return; }
            joined.push(p);
            [left, b].forEach((x) => { x.disabled = true; x.classList.add('is-right'); x.prepend(el('span.play-pair', String(joined.length))); });
            left.setAttribute('aria-pressed', 'false');
            left = null;
            say.replaceChildren(words(p.why, q.html));
            if (joined.length === q.pairs.length) {
                const go = on(el('button.btn', 'Next'), () => done(q.pairs.map((x) => {
                    const n = tries.get(x) ?? 1;
                    return { q: { ask: q.ask, html: q.html, text: x.left, answer: x.right, why: x.why, ids: [x.id] }, result: n === 1 ? 'got_it' : n === 2 ? 'partly' : 'not_yet', given: '' };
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

/** Steps to put in order: touch the one that comes next. done(result) */
export function orderBoard(stage, q, done) {
    let misses = 0;
    let at = 0;
    const title = el('h2.play-ask', q.ask);
    title.tabIndex = -1;
    const say = el('p.note', 'Touch the step that comes first, then the next one.');
    say.setAttribute('aria-live', 'polite');
    const list = el('ol.play-order');
    const box = el('div.play-options', ...q.options.map((o) => {
        const b = on(el('button.play-option', words(o, q.html)), () => {
            if (o !== q.steps[at]) {
                misses++;
                say.textContent = at === 0 ? 'Another step comes before that one.' : 'Not yet: something comes before that one.';
                return;
            }
            at++;
            b.remove();
            list.append(el('li', words(o, q.html)));
            say.textContent = at < q.steps.length ? 'Yes. And then?' : 'That is the whole order.';
            if (at < q.steps.length) { box.querySelector('button')?.focus({ preventScroll: true }); return; }
            const go = on(el('button.btn', 'Next'), () => done(misses === 0 ? 'got_it' : misses < 3 ? 'partly' : 'not_yet'));
            stage.append(el('p', go));
            go.focus({ preventScroll: true });
        });
        return b;
    }));
    stage.replaceChildren(title, list, say, box);
    title.focus({ preventScroll: true });
}
