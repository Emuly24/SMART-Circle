/*
 * What the dashboard remembers, and how it puts the cards in order. Everything stays on this device.
 * A card's id is the address it opens. Nothing here touches the page, so it can be tested on its own.
 */
const DAY = 86400000;
const KEEP_DAYS = 30;
const day = (ms) => Math.floor(ms / DAY);

export const empty = () => ({ use: {}, pins: [], hide: [] });

/** Whatever was stored, made safe to use. */
export function read(text) {
    try {
        const s = JSON.parse(text);
        const list = (v) => (Array.isArray(v) ? v.filter((x) => typeof x === 'string') : []);
        return { use: s.use && typeof s.use === 'object' ? s.use : {}, pins: list(s.pins), hide: list(s.hide) };
    } catch (e) {
        return empty();
    }
}

/** The card a page belongs to: the longest address that the page is, or is under. */
export function cardFor(path, ids) {
    return ids.filter((id) => path === id || path.startsWith(id + '/')).sort((a, b) => b.length - a.length)[0] ?? null;
}

/** A page of this card was opened (or something was sent there: did). */
export function note(state, id, now, did = false) {
    const u = state.use[id] ?? { days: {}, at: 0, did: 0 };
    const today = day(now);
    if (!did) u.days[today] = (u.days[today] ?? 0) + 1;
    for (const d of Object.keys(u.days)) if (today - Number(d) >= KEEP_DAYS) delete u.days[d];
    u.at = now;
    if (did) u.did = now;
    state.use[id] = u;
    return state;
}

/** Visits in the last n days. */
export function visits(state, id, now, n) {
    const today = day(now);
    return Object.entries(state.use[id]?.days ?? {}).reduce((sum, [d, c]) => sum + (today - Number(d) < n ? c : 0), 0);
}

/**
 * The cards in order, each with the reason for its place.
 * Pinned first, in the person's own order. Then a blend: how lately, how often, and the usual place (which keeps the page familiar).
 */
export function order(ids, state, now) {
    const pins = state.pins.filter((id) => ids.includes(id));
    const most = Math.max(1, ...ids.map((id) => visits(state, id, now, 7) + visits(state, id, now, 30) / 4));
    const rest = ids.filter((id) => !pins.includes(id)).map((id) => {
        const at = state.use[id]?.at ?? 0;
        const recency = at > 0 ? 2 * 0.5 ** (Math.max(0, now - at) / (3 * DAY)) : 0;
        const frequency = 2 * (visits(state, id, now, 7) + visits(state, id, now, 30) / 4) / most;
        const usual = 2.5 * (1 - ids.indexOf(id) / ids.length);
        const why = recency < 0.25 && frequency < 0.25 ? 'role' : (recency >= frequency ? 'recency' : 'frequency');
        return { id, why, score: recency + frequency + usual };
    });
    rest.sort((a, b) => b.score - a.score || ids.indexOf(a.id) - ids.indexOf(b.id));
    return [...pins.map((id) => ({ id, why: 'pinned' })), ...rest.map(({ id, why }) => ({ id, why }))].filter((c) => !state.hide.includes(c.id));
}

export const WHY = {
    pinned: 'You pinned it.',
    recency: 'You were here not long ago.',
    frequency: 'You use it often.',
    role: 'Its usual place for everyone.',
};

/** The last few cards used in the last month, newest first. */
export function recent(ids, state, now, n = 6) {
    return ids.filter((id) => !state.hide.includes(id) && now - (state.use[id]?.at ?? 0) < KEEP_DAYS * DAY).sort((a, b) => state.use[b].at - state.use[a].at).slice(0, n);
}

/** Pin, unpin, hide or show. */
export function toggle(state, list, id) {
    state[list] = state[list].includes(id) ? state[list].filter((x) => x !== id) : [...state[list], id];
    if (list === 'hide') state.pins = state.pins.filter((x) => x !== id);
    return state;
}

/** Moves a pinned card by some places, or to the place of another pinned card. */
export function move(state, id, to) {
    const from = state.pins.indexOf(id);
    const target = typeof to === 'number' ? from + to : state.pins.indexOf(to);
    if (from < 0 || target < 0 || target >= state.pins.length || target === from) return false;
    state.pins.splice(target, 0, state.pins.splice(from, 1)[0]);
    return true;
}
