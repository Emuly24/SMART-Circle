import test from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { Film, DIRECTION, phrases } from '../../tools/film/film.js';

const script = spawnSync('php', ['tools/film-script.php', 'https://example.org'], { encoding: 'utf8', maxBuffer: 1 << 26 });
assert.equal(script.status, 0, script.stderr);
const data = JSON.parse(script.stdout);
const canvas = () => ({ width: 0, height: 0, getContext: () => ({}) });
const film = (job) => new Film(canvas(), data, { format: '9x16', lang: 'en', scale: 1, ...job }, {}, {});
const spoken = (f) => f.list.map((s) => s.lines.map(([, words]) => ({ ms: 400 + words.length * 60, env: [] })));

test('every scene of the story is staged, and nothing else', () => {
    assert.deepEqual(Object.keys(DIRECTION).sort(), Object.keys(data.scenes).sort());
});

test('the whole script is in the tour: every sentence of every scene, one after the other', () => {
    const f = film({ film: 'tour' }), plan = f.time(spoken(f)), said = plan.said.map((l) => l.words);
    for (const [key, s] of Object.entries(data.scenes)) {
        for (const words of [...s.en, ...(s.talk || []).map((x) => x[1])]) assert.ok(said.includes(words), `${key}: ${words}`);
    }
    plan.said.forEach((l, i) => assert.ok(i === 0 || l.a >= plan.said[i - 1].b, `two speak at once: ${l.words}`));
    assert.ok(plan.total > plan.said.at(-1).b);
});

test('the short film: stuck, asking for help, glad, and what parents should know', () => {
    const f = film({ film: 'join' }), keys = f.list.map((s) => s.key);
    for (const k of ['stuck', 'ask_help', 'got_it', 'shine', 'facts', 'end']) assert.ok(keys.includes(k), k);
    assert.ok(keys.indexOf('stuck') < keys.indexOf('ask_help') && keys.indexOf('ask_help') < keys.indexOf('got_it'));
});

test('words on the picture: short pieces, no word lost, a name stays together', () => {
    const text = 'Osman invites Mrs. Sokoloku, who presents it as a guest. He watches it before it goes out, every time, without exception.';
    const parts = phrases(text, 60).map((p) => (Array.isArray(p) ? p[0] : p.text ?? p));
    assert.equal(parts.join(' ').replace(/\u00a0/g, ' ').replace(/\s+/g, ' '), text);
    assert.ok(parts.every((p) => p.length <= 66 && !/Mrs\.$/.test(p)), parts.join(' | '));
});
