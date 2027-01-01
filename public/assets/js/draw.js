/**
 * Drawings and photos of paper in answers. A picture shows at once and goes through the outbox: without internet it waits
 * on this device ("will sync") and is sent later. Before a form with answers is sent, its pictures go first.
 */
import { forget, newKey, send, waitingFor } from '/assets/js/outbox.js';
import { openSketch, prepareSketch, shrinkPhoto, strokesOf } from '/assets/js/sketchpad.js';

const boxes = new Map();        // outbox key -> box
const busy = new Set();         // promises of pictures on their way
const user = document.querySelector('meta[name="user-ref"]')?.content || 'guest';

/** Opens the canvas for a picture that is there already: its strokes when they were kept, else the picture to draw on. */
async function changeDrawing({ what, strokes, src, kept }) {
    if (strokes) return openSketch({ ...what, strokes });
    if (!src) return openSketch(what);
    if (!kept) return openSketch({ ...what, picture: src });
    try {
        return await openSketch({ ...what, strokes: await strokesOf(`${src}/strokes`) });
    } catch {
        window.alert('Your drawing could not be opened again without internet. Please try later.');
        return null;
    }
}

function setUp(box) {
    const $ = (sel) => box.querySelector(sel);
    const { url, base, draw: name } = box.dataset;
    const key = `drawing:${user}:${name}`;
    const again = 'again' in box.dataset;
    const thumb = $('.js-draw-open');
    const img = $('.js-draw-open img');
    const state = $('.draw-box__state');
    const draw = $('.js-draw');
    const remove = $('.js-draw-remove');
    let now = box.dataset.id ? { id: Number(box.dataset.id), src: base + box.dataset.id, kept: box.dataset.strokes === '1' } : null;

    const show = (text, look = '') => {
        state.textContent = text;
        state.dataset.state = look;
        thumb.hidden = !now;
        remove.hidden = !now || again;
        if (draw) draw.textContent = !now ? 'Draw' : now.kept || now.strokes ? 'Change the drawing' : 'Draw on it';
        if (now) img.src = now.src;
    };
    const wait = () => show('Saved on this device. It will sync when you have internet.', 'waiting');
    const sent = (id) => {
        now = { ...now, id };
        show(again ? 'Sent to the tutor ✓' : 'Added ✓', 'sent');
    };

    async function put(result) {
        now = { id: null, src: result.picture, strokes: result.strokes };
        img.removeAttribute('width');
        img.removeAttribute('height');
        show('Sending…', 'sending');
        const work = send(url, { ...JSON.parse(box.dataset.extra || '{}'), picture: result.picture, strokes: result.strokes, kind: result.kind || 'drawing', key: newKey() }, { key, keep: true });
        busy.add(work);
        const r = await work.finally(() => busy.delete(work));
        if (r.state === 'sent') sent(r.body.id);
        else if (r.state === 'waiting') wait();
        else show(r.body?.error || 'This could not be sent.', 'refused');
    }

    const what = { title: box.dataset.title, tools: box.dataset.tools.split(' ').filter(Boolean), paper: box.dataset.paper, draft: key };
    const open = async () => {
        const result = await changeDrawing({ what, strokes: now?.strokes, src: now?.src, kept: now?.kept });
        if (result) await put(result);
    };
    if (draw) {
        draw.hidden = false;
        draw.addEventListener('click', open);
        thumb.addEventListener('click', open);
    } else {
        thumb.addEventListener('click', () => { if (now?.id) window.open(now.src, '_blank', 'noopener'); });
    }
    const file = $('.js-photo');
    $('.js-photo-send')?.remove();
    file.removeAttribute('name');
    file.addEventListener('change', async () => {
        const chosen = file.files?.[0];
        file.value = '';
        if (!chosen) return;
        try {
            await put(await shrinkPhoto(chosen));
        } catch {
            state.textContent = 'That file could not be opened as a picture. Please use a photo (JPG or PNG).';
        }
    });
    remove.addEventListener('click', async () => {
        if (!window.confirm('Remove your drawing from this answer?')) return;
        const { id } = now;
        now = null;
        await forget(key);
        if (id) {
            const r = await send(`${base}${id}/remove`, {}, { key, keep: true });
            if (r.state === 'refused') {
                now = { id, src: base + id };
                show(r.body?.error || 'It could not be removed.', 'refused');
                return;
            }
        }
        show('Removed.');
    });

    boxes.set(key, {
        settled({ item, state: how, body }) {
            if (!item.data.picture) return;
            if (how === 'sent') sent(body.id);
            else show(body?.error || 'This could not be sent.', 'refused');
        },
    });
    if (now) remove.hidden = again;
    // Drawn earlier, without internet, and the page was opened again.
    waitingFor(key).then((item) => {
        if (!item) return;
        now = item.data.picture ? { id: null, src: item.data.picture, strokes: item.data.strokes } : null;
        if (now) wait();
        else show('Removed.');
    });
}

const all = [...document.querySelectorAll('[data-draw]')];
all.forEach(setUp);
document.addEventListener('outbox', (e) => boxes.get(e.detail.item.key)?.settled(e.detail));
if (all.some((b) => b.dataset.canvas === '1')) {
    const soon = window.requestIdleCallback || ((f) => setTimeout(f, 1500));
    window.addEventListener('load', () => soon(prepareSketch));
}

// Pictures first, then the answers.
document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!form.querySelector('[data-draw]')) return;
    const unsent = () => [...form.querySelectorAll('.draw-box__state[data-state="waiting"]')].length;
    if (busy.size === 0 && (unsent() === 0 || form.dataset.drawingsAsked)) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    await Promise.race([Promise.allSettled([...busy]), new Promise((r) => { setTimeout(r, 20000); })]);
    if (unsent() > 0 && !form.dataset.drawingsAsked) {
        if (!window.confirm('A drawing is still waiting on this device for the internet. Go on without it? It is sent as soon as you are online, and in a timed exam the tutor sees that it came later.')) return;
        form.dataset.drawingsAsked = '1';
    }
    form.requestSubmit(e.submitter);
}, true);
