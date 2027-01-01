/*
 * Turns the films on /tour and /join into video files. Started by tools/build_videos.sh.
 * The page is a clock over CSS (window.storyFilm.seek), so every run gives the same pictures.
 *   node tools/build-videos.mjs <site> <out dir> <film:format[:lang],...> <fps> <workers>
 */
import { createRequire } from 'node:module';
import { spawn } from 'node:child_process';
import { mkdirSync, writeFileSync, rmSync } from 'node:fs';
import { join } from 'node:path';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const [site, out, list, fpsText, workersText] = process.argv.slice(2);
const fps = Number(fpsText), workers = Number(workersText);
const FORMATS = { '16x9': [960, 540], '9x16': [540, 960], '1x1': [540, 540] };
// 4/3 gives 720p: sharp on a phone and a computer, and the whole tour stays under the 10 MB a file may have on the host.
const SCALE = 4 / 3;
const NAMES = { tour: ['tour', 'smartcircle-tour'], join: ['reel', 'smartcircle-join'] };

const browser = await chromium.launch();
for (const job of list.split(',')) {
    const [film, format, lang = 'en'] = job.split(':');
    const [width, height] = FORMATS[format], [dir, name] = NAMES[film];
    const base = `${name}-${format}${lang === 'ny' ? '-ny' : ''}`, folder = join(out, dir), parts = join(out, '.parts-' + base);
    mkdirSync(folder, { recursive: true }); mkdirSync(parts, { recursive: true });
    const open = async () => {
        const page = await (await browser.newContext({ viewport: { width, height }, deviceScaleFactor: 1 })).newPage();
        await page.goto(`${site}/${film}?film=1${lang === 'ny' ? '&lang=ny' : ''}`);
        await page.waitForFunction(() => window.storyFilm, null, { timeout: 8000 });
        await page.evaluate(() => document.fonts.ready);
        return page;
    };
    const first = await open();
    const { total, steps } = await first.evaluate(() => ({ total: storyFilm.total, steps: storyFilm.steps }));
    const frames = Math.round(total / 1000 * fps), began = Date.now();
    const share = Math.ceil(frames / workers);
    await Promise.all([...Array(workers).keys()].map(async (w) => {
        const from = w * share, to = Math.min(frames, from + share);
        if (from >= to) return;
        const page = w === 0 ? first : await open();
        const ff = spawn('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'image2pipe', '-framerate', String(fps), '-c:v', 'mjpeg', '-i', '-', '-c:v', 'libx264', '-preset', 'medium', '-crf', '27', '-profile:v', 'high',
            '-pix_fmt', 'yuv420p', '-vf', 'scale=in_range=full:out_range=tv,crop=trunc(iw/2)*2:trunc(ih/2)*2', '-tune', 'animation', '-g', String(fps * 5), '-r', String(fps), join(parts, `${w}.mp4`)], { stdio: ['pipe', 'inherit', 'inherit'] });
        const done = new Promise((ok, no) => ff.on('close', (code) => (code === 0 ? ok() : no(new Error('ffmpeg ' + code)))));
        const cdp = await page.context().newCDPSession(page);
        for (let f = from; f < to; f++) {
            await page.evaluate((ms) => storyFilm.seek(ms), f * 1000 / fps);
            const shot = await cdp.send('Page.captureScreenshot', { format: 'jpeg', quality: 92, clip: { x: 0, y: 0, width, height, scale: SCALE } });
            if (!ff.stdin.write(Buffer.from(shot.data, 'base64'))) await new Promise((r) => ff.stdin.once('drain', r));
        }
        ff.stdin.end();
        await done;
        if (w > 0) await page.context().close();
    }));
    writeFileSync(join(parts, 'list.txt'), [...Array(workers).keys()].filter((w) => w * share < frames).map((w) => `file '${w}.mp4'`).join('\n'));
    await run(['-y', '-loglevel', 'error', '-f', 'concat', '-i', join(parts, 'list.txt'), '-c', 'copy', '-movflags', '+faststart', join(folder, base + '.mp4')]);

    // The words of each scene, for players that show subtitles and for translators.
    const stamp = (ms, dot) => new Date(ms).toISOString().slice(11, 23).replace('.', dot);
    const texts = await first.evaluate(() => { const o = []; let at = 0; for (const s of storyFilm.steps) { storyFilm.seek(at + s.ms - 1); o.push([...document.querySelectorAll('.film .scene__what, .film .facts-card, .film .end-card__line')].map((e) => e.innerText.replace(/\s*\n\s*/g, '. ')).join(' ')); at += s.ms; } return o; });
    let at = 0, srt = '', vtt = 'WEBVTT\n\n';
    steps.forEach((s, i) => { srt += `${i + 1}\n${stamp(at, ',')} --> ${stamp(at + s.ms, ',')}\n${texts[i]}\n\n`; vtt += `${stamp(at, '.')} --> ${stamp(at + s.ms, '.')}\n${texts[i]}\n\n`; at += s.ms; });
    writeFileSync(join(folder, base + '.srt'), srt); writeFileSync(join(folder, base + '.vtt'), vtt);
    await first.evaluate((ms) => storyFilm.seek(ms), steps[0].ms - 200);
    await first.screenshot({ path: join(folder, base + '.jpg'), type: 'jpeg', quality: 82, scale: 'css' });
    await first.context().close();
    rmSync(parts, { recursive: true });
    console.log(`${dir}/${base}.mp4: ${Math.round(total / 1000)} s, ${frames} pictures, made in ${Math.round((Date.now() - began) / 1000)} s`);
}
await browser.close();

function run(args) {
    return new Promise((ok, no) => spawn('ffmpeg', args, { stdio: 'inherit' }).on('close', (code) => (code === 0 ? ok() : no(new Error('ffmpeg ' + code)))));
}
