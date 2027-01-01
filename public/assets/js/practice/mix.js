/* Mixed practice over several topics: gets the questions of each one that was ticked (kept for when there is no internet). */
import { collect, playground } from './play.js';

const form = document.querySelector('.js-mix-form');
const root = document.querySelector('.js-play');
const MOST = 8;
const canSave = root.dataset.canSave === '1';
root.replaceChildren();
form.hidden = false;
const boxes = [...form.querySelectorAll('[name=topic]')];
const limit = () => { const full = boxes.filter((b) => b.checked).length >= MOST; boxes.forEach((b) => { b.disabled = full && !b.checked; }); };
form.addEventListener('change', limit);
limit();

async function piece(id) {
    const url = `/playground/${id}/items`;
    try {
        const r = await fetch(url);
        if (r.ok) {
            const text = await r.clone().text();
            if ('caches' in window) caches.open('sc-offline-v1').then((c) => c.put(url, r)).catch(() => {});
            return text;
        }
    } catch { /* no internet: the copy below */ }
    const kept = 'caches' in window ? await caches.match(url).catch(() => null) : null;
    return kept ? kept.text() : null;
}

form.addEventListener('submit', (e) => {
    e.preventDefault();
    const ids = boxes.filter((b) => b.checked).map((b) => b.value);
    if (ids.length === 0) { boxes[0]?.focus(); return; }
    playground(root, { canSave, pool: async () => {
        const texts = (await Promise.all(ids.map(piece))).filter((t) => t !== null);
        if (texts.length === 0) throw new Error('offline');
        const pool = { items: [], sets: [], orders: [] };
        texts.forEach((t) => {
            const doc = new DOMParser().parseFromString(t, 'text/html');
            const some = collect(doc);
            Object.keys(pool).forEach((k) => pool[k].push(...some[k]));
        });
        return pool;
    } }).open().then(() => root.scrollIntoView({ block: 'nearest' }));
});
