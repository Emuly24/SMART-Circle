/**
 * An empty table to write in on the board. (Notes and standard tables come as HTML: see board-paper.js.)
 */
import { COLORS, PAGE_H, PAGE_W } from './board-core.js';

const LEFT = 80;
const RIGHT = PAGE_W - 80;
const TOP = 90;
const BOTTOM = PAGE_H - 50;

/** Columns of equal width across the page, rows tall enough to write in. Returns the one item to add. */
export function emptyTable(cols, rows, top, id, t) {
    const left = LEFT;
    const width = RIGHT - LEFT;
    const headH = 64;
    const rowH = Math.min(110, Math.max(60, Math.floor((BOTTOM - TOP - headH) / rows)));
    const bottom = top + headH + rows * rowH;
    const lines = [top, ...Array.from({ length: rows + 1 }, (_, i) => top + headH + i * rowH)];
    const sides = Array.from({ length: cols + 1 }, (_, i) => Math.round((left + (width * i) / cols) * 10) / 10);

    return {
        type: 'shape', id, t, key: 'table', color: COLORS.ink, width: 2, labels: [],
        paths: [...lines.map((y) => [[left, y], [left + width, y]]), ...sides.map((x) => [[x, top], [x, bottom]])],
    };
}
