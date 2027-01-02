// Draws the pictures of the ready-made notes: tools/note-pictures/*.mjs -> database/notes/pictures/*.png
// node tools/build-note-pictures.mjs [name ...]     Needs Playwright, the Inter fonts and Python with Pillow.
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { mkdtempSync, readdirSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const require = createRequire(import.meta.url);
const here = new URL('./note-pictures/', import.meta.url);
const all = {};
for (const f of readdirSync(here).filter((f) => !['kit.mjs', 'things.mjs'].includes(f))) {
    for (const [name, picture] of Object.entries((await import(new URL(f, here))).default)) {
        if (name in all) throw new Error(`Two pictures are called ${name} (one is in ${f}). Every name must be used once.`);
        all[name] = picture;
    }
}
const want = process.argv.slice(2);
const names = want.length ? want : Object.keys(all);
const tmp = mkdtempSync(join(tmpdir(), 'pictures-'));
const browser = await require('playwright').chromium.launch();
const page = await browser.newPage({ deviceScaleFactor: 2.25, viewport: { width: 480, height: 800 } });
for (const n of names) {
    await page.setContent(`<style>*{margin:0}svg{display:block}</style>${all[n]}`);
    // Words may not leave the picture or lie on each other.
    const wrong = await page.evaluate(() => {
        const svg = document.querySelector('svg').getBoundingClientRect(), out = [];
        const words = [...document.querySelectorAll('text')].map((e) => ({ w: e.textContent, r: e.getBoundingClientRect() })).filter((t) => /[\p{L}\d]/u.test(t.w));
        words.forEach((a, i) => {
            if (a.r.left < 1 || a.r.right > svg.width - 1 || a.r.top < -2 || a.r.bottom > svg.height + 1) out.push(`cut off: ${a.w}`);
            for (const b of words.slice(i + 1)) if (Math.min(a.r.right, b.r.right) - Math.max(a.r.left, b.r.left) > 2 && Math.min(a.r.bottom, b.r.bottom) - Math.max(a.r.top, b.r.top) > 7) out.push(`overlap: ${a.w} / ${b.w}`);
        });
        return out;
    });
    if (wrong.length) { console.log(`${n}: ${wrong.join('; ')}`); process.exitCode = 1; }
    writeFileSync(join(tmp, `${n}.png`), await page.locator('svg').screenshot());
}
await browser.close();
// 64 colours are enough for a drawing and make the files five times smaller.
execFileSync('python3', ['-c', `
import glob, os, sys
from PIL import Image
for f in glob.glob(sys.argv[1] + '/*.png'):
    Image.open(f).convert('RGB').quantize(64, dither=Image.Dither.NONE).save(os.path.join(sys.argv[2], os.path.basename(f)), optimize=True)
`, tmp, new URL('../database/notes/pictures', import.meta.url).pathname]);
console.log(`${names.length} pictures`);
