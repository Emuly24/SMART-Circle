/*
 * SMART Circle: sign with a finger, mouse or pencil. Strokes are smoothed as you write (curves through the
 * points, a natural line width from pressure or speed) in brand-blue ink; the picture is sent as a PNG with the
 * form, and the server smooths and colours it once more so every signature on the site looks the same.
 */
(function () {
    'use strict';
    var form = document.querySelector('.js-signature-form');
    if (!form) { return; }
    var pad = form.querySelector('.js-signature-pad');
    var canvas = form.querySelector('.js-signature-canvas');
    var out = form.querySelector('.js-signature-data');
    if (!pad || !canvas || !canvas.getContext || !window.PointerEvent) { return; }
    pad.hidden = false;
    var INK = '#1D4E89';
    var ctx = canvas.getContext('2d');
    var strokes = [], current = null;

    function point(e, prev) {
        var r = canvas.getBoundingClientRect();
        var p = { x: (e.clientX - r.left) * canvas.width / r.width, y: (e.clientY - r.top) * canvas.height / r.height, t: e.timeStamp };
        var w;
        if (e.pointerType === 'pen' && e.pressure > 0) {
            w = 1.6 + e.pressure * 3.4;
        } else if (prev) {
            var v = Math.hypot(p.x - prev.x, p.y - prev.y) / Math.max(1, p.t - prev.t); // px per ms
            w = Math.max(1.6, Math.min(4.6, 4.6 - v * 1.6));
            w = prev.w * 0.65 + w * 0.35; // no sudden jumps
        } else {
            w = 3.2;
        }
        p.w = w;
        return p;
    }

    function drawStroke(s) {
        var pts = s.length > 2 ? s.map(function (p, i) {
            // light smoothing: each point pulled towards its neighbours
            if (i === 0 || i === s.length - 1) { return p; }
            return { x: (s[i - 1].x + 2 * p.x + s[i + 1].x) / 4, y: (s[i - 1].y + 2 * p.y + s[i + 1].y) / 4, w: p.w };
        }) : s;
        ctx.strokeStyle = INK;
        ctx.fillStyle = INK;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        if (pts.length === 1) {
            ctx.beginPath(); ctx.arc(pts[0].x, pts[0].y, pts[0].w / 2, 0, Math.PI * 2); ctx.fill();
            return;
        }
        // quadratic curves through the midpoints: no corners
        for (var i = 1; i < pts.length; i++) {
            var a = pts[i - 1], b = pts[i];
            var m1 = i === 1 ? a : { x: (pts[i - 2].x + a.x) / 2, y: (pts[i - 2].y + a.y) / 2 };
            var m2 = { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 };
            ctx.lineWidth = (a.w + b.w) / 2;
            ctx.beginPath();
            ctx.moveTo(m1.x, m1.y);
            ctx.quadraticCurveTo(a.x, a.y, i === pts.length - 1 ? b.x : m2.x, i === pts.length - 1 ? b.y : m2.y);
            ctx.stroke();
        }
    }

    function redraw() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        strokes.forEach(drawStroke);
        if (current) { drawStroke(current); }
    }

    canvas.addEventListener('pointerdown', function (e) {
        current = [point(e, null)];
        try { canvas.setPointerCapture(e.pointerId); } catch (err) { /* quick taps */ }
        redraw();
        e.preventDefault();
    });
    canvas.addEventListener('pointermove', function (e) {
        if (!current) { return; }
        var events = typeof e.getCoalescedEvents === 'function' ? e.getCoalescedEvents() : [e];
        (events.length ? events : [e]).forEach(function (ev) {
            var prev = current[current.length - 1];
            var p = point(ev, prev);
            if (Math.hypot(p.x - prev.x, p.y - prev.y) >= 1.2) { current.push(p); }
        });
        redraw();
        e.preventDefault();
    });
    ['pointerup', 'pointercancel'].forEach(function (t) {
        canvas.addEventListener(t, function () {
            if (current) { strokes.push(current); current = null; redraw(); }
        });
    });
    canvas.addEventListener('touchstart', function (e) { e.preventDefault(); }, { passive: false });
    var undo = form.querySelector('.js-signature-undo');
    if (undo) { undo.addEventListener('click', function () { strokes.pop(); redraw(); out.value = ''; }); }
    form.querySelector('.js-signature-clear').addEventListener('click', function () {
        strokes = []; current = null; redraw(); out.value = '';
    });
    form.addEventListener('submit', function () {
        out.value = strokes.length ? canvas.toDataURL('image/png') : '';
    });
}());
