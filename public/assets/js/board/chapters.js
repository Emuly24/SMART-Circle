/**
 * What the timeline of a lesson shows: its chapters, and where something was written, pointed at or added. Pure.
 */

/** A part of the notes that was on the board for less than this is not a chapter of its own. */
const SHORTEST = 5000;

/**
 * Chapters follow the notes: one begins whenever another part of the notes comes onto the board, by adding it or by
 * turning to its page.
 * @param {object[]} events in order of time
 * @returns {{t: number, title: string, note?: number, block?: number}[]}
 */
export function chaptersOf(events, durationMs = Infinity) {
    const pages = new Map();        // page number -> the part of the notes added there last
    let page = 0;
    const out = [];
    const settle = (t) => {
        const now = pages.get(page);
        if (!now?.title) return;
        const last = out[out.length - 1];
        if (last && last.id === now.id) return;
        if (last && t - last.t < SHORTEST) out.pop();
        const previous = out[out.length - 1];
        if (previous?.id === now.id) return;
        out.push({ t: last && t - last.t < SHORTEST ? last.t : t, id: now.id, title: now.title, ...(now.src || {}) });
    };
    for (let i = 0; i < events.length; i++) {
        const e = events[i];
        if (e.t > durationMs) break;
        if (e.type === 'page') page = e.index ?? page;
        else if (e.type === 'notes') pages.set(page, e);
        else continue;
        // Everything that happens at the same moment counts once, as it looks afterwards.
        const next = events.slice(i + 1).find((x) => x.type === 'page' || x.type === 'notes');
        if (!next || next.t > e.t + 50) settle(e.t);
    }
    if (out.length && out[0].t < SHORTEST) out[0].t = 0;
    else if (out.length) out.unshift({ t: 0, title: 'Beginning' });

    return out.length < 2 ? [] : out.map(({ id, ...c }) => c);
}

const KINDS = { stroke: 'ink', text: 'ink', shape: 'ink', swap: 'ink', focus: 'point', laser: 'point', notes: 'add', page: 'page', clear: 'page' };
const ORDER = ['ink', 'point', 'add', 'page'];

/**
 * Where on a line of 1000 units something happens; near ones of a kind are joined.
 * @returns {{kind: string, from: number, to: number}[]}
 */
export function marksOf(events, durationMs) {
    if (!(durationMs > 0)) return [];
    const rows = Object.fromEntries(ORDER.map((k) => [k, []]));
    for (const e of events) {
        const kind = KINDS[e.type];
        if (!kind || (e.type === 'focus' && !e.rect && !e.at) || (e.t === 0 && kind !== 'ink')) continue;
        const from = Math.min(1000, Math.round((e.t / durationMs) * 1000));
        const end = e.points?.length ? e.points[e.points.length - 1][3] : e.t;
        const to = Math.min(1000, Math.max(from + 2, Math.round((end / durationMs) * 1000)));
        const row = rows[kind];
        const last = row[row.length - 1];
        if (last && from <= last.to + 2) last.to = Math.max(last.to, to);
        else row.push({ kind, from, to });
    }

    return ORDER.flatMap((k) => rows[k]);
}

/** The chapter at a time, or -1. */
export function chapterAt(chapters, t) {
    let at = -1;
    chapters.forEach((c, i) => { if (c.t <= t) at = i; });

    return at;
}

/** The caption at a time, or null. */
export function captionAt(cues, t) {
    let lo = 0;
    let hi = cues.length - 1;
    while (lo <= hi) {
        const mid = (lo + hi) >> 1;
        if (cues[mid].t > t) hi = mid - 1;
        else lo = mid + 1;
    }

    return hi >= 0 && t < cues[hi].end ? cues[hi] : null;
}
