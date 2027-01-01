import test from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { Film, DIRECTION, phrases } from '../../tools/film/film.js';
import { POSES, WAYS, Actor, LOOKS } from '../../tools/film/rig.js';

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
    const text = 'The lead tutor invites Mrs. Sokoloku, who presents it as a guest. He watches it before it goes out, every time, without exception.';
    const parts = phrases(text, 60).map((p) => (Array.isArray(p) ? p[0] : p.text ?? p));
    assert.equal(parts.join(' ').replace(/\u00a0/g, ' ').replace(/\s+/g, ' '), text);
    assert.ok(parts.every((p) => p.length <= 66 && !/Mrs\.$/.test(p)), parts.join(' | '));
});

test('why we exist and who we are: early in both films, at the start of each chapter, and at the end', () => {
    const tour = film({ film: 'tour' }), join = film({ film: 'join' }), keys = (f) => f.list.map((s) => s.key);
    assert.ok(JSON.stringify(keys(join).slice(0, 6)) === JSON.stringify(['why', 'who', 'learners', 'teachers', 'school', 'road']));
    assert.deepEqual(tour.list.filter((s) => s.key === 'chapter').map((s) => s.chapter), ['hello', ...Object.keys(data.chapters).slice(1)]);
    tour.list.forEach((s, i) => { const c = data.scenes[s.key]?.chapter; if (c && !s.teaser && c !== 'who') assert.equal(c, tour.list.slice(0, i).filter((x) => x.key === 'chapter').at(-1).chapter, s.key); });
    for (const f of [tour, join]) assert.ok(f.list.at(-1).lines[0][1].includes(data.promise[0]));
});

test('one person, one voice: whoever speaks is there, and all other mouths stay closed', () => {
    for (const job of ['tour', 'join']) {
        const f = film({ film: job }); f.time(spoken(f));
        for (const s of f.list) for (const l of s.says) {
            if (!l.who || !s.people) continue;
            const speaker = s.people.filter((p) => p.key === l.who); assert.equal(speaker.length, 1, `${s.key}: ${l.who} speaks, but is not there`);
            for (const p of s.people) assert.equal(p.others.includes(l), p !== speaker[0], s.key);
        }
    }
    assert.equal(new Set(film({ film: 'join' }).list.find((s) => s.key === 'facts').lines.slice(1).map(([who]) => who)).size, 1);
});

test('Angella tells her own story, in both films, and nothing of it is cut off', () => {
    for (const job of ['tour', 'join']) {
        const f = film({ film: job }); f.time(spoken(f));
        const s = f.list.find((x) => x.key === 'story'); assert.equal(s.says.filter((l) => l.who === 'angella').length, 3);
        for (let t = 0; t < s.len; t += .5) assert.deepEqual(f.camera(s, t), [1, 0, 0]);
    }
});

test('people move, each in an own way: known poses, no jumps of a hand, different ways to stand', () => {
    const known = new Set([...Object.keys(POSES), ...Object.keys(WAYS.student), 'tell', 'cheer']);
    for (const job of ['tour', 'join']) {
        const f = film({ film: job }); f.time(spoken(f));
        for (const s of f.list) for (const p of s.people || []) {
            for (const [, name] of p.d.pose) assert.ok(known.has(name), `${s.key}: ${name}`);
            for (const [, name] of p.keys) assert.ok(POSES[name], `${s.key}: ${name}`);
            if (s.teaser) continue;
            let was = null; for (let t = 0; t < s.len; t += 1 / 30) { const h = p.hands(t); if (was) h.forEach((q, n) => assert.ok(Math.hypot(q[0] - was[n][0], q[1] - was[n][1]) < 22, `${s.key}: a hand of ${p.key} jumps at ${t.toFixed(2)}`)); was = h; }
        }
    }
    const ways = Object.keys(LOOKS).map((k) => JSON.stringify(new Actor(k, { pose: [[0, 'rest'], [2, 'heart'], [4, 'cheer'], [6, 'rest']] }).keys.map(([, n]) => n)));
    assert.ok(new Set(ways).size >= 5, 'everyone stands alike');
});

test('everyone is named with a role, and everyone speaks as "we"', () => {
    for (const job of ['tour', 'join']) {
        const f = film({ film: job }), said = f.list.filter((s) => ['learners', 'teachers', 'school', 'road'].includes(s.key)).map((s) => s.lines[0][1]).join(' ');
        for (const [key, name] of Object.entries(data.names)) if (key !== 'aaron') assert.ok(said.toLowerCase().includes(name.toLowerCase()) || said.includes(data.full[key]), `${job}: ${name}`);
        const comes = f.list.find((s) => s.people?.some((p) => p.key === 'aaron') || data.scenes[s.key]?.people.some(([p]) => p === 'aaron')); // not admitted at first, so he is named where he comes in
        assert.ok(comes.lines[0][1].includes('Aaron'), `${job}: Aaron`);
        for (const s of f.list) for (const [who, words] of s.lines) assert.ok(!/\b(I|me|my|mine|myself)\b/.test(words), `${s.key}, ${who}: ${words}`);
    }
    for (const key of Object.keys(data.names)) assert.ok(data.jobs[key][0] && data.jobs[key][1], key);
});
