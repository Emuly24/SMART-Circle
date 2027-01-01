/**
 * What someone has read and practised in the English section. It stays on this device (one record for each topic and, on a
 * shared phone, for each person who signs in). Read entries are one bit each, so a list of 9,000 needs about 1.5 KB.
 */

const user = () => document.querySelector('meta[name="user-ref"]')?.content || 'guest';
const key = (topic) => `sc-english:${user()}:${topic}`;
const EMPTY = { read: '', since: 0, later: 0, answered: 0, got: 0, partly: 0, again: [] };
/** Words read before the playground is offered, and how long "Later" lasts. */
export const ENOUGH = 20;
export const LATER_MS = 20 * 60 * 1000;

export function load(topic) {
    try {
        return { ...EMPTY, ...JSON.parse(localStorage.getItem(key(topic)) || '{}') };
    } catch {
        return { ...EMPTY };
    }
}

export function change(topic, work) {
    const s = load(topic);
    work(s);
    try { localStorage.setItem(key(topic), JSON.stringify(s)); } catch { /* private mode or a full device: nothing is kept */ }
    return s;
}

export function unpack(text) {
    try {
        return Uint8Array.from(atob(text), (c) => c.charCodeAt(0));
    } catch {
        return new Uint8Array(0);
    }
}

export const pack = (bytes) => btoa(Array.from(bytes, (b) => String.fromCharCode(b)).join(''));

export const has = (bytes, id) => (bytes[id >> 3] & (1 << (id & 7))) !== 0;

/** The same bytes with one entry on or off. */
export function put(bytes, id, on) {
    const out = new Uint8Array(Math.max(bytes.length, on ? (id >> 3) + 1 : 0));
    out.set(bytes);
    if (on) out[id >> 3] |= 1 << (id & 7);
    else if (id >> 3 < out.length) out[id >> 3] &= ~(1 << (id & 7));
    return out;
}

/** The numbers of the entries read, in order. */
export function ids(bytes) {
    const out = [];
    for (let i = 1; i < bytes.length * 8; i++) if (has(bytes, i)) out.push(i);
    return out;
}

/** Marks an entry as read, or not read again. */
export function mark(topic, id, on = true) {
    return change(topic, (s) => {
        const bytes = unpack(s.read);
        if (has(bytes, id) === on) return;
        s.read = pack(put(bytes, id, on));
        s.since = Math.max(0, s.since + (on ? 1 : -1));
    });
}

export const readIds = (topic) => ids(unpack(load(topic).read));

/** Is it time to offer the playground? */
export const due = (s, now = Date.now()) => s.since >= ENOUGH && now >= s.later;
