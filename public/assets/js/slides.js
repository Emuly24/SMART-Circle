/**
 * Slides one at a time, point by point, like a flip chart. Without this script the slides stand one under another.
 * Keys: arrows, space, Page up/down, Home, End, F for full screen. Swipe or tap on a touch screen; tap a picture to see it large.
 */
import { askAbout } from '/assets/js/ask.js';
import { pointsOf } from '/assets/js/slide-points.js';

const deck = document.querySelector('[data-deck]');
const KEEP = 'sc-slides-all';

if (deck) {
    const slides = [...deck.querySelectorAll('.slide')];
    const stage = deck.querySelector('.deck__stage');
    const $ = (name) => document.querySelector(`[data-deck-${name}]`);
    const points = slides.map((s) => pointsOf(s.querySelector('.slide__in')));
    let at = 0;
    let shown = 1;          // points shown on this slide

    deck.classList.add('is-live');
    deck.querySelector('.deck__bar').hidden = false;
    const all = $('all');
    try { all.checked = localStorage.getItem(KEEP) === '1'; } catch { /* private window */ }

    const show = (focus = false, first = false) => {
        slides.forEach((s, i) => { s.hidden = i !== at; });
        const list = points[at];
        const upTo = all.checked ? list.length : Math.min(shown, list.length);
        list.forEach((p, i) => p.classList.toggle('is-waiting', i >= upTo));
        // The frame around a calculation waits for its first step.
        slides[at].querySelectorAll('.note-calc').forEach((c) => c.classList.toggle('is-waiting', c.firstElementChild?.classList.contains('is-waiting') ?? false));
        const last = at === slides.length - 1 && upTo >= list.length;
        $('at').textContent = `Slide ${at + 1} of ${slides.length}${!all.checked && list.length > 1 ? ` · point ${Math.max(1, upTo)} of ${list.length}` : ''}`;
        $('back').disabled = at === 0 && (all.checked || shown <= 1);
        $('next').disabled = last;
        $('next').textContent = last ? 'The end' : upTo < list.length ? 'Next point' : 'Next slide';
        const notes = $('notes');
        if (notes) notes.href = `${notes.dataset.deckNotes}#block-${slides[at].dataset.block}`;
        // Not while the page opens: the browser would jump past the title.
        if (!first) history.replaceState(null, '', `#slide-${at + 1}`);
        fit();
        // A point further down than the screen comes into view.
        if (upTo > 1) list[upTo - 1]?.scrollIntoView({ block: 'nearest' });
        if (focus) slides[at].focus({ preventScroll: true });
    };

    /** Smaller letters when a slide is full; below a readable size it scrolls instead. */
    function fit() {
        const s = slides[at];
        const inner = s.querySelector('.slide__in');
        for (let k = 1; k > 0.62; k -= 0.06) {
            s.style.setProperty('--fit', k.toFixed(2));
            if (inner.scrollHeight <= s.clientHeight + 1) break;
        }
    }

    const go = (slide, points_ = 1) => {
        at = Math.max(0, Math.min(slides.length - 1, slide));
        shown = points_;
        show(true);
    };
    const next = () => {
        if (!all.checked && shown < points[at].length) {
            shown++;
            show();
        } else if (at < slides.length - 1) go(at + 1);
    };
    const back = () => {
        if (!all.checked && shown > 1) {
            shown = Math.min(shown, points[at].length) - 1;
            show();
        } else if (at > 0) go(at - 1, Infinity);
    };

    $('next').addEventListener('click', next);
    $('back').addEventListener('click', back);
    all.addEventListener('change', () => {
        try { localStorage.setItem(KEEP, all.checked ? '1' : '0'); } catch { /* private window */ }
        show();
    });

    const isFull = () => document.fullscreenElement === deck || deck.classList.contains('is-full');
    const full = async () => {
        if (isFull()) {
            deck.classList.remove('is-full');
            if (document.fullscreenElement) await document.exitFullscreen();
        } else {
            deck.classList.add('is-full');      // also where a phone does not allow real full screen
            await deck.requestFullscreen?.().catch(() => {});
        }
        document.body.classList.toggle('has-full-deck', isFull());
        fit();
    };
    $('full').addEventListener('click', full);
    document.addEventListener('fullscreenchange', () => {
        if (!document.fullscreenElement) {
            deck.classList.remove('is-full');
            document.body.classList.remove('has-full-deck');
        }
        fit();
    });
    new ResizeObserver(fit).observe(stage);
    document.fonts?.ready.then(fit);
    deck.querySelectorAll('img').forEach((i) => i.addEventListener('load', fit));

    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey || e.target.closest('input:not([type=checkbox]), textarea, select, dialog, summary')) return;
        const press = e.target.closest('button, a');
        const act = {
            ArrowRight: next, PageDown: next, ArrowDown: isFull() ? next : null, ' ': press ? null : next,
            ArrowLeft: back, PageUp: back, ArrowUp: isFull() ? back : null,
            Home: () => go(0), End: () => go(slides.length - 1, Infinity), f: full, F: full, Escape: isFull() ? full : null,
        }[e.key];
        if (!act) return;
        e.preventDefault();
        act();
    });

    let from = null;
    stage.addEventListener('pointerdown', (e) => { from = [e.clientX, e.clientY]; });
    stage.addEventListener('pointerup', (e) => {
        if (!from || e.button) return;
        const [dx, dy] = [e.clientX - from[0], e.clientY - from[1]];
        from = null;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) {
            if (!String(getSelection())) (dx < 0 ? next : back)();
        } else if (Math.hypot(dx, dy) < 8 && !e.target.closest('a, button, .note-figure')) next();
    });

    /* One picture, as large as the screen. */
    const large = document.createElement('dialog');
    large.className = 'slide-picture';
    large.addEventListener('click', () => large.close());
    deck.append(large);
    const enlarge = (img) => {
        const copy = new Image();
        copy.src = img.src;
        copy.alt = img.alt;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn btn--small';
        close.textContent = 'Close';
        large.replaceChildren(copy, close);
        large.showModal();
    };
    deck.querySelectorAll('.note-figure img').forEach((img) => {
        img.tabIndex = 0;
        img.setAttribute('role', 'button');
        img.title = 'See it large';
        img.addEventListener('click', () => enlarge(img));
        img.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            e.stopPropagation();
            enlarge(img);
        });
    });

    const ask = $('ask');
    if (ask && document.querySelector('#ask-dialog')) {
        ask.hidden = false;
        ask.addEventListener('click', () => {
            const s = slides[at];
            const words = (el) => el.textContent.replace(/\s+/g, ' ').trim();
            const now = points[at].filter((p) => !p.classList.contains('is-waiting')).pop();
            const section = words(s.querySelector('h2'));
            askAbout({ where: section, section, quote: (now && words(now)) || section, block: Number(s.dataset.block) });
        });
    }

    const wanted = () => Number(location.hash.match(/^#slide-(\d+)$/)?.[1] || 0);
    window.addEventListener('hashchange', () => { if (wanted()) go(wanted() - 1); });
    at = Math.max(0, Math.min(slides.length - 1, wanted() - 1));
    if (/^#edit-\d+$/.test(location.hash)) {
        // Back from saving a slide: show it, and leave its form where the writer was.
        const edit = document.querySelector(location.hash);
        at = Math.min(slides.length - 1, Number(location.hash.slice(6)) - 1);
        shown = Infinity;
        edit?.querySelector('details')?.setAttribute('open', '');
        edit?.scrollIntoView();
    }
    show(false, true);
}
