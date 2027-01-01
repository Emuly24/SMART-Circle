/* The Explore window: adds this page's own headings, keeps the focus inside, and asks once, quietly, at the end of a page. */
(() => {
    const box = document.getElementById('explore');
    const open = document.querySelector('.explore__open');
    const ask = document.querySelector('.explore__ask');
    if (!box || !open || typeof box.showModal !== 'function') return;
    const KEY = 'sc-explore';
    const path = location.pathname;
    const seen = () => { try { return JSON.parse(localStorage.getItem(KEY)) || {}; } catch (e) { return {}; } };
    const keep = () => {
        const all = Object.fromEntries(Object.entries(seen()).filter(([, t]) => Date.now() - t < 86400000));
        all[path] = Date.now();
        try { localStorage.setItem(KEY, JSON.stringify(all)); } catch (e) { /* asked again on the next visit */ }
    };

    // ----- This page's headings -----
    const list = box.querySelector('.explore__here ul');
    let n = 0;
    document.querySelectorAll('main h2').forEach((h) => {
        const part = h.closest('a, dialog, details, [hidden], .home-card, .sr-only');
        const text = h.textContent.trim();
        if (part || text === '' || n >= 6 || h.offsetParent === null) return;
        const target = h.id || h.closest('section[id], div[id], form[id]')?.id || (h.id = `part-${n + 1}`);
        if (list.querySelector(`a[href="#${CSS.escape(target)}"]`)) return;
        const a = document.createElement('a');
        a.href = `#${target}`;
        const strong = document.createElement('strong');
        strong.textContent = text;
        a.append(strong);
        const about = h.nextElementSibling?.matches('p') ? h.nextElementSibling.textContent.trim().split(/(?<=[.!?])\s/)[0] : '';
        if (about !== '' && about.length <= 110) { const s = document.createElement('span'); s.textContent = about; a.append(s); }
        const li = document.createElement('li');
        li.append(a);
        list.append(li);
        n += 1;
    });
    box.querySelector('.explore__here').hidden = n < 2;

    // ----- Opening and closing: a real dialog, so the browser keeps the focus inside and Esc closes it -----
    const show = (e) => { e?.preventDefault(); if (ask) ask.hidden = true; if (!box.open) box.showModal(); };
    open.addEventListener('click', show);
    box.addEventListener('close', () => { keep(); open.focus({ preventScroll: true }); });
    box.addEventListener('click', (e) => {
        if (e.target === box) { box.close(); return; } // outside the window
        const a = e.target.closest('a');
        if (a?.matches('.explore-sheet__close')) { e.preventDefault(); box.close(); } else if (a?.getAttribute('href').startsWith('#')) { box.close(); }
    });
    if (location.hash === '#explore') { history.replaceState(null, '', path + location.search); show(); }

    // ----- The quiet question, when someone has read to the end; not again on this page for a day -----
    const quiet = seen()[path];
    if (ask && !(quiet && Date.now() - quiet < 86400000)) {
        const end = document.querySelector('.site-footer');
        const began = Date.now();
        const look = new IntersectionObserver((es) => {
            if (!es.some((x) => x.isIntersecting) || Date.now() - began < 8000 || box.open) return;
            look.disconnect();
            ask.hidden = false;
        });
        look.observe(end);
        ask.querySelector('button').addEventListener('click', () => { ask.hidden = true; keep(); });
        ask.querySelector('span').addEventListener('click', show);
    }
})();
