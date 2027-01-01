import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { DRILLS, EQUATIONS, atoms, make, n } from '../../public/assets/js/practice/drills.js';
import { check } from '../../public/assets/js/practice/mark.js';
import { inline } from '../../public/assets/js/practice/markup.js';
import { seeded } from '../../public/assets/js/english/questions.js';

test('the device marks like the server', () => {
    for (const { type, data, cases } of JSON.parse(readFileSync(new URL('../fixtures/marking.json', import.meta.url)))) {
        for (const [answer, score] of Object.entries(cases)) {
            assert.equal(check(type, data, answer), { 1: 'got_it', 0.5: 'partly', 0: 'not_yet' }[score], `${type} ${JSON.stringify(data)} ${answer}`);
        }
    }
    assert.equal(check('drawing', {}, 'x'), null);
    assert.equal(check('fields', { answer: [2, -1] }, '2,-1'), 'got_it');
    assert.equal(check('fields', { answer: [2, 1] }, '2,'), 'not_yet');
});

test('the makers in PHP and here are the same', () => {
    const php = readFileSync(new URL('../../src/Support/PracticeDrills.php', import.meta.url), 'utf8');
    assert.deepEqual([...php.matchAll(/^ {8}'([a-z-]+)' => \['/gm)].map((m) => m[1]).sort(), Object.keys(DRILLS).sort());
});

test('every made-up question makes sense', () => {
    for (const key of Object.keys(DRILLS)) {
        const asks = new Set();
        for (let s = 1; s <= 250; s++) {
            const q = make(key, seeded(s * 7919));
            const at = `${key} ${s}: ${JSON.stringify(q)}`;
            asks.add(q.ask);
            const words = [q.ask, ...q.steps, ...q.hints].join(' ');
            assert.ok(!/\bNaN\b|undefined|Infinity|null|\+ −|− −|object|--| 1x|[MT]_[a-z]|\bfrac(?!\{)/.test(words), at);
            assert.ok(q.steps.length > 0 && q.hints.length > 0 && q.hints.length < 4, at);
            assert.ok(!/frac\{|\^\{|_\{/.test(inline(words)), at + inline(words));
            if (q.fields) {
                assert.equal(q.fields.length, q.answer.length, at);
                assert.ok(q.answer.every(Number.isInteger), at);
            } else if (q.options) {
                assert.equal(new Set(q.options).size, 4, at);
                assert.ok(q.options.includes(q.answer), at);
            } else {
                assert.ok(Number.isFinite(q.answer), at);
                // The last step shows an answer that is marked right.
                const shown = (q.steps.join(' ').match(/−?[\d,]+(?:\.\d+)?(?!\d)/g) ?? []).map((x) => x.replace('−', '-'));
                assert.ok(key === 'probability' || key === 'fraction-add' || shown.some((x) => check('numeric', { answer: q.answer, tolerance_pct: q.tol ?? 1 }, x) === 'got_it'), at);
                if (q.need) assert.ok(q.unit, at);
            }
        }
        assert.ok(asks.size >= 6, `${key} gives only ${asks.size} different questions`);
    }
    assert.equal(make('no-such'), null);
    assert.equal(make('constructor'), null);
});

test('equations are balanced', () => {
    for (const { left, right, c } of EQUATIONS) {
        assert.deepEqual(atoms(left, c), { ...atoms(left, c), ...atoms(right, c.slice(left.length)) }, left.join(' + '));
        assert.deepEqual(Object.keys(atoms(left, c)).sort(), Object.keys(atoms(right, c.slice(left.length))).sort());
    }
});

test('numbers and letters', () => {
    assert.deepEqual([n(1234567.891), n(-0.5), n(0.12345), n(2), n(-0), n(1000.1234)], ['1,234,567.891', '−0.5', '0.123', '2', '0', '1,000.123']);
    assert.equal(inline('H_2O <b> x^{2} frac{1}{2}'), 'H<sub>2</sub>O &#60;b&#62; x<sup>2</sup> <span class="frac"><span class="frac__n">1</span><span class="frac__d">2</span></span>');
});
