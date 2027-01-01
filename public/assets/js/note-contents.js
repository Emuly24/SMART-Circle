// Table of contents: open beside the notes on wide screens, closed on phones, and it marks where you are.
(() => {
    const box = document.querySelector('[data-note-toc]');
    if (!box) return;
    const wide = window.matchMedia('(min-width: 1100px)');
    const fit = () => { box.open = wide.matches; };
    wide.addEventListener('change', fit);
    fit();

    const links = new Map([...box.querySelectorAll('a')].map((a) => [a.hash.slice(1), a]));
    const mark = (id) => links.forEach((a, key) => { if (key === id) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
    const heads = [...links.keys()].map((id) => document.getElementById(id)).filter(Boolean);
    if ('IntersectionObserver' in window) {
        const above = () => {
            const passed = heads.filter((h) => h.getBoundingClientRect().top < 140);
            mark((passed[passed.length - 1] || heads[0])?.id);
        };
        const watch = new IntersectionObserver(above, { rootMargin: '-100px 0px -60% 0px' });
        heads.forEach((h) => watch.observe(h));
        above();
    }
    box.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link) return;
        const head = document.getElementById(link.hash.slice(1));
        if (!wide.matches) box.open = false; // the page moves up first, then goes to the heading
        if (head) setTimeout(() => head.focus({ preventScroll: true }), 0);
    });
})();
