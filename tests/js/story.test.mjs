import test from 'node:test';
import assert from 'node:assert/strict';
import { plan, at } from '../../public/assets/js/story.js';

const scenes = { a: { words: 5 }, b: { words: 40 }, end: { seconds: 5, words: 0 } };

test('the film: short scenes, long texts longer, the end as long as it says, unknown scenes left out', () => {
    const s = plan('a* x a b end', scenes);
    assert.deepEqual(s.map((x) => [x.key, x.short, x.ms]), [['a', true, 2500], ['a', false, 6000], ['b', false, 12800], ['end', false, 5000]]);
    assert.equal(plan('a*', scenes, true)[0].ms, 3500);
});

test('which scene plays at a moment', () => {
    const s = plan('a* b end', scenes);
    assert.deepEqual(at(s, 0), { i: 0, start: 0, inside: 0 });
    assert.deepEqual(at(s, 2500), { i: 1, start: 2500, inside: 0 });
    assert.deepEqual(at(s, 1e9), { i: 2, start: 15300, inside: 5000 });
});
