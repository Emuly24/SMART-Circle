// The English playground: questions are fair, come only from what was read, and mastery brings back what was missed.
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { GAP, gapOf, grade, makeQuestions, mastery, nearly, seeded } from '../../public/assets/js/english/questions.js';
import { due, ids, pack, put, unpack } from '../../public/assets/js/english/store.js';

const chunk = (topic, n = 1) => JSON.parse(readFileSync(new URL(`../../database/english/${topic}/${String(n).padStart(3, '0')}.json`, import.meta.url)));
const ASKS = {
    prepositions: ['gap', 'meaning', 'trio', 'match'], 'phrasal-verbs': ['gap', 'meaning', 'term', 'trio', 'match'], idioms: ['gap', 'meaning', 'term', 'trio', 'match'],
    collocations: ['gap', 'meaning', 'trio', 'match'], 'confusable-words': ['gap', 'meaning', 'match'], tenses: ['gap', 'kind', 'trio', 'match'], 'verb-forms': ['forms', 'meaning', 'match'],
    'question-tags': ['gap', 'trio', 'match'], 'adjective-order': ['order'], registers: ['gap', 'meaning', 'term', 'kind', 'trio', 'match'],
};

test('every topic: whole, fair questions from the entries given', () => {
    for (const [slug, asks] of Object.entries(ASKS)) {
        const entries = [...chunk(slug), ...chunk(slug, 2)];
        const known = new Set(entries.map((e) => e.i));
        for (const mode of ['mastery', 'sprint', 'trio', 'match'].filter((m) => !['trio', 'match'].includes(m) || asks.includes(m))) {
            const qs = makeQuestions({ slug, asks, entries, mode, count: 40, random: seeded(7) });
            assert.ok(qs.length >= (mode === 'trio' ? 3 : mode === 'match' ? 1 : 8), `${slug} ${mode}: ${qs.length}`);
            for (const q of qs) {
                assert.ok(q.ids.every((i) => known.has(i)));
                if (q.type === 'choose') {
                    assert.equal(q.options.filter((o) => o.toLowerCase() === q.answer.toLowerCase()).length, 1, JSON.stringify(q));
                    assert.equal(new Set(q.options.map((o) => o.toLowerCase())).size, q.options.length, JSON.stringify(q));
                    assert.ok(q.options.length >= 2 && q.why && q.options.every(Boolean), JSON.stringify(q));
                    assert.ok(!(q.text ?? '').includes('**'));
                    if (mode === 'trio') assert.equal(q.lines.length, 3);
                }
                if (q.type === 'match') assert.equal(new Set(q.rights).size, q.pairs.length);
                if (q.type === 'type') assert.equal(grade(q, q.accept[0]), 'got_it');
            }
        }
    }
});

test('every example with bold words gives a gap', () => {
    for (const slug of ['prepositions', 'phrasal-verbs', 'idioms', 'registers', 'collocations', 'question-tags', 'tenses', 'confusable-words']) {
        const all = [...chunk(slug), ...chunk(slug, 2)];
        const bad = all.filter((e) => { const g = gapOf(slug, e); return !g || g.text.split(GAP).length !== 2; });
        assert.ok(bad.length <= all.length * .05, `${slug}: ${bad.length} without, such as ${JSON.stringify(bad[0])}`);
    }
});

test('the small word of a phrasal verb is taken from the right place', () => {
    assert.deepEqual(gapOf('phrasal-verbs', { k: 'up', x: '**Give** the cup **up**, upside or not.' }), { text: `Give the cup ${GAP}, upside or not.`, answer: 'up' });
    assert.equal(gapOf('phrasal-verbs', { k: 'up with', x: 'I **put up with** it.' }).text, `I put ${GAP} it.`);
});

test('marking is kind', () => {
    const q = { type: 'type', accept: ['learnt', 'learned'], answer: 'learnt or learned' };
    assert.equal(grade(q, ' Learned '), 'got_it');
    assert.equal(grade(q, 'lernt'), 'partly');
    assert.equal(grade(q, 'learn'), 'partly');
    assert.equal(grade(q, 'taught'), 'not_yet');
    assert.equal(grade({ type: 'choose', answer: 'up' }, 'up', 2), 'partly');
    assert.ok(nearly('recieve', 'receive') && !nearly('go', 'do') && !nearly('went', 'went'));
});

test('mastery: a missed question returns until it is right twice', () => {
    const m = mastery(['a', 'b', 'c', 'd', 'e']);
    const seen = [];
    let missed = false;
    while (m.next()) {
        const q = m.next();
        seen.push(q);
        if (q === 'a' && !missed) { missed = true; m.answered('not_yet'); } else m.answered('got_it');
    }
    assert.deepEqual(seen, ['a', 'b', 'c', 'd', 'a', 'e', 'a']);
});

test('what was read: one bit each', () => {
    let b = new Uint8Array(0);
    for (const i of [1, 8, 9216, 77]) b = put(b, i, true);
    b = unpack(pack(put(b, 77, false)));
    assert.deepEqual(ids(b), [1, 8, 9216]);
    assert.ok(pack(b).length < 1600);
    assert.equal(due({ since: 19, later: 0 }), false);
    assert.equal(due({ since: 20, later: Date.now() + 1000 }), false);
    assert.equal(due({ since: 20, later: 0 }), true);
});
