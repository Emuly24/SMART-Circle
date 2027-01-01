// The dashboard's memory: what is used comes first, pins win, and the usual order is never lost.
import test from 'node:test';
import assert from 'node:assert/strict';
import { cardFor, empty, move, note, order, read, recent, toggle, visits } from '../../public/assets/js/home/cards.js';

const DAY = 86400000;
const NOW = 20000 * DAY + 5000;
const ids = ['/lessons', '/topics', '/notes', '/english', '/english/writing', '/messages'];
const at = (state) => order(ids, state, NOW).map((c) => c.id);

test('a new person sees the usual order', () => {
    assert.deepEqual(order(ids, empty(), NOW), ids.map((id) => ({ id, why: 'role' })));
});

test('a page belongs to the closest card', () => {
    assert.equal(cardFor('/english/writing/new', ids), '/english/writing');
    assert.equal(cardFor('/english/idioms', ids), '/english');
    assert.equal(cardFor('/englishes', ids), null);
});

test('recent and frequent cards come first, and say why', () => {
    const s = note(empty(), '/messages', NOW);
    assert.equal(at(s)[0], '/messages');
    assert.equal(order(ids, s, NOW)[0].why, 'recency');
    const f = empty();
    for (let d = 6; d >= 4; d -= 1) for (let i = 0; i < 5; i += 1) note(f, '/notes', NOW - d * DAY);
    assert.equal(order(ids, f, NOW).find((c) => c.id === '/notes').why, 'frequency');
    assert.equal(visits(f, '/notes', NOW, 7), 15);
    assert.equal(visits(f, '/notes', NOW, 5), 5);
});

test('an old visit fades, and is forgotten after a month', () => {
    const s = note(empty(), '/messages', NOW - 40 * DAY);
    assert.deepEqual(recent(ids, s, NOW), []);
    note(s, '/messages', NOW);
    assert.equal(Object.keys(s.use['/messages'].days).length, 1);
});

test('pins win, in the person’s own order; hidden cards go', () => {
    const s = note(empty(), '/topics', NOW);
    toggle(s, 'pins', '/english');
    toggle(s, 'pins', '/notes');
    assert.deepEqual(at(s).slice(0, 3), ['/english', '/notes', '/topics']);
    assert.ok(move(s, '/notes', -1));
    assert.deepEqual(at(s).slice(0, 2), ['/notes', '/english']);
    assert.equal(move(s, '/notes', -1), false);
    assert.ok(move(s, '/notes', '/english'));
    assert.equal(at(s)[0], '/english');
    toggle(s, 'hide', '/english');
    assert.ok(!at(s).includes('/english') && !s.pins.includes('/english'));
    assert.equal(at(s).length, ids.length - 1);
});

test('broken storage starts afresh', () => {
    for (const bad of ['', 'null', '{', '[]', '{"pins":3,"hide":[1,"/a"]}']) assert.deepEqual(at(read(bad)), ids);
});
