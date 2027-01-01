import test from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { Play, SETS } from '../../tools/film/play.js';
import { POSES, WAYS } from '../../tools/film/rig.js';

const script = spawnSync('php', ['tools/film-script.php', 'https://example.org'], { encoding: 'utf8', maxBuffer: 1 << 26 });
assert.equal(script.status, 0, script.stderr);
const data = JSON.parse(script.stdout), before = JSON.stringify(data);
const film = (format, slow = 60) => { const f = new Play({ width: 0, height: 0, getContext: () => ({}) }, data, { film: 'play', format, lang: 'en', scale: 1 }, {}, {}); f.plan = f.time(f.list.map((s) => s.lines.map(([, words]) => ({ ms: 400 + words.length * slow, env: [] })))); return f; };
const FORMATS = ['9x16', '16x9', '1x1'];

test('the approved script: every line once, in its order, one voice after the other', () => {
    const wanted = Object.entries(data.play.scenes).flatMap(([scene, s]) => s.lines.map(([who, words]) => [scene, who, words])), f = film('9x16');
    assert.deepEqual(f.list.flatMap((s) => s.says.map((l) => [s.scene, l.who, l.words])), wanted);
    f.plan.said.forEach((l, i) => assert.ok(i === 0 || l.a >= f.plan.said[i - 1].b, `two speak at once: ${l.words}`));
    assert.equal(new Set(SETS.map(([key]) => key)).size, SETS.length);
});

test('whoever speaks is in the picture, or their letter, lesson or call is', () => {
    // Voices from elsewhere: Clive's letters and the monthly message are read over the phone that shows them, and on the call Clive has half of the picture.
    const away = { letters: 'osman', call: 'osman', never: 'osman', dozen: 'osman' }, f = film('9x16');
    for (const s of f.list) for (const l of s.says) {
        if (!l.who || s.key === 'end') continue;
        if (!s.people.some((p) => p.key === l.who)) assert.equal(away[s.key], l.who, `${s.key}: ${l.who} speaks, but is not there`);
        for (const p of [...s.people, ...s.rows]) assert.equal(p.others.includes(l), p.key !== l.who || s.rows.includes(p), s.key);
    }
});

test('people turn to whoever speaks', () => {
    const f = film('9x16'), s = f.list.find((x) => x.key === 'quiet_class'), aaron = s.people.find((p) => p.key === 'limbani'), tadala = s.people.find((p) => p.key === 'tadala');
    const reply = s.says[1]; // Tadala, on the left, answers Aaron
    assert.ok(aaron.v('turn', reply.b - .1) < -.2 && tadala.v('turn', reply.b - .1) > .2);
});

test('known poses, and no hand jumps, in every format and with quick or slow voices', () => {
    for (const [format, slow] of [['9x16', 60], ['16x9', 45], ['1x1', 85]]) for (const s of film(format, slow).list) for (const p of [...s.people, ...s.rows, ...(s.other?.people || [])]) {
        for (const [, name] of [...p.d.pose, ...p.keys]) assert.ok(POSES[name] || WAYS.student[name] || name === 'tell' || name === 'cheer', `${s.key}: ${name}`);
        let was = null; for (let t = 0; t < s.len; t += 1 / 30) { const h = p.hands(t); assert.ok(h.flat().slice(0, 2).every(Number.isFinite), `${s.key}: ${p.key}`); if (was) h.forEach((q, n) => assert.ok(Math.hypot(q[0] - was[n][0], q[1] - was[n][1]) < 26, `${format} ${s.key}: a hand of ${p.key} jumps at ${t.toFixed(2)}`)); was = h; }
    }
});

test('camera shots and screens: in order, with people who are there, and long enough to read', () => {
    for (const format of FORMATS) for (const s of film(format).list) {
        const shots = s.d.shots || []; shots.forEach(([t, kind, a, b], i) => { assert.ok(i === 0 || t > shots[i - 1][0], `${s.key}: shot ${i}`); for (const who of kind === 'wide' ? [] : [a, b].filter(Boolean)) assert.ok(s.people.some((p) => p.key === who), `${s.key}: ${who}`); });
        for (const q of s.d.insert || []) assert.ok(q.b - q.a > .9 && q.b <= s.len + .01, `${s.key}: ${q.phone || 'page'}`);
    }
});

test('the other films keep their own people', () => assert.equal(JSON.stringify(data), before));
