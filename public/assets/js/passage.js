/** The passage on the philosophy page: lines light up as the reader reaches them, and the path follows. */
(function () {
    'use strict';
    const box = document.querySelector('.js-passage');
    if (!box || document.documentElement.getAttribute('data-motion') === 'reduce' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const path = box.querySelector('.passage__verses');
    const verses = [...box.querySelectorAll('.verse')];
    let planned = false;
    const look = () => {
        planned = false;
        const line = window.innerHeight * 0.62;
        const area = path.getBoundingClientRect();
        // At the bottom of the page nothing can come higher, so everything counts as reached.
        const end = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
        path.style.setProperty('--walked', String(end ? 1 : Math.max(0, Math.min(1, (line - area.top) / area.height))));
        let here = null;
        verses.forEach((v) => {
            const reached = end || v.getBoundingClientRect().top < line;
            // A line that was reached stays lit when the reader scrolls back.
            if (reached) {
                v.classList.add('is-reached');
                here = v;
            }
        });
        verses.forEach((v) => v.classList.toggle('is-here', v === here));
    };
    const plan = () => {
        if (planned) return;
        planned = true;
        requestAnimationFrame(look);
    };
    box.classList.add('is-walking');
    look();
    window.addEventListener('scroll', plan, { passive: true });
    window.addEventListener('resize', plan);
})();
