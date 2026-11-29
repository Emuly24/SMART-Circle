/*
 * Crop a photo before it is uploaded: drag to move it, slide to zoom, inside a square with a circle guide
 * (profile pictures show as circles). The chosen square is sent as a 512 x 512 JPEG, which also saves data.
 * Without a choice (or in an old browser) the middle square is sent, and the server still checks the file.
 */
(function () {
    'use strict';
    if (!window.HTMLCanvasElement || typeof DataTransfer === 'undefined') { return; }
    var VIEW = 300, OUT = 512;

    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) { n.className = cls; }
        if (text) { n.textContent = text; }
        return n;
    }

    document.querySelectorAll('form.js-photo-form').forEach(function (form) {
        var input = form.querySelector('input[type=file]');
        if (!input) { return; }
        var panel = null;

        function setFile(img, s, x, y) {
            var canvas = document.createElement('canvas');
            canvas.width = OUT; canvas.height = OUT;
            var ctx = canvas.getContext('2d');
            var k = OUT / VIEW;
            ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, OUT, OUT);
            ctx.drawImage(img, x * k, y * k, img.naturalWidth * s * k, img.naturalHeight * s * k);
            canvas.toBlob(function (blob) {
                if (!blob) { return; }
                var dt = new DataTransfer();
                dt.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
                input.files = dt.files;
            }, 'image/jpeg', 0.88);
        }

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file || !/^image\//.test(file.type) || file.name === 'photo.jpg') { return; }
            var img = new Image();
            img.onload = function () {
                var base = Math.max(VIEW / img.naturalWidth, VIEW / img.naturalHeight);
                var zoom = 1, s = base, x = (VIEW - img.naturalWidth * s) / 2;
                // Tall photos: start near the top, where faces usually are.
                var startY = function () { return img.naturalHeight > img.naturalWidth ? Math.min(0, Math.max(VIEW - img.naturalHeight * s, -img.naturalHeight * s * 0.06)) : (VIEW - img.naturalHeight * s) / 2; };
                var y = startY();
                setFile(img, s, x, y); // the middle square, in case the person sends without choosing

                if (panel) { panel.remove(); }
                panel = el('div', 'cropper');
                panel.setAttribute('role', 'group');
                panel.setAttribute('aria-label', 'Crop your photo');
                var canvas = el('canvas', 'cropper__canvas');
                canvas.width = VIEW; canvas.height = VIEW;
                canvas.setAttribute('aria-label', 'Your photo: drag to move it');
                var ctx = canvas.getContext('2d');
                var zoomLabel = el('label', 'cropper__zoom');
                zoomLabel.appendChild(document.createTextNode('Zoom '));
                var range = el('input');
                range.type = 'range'; range.min = '1'; range.max = '4'; range.step = '0.01'; range.value = '1';
                zoomLabel.appendChild(range);
                var hint = el('p', 'cropper__hint', 'Drag the photo to move it; use Zoom to come closer. The circle shows how it will look.');
                var actions = el('div', 'cropper__actions');
                var use = el('button', 'btn btn--small', 'Use this crop');
                var reset = el('button', 'btn btn--small btn--ghost', 'Start again');
                use.type = 'button'; reset.type = 'button';
                actions.appendChild(use); actions.appendChild(reset);
                [hint, canvas, zoomLabel, actions].forEach(function (n) { panel.appendChild(n); });
                input.closest('label, .field').insertAdjacentElement('afterend', panel);

                function clamp() {
                    var w = img.naturalWidth * s, h = img.naturalHeight * s;
                    x = Math.min(0, Math.max(VIEW - w, x));
                    y = Math.min(0, Math.max(VIEW - h, y));
                }
                function draw() {
                    ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, VIEW, VIEW);
                    ctx.drawImage(img, x, y, img.naturalWidth * s, img.naturalHeight * s);
                    // dim outside the circle, and draw the guide
                    ctx.save();
                    ctx.fillStyle = 'rgba(20, 33, 61, 0.45)';
                    ctx.beginPath(); ctx.rect(0, 0, VIEW, VIEW); ctx.arc(VIEW / 2, VIEW / 2, VIEW / 2 - 2, 0, Math.PI * 2, true); ctx.fill('evenodd');
                    ctx.strokeStyle = '#1F9D6B'; ctx.lineWidth = 3;
                    ctx.beginPath(); ctx.arc(VIEW / 2, VIEW / 2, VIEW / 2 - 2, 0, Math.PI * 2); ctx.stroke();
                    ctx.restore();
                }
                function setZoom(z) {
                    var cx = (VIEW / 2 - x) / s, cy = (VIEW / 2 - y) / s; // keep the centre where it is
                    zoom = z; s = base * zoom;
                    x = VIEW / 2 - cx * s; y = VIEW / 2 - cy * s;
                    clamp(); draw();
                }
                var drag = null;
                canvas.addEventListener('pointerdown', function (e) {
                    drag = { px: e.clientX, py: e.clientY, x: x, y: y };
                    try { canvas.setPointerCapture(e.pointerId); } catch (err) { /* quick taps */ }
                    e.preventDefault();
                });
                canvas.addEventListener('pointermove', function (e) {
                    if (!drag) { return; }
                    var r = canvas.getBoundingClientRect(), k = VIEW / r.width;
                    x = drag.x + (e.clientX - drag.px) * k; y = drag.y + (e.clientY - drag.py) * k;
                    clamp(); draw();
                });
                ['pointerup', 'pointercancel'].forEach(function (t) { canvas.addEventListener(t, function () { drag = null; }); });
                canvas.addEventListener('wheel', function (e) {
                    e.preventDefault();
                    range.value = String(Math.min(4, Math.max(1, zoom * (e.deltaY < 0 ? 1.08 : 0.93))));
                    setZoom(Number(range.value));
                }, { passive: false });
                canvas.addEventListener('touchstart', function (e) { e.preventDefault(); }, { passive: false });
                range.addEventListener('input', function () { setZoom(Number(range.value)); });
                reset.addEventListener('click', function () {
                    range.value = '1'; zoom = 1; s = base; x = (VIEW - img.naturalWidth * s) / 2; y = startY(); draw();
                });
                use.addEventListener('click', function () {
                    setFile(img, s, x, y);
                    hint.textContent = 'Crop chosen. Press the save button to upload it.';
                    use.textContent = 'Crop again';
                });
                draw();
                URL.revokeObjectURL(img.src);
            };
            img.src = URL.createObjectURL(file);
        });
    });
}());
