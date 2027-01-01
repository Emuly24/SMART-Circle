/* Where the dashboard's memory is kept: on this device, for each person apart. */
import { empty, read } from './cards.js';

const user = document.querySelector('meta[name="user-ref"]')?.content ?? 'guest';
const KEY = `sc-home:${user}`;

export const load = () => { try { return read(localStorage.getItem(KEY) ?? 'null'); } catch (e) { return empty(); } };
export const save = (state) => { try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) { /* private mode: for this page only */ } };
export const forget = () => { try { localStorage.removeItem(KEY); } catch (e) { /* nothing was kept */ } };
/** The dashboard leaves its list of cards here, so that other pages know which card they belong to. */
export const cards = (ids) => {
    try {
        if (ids) localStorage.setItem(`${KEY}:cards`, JSON.stringify(ids));
        const kept = JSON.parse(localStorage.getItem(`${KEY}:cards`) ?? '[]');
        return Array.isArray(kept) ? kept : [];
    } catch (e) { return ids ?? []; }
};
