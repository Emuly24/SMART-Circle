/** The board's pure parts, run with: node --test tests/js */
import assert from 'node:assert/strict';
import test from 'node:test';

const dir = '../../public/assets/js/board/';
const { bounds, caught, OneEuro, simplify, spin, transformed, translate } = await import(`${dir}board-geom.js`);
const { BoardState, clampView } = await import(`${dir}board-core.js`);
const { BoardInput, boardAsEvents } = await import(`${dir}board-input.js`);
const { decodeLesson, encodeLesson, packPoints, unpackPoints } = await import(`${dir}lesson-file.js`);
const { boardSvg } = await import(`${dir}board-svg.js`);

globalThis.requestAnimationFrame = () => 0;
const stroke = (id, pts, more = {}) => ({ type: 'stroke', id, t: pts[0][3] ?? 0, tool: 'pen', color: '#14213D', width: 7, points: pts.map(([x, y, p = 0.5, t = 0]) => [x, y, p, t]), ...more });
const shown = (state) => state.strokes.filter((s) => !state.removed.has(s.id)).map((s) => s.id);

/** An input without a screen: one pixel is one page unit. */
function studio() {
    const events = [];
    let now = 0;
    const canvas = { addEventListener() {}, setPointerCapture() {}, getBoundingClientRect: () => ({ left: 0, top: 0, width: 1600, height: 1000 }) };
    const renderer = { render() {}, over() {}, scale: 1, dpr: 1, offsetX: 0, offsetY: 0, paper: null, toPage: (x, y) => [x, y] };
    const input = new BoardInput(canvas, renderer, () => now, (e) => events.push(e));
    const e = (x, y, more = {}) => ({ pointerId: 1, pointerType: 'mouse', button: 0, buttons: 1, clientX: x, clientY: y, timeStamp: now, pressure: 0.5, preventDefault() {}, ...more });
    const drag = (points, more = {}) => {
        input.down(e(...points[0], more));
        for (const p of points.slice(1)) {
            now += 16;
            input.move(e(...p, more));
        }
        input.up(e(...points[points.length - 1], more));
    };
    return { input, events, drag, e, wait: (ms) => { now += ms; } };
}

/** The board a student sees at the end of these events. */
const replay = (events) => {
    const state = new BoardState();
    events.forEach((e) => state.apply(e));
    return state;
};

test('ink is stored small and comes back the same', async () => {
    const pts = [[10.5, 20.1, 0.55, 100], [11.2, 25.9, 0.6, 108], [1600, 0, 1, 90000]];
    assert.deepEqual(unpackPoints(packPoints(pts)), pts);
    const lesson = { title: 'Muli bwanji', durationMs: 5, audioMime: 'audio/mp4', events: [stroke('a', pts), { type: 'swap', t: 3, hide: ['a'], items: [stroke('b', pts, { rubs: [{ width: 44, points: pts }] })] }] };
    const { lesson: back, audio } = await decodeLesson(encodeLesson(lesson, new Blob(['voice'])));
    assert.deepEqual(back.events, lesson.events);
    assert.equal(await audio.text(), 'voice');
});

test('lessons recorded before (version 1) still open', async () => {
    const header = new TextEncoder().encode(JSON.stringify({ version: 1, durationMs: 9, audioMime: '', events: [stroke('a', [[1, 2, 0.5, 3]]), { type: 'laser', t: 4, points: [[1, 1, 1, 4]] }, { type: 'undo', t: 5, id: 'a' }] }));
    const start = new Uint8Array(8);
    start.set(new TextEncoder().encode('SCL1'));
    new DataView(start.buffer).setUint32(4, header.length, true);
    const { lesson, audio } = await decodeLesson(new Blob([start, header]));
    assert.equal(audio, null);
    const state = replay(lesson.events);
    assert.deepEqual(shown(state), []);
    assert.equal(state.lasers.length, 1, 'an old pointer line fades instead of staying');
});

test('smoothing calms a slow hand and thinning keeps the shape', () => {
    const f = new OneEuro();
    let worst = 0;
    for (let i = 0; i < 60; i++) worst = Math.max(worst, i > 10 ? Math.abs(f.next(100 + (i % 2 ? 1 : -1), i * 8) - 100) : (f.next(100 + (i % 2 ? 1 : -1), i * 8), 0));
    assert.ok(worst < 0.5, String(worst));
    const line = Array.from({ length: 100 }, (_, i) => [i * 5, i * 3, 0.5, i * 2]);
    assert.equal(simplify(line).length, 2);
    const corner = [...line, ...Array.from({ length: 50 }, (_, i) => [495, 297 + i * 5, 0.5, 200 + i])];
    assert.ok(simplify(corner).some((p) => p[0] === 495 && p[1] === 297));
    const slow = Array.from({ length: 100 }, (_, i) => [i, 0, 0.5, i * 50]);
    assert.ok(simplify(slow).length > 8, 'a slowly drawn line keeps its timing');
});

test('highlights and pointer lines stay until cleared; clearing them leaves the writing', () => {
    const { input, events, drag } = studio();
    drag([[100, 100], [300, 100]]);
    input.tool = 'highlighter';
    drag([[100, 200], [300, 200]]);
    input.tool = 'laser';
    drag([[100, 300], [300, 300]]);
    assert.equal(shown(input.state).length, 3);
    assert.equal(shown(replay(events)).length, 3);
    assert.equal(input.clear('marks'), true);
    assert.equal(shown(replay(events)).length, 1);
    assert.equal(input.clear('marks'), false);
    input.undo();
    assert.equal(shown(replay(events)).length, 3);
});

test('the eraser takes only the ink it touches, and never the notes', () => {
    const { input, events, drag } = studio();
    input.addNotes({ html: '<p>Notes</p>', h: 400, title: 'Notes' });
    drag([[100, 500], [900, 500]]);
    input.tool = 'eraser';
    drag([[500, 200], [500, 300]]);
    assert.equal(events.filter((e) => e.type === 'rub').length, 0, 'touching nothing records nothing');
    drag([[500, 420], [500, 600]]);
    const state = replay(events);
    assert.equal(state.strokes.filter((s) => s.type === 'rub').length, 1);
    assert.equal(state.notes.length, 1);
});

test('erase page blanks the board, the next page is blank, and undo crosses pages', () => {
    const { input, events, drag } = studio();
    input.addNotes({ html: '<p>Notes</p>', h: 400, title: 'Notes' });
    drag([[100, 500], [900, 500]]);
    input.clear('page');
    assert.ok(input.state.isBlank);
    assert.ok(replay(events).isBlank);
    input.goToPage(1);
    assert.ok(input.state.isBlank);
    drag([[1, 1], [50, 50]]);
    input.undo();
    assert.equal(input.state.pageIndex, 1);
    input.undo();
    assert.equal(input.state.pageIndex, 0, 'nothing left here, so the last step of the page before');
    const state = replay(events);
    assert.equal(state.notes.length, 1);
    assert.equal(shown(state).length, 1);
    input.redo();
    assert.ok(replay(events).isBlank);
});

test('hiding the notes gives a blank page to write on and loses nothing', () => {
    const { input, events } = studio();
    input.addNotes({ html: '<p>Notes</p>', h: 1500, title: 'Notes' });
    assert.equal(input.state.page.h, 1500, 'a long section makes a longer page, never a second one');
    input.showNotes(false);
    assert.equal(replay(events).notes.length, 0);
    input.undo();
    assert.equal(replay(events).notes.length, 1);
});

test('choose, move, copy, restyle and delete', () => {
    const { input, events, drag } = studio();
    drag([[200, 200], [300, 200], [300, 300]]);
    input.tool = 'eraser';
    input.penWidth = 4;
    drag([[250, 150], [250, 250]]);
    input.tool = 'select';
    drag([[150, 150], [350, 150], [350, 350], [150, 350], [150, 160]]);
    assert.equal(input.selection.items.length, 1);
    drag([[250, 250], [450, 350]]);
    const [moved] = shown(input.state).map((id) => input.state.strokes.find((s) => s.id === id)).filter((s) => s.type === 'stroke');
    assert.deepEqual(moved.points[0].slice(0, 2), [400, 300]);
    assert.equal(moved.rubs.length, 1, 'what was erased stays erased after moving');
    input.restyleSelection({ color: '#C62828' });
    input.duplicateSelection();
    const reds = replay(events);
    assert.equal(shown(reds).filter((id) => reds.strokes.find((s) => s.id === id).color === '#C62828').length, 2);
    input.deleteSelection();
    input.undo();
    input.undo();
    input.undo();
    input.undo();
    const first = replay(events);
    const back = shown(first).map((id) => first.strokes.find((s) => s.id === id)).find((s) => s.type === 'stroke');
    assert.deepEqual(back.points[0].slice(0, 2), [200, 200]);
});

test('two fingers scroll and never draw; a two-finger tap undoes', () => {
    const { input, events, drag, e } = studio();
    drag([[100, 100], [200, 100]]);
    input.commit({ type: 'space', t: 0, h: 2400 });
    const a = { pointerType: 'touch', pointerId: 5 };
    const b = { pointerType: 'touch', pointerId: 6 };
    input.down(e(400, 600, a));
    input.move(e(404, 602, a));
    input.down(e(500, 600, b));
    input.move(e(404, 400, a));
    input.move(e(500, 400, b));
    input.up(e(404, 400, a));
    input.up(e(500, 400, b));
    assert.equal(shown(input.state).length, 1, 'the first finger left no mark');
    assert.ok(input.state.page.view.y > 90);
    assert.equal(replay(events).page.view.y, input.state.page.view.y, 'the replay scrolls with it');
    input.down(e(400, 600, a));
    input.down(e(500, 600, b));
    input.up(e(400, 600, a));
    input.up(e(500, 600, b));
    assert.equal(shown(input.state).length, 0);
});

test('a resting palm is ignored while the Pencil writes', () => {
    const { input, e, drag } = studio();
    const pen = { pointerType: 'pen', pointerId: 9 };
    input.down(e(100, 100, pen));
    input.down(e(700, 900, { pointerType: 'touch', pointerId: 2 }));
    input.move(e(150, 120, pen));
    input.up(e(150, 120, pen));
    assert.equal(input.touches.size, 0);
    assert.equal(input.fingersDraw, false);
    drag([[300, 300], [400, 400]], { pointerType: 'touch', pointerId: 3 });
    assert.equal(shown(input.state).length, 1);
});

test('the speaking pointer finds typed lines, is replayed, and stays until cleared', () => {
    const { input, events, drag } = studio();
    input.textCentred = false;
    input.addText('v = u + at', [200, 300]);
    input.tool = 'point';
    drag([[230, 290], [232, 291]]);
    const { focus } = replay(events).page;
    assert.ok(focus.rect[0] <= 200 && focus.rect[1] <= 290);
    input.clear('marks');
    assert.equal(replay(events).page.focus, null);
});

test('a new part can begin from this board, and undo still reaches back', () => {
    const { input, drag } = studio();
    drag([[100, 100], [200, 100]]);
    drag([[100, 300], [200, 300]]);
    input.undo();
    const start = input.asEvents();
    assert.ok(start.every((e) => e.t === 0));
    assert.equal(shown(replay(start)).length, 1);
    const later = [];
    input.emit = (e) => later.push(e);
    input.redo();
    assert.equal(shown(replay([...start, ...later])).length, 2);
    assert.equal(boardAsEvents(input.state).filter((e) => e.type === 'stroke').length, 2);
});

test('geometry: bounds, turning, loops and the edge of a page', () => {
    const s = stroke('a', [[0, 0], [10, 0]]);
    assert.deepEqual(bounds([s]), [-3.5, -3.5, 13.5, 3.5]);
    const turned = transformed(s, spin(0, 0, 2, Math.PI / 2), 'b', 7);
    assert.deepEqual(turned.points[1].slice(0, 2), [0, 20]);
    assert.equal(turned.width, 14);
    const label = transformed({ type: 'text', id: 't', x: 0, y: 0, size: 30, text: 'x', color: '', align: 'left' }, translate(5, 6), 'u', 0);
    assert.deepEqual([label.x, label.y, label.rot], [5, 6, undefined]);
    assert.ok(caught(s, [[-5, -5], [20, -5], [20, 5], [-5, 5]]));
    assert.ok(!caught(s, [[-5, -5], [3, -5], [3, 5], [-5, 5]]));
    assert.deepEqual(clampView({ x: -5, y: 9999, z: 2 }, 1500), { x: 0, y: 1000, z: 2 });
});

test('a drawing becomes an SVG with nothing unsafe in it', () => {
    const svg = boardSvg([stroke('a', [[10, 10], [50, 50], [90, 10]]), { type: 'text', id: 't', x: 20, y: 80, size: 30, text: '<script>H_2O', color: '#14213D', align: 'left' }, { type: 'rub', id: 'r', width: 20, points: [[50, 40, 1, 0], [50, 60, 1, 0]] }]);
    assert.ok(svg.startsWith('<svg') && svg.includes('mask="url(#r0)"') && svg.includes('&lt;script&gt;'));
    assert.ok(!svg.includes('<script') && !svg.includes('NaN'));
});

const { captionAt, chapterAt, chaptersOf, marksOf } = await import(`${dir}chapters.js`);

test('chapters follow the notes on the board', () => {
    const note = (t, id, title, src) => ({ type: 'notes', t, id, title, html: '', y: 0, h: 10, ...(src ? { src } : {}) });
    const page = (t, index) => ({ type: 'page', t, index });
    // The board began with two pages of notes; page 1 was showing.
    const began = [page(0, 0), note(0, 'a', 'Speed', { note: 4, block: 9 }), page(0, 1), note(0, 'b', 'Velocity'), page(0, 0)];
    assert.deepEqual(chaptersOf([...began, page(60000, 1), page(62000, 0), page(90000, 1), note(120000, 'c', 'Examples')]), [
        { t: 0, title: 'Speed', note: 4, block: 9 }, { t: 90000, title: 'Velocity' }, { t: 120000, title: 'Examples' },
    ], 'a page shown for two seconds is not a chapter');
    assert.deepEqual(chaptersOf([note(30000, 'a', 'Speed')]).map((c) => c.title), ['Beginning', 'Speed']);
    assert.deepEqual(chaptersOf([note(0, 'a', 'Speed')]), [], 'one chapter is no chapter list');
    const list = [{ t: 0 }, { t: 10 }];
    assert.deepEqual([-1, 0, 9, 10, 99].map((t) => chapterAt(list, t)), [-1, 0, 0, 1, 1]);
});

test('the timeline joins near marks and captions show only while spoken', () => {
    const marks = marksOf([stroke('a', [[0, 0, 1, 1000], [9, 9, 1, 2000]]), stroke('b', [[0, 0, 1, 2010]]), { type: 'focus', t: 50000, rect: [1, 1, 1, 1] }, { type: 'focus', t: 60000 }], 100000);
    assert.deepEqual(marks.map((m) => [m.kind, m.from]), [['ink', 10], ['point', 500]]);
    const cues = [{ t: 0, end: 500, text: 'a' }, { t: 1000, end: 2000, text: 'b' }];
    assert.deepEqual([0, 700, 1000, 2000].map((t) => captionAt(cues, t)?.text), ['a', undefined, 'b', undefined]);
    assert.equal(captionAt([], 5), null);
});

/* ---------- Tidy shapes and symbols ---------- */

const { recogniseShapes, resample } = await import(`${dir}shapes.js`);
const { ALL, cloud, drawn, recogniseSymbol } = await import(`${dir}symbols.js`);
const { isPlain, pieces } = await import(`${dir}ink-gl.js`);
/** The same shake of the hand every time. */
const shaky = (path, size = 4) => resample(path, 70).map(([x, y], i) => [x + size * Math.sin(i * 0.31 + 1), y + size * Math.cos(i * 0.23)]);
const round = (cx, cy, a, b, from = 0, to = 360) => Array.from({ length: 50 }, (_, i) => {
    const t = ((from + ((to - from) * i) / 49) * Math.PI) / 180;
    return [cx + a * Math.cos(t), cy + b * Math.sin(t)];
});
const best = (...strokes) => recogniseShapes(strokes)[0];

test('drawings become the shape that was meant', () => {
    const cases = {
        circle: [round(400, 400, 130, 130)], ellipse: [round(400, 400, 220, 110)], line: [[[100, 100], [500, 140]]], arc: [round(400, 400, 160, 160, 200, 340)],
        rectangle: [[[100, 100], [420, 100], [420, 260], [100, 260], [100, 100]]], square: [[[100, 100], [320, 100], [320, 320], [100, 320], [100, 100]]],
        'right-triangle': [[[100, 100], [100, 320], [420, 320], [100, 100]]], triangle: [[[100, 300], [440, 300], [340, 100], [100, 300]]],
        parallelogram: [[[100, 250], [350, 250], [450, 90], [200, 90], [100, 250]]], angle: [[[420, 90], [150, 300], [470, 300]]],
    };
    for (const [name, strokes] of Object.entries(cases)) assert.equal(best(...strokes.map((s) => shaky(s)))?.name, name);
    const small = (s) => shaky(s, 1.5);
    assert.equal(best(small([[100, 100], [420, 100]]), small([[375, 65], [420, 100], [375, 135]])).name, 'arrow');
    assert.equal(best(small([[100, 300], [500, 300]]), small([[300, 100], [300, 500]])).name, 'axes');
    assert.equal(best(small([[100, 200], [112, 150], [100, 100]]), small([[100, 100], [400, 100]])).name, 'division');
    assert.equal(best(small([[100, 300], [600, 300]]), ...[150, 250, 350, 450].map((x) => [[x, 285], [x, 315]])).name, 'number-line');
});

test('a tidy circle is round, a tidy right angle is square, and letters are left alone', () => {
    const [ring] = best(shaky(round(400, 400, 130, 130))).paths;
    const [cx, cy] = [0, 1].map((k) => (Math.max(...ring.map((p) => p[k])) + Math.min(...ring.map((p) => p[k]))) / 2);
    ring.forEach(([x, y]) => assert.ok(Math.abs(Math.hypot(x - cx, y - cy) - 130) < 8));
    const [[a, b, c]] = best(shaky([[100, 100], [100, 320], [420, 320], [100, 100]])).paths;
    assert.ok(Math.abs((a[0] - b[0]) * (c[0] - b[0]) + (a[1] - b[1]) * (c[1] - b[1])) < 60);
    assert.deepEqual(recogniseShapes([round(30, 30, 20, 25)]), []);
    assert.deepEqual(recogniseShapes([]), []);
});

test('symbols are read whatever the order and direction of the strokes', () => {
    const shapes = { '∫': '~55,8 42,0 32,15 25,100 15,190 5,198 -8,185', π: '~0,8 15,0 75,0/20,0 15,80/~52,0 50,65 65,78', Σ: '60,0 0,0 35,50 0,100 60,100', '≠': '0,20 100,20/0,55 100,55/75,-15 25,90' };
    for (const [text, ink] of Object.entries(shapes)) {
        const strokes = drawn(ink).map((s) => shaky(s, 1.5).reverse()).reverse();
        const [first] = recogniseSymbol(strokes);
        assert.equal(first.text, text);
        assert.ok(first.sure && first.special);
    }
    const [seven] = recogniseSymbol([shaky([[0, 0], [55, 0], [20, 100]], 1.5)]);
    assert.equal(seven.text, '7');
    assert.equal(seven.special, false);
    assert.equal(new Set(ALL).size, ALL.length);
});

test('the author\'s own way of writing a symbol counts', () => {
    const odd = [shaky([[0, 0], [90, 0], [90, 90], [30, 90], [30, 30], [60, 30]], 1)];
    assert.notEqual(recogniseSymbol(odd)[0].text, 'Q');
    const own = [{ text: 'Q', points: cloud(odd), strokes: 1 }];
    assert.equal(recogniseSymbol([shaky([[0, 0], [90, 0], [90, 90], [30, 90], [30, 30], [60, 30]], 2)], own)[0].text, 'Q');
});

test('ink for the graphics chip runs from the first to the last point without gaps', () => {
    const s = stroke('s', [[0, 0], [50, 20], [100, 10], [160, 80]]);
    const list = pieces(s);
    assert.deepEqual(list[0].slice(0, 2), [0, 0]);
    assert.deepEqual(list[list.length - 1].slice(2, 4), [160, 80]);
    for (let i = 1; i < list.length; i++) assert.deepEqual(list[i].slice(0, 2), list[i - 1].slice(2, 4));
    assert.equal(pieces(stroke('dot', [[5, 5]])).length, 1);
    assert.ok(isPlain(s));
    assert.ok(!isPlain({ ...s, tool: 'highlighter' }));
    assert.ok(!isPlain({ ...s, rubs: [{}] }));
});

test('a tidied drawing is saved with the lesson and replays; undo in the lesson brings the ink back', async () => {
    const ink = stroke('a', [[1, 1], [50, 60, 0.5, 30]]);
    const circle = { type: 'shape', id: 'b', t: 500, key: 'circle', color: '#14213D', width: 5, paths: [[[1, 1], [9, 9]]], labels: [], raw: ['a'] };
    const events = [ink, { type: 'swap', t: 500, hide: ['a'], items: [circle], settle: true }];
    const { lesson } = await decodeLesson(encodeLesson({ durationMs: 900, events, audioMime: '' }, null));
    const state = new BoardState();
    lesson.events.forEach((e) => state.apply(e));
    assert.deepEqual(shown(state), ['b']);
    assert.deepEqual(state.strokes[1].raw, ['a']);
    state.apply({ type: 'undo', ids: ['b'] });
    state.apply({ type: 'redo', ids: ['a'] });
    assert.deepEqual(shown(state), ['a']);
});

/* ---------- Objects: maths, science and practicals ---------- */

const chem = await import(`${dir}chemistry.js`);
const { clean, defaults, drawObject, makeObject, OBJECTS, stepsOf } = await import(`${dir}objects.js`);
const maths = await import(`${dir}objects-maths.js`);
const { solveRight } = await import(`${dir}objects-geometry.js`);
const { circuit, forces, image, motion, resultant } = await import(`${dir}objects-physics.js`);
const { PRACTICALS } = await import(`${dir}practicals.js`);

test('equations are balanced, ions and brackets too', () => {
    const solve = (text) => {
        const [l, r] = chem.sides(text).map(chem.side);
        return chem.balance(l, r);
    };
    assert.deepEqual(solve('H2 + O2 -> H2O'), [2, 1, 2]);
    assert.deepEqual(solve('Ca(OH)2 + HCl = CaCl2 + H2O'), [1, 2, 1, 2]);
    assert.deepEqual(solve('MnO4^- + Fe^2+ + H+ -> Mn^2+ + Fe^3+ + H2O'), [1, 5, 8, 1, 5, 4]);
    assert.deepEqual(solve('Cu + HNO3 -> Cu(NO3)2 + NO + H2O'), [3, 8, 3, 2, 4]);
    assert.equal(solve('H2 -> O2'), null);
    const [l, r] = chem.sides('2H2(g) + O2(g) -> 2H2O(l)').map(chem.side);
    assert.ok(chem.isBalanced(l, r));
    assert.equal(chem.write(l), '2H2(g) + O2(g)');
    assert.throws(() => chem.side('NACL'), /not an element/);
    assert.throws(() => chem.side('Ca(OH2'), /not closed/);
    // Charge counts: the atoms alone would agree here.
    assert.ok(!chem.isBalanced(chem.side('Cu^2+ + e-'), chem.side('Cu')));
});

test('the working is right: long division, roots, polynomials, triangles', () => {
    for (const [a, b] of [[7384, 26], [1005, 5], [9999, 24], [5, 8], [80640, 8]]) {
        const r = maths.longDivision(String(a), String(b));
        assert.equal(Number(r.quotient), Math.floor(a / b));
        assert.equal(r.rest, a % b);
    }
    assert.equal(maths.longDivision('75.3', '8', 3).quotient, ' 9412');
    assert.throws(() => maths.longDivision('12', '0'));
    assert.deepEqual(maths.squareRoot('1156').steps.map((s) => s.q), [3, 4]);
    assert.deepEqual(maths.squareRoot('2', 3).steps.map((s) => s.q), [1, 4, 1, 4]);
    const d = maths.dividePolynomials(maths.polynomial('2x^3 - 3x^2 + 4x - 5'), maths.polynomial('x - 2'));
    assert.deepEqual([d.quotient, d.rest], [[2, 1, 6], [7]]);
    assert.deepEqual([...maths.polynomial('−x^2 + 3')], [-1, 0, 3]);
    assert.equal(Math.round(solveRight({ b: 10, A: 60 }).c), 20);
    assert.throws(() => solveRight({ a: 5, c: 4 }), /longest/);
    assert.deepEqual(maths.relation('lim_{x->0} f = 1'), ['lim_{x->0} f', '=', '1']);
    assert.equal(maths.logic('p -> q').run({ p: true, q: false }), false);
    assert.equal(maths.logic('not (p and q)').run({ p: true, q: true }), false);
    assert.deepEqual(maths.inequalities('-1 < x <= 4'), [{ low: { at: -1, op: '>' }, high: { at: 4, op: '≤' } }]);
});

test('the physics is right: circuits, images, forces and motion', () => {
    assert.ok(Math.abs(circuit({ kind: 'parallel', resistors: '2, 3, 6', cells: 4, volts: 1.5 }).current - 6) < 1e-9);
    assert.equal(circuit({ kind: 'series', resistors: '2, 4', cells: 2, volts: 1.5 }).current, 0.5);
    assert.ok(Math.abs(image('convexlens', 10, 25).at - 50 / 3) < 1e-9);
    assert.equal(image('convexlens', 10, 6).real, false);
    assert.equal(image('concavemirror', 10, 10), null);
    assert.equal(image('convexmirror', 10, 10).size, 0.5);
    assert.equal(resultant(forces('weight, down, 20\nreaction, up, 20')).size, 0);
    assert.equal(resultant(forces('a, right, 3\nb, up, 4')).size, 5);
    assert.equal(motion({ points: '0, 0\n4, 12\n10, 12\n16, 0' }).area, 132);
});

test('every object draws with its first values and at every step, without a stray number', () => {
    for (const key of Object.keys(OBJECTS)) {
        const { all } = stepsOf(key, defaults(key));
        for (let step = 0; step <= all; step++) {
            const d = drawObject(key, { ...defaults(key), step });
            assert.ok(d.paths.length + d.labels.length > 0 || step === 0, key);
            const n = [...d.paths.flat(2), ...d.fills.flatMap((f) => f.pts.flat()), ...d.labels.flatMap((l) => [l.x, l.y, l.size])];
            assert.ok(n.every(Number.isFinite), key);
        }
        OBJECTS[key].note?.(clean(key, {}));
    }
});

test('a changed object stays where it was moved to', () => {
    const at = { color: '#14213D', width: 4, id: 'a', t: 0 };
    const first = makeObject('angle', { size: 40 }, { ...at, at: [500, 400] });
    const moved = transformed(first, translate(200, 50), 'b', 1);
    const next = makeObject('angle', { ...moved.object.v, size: 60 }, { ...at, m: moved.object.m });
    // The corner of the angle is the first point of its first line.
    assert.deepEqual(next.paths[0][0], moved.paths[0][0]);
    assert.equal(next.object.v.size, 60);
    assert.equal(clean('angle', { size: 900 }).size, 360);
});

test('practicals: the diagram exists and every part is filled in', () => {
    for (const p of PRACTICALS) {
        assert.ok(p.needs.length && p.steps.length >= 4 && p.safe && p.see && p.words, p.name);
        if (p.object) drawObject(p.object[0], { ...defaults(p.object[0]), ...p.object[1] });
    }
    assert.ok(new Set(PRACTICALS.map((p) => p.subject)).has('Agriculture'));
});

test('words in an object are escaped in the SVG', () => {
    const item = makeObject('workings', { lines: '<img src=x> = "1"' }, { color: '#14213D', width: 4, id: 'a', t: 0 });
    assert.ok(!boardSvg([item]).includes('<img'));
});
