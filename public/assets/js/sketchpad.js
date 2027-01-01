/**
 * Opens the drawing page over this one, in a frame of its own: its tools, styles and keys never mix with ours, and this
 * page stays exactly where it was. Resolves with the picture, or with null when it was left.
 */
const URL_ = '/sketch';
let dialog = null;
let frame = null;
let ready = null;
let waiting = null;

function build() {
    if (dialog) return;
    dialog = document.createElement('dialog');
    dialog.className = 'sketch-dialog';
    dialog.setAttribute('aria-label', 'Drawing');
    dialog.innerHTML = '<div class="sketch-dialog__wait"><p role="status">Opening the drawing page…</p><button type="button" class="btn btn--ghost">Close</button></div>';
    frame = document.createElement('iframe');
    frame.title = 'Drawing';
    dialog.append(frame);
    dialog.querySelector('button').addEventListener('click', () => end(null));
    // Escape belongs to the drawing: it asks before anything is lost.
    dialog.addEventListener('cancel', (e) => {
        e.preventDefault();
        if (dialog.classList.contains('is-ready')) frame.contentWindow.postMessage({ sketch: 'leave' }, location.origin);
        else end(null);
    });
    load();
    document.body.append(dialog);
}

function load() {
    ready = new Promise((resolve) => {
        const heard = (e) => {
            if (e.origin !== location.origin || e.source !== frame.contentWindow || e.data?.sketch !== 'ready') return;
            window.removeEventListener('message', heard);
            dialog.classList.add('is-ready');
            resolve();
        };
        window.addEventListener('message', heard);
    });
    frame.src = URL_;
}

window.addEventListener('message', (e) => {
    if (!frame || !waiting || e.origin !== location.origin || e.source !== frame.contentWindow) return;
    if (e.data?.sketch === 'done') end(e.data);
    else if (e.data?.sketch === 'close') end(null);
    else if (e.data?.sketch === 'failed') {
        window.alert(e.data.error);
        end(null);
    }
});

function end(result) {
    const done = waiting;
    waiting = null;
    dialog.close();
    document.documentElement.classList.remove('is-drawing');
    done?.(result);
}

/** Load the drawing page now, unseen: it then opens at once, and still opens when the internet has gone. */
export function prepareSketch() {
    if (!navigator.connection?.saveData) build();
}

/**
 * @param {{title?: string, mode?: 'answer'|'marking', tools?: string[], paper?: string, strokes?: object[], picture?: string, draft?: string}} what
 *   picture: an address to draw on; draft: a name under which unfinished work is kept on this device
 * @returns {Promise<{picture?: string, width?: number, height?: number, strokes?: object[]|null, empty?: boolean}|null>}
 */
export async function openSketch(what) {
    if (waiting) return null;
    build();
    const back = [window.scrollX, window.scrollY];
    const from = document.activeElement;
    // An earlier try without internet left an empty frame: ask for the page again.
    if (!dialog.classList.contains('is-ready') && frame.dataset.tried) load();
    frame.dataset.tried = '1';
    dialog.querySelector('p').textContent = navigator.onLine || dialog.classList.contains('is-ready') ? 'Opening the drawing page…' : 'The drawing page needs internet the first time. You can use a photo of your paper.';
    document.documentElement.classList.add('is-drawing');
    dialog.showModal();
    const result = await new Promise((resolve) => {
        waiting = resolve;
        ready.then(() => {
            if (waiting !== resolve) return;
            frame.contentWindow.postMessage({ sketch: 'open', mode: 'answer', ...what }, location.origin);
            frame.focus();
        });
    });
    window.scrollTo({ left: back[0], top: back[1], behavior: 'instant' });
    from?.focus({ preventScroll: true });

    return result;
}

/** A photo of paper: small enough to send on a slow connection, the right way up. */
export async function shrinkPhoto(file) {
    const url = URL.createObjectURL(file);
    try {
        const img = new Image();
        img.src = url;
        await img.decode();
        for (const longest of [1600, 1200, 900]) {
            const k = Math.min(1, longest / Math.max(img.naturalWidth, img.naturalHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(img.naturalWidth * k));
            canvas.height = Math.max(1, Math.round(img.naturalHeight * k));
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            const picture = canvas.toDataURL('image/jpeg', 0.76);
            if (picture.length * 0.75 < 450 * 1024 || longest === 900) return { picture, kind: 'photo', strokes: null };
        }
        return null;
    } finally {
        URL.revokeObjectURL(url);
    }
}

export async function strokesOf(address) {
    const res = await fetch(address, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);

    return (await res.json()).strokes;
}
