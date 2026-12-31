/** The recogniser on a thread of its own, so that drawing never waits for it. */
import { recogniseShapes } from './shapes.js';
import { recogniseSymbol } from './symbols.js';

export const recognise = ({ strokes, own = [], shapes = true, symbols = true, many = 8 }) => ({
    shapes: shapes ? recogniseShapes(strokes) : [],
    symbols: symbols ? recogniseSymbol(strokes, own, many) : [],
});

if (typeof WorkerGlobalScope !== 'undefined' && globalThis instanceof WorkerGlobalScope) {
    globalThis.onmessage = ({ data }) => globalThis.postMessage({ id: data.id, ...recognise(data) });
}
