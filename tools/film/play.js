/*
 * The short film (src/Application/Story/Play.php), played like theatre on film: the camera cuts to whoever speaks, people turn to each other,
 * hand things over, walk in and out. Developers only. Every scene has one or more sets; a set is one place with some of the lines.
 */
import { C, LOOKS, Actor, TAU, clamp, lerp, ease, back, between, during, rnd, dot, box, limb, track } from './rig.js';
import * as P from './places.js';
import * as T from './things.js';
import { Film, hop, thoughts, stars, rings, hearts, paperBall } from './film.js';

const { INK } = T;
/** Faces. */
const MOOD = {
    tired: { smile: -.25, worry: .6, lid: .3 }, sad: { smile: -.55, worry: .95, lid: .15 }, hurt: { smile: -.2, worry: .8, lid: .2 }, unsure: { smile: -.1, worry: .65 }, calm: { smile: .25 }, kind: { smile: .55, cheek: .7 },
    hope: { smile: .35, worry: .25, brow: .6 }, ask: { smile: .1, brow: .7, worry: .2 }, think: { smile: 0, worry: .3, eyeY: -.6 }, glad: { smile: .95, cheek: 1, brow: .3 }, wow: { smile: .8, cheek: 1, brow: 1.3 }, moved: { smile: .6, worry: .5, cheek: 1, brow: .3 }, serious: { smile: .05, worry: .15 },
};
/** [[time, value], …] that stays at each value and then moves to the next one within d seconds. */
const hold = (list, d = .35) => { const out = []; list.sort((a, b) => a[0] - b[0]).forEach(([t, v], i) => { if (!i) return out.push([t, v]); const p = out[out.length - 1]; out.push([Math.max(p[0] + .01, t), p[1]], [Math.max(p[0] + .02, t + d), v]); }); return out; };
const walk = (...k) => k;
/** When a word of a line is said. i: the line within its set. */
const at = (m, i, word) => { const l = m.says[i], n = l.words.indexOf(word); if (n < 0) throw new Error('No such word: ' + word); return lerp(l.a, l.b, n / l.words.length); };

const TABLE = 496, SEAT = 606;
const atTable = (x, more = {}) => ({ x, y: SEAT, sit: 1, table: 1, ...more });
const onBench = (x, more = {}) => ({ x, y: SEAT, sit: 1, ...more });
const NIGHT = (g, t, o = {}) => { P.home(g, t, o.hour || 0); };
const turned = (fn) => (g, t) => { g.save(); g.scale(-1, 1); fn(g, t); g.restore(); };
/** The class: a = the board with the teacher, b = looking at the students. */
const classBoard = (text) => (g, t, set) => { g.save(); g.translate(250, 0); P.classroom(g, t, (q) => text.forEach((w, i) => P.text(q, w, -526, 156 + i * 52, i ? 27 : 38, i ? '#FFE08A' : '#F3F7F2', { align: 'left', weight: 600 }))); g.restore(); };
const classWindows = (g, t) => { g.save(); g.translate(-400, 0); P.classroom(g, t, null); g.restore(); };
const ROWS = [[-236, 'mate1'], [0, 'mate2'], [236, 'mate3'], [-440, 'mate4'], [440, 'mate1']];
/** The students at the back. do: their poses */
function rows(m, poses, mood, still) { return ROWS.map(([x, key], i) => new Actor(key, { x, y: 596, k: 1.0, sit: 1, table: 1, turn: [[0, i % 2 ? .25 : -.25], [3 + i, i % 2 ? -.2 : .2]], pose: poses(i), ...faces(mood(i)) })); }
const faces = (list) => { const out = {}; for (const n of ['smile', 'worry', 'lid', 'brow', 'cheek', 'eyeY']) out[n] = hold(list.map(([t, name]) => [t, MOOD[name][n] || 0])); return out; };
const desks = (g) => { for (const [x] of ROWS) P.desk(g, x, 596, .72); };
const DESK = (x, more) => ({ x, y: 690, k: 1.3, sit: 1, table: 1, ...more });

/**
 * name, scene, which lines, [lead, silence before each line …, tail], direction(m, f).
 * Direction: place, people {key: tracks}, shots, back (behind the people), front (before them), air (over everything), insert (a screen or page that fills
 * the picture), music, cues, enter (cut, slide or fade), sign (a small card that says when it is).
 */
export const SETS = [
    /* 1 ------------------------------------------------------------------------------------------------ */
    ['torch', 'torch', [0, 1], [2.3, 0, 1.0, 1.7], (m, f) => { const ball = m.b[0] + .25, end = m.b[1] + .5, on = (t) => t < end ? 1 : Math.sin(t * 40) > 0 && t < end + .5 ? .8 : lerp(.55, .0, between(t, end + .5, m.end - .3)); return {
        sign: 'Late evening', near: 1.16, music: 'low', place: NIGHT, cues: [[0, 'night'], [ball + .1, 'whoosh'], [m.b[1] + .15, 'tap']],
        back: (g, t) => T.torchLight(g, 0, TABLE, t, on(t)), people: {
            tadala: atTable(-104, { mood: [[0, 'tired'], [ball, 'sad']], turn: [[0, .1]], pose: [[0, 'desk'], [1.5, 'lean'], [m.a[0] - .4, 'desk'], [at(m, 0, 'Five') - .1, 'flat'], [ball - .25, 'throw'], [ball + .5, 'head'], [m.a[1] + .5, 'lean']] }),
            limbani: atTable(104, { mood: [[0, 'tired'], [m.a[1], 'think'], [at(m, 1, 'Now'), 'sad']], tilt: hold([[0, 0], [at(m, 1, 'Now'), .09], [at(m, 1, 'Now') + .35, -.09], [at(m, 1, 'Now') + .7, .07], [at(m, 1, 'Now') + 1.1, 0]], .25), pose: [[0, 'lean'], [1.2, 'desk'], [m.a[1] - .5, 'cover'], [at(m, 1, 'Now') + .2, 'shrug'], [m.b[1] + .1, 'head']] }) },
        front: (g, t) => { P.table(g, 0, TABLE, 470); T.notebook(g, 0, TABLE - 7, t, 1, 4); T.torch(g, 148, TABLE - 8, t, on(t), -1); paperBall(g, (t - ball) / .8, -60, 420, -236, 700); for (const q of [[-190, 716], [-150, 738]]) paperBall(g, 1, 0, 0, ...q); },
        air: (g, t) => { thoughts(g, t, 0, 226, ['12 g', 'n = ?', '24', 'mol', '÷ ?'], ease(between(t, .6, 1.4)) * (1 - ease(between(t, end, end + .6)))); T.dark(g, 20, 420, .35 + between(t, end + .3, m.end - .2)); },
        insert: [{ a: at(m, 0, 'How') - .1, b: m.b[0] - .1, page: [['12 g  →  ? mol'], ['12 × 24 = 288', 1], ['24 ÷ 12 = 2', 1], ['24 − 12 = 12', 1], ['12 + 24 …', 1], ['???']] }],
        shots: [[0, 'wide'], [1.3, 'two', 'tadala', 'limbani'], [m.a[0] - .2, 'one', 'tadala'], [m.b[0] - .1, 'two', 'tadala', 'limbani'], [m.a[1] - .5, 'one', 'limbani'], [m.b[1] + .1, 'two', 'tadala', 'limbani'], [m.b[1] + .8, 'wide']] }; }],
    /* 2 ------------------------------------------------------------------------------------------------ */
    ['quiet_board', 'quiet', [0], [1.3, 0, .7], (m, f) => ({ enter: 'fade', sign: 'Next morning', sky: 1, music: 'low', place: classBoard(['Hormones', 'small messages', 'in the blood']), cues: [[.1, 'bell']], people: { sokoloku: { x: [[0, 150]], mood: [[0, 'kind'], [m.b[0] + .3, 'ask']], to: 'us', pose: [[0, 'pointL'], [m.a[0] - .3, 'open'], [m.b[0] + .4, 'clasp']], eyeX: hold([[0, -.4], [m.a[0] - .2, 0], [m.b[0] + .1, -.7], [m.b[0] + .5, .7]]) } }, shots: [[0, 'wide'], [m.a[0] - .25, 'one', 'sokoloku']] })],
    ['quiet_class', 'quiet', [1, 2, 3, 4], [1.9, 0, .5, .4, .7, 1.0], (m, f) => { const s = m.a[3], bub = (i) => at(m, 3, 'You are not the problem') + .2 + i * .16; return {
        sky: 1, music: 'low', place: classWindows, rows: rows(m, (i) => [[0, i % 2 ? 'desk' : 'lean'], [s + .2, 'flat'], [s + 2.6 + i * .2, 'desk']], (i) => [[0, 'unsure'], [s + 3, 'calm']]), people: {
            tadala: DESK(-122, { mood: [[0, 'unsure'], [m.a[1], 'hurt'], [s, 'sad'], [at(m, 3, 'You are not the problem'), 'hope']], lean: hold([[0, 0], [m.a[0] - .4, .07], [m.b[2], 0]]), pose: [[0, 'book'], [m.a[0] + .2, 'flat'], [m.b[1] + .1, 'flat'], [s, 'lean'], [at(m, 3, 'You are not the problem'), 'flat']] }),
            limbani: DESK(122, { mood: [[0, 'unsure'], [m.a[2], 'hurt'], [s, 'sad'], [at(m, 3, 'You are not the problem') + .4, 'hope']], lean: hold([[0, 0], [m.a[0] - .5, -.1], [m.b[2] + .1, 0]]), pose: [[0, 'flat'], [.7, 'hands'], [1.15, 'flat'], [m.a[2] + .3, 'flat'], [s, 'lean'], [at(m, 3, 'You are not the problem') + .4, 'flat']] }) },
        front: (g) => { P.desk(g, -122, 690, .95); P.desk(g, 122, 690, .95); },
        air: (g, t) => { const u = between(t, s - .2, s + 1); if (u > 0) { g.fillStyle = `rgba(20,24,60,${.3 * u * (1 - between(t, at(m, 3, 'You are not the problem'), s + 4))})`; g.fillRect(-1700, -700, 3400, 2000); } [[-122, 356], [122, 356], ...ROWS.map(([x]) => [x, 330])].forEach(([x, y], i) => T.label(g, '?', x + (i < 2 ? (i ? 74 : -74) : 52), y + (i < 2 ? 26 : 0) + Math.sin(t * 2 + i) * 5, between(t, bub(i), bub(i) + .35), { back: [C.amber, C.amber, '#fff', '#fff', '#fff', '#fff', '#fff'][i], size: i < 2 ? 40 : 30 })); },
        shots: [[0, 'wide'], [1.5, 'two', 'tadala', 'limbani'], [m.a[1] - .15, 'one', 'tadala'], [m.a[2] - .15, 'one', 'limbani'], [m.b[2] + .25, 'two', 'tadala', 'limbani'], [s + .05, 'wide', , , 'slow']] }; }],
    /* 3 ------------------------------------------------------------------------------------------------ */
    ['why', 'why', [0, 1], [1.5, 0, .35, .5], (m, f) => { const fall = at(m, 0, 'is soon'), up = at(m, 0, 'A formula you understand') + .2, live = at(m, 1, 'you understand'), glow = [[0, 0], [1.4, 1]]; return {
        sky: 1, music: 'lift', place: classWindows, rows: rows(m, () => [[0, 'desk'], [live, 'flat']], (i) => [[0, 'unsure'], [live + i * .2, 'hope'], [live + 2, 'glad']]), hush: live - .4, people: {
            osman: { x: walk([0, f.w / 2 + 150], [1.5, 0]), y: 622, k: 1.42, mood: [[0, 'calm'], [m.a[0], 'serious'], [up, 'kind'], [m.a[1], 'glad']], to: 'us', pose: [[0, 'sides'], [1.5, 'giveR'], [m.a[0] - .1, 'small'], [fall, 'open'], [up, 'beat'], [up + 1.3, 'hands'], [m.a[1] - .1, 'chest'], [live - .1, 'offer'], [at(m, 1, 'use it'), 'count'], [at(m, 1, 'choose'), 'open']] },
            tadala: DESK(-122, { mood: [[0, 'hurt'], [live, 'hope'], [at(m, 1, 'use it'), 'glad']], turn: hold([[0, 0], [live, .5]]), eyeX: hold([[0, 0], [live, .6]]), pose: [[0, 'flat'], [live + .4, 'flat'], [at(m, 1, 'choose'), 'joy']] }), limbani: DESK(122, { mood: [[0, 'hurt'], [1.6, 'ask'], [live, 'hope'], [at(m, 1, 'choose'), 'glad']], turn: hold([[0, 0], [1.7, -.5]]), eyeX: hold([[0, 0], [1.7, -.7]]), pose: [[0, 'flat'], [2.1, 'desk'], [live + .3, 'flat']] }) },
        still: ['tadala'], front: (g, t) => { P.desk(g, -122, 690, .95); P.desk(g, 122, 690, .95); const u = ease(between(t, 1.35, 2.1)); if (t < 2.15) { g.save(); g.translate(lerp(52, 138, u), lerp(470, 548, u) - Math.sin(u * 3) * 30); g.rotate(.5 + u); box(g, -20, -4, 40, 8, 3, C.amber); g.restore(); } },
        back: (g, t) => P.glow(g, 0, 180, 420, 'rgba(255,232,150,.5)', ease(between(t, .4, 2)) * .9), air: (g, t) => { ['n', '=', 'm', '÷', 'M'].forEach((w, i) => { const a = back(between(t, .5 + i * .1, .9 + i * .1)), d = Math.max(0, t - fall - i * .07), b = ease(between(t, up + i * .22, up + .6 + i * .22)), y0 = 140, yd = Math.min(700 + rnd(i) * 30, y0 + 520 * d * d), y = lerp(d > 0 ? yd : y0, y0, b), x = (i - 2) * 66 + Math.sin(i * 5) * 60 * Math.min(1, d) * (1 - b), r = d * (i % 2 ? 2 : -2.4) * (1 - b); if (a <= 0) return; g.save(); g.translate(x, y); g.rotate(r); g.scale(a, a); g.shadowColor = 'rgba(20,33,61,.3)'; g.shadowBlur = 12; box(g, -29, -34, 58, 68, 13, b > .5 ? C.green : '#fff'); g.shadowColor = 'transparent'; P.text(g, w, 0, 15, 42, b > .5 ? '#fff' : INK); g.restore(); }); if (t > up + 1.5) stars(g, t, 0, 140); },
        shots: [[0, 'wide'], [m.a[1] - .15, 'one', 'osman'], [live + .1, 'wide']] }; }],
    ['began', 'why', [2], [.8, 0, 1.0], (m, f) => { const shrink = at(m, 0, 'before going') + .15; return {
        enter: 'fade', sky: 1, music: 'lift', place: (g, t) => NIGHT(g, t, { hour: .12 }), people: {
            mate2: atTable(-150, { mood: [[0, 'hope'], [2.5, 'glad']], turn: [[0, .4]], pose: [[0, 'desk'], [2.6, 'joy']] }), osman: atTable(0, { k: 1.36, mood: [[0, 'kind']], turn: hold([[0, -.3], [1.8, .3]]), pose: [[0, 'place'], [2, 'count']] }), mate1: atTable(150, { mood: [[0, 'think'], [1.8, 'glad']], turn: [[0, -.4]], pose: [[0, 'lean'], [1.9, 'desk']] }) },
        back: (g, t) => T.torchLight(g, 0, TABLE, t, 1), front: (g, t) => { P.table(g, 0, TABLE, 500); T.notebook(g, -96, TABLE - 7, t, .9); T.notebook(g, 92, TABLE - 7, t, .9); T.torch(g, 214, TABLE - 8, t, 1, -1); },
        air: (g, t) => { const u = between(t, at(m, 0, '2018') - .1, at(m, 0, '2018') + .5); if (u > 0) { const k = back(u); g.save(); g.translate(0, 150); g.scale(k, k); g.shadowColor = 'rgba(0,0,0,.5)'; g.shadowBlur = 18; P.text(g, '2018', 0, 30, 104, '#FFE08A', { font: 'Inter Display' }); g.restore(); } },
        shrink, shots: [[0, 'wide']] }; }],
    /* 4 ------------------------------------------------------------------------------------------------ */
    ['farm', 'stand', [0], [.9, 0, .6], (m) => ({ enter: 'slide', near: 1.16, sky: 1, music: 'bright', place: (g, t) => { P.country(g, t, 0, 0); for (let i = 0; i < 15; i++) T.maize(g, -700 + i * 102 + (i % 2) * 16, 580 - (i % 2) * 14, 1.15 + rnd(i) * .2, t); }, people: {
        maupo: { x: -118, mood: [[0, 'kind'], [m.a[0], 'glad']], pose: [[0, 'pointL'], [m.a[0] - .2, 'small'], [at(m, 0, 'before'), 'offer'], [m.b[0], 'thumbR']] }, alice: { x: 128, mood: [[0, 'ask'], [m.b[0] - .3, 'glad']], pose: [[0, 'think'], [m.b[0] - .5, 'write']], hop: hop(m.b[0] - .2, 1, 20) } },
        front: (g, t) => { for (const x of [-560, -410, 360, 520]) T.maize(g, x, 700, 1.5, t); }, air: (g, t) => { T.label(g, 'why?', -70, 150, between(t, at(m, 0, 'why') - .05, at(m, 0, 'why') + .35), { back: C.amber, size: 52, turn: -.06 }); T.label(g, 'how?', 110, 196, between(t, at(m, 0, 'how') - .05, at(m, 0, 'how') + .35), { size: 32, turn: .05 }); }, shots: [[0, 'wide']] })],
    ['market', 'stand', [1], [.55, 0, .5], (m, f) => ({ enter: 'slide', sky: 1, music: 'bright', place: (g, t) => P.village(g, t, 0, 0), back: (g, t) => T.stall(g, 118, 640, t), people: {
        mate3: { x: 130, y: 606, k: 1.36, mood: [[0, 'kind'], [1.2, 'glad']], pose: [[0, 'flat'], [1.5, 'joy']] }, taina: { x: -150, y: 622, mood: [[0, 'kind'], [m.a[0], 'glad']], to: 'us', pose: [[0, 'pointR'], [m.a[0] + 1, 'open'], [at(m, 0, 'on the farm'), 'count'], [at(m, 0, 'in the clinic'), 'offer']] } },
        front: (g, t) => T.counter(g, 118, 652, t), air: (g, t) => { [['farm', 'on the farm', -176, C.green], ['market', 'at the market', 0, C.amber], ['clinic', 'in the clinic', 176, '#3F7FC0']].forEach(([w, s, x, c]) => T.label(g, w, x, f.w > 1000 ? 178 : 148, between(t, at(m, 0, s), at(m, 0, s) + .35), { back: c, color: c === C.amber ? INK : '#fff', size: 30 })); }, shots: [[0, 'wide']] })],
    ['photo', 'stand', [2], [.55, 0, .7], (m) => { const life = at(m, 0, 'What you'), p = (t) => 1 - ease(between(t, life + .3, life + 1)); return { enter: 'slide', near: 1.16, music: 'bright', place: (g, t) => P.country(g, t, 0, 0), cues: [[.5, 'tick']], back: (g, t) => T.sapling(g, 130, 590, between(t, life + .1, m.b[0]), t), people: {
        kanthuzi: { x: -70, mood: [[0, 'serious'], [life, 'kind'], [m.b[0] - .6, 'glad']], to: 'us', pose: [[0, 'show'], [life - .1, 'chest'], [life + 1.4, 'pointR']], eyeX: hold([[0, .7], [1, 0], [life + 1.5, .7]]) } },
        air: (g, t, s) => { const [x, y] = s.hand('kanthuzi', t, 1), q = p(t); if (q > 0) T.polaroid(g, x + 26, y - 34 - (1 - q) * 120, .1 + (1 - q) * .8, q, 1 - q); const fl = between(t, .45, .8); if (fl > 0 && fl < 1) { g.fillStyle = `rgba(255,255,255,${.85 * (1 - fl)})`; g.fillRect(-1700, -700, 3400, 2000); } }, shots: [[0, 'one', 'kanthuzi', , { z: .8 }], [life - .1, 'wide']] }; }],
    ['not_yet', 'stand', [3], [.5, 0, .9], (m, f) => { const q = at(m, 0, '“Not yet”'); return { enter: 'slide', sky: 1, music: 'bright', place: (g, t) => { g.save(); g.translate(238, 0); P.classroom(g, t, null); g.restore(); }, people: {
        sokoloku: { x: [[0, 176]], mood: [[0, 'kind'], [q, 'glad']], to: 'us', pose: [[0, 'write'], [m.a[0] - .1, 'pointL'], [q - .2, 'open'], [q + 1.2, 'chest']] } },
        back: (g, t) => { const x0 = -268, u = ease(between(t, q - .1, q + 1.1)), pts = []; for (let i = 0; i <= 40 * u; i++) { const k = i / 40; pts.push([x0 + k * 330, 270 - k * 130 + Math.sin(k * 7) * 20]); } if (pts.length > 1) { limb(g, pts, '#C9A06A', 22); g.setLineDash([12, 12]); limb(g, pts, '#fff', 2.5); g.setLineDash([]); } const wipe = between(t, q - .5, q - .1); g.globalAlpha = 1 - wipe; T.cross(g, -112, 200, 46, '#F0604D', between(t, .35, .9)); g.globalAlpha = 1; T.label(g, 'Not yet', -120, 168, between(t, q + .4, q + .75), { back: C.amber, size: 28 }); T.label(g, 'Got it', 20, 112, between(t, q + 1, q + 1.35), { back: C.green, color: '#fff', size: 24 }); },
        shots: [[0, 'wide']] }; }],
    /* 5 ------------------------------------------------------------------------------------------------ */
    ['link', 'link', [0, 1, 2, 3], [2.1, 0, .4, .25, .35, 1.2], (m, f) => ({ enter: 'slide', sign: 'The road home', near: 1.1, music: 'bright', place: (g, t) => P.village(g, t, 0, .25), people: {
        tadala: { x: walk([0, -f.w / 2 - 60], [2.0, -156]), bag: 1, turn: hold([[0, 0], [2, .5]]), mood: [[0, 'sad'], [m.a[0] - .6, 'ask'], [m.a[0] + 1.5, 'hope'], [m.a[3] - .2, 'glad']], pose: [[0, 'sides'], [m.a[0] + 1, 'clasp'], [m.a[3] - .3, 'chest'], [m.b[3] + .1, 'cheer']], hop: hop(m.b[3] + .1, 2, 26), nod: [[0, .9], [m.a[0] - .5, .9], [m.a[0] - .1, 0]] },
        limbani: { x: walk([0, -f.w / 2 - 190], [2.2, -20]), bag: 1, turn: hold([[0, 0], [2.2, .5]]), mood: [[0, 'sad'], [m.a[0] - .5, 'ask'], [m.a[1] - .1, 'unsure'], [m.b[2], 'hope'], [m.b[3], 'glad']], pose: [[0, 'sides'], [m.a[0] + .8, 'think'], [m.a[1] - .2, 'tell'], [m.b[1], 'hip'], [m.b[3] + .1, 'cheer']], hop: hop(m.b[3] + .25, 2, 26), nod: [[0, .9], [m.a[0] - .4, .9], [m.a[0], 0]] },
        alice: { x: walk([0, f.w / 2 + 240], [1, f.w / 2 + 130], [2.3, 146]), bag: 1, mood: [[0, 'glad'], [m.a[2] - .1, 'kind'], [m.b[2], 'glad']], to: 'limbani', turn: [[0, -.5]], pose: [[0, 'wave'], [at(m, 0, 'Look') - .2, 'giveL'], [m.b[0], 'phone'], [m.a[2] - .2, 'me'], [m.b[2] + .2, 'clasp'], [m.b[3], 'cheer']], hop: [...hop(at(m, 0, 'you are') - .2, 1, 16), ...hop(m.b[3], 3, 24)] } },
        air: (g, t, s) => { const a = at(m, 0, 'Look') + .05; if (t > a && t < m.b[0]) { const [x, y] = s.hand('alice', t, 0); g.save(); g.translate(x - 8, y - 16); g.rotate(-.12); box(g, -13, -24, 26, 46, 5, '#0E1626'); box(g, -11, -21, 22, 40, 3, '#DCEBFF'); box(g, -11, -21, 22, 8, 3, C.blue); g.restore(); } },
        insert: [{ a: at(m, 0, 'You say') + .3, b: m.b[0] + .1, phone: 'link', who: 'alice' }],
        shots: [[0, 'wide'], [m.a[1] - .2, 'one', 'limbani'], [m.a[2] - .15, 'one', 'alice'], [m.a[3] - .2, 'one', 'tadala'], [m.b[3], 'wide']] })],
    /* 6 ------------------------------------------------------------------------------------------------ */
    ['form', 'apply', [0, 1, 2], [1.1, 0, .3, .7, 1.7], (m, f) => ({ sign: 'The same evening', near: 1.1, music: 'bright', place: (g, t) => NIGHT(g, t, { hour: .22 }), back: (g, t) => { T.torchLight(g, 0, 560, t, .8); T.bench(g, 0, 556, 480); }, people: {
        tadala: onBench(-140, { mood: [[0, 'hope'], [m.a[2] - .6, 'think'], [m.a[2] + .8, 'hope'], [m.b[2], 'glad']], pose: [[0, 'cradle'], [m.a[1], 'think'], [m.a[2], 'small'], [m.a[2] + 1.2, 'chest']], eyeY: hold([[0, .5], [m.a[1] + .5, -.5], [m.a[2] + .5, 0]]) }),
        limbani: onBench(4, { mood: [[0, 'hope'], [m.b[1], 'ask'], [m.b[2], 'glad']], pose: [[0, 'type'], [m.a[1] - .3, 'phone'], [m.b[2], 'type']] }), alice: onBench(146, { mood: [[0, 'glad']], turn: [[0, -.5]], eyeX: [[0, -.8]], pose: [[0, 'pointL'], [1.4, 'clasp'], [m.b[2], 'clap']] }) },
        insert: [{ a: m.a[0] + .35, b: at(m, 0, 'Then a short') + .1, phone: 'why', who: 'limbani', from: -1.3 }, { a: at(m, 0, 'Then a short') + .1, b: m.b[0] + .25, phone: 'quiz', who: 'limbani' }, { a: m.b[2] - .1, b: m.b[2] + 1.7, phone: 'why', who: 'limbani', from: 1.2 }],
        shots: [[0, 'wide'], [m.a[1] - .2, 'two', 'limbani', 'tadala'], [m.a[2] - .5, 'one', 'tadala']] })],
    ['reads', 'apply', [3], [1.0, 0, .7], (m) => ({ near: 1.1, music: 'bright', place: P.office, people: { osman: atTable(0, { mood: [[0, 'serious'], [.7, 'moved'], [m.a[0], 'kind']], to: 'us', pose: [[0, 'flat'], [.7, 'lean'], [m.a[0] - .1, 'flat'], [m.a[0] + .9, 'chest']], eyeX: hold([[0, -.5], [.5, .4], [m.a[0], 0]]), nod: [[0, .7], [m.a[0] - .3, .7], [m.a[0], 0]] }) },
        front: (g, t) => { P.table(g, 0, TABLE, 500); for (let i = 0; i < 7; i++) { g.save(); g.translate(-168, TABLE - 12 - i * 5); g.rotate((rnd(i) - .5) * .16); box(g, -44, -3, 88, 5, 1, i % 2 ? '#fff' : '#E7EDF6'); g.restore(); } box(g, 104, TABLE - 74, 108, 68, 6, '#3A4256'); box(g, 110, TABLE - 68, 96, 55, 3, '#5C6A88'); dot(g, 158, TABLE - 42, 9, '#8FA3C7'); box(g, 92, TABLE - 9, 132, 7, 3, '#5B6577'); },
        shots: [[0, 'wide'], [m.a[0] - .2, 'one', 'osman', , { z: .9 }]] })],
    /* 7 ------------------------------------------------------------------------------------------------ */
    ['letters', 'letters', [0, 1, 2, 3], [3.1, 0, .9, .35, .6, 1.5], (m, f) => { const sees = m.a[1] - .55, go = m.b[1] + .1; return { enter: 'slide', sign: 'Some days later', near: 1.16, music: 'low', place: (g, t) => P.village(g, t, 0, .55), cues: [[1, 'ring'], [m.a[0] - .05, 'joy']], people: {
        tadala: { x: walk([0, -140], [go, -140], [go + 1, -2]), turn: hold([[0, .1], [sees, .55]]), ring: [1, 1.9], mood: [[0, 'hope'], [m.a[0] - .2, 'wow'], [sees, 'unsure'], [go, 'moved']], eyeX: hold([[0, 0], [sees, .9]]), pose: [[0, 'phone'], [m.a[0] - .1, 'cheer'], [sees + .1, 'clasp'], [go + 1, 'touchR']], hop: hop(m.a[0] - .05, 3, 40) },
        limbani: { x: 126, ring: [1, 1.9], turn: hold([[0, -.1], [m.b[1], 0]]), eyeX: [[0, 0]], mood: [[0, 'hope'], [m.a[0] + .2, 'hurt'], [m.a[1] - .2, 'sad'], [m.a[3] - .3, 'hurt'], [at(m, 3, 'You are welcome'), 'hope'], [m.b[3] + .3, 'calm']], pose: [[0, 'phone']], tilt: hold([[0, 0], [m.a[1], .08], [m.a[3], 0]]), nod: [[0, 0], [m.b[3] + .3, 0], [m.b[3] + .6, .8], [m.b[3] + .9, 0], [m.b[3] + 1.2, .6], [m.b[3] + 1.5, 0]] } },
        air: (g, t) => { rings(g, t, -126, 380, during(t, 1, 1.9)); rings(g, t, 140, 380, during(t, 1, 1.9)); },
        insert: [{ a: m.a[0] - 1.15, b: m.a[0] + .75, phone: 'yes', who: 'tadala' }, { a: m.a[2] - .1, b: m.b[2] + .25, phone: 'no', who: 'limbani' }],
        shots: [[0, 'wide'], [m.a[0] + .7, 'one', 'tadala'], [sees + .1, 'one', 'limbani'], [m.b[1] + .15, 'wide'], [m.b[2], 'one', 'limbani'], [at(m, 3, 'You are welcome') - .1, 'two', 'tadala', 'limbani']] }; }],
    /* 8 ------------------------------------------------------------------------------------------------ */
    ['call', 'yes', [0], [2.0, 0, .35], (m, f) => ({ enter: 'slide', near: 1.2, music: 'bright', place: (g, t) => NIGHT(g, t, { hour: .9 }), cues: [[.7, 'ring']], split: 1.9, people: {
        amayi: { x: [[0, -30]], y: 622, turn: hold([[0, .4], [1, .1]]), eyeX: hold([[0, .6], [1.9, .2]]), mood: [[0, 'calm'], [.8, 'ask'], [m.a[0] + 1, 'serious'], [at(m, 0, 'There is'), 'hope']], pose: [[0, 'stir'], [.9, 'dry'], [1.6, 'ear']], nod: [[0, 0], [m.a[0] + 1.6, 0], [m.a[0] + 1.8, .8], [m.a[0] + 2, 0], [m.b[0] - .6, 0], [m.b[0] - .4, .8], [m.b[0] - .2, 0]] } },
        front: (g, t) => T.pot(g, 92, 664, t), air: (g, t) => rings(g, t, -90, 420, during(t, .7, 1.6)), shots: [[0, 'wide']],
        other: { place: P.office, people: { osman: { x: 0, mood: [[0, 'kind'], [at(m, 0, 'There is'), 'glad']], to: 'us', turn: [[0, -.2]], pose: [[0, 'ear']] } } } })],
    ['mother', 'yes', [1], [1.0, 0, 2.3], (m, f) => ({ near: 1.2, music: 'lift', place: (g, t) => NIGHT(g, t, { hour: .9 }), people: {
        amayi: { x: -56, y: 622, mood: [[0, 'kind'], [m.a[0], 'glad']], pose: [[0, 'clasp'], [m.a[0] - .1, 'open'], [at(m, 0, 'we know') - .1, 'hugR']] }, tadala: { x: walk([0, f.w / 2 + 60], [.95, 74]), y: 622, mood: [[0, 'ask'], [m.a[0], 'wow'], [at(m, 0, 'we will'), 'moved']], turn: hold([[0, -.3], [1, -.5]]), pose: [[0, 'sides'], [1, 'clasp'], [m.a[0] + .3, 'joy']], hop: hop(m.a[0] + .2, 2, 20) } },
        front: (g, t) => T.pot(g, f.w > 620 ? 250 : 400, 664, t), air: (g, t) => hearts(g, t - at(m, 0, 'we will'), 10, 250), insert: [{ a: m.b[0] + .25, b: m.end, phone: 'mother', who: 'amayi', from: .3 }], shots: [[0, 'wide'], [m.a[0] - .2, 'two', 'amayi', 'tadala']] })],
    /* 9 ------------------------------------------------------------------------------------------------ */
    ['asks', 'lesson', [0], [1.5, 0, 1.0], (m) => ({ enter: 'slide', music: 'low', place: (g, t) => NIGHT(g, t, { hour: .1 }), back: (g, t) => T.torchLight(g, 0, TABLE, t, 1), people: { tadala: atTable(0, { mood: [[0, 'unsure'], [m.a[0], 'hurt'], [m.b[0], 'hope']], to: 'us', pose: [[0, 'type'], [m.a[0] - .2, 'small']] }) }, front: (g, t) => { P.table(g, 0, TABLE, 430); T.notebook(g, -96, TABLE - 7, t); T.torch(g, 172, TABLE - 8, t, 1, -1); }, insert: [{ a: .35, b: m.a[0] + .1, phone: 'ask', who: 'tadala', from: .6 }, { a: m.b[0] - .25, b: m.end, phone: 'ask', who: 'tadala', from: 1.9 }], shots: [[0, 'one', 'tadala']] })],
    ['board', 'lesson', [1, 2], [.8, 0, .3, .25], (m, f) => ({ sky: 1, music: 'bright', place: P.lab, rec: 1, back: (g, t) => T.lessonBoard(g, 108, 250, t, between(t, .5, m.a[0] + 2), between(t, at(m, 0, 'A mole') - .1, at(m, 0, 'A mole') + 2.2), between(t, m.a[1] - .2, m.a[1] + 2.4) * 1.4), people: {
        taina: { x: -168, mood: [[0, 'kind'], [at(m, 0, 'much'), 'wow'], [m.a[1], 'glad']], to: 'us', turn: hold([[0, .5], [.9, 0], [m.a[0] + 1, .5], [m.a[0] + 2, 0], [at(m, 0, 'much'), .4], [m.a[1] + .2, 0]]), pose: [[0, 'pointR'], [m.a[0] + 1.6, 'small'], [at(m, 0, 'A mole'), 'pointR'], [at(m, 0, 'much'), 'open'], [m.a[1], 'pointR'], [m.a[1] + 1.8, 'offer']] } }, shots: [[0, 'wide'], [at(m, 0, 'A mole is') - .2, 'one', 'taina'], [at(m, 0, 'only'), 'wide']] })],
    ['stop', 'lesson', [3], [.25, 0, .35], (m) => ({ music: 'bright', place: (g, t) => NIGHT(g, t, { hour: .1 }), cues: [[m.a[0], 'tap'], [m.b[0] - .3, 'tap']], back: (g, t) => T.torchLight(g, 0, TABLE, t, 1), people: { tadala: atTable(0, { mood: [[0, 'think'], [m.b[0] - .5, 'ask']], eyeY: [[0, .3]], to: 'us', pose: [[0, 'type']] }) }, front: (g, t) => { P.table(g, 0, TABLE, 430); T.notebook(g, -96, TABLE - 7, t); T.torch(g, 172, TABLE - 8, t, 1, -1); },
        air: (g, t) => { const u = between(t, m.a[0] - .05, m.a[0] + .3), v = between(t, m.b[0] - .5, m.b[0] - .15); grow(g, 112, 316, u, () => { g.scale(.58, .58); dot(g, 0, 0, 46, '#fff'); if (v <= 0) for (const q of [-13, 13]) box(g, q - 6, -20, 12, 40, 3, INK); else { g.fillStyle = INK; for (const q of [-4, 18]) { g.beginPath(); g.moveTo(q + 4, -19); g.lineTo(q - 22, 0); g.lineTo(q + 4, 19); g.fill(); } } }); }, shots: [[0, 'one', 'tadala']] })],
    ['rewind', 'lesson', [], [1.0], () => ({ sky: 1, music: 'bright', place: P.lab, rec: 1, back: (g, t) => T.lessonBoard(g, 108, 250, t, 1, clamp(1.1 - t * 1.1), clamp(.9 - t * 3)), cues: [[0, 'back']], people: { taina: { x: -168, mood: [[0, 'glad']], turn: hold([[0, 0], [.2, .5], [.4, 0], [.6, .5]], .12), pose: [[0, 'open'], [.25, 'pointR'], [.55, 'small']] } }, air: (g, t) => { for (let i = 0; i < 5; i++) { g.fillStyle = 'rgba(255,255,255,.35)'; g.fillRect(-1700, -200 + ((t * 900 + i * 230) % 1150), 3400, 6); } T.label(g, 'Once more', 0, 480, between(t, 0, .25), { size: 34, back: C.amber }); }, shots: [[0, 'wide']] })],
    ['marks', 'lesson', [4], [.7, 0, .35], (m) => ({ enter: 'slide', music: 'bright', place: P.office, people: { taina: { x: 0, mood: [[0, 'think'], [m.a[0], 'kind']], to: 'us', pose: [[0, 'write'], [m.a[0] - .1, 'small'], [at(m, 0, 'Your idea'), 'chest'], [m.b[0] - .6, 'thumbR']] } }, insert: [{ a: at(m, 0, 'Your idea') + .1, b: m.b[0] + .2, phone: 'marked', who: 'tadala', from: .7 }], shots: [[0, 'one', 'taina']] })],
    ['got_it', 'lesson', [5], [.8, 0, 1.5], (m, f) => { const half = at(m, 0, 'Half'), yes = at(m, 0, 'Got it'); return { near: 1.24, music: 'lift', place: (g, t) => NIGHT(g, t, { hour: .1 }), cues: [[yes, 'joy']], back: (g, t) => T.torchLight(g, 0, TABLE, t, 1), people: { tadala: atTable(0, { sit: [[0, 1], [yes - .15, 1], [yes + .15, 0]], to: 'us', mood: [[0, 'think'], [m.a[0], 'ask'], [half, 'hope'], [yes - .2, 'wow'], [yes + 1, 'glad']], eyeY: hold([[0, .8], [half, 0]]), pose: [[0, 'desk'], [half + .1, 'flat'], [yes - .2, 'up'], [m.b[0] + .5, 'joy']], hop: hop(yes, 4, 52) }) }, front: (g, t) => { P.table(g, 0, TABLE, 430); T.notebook(g, -40, TABLE - 7, t); T.torch(g, 172, TABLE - 8, t, 1, -1); },
        air: (g, t) => { const u = between(t, half + .5, half + .9) * (1 - between(t, yes + 1.6, yes + 1.9)); if (u > 0) P.bulb(g, -150, 250, .9 * back(u), t); P.confetti(g, 0, 380, t - yes, 70, 420); if (t > yes && t < yes + 2) stars(g, t, 0, 260); },
        insert: [{ a: m.a[0] - .2, b: half + .9, page: [['n = m ÷ M'], ['n = 12 ÷ 24'], ['n = 0.5 mol', 0, '#136B45'], ['½ mole ✓', 0, '#136B45']], gap: (half - m.a[0]) / 1.9, from: .3 }], shots: [[0, 'one', 'tadala'], [half + .9, 'wide']] }; }],
    /* 10 ----------------------------------------------------------------------------------------------- */
    ['father', 'library', [0], [1.6, 0, 1.0], (m, f) => { const give = at(m, 0, 'The calls'); return { enter: 'slide', sign: 'Meanwhile, at Aaron’s home', near: 1.1, music: 'low', place: turned((g, t) => NIGHT(g, t, { hour: .3 })), back: (g) => T.bench(g, 116, 556, 190), people: {
        limbani: onBench(116, { turn: hold([[0, .2], [1.5, -.4]]), eyeX: hold([[0, 0], [1.5, -.8]]), mood: [[0, 'sad'], [m.a[0], 'unsure'], [give + .5, 'wow'], [m.b[0], 'moved']], nod: [[0, 1], [1.3, 1], [1.7, 0]], pose: [[0, 'clasp'], [give, 'giveL'], [give + .9, 'phone']] }),
        abambo: { x: walk([0, -f.w / 2 - 60], [1.4, -56]), turn: hold([[0, 0], [1.4, .5]]), mood: [[0, 'serious'], [m.a[0] - .2, 'kind'], [m.b[0], 'glad']], pose: [[0, 'phone'], [m.a[0] + .2, 'giveR'], [give + 1, 'sides'], [m.b[0] + .1, 'touchR']] } },
        air: (g, t, s) => { if (t > m.a[0] + .45 && t < give + 1.05) { const a = s.hand('abambo', t, 1), b = s.hand('limbani', t, 0), u = ease(between(t, give + .1, give + .7)); g.save(); g.translate(lerp(a[0] + 10, b[0], u), lerp(a[1], b[1], u) - 15); g.rotate(-.15); box(g, -13, -24, 26, 46, 5, '#0E1626'); box(g, -11, -21, 22, 40, 3, '#DCEBFF'); g.restore(); } },
        shots: [[0, 'wide'], [m.a[0] - .2, 'one', 'abambo'], [give - .05, 'two', 'abambo', 'limbani']] }; }],
    ['reading', 'library', [1, 2], [.5, 0, .5, .6], (m, f) => { const d = [m.a[1] - .2, m.end], W = f.w > 620 ? -212 : 0, things = [['free library', C.blue, '#fff'], ['free files', C.green, '#fff'], ['English pages', '#BE185D', '#fff'], ['playground', C.amber, INK]]; return { near: 1.14, sky: 1, music: 'bright', place: (g, t) => { P.home(g, t, .35, true); T.days(g, W, 164, t, between(t, ...d), 3); }, people: {
        limbani: atTable(0, { x: 0, mood: [[0, 'hope'], [m.a[0], 'wow'], [m.b[0], 'glad'], [d[0] + .4, 'think'], [d[0] + 2.4, 'hope'], [d[1] - 1.4, 'glad']], to: 'us', eyeY: hold([[0, .4], [m.a[0], 0], [d[0] + .3, .8]]), pose: [[0, 'type'], [at(m, 0, 'Notes'), 'open'], [m.b[0] + .1, 'phone'], [d[0] + .5, 'desk'], [d[0] + 2, 'lean'], [d[0] + 3, 'desk'], [d[0] + 4.6, 'book']] }) }, front: (g, t) => { P.table(g, 0, TABLE, 430); T.notebook(g, -60, TABLE - 7, t, 1, Math.min(4, 1 + Math.floor(between(t, ...d) * 5))); for (let i = 0; i < Math.floor(between(t, ...d) * 7); i++) { g.save(); g.translate(150, TABLE - 11 - i * 6); g.rotate((rnd(i) - .5) * .2); box(g, -38, -3, 76, 6, 1, i % 2 ? '#fff' : '#DCE6F4'); g.restore(); } },
        air: (g, t) => things.forEach(([w, c, k], i) => T.label(g, w, f.w > 620 ? 214 : (i % 2 ? 150 : -150), f.w > 620 ? 118 + i * 62 : -4 + Math.floor(i / 2) * 50, between(t, at(m, 1, w), at(m, 1, w) + .35), { back: c, color: k, size: 25 })),
        insert: [{ a: at(m, 0, 'Nothing') - .2, b: m.b[0] + .25, phone: 'library', who: 'limbani' }], shots: [[0, 'one', 'limbani'], [d[0], 'wide']] }; }],
    ['never', 'library', [3, 4], [2.3, 0, .9, 1.0], (m, f) => ({ sign: 'The next intake', near: 1.24, music: 'lift', place: turned((g, t) => NIGHT(g, t, { hour: .95 })), cues: [[.5, 'ring'], [m.b[0] + .05, 'joy']], people: {
        limbani: { x: 84, mood: [[0, 'hope'], [m.a[0], 'wow'], [m.b[0], 'glad']], ring: [.5, 1.3], turn: hold([[0, 0], [m.b[0] + .3, -.4]]), pose: [[0, 'phone'], [m.b[0], 'cheer'], [m.a[1], 'joy']], hop: hop(m.b[0], 4, 46) }, abambo: { x: -84, mood: [[0, 'ask'], [m.b[0] + .1, 'wow'], [m.a[1], 'glad']], turn: hold([[0, .5], [at(m, 1, 'They never'), 0]]), to: 'us', pose: [[0, 'hip'], [m.b[0] + .1, 'clap'], [m.a[1] - .1, 'hugR'], [at(m, 1, 'They never') - .1, 'beat'], [m.b[1] + .05, 'up']] } },
        air: (g, t, s) => { P.confetti(g, 0, 380, t - m.b[0], 60, 420); }, insert: [{ a: 1.6, b: m.b[0] + .1, phone: 'yes2', who: 'limbani' }], shots: [[0, 'wide'], [m.a[1] - .1, 'two', 'abambo', 'limbani'], [m.b[1], 'wide']] })],
    /* 11 ----------------------------------------------------------------------------------------------- */
    ['gate', 'beside', [0, 1], [.9, 0, .35, 1.0], (m, f) => { const o = at(m, 1, 'SMART') - .1; return { enter: 'slide', sky: 1, music: 'bright', place: (g, t) => T.school(g, t, between(t, o, o + 1.2)), people: {
        kanthuzi: { k: 1.1, y: [[0, 572], [o + .8, 572], [o + 2.6, 606]], x: walk([0, -16], [o + .8, -16], [o + 2.6, 14]), turn: [[0, 0]], mood: [[0, 'kind'], [o, 'glad']], pose: [[0, 'book'], [o + 1, 'wave'], [o + 2.6, 'clasp']] },
        sokoloku: { x: -172, y: 640, mood: [[0, 'kind'], [m.a[0], 'glad']], to: 'us', pose: [[0, 'write'], [m.a[0] - .1, 'open'], [at(m, 0, 'check'), 'write'], [at(m, 0, 'tick what') + .2, 'write'], [at(m, 0, 'be our'), 'offer'], [m.b[0] + .2, 'clasp'], [o + 1.4, 'clap']] }, mphatso: { x: 176, y: 640, mood: [[0, 'calm'], [m.a[1], 'kind'], [o, 'glad']], to: 'us', pose: [[0, 'behind'], [m.a[1] - .1, 'open'], [o - .2, 'pointL'], [o + 1.6, 'chest']] } },
        air: (g, t) => [['check our notes', 'check our', C.blue], ['tick what is covered', 'tick what', C.green], ['be a guest tutor', 'be our', C['fig-purple']]].forEach(([w, s, c], i) => { const a = at(m, 0, s), y = (f.tall ? 20 : 126) + i * 56, out = 1 - between(t, m.a[1] - .2, m.a[1] + .1); if (t > a) { T.label(g, w, 20, y, between(t, a, a + .35) * out, { size: 25 }); if (out === 1) P.tick(g, 20 - 168, y, .7, between(t, a + .25, a + .7)); } }),
        shots: [[0, 'wide'], [m.a[1] - .15, 'one', 'mphatso'], [o, 'wide']] }; }],
    ['college', 'beside', [2, 3, 4], [.8, 0, .3, .4, 1.1], (m, f) => { const lit = at(m, 2, 'Today'); return { enter: 'slide', sky: 1, music: 'bright', place: (g, t) => P.campus(g, t, 0), people: {
        esau: { x: -196, y: 628, mood: [[0, 'kind'], [m.a[0], 'glad']], to: 'us', pose: [[0, 'show'], [m.a[0] + 1.6, 'offer'], [at(m, 0, 'whatever'), 'beat'], [m.b[0] + .1, 'clasp'], [lit + .5, 'clap']] }, tasneem: { x: 0, y: 612, mood: [[0, 'kind'], [m.a[1], 'glad']], to: 'us', pose: [[0, 'clasp'], [m.a[1] - .1, 'count'], [at(m, 1, 'technical'), 'open'], [m.b[1] + .1, 'clasp'], [lit + .5, 'joy']] },
        angella: { x: 196, y: 628, mood: [[0, 'kind'], [m.a[2], 'moved'], [lit, 'glad']], to: 'us', pose: [[0, 'behind'], [m.a[2] - .1, 'small'], [at(m, 2, 'one heart') - .1, 'chest'], [at(m, 2, 'one ambition'), 'hands'], [lit - .1, 'lift']], eyeY: hold([[0, 0], [lit + .2, -.9], [lit + 1.1, 0]]) } },
        air: (g, t, s) => { if (t < m.a[0] + 1.7) { const [x, y] = s.hand('esau', t, 1); g.save(); g.translate(x + 2, y - 34); g.rotate(.08); box(g, -26, -36, 52, 70, 3, '#fff'); box(g, -20, -30, 40, 8, 2, C.blue); for (let i = 0; i < 4; i++) box(g, -20, -16 + i * 11, [36, 28, 34, 22][i], 4, 2, '#AEB9C9'); g.restore(); } const a = s.hand('angella', t, 0), b = s.hand('angella', t, 1); if (t > lit + .25) T.xray(g, (a[0] + b[0]) / 2, (a[1] + b[1]) / 2 - 54, 84, ease(between(t, lit + .5, lit + 1.1))); [['NCHE', 'National', C.blue], ['loans board', 'loans', C.green], ['technical colleges', 'technical', C['fig-orange']]].forEach(([w, q, c], i) => T.label(g, w, f.w > 1000 ? 350 : 0, (f.w > 1000 ? 170 : f.tall ? 124 : 146) + i * 50, between(t, at(m, 1, q), at(m, 1, q) + .3) * (1 - between(t, m.b[1] + .1, m.b[1] + .35)), { back: c, color: '#fff', size: 25 })); },
        shots: [[0, 'wide'], [m.a[0] - .1, 'one', 'esau', , { z: .8 }], [m.a[1] - .15, 'one', 'tasneem', , { z: .66 }], [m.a[2] - .15, 'one', 'angella'], [lit + .1, 'one', 'angella', , { z: .72 }], [m.b[2] + .2, 'wide']] }; }],
    /* 12 ----------------------------------------------------------------------------------------------- */
    ['dozen', 'homes', [0, 1, 2, 3], [2.0, 0, .4, .5, .4, 1.0], (m, f) => ({ enter: 'slide', sign: 'One evening', near: 1.1, music: 'low', place: (g, t) => NIGHT(g, t, { hour: 0 }), back: (g, t) => T.torchLight(g, 0, TABLE, t, 1.1), cues: [[m.a[2] - .35, 'tick']], people: {
        tadala: atTable(-112, { mood: [[0, 'hope'], [m.a[0], 'glad'], [m.a[2], 'moved'], [m.b[3], 'glad']], pose: [[0, 'place'], [m.a[0] + .6, 'flat'], [at(m, 0, 'And a mole'), 'small'], [m.b[0], 'flat'], [m.a[2] + .6, 'joy']] }), amayi: atTable(108, { mood: [[0, 'ask'], [m.a[1] - .3, 'wow'], [m.b[1], 'glad'], [m.a[2], 'moved'], [m.a[3], 'moved'], [m.b[3], 'glad']], pose: [[0, 'flat'], [m.a[1] - .2, 'open'], [m.b[1], 'joy'], [m.a[2] - .3, 'phone'], [m.b[2], 'chest'], [at(m, 3, 'And look'), 'hugL']] }) },
        front: (g, t) => { P.table(g, 0, TABLE, 500); for (let i = 0; i < 12; i++) { const u = back(clamp((t - .2 - i * .13) * 4)); if (u > 0) T.egg(g, -44 + (i % 6) * 19, TABLE - 20 + Math.floor(i / 6) * 11 - (1 - u) * 50, .8); } T.torch(g, 206, TABLE - 8, t, 1, -1); }, insert: [{ a: m.a[2] - .1, b: m.b[2] + .2, phone: 'month', who: 'amayi' }], air: (g, t) => hearts(g, t - m.b[3] + .6, 0, 260), to3: 'us',
        shots: [[0, 'wide'], [m.a[0] - .2, 'two', 'tadala', 'amayi'], [m.a[1] - .15, 'one', 'amayi'], [m.b[1] + .15, 'two', 'tadala', 'amayi'], [m.a[3] - .15, 'one', 'amayi'], [at(m, 3, 'And look') - .1, 'two', 'tadala', 'amayi']] })],
    ['bottle_tops', 'homes', [4], [1.3, 0, 1.2], (m, f) => ({ enter: 'slide', music: 'lift', place: turned((g, t) => NIGHT(g, t, { hour: .15 })), people: {
        abambo: { x: -196, y: 606, mood: [[0, 'kind'], [m.a[0], 'moved'], [at(m, 0, 'Now he'), 'glad']], to: 'us', eyeX: hold([[0, .8], [m.a[0] - .2, 0]]), tilt: hold([[0, 0], [m.a[0], .06], [m.a[0] + .4, -.06], [m.a[0] + .8, .05], [m.a[0] + 1.2, 0]], .25), pose: [[0, 'hip'], [m.a[0] - .1, 'chest'], [at(m, 0, 'Now he') - .1, 'pointR'], [m.b[0], 'clap']] },
        limbani: atTable(-24, { mood: [[0, 'glad']], turn: hold([[0, .5], [m.b[0], .1]]), eyeX: hold([[0, .7], [m.b[0], .2]]), pose: [[0, 'place'], [1.6, 'count'], [3, 'place'], [m.b[0], 'joy']] }), mate3: atTable(118, { k: 1.06, y: 590, mood: [[0, 'ask'], [2.4, 'wow']], turn: [[0, -.5]], eyeX: [[0, -.8]], pose: [[0, 'lean'], [2.4, 'joy'], [3.6, 'flat']] }), mate2: atTable(222, { k: .98, y: 588, mood: [[0, 'think'], [3, 'glad']], turn: [[0, -.5]], eyeX: [[0, -.8]], pose: [[0, 'flat'], [3, 'clap']] }) },
        front: (g, t) => { P.table(g, 92, TABLE, 400); [C.amber, '#D0483C', C.green].forEach((c, i) => T.caps(g, 2 + i * 72, TABLE - 9, 4 + i * 2, t - .2 - i * .5, c)); }, shots: [[0, 'wide'], [m.a[0] - .15, 'one', 'abambo'], [at(m, 0, 'Now he') - .1, 'wide']] })],
    /* 13 ----------------------------------------------------------------------------------------------- */
    ['again', 'hands', [0], [1.0, 0, .5], (m, f) => ({ enter: 'slide', sign: 'The same class', sky: 1, music: 'bright', place: classBoard(['Hormones', 'small messages', 'in the blood']), cues: [[.1, 'bell']], people: { sokoloku: { x: 150, mood: [[0, 'kind'], [m.a[0], 'hope']], to: 'us', pose: [[0, 'pointL'], [m.a[0] - .3, 'open']] } }, shots: [[0, 'wide'], [m.a[0] - .2, 'one', 'sokoloku']] })],
    ['hands_up', 'hands', [1, 2], [1.1, 0, .35, 2.3], (m, f) => { const up = m.b[1] + .05; return { sky: 1, music: 'lift', place: classWindows, cues: [[up + .5, 'joy']], rows: rows(m, (i) => [[0, 'desk'], [m.a[1], 'flat'], [up + i * .17, 'raise']], (i) => [[0, 'unsure'], [m.a[0] + .5, 'ask'], [m.a[1], 'hope'], [up + i * .1, 'glad']]), people: {
        tadala: DESK(-122, { mood: [[0, 'calm'], [m.a[0], 'glad'], [m.a[1], 'hope'], [up, 'glad']], to: 'us', pose: [[0, 'flat'], [m.b[0] - .3, 'raise'], [m.a[1] + .7, 'small'], [m.b[1], 'raise']] }), limbani: DESK(122, { mood: [[0, 'hope'], [m.a[0], 'glad']], to: 'us', pose: [[0, 'flat'], [.35, 'raise'], [at(m, 0, 'How do') + .1, 'chest'], [at(m, 0, 'right here'), 'open'], [m.b[0] + .1, 'flat'], [up + .1, 'raise']] }) },
        front: (g) => { P.desk(g, -122, 690, .95); P.desk(g, 122, 690, .95); }, air: (g, t) => { [[-122, 300], [122, 300], ...ROWS.map(([x]) => [x, 300])].forEach(([x], i) => { const a = up + .5 + i * .12; if (t > a) T.label(g, '?', x + (i < 2 ? -84 : -56), (i < 2 ? 330 : 310) - ease(between(t, a, a + 2)) * 60, between(t, a, a + .3), { back: [C.amber, C.green, C.blue][i % 3], color: i % 3 ? '#fff' : INK, size: 32 }); }); },
        shots: [[0, 'two', 'tadala', 'limbani'], [m.a[0] - .1, 'one', 'limbani'], [m.a[1] - .15, 'one', 'tadala'], [up, 'wide']] }; }],
    ['delight', 'hands', [], [1.7], (m, f) => ({ music: 'lift', place: classBoard(['Hormones', 'small messages', 'in the blood']), people: { sokoloku: { x: 150, mood: [[0, 'wow'], [.7, 'moved']], to: 'us', pose: [[0, 'joy'], [.6, 'clap']] } }, shots: [[0, 'one', 'sokoloku']] })],
    /* 14 ----------------------------------------------------------------------------------------------- */
    ['ready', 'turn', [0, 1], [1.4, 0, .35, .8], (m, f) => { const W = f.w > 1000 ? 1.35 : f.w > 700 ? 1.12 : 1, crowd = [['mphatso', -250, 568, 1.04], ['kanthuzi', -150, 560, 1.04], ['sokoloku', -52, 556, 1.04], ['amayi', 52, 556, 1.04], ['abambo', 150, 560, 1.04], ['maupo', 250, 568, 1.04], ['taina', -214, 610, 1.2], ['tasneem', 214, 610, 1.2], ['esau', -112, 604, 1.2], ['angella', 112, 604, 1.2]], people = {}; crowd.forEach(([k, x, y, z], i) => { people[k] = { x: [[0, x * W * 1.25], [1.3, x * W]], y: [[0, y - 24], [1.3, y]], k: [[0, z * .84], [1.3, z]], turn: [[0, 0]], eyeX: [[0, 0]], mood: [[0, 'glad']], pose: [[0, 'sides'], [1.5 + (i % 4) * .2, i % 3 ? 'rest' : 'wave'], [at(m, 0, 'We are ready') + (i % 5) * .08, i % 2 ? 'chest' : 'glad'], [m.a[1], 'rest'], [m.b[1] - .8 + (i % 5) * .1, i % 2 ? 'wave' : 'glad']] }; });
        return { enter: 'slide', music: 'lift', place: (g, t) => P.village(g, t, 0, 0), people: { ...people, tadala: { x: -206, y: 660, k: 1.34, turn: [[0, 0]], eyeX: [[0, 0]], mood: [[0, 'glad']], pose: [[0, 'sides'], [1.4, 'wave'], [2.6, 'joy'], [m.b[1] - .5, 'wave']] }, limbani: { x: 206, y: 660, k: 1.34, turn: [[0, 0]], eyeX: [[0, 0]], mood: [[0, 'glad']], pose: [[0, 'sides'], [1.6, 'clasp'], [at(m, 0, 'We are'), 'pump'], [m.b[1] - .4, 'wave']] },
            osman: { x: [[0, -40], [m.b[0], -40], [m.b[0] + .8, -78]], y: 668, mood: [[0, 'kind'], [at(m, 0, 'We are'), 'glad']], to: 'us', turn: [[0, 0]], eyeX: [[0, 0]], pose: [[0, 'sides'], [m.a[0] - .1, 'chest'], [at(m, 0, 'Tell us'), 'offer'], [at(m, 0, 'We are ready') - .1, 'open'], [m.b[0] + .2, 'clasp'], [m.b[1] - .6, 'wave']] }, alice: { x: walk([0, 104], [m.b[0] - .1, 104], [m.a[1] + .1, 66]), y: [[0, 664], [m.b[0], 664], [m.a[1], 700]], k: [[0, 1.3], [m.b[0], 1.3], [m.a[1], 1.44]], to: 'us', turn: [[0, 0]], eyeX: [[0, 0]], mood: [[0, 'glad']], hop: [...hop(m.a[1] - .2, 1, 20), ...hop(m.b[1] - .1, 2, 24)], pose: [[0, 'clasp'], [m.a[1] - .2, 'wave'], [m.a[1] + 1, 'small'], [at(m, 1, 'Tell them'), 'open'], [at(m, 1, 'a close'), 'joy'], [m.b[1] - .2, 'cheer']] } },
            shots: [[0, 'wide'], [m.a[0] - .1, 'one', 'osman', , { z: .88 }], [at(m, 0, 'We are ready') - .05, 'wide'], [m.a[1] - .05, 'one', 'alice', , { z: .88 }], [at(m, 1, 'a close') - .1, 'wide']] }; }],
    ['end', 'turn', [2], [.9, 0, 3.0], () => ({ enter: 'fade', music: 'lift' })],
];
const grow = (g, x, y, u, fn) => { if (u <= 0) return; const k = back(u); g.save(); g.translate(x, y); g.scale(k, k); fn(); g.restore(); };

export class Play extends Film {
    constructor(canvas, data, job, layers, cards) {
        super(canvas, { ...data, names: Object.fromEntries(Object.entries(data.play.people).map(([k, v]) => [k, v[0]])), jobs: Object.fromEntries(Object.entries(data.play.people).map(([k, v]) => [k, [v[1], v[1]]])) }, { ...job, film: 'join' }, layers, cards);
        Object.assign(LOOKS, data.play.looks); this.job = job; this.fw = { '9x16': 1, '16x9': 1.13, '1x1': 1.16 }[job.format];
        this.list = SETS.map(([key, scene, idx]) => ({ key, scene, short: true, lines: idx.map((i) => data.play.scenes[scene].lines[i]) }));
    }

    time(lines) {
        let now = 0; this.cues = []; this.said = []; this.moods = [];
        this.list.forEach((s, i) => {
            const [, , idx, wait, direct] = SETS[i], L = lines[i]; let t = wait[0];
            s.at = now;
            s.says = s.lines.map(([who, words], j) => { t += wait[j + 1] || 0; const l = { who, words, a: t, b: t + L[j].ms / 1000, env: L[j].env }; t = l.b + .12; return l; });
            s.len = idx.length ? t - .12 + wait[wait.length - 1] : wait[0];
            const m = { says: s.says, a: s.says.map((l) => l.a), b: s.says.map((l) => l.b), end: s.len }; s.m = m; const d = s.d = direct(m, this.f);
            s.hand = (key, u, n) => { const p = s.people.find((q) => q.key === key), h = p.hands(u)[n], k = p.v('k', u) * p.look.size; return [p.v('x', u) + h[0] * k, p.v('y', u) + (h[1] + 42 * p.v('sit', u)) * k - p.v('hop', u) * k]; };
            s.people = this.cast(d, s); s.rows = d.rows || []; for (const p of s.rows) p.others = s.says;
            if (d.other) s.other = { people: this.cast(d.other, s) };
            for (const l of s.says) this.said.push({ ...l, a: now + l.a, b: now + l.b, silent: s.key === 'end' });
            this.moods.push([now, d.music || 'bright']);
            if (d.enter) this.cues.push([now, 'whoosh']);
            for (const [q, name] of d.cues || []) this.cues.push([now + q, name]);
            for (const q of d.insert || []) this.cues.push([now + q.a, q.phone ? 'pop' : 'tap']);
            now += s.len;
        });
        this.total = now; const g = this.list.find((s) => s.key === 'got_it'); this.poster = g.at + g.len - .8;
        return { total: now, cues: this.cues, moods: this.moods, said: this.said };
    }

    /** The people of a set: who speaks turns to somebody, and everybody else looks at who speaks, nods now and then, and keeps still lips. */
    cast(d, s) {
        const keys = Object.keys(d.people || {}), X = (k, t) => { const x = d.people[k].x; return typeof x === 'number' ? x : track(x, t); };
        return keys.map((key, n) => {
            const { mood = [[0, 'calm']], to, ...o } = d.people[key], mine = s.says.filter((l) => l.who === key), turn = [[0, 0]], eye = [[0, 0]], nod = [[0, 0]];
            for (const l of s.says) {
                const own = l.who === key, other = own ? (to === 'us' ? null : to || keys.filter((k) => k !== key).sort((a, b) => Math.abs(X(a, l.a) - X(key, l.a)) - Math.abs(X(b, l.a) - X(key, l.a)))[0]) : keys.includes(l.who) ? l.who : null;
                const side = other ? Math.sign(X(other, l.a) - X(key, l.a)) : 0, late = own ? -.3 : .05 + rnd(n * 3 + l.a) * .25;
                turn.push([l.a + late, side * (own ? .42 : .5)]); eye.push([l.a + late - .08, side * (own ? .55 : .85)]);
                if (own && side && l.b - l.a > 2.2) { eye.push([lerp(l.a, l.b, .45), side * .1], [lerp(l.a, l.b, .62), side * .6]); }
                if (!own && other && l.b - l.a > 1.6) { const q = lerp(l.a, l.b, .55 + rnd(n + l.b) * .2); nod.push([q, 0], [q + .18, .7], [q + .4, 0], [q + .58, .5], [q + .8, 0]); }
            }
            const face = faces(mood); // brows move with the words
            if (mine.length) { const base = face.brow; face.brow = [...base]; for (const l of mine) for (let q = l.a + .15, z = 1; q < l.b - .35; q += .55 + rnd(q) * .5, z ^= 1) face.brow.push([q, track(base, q) + z * .75]); face.brow.sort((a, b) => a[0] - b[0]); }
            const lean = [[0, 0]]; for (const l of mine) { const q = track(hold(turn.slice()), l.a + .4); lean.push([l.a - .1, 0], [l.a + .4, q * .09], [l.b, q * .07], [l.b + .5, 0]); }
            const spec = { turn: hold(turn.slice()), eyeX: hold(eye.slice(), .16), nod, lean: lean.filter((x, i) => !i || x[0] > lean[i - 1][0]), ...face, ...o };
            if (!o.pose) spec.pose = [[0, 'rest'], ...mine.flatMap((l) => [[l.a - .15, 'tell'], [l.b + .1, 'rest']])];
            const p = new Actor(key, spec, mine); p.others = s.says.filter((l) => l.who !== key); return p;
        });
    }

    /* ---------- The camera ---------- */

    /** One shot as [x, y, zoom]. */
    shot(s, [, kind, a, b, o], t) {
        const { f } = this, find = (k) => s.people.find((p) => p.key === k), head = (p) => p.v('y', t) - p.v('k', t) * p.look.size * (200 - 42 * p.v('sit', t));
        if (kind === 'one') { const p = find(a), z = (o?.z || 1) * (f.tall ? 2 : f.w > 1000 ? 1.72 : 1.8); return [p.v('x', t), head(p) + .14 * f.h / z, z]; }
        if (kind === 'two') { const p = find(a), q = find(b), far = Math.abs(p.v('x', t) - q.v('x', t)) + 210, z = clamp(f.w * .96 / far, 1, f.tall ? 1.34 : 1.42); return [(p.v('x', t) + q.v('x', t)) / 2, (head(p) + head(q)) / 2 + .13 * f.h / z, z]; }
        const near = f.tall ? s.d.near || 1 : 1; return [0, f.tall ? 330 + (near > 1 ? 66 : 24) : f.w > 1000 ? (s.d.sky ? 398 : 392) : 352, (s.d.sky && f.w > 1000 ? 1 : this.fw) * (o?.z || near)]; // sky: something stands high above the people
    }

    view(s, t) {
        const shots = s.d.shots || [[0, 'wide']]; let i = 0; while (i + 1 < shots.length && t >= shots[i + 1][0]) i++;
        const now = this.shot(s, shots[i], t);
        if (i && shots[i][4] === 'slow') { const was = this.shot(s, shots[i - 1], t), u = ease(between(t, shots[i][0], shots[i][0] + 1.6)); return now.map((v, n) => lerp(was[n], v, u)); }
        return now;
    }

    /* ---------- Painting ---------- */

    draw(ms) {
        const t = clamp(ms / 1000, 0, this.total - .001), { g, f, job } = this; let i = this.list.findIndex((s) => t < s.at + s.len); if (i < 0) i = this.list.length - 1;
        const s = this.list[i], u = t - s.at, enter = s.d.enter, D = enter === 'fade' ? .6 : .45, e = enter && i ? ease(between(u, 0, D)) : 1;
        g.setTransform(1, 0, 0, 1, 0, 0); g.globalAlpha = 1;
        if (e < 1) { const was = this.list[i - 1]; if (enter === 'fade') { this.set(was, was.len - .01, 0); g.globalAlpha = e; this.set(s, u, 0); g.globalAlpha = 1; } else { this.set(was, was.len - .01, -e * f.w); this.set(s, u, (1 - e) * f.w); } } else this.set(s, u, 0);
        this.screen(job.scale); if (s.key !== 'end') { this.sign(s, u); this.head(s, t, 1); } this.caption(t);
    }

    sign(s, t) { if (!s.d.sign || s.d.insert?.some((q) => t >= q.a && t < q.b)) return; const { g, f } = this, u = during(t, .25, 2.3, .35); if (u <= 0) return; g.globalAlpha = u; g.font = '600 24px Inter Display'; const w = g.measureText(s.d.sign).width + 40, y = f.cy - f.h / 2 + (f.tall ? 110 : f.w > 1000 ? 42 : 92), x = f.w > 1000 ? 524 - w / 2 : 0; box(g, x - w / 2, y - 24, w, 48, 10, 'rgba(20,33,61,.82)'); P.text(g, s.d.sign, x, y + 8, 24, '#FFE08A', { font: 'Inter Display', weight: 600 }); g.globalAlpha = 1; }

    frame(k, view, shift) { const [x, y, z] = view; this.g.setTransform(k * z, 0, 0, k * z, this.canvas.width / 2 + shift * k - x * k * z, this.canvas.height / 2 - y * k * z); }

    set(s, t, shift) {
        const { g, f, job } = this, W = this.canvas.width, H = this.canvas.height, k = job.scale;
        g.save(); g.setTransform(1, 0, 0, 1, 0, 0); g.beginPath(); g.rect(Math.max(0, shift * k), 0, Math.min(W, W + shift * k) - Math.max(0, shift * k) + 1, H); g.clip();
        if (s.key === 'end') { this.screen(k); g.transform(1, 0, 0, 1, shift, 0); const a = s.says[0]; this.end({ ...s, says: [a, { a: a.a + 2.2 }, { a: a.b + .5 }], get crowd() { return s.folk; }, set crowd(v) { s.folk = v; } }, t); g.restore(); return; }
        const shown = s.d.insert?.find((q) => t >= q.a && t < q.b), cover = shown ? ease(between(t, shown.a, shown.a + .22)) : 0;
        if (s.d.shrink && t > s.d.shrink) this.shrunk(s, t, shift);
        else if (s.d.split && t > s.d.split) this.halves(s, t, shift);
        else if (cover < 1) { this.frame(k, this.view(s, t), shift); this.world(s, t, s.d, s.people); }
        if (shown) this.insert(s, t, shown, cover, shift);
        g.restore();
    }

    world(s, t, d, people) {
        const { g } = this; d.place(g, t, s); d.back?.(g, t, s);
        const calm = d.hush && t < d.hush ? .5 : 0;
        if (s.rows.length && d === s.d) { s.rows.forEach((p) => p.draw(g, calm || t)); for (const [x] of ROWS) P.desk(g, x, 596, .72); s.rows.forEach((p) => p.arms(g)); }
        people.forEach((p) => p.draw(g, calm && d.still?.includes(p.key) ? calm : t)); d.front?.(g, t, s); people.forEach((p) => p.arms(g)); d.air?.(g, t, s);
        if (d.rec && this.view(s, t)[2] < 1.3) this.recording(s, t);
    }

    /** The lesson as the student sees it: a line that fills, and a red light while the tutor records. */
    recording(s, t) { const { g, f } = this, y = f.tall ? 50 : 428, x = f.tall ? 150 : 46; dot(g, x, y, 8, '#E5392C'); g.globalAlpha *= .5 + .5 * Math.sin(t * 5); dot(g, x, y, 14, 'rgba(229,57,44,.4)'); g.globalAlpha = 1; P.text(g, 'Recording', x + 20, y + 7, 20, '#8E1606', { align: 'left' }); }

    /** A call: both of them in one picture. */
    halves(s, t, shift) {
        const { g, f, job } = this, k = job.scale, W = this.canvas.width, H = this.canvas.height, e = back(between(t, s.d.split, s.d.split + .45)), part = (people, d, x, y, w, h) => {
            g.save(); g.setTransform(1, 0, 0, 1, 0, 0); g.beginPath(); g.rect(x, y, w, h); g.clip(); const p = people[0], z = f.tall ? 1.5 : 1.35, hy = p.v('y', t) - p.v('k', t) * p.look.size * 200, cy = hy + (f.tall ? 74 : .13 * f.h / z); g.setTransform(k * z, 0, 0, k * z, x + w / 2 + shift * k - p.v('x', t) * k * z, y + h / 2 - cy * k * z); this.world(s, t, d, people); g.restore(); };
        if (f.tall) { const cut = H * (1 - e * .5); part(s.people, s.d, 0, 0, W, cut); part(s.other.people, { ...s.d.other }, 0, cut, W, H - cut + 1); g.setTransform(1, 0, 0, 1, 0, 0); g.fillStyle = C.amber; g.fillRect(0, cut - 3 * k, W, 6 * k); }
        else { const cut = W * (1 - e * .5); part(s.people, s.d, 0, 0, cut, H); part(s.other.people, { ...s.d.other }, cut, 0, W - cut + 1, H); g.setTransform(1, 0, 0, 1, 0, 0); g.fillStyle = C.amber; g.fillRect(cut - 3 * k, 0, 6 * k, H); }
    }

    /** The picture of 2018 becomes small and goes on, inside a phone. */
    shrunk(s, t, shift) {
        const { g, f, job } = this, k = job.scale, u = ease(between(t, s.d.shrink, s.d.shrink + 1)), W = this.canvas.width, H = this.canvas.height, ph = (f.tall ? 560 : 420) * k, pw = ph * .54, w = lerp(W, pw, u), h = lerp(H, ph, u), x = W / 2 - w / 2, y = lerp(0, H / 2 - ph / 2 - (f.tall ? 90 : 46) * k, u);
        this.screen(k); P.deep(g, t, '#12305A', '#157A52'); g.setTransform(1, 0, 0, 1, 0, 0); const b = 14 * k * u; g.shadowColor = 'rgba(0,0,0,.5)'; g.shadowBlur = 40 * u; box(g, x - b, y - b * 1.8, w + b * 2, h + b * 3.6, 30 * k * u, '#0E1626'); g.shadowColor = 'transparent';
        g.save(); g.beginPath(); g.roundRect(x, y, w, h, 12 * k * u); g.clip(); const [cx, cy, z0] = this.view(s, t), z = Math.max(w / (f.w * k), h / (f.h * k)) * z0 * k * lerp(1, .8 / (f.tall ? 1 : .72), u) ; g.setTransform(z, 0, 0, z, W / 2, 0); g.translate(-cx, (y + h / 2) / z - cy); this.world(s, t, s.d, s.people); g.restore();
        this.screen(k); const a = back(between(t, s.d.shrink + .7, s.d.shrink + 1.2)); if (a > 0) { const top = f.cy - f.h / 2; g.save(); g.translate(0, top + (f.tall ? 118 : 66)); g.scale(a, a); P.logo(g, -126, 0, f.tall ? .62 : .44, t, 1); P.text(g, 'SMART Circle', 28, 13, f.tall ? 38 : 32, '#fff', { font: 'Inter Display' }); g.restore(); }
    }

    /** A screen or a page that fills the picture, as in a film when we look over somebody's shoulder. */
    insert(s, t, q, cover, shift) {
        const { g, f, job } = this, u = t - q.a + (q.from || 0), come = back(between(t, q.a, q.a + .4)), skin = C['fig-skin-' + LOOKS[q.who || 'tadala'].skin]; this.screen(job.scale); g.transform(1, 0, 0, 1, shift, 0);
        g.globalAlpha = cover; const b = g.createLinearGradient(0, -200, 0, 900); b.addColorStop(0, '#2A3A5E'); b.addColorStop(1, '#5A4A54'); g.fillStyle = b; g.fillRect(-900, -700, 1800, 2200); P.glow(g, -140, 200, 460, 'rgba(255,214,140,.4)'); g.globalAlpha = 1;
        const [y, z] = f.tall ? [-112, 1.56] : f.w > 1000 ? [118, 1.04] : [-10, 1.32];
        if (q.phone) T.phone(g, q.phone, 0, y + (1 - come) * 700, z, Math.max(0, u - .15), skin); else T.page(g, 0, (f.tall ? 20 : y - 8) + (1 - come) * 700, f.tall ? 1.42 : f.w > 1000 ? 1.15 : 1.3, Math.max(0, u - .1), q.page, q.gap);
    }
}
