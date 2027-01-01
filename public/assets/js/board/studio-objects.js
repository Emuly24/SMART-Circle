/**
 * Maths and science objects in the studio: choose one, fill in its values and see it change, put it on the board.
 * Later "Change" opens the same form for the chosen object, and "Next step" shows one more line of the working.
 * Also the Practical panel: a checklist with the diagram that belongs to it.
 */
import { COLORS } from './board-core.js';
import { newId } from './board-input.js';
import { boardSvg } from './board-svg.js';
import { balance, STATES, write } from './chemistry.js';
import { clean, defaults, makeObject, OBJECT_GROUPS, OBJECTS, stepsOf } from './objects.js';
import { readEquation } from './objects-chemistry.js';
import { PRACTICALS } from './practicals.js';
import { $, el, say } from './studio-ui.js';

const button = (text, act, look = 'btn btn--small') => {
    const b = el('button', look, text);
    b.type = 'button';
    b.addEventListener('click', act);
    return b;
};
const picture = (item) => {
    const box = el('div', 'object-pic');
    box.innerHTML = boardSvg([item], { crop: true, label: '' });       // our own drawing; its words are escaped
    const svg = box.firstElementChild;
    svg.removeAttribute('width');
    svg.removeAttribute('height');
    svg.setAttribute('aria-hidden', 'true');
    return box;
};
const drawing = (key, values, width = 4) => makeObject(key, values, { color: COLORS.ink, width, id: 'preview', t: 0 });

export function setUpObjects({ input, open, close, put, choose }) {
    const panel = $('#objects-panel');
    const list = $('#objects-list');
    const form = $('#objects-form');
    let editing = null;        // the item on the board that is being changed
    let key = null;
    let values = {};

    /* ---------- The list ---------- */

    const subject = $('#objects-subject');
    [...new Set(OBJECT_GROUPS.map((g) => g.split(' · ')[0]))].forEach((s) => subject.append(new Option(s, s)));
    const search = $('#objects-search');

    function fill() {
        if (list.childElementCount) return;
        OBJECT_GROUPS.forEach((g) => {
            const box = el('section', 'shapes-group');
            const grid = el('div', 'shapes-grid shapes-grid--wide');
            Object.entries(OBJECTS).filter(([, o]) => o.group === g).forEach(([k, o]) => {
                const b = button('', () => start(k), 'shape-btn');
                b.append(picture(drawing(k, defaults(k), 5)), el('span', '', o.name));
                b.dataset.words = `${o.name} ${g}`.toLowerCase();
                grid.append(b);
            });
            box.dataset.group = g;
            box.append(el('h3', '', g), grid);
            list.append(box);
        });
    }
    const sift = () => {
        const words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        let any = false;
        list.querySelectorAll('.shapes-group').forEach((g) => {
            const here = !subject.value || g.dataset.group.startsWith(subject.value);
            let some = false;
            g.querySelectorAll('.shape-btn').forEach((b) => {
                b.hidden = !here || !words.every((w) => b.dataset.words.includes(w));
                some ||= !b.hidden;
            });
            g.hidden = !some;
            any ||= some;
        });
        $('#objects-none').hidden = any;
    };
    search.addEventListener('input', sift);
    subject.addEventListener('change', sift);

    const showList = () => {
        editing = null;
        fill();
        sift();
        form.hidden = true;
        $('#objects-choose').hidden = false;
    };

    /* ---------- The form ---------- */

    function start(k, given = null, item = null) {
        key = k;
        editing = item;
        values = { ...defaults(k), ...(given || {}) };
        const o = OBJECTS[k];
        $('#objects-choose').hidden = true;
        form.hidden = false;
        $('#objects-name').textContent = o.name;
        $('#objects-put').textContent = item ? 'Save the change' : 'Put on the board';
        $('#objects-back').hidden = item !== null;
        $('#objects-fields').replaceChildren(...o.fields.map(field));
        // Beside the substances, where the numbers are needed.
        if (o.editor === 'equation') $('#objects-fields').children[1].after(equationTools());
        const working = $('#objects-steps');
        working.hidden = !o.steps;
        working.querySelector('input').checked = o.steps ? values.step !== undefined && values.step < stepsOf(k, values).all : false;
        refresh();
        form.querySelector('input, textarea, select')?.focus({ preventScroll: true });
    }

    function field(f) {
        const label = el('label', f.type === 'check' ? 'object-check' : 'board-panel__label');
        const control = f.type === 'lines' ? el('textarea', 'board-field') : f.type === 'choice' ? el('select', 'board-field') : el('input', f.type === 'check' ? '' : 'board-field');
        control.dataset.id = f.id;
        if (f.type === 'choice') f.options.forEach(([v, name]) => control.append(new Option(name, v)));
        if (f.type === 'check') {
            control.type = 'checkbox';
            control.checked = Boolean(values[f.id]);
            label.append(control, ` ${f.label}`);
        } else {
            if (f.type === 'lines') control.rows = 4;
            if (f.type === 'number') {
                control.type = 'number';
                Object.assign(control, { min: f.min, max: f.max, step: f.step });
                control.inputMode = 'decimal';
            } else if (f.type === 'text') {
                control.maxLength = 200;
                control.autocomplete = 'off';
                control.autocapitalize = 'off';
                control.spellcheck = false;
            }
            control.value = values[f.id];
            label.append(f.label, control);
            if (f.hint) label.append(el('small', '', f.hint));
        }
        control.addEventListener(f.type === 'check' || f.type === 'choice' ? 'change' : 'input', () => {
            values[f.id] = f.type === 'check' ? control.checked : control.value;
            refresh();
        });
        return label;
    }
    const set = (id, value) => {
        values[id] = value;
        const control = form.querySelector(`[data-id="${id}"]`);
        if (control) control.value = value;
    };

    /** Draws the preview and the note. False when the values make no sense yet. */
    function refresh(tools = true) {
        const message = $('#objects-note');
        try {
            const item = drawing(key, values);
            $('#objects-preview').replaceChildren(picture(item));
            message.textContent = OBJECTS[key].note?.(clean(key, values)) || '';
            message.classList.remove('is-wrong');
            $('#objects-put').disabled = false;
        } catch (err) {
            message.textContent = err.message;
            message.classList.add('is-wrong');
            $('#objects-put').disabled = true;
        }
        if (tools && OBJECTS[key].editor === 'equation') equationRows();
        return !$('#objects-put').disabled;
    }

    /* ---------- The equation editor ---------- */

    function equationTools() {
        const box = el('div', 'equation');
        box.append(el('div', 'equation__rows'), button('Balance it for me', () => {
            try {
                const { left, right } = readEquation(values);
                const numbers = balance(left, right);
                if (!numbers) return;
                [...left, ...right].forEach((s, i) => { s.n = numbers[i]; });
                store(left, right);
            } catch {
                // The note above already says what can not be read.
            }
        }));
        return box;
    }
    const store = (left, right) => {
        set('left', write(left));
        set('right', write(right));
        refresh();
    };

    /** One row for each substance: its number, its state, and whether it escapes or settles. */
    function equationRows() {
        const rows = form.querySelector('.equation__rows');
        let sides_;
        try {
            sides_ = readEquation(values);
        } catch {
            rows.replaceChildren();
            return;
        }
        const { left, right } = sides_;
        // The box in which a number or state was just changed keeps the focus.
        const had = rows.contains(document.activeElement) ? document.activeElement.dataset.at : null;
        rows.replaceChildren(...[...left, ...right].map((s, i) => {
            const row = el('div', 'equation__row');
            const change = (act) => () => {
                act();
                store(left, right);
            };
            const name = write([{ ...s, n: 1, state: '', gas: '' }]);
            const less = button('−', change(() => { s.n = Math.max(1, s.n - 1); }), 'equation__step');
            const more = button('+', change(() => { s.n = Math.min(99, s.n + 1); }), 'equation__step');
            less.setAttribute('aria-label', `Fewer ${name}`);
            more.setAttribute('aria-label', `More ${name}`);
            less.dataset.at = `${i}-`;
            more.dataset.at = `${i}+`;
            const state = el('select');
            state.setAttribute('aria-label', `State of ${name}`);
            state.dataset.at = `${i}s`;
            STATES.forEach((v) => state.append(new Option(v ? `(${v})` : 'state', v)));
            state.value = s.state;
            state.addEventListener('change', change(() => { s.state = state.value; }));
            const gas = el('select');
            gas.setAttribute('aria-label', `Arrow for ${name}`);
            gas.dataset.at = `${i}g`;
            [['', 'arrow'], ['↑', '↑'], ['↓', '↓']].forEach(([v, t]) => gas.append(new Option(t, v)));
            gas.value = s.gas;
            gas.addEventListener('change', change(() => { s.gas = gas.value; }));
            row.append(less, el('b', '', String(s.n)), more, el('span', '', name), state, gas);
            if (i === left.length) row.classList.add('is-made');
            return row;
        }));
        if (had) rows.querySelector(`[data-at="${had}"]`)?.focus();
    }

    /* ---------- On the board ---------- */

    const look = (item) => ({ color: item?.color || input.color, width: item?.width || Math.max(3, Math.round(input.penWidth * 0.6)), id: newId(), t: input.now });

    function replace(item, next) {
        const fresh = makeObject(item.object.key, next, { ...look(item), m: item.object.m });
        input.swap([item.id], [fresh]);
        input.select([fresh]);
    }

    $('#objects-put').addEventListener('click', () => {
        if (!refresh(false)) return;
        const next = clean(key, values);
        delete next.step;
        if (!$('#objects-steps').hidden && $('#objects-steps input').checked) next.step = Math.min(values.step ?? 0, stepsOf(key, next).all);
        if (editing) {
            const item = editing;
            close();
            replace(item, next);
            say('The object has changed. Undo brings the old one back.');
            return;
        }
        const seen = input.visible();
        const item = makeObject(key, next, { ...look(), at: [(seen[0] + seen[2]) / 2, (seen[1] + seen[3]) / 2] });
        close();
        choose();
        input.add(item);
        input.select([item]);
        say(next.step === 0 ? 'Placed. “Next step” shows the working line by line.' : 'Placed. Drag it where you want it; “Change” opens its values.');
    });
    $('#objects-back').addEventListener('click', showList);
    $('#objects-open').addEventListener('click', () => {
        showList();
        open('#objects-panel', $('#draw-menu'));
    });

    const chosen = () => {
        const [item] = input.selection?.items || [];
        return input.selection?.items.length === 1 && item.object && OBJECTS[item.object.key] ? item : null;
    };
    $('#select-edit').addEventListener('click', () => {
        const item = chosen();
        if (!item) return;
        start(item.object.key, item.object.v, item);
        open('#objects-panel', $('#select-edit'));
    });
    $('#select-step').addEventListener('click', () => {
        const item = chosen();
        if (!item) return;
        const { v } = item.object;
        const { all, shown } = stepsOf(item.object.key, v);
        if (shown < all) replace(item, { ...v, step: shown + 1 });
    });

    if ($('#practical-panel')) setUpPracticals({ open, put, start: (k, v) => { start(k, v); open('#objects-panel', $('#draw-menu')); } });

    return {
        onSelect() {
            const item = chosen();
            $('#select-edit').hidden = !item || OBJECTS[item.object.key].fields.length === 0;
            const s = item ? stepsOf(item.object.key, item.object.v) : null;
            $('#select-step').hidden = !s || s.shown >= s.all;
        },
        panel,
    };
}

/* ---------- Practicals ---------- */

function setUpPracticals({ open, put, start }) {
    const subject = $('#practical-subject');
    const search = $('#practical-search');
    const box = $('#practical-list');
    const done = new Set();         // "practical·step" ticked in this visit
    [...new Set(PRACTICALS.map((p) => p.subject))].forEach((s) => subject.append(new Option(s, s)));

    const show = () => {
        const words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        const found = PRACTICALS.filter((p) => (!subject.value || p.subject === subject.value) && words.every((w) => `${p.name} ${p.subject} ${p.words}`.toLowerCase().includes(w)));
        if (found.length === 0) {
            box.replaceChildren(el('p', 'muted-light', 'No practical matches. Try the name of the topic.'));
            return;
        }
        box.replaceChildren(...found.map((p) => {
            const item = el('details', 'notes-list__note');
            const head = el('summary', '', p.name);
            head.append(el('small', '', p.subject));
            item.append(head);
            // Filled when it is opened: twenty diagrams at once would be slow on a phone.
            item.addEventListener('toggle', () => { if (item.open && item.childElementCount === 1) item.append(...detail(p)); });
            if (found.length === 1) item.open = true;
            return item;
        }));
    };

    const detail = (p) => {
        const steps = el('ol', 'practical__steps');
        p.steps.forEach((text, i) => {
            const label = el('label');
            const tick = el('input');
            tick.type = 'checkbox';
            const id = `${p.name}·${i}`;
            tick.checked = done.has(id);
            tick.addEventListener('change', () => (tick.checked ? done.add(id) : done.delete(id)));
            label.append(tick, ` ${text}`);
            const li = el('li');
            li.append(label);
            steps.append(li);
        });
        const needs = el('ul');
        p.needs.forEach((n) => needs.append(el('li', '', n)));
        const row = el('div', 'board-panel__row');
        if (p.object) row.append(button('Put the diagram on the board', () => start(p.object[0], p.object[1])));
        row.append(button('Put the steps on the board', () => {
            const page = el('div');
            const list = el('ol');
            p.steps.forEach((s) => list.append(el('li', '', s)));
            const kit = el('ul');
            p.needs.forEach((n) => kit.append(el('li', '', n)));
            page.append(el('h2', '', p.name), el('h3', '', 'You need'), kit, el('h3', '', 'Steps'), list, el('h3', '', 'Safety'), el('p', '', p.safe));
            put(p.name, page.innerHTML);
        }, 'btn btn--small btn--ghost'));

        return [...(p.object ? [picture(drawing(p.object[0], { ...defaults(p.object[0]), ...p.object[1] }))] : []), row, el('h4', '', 'You need'), needs, el('h4', '', 'Steps'), steps, el('h4', '', 'Safety'), el('p', '', p.safe), el('h4', '', 'What to look for'), el('p', '', p.see)];
    };
    search.addEventListener('input', show);
    subject.addEventListener('change', show);
    $('#practical-open').addEventListener('click', () => {
        show();
        open('#practical-panel', $('#draw-menu'));
    });
}
