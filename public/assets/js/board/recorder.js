/**
 * Lesson recorder: a pausable clock + the microphone (MediaRecorder).
 *
 * The clock and the audio start together, and pause together, so every stroke's
 * timestamp lines up with the voice on replay.
 */

export class LessonClock {
    constructor() {
        this.elapsedBefore = 0; // ms accumulated before the current run
        this.startedAt = null;  // performance.now() when the current run started
    }

    get running() {
        return this.startedAt !== null;
    }

    now() {
        return this.elapsedBefore + (this.startedAt === null ? 0 : performance.now() - this.startedAt);
    }

    start() {
        if (this.startedAt === null) this.startedAt = performance.now();
    }

    pause() {
        if (this.startedAt !== null) {
            this.elapsedBefore += performance.now() - this.startedAt;
            this.startedAt = null;
        }
    }

    reset() {
        this.elapsedBefore = 0;
        this.startedAt = null;
    }
}

/** Best audio format the browser can record: iPad Safari = MP4/AAC, Chrome/Android = WebM/Opus. */
export function pickAudioMime() {
    if (typeof MediaRecorder === 'undefined') return null;
    const candidates = ['audio/mp4;codecs=mp4a.40.2', 'audio/mp4', 'audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus'];
    return candidates.find((m) => MediaRecorder.isTypeSupported(m)) || '';
}

/**
 * The voice of one part. It pauses and goes on without a cut. When the device takes the microphone away (a phone
 * call, the iPad locking), going on starts a second recording inside the same part: "parts" says where each begins.
 */
export class VoiceRecorder {
    constructor() {
        this.stream = null;
        this.recorder = null;
        this.parts = [];            // [{ t, chunks }]
        this.mime = '';
        this.noiseReduction = false;
        /** Called when the microphone stops by itself. */
        this.onInterrupted = () => {};
    }

    get supported() {
        return typeof navigator !== 'undefined' && !!navigator.mediaDevices?.getUserMedia && typeof MediaRecorder !== 'undefined';
    }

    get bytes() {
        return this.parts.reduce((sum, p) => sum + p.chunks.reduce((n, c) => n + c.size, 0), 0);
    }

    /** Ask for the microphone. Must be called from a button tap (browser rule). */
    async open() {
        this.stream = await navigator.mediaDevices.getUserMedia({
            // Noise reduction is the device's own, and off unless chosen: it can make a good microphone sound thin.
            audio: { echoCancellation: this.noiseReduction, noiseSuppression: this.noiseReduction, autoGainControl: true, channelCount: 1 },
        });
        this.stream.getAudioTracks().forEach((track) => track.addEventListener('ended', () => {
            if (this.stream?.getTracks().includes(track)) this.onInterrupted();
        }));
    }

    /**
     * How loud the voice is now, from 0 to 9. The replay shows who is speaking with it, and the studio that the
     * microphone hears something. Where the browser cannot measure, it stays 0 and nothing else changes.
     */
    level() {
        if (!this.ear) {
            try {
                const context = new (window.AudioContext || window.webkitAudioContext)();
                const analyser = context.createAnalyser();
                analyser.fftSize = 8192;      // the last sixth of a second
                context.createMediaStreamSource(this.stream).connect(analyser);
                this.ear = { context, analyser, data: new Float32Array(analyser.fftSize) };
            } catch {
                this.ear = { context: null };
            }
        }
        const { context, analyser, data } = this.ear;
        if (!context) return 0;
        if (context.state === 'suspended') context.resume().catch(() => {});
        analyser.getFloatTimeDomainData(data);
        const mean = data.reduce((sum, v) => sum + v, 0) / data.length;
        const rms = Math.sqrt(data.reduce((sum, v) => sum + (v - mean) ** 2, 0) / data.length);

        return rms < 0.004 ? 0 : Math.min(9, Math.max(1, Math.round((20 * Math.log10(rms) + 48) / 4.5)));
    }

    get alive() {
        return this.recorder !== null && this.recorder.state !== 'inactive' && !!this.stream?.getAudioTracks().some((t) => t.readyState === 'live');
    }

    /** Begins a recording at lesson time t. Resolves once audio is really being captured (keeps the clock in sync). */
    start(t = 0) {
        const part = { t: Math.round(t), chunks: [] };
        this.parts.push(part);
        const mime = pickAudioMime();
        // About 32 kbps: clear speech, roughly 14 MB per hour.
        this.recorder = new MediaRecorder(this.stream, { audioBitsPerSecond: 32000, ...(mime ? { mimeType: mime } : {}) });
        this.mime = this.recorder.mimeType || mime || 'audio/webm';
        const { recorder } = this;
        recorder.ondataavailable = (e) => {
            if (e.data && e.data.size > 0) part.chunks.push(e.data);
        };
        return new Promise((resolve, reject) => {
            recorder.onstart = () => resolve();
            recorder.onerror = (e) => {
                reject(e.error || new Error('The microphone stopped'));
                this.onInterrupted();
            };
            // Ask for data every 5 s so a crash loses at most a few seconds.
            recorder.start(5000);
        });
    }

    pause() {
        if (this.recorder?.state === 'recording') this.recorder.pause();
    }

    /** Goes on in the same recording; with a new one if the device had closed the microphone. */
    async resume(t) {
        if (this.alive) {
            if (this.recorder.state !== 'paused') return;
            await new Promise((resolve) => {
                this.recorder.onresume = resolve;
                this.recorder.resume();
                setTimeout(resolve, 400);
            });
            return;
        }
        await this.finish();
        this.close();
        await this.open();
        await this.start(t);
    }

    finish() {
        return new Promise((resolve) => {
            if (!this.recorder || this.recorder.state === 'inactive') {
                resolve();
                return;
            }
            this.recorder.onstop = () => resolve();
            this.recorder.stop();
        });
    }

    /** Everything recorded so far: { blob, parts: [{ t, size }] }, or null when there is no voice. */
    collect() {
        const parts = this.parts.map((p) => ({ t: p.t, blob: new Blob(p.chunks) })).filter((p) => p.blob.size > 0);
        return parts.length === 0 ? null : { blob: new Blob(parts.map((p) => p.blob), { type: this.mime }), parts: parts.map((p) => ({ t: p.t, size: p.blob.size })) };
    }

    close() {
        const { stream } = this;
        this.ear?.context?.close().catch(() => {});
        this.ear = null;
        this.stream = null;
        stream?.getTracks().forEach((t) => t.stop());
        this.recorder = null;
    }

    reset() {
        this.close();
        this.parts = [];
    }
}
