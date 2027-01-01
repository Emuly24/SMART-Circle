/** Looking at a drawing: the tutor's writing on and off, closer, and (when marking) writing on it. */
const ON = 'Hide the tutor’s writing';
const OFF = 'Show the tutor’s writing';

document.querySelectorAll('[data-drawing]').forEach((fig) => {
    const closer = fig.querySelector('.js-closer');
    fig.querySelector('.js-plain').hidden = true;
    closer.hidden = false;
    const look = () => {
        const on = fig.classList.toggle('is-close');
        closer.setAttribute('aria-pressed', String(on));
        closer.textContent = on ? 'Whole drawing' : 'Look closer';
    };
    closer.addEventListener('click', look);
    fig.querySelector('.drawing__sheet').addEventListener('dblclick', look);
    const marks = fig.querySelector('.js-marks');
    if (marks) {
        marks.hidden = false;
        marks.addEventListener('click', () => {
            const off = fig.classList.toggle('is-unmarked');
            marks.setAttribute('aria-pressed', String(!off));
            marks.textContent = off ? OFF : ON;
        });
    }
});

document.querySelectorAll('[data-write-on]').forEach((box) => {
    const { writeOn: address, picture } = box.dataset;
    const fig = document.querySelector(`[data-drawing="${box.dataset.for}"]`);
    const write = box.querySelector('.js-write');
    const clear = box.querySelector('.js-clear');
    const note = box.querySelector('[role=status]');
    let strokes = null;          // written on this page; before that, the server has them
    box.hidden = false;

    const post = async (url, data) => {
        const { send } = await import('/assets/js/outbox.js');
        const r = await send(url, data, { key: `marks:${address}`, keep: true });
        note.textContent = r.state === 'sent' ? 'Saved ✓' : r.state === 'waiting' ? 'Saved on this device. It will sync when you have internet.' : r.body?.error || 'This could not be saved.';
        return r.state !== 'refused';
    };
    const overlay = (src) => {
        let img = fig.querySelector('.drawing__marks');
        if (!src) {
            img?.remove();
        } else {
            if (!img) {
                img = document.createElement('img');
                img.className = 'drawing__marks';
                img.alt = 'What you wrote on it';
                fig.querySelector('.drawing__sheet').append(img);
            }
            img.src = src;
            fig.classList.remove('is-unmarked');
        }
        write.textContent = src ? 'Change my writing' : 'Write on it';
        clear.hidden = !src;
    };
    write.addEventListener('click', async () => {
        const { openSketch, strokesOf } = await import('/assets/js/sketchpad.js');
        try {
            strokes ??= box.dataset.marked === '1' ? await strokesOf(`${picture}/strokes?marks=1`) : [];
        } catch {
            note.textContent = 'Your earlier writing could not be loaded. Check your internet and try again.';
            return;
        }
        const done = await openSketch({ mode: 'marking', title: box.dataset.title, picture, strokes, tools: ['highlighter', 'text', 'lines', 'shapes', 'objects', 'tidy'], draft: `marks:${address}` });
        if (!done) return;
        if (done.empty ? await post(`${address}/clear`, {}) : await post(address, { picture: done.picture, strokes: done.strokes })) {
            strokes = done.empty ? [] : done.strokes || [];
            overlay(done.empty ? null : done.picture);
        }
    });
    clear.addEventListener('click', async () => {
        if (!window.confirm('Take everything you wrote off this drawing?')) return;
        if (await post(`${address}/clear`, {})) {
            strokes = [];
            overlay(null);
        }
    });
});
