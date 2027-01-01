/**
 * The lesson page: downloads the lesson (with progress), plays it, takes questions about a moment, and remembers
 * where the student stopped.
 */
import { decodeLesson } from './lesson-file.js';
import { PlayerUi } from './player-ui.js';
import { LessonPlayer } from './player.js';

const $ = (sel) => document.querySelector(sel);
const root = $('#watch');
const list = (name) => JSON.parse(root.dataset[name] || '[]');

async function download(url, expectedSize, onProgress) {
    const res = await fetch(url, { credentials: 'same-origin' });
    if (!res.ok) throw new Error(`Could not load the lesson (error ${res.status}).`);
    const total = Number(res.headers.get('Content-Length')) || expectedSize;
    if (!res.body || !total) return res.blob();

    const reader = res.body.getReader();
    const chunks = [];
    let received = 0;
    for (;;) {
        const { done, value } = await reader.read();
        if (done) break;
        chunks.push(value);
        received += value.length;
        onProgress(received, total);
    }
    return new Blob(chunks);
}

/** "#t=200" (seconds) in the address opens a moment. */
const askedFor = () => (/^#t=(\d+)$/.exec(window.location.hash) || [])[1];

/** Remembers the place: on this device at once, on the site when the lesson pauses, every two minutes, and on leaving. */
async function keepPlace(ui, player) {
    if (!('keepsPlace' in root.dataset)) return;
    const { send } = await import('/assets/js/outbox.js');
    const id = root.dataset.lesson;
    let sentAt = -1;
    let sentTime = Date.now();
    let furthest = 0;
    const save = (t) => {
        if (Math.abs(t - sentAt) < 3000) return;
        sentAt = t;
        sentTime = Date.now();
        send(`/lessons/${id}/progress`, { position: Math.round(t), furthest: Math.round(furthest) }, { key: `progress-${id}` });
    };
    ui.onTime = (t, playing) => {
        if (!playing) return;
        furthest = Math.max(furthest, t);
        if (Date.now() - sentTime > 120000) save(t);
    };
    ui.onPause = (t) => { if (furthest > 0) save(t); };
    const leave = () => { if (furthest > 0) save(player.time()); };
    window.addEventListener('pagehide', leave);
    document.addEventListener('visibilitychange', () => { if (document.hidden && player.playing) leave(); });
}

async function main() {
    const status = $('#load-status');
    const bar = $('#load-bar');
    let decoded;
    try {
        decoded = await decodeLesson(await download(root.dataset.src, Number(root.dataset.size), (got, total) => {
            const pct = Math.min(100, Math.round((got / total) * 100));
            bar.style.width = `${pct}%`;
            status.textContent = `Loading lesson… ${pct}% of ${(total / 1048576).toFixed(1)} MB`;
        }));
    } catch (err) {
        status.textContent = err.message;
        return;
    }

    $('#overlay').hidden = true;
    const player = new LessonPlayer($('#replay'), decoded.lesson, decoded.audio);
    const asking = $('#ask-dialog') ? await import('/assets/js/ask.js') : null;
    const ui = new PlayerUi({
        onAsk: asking?.askAbout,
        onError(err) {
            $('#overlay').hidden = false;
            status.textContent = `This phone could not play the voice (${err.message || err.name}). Try another browser such as Chrome.`;
        },
    });
    if (asking) asking.askAbout.onSent = ({ time_ms: t, body }) => ui.addAsked(t, body);
    const moment = askedFor();
    ui.attach(player, { chapters: list('chapters'), captions: list('captions'), asked: list('asked'), resume: moment ? 0 : Number(root.dataset.resume) });
    if (moment) ui.go(Number(moment) * 1000);
    window.addEventListener('hashchange', () => {
        const t = askedFor();
        if (!t) return;
        ui.go(Number(t) * 1000);
        root.scrollIntoView({ block: 'start', behavior: 'smooth' });
    });
    await keepPlace(ui, player);
}

main();
