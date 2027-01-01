/* The places and things of the film. Each moves by itself: clouds, leaves, flames, birds. World: x 0 is the middle, the floor is at y 600. */
import { C, TAU, clamp, lerp, ease, rnd, dot, box, limb, fill, line, between, back } from './rig.js';

export const FAR = 1700, TOP = -700, LOW = 1300;
export function wash(g, stops, y0 = TOP, y1 = LOW) { const f = g.createLinearGradient(0, y0, 0, y1); stops.forEach(([p, c]) => f.addColorStop(p, c)); g.fillStyle = f; g.fillRect(-FAR, TOP, FAR * 2, LOW - TOP); }
export function glow(g, x, y, r, color, a = 1) { const f = g.createRadialGradient(x, y, 0, x, y, r); f.addColorStop(0, color); f.addColorStop(1, 'rgba(255,255,255,0)'); g.save(); g.globalAlpha *= a; g.fillStyle = f; g.fillRect(x - r, y - r, r * 2, r * 2); g.restore(); }
export function text(g, s, x, y, size, color, { align = 'center', weight = 700, font = 'Inter' } = {}) { g.font = `${weight} ${size}px ${font}`; g.textAlign = align; g.textBaseline = 'alphabetic'; g.fillStyle = color; g.fillText(s, x, y); }

export function cloud(g, x, y, k, a = .9) { g.save(); g.globalAlpha *= a; g.translate(x, y); g.scale(k, k); for (const [cx, cy, r] of [[-46, 4, 24], [-16, -12, 34], [22, -6, 30], [52, 6, 20]]) dot(g, cx, cy, r, '#fff'); box(g, -66, 4, 134, 24, 12, '#fff'); g.restore(); }
export function bird(g, x, y, k, t) { const f = Math.sin(t * 9 + x) * 9; g.strokeStyle = 'rgba(20,33,61,.6)'; g.lineWidth = 3 * k; g.lineCap = 'round'; g.beginPath(); g.moveTo(x - 15 * k, y - f * k); g.quadraticCurveTo(x - 6 * k, y - 4 * k, x, y); g.quadraticCurveTo(x + 6 * k, y - 4 * k, x + 15 * k, y - f * k); g.stroke(); }
function hills(g, y, size, color, shift, seed) { g.fillStyle = color; g.beginPath(); g.moveTo(-FAR, LOW); for (let x = -FAR; x <= FAR; x += 24) { const u = (x - shift) / 260; g.lineTo(x, y - (Math.sin(u + seed) * .5 + Math.sin(u * 2.3 + seed * 2) * .3 + .6) * size); } g.lineTo(FAR, LOW); g.fill(); }

/** A tree whose crown moves in the wind. */
export function tree(g, x, y, k, t, color = '#2E8B57') {
    const w = Math.sin(t * 1.3 + x) * 5;
    g.save(); g.translate(x, y); g.scale(k, k);
    dot(g, 0, 2, 70, 'rgba(20,33,61,.14)', 9);
    g.fillStyle = '#7A4E2D'; g.beginPath(); g.moveTo(-16, 0); g.quadraticCurveTo(-8, -70, -12 + w * .3, -130); g.lineTo(14 + w * .3, -130); g.quadraticCurveTo(10, -70, 20, 0); g.fill();
    limb(g, [[0, -100], [-46 + w * .6, -160]], '#7A4E2D', 11); limb(g, [[2, -100], [48 + w * .6, -166]], '#7A4E2D', 10);
    for (const [cx, cy, r, d] of [[-66, -170, 50, .8], [64, -176, 52, 1.1], [0, -212, 66, 1], [-34, -236, 44, 1.3], [38, -240, 46, 1.5], [0, -168, 50, .7]]) { dot(g, cx + w * d + Math.sin(t * 2 + cx) * 1.5, cy, r, color); }
    g.globalAlpha *= .16; for (const [cx, cy, r] of [[-40, -250, 26], [26, -258, 30], [70, -196, 22], [-72, -186, 22]]) dot(g, cx + w, cy, r, '#fff');
    g.restore();
}
export function hut(g, x, y, k) { g.save(); g.translate(x, y); g.scale(k, k); box(g, -46, -62, 92, 62, 4, '#C98A55'); box(g, -12, -44, 24, 44, 3, '#6B3F22'); g.fillStyle = '#9A6B35'; g.beginPath(); g.moveTo(-66, -56); g.lineTo(0, -120); g.lineTo(66, -56); g.fill(); line(g, 'M-50 -62L0 -112M-24 -60L0 -112M24 -60L0 -112M50 -62L0 -112', 'rgba(60,35,15,.35)', 3); g.restore(); }
export function grass(g, x, y, t, k = 1) { for (let i = -2; i <= 2; i++) limb(g, [[x + i * 5 * k, y], [x + i * 9 * k + Math.sin(t * 2 + x + i) * 3 * k, y - (18 - Math.abs(i) * 3) * k]], '#4B8B3B', 3 * k); }

/** Countryside. late: 0 morning … 1 sunset. cam: moves the far things less than the near ones. */
export function country(g, t, cam, late = 0) {
    const mix = (a, b) => `rgb(${a.map((v, i) => Math.round(lerp(v, b[i], late))).join()})`;
    wash(g, [[0, mix([92, 170, 230], [88, 82, 150])], [.35, mix([168, 214, 244], [240, 140, 100])], [.6, mix([232, 245, 252], [255, 212, 150])], [1, '#fff']], -400, 620);
    const sx = cam * .9 + lerp(330, -250, late), sy = lerp(70, 300, late) + Math.sin(t * .2) * 4;
    glow(g, sx, sy, 300, late > .5 ? 'rgba(255,190,90,.9)' : 'rgba(255,244,190,.9)'); dot(g, sx, sy, 46, late > .5 ? '#FFD27A' : '#FFF3C4');
    for (let i = 0; i < 6; i++) cloud(g, cam * .85 + ((rnd(i) * 2400 + t * (9 + i * 3)) % 2400) - 1200, -140 + rnd(i + 9) * 260 - (i % 2) * 150, .7 + rnd(i + 4) * .7, .85 - late * .3);
    for (let i = 0; i < 5; i++) bird(g, cam * .8 + ((t * 60 + i * 46) % 1900) - 950, 90 + i * 15 + Math.sin(t * 1.4 + i) * 10, .9, t + i);
    hills(g, 440, 120, mix([142, 184, 196], [150, 104, 140]), cam * .7, 1); hills(g, 480, 90, mix([112, 168, 130], [140, 110, 90]), cam * .5, 4); hills(g, 520, 50, mix([126, 178, 96], [150, 140, 70]), cam * .25, 8);
    for (const [x, k] of [[-760, .9], [-610, .7], [420, .8], [860, .95]]) hut(g, x + cam * .25, 522, k);
    for (const [x, k] of [[-430, .8], [180, .7], [650, .9], [1100, .85]]) tree(g, x + cam * .2, 530, k, t, mix([62, 138, 84], [96, 110, 60]));
    g.fillStyle = mix([148, 186, 96], [170, 150, 84]); g.fillRect(-FAR, 530, FAR * 2, 800);
    const road = g.createLinearGradient(0, 560, 0, 700); road.addColorStop(0, mix([214, 160, 106], [206, 136, 92])); road.addColorStop(1, mix([190, 132, 82], [176, 108, 70])); g.fillStyle = road; g.fillRect(-FAR, 556, FAR * 2, 110);
    for (let i = 0; i < 46; i++) { dot(g, -1600 + i * 73 + rnd(i) * 40, 575 + rnd(i + 50) * 80, 5 + rnd(i) * 6, 'rgba(120,76,42,.28)', 3); }
    for (let i = 0; i < 40; i++) grass(g, -1600 + i * 84 + rnd(i) * 50, i % 2 ? 557 : 690 + rnd(i) * 30, t, .9 + rnd(i + 3) * .7);
}

/** A classroom with a board on the left and windows; the light moves. */
export function classroom(g, t, board) {
    wash(g, [[0, '#F6DDB4'], [.5, '#FBEBCF'], [1, '#FBEBCF']]);
    g.fillStyle = '#E7C694'; g.fillRect(-FAR, 430, FAR * 2, 90);
    for (const wx of [90, 400, 760, -840]) {
        box(g, wx - 84, 60, 168, 190, 8, '#8C5A33'); g.save(); g.beginPath(); g.rect(wx - 74, 70, 148, 170); g.clip();
        g.fillStyle = '#A9D8F2'; g.fillRect(wx - 74, 70, 148, 170); cloud(g, wx - 150 + ((t * 12 + wx) % 320 + 320) % 320, 112, .5); dot(g, wx - 30 + Math.sin(t + wx) * 4, 226, 46, '#5BA26B'); dot(g, wx + 44 + Math.sin(t * 1.1 + wx) * 4, 236, 50, '#4B915C'); g.restore();
        g.fillStyle = '#8C5A33'; g.fillRect(wx - 4, 66, 8, 178); g.fillRect(wx - 78, 150, 156, 7);
        g.save(); g.globalAlpha = .13 + Math.sin(t * .5) * .03; g.fillStyle = '#FFF6C8'; g.beginPath(); g.moveTo(wx - 74, 240); g.lineTo(wx + 74, 240); g.lineTo(wx - 40, 720); g.lineTo(wx - 260, 720); g.fill(); g.restore();
    }
    g.fillStyle = '#C79A63'; g.fillRect(-FAR, 520, FAR * 2, 800); for (let i = 0; i < 9; i++) { g.fillStyle = 'rgba(90,55,25,.12)'; g.fillRect(-FAR, 540 + i * i * 7 + i * 16, FAR * 2, 3); }
    box(g, -560, 76, 420, 250, 8, '#7B4B27'); box(g, -548, 88, 396, 226, 4, '#20483B'); g.fillStyle = 'rgba(255,255,255,.05)'; g.fillRect(-540, 120, 380, 40); g.fillRect(-540, 220, 380, 30);
    g.save(); g.beginPath(); g.rect(-548, 88, 396, 226); g.clip(); board?.(g); g.restore(); box(g, -560, 322, 420, 10, 4, '#9C6535'); box(g, -300, 316, 26, 7, 3, '#fff');
}
export function desk(g, x, y, k = 1) { g.save(); g.translate(x, y); g.scale(k, k); dot(g, 0, 4, 96, 'rgba(20,33,61,.16)', 9); box(g, -78, -96, 12, 100, 3, '#7B4B27'); box(g, 66, -96, 12, 100, 3, '#7B4B27'); box(g, -72, -100, 144, 46, 3, '#A76B3A'); box(g, -92, -114, 184, 18, 5, '#C98A4E'); g.restore(); }

/** Chalk or pen: words appear as if written, from left to right. u: 0 … 1. Returns where the pen is. */
export function written(g, s, x, y, size, color, u, o = {}) {
    if (u <= 0) return null;
    g.save(); g.font = `${o.weight || 700} ${size}px ${o.font || 'Inter'}`; const w = g.measureText(s).width, x0 = o.align === 'center' ? x - w / 2 : x;
    g.beginPath(); g.rect(x0 - 6, y - size * 1.3, (w + 12) * clamp(u), size * 1.9); g.clip(); text(g, s, x0, y, size, color, { ...o, align: 'left' }); g.restore();
    return u < 1 ? [x0 + w * u, y - size * .35 + Math.sin(u * w * .35) * size * .32] : null;
}

export function book(g, t) { g.save(); fill(g, 'M-34 -12q17 -7 34 2 17 -9 34 -2v30q-17 -6 -34 3 -17 -9 -34 -3Z', '#fff'); line(g, 'M0 -10v30M-27 -4q12 -4 21 1M-27 4q12 -4 21 1M7 -2q9 -5 20 -2M7 6q9 -5 20 -2', C['fig-line'], 2); fill(g, 'M-37 17q19 -7 37 3 18 -10 37 -3v6q-19 -6 -37 3 -18 -9 -37 -3Z', C.blue); g.restore(); }

/** A room in the evening. hour: 0 night, 1 day; the lamp and the sky follow. */
export function home(g, t, hour, bare = false) {
    const day = clamp(hour);
    const c = (a, b) => `rgb(${a.map((v, i) => Math.round(lerp(v, b[i], day))).join()})`;
    wash(g, [[0, c([54, 42, 66], [236, 196, 150])], [1, c([86, 62, 74], [248, 222, 184])]]);
    for (let r = 0; r < 14; r++) for (let i = -9; i < 10; i++) { g.fillStyle = c([72, 54, 72], [226, 182, 134]); g.globalAlpha = .35; g.beginPath(); g.roundRect(i * 150 + (r % 2) * 75, -420 + r * 68, 142, 60, 6); g.fill(); g.globalAlpha = 1; }
    if (!bare) { box(g, -372, 46, 244, 224, 10, '#6B4325'); g.save(); g.beginPath(); g.rect(-360, 58, 220, 200); g.clip();
    const s = g.createLinearGradient(0, 58, 0, 258); s.addColorStop(0, c([14, 20, 52], [120, 190, 236])); s.addColorStop(1, c([48, 54, 110], [214, 238, 250])); g.fillStyle = s; g.fillRect(-360, 58, 220, 200);
    for (let i = 0; i < 26; i++) { g.globalAlpha = (1 - day) * (.4 + .6 * Math.abs(Math.sin(t * 1.6 + i))); dot(g, -356 + rnd(i) * 212, 62 + rnd(i + 30) * 140, 1.2 + rnd(i) * 1.4, '#fff'); } g.globalAlpha = 1;
    const down = day * 430; dot(g, -200, 108 + down, 21, '#FFF2C9'); dot(g, -191, 101 + down, 18, c([20, 26, 60], [130, 196, 238])); if (day > .1) { const sy = 330 - day * 200; glow(g, -290, sy, 90, 'rgba(255,240,170,.9)', day); dot(g, -290, sy, 20, '#FFE9A0'); cloud(g, -230 + Math.sin(t * .3) * 30, 110, .45, day); }
    hills(g, 262, 40, c([24, 32, 58], [110, 166, 110]), 0, 3); g.restore(); g.fillStyle = '#6B4325'; g.fillRect(-253, 50, 6, 216); g.fillRect(-366, 154, 232, 6); }
    g.fillStyle = c([62, 42, 40], [190, 134, 84]); g.fillRect(-FAR, 530, FAR * 2, 800); dot(g, 0, 640, 420, c([92, 52, 52], [200, 96, 66]), 46); dot(g, 0, 640, 350, c([120, 76, 52], [236, 170, 90]), 34);
    box(g, 250, 230, 170, 12, 4, '#6B4325'); for (let i = 0; i < 6; i++) box(g, 262 + i * 24, 176 + rnd(i) * 14, 18, 54 - rnd(i) * 14, 2, [C.blue, C.green, C.amber, '#BE185D', C['fig-purple'], C['fig-orange']][i]);
}
/** The light falls behind the people; the lamp itself stands in front of them. */
export function lampLight(g, x, y, t, on) { if (on > .02) { const f = 1 + Math.sin(t * 17) * .03 + Math.sin(t * 7.3) * .04; glow(g, x, y - 50, 420 * f, 'rgba(255,186,86,.75)', on); } }
export function lamp(g, x, y, t, on) { if (on > .02) glow(g, x, y - 30, 74 + Math.sin(t * 15) * 5, 'rgba(255,214,120,.8)', on); box(g, x - 15, y - 12, 30, 12, 3, '#8A5A2C'); box(g, x - 11, y - 52, 22, 42, 8, 'rgba(255,255,255,.35)'); if (on > .02) { const h = 15 + Math.sin(t * 15) * 2.5; dot(g, x + Math.sin(t * 11) * 1.2, y - 27, 5.5, '#FFB23E', h); dot(g, x, y - 23, 3, '#FFF3C4', h * .55); } box(g, x - 13, y - 58, 26, 7, 3, '#8A5A2C'); }
export function table(g, x, y, w = 360) { dot(g, x, y + 104, w * .5, 'rgba(0,0,0,.2)', 10); box(g, x - w / 2 + 20, y, 16, 104, 3, '#7A4A26'); box(g, x + w / 2 - 36, y, 16, 104, 3, '#7A4A26'); box(g, x - w / 2, y - 8, w, 22, 6, '#A76B3A'); box(g, x - w / 2, y - 8, w, 7, 4, '#C98A4E'); }

/** The laboratory room of Taina, with bubbling glasses. */
export function lab(g, t) {
    wash(g, [[0, '#CFE0F2'], [.6, '#E9F1FA'], [1, '#E9F1FA']]); g.fillStyle = '#B9C7D9'; g.fillRect(-FAR, 540, FAR * 2, 800); g.fillStyle = '#A7B7CC'; g.fillRect(-FAR, 534, FAR * 2, 8);
    for (const sx of [-560, 300]) { box(g, sx, 210, 280, 12, 4, '#9C6535'); for (let i = 0; i < 4; i++) {
        const x = sx + 38 + i * 68, col = [C.amber, C.green, C['fig-purple'], '#BE185D'][(i + (sx > 0 ? 2 : 0)) % 4];
        g.save(); g.translate(x, 210); g.fillStyle = col; g.globalAlpha = .85; g.beginPath(); g.moveTo(-15, -22 + Math.sin(t * 3 + i) * 1.5); g.lineTo(15, -22 - Math.sin(t * 3 + i) * 1.5); g.lineTo(23, -2); g.lineTo(-23, -2); g.fill();
        for (let b = 0; b < 4; b++) { const u = (t * (.5 + rnd(i + b) * .4) + rnd(b * 7 + i)) % 1; g.globalAlpha = (1 - u) * .9; dot(g, (rnd(b + i * 3) - .5) * 18, -8 - u * 62, 2.5 + rnd(b) * 2, col); } g.globalAlpha = 1;
        line(g, 'M-8 -58v22L-25 -3q-2 4 3 4h44q5 0 3 -4L8 -36v-22M-12 -58h24', '#5D7593', 3.5); g.restore(); } }
}

export function plane(g, x, y, k, a) { g.save(); g.translate(x, y); g.rotate(a); g.scale(k, k); fill(g, 'M-34 -14L44 0L-20 4Z', '#fff'); fill(g, 'M-20 4L44 0L-14 22Z', '#D5DEEC'); fill(g, 'M-34 -14L-20 4L-14 22L-18 2Z', '#AEB9C9'); g.restore(); }

export function hen(g, x, y, k, t, fright = 0) {
    const peck = fright > 0 ? 0 : Math.max(0, Math.sin(t * 2.4 + x)) ** 6, flap = fright * Math.sin(t * 40) * 14;
    g.save(); g.translate(x, y - Math.abs(Math.sin(fright * 3)) * 30); g.scale(k, Math.abs(k)); limb(g, [[-4, -14], [-4, 0]], '#E08A1E', 3); limb(g, [[6, -14], [6, 0]], '#E08A1E', 3);
    fill(g, 'M-30 -40q-4 30 26 30 26 0 28 -30 -10 10 -24 6 -18 -2 -30 -6Z', '#B5562B'); dot(g, 2, -26, 22, '#C46A38', 15); g.save(); g.translate(-2, -28); g.rotate(-flap * .05); dot(g, -2, 0, 13, '#99441F', 8); g.restore();
    g.save(); g.translate(20, -38); g.rotate(peck * 1.3); dot(g, 3, -10, 9, '#C46A38'); fill(g, 'M10 -11l11 4 -10 3Z', '#F2A900'); fill(g, 'M-4 -18q3 -8 6 -2 4 -7 6 1 3 -3 2 4Z', '#C2240C'); dot(g, 6, -12, 1.7, '#1B1216'); g.restore(); g.restore();
}

export function bulb(g, x, y, k, t) { g.save(); g.translate(x, y); g.scale(k, k); glow(g, 0, 0, 110, 'rgba(255,214,90,.9)'); for (let i = 0; i < 8; i++) { const a = i / 8 * TAU + t * .6, r = 38 + Math.sin(t * 8) * 3; limb(g, [[Math.cos(a) * r, Math.sin(a) * r], [Math.cos(a) * (r + 13), Math.sin(a) * (r + 13)]], C.amber, 5); } dot(g, 0, 0, 24, '#FFD84D'); box(g, -10, 20, 20, 15, 4, '#8B8F99'); line(g, 'M-7 4l4 -9 3 7 3 -7 4 9', '#A56A00', 2.5); g.restore(); }
export function confetti(g, x, y, t, n = 60, spread = 420) { if (t < 0 || t > 3.2) return; const cols = [C.blue, C.green, C.amber, '#BE185D', C['fig-orange'], '#fff']; for (let i = 0; i < n; i++) { const a = -Math.PI / 2 + (rnd(i) - .5) * 2.4, v = spread * (.7 + rnd(i + 99) * .9), px = x + Math.cos(a) * v * t * (1 - t * .13), py = y + Math.sin(a) * v * t + 330 * t * t; g.save(); g.globalAlpha = clamp(3.2 - t); g.translate(px, py); g.rotate(t * (4 + rnd(i) * 8)); g.scale(1, Math.cos(t * 9 + i)); g.fillStyle = cols[i % 6]; g.fillRect(-6, -4, 12, 8); g.restore(); } }
export function tick(g, x, y, k, u) { if (u <= 0) return; g.save(); g.translate(x, y); g.scale(k * back(u), k * back(u)); dot(g, 0, 0, 24, C.green); g.strokeStyle = '#fff'; g.lineWidth = 6; g.lineCap = g.lineJoin = 'round'; g.beginPath(); g.moveTo(-10, 1); g.lineTo(-3, 9); if (u > .3) g.lineTo(11, -8); g.stroke(); g.restore(); }

/** The round logo, drawn in parts. u: 0 … 1 */
export function logo(g, x, y, k, t, u) {
    g.save(); g.translate(x, y); g.scale(k, k); g.lineCap = 'round'; g.lineWidth = 9.4;
    const spin = (1 - ease(u)) * -2.5;
    for (let i = 0; i < 4; i++) { const a = i * Math.PI / 2 - Math.PI / 2 + .14, e = a + (Math.PI / 2 - .28) * ease(between(u, i * .12, .5 + i * .12)); g.strokeStyle = i % 2 ? '#7FD6B2' : '#fff'; g.beginPath(); g.arc(0, 0, 49.5, a + spin, e + spin); if (e > a + .01) g.stroke(); }
    const o = back(between(u, .4, .9)); g.strokeStyle = '#fff'; g.lineWidth = 4;
    if (o > 0) for (const r of [-32, 32]) { g.save(); g.rotate(r * Math.PI / 180); g.beginPath(); g.ellipse(0, 0, 29.5 * o, 11.8 * o, 0, 0, TAU); g.stroke(); const a = t * 2.4 + r; dot(g, Math.cos(a) * 29.5 * o, Math.sin(a) * 11.8 * o, 3.8, '#7FD6B2'); g.restore(); }
    dot(g, 0, 0, 8.3 * o * (1 + Math.sin(t * 4) * .06), '#F2A900'); g.restore();
}

export function office(g, t) {
    wash(g, [[0, '#CFDDEE'], [.6, '#E6EEF7'], [1, '#E6EEF7']]); g.fillStyle = '#C8B48F'; g.fillRect(-FAR, 530, FAR * 2, 800); g.fillStyle = '#A98B63'; g.fillRect(-FAR, 524, FAR * 2, 9);
    for (const wx of [-620, -60, 700]) { box(g, wx - 110, 40, 220, 210, 8, '#fff'); g.save(); g.beginPath(); g.rect(wx - 98, 52, 196, 186); g.clip(); g.fillStyle = '#BFE0F5'; g.fillRect(wx - 98, 52, 196, 186); cloud(g, wx - 170 + (((t * 16 + wx) % 360) + 360) % 360, 104, .6); dot(g, wx - 50 + Math.sin(t * 1.2) * 5, 236, 60, '#6DB07F'); dot(g, wx + 60 + Math.sin(t * 1.4) * 5, 244, 56, '#57996B'); g.restore(); g.fillStyle = '#fff'; g.fillRect(wx - 4, 50, 8, 190); }
    for (const sx of [-420, 240]) for (const sy of [150, 250]) { box(g, sx, sy, 200, 10, 3, '#A98B63'); for (let i = 0; i < 8; i++) { const h = 52 + rnd(i + sy) * 26; box(g, sx + 8 + i * 23, sy - h, 18, h, 2, [C.blue, C.green, C.amber, '#BE185D', C['fig-purple'], C['fig-orange'], '#5B6577', C.blue][(i + (sy > 200 ? 3 : 0)) % 8]); } }
    const cx = 480, cy = 90; dot(g, cx, cy, 36, '#fff'); dot(g, cx, cy, 31, '#14213D'); dot(g, cx, cy, 29, '#fff'); limb(g, [[cx, cy], [cx + Math.sin(t * .6) * 20, cy - Math.cos(t * .6) * 20]], '#14213D', 3); limb(g, [[cx, cy], [cx + 12, cy + 5]], '#14213D', 4);
}

/** Inside a minibus: the country passes the windows, and everything shakes a little. */
export function bus(g, t) {
    g.save(); g.beginPath(); g.rect(-FAR, 40, FAR * 2, 330); g.clip(); g.translate(0, -150);
    wash(g, [[0, '#7FC0EA'], [1, '#EAF6FC']], 100, 560); glow(g, 300, 260, 180, 'rgba(255,244,190,.9)'); dot(g, 300, 260, 30, '#FFF3C4');
    const go = t * 260;
    hills(g, 440, 110, '#9CC3D0', -go * .12, 1); hills(g, 480, 70, '#7DB48C', -go * .3, 4);
    for (let i = 0; i < 10; i++) { const w = 3200, x = (((i * 320 - go) % w) + w) % w - 1600; (i % 3 === 1 ? hut : tree)(g, x, 520, 1.05, t); }
    g.fillStyle = '#A7C873'; g.fillRect(-FAR, 510, FAR * 2, 60); g.restore();
    const b = Math.sin(t * 23) * 1.6 + Math.sin(t * 7) * 1.5; g.save(); g.translate(0, b);
    g.fillStyle = '#F6DFA4'; g.fillRect(-FAR, -700, FAR * 2, 745); g.fillRect(-FAR, 362, FAR * 2, 260); for (let x = -1500; x < 1600; x += 340) box(g, x - 22, 20, 44, 360, 8, '#F6DFA4');
    g.fillStyle = '#D9A93A'; g.fillRect(-FAR, 34, FAR * 2, 9); g.fillRect(-FAR, 364, FAR * 2, 9); box(g, -FAR, -20, FAR * 2, 12, 6, '#8D95A3');
    for (let x = -1480; x < 1600; x += 170) { limb(g, [[x, -12], [x + Math.sin(t * 3 + x) * 9, 26]], '#5B6577', 5); g.strokeStyle = '#5B6577'; g.lineWidth = 6; g.beginPath(); g.arc(x + Math.sin(t * 3 + x) * 12, 40, 13, 0, TAU); g.stroke(); }
    g.fillStyle = '#8D95A3'; g.fillRect(-FAR, 600, FAR * 2, 700); g.fillStyle = '#7C8493'; for (let i = 0; i < 6; i++) g.fillRect(-FAR, 620 + i * 34, FAR * 2, 5); g.restore();
}
export function seat(g, x, y, w = 230) { dot(g, x, y + 92, w * .5, 'rgba(20,33,61,.2)', 9); box(g, x - w / 2, y - 200, w, 220, 26, '#2D6AA8'); box(g, x - w / 2 + 12, y - 188, w - 24, 150, 18, '#3F7FC0'); box(g, x - w / 2 - 6, y - 12, w + 12, 42, 16, '#245A92'); box(g, x - w / 2 + 16, y + 28, 12, 60, 3, '#5B6577'); box(g, x + w / 2 - 28, y + 28, 12, 60, 3, '#5B6577'); }

export function campus(g, t, cam) {
    country(g, t, cam, 0); g.fillStyle = '#9CC57A'; g.fillRect(-FAR, 540, FAR * 2, 800); g.fillStyle = '#E9DCC0'; g.beginPath(); g.moveTo(-170, 540); g.lineTo(170, 540); g.lineTo(520, 1300); g.lineTo(-520, 1300); g.fill();
    for (const [x, w] of [[-560, 420], [140 + 420, 420]]) { const l = x - w / 2; box(g, l, 300, w, 244, 4, '#F6E7CF'); g.fillStyle = '#A8492E'; g.beginPath(); g.moveTo(l - 26, 304); g.lineTo(x, 200); g.lineTo(l + w + 26, 304); g.fill(); for (let i = 0; i < 5; i++) { box(g, l + 24 + i * 80, 340, 50, 62, 4, '#fff'); g.globalAlpha = .6 + .3 * Math.sin(t * .8 + i); box(g, l + 29 + i * 80, 345, 40, 52, 2, '#9CCDEB'); g.globalAlpha = 1; box(g, l + 24 + i * 80, 440, 50, 62, 4, '#fff'); box(g, l + 29 + i * 80, 445, 40, 52, 2, '#9CCDEB'); } }
    limb(g, [[-250, 546], [-250, 170]], '#8B8F99', 6); g.fillStyle = C.green; g.beginPath(); g.moveTo(-247, 174); for (let i = 0; i <= 10; i++) g.lineTo(-247 + i * 9, 174 + Math.sin(t * 6 - i * .6) * i * .7); for (let i = 10; i >= 0; i--) g.lineTo(-247 + i * 9, 226 + Math.sin(t * 6 - i * .6) * i * .7); g.fill(); dot(g, -205 + Math.sin(t * 6 - 3) * 1, 200 + Math.sin(t * 6 - 2.6) * 3, 10, '#fff'); dot(g, -205, 200 + Math.sin(t * 6 - 2.6) * 3, 4, C.amber);
    tree(g, 270, 560, 1.1, t); tree(g, -760, 566, 1.2, t, '#3E8A54'); tree(g, 860, 566, 1.15, t, '#3E8A54'); for (let i = 0; i < 24; i++) grass(g, -1150 + i * 100 + rnd(i) * 40, 585 + rnd(i) * 130, t, 1);
}
export function village(g, t, cam, late = 0) { country(g, t, cam, late); hut(g, -430, 566, 1.9); hut(g, 470, 560, 1.7); tree(g, 250, 566, 1.25, t, late > .5 ? '#5D7A44' : '#3E8A54'); for (let i = 0; i < 3; i++) { const u = (t * .18 + i / 3) % 1; g.globalAlpha = .35 * (1 - u); dot(g, 520 + Math.sin(u * 5 + i) * 14 + u * 40, 350 - u * 190, 14 + u * 30, '#fff'); } g.globalAlpha = 1; hen(g, 120 + Math.sin(t * .35) * 130, 640, Math.cos(t * .35) > 0 ? 1.15 : -1.15, t); hen(g, -300 + Math.sin(t * .3 + 2) * 60, 655, Math.cos(t * .3 + 2) > 0 ? 1 : -1, t + 1); }

/** A scene for facts and the last card: deep colour with circles that drift and turn. */
export function deep(g, t, a = '#0F3B5F', b = '#157A52') {
    const f = g.createLinearGradient(-600, -500, 600, 1100); f.addColorStop(0, a); f.addColorStop(1, b); g.fillStyle = f; g.fillRect(-FAR, TOP, FAR * 2, LOW - TOP);
    for (let i = 0; i < 9; i++) { g.strokeStyle = `rgba(255,255,255,${.05 + (i % 3) * .02})`; g.lineWidth = 16; const x = (rnd(i) - .5) * 1300 + Math.sin(t * .4 + i) * 40, y = -300 + rnd(i + 20) * 1200 + Math.cos(t * .5 + i) * 40, r = 60 + rnd(i + 7) * 120; for (let q = 0; q < 4; q++) { const s = q * Math.PI / 2 + t * (i % 2 ? .35 : -.3); g.beginPath(); g.arc(x, y, r, s + .14, s + 1.43); g.stroke(); } }
}
