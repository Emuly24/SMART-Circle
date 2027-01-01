/*
 * Turns the story into animated films. Started by tools/build_videos.sh.
 * The script is Scenes.php (through tools/film-script.php), the people and places move in tools/film/, and everything depends on
 * the time alone, so every run gives the same pictures. With VOICE_MODEL (docs/story.md) everyone speaks, with music and effects.
 *   node tools/build-videos.mjs <site> <out dir> <film:format[:lang],...> <fps> <workers>
 */
import { createRequire } from 'node:module';
import { createServer } from 'node:http';
import { spawn, spawnSync } from 'node:child_process';
import { copyFileSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join, normalize } from 'node:path';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const [site, out, list, fpsText, workersText] = process.argv.slice(2);
const fps = Number(fpsText), workers = Number(workersText), HERE = dirname(fileURLToPath(import.meta.url)), ROOT = dirname(HERE), WORK = process.env.WORK || join(ROOT, 'storage', 'cache', 'films'); // never in public/
const VOICE = process.env.VOICE_MODEL || '', PYTHON = process.env.VOICE_PYTHON || 'python3';
const NAMES = { tour: ['tour', 'smartcircle-tour'], join: ['reel', 'smartcircle-join'], play: ['reel', 'smartcircle-film'] };
/** The short side in pixels, and how finely the pictures are kept (x264: a lower number is finer). */
const SIZE = { 'tour:16x9': 720, 'tour:9x16': 540, 'tour:1x1': 540 }, CRF = { tour: process.env.TOUR_CRF || '28', join: process.env.JOIN_CRF || '26', play: process.env.PLAY_CRF || '28' };
const LIMIT = 9_700_000; // the host takes files up to 10 MB: a longer film is cut into parts where a chapter ends
const SIDE = { '9x16': 620, '16x9': 619, '1x1': 820 };
const ONLY = (process.env.ONLY || '').split('-').map(Number); // seconds from-to: a piece, to look at

const script = spawnSync('php', [join(HERE, 'film-script.php'), site], { encoding: 'utf8', maxBuffer: 1 << 26 });
if (script.status !== 0) throw new Error(script.stderr || script.stdout);
const data = JSON.parse(script.stdout);
const TYPES = { js: 'text/javascript', css: 'text/css', svg: 'image/svg+xml', woff2: 'font/woff2' };
const server = createServer((q, a) => {
    const path = normalize(new URL(q.url, 'http://x').pathname);
    if (path === '/') { a.setHeader('Content-Type', 'text/html'); a.end('<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="/public/assets/css/app.css"><link rel="stylesheet" href="/public/assets/css/story.css"><body>'); return; }
    const file = join(ROOT, path);
    if (!/^\/(public\/assets|tools\/film)\//.test(path) || !existsSync(file)) { a.statusCode = 404; a.end(); return; }
    a.setHeader('Content-Type', TYPES[file.split('.').pop()] || 'application/octet-stream'); a.end(readFileSync(file));
});
await new Promise((ok) => server.listen(0, '127.0.0.1', ok));
const address = `http://127.0.0.1:${server.address().port}/`;
const browser = await chromium.launch();
const pictures = await layers();

for (const job of list.split(',')) {
    const [film, format, lang = 'en'] = job.split(':'), [dir, name] = NAMES[film], began = Date.now();
    const base = `${name}-${format}${lang === 'ny' ? '-ny' : ''}`, folder = join(out, dir), parts = join(WORK, 'parts-' + base);
    mkdirSync(folder, { recursive: true }); mkdirSync(parts, { recursive: true });
    const scale = Number(process.env.SIZE || SIZE[film + ':' + format] || 720) / SIDE[format];
    const open = async () => {
        const page = await (await browser.newContext({ viewport: { width: 900, height: 900 } })).newPage();
        page.on('pageerror', (e) => { throw e; });
        await page.goto(address);
        await page.evaluate(async ([data, job, pictures]) => {
            await Promise.all(['400', '600', '700'].flatMap((w) => [document.fonts.load(w + ' 20px Inter'), document.fonts.load(w + ' 20px "Inter Display"')]));
            const load = (src) => new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = no; i.src = src; });
            const layers = {}, cards = {};
            for (const [k, list] of Object.entries(pictures.screens)) layers[k] = await Promise.all(list.map(async (l) => ({ ...l, img: l.png ? await load(l.png) : null })));
            for (const [k, png] of Object.entries(pictures.cards)) cards[k] = await load(png);
            const { Film } = await import('/tools/film/film.js');
            const Made = job.film === 'play' ? (await import('/tools/film/play.js')).Play : Film;
            window.film = new Made(document.createElement('canvas'), data, job, layers, cards);
        }, [data, { film, format, lang, scale }, pictures]);
        return page;
    };
    const first = await open();
    const words = await first.evaluate(() => film.list.map((s) => s.lines));
    const spoken = VOICE !== '' && lang === 'en' ? speak(words.flat()) : null;
    let n = 0;
    const lines = words.map((w) => w.map(([, text]) => { const v = spoken?.[n++]; return v ? { ms: v.ms, env: v.env } : { ms: 500 + text.length * 62, env: [...Array(Math.ceil((500 + text.length * 62) / 33)).keys()].map((i) => [Math.max(0, Math.sin(i * 1.1) * .5 + Math.sin(i * .37) * .4), .4]) }; }));
    const plan = await first.evaluate((l) => film.time(l), lines);
    const startAt = ONLY.length === 2 ? ONLY[0] : 0, total = ONLY.length === 2 ? Math.min(ONLY[1], plan.total) - startAt : plan.total;
    const frames = Math.round(total * fps), share = Math.ceil(frames / workers);
    await Promise.all([...Array(workers).keys()].map(async (w) => {
        const from = w * share, to = Math.min(frames, from + share);
        if (from >= to) return;
        const page = w === 0 ? first : await open();
        if (w > 0) await page.evaluate((l) => { film.time(l); }, lines);
        const ff = spawn('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'image2pipe', '-framerate', String(fps), '-c:v', 'mjpeg', '-i', '-', '-c:v', 'libx264', '-preset', 'ultrafast', '-crf', '12', '-pix_fmt', 'yuv420p', '-vf', 'scale=in_range=full:out_range=tv', join(parts, `${w}.mp4`)], { stdio: ['pipe', 'inherit', 'inherit'] });
        const done = new Promise((ok, no) => ff.on('close', (code) => (code === 0 ? ok() : no(new Error('ffmpeg ' + code)))));
        for (let f = from; f < to; f += 6) {
            const shots = await page.evaluate(([f, n, fps, start]) => [...Array(n).keys()].map((i) => { film.draw((start + (f + i) / fps) * 1000); return film.canvas.toDataURL('image/jpeg', .93).slice(23); }), [f, Math.min(6, to - f), fps, startAt]);
            for (const s of shots) if (!ff.stdin.write(Buffer.from(s, 'base64'))) await new Promise((r) => ff.stdin.once('drain', r));
        }
        ff.stdin.end();
        await done;
        if (w > 0) await page.context().close();
    }));
    writeFileSync(join(parts, 'list.txt'), [...Array(workers).keys()].filter((w) => w * share < frames).map((w) => `file '${w}.mp4'`).join('\n'));
    const length = frames / fps, wav = join(parts, 'sound.wav');
    if (spoken) {
        const said = plan.said.map((l, i) => ({ a: l.a, file: spoken[i].file }));
        const r = spawnSync(PYTHON, [join(HERE, 'film-sound.py'), wav], { input: JSON.stringify({ total: plan.total, said, cues: plan.cues, moods: plan.moods }), encoding: 'utf8' });
        if (r.status !== 0) throw new Error(r.stderr);
        await run(['-y', '-loglevel', 'error', '-i', wav, '-af', 'loudnorm=I=-16:TP=-1.5,aresample=44100', join(parts, 'loud.wav')]);
    }
    /** Writes one file from a to b (seconds of this film). */
    const make = (file, a, b, crf) => run(['-y', '-loglevel', 'error', ...(a ? ['-ss', String(a)] : []), '-f', 'concat', '-i', join(parts, 'list.txt'), ...(spoken ? ['-ss', String(startAt + a), '-i', join(parts, 'loud.wav'), '-map', '0:v', '-map', '1:a', '-c:a', 'aac', '-b:a', film === 'tour' ? '56k' : '72k', '-ac', '1'] : []),
        '-c:v', 'libx264', '-preset', process.env.PRESET || 'slow', '-crf', crf, '-tune', 'animation', '-profile:v', 'high', '-pix_fmt', 'yuv420p', '-g', String(fps * 6), '-r', String(fps), '-movflags', '+faststart', '-t', String(b - a), file]);
    const stamp = (s, dot) => new Date(s * 1000).toISOString().slice(11, 23).replace('.', dot);
    /** The words of each line with their speaker, for players that show subtitles and for translators; and a picture to show before it plays. */
    const words2 = (name, a, b) => {
        let srt = '', vtt = 'WEBVTT\n\n', n = 0;
        for (const l of plan.said) {
            const from = l.a - startAt - a, to = l.b - startAt - a; if (from < 0 || from >= b - a) continue;
            const text = (l.who ? (film === 'play' ? data.play.people[l.who][0] : data.names[l.who]) + ': ' : '') + l.words; n++;
            srt += `${n}\n${stamp(from, ',')} --> ${stamp(to, ',')}\n${text}\n\n`; vtt += `${stamp(from, '.')} --> ${stamp(to, '.')}\n${text}\n\n`;
        }
        writeFileSync(join(folder, name + '.srt'), srt); writeFileSync(join(folder, name + '.vtt'), vtt);
    };
    const poster = async (name, at) => writeFileSync(join(folder, name + '.jpg'), Buffer.from(await first.evaluate((at) => { film.draw(at * 1000); return film.canvas.toDataURL('image/jpeg', .84).slice(23); }, at), 'base64'));
    const whole = join(folder, base + '.mp4'), joy = await first.evaluate(() => { if (film.poster) return film.poster; const s = film.list.find((x) => x.key === 'got_it'); return s.at + s.m.s1 - .6; });
    for (const old of readdirSync(folder)) if (new RegExp(`^${base}(-\\d+)?\\.(mp4|jpg|srt|vtt|json)$`).test(old)) rmSync(join(folder, old)); // the last run may have had more parts
    await make(whole, 0, length, CRF[film]);
    const names = [];
    const list = { lang, parts: [] }, starts = await first.evaluate(() => film.list.filter((s) => !s.teaser && !s.short && film.data.scenes[s.key]).map((s) => [s.at, film.data.scenes[s.key].chapter]));
    const note = (name, a, b) => { names.push(name); list.parts.push({ file: name, seconds: Math.round(b - a), chapters: [...new Set(starts.filter(([at]) => at >= a - .01 && at < b - .01).map(([, c]) => c))] }); };
    const keep = () => { mkdirSync(join(WORK, 'whole'), { recursive: true }); copyFileSync(whole, join(WORK, 'whole', base + '.mp4')); words2(base, 0, length); for (const end of ['.srt', '.vtt']) copyFileSync(join(folder, base + end), join(WORK, 'whole', base + end)); };
    if (film === 'play' && ONLY.length !== 2) { // the Join page plays it in one piece: the good copy is for sharing by hand, a smaller one for the website
        keep();
        // one step more makes the file about 7.5% smaller: start close to the answer
        for (let crf = Number(CRF[film]) + Math.max(1, Math.floor(Math.log(statSync(whole).size / LIMIT) / Math.log(1.08))); statSync(whole).size > LIMIT && crf <= 40; crf++) await make(whole, 0, length, String(crf));
    }
    if (statSync(whole).size <= LIMIT || ONLY.length === 2) {
        words2(base, 0, length); await poster(base, joy); note(base, 0, length);
    } else {
        const ends = await first.evaluate(() => { if (film.poster) return film.list.filter((s, i) => i && s.scene !== film.list[i - 1].scene).map((s) => s.at); const o = []; let was = null; for (const s of film.list) { const c = s.teaser || s.chapter === 'hello' ? null : s.chapter ?? film.data.scenes[s.key]?.chapter ?? was; if (was && c !== was) o.push(s.at); was = c; } return o; });
        for (let n = Math.ceil(statSync(whole).size / (LIMIT * .96)); ; n++) {
            const cuts = [0, ...[...Array(n - 1).keys()].map((i) => ends.reduce((a, b) => (Math.abs(b - length * (i + 1) / n) < Math.abs(a - length * (i + 1) / n) ? b : a))), length].filter((x, i, l) => i === 0 || x > l[i - 1]);
            const files = cuts.slice(1).map((_, i) => join(folder, `${base}-${i + 1}.mp4`));
            await Promise.all(files.map((file, i) => make(file, cuts[i], cuts[i + 1], CRF[film])));
            if (files.some((file) => statSync(file).size > LIMIT) && n < 9) continue;
            for (let i = 0; i < files.length; i++) { const name = `${base}-${i + 1}`; words2(name, cuts[i], cuts[i + 1]); await poster(name, joy >= cuts[i] && joy < cuts[i + 1] ? joy : cuts[i] + 10); note(name, cuts[i], cuts[i + 1]); }
            break;
        }
        // The whole film in one file is for sharing by hand; it does not go to the website.
        keep(); for (const end of ['.srt', '.vtt', '.mp4']) rmSync(join(folder, base + end));
    }
    writeFileSync(join(folder, base + '.json'), JSON.stringify(list, null, 1) + '\n'); // which chapters each part shows: /tour reads it
    await first.context().close();
    if (!process.env.KEEP) rmSync(parts, { recursive: true });
    console.log(`${dir}/${names.join(', ')}: ${Math.round(total)} s, ${frames} pictures, made in ${Math.round((Date.now() - began) / 1000)} s`);
}
await browser.close();
server.close();

/** Takes the screens and cards apart: every part that appears by itself becomes a picture, and every drawn line stays a line. */
async function layers() {
    const S = 3, page = await (await browser.newContext({ viewport: { width: 400, height: 400 }, deviceScaleFactor: S })).newPage();
    await page.goto(address);
    await page.evaluate(() => document.fonts.ready);
    const result = { screens: {}, cards: {} };
    const show = (svg, box, w, h) => page.evaluate(([svg, box, w, h]) => { document.documentElement.style.background = document.body.style.background = 'transparent'; document.body.style.margin = 0; document.body.innerHTML = box ? `<svg id="s" class="stage" viewBox="${box}" width="${w}" height="${h}" style="position:absolute;left:0;top:0">${svg}</svg>` : svg; const s = document.querySelector('svg'); s.style.cssText = `position:absolute;left:0;top:0;width:${w}px;height:${h}px`; return document.fonts.ready.then(() => 0); }, [svg, box, w, h]);
    for (const [name, svg] of Object.entries(data.screens)) {
        await show(svg, '-20 -20 280 340', 280, 340);
        const list = await page.evaluate(() => {
            const leaves = [...document.querySelectorAll('#s rect, #s path, #s circle, #s ellipse, #s text')], groups = [];
            for (const el of leaves) {
                let actor = null, step = 0, kind = 'show';
                for (let p = el; p && p.id !== 's'; p = p.parentElement) {
                    const c = p.classList, a = [...c].find((x) => /^a[0-7]$/.test(x)), moves = a || c.contains('a') || c.contains('st-rough');
                    if (moves) { actor ??= p; step = Math.max(step, a ? Number(a[1]) : 0); const k = c.contains('st-draw') ? 'draw' : c.contains('st-rough') ? 'rough' : c.contains('st-grow') ? 'grow' : c.contains('st-rise') ? 'rise' : c.contains('a-slide') ? 'slide' : c.contains('a-pop') ? 'pop' : c.contains('st-hand') || c.contains('st-code') ? 'write' : 'show'; if (kind === 'show') kind = k; }
                }
                if (kind === 'rough') step = step || 2;
                const last = groups[groups.length - 1];
                if (last && last.actor === actor && kind !== 'draw') last.leaves.push(el); else groups.push({ actor, step, kind, leaves: [el] });
            }
            window.groups = groups;
            return groups.map((l) => {
                if (l.kind === 'draw') { const e = l.leaves[0], m = e.getCTM(), c = getComputedStyle(e); e.removeAttribute('pathLength'); return { kind: 'draw', step: l.step, d: e.getAttribute('d'), stroke: c.stroke, width: parseFloat(c.strokeWidth), length: e.getTotalLength(), matrix: [m.a, m.b, m.c, m.d, m.e - 20, m.f - 20], x: 0, y: 0, w: 0, h: 0 }; }
                let x = 1e9, y = 1e9, r = -1e9, b = -1e9;
                for (const e of l.leaves) { const q = e.getBoundingClientRect(), p = 4; x = Math.min(x, q.left - p); y = Math.min(y, q.top - p); r = Math.max(r, q.right + p); b = Math.max(b, q.bottom + p); }
                x = Math.max(0, Math.floor(x)); y = Math.max(0, Math.floor(y));
                return { kind: l.kind, step: l.step, x: x - 20, y: y - 20, w: Math.min(280, Math.ceil(r)) - x, h: Math.min(340, Math.ceil(b)) - y };
            });
        });
        for (let i = 0; i < list.length; i++) {
            const l = list[i];
            if (l.kind === 'draw') continue;
            await page.evaluate((i) => groups.forEach((o, n) => o.leaves.forEach((e) => { e.style.visibility = n === i ? 'visible' : 'hidden'; if (n === i) e.style.opacity = getComputedStyle(e).opacity === '0' ? 1 : ''; })), i);
            l.png = 'data:image/png;base64,' + (await page.screenshot({ omitBackground: true, clip: { x: l.x + 20, y: l.y + 20, width: l.w, height: l.h } })).toString('base64');
        }
        result.screens[name] = list;
    }
    for (const [name, svg] of Object.entries(data.cards)) {
        await show(svg, '', 184, 56);
        result.cards[name] = 'data:image/png;base64,' + (await page.screenshot({ omitBackground: true, clip: { x: 0, y: 0, width: 184, height: 56 } })).toString('base64');
    }
    await page.context().close();
    return result;
}

/** One sound file for each line, in the voice of the one who speaks. @returns {{file: string, ms: number, env: number[][]}[]} */
function speak(lines) {
    if (!existsSync(join(VOICE, 'model.onnx'))) throw new Error('No model.onnx in VOICE_MODEL');
    const r = spawnSync(PYTHON, [join(HERE, 'film-voice.py'), VOICE, process.env.VOICE_CACHE || join(WORK, 'voice')], { input: JSON.stringify(lines.map(([who, text, pace]) => ({ who, text, pace }))), encoding: 'utf8', maxBuffer: 1 << 28 });
    if (r.status !== 0) throw new Error(r.stderr);
    return JSON.parse(r.stdout);
}

function run(args) {
    return new Promise((ok, no) => spawn('ffmpeg', args, { stdio: 'inherit' }).on('close', (code) => (code === 0 ? ok() : no(new Error('ffmpeg ' + code)))));
}
