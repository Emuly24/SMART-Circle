/**
 * What makes the pages feel alive: paths and words that light up as the reader reaches them, headings that draw their line,
 * cards that answer a finger or a pointer, and skies that rest when nobody sees them. Everything is complete without it,
 * and nothing here runs with "Less movement". Styles: "The living site" in app.css.
 */
(function () {
    'use strict';
    const root = document.documentElement;
    const still = () => root.dataset.motion === 'reduce' || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (still() || !('IntersectionObserver' in window)) return;
    const all = (what) => [...document.querySelectorAll(what)];
    // During a test, a quiz or a lesson nothing may pull the eyes away.
    const calm = /^\/(assessments\/\d|apply\/quiz|quick5(\/|$)|lessons\/\d)/.test(document.body.dataset.path || '');

    // ----- Skies stop while they are out of sight, and stay still on very small phones or with data saving -----
    if ((navigator.deviceMemory || 4) <= 1 || navigator.connection?.saveData) root.classList.add('is-resting');
    const skies = new IntersectionObserver((seen) => seen.forEach((s) => s.target.classList.toggle('is-away', !s.isIntersecting)));
    all('.hero, .passage, .section--vision, .site-footer, .greet, .aurora').forEach((s) => skies.observe(s));

    // ----- Headings draw their line once -----
    const pen = new IntersectionObserver((seen) => seen.forEach((s) => {
        if (!s.isIntersecting) return;
        s.target.classList.add('is-drawn');
        pen.unobserve(s.target);
    }), { rootMargin: '0px 0px -12% 0px' });
    all('.site-main h2').forEach((h) => pen.observe(h));

    // ----- Paths: [data-walk="what is on the path"]. Words: [data-read] light up as they are read. -----
    const walks = all('[data-walk]').map((path) => ({ path, items: [...path.querySelectorAll(path.dataset.walk)] })).filter((w) => w.items.length > 0);
    const reads = all('[data-read]');
    const share = (v) => String(Math.max(0, Math.min(1, v)));
    let planned = false;
    const look = () => {
        planned = false;
        const line = window.innerHeight * 0.62;
        // At the bottom of the page nothing can come higher, so everything counts as reached.
        const end = window.innerHeight + window.scrollY >= root.scrollHeight - 4;
        // First every measurement, then every change: the browser lays the page out only once.
        const plans = walks.map((w) => ({ w, area: w.path.getBoundingClientRect(), tops: w.items.map((i) => i.getBoundingClientRect().top) }));
        const words = reads.map((r) => r.getBoundingClientRect());
        plans.forEach(({ w, area, tops }) => {
            w.path.style.setProperty('--walked', end ? '1' : share((line - area.top) / area.height));
            let here = null;
            w.items.forEach((item, i) => {
                // What was reached stays lit when the reader scrolls back.
                if (!end && tops[i] >= line) return;
                item.classList.add('is-reached');
                here = item;
            });
            w.items.forEach((item) => item.classList.toggle('is-here', item === here));
        });
        words.forEach((r, i) => reads[i].style.setProperty('--walked', end ? '1' : share((window.innerHeight * 0.9 - r.top) / (window.innerHeight * 0.4 + r.height))));
    };
    const plan = () => { if (!planned) { planned = true; requestAnimationFrame(look); } };
    if (walks.length + reads.length > 0) {
        walks.forEach((w) => (w.path.closest('.passage') || w.path).classList.add('is-walking'));
        look();
        window.addEventListener('scroll', plan, { passive: true });
        window.addEventListener('resize', plan);
        window.addEventListener('load', plan);
    }

    // ----- Cards: a light under the pointer; on a phone, the card in the middle of the screen wakes up -----
    const CARDS = '.site-main :is(.tile, .card, .step, .subject-card, .value, .stat-tile)';
    if (!calm && window.matchMedia('(hover: hover)').matches) {
        let lit = null;
        document.addEventListener('pointermove', (e) => {
            const card = e.target instanceof Element ? e.target.closest(CARDS) : null;
            if (lit !== card) {
                lit?.classList.remove('has-light');
                // A card with a picture or colours of its own keeps them.
                lit = card !== null && window.getComputedStyle(card).backgroundImage === 'none' ? card : null;
                lit?.classList.add('has-light');
            }
            if (lit === null) return;
            const r = lit.getBoundingClientRect();
            lit.style.setProperty('--mx', `${Math.round(e.clientX - r.left)}px`);
            lit.style.setProperty('--my', `${Math.round(e.clientY - r.top)}px`);
        }, { passive: true });
    } else if (!calm) {
        const middle = new IntersectionObserver((seen) => seen.forEach((s) => s.target.classList.toggle('is-awake', s.isIntersecting)), { rootMargin: '-46% 0px -46% 0px' });
        all('.site-main :is(a.tile, a.card, .step, .subject-card, .value, a.stat-tile)').forEach((c) => middle.observe(c));
    }

    // ----- A ring of light where the finger touches, and sparks for a right answer -----
    const flash = (name, x, y, ms) => {
        const light = document.createElement('i');
        light.className = name;
        light.setAttribute('aria-hidden', 'true');
        light.style.left = `${x}px`;
        light.style.top = `${y}px`;
        // In an open dialog the page lies underneath, so the light goes into the dialog.
        ([...document.querySelectorAll('dialog[open]')].pop() || document.body).append(light);
        window.setTimeout(() => light.remove(), ms);
        return light;
    };
    document.addEventListener('pointerdown', (e) => {
        if (still() || e.button !== 0 || !(e.target instanceof Element)) return;
        if (e.target.closest('a, button, summary, label, [role="button"]') && !e.target.closest('canvas, [disabled], .board')) flash('tap-light', e.clientX, e.clientY, 600);
    }, { passive: true });
    document.addEventListener('sc:right', (e) => {
        if (still() || !(e.target instanceof Element)) return;
        const r = e.target.getBoundingClientRect();
        for (let i = 0; i < 10; i += 1) {
            const s = flash('spark', r.left + r.width / 2, r.top + r.height / 2, 900);
            s.style.setProperty('--sx', `${Math.round(Math.cos(i * 0.628) * (60 + (i % 3) * 26))}px`);
            s.style.setProperty('--sy', `${Math.round(Math.sin(i * 0.628) * (44 + (i % 3) * 20))}px`);
        }
    });
})();
