/**
 * Replays a recorded lesson: the voice plays and the board redraws in step with it.
 * The audio element is the master clock, so pausing, seeking and speed changes
 * keep writing and voice together.
 */

import { BoardState, Renderer } from './board-core.js';
import { Paper } from './board-paper.js';

export class LessonPlayer {
    /**
     * @param {HTMLCanvasElement} canvas
     * @param {{durationMs: number, events: object[], audioParts?: {t: number, size: number}[]}} lesson
     * @param {Blob|null} audio
     */
    constructor(canvas, lesson, audio) {
        this.paper = new Paper(canvas);
        this.renderer = new Renderer(canvas, { paper: this.paper });
        this.lesson = lesson;
        this.events = [...lesson.events].sort((a, b) => a.t - b.t);
        this.duration = lesson.durationMs || (this.events.length ? this.events[this.events.length - 1].t : 0);
        this.state = new BoardState();
        this.applied = 0;           // events applied so far
        this.lastTime = -1;
        this.onTick = () => {};

        this.rate = 1;
        this.offset = 0;            // lesson time when there is no voice to follow
        this.startedAt = null;
        this.voices = audio ? this.openVoices(audio, lesson.audioParts) : [];
        this.voice = this.voices[0] || null;

        this.playing = false;
        this.loop = this.loop.bind(this);
        this.refit = () => {
            this.renderer.resize();
            this.draw(this.time(), true);
        };
        this.sizes = typeof ResizeObserver === 'function' ? new ResizeObserver(this.refit) : null;
        if (this.sizes) this.sizes.observe(canvas);
        else window.addEventListener('resize', this.refit);
        this.draw(0, true);
    }

    /** One audio element per recording: nearly always one, more only when the microphone was cut off. */
    openVoices(audio, parts) {
        const list = parts?.length ? parts : [{ t: 0, size: audio.size }];
        let from = 0;
        return list.map((part, i) => {
            const url = URL.createObjectURL(audio.slice(from, from + part.size, audio.type));
            from += part.size;
            const el = new Audio();
            el.preload = 'auto';
            el.src = url;
            el.preservesPitch = true;
            // Recordings made in Chrome do not say how long they are; asking for the far end makes it look.
            el.addEventListener('loadedmetadata', () => {
                if (el.duration === Infinity) {
                    const back = el.currentTime;
                    el.addEventListener('durationchange', () => { el.currentTime = back; }, { once: true });
                    el.currentTime = 1e7;
                }
            }, { once: true });
            return { el, url, t: part.t, end: list[i + 1]?.t ?? Infinity };
        });
    }

    /** Whether the voice is heard at a time: from its measured loudness, else whenever there is a voice. */
    speaking(t) {
        if (!this.voices.length) return 0;
        const { levels } = this.lesson;
        if (typeof levels !== 'string' || !levels) return this.playing ? 5 : 0;
        const i = Math.floor(t / 250);

        // A breath between two words is still speaking.
        return Math.max(...[-2, -1, 0, 1].map((d) => Number(levels[i + d]) || 0));
    }

    /** Lesson time in ms. */
    time() {
        if (this.voice && this.startedAt === null) {
            const t = this.voice.t + this.voice.el.currentTime * 1000;
            return Math.min(this.duration, this.playing ? t : Math.max(t, this.offset));
        }
        if (this.startedAt === null) return this.offset;
        return Math.min(this.duration, this.offset + (performance.now() - this.startedAt) * this.rate);
    }

    async play() {
        if (this.time() >= this.duration - 20) this.seek(0);
        this.playing = true;
        try {
            if (this.voice && !this.voice.el.ended) {
                this.voice.el.playbackRate = this.rate;
                await this.voice.el.play();
            } else {
                this.startedAt = performance.now();
            }
        } catch (err) {
            this.playing = false;
            throw err;
        }
        if (!this.playing) return;   // paused while the sound was starting
        this.state.motion = true;
        requestAnimationFrame(this.loop);
        this.onTick(this.time(), true);
    }

    pause() {
        const t = this.time();
        this.voice?.el.pause();
        this.offset = t;
        this.startedAt = null;
        this.playing = false;
        this.onTick(t, false);
    }

    seek(ms) {
        const t = Math.max(0, Math.min(this.duration, ms));
        this.offset = t;
        if (this.voices.length) {
            const next = [...this.voices].reverse().find((v) => v.t <= t) || this.voices[0];
            if (next !== this.voice) {
                this.voice.el.pause();
                this.voice = next;
            }
            next.el.currentTime = Math.max(0, t - next.t) / 1000;
            this.startedAt = null;
            if (this.playing && next.el.paused) {
                next.el.playbackRate = this.rate;
                next.el.play().catch(() => this.pause());
            }
        } else if (this.startedAt !== null) {
            this.startedAt = performance.now();
        }
        this.draw(t, true);
        this.onTick(t, this.playing);
    }

    setRate(rate) {
        if (this.startedAt !== null) {
            this.offset = this.time();
            this.startedAt = performance.now();
        }
        this.rate = rate;
        if (this.voice) this.voice.el.playbackRate = rate;
    }

    loop() {
        if (!this.playing) return;
        const t = this.time();
        this.follow(t);
        this.draw(t, false);
        this.onTick(t, true);
        if (t >= this.duration - 5) {
            this.pause();
            return;
        }
        requestAnimationFrame(this.loop);
    }

    /** Moves to the next recording of the voice, or on with the clock alone when the voice ends early. */
    follow(t) {
        if (!this.voice || this.startedAt !== null) return;
        const { el, end } = this.voice;
        if (t < end && !el.ended) return;
        const next = this.voices[this.voices.indexOf(this.voice) + 1];
        el.pause();
        if (next) {
            this.voice = next;
            next.el.currentTime = 0;
            next.el.playbackRate = this.rate;
            next.el.play().catch(() => this.pause());
        } else {
            this.offset = t;
            this.startedAt = performance.now();
        }
    }

    /** Bring the board to time t. Going backwards rebuilds from the start. */
    draw(t, force) {
        if (t < this.lastTime) {
            this.state.reset();
            this.applied = 0;
        }
        // Movements belong to playing; a jump shows the page as it was, at once.
        this.state.motion = this.playing && !force && t - this.lastTime < 1500;
        while (this.applied < this.events.length && this.events[this.applied].t <= t) {
            this.state.apply(this.events[this.applied]);
            this.applied++;
        }
        if (force || t !== this.lastTime || this.state.moving) this.renderer.render(this.state, t, t);
        this.lastTime = t;
    }

    destroy() {
        this.pause();
        this.sizes?.disconnect();
        window.removeEventListener('resize', this.refit);
        this.voices.forEach((v) => URL.revokeObjectURL(v.url));
        this.paper.destroy();
    }
}

export function formatTime(ms) {
    const s = Math.max(0, Math.floor(ms / 1000));
    const h = Math.floor(s / 3600);
    const m = Math.floor(s / 60) % 60;
    return `${h ? `${h}:${String(m).padStart(2, '0')}` : m}:${String(s % 60).padStart(2, '0')}`;
}
