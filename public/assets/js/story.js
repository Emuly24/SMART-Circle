/*
 * The story on /tour and /join. Scenes play once when they come into view, and the same scenes play as a film.
 * All movement is CSS, and the film is a clock over it. Without this script the pages show every scene, finished.
 * Where the animated films are on the server, the pages offer those instead, and this script only starts the next part.
 */
const FULL = 1, SHORT = .5;

/** [{key, short, k, ms}] from the page's list; a star means the short form. Long texts stay longer. */
export function plan(sequence, scenes, reel = false) {
    return sequence.trim().split(/\s+/).map((word) => {
        const short = word.endsWith('*'), key = short ? word.slice(0, -1) : word, s = scenes[key];
        if (!s) return null;
        if (s.seconds) return { key, short: false, k: .8, ms: s.seconds * 1000 };
        if (short) return { key, short, k: reel ? .58 : SHORT, ms: reel ? 3500 : 2500 };
        return { key, short, k: FULL, ms: Math.round(Math.max(6000, 1200 + s.words * 290) / 100) * 100 };
    }).filter(Boolean);
}

/** Which step plays at this moment. */
export function at(steps, ms) {
    let start = 0;
    for (let i = 0; i < steps.length; i++) {
        if (ms < start + steps[i].ms || i === steps.length - 1) return { i, start, inside: Math.min(ms - start, steps[i].ms) };
        start += steps[i].ms;
    }
    return { i: 0, start: 0, inside: 0 };
}

if (typeof document !== 'undefined') {
    const story = document.querySelector('.js-story');
    if (story) start(story);
    // The animated film: only one part speaks at a time, and the next part follows by itself.
    const parts = [...document.querySelectorAll('.js-films .js-video')];
    parts.forEach((v, i) => {
        v.addEventListener('play', () => parts.forEach((o) => { if (o !== v) o.pause(); }));
        v.addEventListener('ended', () => {
            const next = parts[i + 1];
            if (!next) return;
            const full = document.fullscreenElement === v ? document.exitFullscreen() : Promise.resolve();
            full.catch(() => {}).then(() => { next.scrollIntoView({ block: 'center' }); return next.play(); }).catch(() => {});
        });
    });
}

function start(story) {
    const root = document.documentElement;
    const calm = () => root.dataset.motion === 'reduce' || matchMedia('(prefers-reduced-motion: reduce)').matches;
    const moving = story.dataset.moving === '1';
    const frame = document.querySelector('.js-film-frame');
    const scenes = [...story.querySelectorAll('.scene')];

    if (moving && !calm() && !frame && 'IntersectionObserver' in window) {
        story.classList.add('is-moving');
        const seen = new IntersectionObserver((list) => list.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('is-live'); seen.unobserve(e.target); } }), { threshold: .35 });
        scenes.forEach((s) => seen.observe(s));
        const still = document.querySelector('.js-still');
        if (still) {
            still.hidden = false;
            still.addEventListener('click', () => still.setAttribute('aria-pressed', String(story.classList.toggle('is-still'))));
        }
    }
    if (!moving) return;

    const map = Object.fromEntries(scenes.map((s) => [s.dataset.scene, { el: s, seconds: Number(s.dataset.seconds || 0), words: (s.querySelector('.scene__what')?.textContent || '').trim().split(/\s+/).length }]));
    const steps = plan(story.dataset.sequence, map, Boolean(frame));
    const open = document.querySelector('.js-film-open');
    if (frame) {
        frame.hidden = false;
        const f = film(frame, {});
        if (calm()) f.pause(); else f.play();
    } else if (open) {
        open.hidden = false;
        open.addEventListener('click', () => film(document.body, { full: true, back: open }).play());
    }

    function film(parent, { full = false, back = null }) {
        const total = steps.reduce((n, s) => n + s.ms, 0);
        const ny = story.closest('[lang]')?.lang === 'ny';
        const box = document.createElement('div');
        box.className = 'film is-moving' + (full ? ' film--full' : '');
        box.setAttribute('role', full ? 'dialog' : 'group');
        box.setAttribute('aria-label', ny ? 'Kanema' : 'Film');
        if (full) box.setAttribute('aria-modal', 'true');
        box.append(make('div', 'film__line', '<i></i>'));
        const mark = new Image();
        mark.src = '/assets/brand/logo-mark-dark.svg'; mark.alt = ''; mark.className = 'film__mark';
        const title = make('p', 'film__title');
        const view = make('div', 'film__view');
        view.style.minHeight = '0';
        box.append(mark, title, view);

        let now = 0, shown = -1, playing = false, last = 0, ask = 0;
        const names = Object.fromEntries([...document.querySelectorAll('.tale__chapter')].map((c) => [c.id, c.querySelector('h2').textContent]));

        function show(i) {
            if (i === shown) return;
            shown = i;
            const step = steps[i], copy = map[step.key].el.cloneNode(true);
            copy.removeAttribute('id');
            copy.classList.add('is-live');
            copy.classList.toggle('is-short', step.short || step.ms < 4000);
            copy.style.setProperty('--k', step.k);
            const text = copy.querySelector('.scene__what');
            if (step.short && text && copy.dataset.short) text.textContent = copy.dataset.short;
            view.replaceChildren(copy);
            title.textContent = step.short ? 'SMART Circle' : names[copy.dataset.chapter] || 'SMART Circle';
            if (chapters && !step.short) chapters.value = copy.dataset.chapter;
        }

        /** The picture at a moment, always the same. */
        function seek(ms) {
            now = Math.max(0, Math.min(ms, total));
            const p = at(steps, now);
            show(p.i);
            box.style.setProperty('--done', String(now / total));
            view.getAnimations({ subtree: true }).forEach((a) => { a.pause(); a.currentTime = p.inside; });
        }

        function tick(t) {
            if (!playing) return;
            now += Math.min(t - last, 250);
            last = t;
            const p = at(steps, now);
            show(p.i);
            box.style.setProperty('--done', String(Math.min(1, now / total)));
            if (now >= total) { pause(); return; }
            ask = requestAnimationFrame(tick);
        }
        function play() {
            if (now >= total) { now = 0; shown = -1; }
            playing = true;
            box.classList.remove('is-still');
            view.getAnimations({ subtree: true }).forEach((a) => a.play());
            last = performance.now();
            ask = requestAnimationFrame(tick);
            label();
        }
        function pause() {
            playing = false;
            cancelAnimationFrame(ask);
            if (shown < 0) seek(at(steps, now).start + steps[0].ms - 1);
            view.getAnimations({ subtree: true }).forEach((a) => a.pause());
            label();
        }
        function jump(i) {
            const was = playing;
            pause();
            now = steps.slice(0, Math.max(0, Math.min(i, steps.length - 1))).reduce((n, s) => n + s.ms, 0);
            shown = -1;
            if (was) play(); else seek(now + steps[at(steps, now).i].ms - 1);
        }
        function close() {
            pause();
            box.remove();
            removeEventListener('keydown', keys);
            document.body.classList.remove('no-scroll');
            back?.focus();
        }
        function keys(e) {
            if (e.key === 'Escape' && full) close();
            else if (e.target.tagName === 'SELECT' || (!full && !box.contains(e.target))) return;
            else if (e.key === 'ArrowRight') jump(shown + 1);
            else if (e.key === 'ArrowLeft') jump(shown - 1);
            else if (e.key === ' ' && e.target.tagName !== 'BUTTON') { e.preventDefault(); if (playing) pause(); else play(); }
            else if (e.key === 'Tab' && full) {
                const all = [...box.querySelectorAll('button, select, a[href]')], first = all[0], end = all[all.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); end.focus(); } else if (!e.shiftKey && document.activeElement === end) { e.preventDefault(); first.focus(); }
            }
        }

        let chapters = null, main = null;
        function label() {
            if (!main) return;
            main.textContent = playing ? '❚❚' : '▶';
            main.setAttribute('aria-label', playing ? (ny ? 'Imitsani' : 'Pause') : (ny ? 'Yambani' : 'Play'));
        }
        const bar = make('div', 'film__bar');
        const button = (text, name, run) => { const b = make('button'); b.type = 'button'; b.textContent = text; b.setAttribute('aria-label', name); b.addEventListener('click', run); bar.append(b); return b; };
        button('‹', ny ? 'Chakumbuyo' : 'Back one scene', () => jump(shown - 1));
        main = button('▶', 'Play', () => { if (playing) pause(); else play(); });
        button('›', ny ? 'Chotsatira' : 'Next scene', () => jump(shown + 1));
        if (Object.keys(names).length > 0) {
            chapters = make('select');
            chapters.setAttribute('aria-label', ny ? 'Mitu' : 'Chapters');
            Object.entries(names).forEach(([id, name]) => chapters.append(new Option(name, id)));
            chapters.addEventListener('change', () => jump(steps.findIndex((s) => !s.short && map[s.key].el.dataset.chapter === chapters.value)));
            bar.append(chapters);
        } else bar.append(make('span', 'film__gap'));
        const words = button('CC', ny ? 'Mawu' : 'Words', () => words.setAttribute('aria-pressed', String(!box.classList.toggle('no-words'))));
        words.setAttribute('aria-pressed', 'true');
        box.append(bar);
        addEventListener('keydown', keys);
        if (full) {
            const x = make('button', 'film__close');
            x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', ny ? 'Tsekani' : 'Close');
            x.addEventListener('click', close);
            box.append(x);
            document.body.classList.add('no-scroll');
        }
        document.addEventListener('visibilitychange', () => { if (document.hidden && playing) pause(); });
        parent.append(box);
        if (full) main.focus();

        return { play, pause, seek, close, total, steps };
    }
}

function make(tag, name = '', html = '') {
    const el = document.createElement(tag);
    if (name) el.className = name;
    if (html) el.innerHTML = html;
    return el;
}
