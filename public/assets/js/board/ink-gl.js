/**
 * Pen ink drawn by the graphics chip (features.ink_webgl). A page with hundreds of strokes is drawn anew for every frame
 * while it scrolls or zooms; here the strokes stay in the chip's memory and only the view changes. The result is the same
 * as on the plain canvas (board-core.js drawStroke), which takes over when WebGL2 is missing or slow, or the chip lets go.
 *
 * Every piece of a stroke is one capsule: a line with round ends whose edge the shader smooths.
 */

const VERTEX = `#version 300 es
layout(location=0) in vec2 corner;
layout(location=1) in vec4 ends;
layout(location=2) in float width;
layout(location=3) in vec4 colour;
uniform vec3 place;   // pixels per unit, then the offset
uniform vec2 size;
out vec2 at; flat out vec4 line; flat out float radius; flat out vec4 ink;
void main() {
    line = ends * place.x + place.yzyz;
    radius = width * place.x * 0.5;
    vec2 along = line.zw - line.xy;
    float len = length(along);
    vec2 u = len > 0.0 ? along / len : vec2(1.0, 0.0);
    float reach = radius + 1.0;
    at = mix(line.xy, line.zw, corner.x * 0.5 + 0.5) + u * corner.x * reach + vec2(-u.y, u.x) * corner.y * reach;
    ink = colour;
    gl_Position = vec4(at.x / size.x * 2.0 - 1.0, 1.0 - at.y / size.y * 2.0, 0.0, 1.0);
}`;
const FRAGMENT = `#version 300 es
precision highp float;
in vec2 at; flat in vec4 line; flat in float radius; flat in vec4 ink;
out vec4 result;
void main() {
    vec2 along = line.zw - line.xy;
    float t = clamp(dot(at - line.xy, along) / max(dot(along, along), 1e-6), 0.0, 1.0);
    float a = clamp(radius + 0.5 - distance(at, line.xy + along * t), 0.0, 1.0);
    result = ink * a;
}`;
const STRIDE = 24;      // four floats, one float, four bytes

/** Which items this can draw: plain pen lines and shapes without words. */
export const isPlain = (item) => !item.rubs && !item.live && ((item.type === 'stroke' && item.tool !== 'highlighter') || (item.type === 'shape' && !item.labels?.length && !item.fills?.length));

/** The pieces of an item: [x0, y0, x1, y1, width] each. The same curves as drawStroke makes. Pure. */
export function pieces(item) {
    const out = [];
    if (item.type === 'shape') {
        for (const path of item.paths) {
            if (path.length === 1) out.push([...path[0], ...path[0], item.width]);
            for (let i = 1; i < path.length; i++) out.push([...path[i - 1], ...path[i], item.width]);
        }
        return out;
    }
    const pts = item.points;
    const w = (p) => item.width * (0.35 + 0.9 * p[2]);
    if (pts.length === 1) return [[pts[0][0], pts[0][1], pts[0][0], pts[0][1], w(pts[0])]];
    const mid = (a, b) => [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2];
    for (let i = 1; i < pts.length; i++) {
        const [p0, p1] = [pts[i - 1], pts[i]];
        const m0 = i === 1 ? p0 : mid(pts[i - 2], p0);
        const m1 = mid(p0, p1);
        const width = (w(p0) + w(p1)) / 2;
        const n = Math.max(1, Math.min(8, Math.ceil((Math.hypot(p0[0] - m0[0], p0[1] - m0[1]) + Math.hypot(m1[0] - p0[0], m1[1] - p0[1])) / 6)));
        let [x, y] = m0;
        for (let k = 1; k <= n; k++) {
            const t = k / n;
            const nx = (1 - t) ** 2 * m0[0] + 2 * (1 - t) * t * p0[0] + t * t * m1[0];
            const ny = (1 - t) ** 2 * m0[1] + 2 * (1 - t) * t * p0[1] + t * t * m1[1];
            out.push([x, y, nx, ny, width]);
            [x, y] = [nx, ny];
        }
        if (i === pts.length - 1) out.push([x, y, p1[0], p1[1], width]);
    }

    return out;
}

export class InkGl {
    /** @returns {InkGl|null} null where the plain canvas is the better choice */
    static make({ evenSlow = false } = {}) {
        try {
            const canvas = document.createElement('canvas');
            const gl = canvas.getContext('webgl2', { alpha: true, premultipliedAlpha: true, antialias: false, depth: false, failIfMajorPerformanceCaveat: !evenSlow });
            return gl ? new InkGl(canvas, gl) : null;
        } catch {
            return null;
        }
    }

    constructor(canvas, gl) {
        this.canvas = canvas;
        this.gl = gl;
        this.lost = false;
        this.key = '';
        this.known = new WeakMap();     // item -> its bytes
        canvas.addEventListener('webglcontextlost', () => { this.lost = true; });
        const program = gl.createProgram();
        for (const [type, source] of [[gl.VERTEX_SHADER, VERTEX], [gl.FRAGMENT_SHADER, FRAGMENT]]) {
            const shader = gl.createShader(type);
            gl.shaderSource(shader, source);
            gl.compileShader(shader);
            gl.attachShader(program, shader);
        }
        gl.linkProgram(program);
        if (!gl.getProgramParameter(program, gl.LINK_STATUS)) throw new Error('WebGL program');
        gl.useProgram(program);
        this.place = gl.getUniformLocation(program, 'place');
        this.size = gl.getUniformLocation(program, 'size');
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
        gl.enableVertexAttribArray(0);
        gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        for (const [at, n, type, norm, offset] of [[1, 4, gl.FLOAT, false, 0], [2, 1, gl.FLOAT, false, 16], [3, 4, gl.UNSIGNED_BYTE, true, 20]]) {
            gl.enableVertexAttribArray(at);
            gl.vertexAttribPointer(at, n, type, norm, STRIDE, offset);
            gl.vertexAttribDivisor(at, 1);
        }
        gl.enable(gl.BLEND);
        gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
    }

    bytes(item) {
        let buffer = this.known.get(item);
        if (!buffer) {
            const list = pieces(item);
            buffer = new Uint8Array(list.length * STRIDE);
            const view = new DataView(buffer.buffer);
            const c = parseInt(String(item.color).slice(1), 16) || 0;
            list.forEach((p, i) => {
                p.forEach((v, k) => view.setFloat32(i * STRIDE + k * 4, v, true));
                buffer.set([c >> 16, (c >> 8) & 255, c & 255, 255], i * STRIDE + 20);
            });
            this.known.set(item, buffer);
        }
        return buffer;
    }

    /**
     * Draws items on this object's canvas, in order.
     * @param {string} key changes whenever the items do
     * @returns {boolean} false when it could not
     */
    draw(items, key, { width, height, k, x, y }) {
        const { gl, canvas } = this;
        if (this.lost || width > gl.getParameter(gl.MAX_RENDERBUFFER_SIZE) || height > gl.getParameter(gl.MAX_RENDERBUFFER_SIZE)) return false;
        if (canvas.width !== width || canvas.height !== height) Object.assign(canvas, { width, height });
        if (key !== this.key) {
            const parts = items.map((i) => this.bytes(i));
            const all = new Uint8Array(parts.reduce((n, p) => n + p.length, 0));
            let at = 0;
            for (const p of parts) {
                all.set(p, at);
                at += p.length;
            }
            gl.bufferData(gl.ARRAY_BUFFER, all, gl.STATIC_DRAW);
            this.count = all.length / STRIDE;
            this.key = key;
        }
        gl.viewport(0, 0, width, height);
        gl.clearColor(0, 0, 0, 0);
        gl.clear(gl.COLOR_BUFFER_BIT);
        gl.uniform3f(this.place, k, x, y);
        gl.uniform2f(this.size, width, height);
        gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, this.count);

        return !gl.isContextLost();
    }
}
