/**
 * The controls of the lesson player (partials/board_player.php): timeline with chapters and marks, captions, speed,
 * the speaker's bubble, full screen, the keyboard, and "Ask about this". The same on the lesson page, for reviewers and in the studio.
 */
import { captionAt, chapterAt, chaptersOf, marksOf } from './chapters.js';
import { formatTime } from './player.js';

const $ = (id) => document.getElementById(id);
const RATES = ['0.75', '1', '1.25', '1.5', '2'];
const recall = (key) => {
    try {
        return localStorage.getItem(`sc-player-${key}`);
    } catch {
        return null;
    }
};
const keep = (key, value) => {
    try {
        localStorage.setItem(`sc-player-${key}`, value);
    } catch {
        // Private mode: the choice lasts for this page only.
    }
};

export class PlayerUi {
    /** @param {{onAsk?: Function|null, onError?: Function, inView?: () => boolean}} options */
    constructor({ onAsk = null, onError = () => {}, inView = () => true } = {}) {
        this.root = $('player');
        this.stage = $('player-stage');
        this.player = null;
        this.onAsk = onAsk;
        this.onError = onError;
        this.inView = inView;
        this.onTime = () => {};
        this.onPause = () => {};
        this.chapters = [];
        this.captions = [];
        this.chapter = null;
        this.wire();
    }

    /** Shows a lesson. @param {{chapters?: object[], captions?: object[], asked?: object[], resume?: number}} extras */
    attach(player, { chapters = [], captions = [], asked = [], resume = 0 } = {}) {
        this.player = player;
        this.chapters = chapters.length ? chapters : player.lesson.chapters?.length ? player.lesson.chapters : chaptersOf(player.events, player.duration);
        this.captions = captions;
        this.asked = asked;
        this.chapter = null;
        this.unpick();
        for (const id of ['play', 'back-10', 'on-10', 'seek', 'ask-now']) if ($(id)) $(id).disabled = false;
        $('seek').max = String(Math.max(1, Math.round(player.duration)));
        $('seek').step = '100';
        this.drawMarks();
        this.listChapters();
        $('captions-toggle').hidden = captions.length === 0;
        this.showCaptions(captions.length > 0 && recall('captions') !== '0');
        this.setRate(recall('rate') || '1');
        player.onTick = (t, playing) => this.tick(t, playing);
        if (resume > 0 && resume < player.duration) {
            $('resume').textContent = `Continue from ${formatTime(resume)}`;
            $('resume').hidden = false;
            this.resumeAt = resume;
        }
        this.tick(player.time(), false);
    }

    tick(t, playing) {
        const { player } = this;
        const total = formatTime(player.duration);
        $('play-time').textContent = `${formatTime(t)} / ${total}`;
        const seek = $('seek');
        if (!this.dragging) seek.value = String(Math.round(t));
        seek.style.setProperty('--at', `${player.duration ? (t / player.duration) * 100 : 0}%`);
        seek.setAttribute('aria-valuetext', `${formatTime(t)} of ${total}`);
        if (this.wasPlaying !== playing) {
            this.wasPlaying = playing;
            const play = $('play');
            play.textContent = playing ? '❚❚' : '▶';
            play.setAttribute('aria-label', playing ? 'Pause' : 'Play');
            $('play-big').hidden = playing;
            this.root.classList.toggle('is-playing', playing);
            this.awake();
            if (playing) {
                $('resume').hidden = true;
                this.unpick();
            } else {
                this.onPause(t);
            }
        }
        const at = chapterAt(this.chapters, t);
        if (at !== this.chapter) {
            this.chapter = at;
            $('chapter-now').textContent = this.chapters[at]?.title || '';
            $('chapters-list').querySelectorAll('button').forEach((b, i) => (i === at ? b.setAttribute('aria-current', 'true') : b.removeAttribute('aria-current')));
        }
        if (this.captionsOn) {
            const cue = captionAt(this.captions, t);
            if (cue !== this.cue) {
                this.cue = cue;
                $('captions').textContent = cue?.text || '';
                $('captions').hidden = !cue;
            }
        }
        const bubble = $('speaker');
        if (bubble) {
            const level = playing ? player.speaking(t) : 0;
            bubble.hidden = !player.voices.length || (!playing && t === 0);
            bubble.classList.toggle('is-speaking', level > 0);
            bubble.style.setProperty('--level', String(level / 9));
        }
        this.onTime(t, playing);
    }

    async toggle() {
        const { player } = this;
        if (!player) return;
        if (player.playing) {
            player.pause();
            return;
        }
        try {
            await player.play();
        } catch (err) {
            this.onError(err);
        }
    }

    jump(by) {
        if (!this.player) return;
        this.go(this.player.time() + by);
        this.tip(by > 0 ? `+${by / 1000} s` : `−${-by / 1000} s`);
    }

    go(t) {
        if (!this.player) return;
        $('resume').hidden = true;
        this.unpick();
        this.player.seek(t);
        this.awake();
    }

    setRate(rate) {
        const value = RATES.includes(String(rate)) ? String(rate) : '1';
        $('speed').value = value;
        this.player?.setRate(Number(value));
        keep('rate', value);
    }

    stepRate(by) {
        const next = RATES[Math.max(0, Math.min(RATES.length - 1, RATES.indexOf($('speed').value) + by))];
        this.setRate(next);
        this.tip(`${next}×`);
    }

    showCaptions(on) {
        this.captionsOn = on;
        this.cue = undefined;
        $('captions-toggle').setAttribute('aria-pressed', String(on));
        if (!on) $('captions').hidden = true;
        else if (this.player) this.tick(this.player.time(), this.player.playing);
    }

    tip(text) {
        const tip = $('player-tip');
        tip.textContent = text;
        tip.classList.remove('is-shown');
        void tip.offsetWidth;       // starts the fade again
        tip.classList.add('is-shown');
    }

    /* ---------- The timeline ---------- */

    drawMarks() {
        const { player } = this;
        const NS = 'http://www.w3.org/2000/svg';
        const rect = (cls, x, w, y, h) => {
            const r = document.createElementNS(NS, 'rect');
            r.setAttribute('class', cls);
            Object.entries({ x, y, width: w, height: h }).forEach(([k, v]) => r.setAttribute(k, String(v)));
            return r;
        };
        const place = (t) => Math.round((t / Math.max(1, player.duration)) * 1000);
        $('track-marks').replaceChildren(
            ...marksOf(player.events, player.duration).map((m) => rect(`mark mark--${m.kind}`, m.from, m.to - m.from, { ink: 7, point: 4, add: 1, page: 1 }[m.kind], m.kind === 'ink' ? 5 : m.kind === 'point' ? 2.5 : 11)),
            ...this.chapters.slice(1).map((c) => rect('mark mark--chapter', place(c.t) - 1, 2, 0, 12)),
            ...(this.asked || []).map((q) => rect('mark mark--asked', Math.max(0, place(q.t) - 3), 6, 0, 3.5)),
        );
    }

    listChapters() {
        $('chapters').hidden = this.chapters.length === 0;
        $('chapters-count').textContent = `(${this.chapters.length})`;
        $('chapters-list').replaceChildren(...this.chapters.map((c) => {
            const li = document.createElement('li');
            const b = document.createElement('button');
            b.type = 'button';
            const time = document.createElement('span');
            time.className = 'bp__chapter-time';
            time.textContent = formatTime(c.t);
            b.append(time, ' ', c.title);
            b.addEventListener('click', () => {
                this.go(c.t);
                if (!this.player.playing) this.toggle();
                this.stage.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            });
            li.append(b);
            if (c.note && this.onAsk) {
                const a = document.createElement('a');
                a.href = `/notes/${c.note}${c.block ? `#block-${c.block}` : ''}`;
                a.textContent = 'Read it in the notes';
                li.append(a);
            }
            return li;
        }));
    }

    peek(e) {
        const { player } = this;
        if (!player) return;
        const box = $('track').getBoundingClientRect();
        const k = Math.max(0, Math.min(1, (e.clientX - box.left) / box.width));
        const t = k * player.duration;
        const near = (this.asked || []).find((q) => Math.abs(q.t - t) < player.duration * 0.012);
        const out = $('track-peek');
        out.textContent = [formatTime(t), near ? `Question: ${near.text}` : this.chapters[chapterAt(this.chapters, t)]?.title].filter(Boolean).join(' · ');
        out.hidden = false;
        const half = out.offsetWidth / 2;
        out.style.left = `${Math.max(half, Math.min(box.width - half, k * box.width))}px`;
    }

    /* ---------- Asking about something on the board ---------- */

    pick(e) {
        const { player } = this;
        const at = player.renderer.toPage(e.clientX, e.clientY);
        const line = player.state.page.paper ? player.paper.lineAt(...at) : null;
        this.unpick();
        if (!line) return;
        this.quote = line.text;
        const base = player.paper.sheet.getBoundingClientRect();
        const k = base.width / 1600;
        const stage = this.stage.getBoundingClientRect();
        const [x, y, w, h] = line.rect;
        const box = $('pick').style;
        const left = base.left - stage.left + x * k;
        const top = base.top - stage.top + y * k;
        Object.assign(box, { left: `${left - 4}px`, top: `${top - 4}px`, width: `${w * k + 8}px`, height: `${h * k + 8}px` });
        $('pick').hidden = false;
        const button = $('ask-here');
        button.hidden = false;
        button.style.left = `${Math.max(6, Math.min(stage.width - button.offsetWidth - 6, left + w * k - button.offsetWidth))}px`;
        const below = top + h * k + 10;
        button.style.top = `${below + button.offsetHeight < stage.height ? below : Math.max(6, top - button.offsetHeight - 10)}px`;
    }

    unpick() {
        this.quote = '';
        $('pick').hidden = true;
        if ($('ask-here')) $('ask-here').hidden = true;
    }

    ask() {
        const { player } = this;
        if (!player || !this.onAsk) return;
        const goesOn = player.playing;
        player.pause();
        const t = Math.round(player.time());
        const section = this.chapters[chapterAt(this.chapters, t)]?.title || '';
        this.onAsk({
            time_ms: t, section, quote: this.quote, where: `At ${formatTime(t)}${section ? ` · ${section}` : ''}`,
            onClose: () => {
                this.unpick();
                if (goesOn) this.toggle();
            },
        });
    }

    addAsked(t, text) {
        this.asked = [...(this.asked || []), { t, text }];
        this.drawMarks();
    }

    /* ---------- Full screen ---------- */

    async full() {
        const on = !this.root.classList.contains('is-full');
        const root = this.root;
        root.classList.toggle('is-full', on);
        document.documentElement.classList.toggle('has-full-player', on);
        try {
            if (on && root.requestFullscreen) await root.requestFullscreen();
            else if (on && root.webkitRequestFullscreen) root.webkitRequestFullscreen();
            else if (!on && document.fullscreenElement) await document.exitFullscreen();
        } catch {
            // An iPhone does not let a page fill the screen; the player still fills the window.
        }
        this.awake();
    }

    /** In full screen the controls step aside while the lesson plays. */
    awake() {
        this.root.classList.remove('is-resting');
        clearTimeout(this.resting);
        if (this.root.classList.contains('is-full') && this.player?.playing) {
            this.resting = setTimeout(() => {
                if (this.player?.playing && !$('player-controls').contains(document.activeElement?.matches(':focus-visible') ? document.activeElement : null)) this.root.classList.add('is-resting');
            }, 3000);
        }
    }

    /* ---------- Wiring ---------- */

    wire() {
        $('play').addEventListener('click', () => this.toggle());
        $('play-big').addEventListener('click', () => this.toggle());
        $('back-10').addEventListener('click', () => this.jump(-10000));
        $('on-10').addEventListener('click', () => this.jump(10000));
        $('speed').addEventListener('change', (e) => this.setRate(e.target.value));
        $('player-full').addEventListener('click', () => this.full());
        $('resume').addEventListener('click', () => {
            this.go(this.resumeAt);
            this.toggle();
        });
        $('captions-toggle').addEventListener('click', () => {
            this.showCaptions(!this.captionsOn);
            keep('captions', this.captionsOn ? '1' : '0');
        });
        $('ask-now')?.addEventListener('click', () => this.ask());
        $('ask-here')?.addEventListener('click', () => this.ask());

        const seek = $('seek');
        seek.addEventListener('input', () => {
            this.dragging = true;
            this.go(Number(seek.value));
        });
        seek.addEventListener('change', () => { this.dragging = false; });
        const track = $('track');
        track.addEventListener('pointermove', (e) => this.peek(e));
        ['pointerleave', 'pointercancel'].forEach((n) => track.addEventListener(n, () => { $('track-peek').hidden = true; }));
        track.addEventListener('pointerup', (e) => { if (e.pointerType !== 'mouse') $('track-peek').hidden = true; });

        // Tapping the board pauses it; tapping a line of a paused board chooses that line to ask about.
        this.stage.addEventListener('click', (e) => {
            if (!this.player || e.target.closest('button, a')) return;
            const resting = this.root.classList.contains('is-resting');
            this.awake();
            if (this.player.playing) {
                if (!resting) this.toggle();
            } else if (this.onAsk) this.pick(e);
        });
        this.root.addEventListener('pointermove', () => this.awake());
        document.addEventListener('fullscreenchange', () => {
            if (!document.fullscreenElement && this.root.classList.contains('is-full')) this.full();
        });
        this.bubble($('speaker'));
        document.addEventListener('keydown', (e) => this.key(e));
    }

    key(e) {
        if (!this.player || !this.inView() || e.ctrlKey || e.metaKey || e.altKey || e.target.closest('input:not([type=range]), textarea, select, dialog, [contenteditable]')) return;
        // A button or link that has the focus keeps its own space bar; the timeline keeps its own arrows.
        if (e.key === ' ' && e.target.closest('button, a, summary')) return;
        if (e.key.startsWith('Arrow') && e.target === $('seek')) {
            if (e.key === 'ArrowUp' || e.key === 'ArrowDown') return;
        }
        const act = {
            ' ': () => this.toggle(), k: () => this.toggle(), ArrowLeft: () => this.jump(-10000), j: () => this.jump(-10000), ArrowRight: () => this.jump(10000), l: () => this.jump(10000),
            f: () => this.full(), c: () => { if (this.captions.length) $('captions-toggle').click(); }, a: () => this.ask(), '<': () => this.stepRate(-1), '>': () => this.stepRate(1),
            Escape: () => { if (this.root.classList.contains('is-full') && !document.fullscreenElement) this.full(); else this.unpick(); },
        }[e.key.length === 1 ? e.key.toLowerCase() : e.key];
        if (!act || (e.repeat && !e.key.startsWith('Arrow'))) return;
        if (e.key !== 'Escape') e.preventDefault();
        act();
    }

    /** The bubble of the person speaking: drag it anywhere on the board, or press it to move it to the next corner. */
    bubble(el) {
        if (!el) return;
        const corners = ['br', 'bl', 'tl', 'tr'];
        const settle = (corner) => {
            el.style.left = el.style.top = '';
            el.dataset.corner = corner;
            keep('bubble', corner);
        };
        settle(corners.includes(recall('bubble')) ? recall('bubble') : 'tr');        // out of the captions' way
        let from = null;
        el.addEventListener('pointerdown', (e) => {
            from = { x: e.clientX, y: e.clientY, left: el.offsetLeft, top: el.offsetTop, moved: false };
            el.setPointerCapture(e.pointerId);
        });
        el.addEventListener('pointermove', (e) => {
            if (!from) return;
            const dx = e.clientX - from.x;
            const dy = e.clientY - from.y;
            if (Math.hypot(dx, dy) > 6) from.moved = true;
            if (!from.moved) return;
            el.style.left = `${Math.max(4, Math.min(this.stage.clientWidth - el.offsetWidth - 4, from.left + dx))}px`;
            el.style.top = `${Math.max(4, Math.min(this.stage.clientHeight - el.offsetHeight - 4, from.top + dy))}px`;
        });
        el.addEventListener('pointerup', () => {
            if (from?.moved) {
                const right = el.offsetLeft + el.offsetWidth / 2 > this.stage.clientWidth / 2;
                const low = el.offsetTop + el.offsetHeight / 2 > this.stage.clientHeight / 2;
                settle((low ? 'b' : 't') + (right ? 'r' : 'l'));
                el.dataset.dragged = '1';
            }
            from = null;
        });
        el.addEventListener('click', () => {
            if (el.dataset.dragged) delete el.dataset.dragged;
            else settle(corners[(corners.indexOf(el.dataset.corner) + 1) % 4]);
        });
    }
}
