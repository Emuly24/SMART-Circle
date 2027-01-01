// Draws the pictures of the ready-made notes: tools/note-pictures/*.mjs -> database/notes/pictures/*.png
// node tools/build-note-pictures.mjs [name ...]     Needs Playwright, the Inter fonts and Python with Pillow.
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { mkdtempSync, readdirSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const require = createRequire(import.meta.url);
const here = new URL('./note-pictures/', import.meta.url);
const all = Object.assign({}, ...await Promise.all(readdirSync(here).filter((f) => f !== 'kit.mjs').map(async (f) => (await import(new URL(f, here))).default)));
const want = process.argv.slice(2);
const names = want.length ? want : Object.keys(all);
const tmp = mkdtempSync(join(tmpdir(), 'pictures-'));
const browser = await require('playwright').chromium.launch();
const page = await browser.newPage({ deviceScaleFactor: 2.25, viewport: { width: 480, height: 800 } });
for (const n of names) {
    await page.setContent(`<style>*{margin:0}svg{display:block}</style>${all[n]}`);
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
