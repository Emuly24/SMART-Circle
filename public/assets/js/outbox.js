/**
 * Things a student sends (questions, where they stopped in a lesson). They go at once when there is internet; otherwise
 * they wait on this device and go when it is back, on any page of the site. Each has a key, so none is stored twice.
 * They belong to one person: on a shared phone nobody else's session can send them, and logging out removes them.
 */

const DB = 'sc-outbox';
const STORE = 'items';
/** Answers that may be different next time; any other refusal is final. */
const LATER = [401, 403, 408, 425, 429];

function open() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB, 1);
        req.onupgradeneeded = () => req.result.createObjectStore(STORE, { keyPath: 'key' });
        req.onsuccess = () => {
            req.result.onversionchange = () => req.result.close();
            resolve(req.result);
        };
        req.onerror = () => reject(req.error);
    });
}

async function store(mode, work) {
    const db = await open();
    try {
        return await new Promise((resolve, reject) => {
            const tx = db.transaction(STORE, mode);
            const req = work(tx.objectStore(STORE));
            tx.oncomplete = () => resolve(req.result);
            tx.onerror = tx.onabort = () => reject(tx.error);
        });
    } finally {
        db.close();
    }
}

/** An id that sorts by time (UUID version 7). */
export function newKey(now = Date.now()) {
    const b = crypto.getRandomValues(new Uint8Array(16));
    for (let i = 0; i < 6; i++) b[i] = Math.floor(now / 2 ** (40 - i * 8)) % 256;
    b[6] = 0x70 | (b[6] & 0x0f);
    b[8] = 0x80 | (b[8] & 0x3f);

    return [...b].map((x, i) => ([4, 6, 8, 10].includes(i) ? '-' : '') + x.toString(16).padStart(2, '0')).join('');
}

const meta = (name) => (typeof document === 'undefined' ? null : document.querySelector(`meta[name="${name}"]`)?.content);
const user = () => Number(meta('user-ref')) || 0;

let session = meta('csrf-token') ? { token: meta('csrf-token'), user: user() } : null;
/** The form token of this session. The page's own may be old: it can come from the device's offline copy. */
async function current() {
    if (!session) {
        const res = await fetch('/session/token', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        // Signed out: the login page comes instead. Behind the host's browser check: a page of its own.
        if (!res.ok || !(res.headers.get('Content-Type') || '').includes('json')) throw new Error('No session');
        session = await res.json();
    }

    return session;
}

/** @returns {Promise<{state: 'sent'|'refused'|'waiting', body?: object}>} */
async function deliver(item, again = true) {
    let res;
    try {
        const { token, user: who } = await current();
        if (item.user !== who) return { state: 'waiting' };
        res = await fetch(item.url, {
            method: 'POST', credentials: 'same-origin', keepalive: JSON.stringify(item.data).length < 50000,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': token }, body: JSON.stringify(item.data),
        });
    } catch {
        return { state: 'waiting' };
    }
    const json = (res.headers.get('Content-Type') || '').includes('json');
    if (res.ok && json) return { state: 'sent', body: await res.json() };
    if (res.status === 403 && again) {
        session = null;
        return deliver(item, false);
    }
    if (res.ok || res.status >= 500 || LATER.includes(res.status)) return { state: 'waiting' };

    return { state: 'refused', body: json ? await res.json() : { error: 'This could not be sent.' } };
}

/**
 * Sends something now, or keeps it for later.
 * @param {string} url
 * @param {object} data
 * @param {{key?: string, keep?: boolean}} [options] a key of your own replaces what waits under it (the latest place in a
 *   lesson, say); keep: too much work to lose, so it is kept on the device first, in case the page is left while it goes
 */
export async function send(url, data, { key = newKey(), keep = false } = {}) {
    const item = { key, url, data, user: user(), at: Date.now(), tries: 0, next: 0 };
    // Tried again by another page only when this one had time to finish.
    if (keep) await store('readwrite', (s) => s.put({ ...item, next: item.at + 60000 })).catch(() => {});
    if (navigator.onLine) {
        const r = await deliver(item);
        if (r.state !== 'waiting') {
            const now = await store('readonly', (s) => s.get(key)).catch(() => null);
            if (!now || now.at <= item.at) await store('readwrite', (s) => s.delete(key)).catch(() => {});
            return r;
        }
    }
    try {
        await store('readwrite', (s) => s.put(item));
    } catch {
        return { state: 'refused', body: { error: 'This could not be sent, and this browser cannot keep it. Copy your words and try again later.' } };
    }
    schedule(30000);
    document.dispatchEvent(new CustomEvent('outbox', { detail: { item, state: 'waiting' } }));

    return { state: 'waiting' };
}

/** What waits under a key, if anything. */
export async function waitingFor(key) {
    // Opening the store would create it.
    const known = await (indexedDB.databases?.() ?? [{ name: DB }]);
    if (!known.some((d) => d.name === DB)) return null;
    const item = await store('readonly', (s) => s.get(key)).catch(() => null);

    return item && item.user === user() ? item : null;
}

/** How many things of this person wait. */
export async function waiting() {
    const known = await (indexedDB.databases?.() ?? [{ name: DB }]);
    if (!known.some((d) => d.name === DB)) return 0;

    return (await store('readonly', (s) => s.getAll()).catch(() => [])).filter((i) => i.user === user()).length;
}

export const forget = (key) => store('readwrite', (s) => s.delete(key)).catch(() => {});

let running = null;
/** Sends what waits. Safe to call at any time. */
export function flush() {
    running ??= (async () => {
        // Two open tabs must not send the same things: the lock lets one of them work.
        const work = async () => {
            const items = await store('readonly', (s) => s.getAll()).catch(() => []);
            let soonest = Infinity;
            for (const item of items.filter((i) => i.user === user())) {
                if (item.next > Date.now()) {
                    soonest = Math.min(soonest, item.next);
                    continue;
                }
                const r = await deliver(item);
                const now = await store('readonly', (s) => s.get(item.key));
                if (now && now.at !== item.at) continue;            // replaced by something newer meanwhile
                if (r.state === 'waiting') {
                    const tries = item.tries + 1;
                    const wait = Math.min(3600000, 15000 * 2 ** tries) * (0.7 + Math.random() * 0.6);
                    await store('readwrite', (s) => s.put({ ...item, tries, next: Date.now() + wait }));
                    soonest = Math.min(soonest, Date.now() + wait);
                    if (!navigator.onLine) break;
                    continue;
                }
                await store('readwrite', (s) => s.delete(item.key));
                document.dispatchEvent(new CustomEvent('outbox', { detail: { item, ...r } }));
            }
            if (soonest < Infinity) schedule(soonest - Date.now());
        };
        await (navigator.locks ? navigator.locks.request('sc-outbox', work) : work());
    })().catch(() => {}).finally(() => { running = null; });

    return running;
}

let timer = null;
function schedule(ms) {
    clearTimeout(timer);
    timer = setTimeout(() => { if (navigator.onLine) flush(); }, Math.max(1000, ms));
}

/** The internet is back: do not wait for the next planned try. */
async function wake() {
    const items = await store('readonly', (s) => s.getAll()).catch(() => []);
    if (items.length === 0) return;
    await Promise.all(items.map((i) => store('readwrite', (s) => s.put({ ...i, next: 0 }))));
    flush();
}

if (typeof window !== 'undefined' && 'indexedDB' in window) {
    window.addEventListener('online', wake);
    // Opening the store would create it, so look only where something may wait.
    if (navigator.onLine) indexedDB.databases?.().then((all) => { if (all.some((d) => d.name === DB)) flush(); }).catch(() => {}) ?? flush();
}
