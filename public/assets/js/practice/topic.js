/* The practice page of a topic (and its preview for tutors): answer boxes, practicals kept on the device, the playground. */
import { LATER_MS, change, due, load } from '../english/store.js';
import { enhance } from './item.js';
import { collect, key, playground } from './play.js';

const page = document.querySelector('.practice-page');
const play = page.querySelector('.js-play');
// Read the questions first: afterwards they hold answer boxes.
const pool = play ? collect(page) : null;
const topic = page.dataset.practice;

page.querySelectorAll('.pitem[data-item]').forEach((a) => enhance(a, { again: true }));
if (play) playground(play, { pool: () => pool, canSave: page.dataset.canSave === '1' }).open();

/* ---------- Practicals ---------- */

page.querySelectorAll('[data-practical]').forEach((box) => {
    const fields = [...box.querySelectorAll('td input, textarea')];
    const print = box.querySelector('.js-print-practical');
    print.hidden = false;
    print.addEventListener('click', () => {
        document.body.classList.add('prints-practical');
        box.classList.add('is-printing');
        window.addEventListener('afterprint', () => { document.body.classList.remove('prints-practical'); box.classList.remove('is-printing'); }, { once: true });
        window.print();
    });
    if (box.dataset.practical === 'preview') return;
    const name = `sc-practical:${document.querySelector('meta[name="user-ref"]')?.content || 'guest'}:${box.dataset.practical}`;
    try { (JSON.parse(localStorage.getItem(name) || '[]')).forEach((v, i) => { if (fields[i]) fields[i].value = v; }); } catch { /* nothing kept */ }
    let timer = 0;
    box.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            const kept = box.querySelector('.js-kept');
            try { localStorage.setItem(name, JSON.stringify(fields.map((f) => f.value))); kept.textContent = 'Kept on this device ✓'; } catch { kept.textContent = 'This device is full or private, so it is not kept. Print it, or copy it into your book.'; }
        }, 400);
    });
});

/* ---------- "Practise now?" after about 20 questions or words were read ---------- */

const card = document.querySelector('.js-practise-card');
if (card && topic && 'IntersectionObserver' in window) {
    const offer = () => {
        const s = load('practice');
        const show = due(s) && !play.contains(document.activeElement) && !play.querySelector('.play-stage');
        if (show) card.querySelector('.js-practise-words').textContent = `You have read ${s.since} questions and words since you last practised. A short round now will help you keep them.`;
        card.hidden = !show;
    };
    const seen = new Set(load(key(topic)).seen ?? []);
    const timers = new Map();
    const watch = new IntersectionObserver((list) => list.forEach(({ target, isIntersecting }) => {
        clearTimeout(timers.get(target));
        if (!isIntersecting) return;
        timers.set(target, setTimeout(() => {
            if (document.hidden) return;
            watch.unobserve(target);
            const id = target.id || target.firstElementChild.textContent;
            if (seen.has(id)) return;
            seen.add(id);
            change(key(topic), (s) => { s.seen = [...seen].slice(0, 500); });
            change('practice', (s) => { s.since++; });
            offer();
        }, 2000));
    }), { threshold: 0.6 });
    page.querySelectorAll('.pitem[id], .pwords dl > div').forEach((n) => watch.observe(n));
    offer();
    setInterval(offer, 60000);
    card.querySelector('.js-practise-go').addEventListener('click', () => { card.hidden = true; });
    card.querySelector('.js-practise-later').addEventListener('click', () => { change('practice', (s) => { s.later = Date.now() + LATER_MS; }); offer(); });
}
