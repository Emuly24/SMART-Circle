// Site-wide: the phone menu and the display theme switch.
(() => {
    const root = document.documentElement;

    // ----- Phone menu -----
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.getElementById('site-nav');
    if (toggle && nav) {
        const setOpen = (open) => {
            toggle.setAttribute('aria-expanded', String(open));
            nav.classList.toggle('is-open', open);
        };
        toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
    }

    // ----- Logging in: come back to the same part of the page (#section), which only the browser knows -----
    const anchor = document.querySelector('[data-page-anchor]');
    if (anchor) anchor.value = window.location.hash;

    // ----- Theme switch -----
    const meta = document.querySelector('meta[name="theme-color"]');
    const colours = { light: '#1D4E89', comfort: '#3B4A5C', dark: '#0C121A' };
    const current = () => root.getAttribute('data-theme') || 'auto';
    const apply = (choice) => {
        if (choice === 'auto') {
            root.removeAttribute('data-theme');
        } else {
            root.setAttribute('data-theme', choice);
        }
        try {
            if (choice === 'auto') window.localStorage.removeItem('sc-theme');
            else window.localStorage.setItem('sc-theme', choice);
        } catch (e) { /* not saved, still applied for this page */ }
        sync();
    };
    const still = document.querySelector('[data-less-motion]');
    if (still) {
        still.checked = root.dataset.motion === 'reduce';
        still.addEventListener('change', () => {
            if (still.checked) root.dataset.motion = 'reduce';
            else delete root.dataset.motion;
            try { window.localStorage.setItem('sc-board-still', still.checked ? '1' : '0'); } catch (e) { /* until the page closes */ }
        });
    }
    const sync = () => {
        const choice = current();
        document.querySelectorAll('[data-theme-choice]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.themeChoice === choice)));
        const dark = choice === 'dark' || (choice === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        if (meta) meta.setAttribute('content', dark ? colours.dark : (choice === 'comfort' ? colours.comfort : colours.light));
    };
    document.querySelectorAll('[data-theme-choice]').forEach((b) => b.addEventListener('click', () => apply(b.dataset.themeChoice)));
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener?.('change', sync);
    sync();

    // ----- Gentle entrance: cards ease in as they scroll into view -----
    const calm = root.dataset.motion === 'reduce' || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    if (!calm && 'IntersectionObserver' in window && !root.hasAttribute('data-theme-fixed')) {
        const items = document.querySelectorAll('.site-main .tile, .site-main .section-card, .site-main .student-row, .site-main .inbox-row, .site-main .card, .site-main .subject-card, .site-main .step, .site-main .value, .site-main .stat-tile');
        if (items.length > 0) {
            root.classList.add('js-reveal');
            let works = false;
            const io = new IntersectionObserver((entries) => {
                works = true;
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '0px 0px -5% 0px' });
            items.forEach((item, i) => { item.classList.add('reveal-item', `reveal-item--${i % 5}`); io.observe(item); });
            // Never leave anything hidden when the observer does not fire; printing has its own rule in the stylesheet.
            window.setTimeout(() => { if (!works) items.forEach((item) => item.classList.add('is-visible')); }, 2500);
        }
    }

    // ----- Numbers on a dashboard count up once; the real number is there from the start for everyone who reads it -----
    if (!calm && document.body.dataset.path === '/dashboard') {
        document.querySelectorAll('.stat-tile__n').forEach((n) => {
            const to = /^\d{1,5}$/.test(n.textContent.trim()) ? Number(n.textContent) : 0;
            if (to < 5) return;
            const t0 = performance.now();
            const step = (t) => {
                const p = Math.min(1, Math.max(0, (t - t0) / 500));
                n.textContent = String(p === 1 ? to : Math.round(to * (0.6 + 0.4 * (1 - (1 - p) ** 3))));
                if (p < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        });
    }

    // ----- A form on its way: its button says "Sending…", and a second tap does nothing -----
    // Heard last (on window), so a question that was answered with No, or a page that sends by itself, is left alone.
    const sending = new Map();
    const settle = (form) => {
        const was = sending.get(form);
        if (!was) return;
        sending.delete(form);
        clearTimeout(was.timer);
        form.removeAttribute('aria-busy');
        if (!was.button) return;
        was.button.classList.remove('is-sending');
        was.button.removeAttribute('aria-disabled');
        was.button.style.minWidth = '';
        if (was.inside) was.button.replaceChildren(...was.inside);
    };
    window.addEventListener('submit', (e) => {
        const form = e.target;
        const button = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
        if (e.defaultPrevented || ((button && button.getAttribute('formmethod')) || form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
        if (sending.has(form)) { e.preventDefault(); return; }
        const files = [...form.querySelectorAll('input[type="file"]')].some((f) => f.files.length > 0);
        // If no new page comes (a file to save, or the sending was stopped), the button is given back.
        const was = { button, inside: null, timer: setTimeout(() => settle(form), files ? 180000 : 30000) };
        sending.set(form, was);
        form.setAttribute('aria-busy', 'true');
        if (!button) return;
        // Not "disabled": the browser would leave out which button was pressed.
        button.setAttribute('aria-disabled', 'true');
        if (!button.classList.contains('btn')) return;
        button.style.minWidth = `${button.offsetWidth}px`;
        was.inside = [...button.childNodes];
        const plain = button.classList.contains('btn--danger') || form.getAttribute('action') === '/logout';
        button.textContent = plain ? 'One moment…' : 'Sending…';
        button.classList.add('is-sending');
    });
    // Coming back with the browser's Back button: the form is ready again.
    window.addEventListener('pageshow', () => [...sending.keys()].forEach(settle));

    // ----- Logging out removes lessons saved for offline on this device -----
    document.querySelectorAll('form[action="/logout"]').forEach((form) => {
        form.addEventListener('submit', () => {
            try { localStorage.removeItem('sc-offline-index'); localStorage.removeItem('sc-pages'); localStorage.removeItem('sc-user'); localStorage.removeItem('sc-sketch-draft'); } catch (e) { /* private mode */ }
            // Writing that is safe on the site leaves this device; what is only here waits for the same person.
            try {
                Object.keys(localStorage).filter((k) => /^sc-writing:\d+$/.test(k)).forEach((k) => {
                    const w = JSON.parse(localStorage.getItem(k));
                    Object.values(w.drafts || {}).forEach((d) => { if (d.sent >= d.edited) { delete w.drafts[d.uid]; } });
                    if (Object.keys(w.drafts || {}).length === 0) { localStorage.removeItem(k); } else { localStorage.setItem(k, JSON.stringify(w)); }
                });
            } catch (e) { /* private mode */ }
            if ('caches' in window) { caches.delete('sc-offline-v1'); caches.delete('sc-pages-v1'); }
            if ('indexedDB' in window) { indexedDB.deleteDatabase('sc-outbox'); }
        });
    });

    // ----- ← Back: return to the previous page when it was on this site -----
    document.querySelectorAll('[data-back]').forEach((link) => {
        link.addEventListener('click', (e) => {
            let sameSite = false;
            try { sameSite = document.referrer !== '' && new URL(document.referrer).origin === location.origin; } catch (err) { /* no referrer */ }
            if (sameSite && history.length > 1) {
                e.preventDefault();
                history.back();
            }
        });
    });

    // ----- Reading progress: the bar at the top fills as you scroll down -----
    const bar = document.querySelector('.scroll-progress__bar');
    if (bar) {
        let queued = false;
        const update = () => {
            queued = false;
            const max = document.documentElement.scrollHeight - window.innerHeight;
            const share = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
            bar.style.transform = `scaleX(${share})`;
            bar.parentElement.classList.toggle('is-visible', max > 40);
        };
        const queue = () => { if (!queued) { queued = true; requestAnimationFrame(update); } };
        window.addEventListener('scroll', queue, { passive: true });
        window.addEventListener('resize', queue);
        window.addEventListener('load', queue);
        update();
    }
})();
