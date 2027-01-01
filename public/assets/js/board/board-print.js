/** A page of the board as a picture. */
import { BoardState, PAGE_W, Renderer } from './board-core.js';

/**
 * @param {object[]} items what is drawn, in order
 * @param {{height: number, width?: number, under?: ((ctx: CanvasRenderingContext2D) => void)|null}} options height in page units;
 *   `under` paints what lies below the ink, in page units (left out: white paper; null: nothing, a see-through picture)
 */
export function printPage(items, { height, width = PAGE_W, under } = {}) {
    const pic = document.createElement('canvas');
    const print = new Renderer(pic, { paper: under === undefined ? null : { show() {
        if (!under) return;
        print.place(print.ctx);
        under(print.ctx);
        print.ctx.setTransform(1, 0, 0, 1, 0, 0);
    } } });
    const scale = width / PAGE_W;
    print.dpr = 1;
    print.setSize(width, Math.round(height * scale));
    Object.assign(print, { scale, offsetX: 0, offsetY: 0, tall: height });
    const state = new BoardState();
    items.forEach((s) => state.apply(s));
    print.render(state);

    return pic;
}

/**
 * The picture as a data address that is quick to send: smaller, or as a JPEG when it may be, until it fits.
 * @param {(width: number) => HTMLCanvasElement} draw
 * @param {{most?: number, solid?: boolean}} options most: bytes; solid: it has no see-through parts
 */
export function fitPicture(draw, { most = 300 * 1024, solid = true } = {}) {
    let best = null;
    for (const width of [1600, 1300, 1050, 850]) {
        const canvas = draw(width);
        const size = { width: canvas.width, height: canvas.height };
        best = { data: canvas.toDataURL('image/png'), ...size };
        if (best.data.length * 0.75 <= most) return best;
        if (solid) {
            const jpeg = canvas.toDataURL('image/jpeg', 0.82);
            if (jpeg.length < best.data.length) best.data = jpeg;
            if (best.data.length * 0.75 <= most) return best;
        }
    }

    return best;
}
