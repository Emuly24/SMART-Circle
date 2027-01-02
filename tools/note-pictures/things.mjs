// Everyday things for the pictures in the ready-made notes. Each is drawn round 0,0 (feet, wheels and bottoms stand on y = 0),
// then placed: thing(x, y, scale). Colour is never the only sign; outlines stay dark so that a grey print is clear.
import { C, line, rect, circ, oval, path, poly, m, many } from './kit.mjs';

const at = (draw) => (x, y, s = 1, ...o) => `<g transform="translate(${x} ${y}) scale(${s})">${[draw(...o)].flat(9).join('')}</g>`;
const SKIN = '#B9845C', LEAF = '#3E9B5F', WOOD = C.brown, GREY = '#C9D1DB';

/** A person from head to feet, 130 high. o: c shirt, s its line, arms down|up|point|hold|think, skirt, mood smile|flat|oh */
export const person = at((o = {}) => {
    const arm = { down: ['M-20 -74 L-27 -42', 'M20 -74 L27 -42'], up: ['M-20 -76 L-36 -108', 'M20 -76 L36 -108'], point: ['M-20 -74 L-27 -42', 'M20 -76 L50 -86'], hold: ['M-20 -74 L-10 -54 L8 -56', 'M20 -74 L26 -54 L10 -52'], think: ['M-20 -74 L-27 -42', 'M20 -74 L30 -62 L13 -88'] }[o.arms ?? 'down'];
    return [line(-9, -34, -9, -4, o.skirt ? SKIN : C.ink, 9), line(9, -34, 9, -4, o.skirt ? SKIN : C.ink, 9), line(-9, -2, -16, -2, C.ink, 6), line(9, -2, 16, -2, C.ink, 6),
        o.skirt ? path('M-17 -46 H17 L24 -22 H-24Z', C.ink, C.ink, 2) : '', path('M-20 -40 V-72 Q-20 -84 -8 -84 H8 Q20 -84 20 -72 V-40Z', o.c ?? C.blueT, o.s ?? C.blue, 2.5),
        ...arm.map((d) => path(d, 'none', SKIN, 8)), line(0, -88, 0, -82, SKIN, 9), circ(0, -104, 18, SKIN, C.ink, 2.2), path('M-18 -106 Q-16 -125 0 -124 Q16 -125 18 -106 Q0 -117 -18 -106Z', C.ink, C.ink, 1),
        circ(-6, -103, 1.9, C.ink, C.ink, 0), circ(6, -103, 1.9, C.ink, C.ink, 0), o.mood === 'flat' ? line(-5, -94, 5, -94, C.ink, 2) : o.mood === 'oh' ? oval(0, -93, 3, 4, C.ink, C.ink, 0) : path('M-6 -96 q6 6 12 0', 'none', C.ink, 2)];
});
/** Words in a balloon: box x y w h, the mouth at tx,ty; think makes it a thought. */
export const says = (x, y, w, h, text, tx, ty, o = {}) => {
    const s = o.s ?? 16, n = String(text).split('\n').length, cx = Math.max(x + 22, Math.min(x + w - 22, tx)), by = ty > y + h / 2 ? y + h : y, d = by === y ? -1 : 1;
    return rect(x, y, w, h, o.f ?? C.white, C.ink, o.think ? Math.min(h / 2, 26) : 12, 2.5)
        + (o.think ? circ(cx + (tx - cx) * .3, by + d * 11, 6, C.white, C.ink, 2) + circ(cx + (tx - cx) * .7, by + d * 23, 3.6, C.white, C.ink, 2) : path(`M${cx - 10} ${by} L${tx} ${ty} L${cx + 10} ${by}`, o.f ?? C.white, C.ink, 2.5) + line(cx - 8, by, cx + 8, by, o.f ?? C.white, 4))
        + m(x + w / 2, y + h / 2 - (n - 1) * s * .61 + s * .35, text, { b: 1, s });
};
export const sun = at(() => [many(8, (i) => { const a = i * Math.PI / 4, c = Math.cos(a), s = Math.sin(a); return line(c * 28, s * 28, c * 38, s * 38, C.amber, 4); }), circ(0, 0, 21, C.amber, C.ink, 2)]);
export const cloud = at((f = '#DCE4EE') => path('M-36 12 Q-52 10 -48 -6 Q-46 -18 -30 -16 Q-22 -36 0 -30 Q20 -34 26 -16 Q46 -18 46 -2 Q46 12 32 12Z', f, C.ink, 2.2));
export const rain = at((f) => [path('M-36 12 Q-52 10 -48 -6 Q-46 -18 -30 -16 Q-22 -36 0 -30 Q20 -34 26 -16 Q46 -18 46 -2 Q46 12 32 12Z', f ?? '#B9C5D4', C.ink, 2.2), many(5, (i) => line(-30 + i * 15, 20, -35 + i * 15, 36, C.blue, 3))]);
export const tree = at((f = LEAF) => [path('M-7 0 L-5 -46 H5 L7 0Z', WOOD, C.ink, 2), path('M0 -40 Q-40 -38 -36 -66 Q-46 -92 -18 -98 Q0 -118 18 -98 Q46 -92 36 -66 Q40 -38 0 -40Z', f, C.ink, 2.2)]);
/** Maize, 110 high. cob: with a cob; sick: yellow and bent */
export const maize = at((o = {}) => { const g = o.sick ? '#C9B458' : LEAF; return [path(o.sick ? 'M0 0 Q4 -50 16 -84' : 'M0 0 V-96', 'none', g, 6), path('M0 -22 Q-26 -46 -38 -22 Q-22 -34 0 -14Z', g, C.ink, 1.6), path('M0 -34 Q26 -60 40 -34 Q22 -46 0 -26Z', g, C.ink, 1.6), path('M0 -56 Q-26 -82 -36 -56 Q-20 -68 0 -48Z', g, C.ink, 1.6), o.sick ? '' : path('M0 -96 l-8 -18 M0 -96 V-118 M0 -96 l8 -18', 'none', '#C79A2B', 3), o.cob ? oval(9, -50, 7, 16, C.amber, C.ink, 2) + path('M4 -36 Q0 -52 6 -62', 'none', LEAF, 4) : '']; });
export const seedling = at(() => [line(0, 0, 0, -22, LEAF, 4), path('M0 -18 Q-20 -34 -22 -16 Q-12 -10 0 -18Z', LEAF, C.ink, 1.6), path('M0 -22 Q20 -38 22 -20 Q12 -14 0 -22Z', LEAF, C.ink, 1.6)]);
export const house = at(() => [rect(-36, -48, 72, 48, '#F1E0C8', C.ink, 0, 2.5), poly('-48,-46 0,-88 48,-46', WOOD, C.ink, 2.5), rect(-10, -30, 20, 30, C.ink, C.ink, 0, 1), rect(16, -36, 13, 13, C.blueT, C.ink, 0, 2)]);
export const school = at(() => [rect(-70, -50, 140, 50, '#F1E0C8', C.ink, 0, 2.5), poly('-78,-50 -64,-78 64,-78 78,-50', '#A9492F', C.ink, 2.5), rect(-10, -32, 20, 32, C.ink, C.ink, 0, 1), ...[-54, -32, 22, 44].map((x) => rect(x - 7, -36, 15, 15, C.blueT, C.ink, 0, 2)), line(84, 0, 84, -96, C.ink, 3), path('M84 -96 h30 v20 h-30Z', C.green, C.ink, 1.6)]);
export const bus = at((f = C.amber) => [path('M-62 -12 V-52 Q-62 -62 -52 -62 H44 Q56 -62 60 -44 L64 -28 V-12Z', f, C.ink, 2.5), ...[-52, -26, 0].map((x) => rect(x, -52, 20, 18, C.blueT, C.ink, 2, 2)), path('M28 -52 H42 Q48 -52 51 -34 H28Z', C.blueT, C.ink, 2), circ(-34, -10, 11, C.ink, C.ink, 0), circ(-34, -10, 4, GREY, C.ink, 0), circ(36, -10, 11, C.ink, C.ink, 0), circ(36, -10, 4, GREY, C.ink, 0)]);
export const bicycle = at(() => [circ(-26, -18, 18, 'none', C.ink, 3), circ(28, -18, 18, 'none', C.ink, 3), path('M-26 -18 L-10 -44 H18 L0 -18 H-26 M0 -18 L-12 -50 M28 -18 L16 -54 h10', 'none', C.blue, 3.5), line(-20, -51, -4, -51, C.ink, 5)]);
export const phone = at((f = C.blueT) => [rect(-16, -58, 32, 58, C.ink, C.ink, 6, 2), rect(-12, -50, 24, 38, f, C.ink, 1, 1), circ(0, -6, 3, GREY, C.ink, 0)]);
export const book = at(() => [path('M0 -4 Q-20 -14 -40 -4 V-36 Q-20 -46 0 -36 Q20 -46 40 -36 V-4 Q20 -14 0 -4Z', C.white, C.ink, 2.5), line(0, -36, 0, -4, C.ink, 2), ...[-28, -20].flatMap((y) => [line(-32, y, -9, y + 1, C.slate, 1.6), line(9, y + 1, 32, y, C.slate, 1.6)])]);
export const cup = at((f = '#8FB7E3', level = .7) => [path(`M${-17 + 3 * (1 - level)} ${-44 * level} H${17 - 3 * (1 - level)} L14 0 H-14Z`, f, 'none', 0), path('M-18 -48 L-14 0 H14 L18 -48', 'none', C.ink, 2.6)]);
/** Glass beaker, 70 wide, 80 high. level 0 to 1 */
export const beaker = at((f = '#CFE3F8', level = .6) => [rect(-33, -74 * level, 66, 74 * level, f, 'none', 3, 0), path('M-38 -82 Q-34 -80 -34 -74 V-4 Q-34 0 -30 0 H30 Q34 0 34 -4 V-82', 'none', C.ink, 2.8)]);
export const tube = at((f = '#CFE3F8', level = .5) => [path(`M-10 ${-80 * level} V-10 A10 10 0 0 0 10 -10 V${-80 * level}Z`, f, 'none', 0), path('M-13 -84 H-10 V-10 A10 10 0 0 0 10 -10 V-84 H13', 'none', C.ink, 2.6)]);
export const fire = at(() => [path('M0 0 Q-24 -4 -18 -24 Q-14 -18 -11 -18 Q-14 -38 2 -50 Q2 -34 12 -28 Q14 -32 13 -36 Q26 -20 17 -6 Q12 0 0 0Z', '#F07B2A', C.ink, 2), path('M0 -2 Q-10 -6 -6 -16 Q0 -24 1 -28 Q12 -14 7 -6 Q4 -2 0 -2Z', C.amber, 'none', 0)]);
export const pot = at(() => [path('M-34 -36 Q-40 0 -16 0 H16 Q40 0 34 -36Z', C.slate, C.ink, 2.5), rect(-39, -43, 78, 8, C.slate, C.ink, 3, 2.5), circ(-42, -28, 5, 'none', C.ink, 3), circ(42, -28, 5, 'none', C.ink, 3)]);
export const steam = at(() => [-14, 0, 14].map((x) => path(`M${x} 0 q-7 -8 0 -16 q7 -8 0 -16`, 'none', C.slate, 2.6)));
export const drop = at((f = '#5B9BD5') => path('M0 0 Q-12 0 -12 -11 Q-12 -19 0 -32 Q12 -19 12 -11 Q12 0 0 0Z', f, C.ink, 2));
export const bag = at((w = '', f = '#EBD9B8') => [path('M-24 0 Q-34 -26 -18 -48 Q0 -42 18 -48 Q34 -26 24 0 Q0 6 -24 0Z', f, C.ink, 2.5), path('M-18 -48 Q-12 -58 0 -52 Q12 -58 18 -48', f, C.ink, 2.5), m(0, -14, w, { b: 1, s: 16 })]);
export const coin = at((w = 'K') => [circ(0, -14, 14, C.amber, C.ink, 2.2), m(0, -8, w, { b: 1, s: 16 })]);
export const note = at((w = 'K500') => [rect(-30, -32, 60, 32, C.greenT, C.greenD, 3, 2.5), m(0, -10, w, { b: 1, s: 16 })]);
export const ball = at((f = C.white) => [circ(0, -14, 14, f, C.ink, 2.4), path('M0 -21 l6 4 l-2 7 h-8 l-2 -7Z', C.ink, C.ink, 1)]);
export const stone = at((f = C.slate) => path('M-24 0 Q-32 -18 -14 -28 Q8 -38 22 -24 Q32 -10 24 0Z', f, C.ink, 2.4));
export const block = at((w, s = 50, f = C.brownT, l = C.brown) => [rect(-s / 2, -s, s, s, f, l, 3, 2.5), m(0, -s / 2 + 6, w ?? '', { b: 1, s: 16 })]);
export const canoe = at(() => [path('M-60 -20 Q-44 0 0 0 Q44 0 60 -20 Q30 -12 0 -12 Q-30 -12 -60 -20Z', WOOD, C.ink, 2.5)]);
export const fish = at((f = '#8FB7E3') => [path('M-26 0 Q0 -20 24 0 Q0 20 -26 0Z', f, C.ink, 2.2), path('M22 0 L40 -12 V12Z', f, C.ink, 2.2), circ(-14, -3, 2.2, C.ink, C.ink, 0)]);
export const cow = at((f = C.brownT) => [rect(-40, -52, 70, 30, f, C.ink, 12, 2.5), ...[-32, -20, 12, 22].map((x) => line(x, -24, x, 0, C.ink, 5)), path('M26 -50 L34 -64 H52 L56 -46 Q48 -38 36 -40Z', f, C.ink, 2.5), path('M34 -64 q-4 -8 2 -12 M50 -64 q6 -6 2 -12', 'none', C.ink, 3), circ(43, -56, 2, C.ink, C.ink, 0), path('M-40 -46 q-10 8 -6 24', 'none', C.ink, 2.5), path('M-24 -52 q8 14 20 2', C.brown, 'none', 0), path('M-2 -22 q6 10 14 0', '#E8B4A0', C.ink, 2)]);
export const goat = at((f = C.white) => [rect(-28, -40, 46, 22, f, C.ink, 9, 2.4), ...[-22, -12, 6, 14].map((x) => line(x, -20, x, 0, C.ink, 4)), path('M14 -38 L20 -54 H34 L38 -42 Q30 -34 20 -34Z', f, C.ink, 2.4), path('M22 -54 q-4 -10 -10 -10 M28 -54 q0 -10 -6 -13', 'none', C.ink, 2.6), circ(28, -48, 1.8, C.ink, C.ink, 0), path('M34 -40 l0 8', 'none', C.ink, 2)]);
export const hen = at((f = '#C7653A') => [path('M-26 -24 L-34 -44 Q-16 -40 -6 -32 Q6 -32 8 -46 Q12 -56 22 -50 Q28 -44 22 -34 Q22 -10 0 -10 Q-20 -10 -26 -24Z', f, C.ink, 2.3), path('M10 -52 q2 -8 6 -2 q4 -8 6 2', C.red, C.red, 1), path('M25 -46 l9 4 l-9 3Z', C.amber, C.ink, 1.4), circ(17, -46, 1.8, C.ink, C.ink, 0), line(-4, -10, -4, 0, C.amber, 3), line(6, -10, 6, 0, C.amber, 3)]);
export const bulb = at((on = true) => [on ? many(7, (i) => { const a = Math.PI + i * Math.PI / 6, c = Math.cos(a), s = Math.sin(a); return line(c * 25, -42 + s * 25, c * 34, -42 + s * 34, C.amber, 3.4); }) : '', circ(0, -42, 18, on ? C.amber : C.white, C.ink, 2.4), path('M-5 -36 l3 -8 l4 8 l3 -8', 'none', C.ink, 1.8), rect(-8, -25, 16, 16, GREY, C.ink, 2, 2), line(-4, -5, 4, -5, C.ink, 4)]);
export const battery = at((w = '') => [rect(-28, -28, 54, 28, C.slate, C.ink, 4, 2.4), rect(-28, -28, 18, 28, C.amber, C.ink, 4, 2.4), rect(26, -20, 6, 12, C.ink, C.ink, 1, 1), m(8, -9, w, { b: 1, s: 15, c: C.white })]);
export const hoe = at(() => [line(0, 0, 26, -78, WOOD, 5), path('M-4 4 L-24 -4 L-8 -14Z', C.slate, C.ink, 2.2)]);
export const clock = at((h = 9, mi = 0) => { const a = (v) => [Math.sin(v * 2 * Math.PI), -Math.cos(v * 2 * Math.PI)], [hx, hy] = a((h + mi / 60) / 12), [mx, my] = a(mi / 60); return [circ(0, 0, 26, C.white, C.ink, 3), many(12, (i) => { const [cx, cy] = a(i / 12); return circ(cx * 21, cy * 21, 1.4, C.ink, C.ink, 0); }), line(0, 0, hx * 12, hy * 12, C.ink, 4), line(0, 0, mx * 18, my * 18, C.ink, 2.6)]; });
export const loaf = at(() => path('M-42 0 V-22 Q-46 -40 -28 -40 H28 Q46 -40 42 -22 V0Z', '#D9A45B', C.ink, 2.5));
export const bread = at((parts = 4, full = 3, r = 44) => many(parts, (i) => { const a = (v) => [Math.sin(v * 2 * Math.PI / parts) * r, -Math.cos(v * 2 * Math.PI / parts) * r], [x1, y1] = a(i), [x2, y2] = a(i + 1); return path(parts === 1 ? `M${-r} 0 A${r} ${r} 0 1 0 ${r} 0 A${r} ${r} 0 1 0 ${-r} 0Z` : `M0 0 L${x1} ${y1} A${r} ${r} 0 ${parts === 2 ? 1 : 0} 1 ${x2} ${y2}Z`, i < full ? '#E3B263' : C.white, C.ink, 2.5); }));
export const mango = at((f = C.amber) => [path('M0 -4 Q-22 -4 -18 -24 Q-10 -40 6 -34 Q24 -26 18 -10 Q12 0 0 -4Z', f, C.ink, 2.2), path('M2 -35 q4 -8 10 -8', 'none', C.greenD, 3)]);
export const tick = at((c = C.greenD) => path('M-12 -2 L-3 8 L14 -14', 'none', c, 6));
export const dont = at(() => path('M-10 -10 L10 10 M10 -10 L-10 10', 'none', C.red, 5));
export const hand = at(() => path('M-10 0 V-18 Q-22 -24 -18 -30 Q-12 -32 -6 -24 V-50 Q-2 -56 2 -50 V-30 Q6 -36 10 -30 Q16 -34 18 -26 V-10 Q18 0 10 0Z', SKIN, C.ink, 2.2));
export const eye = at(() => [path('M-24 0 Q0 -24 24 0 Q0 24 -24 0Z', C.white, C.ink, 2.6), circ(0, 0, 9, C.brown, C.ink, 2), circ(0, 0, 4, C.ink, C.ink, 0)]);
export const ground = (x1, x2, y, f = C.brownT, h = 20) => path(`M${x1} ${y} H${x2} V${y + h} H${x1}Z`, f, 'none', 0) + line(x1, y, x2, y, C.brown, 3);
/** A staircase going up (or down) from x,y: one label on each step */
export const stairs = (x, y, w, h, labels, fills = []) => labels.map((l, i) => rect(x + i * w, y - (i + 1) * h, w, (i + 1) * h, fills[i] ?? C.blueT, C.blue, 2, 2.5) + m(x + i * w + w / 2, y - (i + 1) * h + 24, l, { b: 1, s: 16 })).join('');
