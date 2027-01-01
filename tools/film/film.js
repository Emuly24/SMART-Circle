/*
 * The film of the story: every scene of Scenes.php, staged and moving from the first picture to the last. Developers only.
 * The page gets the script (tools/film-script.php), the pictures of the screens in layers, and how long each spoken line is.
 * film.draw(seconds) paints one picture; the same moment always gives the same picture.
 */
import { C, LOOKS, Actor, TAU, clamp, lerp, ease, back, bounce, between, during, rnd, dot, box, limb, track } from './rig.js';
import * as P from './places.js';

export const FORMATS = {
    '9x16': { w: 620, h: 1102, cy: 330, one: 0, two: 158, three: [-196, 8, 200], four: [-228, -80, 76, 226], small: .84, k: 1.42, px: 0, px2: 0, py: -142, ps: 1.33, tag: 20, cap: 806, size: 31, chars: 34 },
    '16x9': { w: 1100, h: 619, cy: 384, one: -270, two: 372, three: [-390, 300, 456], four: [-455, -285, 285, 455], small: .9, k: 1.42, px: 130, px2: 0, py: 112, ps: 1.38, tag: 20, cap: 638, size: 25, chars: 62 },
    '1x1': { w: 820, h: 820, cy: 322, one: -236, two: 296, three: [-312, 236, 352], four: [-336, -226, 226, 338], small: .76, k: 1.36, px: 122, px2: 0, py: 4, ps: 1.42, tag: 18, cap: 672, size: 30, chars: 46 },
};
const INK = '#14213D';
const MOODS = { smile: { smile: .45 }, glad: { smile: .95, cheek: 1 }, kind: { smile: .55, cheek: 1 }, calm: { smile: .2 }, think: { smile: -.1, worry: .45, eyeY: -.3 } };
const STEP = [0, .05, .17, .3, .44, .58, .74, .88]; // when the parts a1 … a7 of a screen appear, as a share of its time
/**
 * Who says the second line of a scene ("for you"). Only where these are words that this person would say about the own work;
 * everything else belongs to the storyteller, so that nobody speaks once as a student and then as SMART Circle.
 */
const SAYS = { decide: 'lead', reapply: 'lead', tutor_home: 'lead', publish: 'lead', board: 'lead', add: 'lead', guest: 'lead', helped: 'lead', marking: 'maupo', recheck: 'maupo', english: 'kanthuzi', ticks: 'kanthuzi',
    team: 'taina', explain: 'taina', balance: 'taina', review: 'sokoloku', head: 'nelson', safe: 'amayi', guide: 'tasneem', settled: 'angella', share: 'angella', writing: 'alice', offline: 'alice', why: 'lead' };
/** The order in which the people of "Who are we?" come in: students, guardians, teachers, schools, volunteers. */
const CIRCLE = ['maria', 'alice', 'abambo', 'kanthuzi', 'nelson', 'maupo', 'taina', 'francis', 'tasneem', 'angella'];

/* ---------- Small things that people and places need in single scenes ---------- */

/** Questions, numbers and letters that circle a head; solved: they turn into ticks. */
export function thoughts(g, t, x, y, list, a, solved = 0) {
    list.forEach((s, i) => {
        const u = i / list.length * TAU + t * (.7 - solved * .2), px = x + Math.cos(u) * (134 + solved * 26 + Math.sin(t * 2 + i) * 8), py = y - solved * 70 + Math.sin(u) * 34 + Math.sin(t * 2.6 + i * 2) * 7, k = (.8 + .25 * Math.sin(u)) * a;
        if (k <= .02) return;
        g.save(); g.translate(px, py); g.scale(k, k); g.rotate(Math.sin(t * 2.2 + i) * .16);
        if (solved > (i + 1) / (list.length + 1)) P.tick(g, 0, 0, 1, clamp((solved - (i + 1) / (list.length + 1)) * 6));
        else { box(g, -14 - s.length * 7.4, -24, 28 + s.length * 14.8, 46, 23, '#fff'); P.text(g, s, 0, 9, 25, [C['fig-purple'], C['fig-orange'], '#BE185D', C.blue][i % 4]); }
        g.restore();
    });
}
export function rings(g, t, x, y, a = 1) { for (let i = 0; i < 3; i++) { const u = (t * 1.3 + i / 3) % 1; g.globalAlpha = (1 - u) * .8 * a; g.strokeStyle = C.amber; g.lineWidth = 5; g.beginPath(); g.arc(x, y, 18 + u * 46, -2.4, -.7); g.stroke(); } g.globalAlpha = 1; }
export function hearts(g, t, x, y) { for (let i = 0; i < 5; i++) { const u = t * .45 - i * .17; if (u < 0 || u > 1) continue; g.save(); g.globalAlpha = 1 - u; g.translate(x + Math.sin(u * 7 + i) * 24 + (i - 2) * 22, y - u * 150); const k = 1 + .2 * Math.sin(t * 8); g.scale(k, k); g.fillStyle = '#E4537E'; g.beginPath(); g.moveTo(0, 7); g.bezierCurveTo(-18, -6, -8, -18, 0, -8); g.bezierCurveTo(8, -18, 18, -6, 0, 7); g.fill(); g.restore(); } }
export function paperBall(g, u, x, y, x2, y2) { if (u <= 0) return; u = clamp(u); const px = lerp(x, x2, u), py = lerp(y, y2, u) - Math.sin(u * Math.PI) * 130; g.save(); g.translate(px, py); g.rotate(u * 12); dot(g, 0, 0, 15, '#fff'); limb(g, [[-8, -5], [3, 2], [8, -6]], '#AEB9C9', 2); limb(g, [[-5, 7], [4, 4]], '#AEB9C9', 2); g.restore(); }
function atoms(g, t, x, y, a) { for (let m = 0; m < 2; m++) for (let i = 0; i < 3; i++) { const u = t * 1.4 + m * 3.1, cx = x + Math.cos(u * .6) * 90, cy = y + Math.sin(u * .9) * 26, q = i ? u * 2 + i * 2.1 : 0; g.globalAlpha = a; dot(g, cx + (i ? Math.cos(q) * 24 : 0), cy + (i ? Math.sin(q) * 20 : 0), i ? 11 : 17, i ? C.blue : C.amber); g.globalAlpha = 1; } }
function dozen(g, t, x, y, a) { for (let i = 0; i < 12; i++) { const u = clamp((t - i * .09) * 2.2); if (u <= 0) continue; const row = Math.floor(i / 4), tx = x + (i % 4 - 1.5) * 27, ty = y + row * 29 + Math.sin(t * 3 + i) * 3; g.globalAlpha = a; dot(g, lerp(x, tx, back(u)), lerp(y + 90, ty, back(u)), 11, '#D98F4A', 13); dot(g, lerp(x, tx, back(u)) - 3, lerp(y + 90, ty, back(u)) - 4, 3, '#F8DDBB'); g.globalAlpha = 1; } }
export function stars(g, t, x, y) { for (let i = 0; i < 7; i++) { const u = (t * .8 + i / 7) % 1, a = i * 2.4; g.save(); g.globalAlpha = Math.sin(u * Math.PI); g.translate(x + Math.cos(a) * (60 + u * 70), y + Math.sin(a) * (40 + u * 50)); g.rotate(t * 2 + i); g.fillStyle = C.amber; g.beginPath(); for (let q = 0; q < 10; q++) { const r = q % 2 ? 5 : 12, z = q / 10 * TAU; g.lineTo(Math.cos(z) * r, Math.sin(z) * r); } g.fill(); g.restore(); } }

/* ---------- The direction: what is special in each scene. m: its moments; who: tracks for each person ---------- */

export const hop = (a, n = 3, h = 34) => { const k = [[a, 0]]; for (let i = 0; i < n; i++) k.push([a + i * .46 + .22, h * (1 - i * .14)], [a + i * .46 + .46, 0]); return k; };
const TABLE = 496;
/** the short film */
const s2 = (m) => m.n1 - m.n0 < 9;
/** The moment when a word is said. */
const mention = (l, word, last = false) => { const i = last ? l.words.lastIndexOf(word) : l.words.indexOf(word); return i < 0 ? l.a : lerp(l.a, l.b, i / l.words.length); };
/** Everyone is named, steps forward with a wave, and then does what this person does. names: [key, the word that names this person in English, and in Chichewa], in the order of the rows on the screen. */
function roles(m, names, does, more = {}) {
    const at = names.map(([, ...words]) => Math.max(.5, mention(m.says[0], words.find((w) => m.says[0].words.includes(w)) || words[0], more.last) - .15)), who = {};
    names.forEach(([key], i) => { const own = m.says.slice(1).find((l) => l.who === key), a = at[i], k = [[0, ['sides', 'clasp', 'behind', 'rest'][i]], [a, 'wave'], [a + 1.3, does[key]]]; if (own) k.push([Math.max(a + 1.8, own.a - .1), 'tell']); k.push([m.end - .7, i % 2 ? 'heart' : 'joy']); who[key] = { pose: k.filter((x, j) => !j || x[0] > k[j - 1][0]), smile: [[0, .4], [a, 1]], cheek: 1, hop: hop(a, 1, 16) }; });
    return { near: 0, music: 'lift', steps: [0, ...at, ...Array(7).fill(m.end)], tags: names.map(([key], i) => [key, at[i]]), who };
}
const LOST = ['12 g?', 'x²', 'went?', 'mol', '√'];

export const DIRECTION = {
    stuck: (m, f) => ({ hour: 0, lamp: [f.one + 128, 1], music: 'low', panelAt: m.n0 + (m.n1 - m.n0) * .36,
        who: { maria: { table: 1, x: f.one, sit: 1, y: 606, turn: 0, tilt: [[0, .05], [m.s0 - .4, .09], [m.s0, -.04], [m.s1, .1]], worry: [[0, .5], [m.n1, .95]], smile: [[0, -.15], [m.n1, -.6]], eyeY: [[0, .8], [m.n0 + 1.6, .8], [m.n0 + 2, -.3], [m.n1 - .6, .6], [m.s0, 0], [m.s1, .8]], pose: [[0, 'desk'], [m.n0 + (m.n1 - m.n0) * .3, 'lean'], [m.n0 + (m.n1 - m.n0) * .5, 'desk'], [m.n1 - 1, 'throw'], [m.n1 - .3, 'head'], [m.s0 + .2, 'shrug'], [m.s1 - .3, 'head']] } },
        front: (g, t) => { P.table(g, f.one, TABLE); P.lamp(g, f.one + 128, TABLE - 8, t, 1); g.save(); g.translate(f.one - 8, TABLE - 12); g.scale(1.5, .55); P.book(g, t); g.restore(); const q = m.n1 - .9; if (t < q) for (let i = 0; i < 3; i++) limb(g, [[f.one + 6 + i * 5, TABLE - 18 + i * 3], [f.one + 6 + i * 5 + 22 * clamp(Math.sin(t * 3 - i) + .6), TABLE - 18 + i * 3]], C.blue, 2); paperBall(g, (t - q) / .8, f.one + 60, 420, f.one + 250, 690); paperBall(g, 1, 0, 0, f.one + 205, 702); },
        air: (g, t) => thoughts(g, t, f.one, 262, LOST, ease(between(t, m.n0 + 1, m.n0 + 2))) }),
    friend: (m, f) => ({ who: {
        maria: { x: [[0, f.w / 2 + 90], [1.7, f.two]], turn: [[0, -.8], [m.n1 - .4, -.5]], smile: [[0, -.5], [m.s0, -.2], [m.s1, .6], [m.s1 + .6, .9]], worry: [[0, .9], [m.s1 - .4, .7], [m.s1, 0]], eyeY: [[0, .9], [m.s0 - .3, .9], [m.s0, 0]], tilt: [[0, .09], [m.s0, 0]], pose: [[0, 'sad'], [m.s1, 'heart'], [m.end - 1, 'cheer']], bag: 1 },
        alice: { x: [[0, -f.w / 2 - 90], [1.5, -f.two]], pose: [[0, 'rest'], [1, 'wave'], [2, 'phone'], [m.s0, 'tell'], [m.s1 - .4, 'phone'], [m.end - .9, 'cheer']], smile: .9, hop: hop(m.end - .9, 2, 20), bag: 1 } } }),
    why: (m, f) => { const n = m.says[0], o = m.says[1], turn = mention(n, 'You are not'), us = mention(n, 'That is why'); return { near: 0, music: 'low', hour: [[0, 0], [turn, .05], [us + .6, .8], [m.end, 1]], panelAt: mention(o, 'We want') - .7, steps: [0, mention(o, 'understand'), mention(o, 'use it'), mention(o, 'help others'), o.b, m.end, m.end, m.end], who: {
        maria: { turn: [[0, 0], [us - .4, .3], [us, .5]], tilt: [[0, .09], [turn, .05], [us, 0]], worry: [[0, .9], [turn + .6, .5], [us + .6, 0]], smile: [[0, -.5], [turn + .6, -.1], [us + .5, .5], [o.b, .9]], eyeY: [[0, .9], [turn - .2, .8], [turn, 0]], pose: [[0, 'book'], [n.a + 1.5, 'head'], [turn, 'sad'], [us + .4, 'heart'], [o.b - .3, 'joy']] },
        lead: { x: [[0, f.w / 2 + 120], [us - 1.5, f.w / 2 + 120], [us - .1, f.two]], pose: [[0, 'rest'], [us - .1, 'open'], [o.a - .2, 'tell']], smile: [[0, .5], [o.a, .8]] } } }; },
    who: (m, f) => ({ near: 0, crowd: CIRCLE, burst: m.n1 - .4, steps: [0, ...[1, 2, 3, 4, 5].map((i) => m.n0 + (s2(m) ? .6 : 1) + i * (s2(m) ? .3 : .72)), m.n1 - 1.2], who: {
        lead: { ...(f.w > 1000 ? { x: -500 } : {}), pose: [[0, 'wave'], [2.2, 'open'], [m.n0 + 6, 'tell'], [m.n0 + 7, 'behind'], [m.end - 1.3, 'wave']], smile: .9 },
        amayi: { ...(f.w > 1000 ? { x: 366 } : {}), pose: [[0, 'clasp'], [1.8, 'wave'], [3.6, 'heart'], [m.end - 1.2, 'clap']], smile: 1 },
        sokoloku: { ...(f.w > 1000 ? { x: 492 } : {}), pose: [[0, 'sides'], [2.4, 'wave'], [4.4, 'clasp'], [m.end - 1.1, 'open']], smile: .9 } } }),
    learners: (m, f) => roles(m, [['alice', 'Alice'], ['maria', 'Maria'], ['amayi', 'Mrs. Chisale', 'Amayi'], ['abambo', 'Mr. Chisale', 'Abambo']], { alice: 'joy', maria: 'book', amayi: 'clap', abambo: 'hip' }),
    teachers: (m, f) => ({ ...roles(m, [['lead', 'lead tutor', 'phunzitsi wathu'], ['maupo', 'Maupo'], ['taina', 'Taina']], { lead: 'present', maupo: 'write', taina: 'count' }) }),
    school: (m, f) => roles(m, [['sokoloku', 'Mrs. Sokoloku'], ['kanthuzi', 'Mr. Kanthuzi'], ['nelson', 'Mr. Nelson Osman']], { sokoloku: 'write', kanthuzi: 'book', nelson: 'behind' }),
    road: (m, f) => roles(m, [['francis', 'Francis'], ['tasneem', 'Tasneem'], ['angella', 'Angella']], { francis: 'phone', tasneem: 'write', angella: 'chest' }, { last: true }),
    apply: (m, f) => ({ hour: .8, who: { alice: { pose: [[0, 'type'], [m.n1, 'phone']], hop: hop(m.end - .8, 1, 18) }, maria: { worry: [[0, .4], [m.end - 1, 0]], smile: [[0, 0], [m.end - 1, .6]], pose: [[0, 'rest'], [m.n0 + .6, 'think'], [m.n0 + 3, 'type']] }, aaron: { worry: [[0, .3], [m.end - 1, 0]], smile: [[0, .1], [m.end - 1, .7]], pose: [[0, 'think'], [m.n0 + 1.8, 'phone'], [m.n1 - .5, 'heart']] } } }),
    quiz: (m) => ({ hour: .7, who: { alice: { pose: [[0, 'phone'], [1, 'think'], [m.n0 + (m.n1 - m.n0) * .6, 'type'], [m.n1, 'tell'], [m.end - .7, 'cheer']], worry: [[0, .3], [m.n1 - 1, 0]], smile: [[0, .1], [m.n1 - .8, .8]] } } }),
    decide: (m, f) => ({ who: { lead: { pose: [[0, 'write'], [m.n0 + .3, 'phone'], [m.n1, 'tell']], ring: [m.n0 - .2, m.n0 + 1.3], eyeY: [[0, .5], [m.n1, 0]], brow: [[m.n0, 0], [m.n0 + .3, 1], [m.n0 + 1.4, 0]] } }, air: (g, t) => rings(g, t, f.one + 26, 395, during(t, m.n0 - .2, m.n0 + 1.5)) }),
    letter: (m, f) => ({ hour: 1, burst: m.n0 + Math.min(1.1, (m.n1 - m.n0) * .5), who: { alice: { pose: [[0, 'book'], [m.n0 + Math.min(1.1, (m.n1 - m.n0) * .5), 'cheer'], [m.n0 + 3.2, 'heart'], [m.end - 1.1, 'cheer']], hop: hop(m.n0 + Math.min(1.1, (m.n1 - m.n0) * .5), 4, 46), smile: [[0, .2], [m.n0 + 1, 1]] }, amayi: { x: [[0, f.w / 2 + 90], [1.2, f.two]], pose: [[0, 'rest'], [m.n0 + 1.2, 'clap'], [m.n1 - .3, 'heart'], [m.s0, 'tell']], smile: 1 } } }),
    guardian: (m) => ({ hour: .3, who: { amayi: { pose: [[0, 'phone'], [m.n0 + (m.n1 - m.n0) * .5, 'type'], [m.n1, 'heart']] }, abambo: { pose: [[0, 'rest'], [m.n0 + 1, 'think'], [m.n1 - .5, 'tell']], turn: [[0, -.5], [m.n1, -.2]], tilt: [[0, -.06], [m.n1, 0]] } } }),
    not_yet: (m) => ({ hour: .2, music: 'low', who: { aaron: { pose: [[0, 'book'], [m.n0 + (m.n1 - m.n0) * .45, 'sad'], [m.n1 - .8, 'heart'], [m.s0, 'tell']], smile: [[0, .1], [m.n0 + 1, -.5], [m.n1 - 1, .1], [m.end - 1, .7]], worry: [[0, .3], [m.n0 + 1, .9], [m.n1, 0]], eyeY: [[0, .7], [m.n1 - .7, 0]], tilt: [[0, 0], [m.n0 + 1.2, .09], [m.n1, 0]] } } }),
    keep: (m) => ({ who: { aaron: { pose: [[0, 'book'], [m.n1, 'tell'], [m.end - .8, 'book']], eyeY: [[0, .7], [m.n1, 0]] } } }),
    reapply: (m, f) => ({ hour: 1, burst: m.n1 - .6, who: { aaron: { pose: [[0, 'type'], [m.n1 - .7, 'cheer'], [m.s0 + .6, 'heart'], [m.end - 1, 'cheer']], hop: hop(m.n1 - .7, 4, 44), smile: [[0, .2], [m.n1 - .7, 1]] }, lead: { x: [[0, f.w / 2 + 90], [1.4, f.two]], pose: [[0, 'rest'], [1, 'wave'], [3, 'rest'], [m.n1 - .5, 'clap'], [m.s0, 'tell']] } } }),
    setup: (m) => ({ hour: .9, who: { alice: { pose: [[0, 'type'], [m.n1, 'tell'], [m.end - .8, 'cheer']] }, maria: { pose: [[0, 'phone'], [1.5, 'type'], [m.n1, 'phone'], [m.end - .7, 'wave']] } } }),
    home: (m) => ({ hour: 1, who: { alice: { pose: [[0, 'wave'], [2.4, 'phone'], [m.n1 - 2, 'point'], [m.n1, 'tell']], hop: hop(.5, 2, 20) } } }),
    honest: (m, f) => ({ chalk: ['Taught at school', '→ open for you'], who: { alice: { pose: [[0, 'rest'], [m.n0, 'point'], [m.n0 + 2.5, 'heart'], [m.s0, 'tell']] }, maria: { pose: [[0, 'think'], [m.n0 + 3, 'point'], [m.n1, 'rest']], smile: [[0, .1], [m.n1 - 1, .7]] } }, mates: 1 }),
    lesson: (m) => ({ hour: .4, who: { alice: { pose: [[0, 'phone'], [m.n0 + 1.6, 'think'], [m.n0 + (m.n1 - m.n0) * .62, 'type'], [m.s0, 'tell']], worry: [[0, .1], [m.n0 + 1.8, .6], [m.n1, 0]], smile: [[0, .3], [m.n0 + 1.8, 0], [m.n1, .8]], brow: [[m.n1 - 1, 0], [m.n1 - .6, 1], [m.n1, 0]] } } }),
    play: (m) => ({ hour: 1, who: { alice: { pose: [[0, 'type'], [m.n0 + 3.2, 'cheer'], [m.n0 + 4.4, 'type'], [m.s0, 'tell']], hop: hop(m.n0 + 3.2, 2, 30) }, maria: { pose: [[0, 'type'], [m.n0 + 2.2, 'think'], [m.n0 + 4, 'type'], [m.n1 - .7, 'cheer'], [m.n1 + .8, 'rest']] } } }),
    drawing: (m) => ({ hour: .9, who: { alice: { pose: [[0, 'swipe'], [m.n1 - .2, 'tell'], [m.end - .6, 'cheer']] }, maria: { pose: [[0, 'swipe'], [m.n1, 'heart'], [m.end - .7, 'wave']] } } }),
    marking: (m) => ({ chalk: ['Well done!', 'Next step: …'], who: { maupo: { pose: [[0, 'write'], [m.n0 + (m.n1 - m.n0) * .6, 'point'], [m.s0, 'tell']] }, taina: { pose: [[0, 'book'], [m.n0 + 2.4, 'write'], [m.n1, 'heart']] } } }),
    recheck: (m, f) => ({ hour: .8, who: { alice: { pose: [[0, 'think'], [m.n0 + .8, 'type'], [m.n0 + 3.4, 'phone'], [m.n1 - .8, 'cheer'], [m.n1 + 1, 'heart']], hop: hop(m.n1 - .8, 2, 30), worry: [[0, .4], [m.n1 - 1, 0]] }, maupo: { pose: [[0, 'wave'], [2, 'think'], [m.n1 - 1.4, 'point'], [m.s0, 'tell']] } } }),
    lost: (m, f) => ({ hour: 0, music: 'low', lamp: 1, who: { maria: { table: 1, x: f.one, sit: 1, y: 606, turn: 0, worry: [[0, .3], [m.n0 + (m.n1 - m.n0) * .7, .9], [m.s0, .9], [m.s1, .4]], smile: [[0, .1], [m.n0 + (m.n1 - m.n0) * .7, -.5], [m.s1, -.1]], eyeY: [[0, .8], [m.n0 + 3.8, .8], [m.n0 + 4.2, -.2], [m.n1, .5], [m.s0, 0]], pose: [[0, 'desk'], [m.n0 + 1.2, 'lean'], [m.n0 + 2.8, 'desk'], [m.n0 + (m.n1 - m.n0) * .72, 'head'], [m.s0, 'shrug'], [m.s1, 'lean']] } },
        front: (g, t) => { P.table(g, f.one, TABLE); P.lamp(g, f.one + 128, TABLE - 8, t, 1); g.save(); g.translate(f.one - 8, TABLE - 12); g.scale(1.5, .55); P.book(g, t); g.restore(); }, air: (g, t) => thoughts(g, t, f.one, 262, ['12 × 24?', 'mol', '÷ ?', 'g'], ease(between(t, m.n0 + 1.5, m.n0 + 2.5))) }),
    ask_help: (m, f) => ({ hour: .15, who: { maria: { worry: [[0, .8], [m.s1, .2], [m.end - 1, 0]], smile: [[0, -.3], [m.s1, .3], [m.end - .8, .9]], pose: [[0, 'sad'], [m.n0 + .8, 'heart'], [m.n0 + 1.8, 'type'], [m.s0, 'tell'], [m.s1 - .2, 'heart']], eyeY: [[0, .6], [m.n0 + 2, .6], [m.s0, 0]] }, lead: { x: [[0, f.w / 2 + 90], [m.n1 - 2.6, f.w / 2 + 90], [m.n1 - 1.2, f.two]], ring: [m.n1 - 1, m.s1], pose: [[0, 'rest'], [m.n1 - 1.1, 'phone'], [m.s1, 'heart'], [m.s1 + .8, 'tell']], brow: [[m.n1 - 1, 0], [m.n1 - .7, 1], [m.s1, 0]] } }, air: (g, t) => rings(g, t, f.two - 26, 395, during(t, m.n1 - 1, m.n1 + .6)) }),
    explain: (m, f) => ({ who: { taina: { pose: [[0, 'wave'], [1.5, 'point'], [m.n1, 'clasp'], [m.s0 + 2, 'tell'], [m.s0 + 4.4, 'point'], [m.s1, 'open']], smile: .8 } }, air: (g, t) => { if (t > m.s0 - .3) dozen(g, t - m.s0 + .3, f.one + 142, 262, 1 - ease(between(t, m.s1, m.s1 + .5))); else atoms(g, t, f.tall ? 180 : f.one, f.tall ? 320 : 196, ease(between(t, .6, 1.2)) * (1 - ease(between(t, m.s0 - .7, m.s0 - .3)))); } }),
    got_it: (m, f) => ({ first: 'moles', panelAt: m.n1 + .05, span: m.s1 - m.s0 + 1.2, hour: [[0, 0], [m.s0, .25], [m.end, 1]], lamp: 1, burst: m.s1 - 1.5, music: 'lift', who: { maria: { table: 1, x: f.one, y: 606, sit: [[0, 1], [m.s1 - 1.75, 1], [m.s1 - 1.5, 0]], turn: 0, worry: [[0, .4], [m.s0, .3], [m.s0 + 2, 0]], smile: [[0, 0], [m.s0, .2], [m.s0 + 2.4, 1]], brow: [[m.s0 + 1.6, 0], [m.s0 + 1.9, 1.4], [m.s1, .5]], cheek: [[m.s0 + 1.8, 0], [m.s0 + 2.4, 1]], eyeY: [[0, .7], [m.s0 + 1.4, .7], [m.s0 + 1.8, 0]], pose: [[0, 'lean'], [m.n0 + 1.4, 'desk'], [m.s0 + 1.7, 'heart'], [m.s1 - 1.7, 'cheer']], hop: hop(m.s1 - 1.5, 5, 52) } },
        front: (g, t) => { g.save(); g.globalAlpha *= 1; P.table(g, f.one, TABLE); P.lamp(g, f.one + 128, TABLE - 8, t, 1 - ease(between(t, m.s1 - 1, m.end))); g.save(); g.translate(f.one - 8, TABLE - 12); g.scale(1.5, .55); P.book(g, t); g.restore(); g.restore(); },
        air: (g, t) => { thoughts(g, t, f.one, 262, ['mol', 'x²', 'went', '÷ 24'], 1, between(t, m.s0 + 1, m.s1)); if (t > m.s0 + 1.7 && t < m.s1 + .6) P.bulb(g, f.one - 152, 318, .8 * back(between(t, m.s0 + 1.7, m.s0 + 2.1)) * (1 - ease(between(t, m.s1 + .2, m.s1 + .6))), t); } }),
    offline: (m) => ({ sit: 1, who: { alice: { pose: [[0, 'book'], [m.n0 + 3, 'type'], [m.n1 - .6, 'heart'], [m.s0, 'tell']], eyeY: [[0, .6], [m.n1, 0]] } } }),
    english: (m) => ({ chalk: ['a piece of cake', '= very easy'], who: { maria: { pose: [[0, 'book'], [m.n0 + 3, 'think'], [m.n1 - .8, 'cheer'], [m.s0, 'heart']] }, kanthuzi: { pose: [[0, 'point'], [m.n0 + 3, 'open'], [m.n0 + 5, 'point'], [m.s0, 'tell']] } } }),
    writing: (m) => ({ hour: .5, who: { alice: { pose: [[0, 'think'], [1.2, 'type'], [m.s0, 'tell']] }, maria: { pose: [[0, 'type'], [m.n0 + 2.4, 'think'], [m.n0 + 3.8, 'type'], [m.n1 + .4, 'heart']], worry: [[0, .2], [m.n1, 0]] } } }),
    tutor_home: (m) => ({ who: { lead: { pose: [[0, 'phone'], [m.n0 + 2, 'type'], [m.n1 - .6, 'cheer'], [m.s0, 'tell']] } } }),
    publish: (m) => ({ who: { lead: { pose: [[0, 'write'], [m.n0 + 4.2, 'think'], [m.n0 + 5.4, 'write'], [m.n1 - .4, 'point'], [m.s0, 'tell']] } } }),
    board: (m) => ({ who: { lead: { pose: [[0, 'write'], [m.n0 + 1.2, 'point'], [m.n0 + 3, 'open'], [m.n0 + 4.4, 'point'], [m.s0, 'tell']] } } }),
    balance: (m, f) => ({ who: { taina: { pose: [[0, 'think'], [m.n0 + .6, 'point'], [m.n1 - .7, 'cheer'], [m.s0, 'tell']], hop: hop(m.n1 - .7, 2, 22) } }, air: (g, t) => atoms(g, t, f.tall ? 185 : f.one, f.tall ? 330 : 190, ease(between(t, .6, 1.2))) }),
    add: (m) => ({ who: { lead: { pose: [[0, 'tell'], [m.n0 + 1.4, 'rest'], [m.n0 + 2.4, 'throw'], [m.n0 + 3.2, 'point'], [m.n1, 'tell']] } } }),
    team: (m) => ({ chalk: ['Our team', 'Maths · Chemistry'], who: { maupo: { pose: [[0, 'write'], [m.n0 + 2.2, 'wave'], [m.n0 + 3.8, 'heart'], [m.s0, 'rest']] }, taina: { pose: [[0, 'wave'], [1.8, 'write'], [m.n1 - .6, 'heart'], [m.s0, 'tell']] } } }),
    review: (m) => ({ chalk: ['The cell', 'nucleus, wall'], who: { sokoloku: { pose: [[0, 'write'], [m.n0 + 3, 'think'], [m.n0 + 4.6, 'write'], [m.s0, 'tell']] }, kanthuzi: { pose: [[0, 'book'], [m.n0 + 3.5, 'point'], [m.n1, 'heart'], [m.end - 1, 'clap']] } } }),
    ticks: (m) => ({ chalk: ['Tenses', 'taught: yes'], who: { kanthuzi: { pose: [[0, 'write'], [m.n0 + 2.4, 'point'], [m.s0, 'tell']] }, alice: { pose: [[0, 'heart'], [m.n0 + 4, 'cheer'], [m.n0 + 6, 'rest'], [m.end - .8, 'cheer']], hop: hop(m.n0 + 4, 4, 36) } }, mates: 1 }),
    guest: (m, f) => ({ who: { sokoloku: { x: [[0, -f.w / 2 - 90], [1.5, -f.two]], pose: [[0, 'rest'], [1.4, 'wave'], [m.n0 + 3.2, 'point'], [m.n0 + 5.2, 'open'], [m.n1, 'heart']] }, lead: { pose: [[0, 'wave'], [2.2, 'rest'], [m.n0 + 5, 'think'], [m.n1 - .8, 'clap'], [m.s0, 'tell']] } } }),
    practical: (m) => ({ who: { maria: { pose: [[0, 'think'], [m.n0 + .8, 'write'], [m.n0 + 3.2, 'point'], [m.n0 + 4.4, 'write'], [m.s0, 'tell'], [m.end - .7, 'cheer']], smile: .9 } } }),
    head: (m) => ({ who: { nelson: { pose: [[0, 'book'], [m.n0 + 2.6, 'point'], [m.n0 + 5, 'book'], [m.s0, 'tell']] } } }),
    safe: (m) => ({ who: { lead: { pose: [[0, 'phone'], [m.n0 + 1, 'type'], [m.n0 + 3, 'heart'], [m.n1, 'rest']], smile: [[0, .1], [m.n0 + 3, .5]] }, amayi: { pose: [[0, 'rest'], [m.n0 + 2.4, 'think'], [m.n1 - 1, 'heart'], [m.s0, 'tell']], turn: [[0, -.4], [m.n1, -.2]] } } }),
    helped: (m) => ({ who: { francis: { pose: [[0, 'think'], [m.n0 + 2, 'phone'], [m.n1 - .6, 'cheer'], [m.n1 + 1, 'heart']], worry: [[0, .5], [m.n1 - 1, 0]], smile: [[0, 0], [m.n1 - 1, .8]] }, tasneem: { pose: [[0, 'write'], [m.n0 + 3.4, 'think'], [m.n0 + 5, 'write'], [m.n1, 'heart']] }, lead: { pose: [[0, 'rest'], [m.n0 + 1.4, 'point'], [m.n0 + 4, 'heart'], [m.s0, 'tell']] } } }),
    settled: (m) => ({ burst: m.n0 + 2.4, who: { angella: { pose: [[0, 'rest'], [m.n0 + 1.8, 'cheer'], [m.n0 + 4, 'heart'], [m.s0, 'tell']], hop: hop(m.n0 + 1.8, 4, 40) }, francis: { pose: [[0, 'wave'], [2.4, 'clap'], [m.n1, 'rest'], [m.end - .9, 'wave']] }, tasneem: { pose: [[0, 'book'], [m.n0 + 2, 'clap'], [m.n0 + 4, 'heart']] } } }),
    guide: (m) => ({ who: { maria: { pose: [[0, 'phone'], [m.n0 + 2.6, 'heart'], [m.n1 - .5, 'cheer']] }, francis: { pose: [[0, 'rest'], [m.n0 + 1.6, 'point'], [m.n0 + 4, 'open'], [m.n1, 'rest']] }, tasneem: { pose: [[0, 'wave'], [2, 'heart'], [m.n0 + 4, 'point'], [m.s0, 'tell']] } } }),
    story: (m, f) => ({ near: 0, music: 'lift', panelAt: Math.max(.34, m.n1 - 1.4), steps: [0, m.says[1].a, m.says[2].a, m.says[3].a, m.says[3].a + 1.3, m.end, m.end, m.end], who: {
        angella: { x: f.tall ? 0 : f.w === f.h ? -262 : -330, k: f.k * (f.tall ? 1.08 : 1.1), y: f.tall ? 636 : 616, turn: 0, eyeX: 0, pose: [[0, 'wave'], [m.n1 - .2, 'small'], [m.says[1].a + 1.4, 'me'], [m.says[2].a, 'count'], [m.says[2].a + 1.9, 'beat'], [m.says[3].a, 'chest'], [m.says[3].a + 1.9, 'offer'], [m.says[3].b + .2, 'heart']], smile: [[0, .9], [m.says[1].a, .35], [m.says[2].a, .5], [m.says[3].a, 1]] },
        alice: { x: f.tall ? -212 : f.w === f.h ? 262 : 322, k: f.k * .86, y: f.tall ? 604 : 606, turn: f.tall ? .5 : .5, flip: !f.tall, eyeX: .7, pose: [[0, 'clasp'], [m.says[2].a + .4, 'think'], [m.says[3].a + .6, 'joy']], smile: [[0, .5], [m.says[3].a, 1]] },
        maria: { x: f.tall ? 212 : f.w === f.h ? 362 : 446, k: f.k * .86, y: f.tall ? 604 : 612, turn: .5, flip: true, eyeX: .7, pose: [[0, 'sides'], [m.says[1].a + .6, 'cradle'], [m.says[3].b, 'clap']], smile: [[0, .4], [m.says[3].a, .9]] } } }),
    shine: (m, f) => ({ burst: m.n1 - .9, music: 'lift', mates: 3, chalk: ['24 g → 1 mol', '12 g → ½ mol'], who: {
        maria: { pose: [[0, 'rest'], [m.n0 + .5, 'raise'], [m.n0 + (m.n1 - m.n0) * .45, 'point'], [m.n1 - .8, 'cheer'], [m.s0, 'heart'], [m.s0 + 1.5, 'tell'], [m.s1, 'cheer']], hop: [...hop(m.n1 - .8, 2, 34), ...hop(m.s1, 3, 40)], smile: 1, cheek: 1 },
        alice: { pose: [[0, 'rest'], [m.n0 + 2, 'heart'], [m.n1 - .9, 'clap'], [m.end - 1.2, 'cheer']], hop: hop(m.n1 - .7, 4, 24), smile: 1 }, sokoloku: { pose: [[0, 'open'], [m.n0 + 1.4, 'point'], [m.n0 + 3, 'heart'], [m.n1 - .9, 'clap'], [m.end - 1, 'heart']], smile: 1 } }, air: (g, t) => { if (t > m.s1 - .2) hearts(g, t - m.s1 + .2, f.sq3 ?? (f.tall ? f.three[0] : f.three[0]), 300); } }),
    share: (m, f) => ({ late: 1, who: { angella: { pose: [[0, 'type'], [m.n0 + 2.2, 'throw'], [m.n0 + 3.6, 'wave'], [m.s0, 'tell']] }, francis: { pose: [[0, 'wave'], [3, 'heart'], [m.end - 1.4, 'wave']] }, tasneem: { pose: [[0, 'heart'], [m.n0 + 2.4, 'wave'], [m.n1, 'heart'], [m.end - 1, 'cheer']] } },
        air: (g, t) => { const u = between(t, m.n0 + 2.3, m.n0 + 7); if (u > 0 && u < 1) { const pos = (v) => [f.three[0] + 90 + v * (f.w * .9), 330 - Math.sin(v * 2.6) * 300 + Math.sin(v * 12) * 34]; const a = pos(u), b = pos(u + .01); for (let i = 1; i < 14; i++) { const q = pos(u - i * .018); if (u - i * .018 > 0) dot(g, ...q, 2.6, 'rgba(255,255,255,.8)'); } P.plane(g, ...a, 1.1, Math.atan2(b[1] - a[1], b[0] - a[0])); } } }),
};

/* ---------- The film ---------- */

export class Film {
    /**
     * data: the script; job: {film, format, lang, scale}; layers: {name: [...]}; lines: what measure() asked for, with ms and env.
     */
    constructor(canvas, data, job, layers, cards) {
        Object.assign(C, data.colours); Object.assign(LOOKS, data.looks);
        this.data = data; this.job = job; this.layers = layers; this.cards = cards; this.ny = job.lang === 'ny';
        this.f = { ...FORMATS[job.format] }; this.f.tall = job.format === '9x16';
        canvas.width = Math.round(this.f.w * job.scale / 2) * 2; canvas.height = Math.round(this.f.h * job.scale / 2) * 2;
        this.canvas = canvas; this.g = canvas.getContext('2d', { alpha: false }); this.g.imageSmoothingQuality = 'high';
        const S = data.scenes, chapters = Object.keys(data.chapters), card = (k) => ({ key: 'chapter', chapter: k }), short = (k) => ({ key: k, short: true }), long = (k) => ({ key: k, short: false });
        this.list = job.film === 'join' ? [...data.reel.map(short), { key: 'facts' }, { key: 'end' }] : chapters.flatMap((c, i) => [...(i === 1 ? data.opening.map((k) => ({ ...short(k), teaser: true })) : []), card(i ? c : 'hello'), ...Object.keys(S).filter((k) => S[k].chapter === c).map(long)]).concat({ key: 'end' });
        for (const s of this.list) s.lines = this.words(s);
    }

    /** What is said in a scene: [who, words]. The narrator is null. */
    words(s) {
        const i = this.ny ? 1 : 0, d = this.data;
        if (s.key === 'facts') return [[null, this.ny ? 'Kwa makolo.' : 'For parents.'], ...d.facts.map((x) => ['lead', x[i]])]; // one person says them all: the tutor, to Alice's parents
        if (s.key === 'chapter') return [[null, s.chapter === 'hello' ? d.hello[i] : d.values[s.chapter][i]]];
        if (s.key === 'end') return [[null, 'SMART Circle. ' + d.promise[i]], [null, this.ny ? 'Lembetsani kwaulere lero. Form 1 mpaka Form 4.' : 'Apply for free today. Form 1 to Form 4.'], [null, this.ny ? 'Mukudziwa wophunzira amene wasowa chochita? M’tumizireni kanemayu.' : 'Do you know a student who is stuck? Send them this film.']];
        const c = d.scenes[s.key], talk = (c.talk || []).filter((x) => !s.short || (x[3] && !s.teaser)).map((x) => [x[0], x[1 + i]]);
        if (s.short) return [[null, c.short[i]], ...talk];
        return [[null, c[this.ny ? 'ny' : 'en'][0]], ...talk, [SAYS[s.key] || null, c[this.ny ? 'ny' : 'en'][1]]];
    }

    /** lines[i][j] = {ms, env}: how long each line takes. Sets every moment of the film. */
    time(lines) {
        let at = 0;
        this.cues = []; this.said = []; this.moods = [];
        this.list.forEach((s, i) => {
            const quick = s.short, gap = quick || s.key === 'facts' ? .12 : .32, L = lines[i];
            let t = quick ? .36 : s.key === 'end' ? .7 : s.key === 'chapter' ? .55 : s.key === 'facts' ? .5 : .75;
            s.at = at;
            s.says = s.lines.map(([who, words], j) => { const l = { who, words, a: t, b: t + L[j].ms / 1000, env: L[j].env }; t = l.b + gap; return l; });
            s.len = s.key === 'end' ? Math.max(6, t + 1.5) : s.key === 'chapter' ? Math.max(2.9, t + .25) : Math.max(quick ? 2.2 : 5, t + (quick || s.key === 'facts' ? .2 : .75));
            const n = s.says[0], x = s.says.slice(1), last = x[x.length - 1];
            s.m = { n0: n.a, n1: n.b, s0: x[0]?.a ?? n.b + .1, s1: x[0]?.b ?? s.len - .2, end: s.len, last, says: s.says };
            for (const l of s.says) this.said.push({ ...l, a: at + l.a, b: at + l.b, silent: s.key === 'end' || s.key === 'chapter' });
            if (DIRECTION[s.key]) this.stage(s); else if (s.key === 'facts') this.family(s);
            s.says.forEach((l, j) => { if (s.key === 'facts' && j > 0) this.cues.push([at + l.a - .1, 'pop']); });
            this.moods.push([at, s.d?.music || 'bright']);
            this.cues.push([at, 'whoosh']);
            for (const p of [...(s.people || []), ...(s.crowd || []), ...(s.mates || [])]) p.others = s.says.filter((l) => l.who !== p.key);
            at += s.len;
        });
        this.total = at;
        return { total: at, cues: this.cues, moods: this.moods, said: this.said };
    }

    /** Puts the people of a scene on their places and gives them something to do until its last picture. */
    stage(s) {
        const { f } = this, scene = this.data.scenes[s.key], who = scene.people, d = s.d = DIRECTION[s.key](s.m, f), n = who.length;
        const spots = n === 1 ? [f.one] : n === 2 ? [-f.two, f.two] : n === 4 ? f.four : f.three, m = s.m;
        s.people = who.map(([key, , mood], i) => {
            const mine = d.who?.[key] || {}, side = spots[i] > (n === 1 ? f.px - 1 : 20) && !(n === 1) ? -1 : 1, talk = s.says.filter((l) => l.who === key), base = MOODS[mood] || {};
            const look = [[0, side * .45]], eye = [[0, side * .5]], smile = [[0, base.smile ?? .3]];
            for (const l of s.says.slice(1)) { const own = l.who === key; look.push([l.a - .25, own ? side * .12 : side * .45], [l.b, side * .35]); eye.push([l.a - .2, own ? 0 : side * .7], [l.b + .1, side * .2]); }
            for (let q = 1.6; q < m.len; q += 2.2) eye.push([q, 0]);
            if (talk.length) smile.push([talk[0].a, Math.max(.55, base.smile ?? .4)]);
            const t = { k: n === 4 ? f.k * f.small : n === 3 ? f.k * (f.tall ? .93 : .9) : f.k, x: spots[i], flip: side < 0, turn: look, eyeX: eye, ...base, ...mine };
            t.smile = mine.smile ?? (talk.length && typeof (base.smile) === 'number' ? smile : base.smile ?? .3);
            if (t.lean === undefined) t.lean = [...Array(Math.ceil(s.len / 1.5) + 1).keys()].map((q) => [q * 1.5, (q % 2 ? 1 : -1) * (.02 + rnd(q + i * 7) * .025)]);
            if (t.brow === undefined && talk.length) t.brow = talk.flatMap((l) => { const o = [[l.a - .1, 0]]; for (let q = l.a + .2, z = 1; q < l.b - .3; q += .75, z ^= 1) o.push([q, z * .9]); return [...o, [l.b, 0]]; });
            if (d.sit) { t.sit = 1; t.y = 606; }
            return new Actor(key, t, talk.map((l) => l));
        });
        if (d.crowd) s.crowd = d.crowd.map((key, i) => {
            const n = d.crowd.length, half = Math.ceil(n / 2), row = f.tall ? Math.floor(i / half) : 0, c = f.tall ? i % half : i, of = f.tall ? half : n, side = c - (of - 1) / 2, group = [1, 1, 2, 3, 4, 5, 5, 5, 5, 5][i], at = d.steps[group] + (i % 5) * .1;
            const x = f.tall ? side * 128 + (row ? 20 : -10) : f.w > 1000 ? [-428, -362, -292, -220, 210, 262, 314, 420, 452, 540][i] : (side + (side < 0 ? -1.5 : 1.5)) * (f.w / (n + 3.4)), y = f.tall ? 520 + row * 58 : f.w === f.h ? 592 : 548;
            return new Actor(key, { k: f.k * (f.tall ? .66 : f.w === f.h ? .56 : .8), x: [[at - .3, x + (x < 0 ? -f.w * .8 : f.w * .8)], [at + .9, x]], y, turn: side < 0 ? .25 : -.25, smile: .9, cheek: 1, pose: [[0, 'rest'], [at + .8, i % 3 ? 'wave' : 'rest'], [at + 2.2 + i * .15, i % 2 ? 'heart' : 'rest'], [m.end - 1.6 + (i % 4) * .15, i % 3 === 1 ? 'clap' : 'wave']] });
        });
        if (d.mates) s.mates = [...Array(d.mates === 1 ? 2 : 4).keys()].map((i) => new Actor('mate' + (i + 1), { x: 0, k: .98, sit: 1, pose: d.mates === 3 ? [[0, 'desk'], [m.n0 + i * .2 + .6, i % 2 ? 'raise' : 'desk'], [m.n0 + 2.4 + i * .1, 'lean'], [m.n1 - .9 + i * .1, 'clap'], [m.end - 1.2 + i * .1, 'cheer']] : [[0, 'desk'], [2 + i, 'lean'], [4 + i * .7, 'desk']], smile: .8, turn: [[0, -.4], [1.5 + i * .4, .3], [3.6, -.3]] }));
        // The screen: opens from the card that came in, shows its parts while the narrator speaks, folds into the card that goes on.
        const open = d.panelAt ?? (s.short ? .34 : 1.0), close = s.len - (s.short ? .2 : .55), span = d.span ?? Math.max(.9, Math.min((m.n1 - open) * .94, 11));
        s.panel = { open, close, step: (i) => d.steps?.[i] ?? open + .3 + STEP[Math.min(i, 7)] * span };
        if (d.first) { const o = s.short ? .34 : .8, w = m.n1 - .35 - o; s.before = { name: d.first, open: o, close: m.n1 - .3, last: m.n1 + .05, step: (i) => o + .2 + STEP[Math.min(i, 7)] * w * .9 }; }
        const used = new Set((this.layers[scene.panel] || []).map((l) => l.step).filter((x) => x > 0));
        for (const i of used) this.cues.push([s.at + s.panel.step(i), (this.layers[scene.panel].some((l) => l.step === i && l.kind === 'pop')) ? 'tick' : 'tap']);
        this.cues.push([s.at + open, 'pop']);
        if (d.burst) this.cues.push([s.at + d.burst, 'joy']);
        for (const p of s.people) if (p.d.ring) this.cues.push([s.at + p.d.ring[0], 'ring']);
    }

    /** The tutor tells Alice's parents what they should know; they listen, look at each other and nod. */
    family(s) {
        const { f } = this, sq = f.w === f.h, base = f.tall ? 690 : sq ? 676 : 616, mk = (key, x, k, more) => new Actor(key, { k, x, y: base, cheek: 1, smile: .8, ...more }, s.says.filter((l) => l.who === key)), at = (n) => s.says[n].a;
        const nods = (o) => s.says.slice(1).flatMap((l, n) => ((n + o) % 2 ? [] : [[l.b - .5, 0], [l.b - .3, .11], [l.b - .05, -.02], [l.b + .15, 0]]));
        const X = f.tall ? [-188, 0, 190] : sq ? [88, 216, 334] : [226, 356, 474], k = f.tall ? 1.2 : sq ? .8 : 1.16;
        s.people = [mk('amayi', X[0], k, { turn: .35, eyeX: .7, tilt: nods(0), pose: [[0, 'wave'], [1.6, 'clasp'], [at(3), 'joy'], [at(5), 'sides'], [s.len - 1, 'clap']] }), mk('abambo', X[2], k, { flip: true, turn: .35, eyeX: .7, tilt: nods(1), pose: [[0, 'sides'], [at(2), 'think'], [at(4), 'hip'], [at(6), 'chest']] }),
            mk('lead', X[1], k, { y: base + 12, turn: [[0, 0], [at(2), -.3], [at(4), .3], [at(6), 0]], pose: [[0, 'rest'], [at(1) - .2, 'tell']] })];
    }

    /* ---------- Painting ---------- */

    draw(ms) {
        const t = clamp(ms / 1000, 0, this.total - .001), { g, f, job } = this;
        let i = this.list.findIndex((s) => t < s.at + s.len); if (i < 0) i = this.list.length - 1;
        const s = this.list[i], u = t - s.at, slide = i > 0 && this.list[i - 1].len ? ease(between(u, 0, s.short ? .34 : .5)) : 1;
        g.setTransform(1, 0, 0, 1, 0, 0);
        if (slide < 1) { this.scene(this.list[i - 1], this.list[i - 1].len + u, -slide * f.w); this.scene(s, u, (1 - slide) * f.w); }
        else this.scene(s, u, 0);
        this.screen(job.scale); this.head(s, t, slide); this.caption(t);
    }

    screen(k) { this.g.setTransform(k, 0, 0, k, this.canvas.width / 2, this.canvas.height / 2 - this.f.cy * k); }

    /** The camera comes a little closer to the one who speaks. Never so close that a screen or a listener is cut off: everything that is shown can be seen whole. */
    camera(s, t) {
        const { f } = this; let z = 1, x = 0, y = 0; // it rests between its moves: a picture that drifts all the time doubles the size of the file
        if (s.people && s.key !== 'facts' && s.d.near !== 0) {
            for (const l of s.says.slice(1)) {
                const p = s.people.find((q) => q.key === l.who); if (!p || s.teaser) continue;
                const e = during(t, l.a - .35, l.b + .3, .6) * (l.b - l.a > 1.4 ? 1 : .5), Z = f.tall ? .1 : .09, room = f.w / 2 - f.w / (2 * (1 + Z));
                z += e * Z; x += e * clamp(p.v('x', t), -room, room); y += e * (f.tall ? -30 : -4);
            }
        }
        return [z, x, y];
    }

    scene(s, t, shift) {
        const { g, f, job } = this, W = this.canvas.width, k = job.scale;
        g.save(); g.setTransform(1, 0, 0, 1, 0, 0);
        g.beginPath(); g.rect(Math.max(0, shift * k), 0, Math.min(W, W + shift * k) - Math.max(0, shift * k) + 1, this.canvas.height); g.clip();
        const [z, cx, cy] = this.camera(s, t);
        g.setTransform(k * z, 0, 0, k * z, W / 2 + shift * k - cx * k * z, this.canvas.height / 2 - (f.cy + cy) * k * z);
        if (s.key === 'facts') this.facts(s, t); else if (s.key === 'end') this.end(s, t); else if (s.key === 'chapter') this.chapter(s, t); else this.place(s, t, cx);
        g.restore();
    }

    place(s, t, cam) {
        const { g, f } = this, scene = this.data.scenes[s.key], d = s.d;
        const chalk = d.chalk ? (q) => d.chalk.forEach((w, i) => P.written(q, w, -526, 158 + i * 56, 35, i ? '#FFE08A' : '#F3F7F2', between(t, .4 + i * 1.1, 1.6 + i * 1.2), { weight: 600 })) : null;
        if (scene.place === 'home') P.home(g, t, d.hour === undefined ? .8 : typeof d.hour === 'number' ? d.hour : track(d.hour, t));
        else if (scene.place === 'class') { g.save(); if (f.tall) g.translate(352, 0); else if (f.w > 1000) g.translate(46, 0); else g.translate(130, 0); P.classroom(g, t, chalk); g.restore(); }
        else if (scene.place === 'office') P.office(g, t); else if (scene.place === 'lab') P.lab(g, t); else if (scene.place === 'bus') P.bus(g, t);
        else if (scene.place === 'campus') P.campus(g, t, cam); else P.village(g, t, cam, d.late || 0);
        if (scene.place === 'bus') for (const p of s.people) P.seat(g, p.v('x', t), 540);
        if (d.music === 'low' || d.lamp) { const n = typeof d.hour === 'number' ? 1 - d.hour : 1 - track(d.hour, t); const v = g.createRadialGradient(f.one + 60, 400, 120, f.one + 60, 400, 900); v.addColorStop(0, 'rgba(10,10,40,0)'); v.addColorStop(1, `rgba(10,10,40,${.5 * clamp(n)})`); g.fillStyle = v; g.fillRect(-1700, -700, 3400, 2000); }
        if (d.lamp) P.lampLight(g, f.one + 128, TABLE - 8, t, s.key === 'got_it' ? 1 - ease(between(t, s.m.s1 - 1, s.len)) : 1);
        if (f.w === f.h || f.tall || s.people.length === 1) this.panel(s, t);
        s.crowd?.forEach((p) => p.draw(g, t));
        s.people.forEach((p) => p.draw(g, t));
        if (!(f.w === f.h || f.tall || s.people.length === 1)) this.panel(s, t);
        for (const [key, a] of d.tags || []) { const p = s.people.find((q) => q.key === key), u = back(between(t, a, a + .35)); if (u <= 0) continue; const name = this.data.names[key]; g.font = `700 ${f.tag}px Inter`; const w = g.measureText(name).width + 26; g.save(); g.translate(p.v('x', t), f.tall ? 648 : 628 - 92); g.scale(u, u); box(g, -w / 2, -17, w, 34, 17, C.amber); P.text(g, name, 0, f.tag * .36, f.tag, INK); g.restore(); }
        d.front?.(g, t); s.people.forEach((p) => p.arms(g)); d.air?.(g, t);
        if (s.mates) s.mates.forEach((p, i) => { const n = s.mates.length, x = (i - (n - 1) / 2) * (f.w / (n + .2)) , y = f.tall ? 752 : 706; p.d.x = x; p.d.y = y; if (!f.tall && n < 3) return; p.draw(g, t); P.desk(g, x, y, .9); });
        if (d.burst) { P.confetti(g, f.tall ? 0 : f.one * .4, 420, t - d.burst, 70, f.tall ? 420 : 460); if (t > d.burst && t < d.burst + 2.4) stars(g, t, s.people[0].v('x', t), 300); }
    }

    /** One screen: it unfolds, its parts come alive one after the other with a finger that taps them, and it floats. */
    panel(s, t) {
        if (s.before && t < s.before.last) return this.show(s, t, s.before, this.layers[s.before.name], this.cards[this.data.scenes[s.key].in], null, s.before.last);
        const scene = this.data.scenes[s.key];
        return this.show(s, t, s.panel, this.layers[scene.panel], s.before ? null : this.cards[scene.in], this.cards[scene.out], s.len);
    }

    show(s, t, p, list, cin, cout, last) {
        const { g, f } = this;
        const one = s.people.length === 1, W = 240 * f.ps, px = (one ? f.px : f.px2) + 0, cx = px, cy = f.py + 145 * f.ps;
        // The card that an earlier scene handed on.
        const ci = ease(between(t, s.short ? 0 : .15, p.open)); if (t < p.open + .2 && cin && s.key !== 'why') { const q = 1 - between(t, p.open, p.open + .2); g.save(); g.globalAlpha *= q; g.translate(lerp(px - f.w * .72, cx, ci), lerp(cy + 130, cy, ci) - Math.sin(ci * Math.PI) * 70); g.rotate((1 - ci) * -.35 + Math.sin(t * 9) * .02); g.drawImage(cin, -92 * 1.25, -28 * 1.25, 184 * 1.25, 56 * 1.25); g.restore(); }
        const o = back(between(t, p.open, p.open + .5)), c = ease(between(t, p.close, p.close + .3)), size = o * (1 - c);
        if (size > .01) {
            const calm = Math.exp(-Math.max(0, t - p.open - .4) * 1.6), bob = Math.sin((t - p.open) * 5) * 7 * calm, tip = (Math.sin((t - p.open) * 4) * .02 + (1 - o) * .2) * calm; // it swings in and comes to rest, so that the words are easy to read
            g.save(); g.translate(cx, cy + bob); g.rotate(tip); g.scale(f.ps * size, f.ps * (size * .9 + .1 * size * size)); g.translate(-120, -145);
            let tap = null;
            for (const l of list) {
                const a = l.step ? p.step(l.step) : p.open, v = t - a;
                if (l.step) { if (v > -.38 && v < .3) tap = [l, v]; if (v < 0 && l.kind !== 'rough') continue; }
                if (l === list[0]) { g.shadowColor = 'rgba(20,33,61,.4)'; g.shadowBlur = 24; g.shadowOffsetY = 10; }
                this.layer(l, v, t);
                g.shadowColor = 'transparent';
            }
            // A finger comes, taps and leaves.
            const next = list.filter((l) => l.step && !['draw', 'pop', 'rough'].includes(l.kind)).map((l) => [p.step(l.step), l]).filter(([a]) => a > t - .35).sort((a, b) => a[0] - b[0])[0];
            if (next && next[0] - t < .6) { const [a, l] = next, e = ease(between(t, a - .6, a - .06)) * (1 - ease(between(t, a + .12, a + .35))), tx = l.x + Math.min(l.w * .6, 150), ty = l.y + l.h * .6; if (t > a - .06) { const q = between(t, a - .06, a + .35); g.strokeStyle = C.amber; g.globalAlpha = 1 - q; g.lineWidth = 4; g.beginPath(); g.arc(tx, ty, 6 + q * 26, 0, TAU); g.stroke(); } g.globalAlpha = clamp(e * 1.6); const dx = lerp(70, 0, e), dy = lerp(90, 0, e) - (Math.abs(t - a) < .07 ? -3 : 0), skin = C['fig-skin-' + LOOKS[s.people[0].key].skin]; g.save(); g.translate(tx + dx, ty + dy); g.rotate(-.42); limb(g, [[0, 7], [0, 34]], skin, 13); box(g, -13, 26, 40, 34, 13, skin); limb(g, [[4, 52], [10, 100]], skin, 24); g.restore(); g.globalAlpha = 1; }
            g.restore();
        }
        // It folds into the card that goes on to the next scene.
        if (c > 0 && cout) { const q = ease(between(t, p.close + .1, last + .3)); g.save(); g.globalAlpha *= clamp(c * 2); g.translate(cx + q * f.w * .7, cy - Math.sin(q * Math.PI) * 60 + q * 40); g.rotate(q * .3); g.scale(1.25 * back(c), 1.25 * back(c)); g.drawImage(cout, -92, -28, 184, 56); g.restore(); }
    }

    layer(l, v, t) {
        const { g } = this;
        g.save();
        if (l.kind === 'draw') {
            const u = l.step ? ease(v / .8) : 1, [a, b, c, d, e, f] = l.matrix; if (u <= 0) { g.restore(); return; }
            g.transform(a, b, c, d, e, f); const p = (l.path ??= new Path2D(l.d)); g.strokeStyle = l.stroke; g.lineWidth = l.width; g.lineCap = g.lineJoin = 'round'; g.setLineDash([l.length * u, l.length * 2]); g.stroke(p); g.restore(); return;
        }
        if (l.kind === 'rough') { const first = v + 2.2; g.globalAlpha *= 1 - ease(between(v, .2, .9)); g.beginPath(); g.rect(l.x, l.y - 6, l.w * clamp(first / 1.3), l.h + 12); g.clip(); g.drawImage(l.img, l.x, l.y, l.w, l.h); g.restore(); return; }
        const u = l.step ? clamp(v / .45) : 1, cx = l.x + l.w / 2, cy = l.y + l.h / 2;
        if (u < 1) {
            if (l.kind === 'grow') { g.beginPath(); g.rect(l.x, l.y - 4, l.w * ease(v / .45), l.h + 8); g.clip(); }
            else if (l.kind === 'rise') { const h = l.h * back(u); g.beginPath(); g.rect(l.x - 2, l.y + l.h - h, l.w + 4, h); g.clip(); }
            else if (l.kind === 'write') { g.beginPath(); g.rect(l.x, l.y - 6, l.w * u, l.h + 12); g.clip(); }
            else if (l.kind === 'slide') g.translate((1 - back(u)) * 150, 0);
            else if (l.kind === 'pop') { const k = back(u); g.translate(cx, cy); g.scale(k, k); g.translate(-cx, -cy); }
            else { const k = .8 + .2 * back(u); g.globalAlpha *= clamp(u * 2.4); g.translate(0, (1 - ease(u)) * 16); g.translate(cx, cy); g.scale(k, k); g.translate(-cx, -cy); }
        } else if (l.kind === 'pop') { const k = 1 + Math.max(0, Math.sin(t * 3 + l.y)) * .05; g.translate(cx, cy); g.scale(k, k); g.translate(-cx, -cy); }
        g.drawImage(l.img, l.x, l.y, l.w, l.h);
        g.restore();
    }

    facts(s, t) {
        const { g, f } = this, i = this.ny ? 1 : 0, left = -f.w / 2 + (f.tall ? 44 : 56), top = f.tall ? -60 : f.cy - f.h / 2 + (f.w === f.h ? 172 : 140), gap = f.tall ? 66 : f.w === f.h ? 70 : 66, wide = f.tall ? f.w - 130 : f.w === f.h ? f.w - 130 : f.w - 500;
        P.deep(g, t, '#0E5A3E', '#1F9D6B'); P.text(g, this.ny ? 'Kwa makolo' : 'For parents', left, top - 44 + Math.sin(t * 2) * 2, 46, '#FFE08A', { align: 'left', font: 'Inter Display' });
        s.people.forEach((p) => p.draw(g, t));
        this.data.facts.forEach((x, n) => { const l = s.says[n + 1], u = between(t, l.a - .12, l.a + .35); if (u <= 0) return; const now = during(t, l.a - .1, l.b + .2, .2), y = top + n * gap + 8; g.save(); g.translate(left + (1 - back(u)) * -90, y); g.globalAlpha *= clamp(u * 2); box(g, -10, -26, wide + 20 + now * 10, 54, 27, `rgba(255,255,255,${.1 + now * .16})`); P.tick(g, 16, 1, .68 * (1 + now * .15 * Math.sin(t * 9)), between(t, l.a, l.a + .4)); this.fit(x[i], 46, 9, wide - 50, 25, '#fff'); g.restore(); });
    }

    fit(s, x, y, width, size, color) { const { g } = this; g.font = `600 ${size}px Inter`; const w = g.measureText(s).width; P.text(g, s, x, y, w > width ? size * width / w : size, color, { align: 'left', weight: 600 }); }

    end(s, t) {
        const { g, f, data } = this; P.deep(g, t, '#12305A', '#157A52');
        const top = f.cy - f.h / 2, tall = f.tall, sq = f.w === f.h, ly = tall ? top + 150 : top + f.h * (sq ? .145 : .22), lx = tall || sq ? 0 : -f.w * .2, i = this.ny ? 1 : 0;
        P.logo(g, lx, ly, tall ? 1.45 : sq ? 1.05 : .95, t, between(t, .1, 1.1));
        const u = back(between(t, .5, 1)); g.save(); g.translate(lx, ly + (tall ? 134 : 104)); g.scale(u, u); P.text(g, 'SMART Circle', 0, 0, tall ? 62 : 52, '#fff', { font: 'Inter Display' }); g.restore();
        const ask = between(t, s.says[2].a - .3, s.says[2].a + .2), say = (a, x) => { g.globalAlpha = a; P.text(g, x, lx, ly + (tall ? 180 : 142), tall ? 27 : 24, '#FFE08A', { weight: 600 }); g.globalAlpha = 1; };
        say(ease(between(t, .9, 1.4)) * (1 - ask), data.promise[i]); say(ask, this.ny ? 'Tumizani kwa wophunzira mmodzi' : 'Send it to one student who is stuck');
        const w = back(between(t, s.says[1].a - .2, s.says[1].a + .3)) * (1 + Math.sin(t * 5) * .02); g.save(); g.translate(lx, ly + (tall ? 240 : 196)); g.scale(w, w); const b = tall ? 430 : 400; box(g, -b / 2, -32, b, 62, 31, C.amber); P.text(g, this.ny ? 'Lembetsani kwaulere' : 'Apply for free, Form 1–4', 0, 11, 30, INK); g.restore();
        const size = tall ? 176 : 164, qx = tall || sq ? 0 : f.w * .27, qy = tall ? ly + 380 : sq ? ly + 326 : top + f.h * .31, q = ease(between(t, 1.4, 2)), n = data.qr.length, c = size / (n + 6);
        g.save(); g.translate(qx, qy); g.rotate((1 - q) * .8); g.scale(q, q); box(g, -size / 2, -size / 2, size, size, 12, '#fff'); g.fillStyle = INK; data.qr.forEach((row, y) => [...row].forEach((v, x) => { if (v && v !== '0') g.fillRect(-size / 2 + (x + 3) * c, -size / 2 + (y + 3) * c, c + .15, c + .15); })); g.restore();
        g.globalAlpha = ease(between(t, 1.7, 2.2)); P.text(g, data.site, qx, qy + size / 2 + 34, 29, '#FFE08A'); g.globalAlpha = 1;
        // Everyone is there, and everyone is glad in an own way.
        const back1 = ['lead', 'kanthuzi', 'sokoloku', 'abambo', 'nelson', 'maupo', 'francis'], front = ['angella', 'maria', 'aaron', 'alice', 'amayi', 'taina', 'tasneem'], rows = tall || sq ? [back1, front] : [[...back1.slice(0, 4), ...front, ...back1.slice(4)]], ways = ['up', 'wave', 'clap', 'pump', 'wave', 'joy'];
        s.crowd ??= rows.flatMap((row, r) => row.map((key, i) => new Actor(key, { k: tall ? .8 : sq ? .6 : .72, x: (i - (row.length - 1) / 2) * (f.w - 76) / (tall || sq ? 6.6 : row.length), y: top + f.h - (tall ? 168 - r * 74 : sq ? 58 - r * 44 : 12), smile: 1, cheek: 1, flip: i > row.length / 2,
            pose: [[0, 'rest'], [.4 + ((i * 5 + r * 3) % 7) * .14, ways[(i + r * 2) % 6]], [2.6 + ((i * 3) % 5) * .3, ways[(i * 2 + r + 1) % 6]], [5 + (i % 4) * .3, 'heart']], hop: (i + r) % 3 ? 0.001 : hop(.5 + i * .13, 4, 26) })));
        s.crowd.forEach((p) => p.draw(g, t)); P.confetti(g, 0, qy, t - .9, 90, 520);
    }

    /** The start of a chapter: who is speaking, and what we stand for. Each part of the tour starts with one. */
    chapter(s, t) {
        const { g, f, data } = this, i = this.ny ? 1 : 0, hello = s.chapter === 'hello', tall = f.tall, out = 1 - ease(between(t, s.len - .3, s.len)), n = Object.keys(data.chapters).indexOf(s.chapter), words = s.lines[0][1];
        P.deep(g, t, ...[['#12305A', '#157A52'], ['#0E5A3E', '#1F6F9D'], ['#4A2A6B', '#1F5D9D'], ['#7A3A12', '#1F7D5B']][(n + 1) % 4]);
        const u = back(between(t, 0, .5)), y = f.cy - (tall ? 190 : 150); g.save(); g.translate(0, y); g.scale(u, u); P.logo(g, 0, 0, tall ? 1.25 : .95, t, between(t, 0, .7)); g.restore();
        g.globalAlpha = ease(between(t, .15, .5)); P.text(g, 'SMART Circle', 0, y + (tall ? 128 : 100), tall ? 52 : 44, '#fff', { font: 'Inter Display' }); g.globalAlpha = 1;
        const size = tall ? 36 : 34, rows = even(words, tall ? 25 : f.w === f.h ? 34 : 46), top = y + (tall ? 226 : 176); rows.forEach((r, q) => { const a = between(t, .35 + q * .18, .75 + q * .18); g.globalAlpha = ease(a); P.text(g, r, 0, top + q * size * 1.3 + (1 - ease(a)) * 18, size, '#FFE08A', { font: 'Inter Display' }); }); g.globalAlpha = 1;
        const name = hello ? (this.ny ? 'Kwaulere, nthawi zonse' : 'Free, always') : data.chapters[s.chapter][i], w = back(between(t, .5, .95)); g.font = '700 24px Inter'; const b = g.measureText(name).width + 48; g.save(); g.translate(0, top + rows.length * size * 1.3 + 34); g.scale(w, w); box(g, -b / 2, -25, b, 50, 25, hello ? C.amber : 'rgba(255,255,255,.16)'); P.text(g, name, 0, 9, 24, hello ? INK : '#fff'); g.restore();
        if (out < 1) { g.globalAlpha = 1 - out; g.fillStyle = INK; g.globalAlpha = (1 - out) * .25; g.fillRect(-f.w, f.cy - f.h, f.w * 2, f.h * 2); g.globalAlpha = 1; }
    }

    head(s, t, slide) {
        const { g, f } = this, top = f.cy - f.h / 2;
        if (s.key === 'end' || s.key === 'chapter') return;
        g.fillStyle = 'rgba(255,255,255,.28)'; g.fillRect(-f.w / 2, top, f.w, 5); g.fillStyle = C.amber; g.fillRect(-f.w / 2, top, f.w * t / this.total, 5);
        const ny = this.ny, name = this.data.chapters[this.data.scenes[s.key]?.chapter]?.[ny ? 1 : 0], own = !s.short && name, wide = f.w > 1000, z = wide ? 17 : 21, two = own && wide; // wide: two rows, so that it never covers a screen
        const label = 'SMART Circle' + (two ? '' : ' · ' + (own ? name : ny ? 'kwaulere, Form 1–4' : 'free, Form 1 to 4'));
        g.font = `700 ${z}px Inter`; let w = g.measureText(label).width; if (two) { g.font = '600 14px Inter'; w = Math.max(w, g.measureText(name).width); } w += two ? 72 : 62; const h = two ? 50 : 42;
        g.save(); g.translate(-f.w / 2 + 18, top + (two ? 14 : 20)); box(g, 0, 0, w, h, h / 2, 'rgba(20,33,61,.82)'); P.logo(g, two ? 27 : 22, h / 2, two ? .32 : .27, t, 1);
        P.text(g, label, two ? 52 : 44, two ? 22 : 21 + z * .36, z, '#fff', { align: 'left' }); if (two) P.text(g, name, 52, 40, 14, '#FFE08A', { align: 'left', weight: 600 }); g.restore();
    }

    /** The words that are being said, a phrase at a time, with the name of the speaker. */
    caption(t) {
        const { g, f } = this, l = this.said.find((x) => t >= x.a - .05 && t < x.b + .28); if (!l || l.silent) return;
        l.parts ??= phrases(l.words, f.chars * 2);
        const all = l.parts.reduce((n, p) => n + p.length, 0); let a = l.a, part = l.parts[0], from = l.a;
        for (const p of l.parts) { const d = (l.b - l.a) * p.length / all; if (t >= a || p === l.parts[0]) { part = p; from = a; } a += d; }
        g.font = `700 ${f.size}px Inter`; const rows = lines(part, f.chars), wide = Math.max(...rows.map((r) => g.measureText(r).width)), fit = Math.min(1, (f.w - 88) / wide), size = f.size * fit, w = wide * fit + 52, h = rows.length * size * 1.28 + 24, u = back(between(t, from - .05, from + .2)), y = f.cap - h / 2;
        g.save(); g.translate(0, y + h / 2); g.scale(.94 + .06 * u, .94 + .06 * u); g.translate(0, -h / 2); g.globalAlpha = clamp(between(t, l.a - .05, l.a + .1) * (1 - between(t, l.b + .14, l.b + .28)));
        box(g, -w / 2, 0, w, h, 18, l.who ? '#fff' : 'rgba(20,33,61,.9)');
        { const own = l.who && (this.data.full || this.data.names)[l.who], job = l.who && this.data.jobs[l.who][this.ny ? 1 : 0], name = l.who ? (job.toLowerCase() === own.toLowerCase() ? own : `${own} · ${job}`) : this.ny ? 'Wofotokoza' : 'Storyteller'; g.font = '700 19px Inter'; const nw = g.measureText(name).width + 28; box(g, -w / 2 + 18, -19, nw, 31, 15, l.who ? C.amber : '#5B6B8C'); P.text(g, name, -w / 2 + 32, 3, 19, l.who ? INK : '#fff', { align: 'left' }); }
        rows.forEach((r, i) => P.text(g, r, 0, 12 + size * 1.28 * (i + .76) + 3, size, l.who ? INK : '#fff')); g.restore();
    }
}

/** Splits at the ends of sentences and at commas, so that a phrase fits two rows. */
export function phrases(text, max) {
    const out = [];
    for (const s of text.replace(/\b(Mrs?)\. /g, '$1\u2024\u00a0').match(/[^.!?]+[.!?]+[”"]?\s*|[^.!?]+$/g) || [text]) {
        let rest = s.trim().replace(/\u2024/g, '.');
        while (rest.length > max) { let cut = Math.max(rest.lastIndexOf(', ', max), rest.lastIndexOf(': ', max)); if (cut < max * .4) cut = rest.lastIndexOf(' ', max); if (cut < 1) break; out.push(rest.slice(0, cut + 1).trim()); rest = rest.slice(cut + 1).trim(); }
        if (rest) { const last = out[out.length - 1]; if (last && last.length + rest.length < max * .6) out[out.length - 1] = last + ' ' + rest; else out.push(rest); }
    }
    return out;
}
function lines(text, max) {
    if (text.length <= max) return [text];
    const words = text.split(' '), half = text.length / 2; let best = 1, diff = 1e9, n = 0;
    words.forEach((w, i) => { n += w.length + 1; if (i < words.length - 1 && Math.abs(n - half) < diff) { diff = Math.abs(n - half); best = i + 1; } });
    return [words.slice(0, best).join(' '), words.slice(best).join(' ')];
}
/** Rows of at most so many letters. */
/** The same number of rows, all about as long: no word stands alone. */
export function even(text, max) { const n = wrap(text, max).length; while (max > 8 && wrap(text, max - 1).length === n) max--; return wrap(text, max); }
function wrap(text, max) { const out = ['']; for (const w of text.split(' ')) { const last = out[out.length - 1]; if (last && last.length + w.length + 1 > max) out.push(w); else out[out.length - 1] = last ? last + ' ' + w : w; } return out; }
