/**
 * The paper under the ink: notes, slides and pictures as the same HTML that students read (NoteMarkup on the
 * server), so there is one renderer for notes and for the board. Read only: pen and eraser work on the layer above.
 *
 * The HTML is laid out on a sheet of fixed width and scaled with the board, so lines break at the same place on
 * every screen and the ink stays where it was written.
 */
import { PAGE_W } from './board-core.js';

export const SHEET_W = 800;               // CSS pixels; one of them is two page units
const UNITS = PAGE_W / SHEET_W;

const TAGS = new Set(['DIV', 'P', 'H2', 'H3', 'H4', 'UL', 'OL', 'LI', 'TABLE', 'CAPTION', 'THEAD', 'TBODY', 'TR', 'TH', 'TD', 'ASIDE', 'SPAN', 'STRONG', 'EM', 'B', 'I', 'U',
    'SUP', 'SUB', 'BR', 'HR', 'CODE', 'PRE', 'MARK', 'FIGURE', 'FIGCAPTION', 'IMG', 'A']);
const ATTRS = { '*': ['class'], OL: ['type', 'start'], LI: ['value'], IMG: ['alt'], TD: ['colspan', 'rowspan'], TH: ['colspan', 'rowspan', 'scope'] };

/** Only what notes are made of: a lesson file can never bring scripts, forms, styles or outside pictures. */
export function cleanHtml(html) {
    const doc = new DOMParser().parseFromString(`<body>${html}</body>`, 'text/html');
    const out = document.createDocumentFragment();
    const copy = (from, to) => {
        for (const node of from.childNodes) {
            if (node.nodeType === 3) {
                to.append(node.data);
            } else if (node.nodeType === 1) {
                const tag = node.tagName;
                if (['SCRIPT', 'STYLE', 'TEMPLATE', 'IFRAME', 'OBJECT', 'SVG', 'svg', 'math'].includes(tag)) continue;
                if (!TAGS.has(tag)) {
                    copy(node, to);
                    continue;
                }
                const el = document.createElement(tag === 'A' ? 'span' : tag);   // links do nothing on a board
                for (const name of [...ATTRS['*'], ...(ATTRS[tag] || [])]) {
                    if (node.hasAttribute(name)) el.setAttribute(name, node.getAttribute(name));
                }
                if (tag === 'IMG') {
                    const src = node.getAttribute('src') || '';
                    if (!/^data:image\/(png|jpeg|webp|gif);base64,[A-Za-z0-9+/=]+$/.test(src)) continue;
                    el.src = src;
                }
                copy(node, el);
                to.append(el);
            }
        }
    };
    copy(doc.body, out);

    return out;
}

export class Paper {
    /** @param {HTMLCanvasElement} canvas the ink; the paper is placed right behind it */
    constructor(canvas) {
        this.canvas = canvas;
        this.window = document.createElement('div');
        this.window.className = 'board-paper';
        this.sheet = document.createElement('div');
        this.sheet.className = 'board-paper__sheet';
        this.window.append(this.sheet);
        canvas.before(this.window);
        canvas.classList.add('board-ink');
        this.made = new Map();      // notes id -> element
        this.shown = '';
    }

    /** @param {import('./board-core.js').BoardState} state */
    show(state, { k, x, y, w, h, slide, view }) {
        const c = this.canvas;
        const px = (v) => `${Math.round(v * 100) / 100}px`;
        const frame = [c.offsetLeft + x, c.offsetTop + y, w, h].map(px);
        const s = this.window.style;
        if (this.frame !== frame.join()) {
            [s.left, s.top, s.width, s.height] = frame;
            this.frame = frame.join();
        }
        this.sheet.style.transform = `translate(${px(slide - view.x * k)}, ${px(-view.y * k)}) scale(${k * UNITS})`;

        const notes = state.notes;
        const key = `${state.pageIndex}|${notes.map((n) => n.id).join()}`;
        if (key === this.shown) return;
        const before = new Set(this.sheet.children);
        const wanted = notes.map((n) => this.element(n));
        const samePage = this.shown.split('|')[0] === String(state.pageIndex);
        for (const el of before) if (!wanted.includes(el)) el.remove();
        wanted.forEach((el) => {
            if (before.has(el)) return;
            el.classList.toggle('is-entering', state.motion && samePage);
            this.sheet.append(el);
        });
        this.shown = key;
    }

    element(event) {
        let el = this.made.get(event.id);
        if (!el) {
            el = document.createElement('div');
            el.className = 'board-paper__part note-prose';
            el.append(cleanHtml(event.html));
            el.style.top = `${event.y / UNITS}px`;
            this.made.set(event.id, el);
        }

        return el;
    }

    /** Height in page units that some HTML will need. Pictures and fonts must be ready first. */
    async measure(html) {
        const probe = document.createElement('div');
        probe.className = 'board-paper__part note-prose board-paper__probe';
        probe.append(cleanHtml(html));
        this.sheet.append(probe);
        await Promise.all([document.fonts?.load('16px Inter'), document.fonts?.load('bold 16px Inter'), document.fonts?.load('600 16px "Inter Display"'),
            ...[...probe.querySelectorAll('img')].map((i) => i.decode().catch(() => {}))]);
        const h = Math.ceil(probe.offsetHeight * UNITS);
        probe.remove();

        return h;
    }

    /** The line or block of the notes at a point, as [x, y, w, h] in page units. */
    blockAt(x, y) {
        return this.lineAt(x, y)?.rect ?? null;
    }

    /** The same, with its words. */
    lineAt(x, y) {
        const base = this.sheet.getBoundingClientRect();
        const k = base.width / SHEET_W;
        if (!k) return null;
        const px = base.left + (x / UNITS) * k;
        const py = base.top + (y / UNITS) * k;
        let best = null;
        for (const el of this.sheet.querySelectorAll('h2, h3, h4, p, li, tr, figure, .note-callout, pre')) {
            const r = el.getBoundingClientRect();
            if (px < r.left - 30 * k || px > r.right + 30 * k || py < r.top - 4 * k || py > r.bottom + 4 * k) continue;
            if (!best || r.height <= best.r.height) best = { r, el };
        }

        if (!best || best.r.height <= 0) return null;
        const { r, el } = best;
        const words = el.matches('figure') ? el.querySelector('figcaption')?.textContent || el.querySelector('img')?.alt || 'Picture'
            : el.matches('tr') ? [...el.cells].map((c) => c.textContent.trim()).join(' · ') : el.textContent;

        return { rect: [(r.left - base.left) / k, (r.top - base.top) / k, r.width / k, r.height / k].map((v) => Math.round(v * UNITS)), text: words.replace(/\s+/g, ' ').trim() };
    }

    /** Forget everything (a new recording or another lesson). */
    clear() {
        this.sheet.replaceChildren();
        this.made.clear();
        this.shown = '';
    }

    destroy() {
        this.window.remove();
        this.canvas.classList.remove('board-ink');
    }
}

/** Pictures become part of the lesson file, so a replay needs nothing else and works without internet. */
export async function carryPictures(html, load = fetch) {
    const doc = new DOMParser().parseFromString(`<body>${html}</body>`, 'text/html');
    await Promise.all([...doc.querySelectorAll('img')].map(async (img) => {
        const src = img.getAttribute('src') || '';
        if (src.startsWith('data:')) return;
        try {
            const res = await load(src, { credentials: 'same-origin' });
            if (!res.ok) throw new Error(String(res.status));
            img.setAttribute('src', await shrinkPicture(await res.blob()));
        } catch {
            img.replaceWith(`[Picture: ${img.alt || 'could not be loaded'}]`);
        }
    }));

    return doc.body.innerHTML;
}

/** A picture as a data: address, at most 1400 pixels on its longest side. */
export async function shrinkPicture(blob, longest = 1400) {
    const url = URL.createObjectURL(blob);
    try {
        const img = new Image();
        img.src = url;
        await img.decode();
        const k = Math.min(1, longest / Math.max(img.naturalWidth, img.naturalHeight, 1));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(img.naturalWidth * k));
        canvas.height = Math.max(1, Math.round(img.naturalHeight * k));
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        const png = canvas.toDataURL('image/png');
        const jpg = canvas.toDataURL('image/jpeg', 0.86);

        return png.length <= jpg.length ? png : jpg;
    } finally {
        URL.revokeObjectURL(url);
    }
}
