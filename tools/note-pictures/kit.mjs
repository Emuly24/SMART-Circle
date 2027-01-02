// Small drawing kit for the pictures in database/notes. Every picture is 480 units wide, so that words of
// 16 units or more stay readable on a phone. Colour is never the only sign: shapes, lines and words differ too.
export const C = { blue: '#1D4E89', blueT: '#E8EEF6', green: '#1F9D6B', greenD: '#157A52', greenT: '#E6F5EE', amber: '#F2A900', amberT: '#FEF6E0', ink: '#14213D', slate: '#5B6577', line: '#C4CDD9', mist: '#F4F6FA', red: '#B42318', redT: '#FDECEA', white: '#FFFFFF', brown: '#8A5A2B', brownT: '#E9D9C3', purple: '#7B3FA0', purpleT: '#F1E8F7' };
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;');
/** A picture: height, then its pieces. */
export const pic = (h, ...parts) => `<svg xmlns="http://www.w3.org/2000/svg" width="480" height="${h}" viewBox="0 0 480 ${h}" font-family="Inter" stroke-linecap="round" stroke-linejoin="round"><defs>${Object.entries(C).map(([n, c]) => `<marker id="a-${n}" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="5.5" markerHeight="5.5" orient="auto-start-reverse"><path d="M0 0 10 5 0 10z" fill="${c}"/></marker>`).join('')}</defs><rect width="480" height="${h}" fill="#fff"/>${parts.flat(9).join('')}</svg>`;
const name = (c) => Object.keys(C).find((k) => C[k] === c) ?? 'ink';
/** Words; \n starts a new line. Red words are always bold. o: s size, c colour, a start|middle|end, b bold, i italic */
export const t = (x, y, text, o = {}) => String(text).split('\n').map((l, i) => `<text x="${x}" y="${y + i * (o.s ?? 17) * 1.22}" font-size="${o.s ?? 17}" fill="${o.c ?? C.ink}" text-anchor="${o.a ?? 'start'}"${o.b || o.c === C.red ? ' font-weight="700"' : ''}${o.i ? ' font-style="italic"' : ''}>${esc(l)}</text>`).join('');
export const m = (x, y, text, o = {}) => t(x, y, text, { a: 'middle', ...o });
export const line = (x1, y1, x2, y2, c = C.ink, w = 2.5, x = '') => `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${c}" stroke-width="${w}" ${x}/>`;
export const dash = (x1, y1, x2, y2, c = C.slate, w = 2) => line(x1, y1, x2, y2, c, w, 'stroke-dasharray="6 6"');
export const arrow = (x1, y1, x2, y2, c = C.ink, w = 3, x = '') => line(x1, y1, x2, y2, c, w, `marker-end="url(#a-${name(c)})" ${x}`);
export const rect = (x, y, w, h, f = C.blueT, s = C.blue, r = 8, sw = 2.5) => `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${r}" fill="${f}" stroke="${s}" stroke-width="${sw}"/>`;
export const circ = (x, y, r, f = C.blueT, s = C.blue, sw = 2.5, x2 = '') => `<circle cx="${x}" cy="${y}" r="${r}" fill="${f}" stroke="${s}" stroke-width="${sw}" ${x2}/>`;
export const oval = (x, y, rx, ry, f = C.blueT, s = C.blue, sw = 2.5, x2 = '') => `<ellipse cx="${x}" cy="${y}" rx="${rx}" ry="${ry}" fill="${f}" stroke="${s}" stroke-width="${sw}" ${x2}/>`;
export const path = (d, f = 'none', s = C.ink, w = 2.5, x = '') => `<path d="${d}" fill="${f}" stroke="${s}" stroke-width="${w}" ${x}/>`;
export const curve = (d, c = C.ink, w = 3) => path(d, 'none', c, w, `marker-end="url(#a-${name(c)})"`);
export const poly = (pts, f = 'none', s = C.ink, w = 2.5) => `<polygon points="${pts}" fill="${f}" stroke="${s}" stroke-width="${w}"/>`;
/** A box with words in the middle; lines by \n */
export const box = (x, y, w, h, text, f = C.blueT, s = C.blue, o = {}) => { const n = String(text).split('\n').length; const z = o.s ?? 17; return rect(x, y, w, h, f, s) + m(x + w / 2, y + h / 2 - (n - 1) * z * 0.61 + z * 0.35, text, { b: 1, ...o }); };
/** A thin line from a word to the thing it names, with a dot at its end. */
export const tag = (x, y, text, tx, ty, o = {}) => line(o.fx ?? (o.a === 'end' ? x + 5 : o.a === 'middle' ? x : x - 5), o.fy ?? y - 5, tx, ty, C.slate, 1.6) + circ(tx, ty, 3.2, C.ink, C.ink, 0) + t(x, y, text, o);
/** n things placed by a function */
export const many = (n, f) => Array.from({ length: n }, (_, i) => f(i)).join('');
