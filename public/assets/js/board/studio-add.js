/**
 * Adding to the board: sections of notes and slides, standard and empty tables, pictures and ready-made shapes.
 *
 * While recording, opening one of these pauses silently: the part is not split, and closing goes on with the same
 * part. What was added carries the time of the pause, so in the replay it slides in without a gap in the voice.
 */
import { COLORS, drawShape } from './board-core.js';
import { newId } from './board-input.js';
import { emptyTable } from './board-notes.js';
import { carryPictures, shrinkPicture } from './board-paper.js';
import { buildShape, GROUPS, STAMPS, SUBJECTS } from './board-stamps.js';
import { cached } from './lesson-file.js';
import { setUpObjects } from './studio-objects.js';
import { pointsHtml } from '/assets/js/slide-points.js';
import { $, $$, el, getJson, say } from './studio-ui.js';

/** One panel open at a time. @param {{hold: () => void, goOn: () => void, isHeld: () => boolean}} studio */
export function setUpPanels(studio) {
    let panel = null;
    let opener = null;

    const open = (id, by, pauses = true) => {
        close();
        panel = $(id);
        opener = by;
        panel.hidden = false;
        if (pauses) studio.hold();
        panel.querySelectorAll('[data-paused]').forEach((p) => { p.hidden = !studio.isHeld(); });
        panel.querySelector('input:not([type=file]), select')?.focus({ preventScroll: true });
    };
    const close = () => {
        if (!panel) return;
        panel.hidden = true;
        panel = null;
        opener?.focus({ preventScroll: true });
        studio.goOn();
    };
    $$('[data-close]').forEach((b) => b.addEventListener('click', close));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && panel) close(); });

    return { open, close, get isOpen() { return panel !== null; } };
}

/** Everything the studio can add. @param {object} studio as for setUpPanels, with input, paper and choose */
export function setUpAdding(studio) {
    const { input, paper } = studio;
    const panels = setUpPanels(studio);
    const { open, close } = panels;

    /** Puts HTML on the paper: on a new page (or this one while it is empty), or under what is on this page. */
    async function put(title, html, where = 'new', src = null) {
        const ready = await carryPictures(html);
        const h = await paper.measure(ready);
        if (where === 'new' && !input.state.isBlank) input.goToPage(input.state.pages.length);
        input.addNotes({ html: ready, h, title, src });
        const recorded = studio.isHeld() ? ' The recording goes on when you close this.' : '';
        say(`“${title}” is on page ${input.state.pageIndex + 1}.${recorded}`);
    }

    const flip = setUpPoints(input, paper, put, close);
    setUpNotes(open, put, flip.start);
    setUpTables(open, put, close, input);
    setUpPictures(open, put);
    setUpShapes(open, close, input);

    const objects = setUpObjects({ input, open, close, put, choose: studio.choose });

    return { close, onSelect: objects.onSelect, nextPoint: flip.next, get isOpen() { return panels.isOpen; } };
}

/* ---------- Slides, one point at a time ---------- */

/** Like a flip chart: "Next point" writes the next point under the last, and after the last one turns to a new page. */
function setUpPoints(input, paper, put, close) {
    const bar = $('#points-bar');
    let slides = [];        // [{title, points, src, page}]; the first is on the board
    let busy = false;

    const show = () => {
        const [now] = slides;
        bar.hidden = !now;
        if (!now) return;
        $('#points-next').textContent = now.points.length ? 'Next point' : 'Next slide';
        const later = slides.length - 1;
        $('#points-left').textContent = [now.points.length ? `${now.points.length} to come here` : '', later ? `${later} slide${later === 1 ? '' : 's'} after this` : ''].filter(Boolean).join(' · ');
    };
    const tidy = () => {
        if (slides.length === 1 && slides[0].points.length === 0) slides = [];
        show();
    };
    async function open(where) {
        const [now] = slides;
        await put(now.title, now.points.shift(), where, now.src);
        now.page = input.state.pageIndex;
        tidy();
    }
    async function next() {
        const [now] = slides;
        if (!now || busy) return;
        busy = true;
        try {
            if (now.points.length === 0) {
                slides.shift();
                await open('new');
                return;
            }
            // The points belong to their own slide, also when another page was opened in between.
            if (input.state.pageIndex !== now.page) input.goToPage(now.page);
            const html = now.points.shift();
            input.addNotes({ html, h: await paper.measure(html), title: now.title, src: now.src });
            tidy();
        } finally {
            busy = false;
        }
    }
    $('#points-next').addEventListener('click', next);
    $('#points-end').addEventListener('click', () => {
        slides = [];
        show();
    });

    return {
        next,
        /** @param {Array<{title: string, html: string, block: number}>} list */
        async start(list, note, where) {
            slides = list.map((s) => ({ title: s.title, points: pointsHtml(s.html), src: { note, block: s.block } }));
            await open(where);
            // Straight on with the lesson: no more to choose here.
            close();
            if (!bar.hidden) $('#points-next').focus({ preventScroll: true });
        },
    };
}

/* ---------- Notes and slides ---------- */

function setUpNotes(open, put, startSlides) {
    let notes = null;
    let deeper = new Map();     // note id => parts that the site found further on in their text
    const list = $('#notes-list');
    const search = $('#notes-search');
    const subject = $('#notes-subject');
    const form = $('#notes-form');
    const message = (text) => list.replaceChildren(el('p', 'muted-light', text));

    const show = () => {
        const words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        const found = [];
        for (const n of notes) {
            if ((subject.value && n.subject !== subject.value) || (form.value && String(n.form) !== form.value)) continue;
            const about = `${n.title} ${n.topic} ${n.subject} form ${n.form} ${n.kind}`.toLowerCase();
            const parts = n.parts.map((p, i) => ({ ...p, i }))
                .filter((p) => deeper.get(n.id)?.includes(p.i) || words.every((w) => about.includes(w) || p.title.toLowerCase().includes(w) || p.text.toLowerCase().includes(w)));
            if (parts.length) found.push([n, parts]);
        }
        if (found.length === 0) {
            message(notes.length ? 'Nothing matches. Try fewer words, or another subject or form.' : 'No notes yet: write some in Notes & slides.');
            return;
        }
        list.replaceChildren(...found.slice(0, 40).map(([n, parts]) => {
            const box = el('details', 'notes-list__note');
            box.open = words.length > 0 || found.length === 1;
            const head = el('summary', '', n.title);
            head.append(el('small', '', `Form ${n.form} · ${n.subject} · ${n.topic}${n.kind === 'slides' ? ' · slides' : ''} · ${n.parts.length} part${n.parts.length === 1 ? '' : 's'}`));
            const rows = el('ul');
            parts.forEach((p) => {
                const b = el('button', 'notes-list__part', p.title);
                b.type = 'button';
                b.append(el('small', '', p.text.startsWith(p.title) ? p.text.slice(p.title.length, p.title.length + 90) : p.text.slice(0, 90)));
                b.addEventListener('click', () => add(n, [p.i], b));
                const li = el('li');
                li.append(b);
                rows.append(li);
            });
            const all = el('button', 'btn btn--small btn--ghost', n.parts.length === 1 ? 'Put it on the board' : `Put all ${n.parts.length} parts on the board, one page each`);
            all.type = 'button';
            all.addEventListener('click', () => add(n, n.parts.map((_, i) => i), all));
            box.append(head, rows, all);
            return box;
        }));
        if (found.length > 40) list.append(el('p', 'muted-light', `${found.length - 40} more: type a word to find them.`));
    };

    async function add(n, which, button) {
        button.disabled = true;
        try {
            const note = await cached(`note-${n.id}`, async () => {
                const got = await getJson(`/studio/notes/${n.id}/board`);
                // Pictures are kept with the words, so the same section opens without internet.
                await Promise.all([...got.parts, ...got.slides].map(async (p) => { p.html = await carryPictures(p.html); }));
                return got;
            });
            const where = document.querySelector('[name=where]:checked').value;
            const slides = document.querySelector('[name=layout]:checked').value === 'slides' ? (note.slides || []).filter((s) => which.includes(s.part)) : [];
            if (slides.length) {
                await startSlides(slides, n.id, where);
                button.classList.add('is-done');
                return;
            }
            for (const i of which) if (note.parts[i]) await put(note.parts[i].title, note.parts[i].html, which.length > 1 ? 'new' : where, { note: n.id, block: note.parts[i].block });
            button.classList.add('is-done');
        } catch (err) {
            console.error(err);
            say(navigator.onLine ? 'Those notes could not be put on the board. Please try again.' : 'You are offline, and those notes were not used on this device before.');
        } finally {
            button.disabled = false;
        }
    }

    const load = async () => {
        if (notes) return;
        try {
            notes = (await cached('notes-list', () => getJson('/studio/notes/board-list'))).notes;
            const names = [...new Set(notes.map((n) => n.subject))].sort();
            names.forEach((name) => subject.append(new Option(name, name)));
            show();
        } catch (err) {
            message(String(err.message).includes('403') ? 'Written notes are for tutors. You can still add pictures and tables.' : 'Your notes could not be loaded. Check the connection and open this again.');
        }
    };
    // The list here holds the beginning of every part and answers at once; the site looks through the whole text.
    let asked = 0;
    const searchDeeper = async () => {
        const mine = ++asked;
        const words = search.value.trim();
        await new Promise((r) => setTimeout(r, 350));
        if (mine !== asked || !navigator.onLine) return;
        try {
            const { found } = words.length < 3 ? { found: [] } : await getJson(`/studio/notes/board-search?q=${encodeURIComponent(words)}`);
            if (mine !== asked) return;
            deeper = new Map(found.map((f) => [f.id, f.parts]));
            show();
        } catch (e) { /* the list on the device still answers */ }
    };
    search.addEventListener('input', () => { deeper = new Map(); searchDeeper(); });
    [search, subject, form].forEach((f) => f.addEventListener('input', () => { if (notes) show(); }));
    $('#notes-open').addEventListener('click', () => {
        open('#notes-panel', $('#add-menu'));
        load();
    });
}

/* ---------- Tables ---------- */

function setUpTables(open, put, close, input) {
    const select = $('#tables-select');
    let loaded = false;
    $('#tables-open').addEventListener('click', async () => {
        open('#tables-panel', $('#add-menu'));
        if (loaded) return;
        try {
            const data = await cached('tables-list', () => getJson('/studio/reference'));
            select.replaceChildren(...Object.entries(data.tables).map(([subject, list]) => {
                const group = el('optgroup');
                group.label = data.names[subject] || subject;
                for (const [key, title] of Object.entries(list)) group.append(new Option(title, key));
                return group;
            }));
            loaded = true;
        } catch {
            select.replaceChildren(new Option('The tables could not be loaded', ''));
        }
    });
    $('#tables-put').addEventListener('click', async () => {
        const key = select.value;
        if (!key) return;
        try {
            const table = await cached(`table-${key}`, () => getJson(`/studio/reference/${encodeURIComponent(key)}`));
            await put(table.title, table.html);
            close();
        } catch {
            say('That table could not be put on the board. Please try again.');
        }
    });
    $('#tables-empty').addEventListener('click', () => {
        const cols = Math.max(1, Math.min(8, Number($('#tables-cols').value) || 3));
        const rows = Math.max(1, Math.min(12, Number($('#tables-rows').value) || 4));
        if (!input.state.isBlank) input.goToPage(input.state.pages.length);
        input.add(emptyTable(cols, rows, 90, newId(), input.now));
        say(`An empty ${cols} × ${rows} table is on page ${input.state.pageIndex + 1}.`);
        close();
    });
}

/* ---------- Pictures ---------- */

function setUpPictures(open, put) {
    let picture = null;
    const message = $('#picture-message');
    const ready = $('#picture-ready');
    const reset = () => {
        picture = null;
        ready.hidden = true;
        message.textContent = '';
        $('#picture-caption').value = '';
        $('#picture-url').value = '';
    };
    const use = async (blob) => {
        try {
            picture = await shrinkPicture(blob);
            $('#picture-preview').src = picture;
            ready.hidden = false;
            message.textContent = '';
            $('#picture-caption').focus();
        } catch {
            message.textContent = 'That file could not be opened as a picture. Please use a PNG or JPEG.';
        }
    };
    $('#picture-open').addEventListener('click', () => {
        reset();
        open('#picture-panel', $('#add-menu'));
        if (!navigator.onLine) message.textContent = 'You are offline: choose a picture from this device.';
    });
    $('#picture-file').addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (file) use(file);
        e.target.value = '';
    });
    $('#picture-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const url = $('#picture-url').value.trim();
        if (!url) return;
        if (!navigator.onLine) {
            message.textContent = 'You are offline, so a picture cannot be fetched from an address. Choose one from this device.';
            return;
        }
        message.textContent = 'Fetching the picture…';
        try {
            const res = await fetch('/studio/board/picture', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').content, 'Content-Type': 'application/x-www-form-urlencoded', Accept: 'application/json' },
                body: new URLSearchParams({ url }),
            });
            const data = await res.json();
            if (data.error) {
                message.textContent = data.error;
                return;
            }
            const [head, body] = data.picture.split(',');
            await use(new Blob([Uint8Array.from(atob(body), (c) => c.charCodeAt(0))], { type: head.slice(5, head.indexOf(';')) }));
        } catch {
            message.textContent = 'The picture could not be fetched. Save it to this device, then choose it with “From this device”.';
        }
    });
    $('#picture-put').addEventListener('click', async () => {
        if (!picture) return;
        const caption = $('#picture-caption').value.trim();
        const figure = el('figure', 'note-figure note-figure--center');
        const frame = el('span', 'note-figure__frame');
        const img = el('img');
        img.src = picture;
        img.alt = caption || 'Picture';
        frame.append(img);
        figure.append(frame);
        if (caption) figure.append(el('figcaption', '', caption));
        await put(caption || 'Picture', figure.outerHTML, 'here');
        reset();
        message.textContent = 'It is on the board. Add another, or close this.';
    });
}

/* ---------- Ready-made shapes ---------- */

export function setUpShapes(open, close, input) {
    input.buildShape = buildShape;
    const list = $('#shapes-list');
    const build = () => {
        for (const group of GROUPS) {
            const section = el('section', 'shapes-group');
            section.dataset.subject = group.split(' · ')[0];
            const grid = el('div', 'shapes-grid');
            for (const [key, def] of Object.entries(STAMPS).filter(([, d]) => d.group === group)) {
                const btn = el('button', 'shape-btn');
                btn.type = 'button';
                btn.dataset.stamp = key;
                btn.dataset.find = `${def.name} ${group}`.toLowerCase();
                const cv = el('canvas');
                cv.width = 128;
                cv.height = 128;
                drawShape(cv.getContext('2d'), buildShape(key, 64, 64, 112, COLORS.ink, 3, key, 0), Infinity);
                btn.append(cv, el('span', '', def.name));
                btn.addEventListener('click', () => {
                    input.stampKey = key;
                    input.tool = 'stamp';
                    $$('[data-tool]').forEach((b) => b.classList.remove('is-active'));
                    $('#draw-menu').classList.add('is-active');
                    $$('.shape-btn').forEach((b) => b.classList.toggle('is-active', b === btn));
                    close();
                    say(`${def.name}: tap the board where it should go. Choose Pen to draw again.`);
                });
                grid.append(btn);
            }
            section.append(el('h3', '', group), grid);
            list.append(section);
        }
    };
    const subject = $('#shapes-subject');
    for (const name of SUBJECTS) subject.append(new Option(name, name));
    const search = $('#shapes-search');
    const filter = () => {
        const words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        $$('.shapes-group').forEach((sec) => {
            let shown = 0;
            sec.querySelectorAll('.shape-btn').forEach((b) => {
                const ok = (!subject.value || sec.dataset.subject === subject.value) && words.every((w) => b.dataset.find.includes(w));
                b.hidden = !ok;
                if (ok) shown++;
            });
            sec.hidden = shown === 0;
        });
    };
    subject.addEventListener('change', filter);
    search.addEventListener('input', filter);
    $('#shapes-open').addEventListener('click', () => {
        if (!list.firstChild) build();
        open('#shapes-panel', $('#draw-menu'), false);
    });
    $('#stamp-size').addEventListener('change', (e) => { input.stampBox = Number(e.target.value); });
}
