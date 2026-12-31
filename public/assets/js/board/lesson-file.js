/**
 * Lesson file format (.scl) and on-device storage.
 *
 * File layout (binary, little-endian):
 *   bytes 0-3   "SCL1" magic
 *   bytes 4-7   header length N (uint32)
 *   next N      UTF-8 JSON header: { version, page, durationMs, audioMime, audioParts?, events, title, createdAt }
 *   rest        audio bytes (MP4/AAC or WebM/Opus), may be empty
 *
 * Version 2 stores the points of a stroke as whole-number steps ("pts"), about half the size of version 1, which
 * still opens. audioParts ([{ t, size }]) is there when the microphone was cut off (a phone call) and started again:
 * the voice is then several recordings one after another in the same part.
 */

const MAGIC = 'SCL1';

/** [[x, y, pressure, t], ...] <-> [x0, y0, p0, t0, dx, dy, dp, dt, ...] in tenths and hundredths. */
export function packPoints(points) {
    const out = [];
    let last = [0, 0, 0, 0];
    for (const [x, y, p, t] of points) {
        const now = [Math.round(x * 10), Math.round(y * 10), Math.round(p * 100), Math.round(t)];
        now.forEach((v, i) => out.push(v - last[i]));
        last = now;
    }
    return out;
}

export function unpackPoints(pts) {
    const out = [];
    const at = [0, 0, 0, 0];
    for (let i = 0; i + 3 < pts.length; i += 4) {
        for (let k = 0; k < 4; k++) at[k] += pts[i + k];
        out.push([at[0] / 10, at[1] / 10, at[2] / 100, at[3]]);
    }
    return out;
}

const convert = (item, from, to, change) => {
    const copy = { ...item };
    if (Array.isArray(item[from])) {
        delete copy[from];
        copy[to] = change(item[from]);
    }
    for (const inner of ['items', 'rubs']) {
        if (Array.isArray(item[inner])) copy[inner] = item[inner].map((i) => convert(i, from, to, change));
    }
    return copy;
};
export const packEvent = (event) => convert(event, 'points', 'pts', packPoints);
export const unpackEvent = (event) => convert(event, 'pts', 'points', unpackPoints);

/**
 * @param {{title?: string, durationMs: number, events: object[], audioMime: string}} lesson
 * @param {Blob|null} audio
 * @returns {Blob}
 */
export function encodeLesson(lesson, audio) {
    const header = new TextEncoder().encode(JSON.stringify({
        version: 2,
        page: { width: 1600, height: 1000 },
        createdAt: new Date().toISOString(),
        ...lesson,
        events: lesson.events.map(packEvent),
    }));
    const prefix = new Uint8Array(8);
    prefix.set(new TextEncoder().encode(MAGIC), 0);
    new DataView(prefix.buffer).setUint32(4, header.length, true);

    return new Blob([prefix, header, audio || new Blob()], { type: 'application/octet-stream' });
}

/** @returns {Promise<{lesson: object, audio: Blob|null}>} */
export async function decodeLesson(blob) {
    const head = new Uint8Array(await blob.slice(0, 8).arrayBuffer());
    if (new TextDecoder().decode(head.slice(0, 4)) !== MAGIC) {
        throw new Error('This is not a SMART Circle lesson file.');
    }
    const headerLength = new DataView(head.buffer).getUint32(4, true);
    const headerBytes = await blob.slice(8, 8 + headerLength).arrayBuffer();
    const lesson = JSON.parse(new TextDecoder().decode(headerBytes));
    lesson.events = (lesson.events || []).map(unpackEvent);
    const audioBlob = blob.slice(8 + headerLength, blob.size, lesson.audioMime || '');

    return { lesson, audio: audioBlob.size > 0 ? audioBlob : null };
}

/* ---------- IndexedDB: lessons survive closing the tab or losing signal ---------- */

const DB_NAME = 'smartcircle-board';
const STORE = 'lessons';
const CACHE = 'cache';      // notes and pictures seen on the board, for recording without internet

function openDb() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, 2);
        req.onupgradeneeded = () => {
            for (const name of [STORE, CACHE]) {
                if (!req.result.objectStoreNames.contains(name)) req.result.createObjectStore(name, { keyPath: 'id' });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

async function tx(mode, fn, store = STORE) {
    const db = await openDb();
    try {
        return await new Promise((resolve, reject) => {
            const t = db.transaction(store, mode);
            const result = fn(t.objectStore(store));
            t.oncomplete = () => resolve(result?.result);
            t.onerror = () => reject(t.error);
            t.onabort = () => reject(t.error);
        });
    } finally {
        db.close();
    }
}

/** What was fetched is kept, and used when there is no connection. */
export async function cached(id, load) {
    try {
        const value = await load();
        tx('readwrite', (s) => s.put({ id, value, savedAt: Date.now() }), CACHE).catch(() => {});
        return value;
    } catch (err) {
        const row = await tx('readonly', (s) => s.get(id), CACHE).catch(() => null);
        if (row) return row.value;
        throw err;
    }
}

/** Save (or overwrite) a lesson draft on this device. */
export function saveLocal(id, title, blob) {
    return tx('readwrite', (s) => s.put({ id, title, blob, savedAt: Date.now(), size: blob.size }));
}

/** @returns {Promise<Array<{id: string, title: string, savedAt: number, size: number}>>} */
export async function listLocal() {
    const rows = await tx('readonly', (s) => s.getAll());
    return (rows || []).map(({ id, title, savedAt, size }) => ({ id, title, savedAt, size })).sort((a, b) => b.savedAt - a.savedAt);
}

export async function loadLocal(id) {
    const row = await tx('readonly', (s) => s.get(id));
    return row ? row.blob : null;
}

export function deleteLocal(id) {
    return tx('readwrite', (s) => s.delete(id));
}
