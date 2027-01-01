/**
 * Drafts on this device, for each person who signs in on it. A student's drafts are also kept on the site, so that they can go on
 * with another device; merge() joins the two and never throws words away.
 */
import { newKey } from '../outbox.js';

const who = () => document.querySelector('meta[name="user-ref"]')?.content || 'guest';
const key = () => `sc-writing:${who()}`;
/** @typedef {{uid: string, kind: string, title: string, prompt: string, parts: Record<string, string>, edited: number, sent: number, rev: number, piece?: string}} Draft */

/** @returns {{drafts: Record<string, Draft>, gone: string[]}} */
export function load() {
    try {
        return { drafts: {}, gone: [], ...JSON.parse(localStorage.getItem(key()) || '{}') };
    } catch {
        return { drafts: {}, gone: [] };
    }
}

/** @returns {boolean} false when the device cannot keep it (private mode, or full) */
export function change(work) {
    const all = load();
    work(all);
    try { localStorage.setItem(key(), JSON.stringify(all)); } catch { return false; }
    return true;
}

export function device() {
    try {
        let d = localStorage.getItem('sc-device');
        if (!d) localStorage.setItem('sc-device', d = newKey());
        return d;
    } catch {
        return newKey();
    }
}

export const fresh = (kind) => ({ uid: newKey(), kind, title: '', prompt: '', parts: {}, edited: 0, sent: 0, rev: 0 });
export const waiting = (d) => d.edited > d.sent;
export const empty = (d) => !Object.values(d.parts).some((t) => t.trim());

/** The same rule as WritingService::copyName(). */
export function copyName(uid, dev) {
    const b = dev.replaceAll('-', '');
    const h = [...uid.replaceAll('-', '')].map((c, i) => (parseInt(c, 16) ^ parseInt(b[i], 16)).toString(16)).join('');
    return h.replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
}

/**
 * What this device has, joined with what the site has. Pure.
 * @param {{drafts: Record<string, Draft>, gone: string[]}} here
 * @param {object[]} there the drafts on the site
 * @returns {{drafts: Record<string, Draft>, gone: string[]}}
 */
export function merge(here, there, dev) {
    const drafts = { ...here.drafts };
    const open = (s) => ({ uid: s.uid, kind: s.kind, title: s.title, prompt: s.prompt, parts: { ...s.parts }, edited: Number(s.edited_at), sent: Number(s.edited_at), rev: Number(s.rev) });
    const gone = here.gone.filter((uid) => there.some((s) => s.uid === uid));
    // This device's version was stored under a new name, because another device had changed the draft too.
    for (const s of there) {
        const old = s.copy_of && s.device === dev && !drafts[s.uid] ? drafts[s.copy_of] : null;
        if (old && waiting(old) && !gone.includes(s.uid)) {
            drafts[s.uid] = { ...old, uid: s.uid, rev: Number(s.rev) };
            delete drafts[s.copy_of];
        }
    }
    for (const s of there) {
        if (gone.includes(s.uid)) continue;
        const mine = drafts[s.uid];
        if (!mine) { drafts[s.uid] = open(s); continue; }
        if (s.device === dev) {
            drafts[s.uid] = { ...mine, rev: Number(s.rev), sent: Number(s.edited_at) >= mine.edited ? mine.edited : mine.sent };
        } else if (!waiting(mine) && Number(s.rev) !== mine.rev) {
            drafts[s.uid] = { ...open(s), ...(mine.piece ? { piece: mine.piece } : {}) };
        }
    }
    // Deleted on another device.
    for (const d of Object.values(drafts)) if (d.sent > 0 && !waiting(d) && !there.some((s) => s.uid === d.uid)) delete drafts[d.uid];
    return { ...here, drafts, gone };
}
