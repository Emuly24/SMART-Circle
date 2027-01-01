/** The ink of a page as an SVG: sharp at any size, for handouts and notes. */
import { COLORS, PAGE_H, PAGE_W, prettify, textRuns, TOOLS } from './board-core.js';
import { bounds } from './board-geom.js';

const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
const n = (v) => Math.round(v * 10) / 10;
const line = (pts) => pts.map(([x, y], i) => `${i ? 'L' : 'M'}${n(x)} ${n(y)}`).join('');

/** Same curve as the canvas: through the midpoints. */
function curve(pts) {
    if (pts.length < 3) return line(pts.length === 1 ? [pts[0], [pts[0][0] + 0.1, pts[0][1]]] : pts);
    let d = `M${n(pts[0][0])} ${n(pts[0][1])}`;
    for (let i = 1; i < pts.length - 1; i++) d += `Q${n(pts[i][0])} ${n(pts[i][1])} ${n((pts[i][0] + pts[i + 1][0]) / 2)} ${n((pts[i][1] + pts[i + 1][1]) / 2)}`;
    const last = pts[pts.length - 1];
    return `${d}L${n(last[0])} ${n(last[1])}`;
}

/** The outline of a pen stroke whose width follows the pressure. */
function penOutline(stroke) {
    const pts = stroke.points;
    const half = (p) => (stroke.width * (0.35 + 0.9 * p[2])) / 2;
    const left = [];
    const right = [];
    pts.forEach((p, i) => {
        const a = pts[Math.max(0, i - 1)];
        const b = pts[Math.min(pts.length - 1, i + 1)];
        const len = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1;
        const [nx, ny] = [-(b[1] - a[1]) / len, (b[0] - a[0]) / len];
        left.push([p[0] + nx * half(p), p[1] + ny * half(p)]);
        right.unshift([p[0] - nx * half(p), p[1] - ny * half(p)]);
    });
    const r0 = n(half(pts[0]));
    const r1 = n(half(pts[pts.length - 1]));
    return `${curve(left)}A${r1} ${r1} 0 0 1 ${n(right[0][0])} ${n(right[0][1])}${curve(right).replace('M', 'L')}A${r0} ${r0} 0 0 1 ${n(left[0][0])} ${n(left[0][1])}Z`;
}

function draw(item) {
    if (item.type === 'text') {
        const spans = textRuns(prettify(item.text)).map((r) => {
            const dy = r.shift === 1 ? -item.size * 0.42 : r.shift === -1 ? item.size * 0.22 : 0;
            return dy === 0 ? `<tspan>${esc(r.text)}</tspan>` : `<tspan dy="${n(dy)}" font-size="${Math.round(item.size * 0.62)}">${esc(r.text)}</tspan><tspan dy="${n(-dy)}">\u200B</tspan>`;
        }).join('');
        const turn = item.rot ? ` transform="rotate(${n((item.rot * 180) / Math.PI)} ${n(item.x)} ${n(item.y)})"` : '';
        return `<text x="${n(item.x)}" y="${n(item.y)}" font-size="${item.size}" fill="${esc(item.color)}"${item.align === 'center' ? ' text-anchor="middle"' : ''}${item.weight === 'bold' ? ' font-weight="700"' : ''}${turn}>${spans}</text>`;
    }
    if (item.type === 'shape') {
        const labels = (item.labels || []).map((l) => `<text x="${n(l.x)}" y="${n(l.y)}" font-size="${l.size}" fill="${esc(item.color)}"${l.align === 'left' ? ' xml:space="preserve"' : ' font-weight="700" text-anchor="middle" dominant-baseline="central"'}>${esc(l.text)}</text>`).join('');
        const fills = (item.fills || []).map((f) => `<path d="${line(f.pts)}Z" fill="${esc(f.color || item.color)}" fill-opacity="${f.alpha}"/>`).join('');
        return `${fills}<path d="${item.paths.filter((p) => p.length).map((p) => line(p.length === 1 ? [p[0], [p[0][0] + 0.1, p[0][1]]] : p)).join('')}" fill="none" stroke="${esc(item.color)}" stroke-width="${item.width}"/>${labels}`;
    }
    if (item.type === 'laser') return `<path d="${curve(item.points)}" fill="none" stroke="#E53935" stroke-width="${TOOLS.laser.width}"/>`;
    if (item.tool === 'highlighter') return `<path d="${curve(item.points)}" fill="none" stroke="${esc(item.color)}" stroke-width="${item.width}" stroke-opacity="${TOOLS.highlighter.alpha}"/>`;
    if (item.points.length < 2) return `<circle cx="${n(item.points[0][0])}" cy="${n(item.points[0][1])}" r="${n((item.width * (0.35 + 0.9 * item.points[0][2])) / 2)}" fill="${esc(item.color)}"/>`;
    return `<path d="${penOutline(item)}" fill="${esc(item.color)}"/>`;
}

const mask = (id, rubs, box) => `<mask id="${id}" maskUnits="userSpaceOnUse" x="${box[0]}" y="${box[1]}" width="${box[2]}" height="${box[3]}"><rect x="${box[0]}" y="${box[1]}" width="${box[2]}" height="${box[3]}" fill="#fff"/>${rubs.map((r) => `<path d="${curve(r.points)}" fill="none" stroke="#000" stroke-width="${r.width}"/>`).join('')}</mask>`;

/**
 * @param {object[]} items visible items of a page, in order
 * @param {{crop?: boolean, label?: string}} options crop: only as large as the drawing
 */
export function boardSvg(items, { crop = false, label = 'Drawing from the SMART Circle board' } = {}) {
    const ink = bounds(items.filter((i) => i.type !== 'rub')) || [0, 0, PAGE_W, PAGE_H];
    const box = crop ? [Math.floor(ink[0] - 16), Math.floor(ink[1] - 16), Math.ceil(ink[2] - ink[0] + 32), Math.ceil(ink[3] - ink[1] + 32)] : [0, 0, PAGE_W, Math.max(PAGE_H, Math.ceil(ink[3] + 40))];
    const masks = [];
    let body = '';
    items.forEach((item) => {
        if (item.type === 'rub') {
            // An eraser stroke cuts everything drawn before it.
            const id = `r${masks.length}`;
            masks.push(mask(id, [item], box));
            body = `<g mask="url(#${id})">${body}</g>`;
        } else if (item.rubs) {
            const id = `r${masks.length}`;
            masks.push(mask(id, item.rubs, box));
            body += `<g mask="url(#${id})">${draw(item)}</g>`;
        } else {
            body += draw(item);
        }
    });

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${box.join(' ')}" width="${box[2]}" height="${box[3]}" role="img" aria-label="${esc(label)}" font-family="Inter, system-ui, sans-serif" stroke-linecap="round" stroke-linejoin="round" color="${COLORS.ink}">${masks.length ? `<defs>${masks.join('')}</defs>` : ''}${body}</svg>`;
}
