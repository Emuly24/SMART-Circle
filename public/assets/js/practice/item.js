/**
 * One practice question, in the practice library and in the playground. It starts from the <article> the server wrote
 * (partials/practice_item.php), or from one built here for a made-up question, and adds the answer box and the marking.
 */
import { MARKS, el, on } from '../play-ui.js';
import { make } from './drills.js';
import { check } from './mark.js';
import { inline } from './markup.js';

const html = (node, text) => { node.innerHTML = text; return node; };
const SIDE = { got_it: 'did_well', partly: 'off_track', not_yet: 'next_step' };
const WARM = {
    got_it: 'That is right.',
    partly: 'The number is right. Write its unit too: a number without a unit says only half.',
    not_yet: 'Not there yet. Open a hint, or look at the steps, and try again.',
};

/** An article for a made-up question, in the same form as the server's. */
export function article(key, r = Math.random) {
    const q = make(key, r);
    if (!q) return null;
    const type = q.fields ? 'fields' : q.options ? 'mcq' : 'numeric';
    const data = type === 'mcq' ? { correct: q.options.indexOf(q.answer) } : { answer: q.answer, unit: q.unit ?? '', unit_required: Boolean(q.need), tolerance_pct: q.tol ?? 1, fields: q.fields };
    const answer = type === 'fields' ? q.fields.map((f, i) => `${f.replace(/ =$/, '')} = ${String(q.answer[i]).replace('-', '−')}`).join(', ') : type === 'mcq' ? q.answer : q.steps.at(-1);
    const fold = (kind, title, ...inside) => el(`details.pitem__more.pitem__${kind}`, el('summary', title), el('div.note-prose', ...inside));
    const node = el('article.pitem.card',
        el('p.pitem__meta', el('span.chip.chip--planned', 'New question')),
        html(el('div.note-prose.pitem__ask'), `<p>${inline(q.ask)}</p>`),
        q.options ? el('ol.note-ol-a.pitem__options', ...q.options.map((o) => html(el('li'), inline(o)))) : null,
        el('div.pitem__work'),
        el('div.pitem__folds', ...q.hints.map((h, i) => fold('hint', `Hint ${i + 1}`, html(el('p'), inline(h)))),
            fold('steps', 'Step by step', el('ol', ...q.steps.map((s) => html(el('li'), inline(s))))), fold('key', 'The answer', html(el('p'), inline(answer)))));
    node.dataset.item = JSON.stringify({ type, data, marks: 1, level: 1, drill: key, canvas: false });

    return node;
}

/** Which kinds are marked by the device itself. */
export const marked = (type) => !['short_text', 'drawing'].includes(type);

/**
 * @param {HTMLElement} node the article
 * @param {{sprint?: boolean, again?: boolean, done?: (result: string, given: string) => void}} how
 *   done is called once, with the first result that counts; sprint: no marks are shown; again: offer "Try one like it"
 */
export function enhance(node, how = {}) {
    const q = JSON.parse(node.dataset.item);
    const work = node.querySelector('.pitem__work');
    const say = el('div.play-say');
    say.setAttribute('aria-live', 'polite');
    const look = (sel) => node.querySelector(`:scope > .pitem__folds > .pitem__${sel}`);
    const folds = node.querySelector('.pitem__folds');
    const hints = [...node.querySelectorAll('.pitem__hint')];
    let tries = 0;
    let told = false;
    const finish = (result, given) => { if (!told) { told = true; how.done?.(result, given); } };
    work.hidden = false;
    work.replaceChildren();
    if (how.sprint) folds.hidden = true;

    // The hint ladder: the next hint shows when the one before was opened. The steps and the answer come after a try.
    const after = ['steps', 'sample', 'key'].map(look).filter(Boolean);
    hints.forEach((h, i) => { h.hidden = i > 0; h.addEventListener('toggle', () => { if (h.open && hints[i + 1]) hints[i + 1].hidden = false; }); });
    after.forEach((d) => { d.hidden = true; });
    const open = () => after.forEach((d) => { d.hidden = false; });
    const give = on(el('button.btn.btn--small.btn--ghost', 'Show me how'), () => { open(); give.remove(); (look('sample') ?? look('steps') ?? look('key')).open = true; finish('not_yet', ''); });

    const note = (result, text) => say.replaceChildren(el(`div.fb-note.fb-note--${SIDE[result]}`, el('p.fb-note__title', MARKS[result]), el('p', text)));
    const judge = (given, shown = given) => {
        tries++;
        const first = check(q.type, q.data, given);
        // Right at a later try is still worth something, but the playground counts it as partly there.
        const result = first === 'got_it' && tries > 1 ? 'partly' : first;
        if (how.sprint) { finish(result, shown); return; }
        note(first, WARM[first]);
        if (first === 'got_it' || tries > 1) { open(); give.remove(); finish(result, shown); }
        if (first !== 'got_it' && tries > 1 && look('steps')) look('steps').open = true;
        say.scrollIntoView({ block: 'nearest' });
    };

    if (q.type === 'mcq') {
        const box = node.querySelector('.pitem__options');
        const buttons = [...box.children].map((li, i) => {
            const b = el('button.play-option');
            b.innerHTML = li.innerHTML;
            on(b, () => {
                if (!how.sprint) { b.classList.add(i === Number(q.data.correct) ? 'is-right' : 'is-other'); b.disabled = true; }
                if (i === Number(q.data.correct)) b.dispatchEvent(new CustomEvent('sc:right', { bubbles: true })); // sparks: alive.js
                judge(String(i), b.textContent);
                if (i === Number(q.data.correct) || how.sprint) buttons.forEach((x) => { x.disabled = true; });
            });
            return b;
        });
        box.replaceWith(el('div.play-options', ...buttons));
        if (!how.sprint) work.append(give);
    } else if (marked(q.type)) {
        const names = q.type === 'fields' ? q.data.fields : [q.type === 'numeric' ? 'Your answer' + (q.data.unit_required ? ', with its unit' : '') : 'Your answer'];
        const inputs = names.map((name) => {
            const input = el('input.play-input');
            Object.assign(input, { type: 'text', autocomplete: 'off', autocapitalize: 'none', spellcheck: false, maxLength: 80 });
            return [input, name];
        });
        const form = el(`form.play-type${q.type === 'fields' ? '.play-type--fields' : ''}`,
            ...inputs.map(([input, name]) => { const s = html(el('span'), inline(name)); return el('label.pitem__field', s, input); }), el('button.btn', 'Check'));
        form.lastChild.type = 'submit';
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const given = inputs.map(([i]) => i.value.trim().replace('−', '-'));
            const gap = given.indexOf('');
            if (gap >= 0) { inputs[gap][0].focus(); return; }
            judge(given.join(','), given.join(', '));
        });
        work.append(form);
        if (!how.sprint) work.append(give);
    } else {
        // Written and drawn answers: the student compares with the sample and decides.
        const compare = () => {
            open();
            give.remove();
            (look('sample') ?? look('key')).open = true;
            say.replaceChildren(el('p', el('strong', 'How does yours compare?')), el('div.play-next', ...Object.entries(MARKS).map(([k, label]) => on(el('button.btn.btn--small.btn--ghost', label), () => {
                note(k, { got_it: 'Well done for checking it yourself.', partly: 'Good. Add what was missing to your answer, in another colour.', not_yet: 'That is useful to know. Read the sample once more, close it, and try again.' }[k]);
                finish(k, '');
            }))));
        };
        if (q.type === 'short_text') {
            const text = el('textarea');
            Object.assign(text, { rows: Math.min(8, 2 + q.marks), maxLength: 4000 });
            work.append(el('label.field', el('span.field__label', 'Your answer'), text));
        } else {
            const img = el('img.pitem__drawing');
            img.alt = 'Your drawing';
            img.hidden = true;
            let strokes = null;
            if (q.canvas) work.append(el('p', on(el('button.btn.btn--ghost', '✏️ Draw'), async (e) => {
                const b = e.currentTarget;
                const { openSketch } = await import('../sketchpad.js');
                const r = await openSketch({ title: 'Your drawing', paper: q.data.paper ?? 'blank', strokes: strokes ?? [] });
                if (!r || r.empty) return;
                strokes = r.strokes;
                img.src = r.picture;
                img.hidden = false;
                b.textContent = 'Change the drawing';
            })), img);
            else work.append(el('p.note', 'Draw it on paper, then compare.'));
        }
        work.append(on(el('button.btn', 'Compare with the sample'), compare));
    }
    work.append(say);

    if (q.drill && how.again) {
        folds.append(on(el('button.btn.btn--small.btn--ghost.pitem__again', 'Try one like it'), () => {
            const next = article(q.drill);
            const old = node.nextElementSibling?.classList.contains('pitem--made') ? node.nextElementSibling : null;
            if (!next) return;
            next.classList.add('pitem--made');
            old ? old.replaceWith(next) : node.after(next);
            enhance(next, { ...how, again: false });
            const more = on(el('button.btn.btn--small.btn--ghost', 'Another one'), () => { folds.querySelector('.pitem__again').click(); });
            next.querySelector('.pitem__folds').append(more);
            next.scrollIntoView({ block: 'nearest' });
            next.querySelector('input, .play-option')?.focus({ preventScroll: true });
        }));
    }

    return node;
}
