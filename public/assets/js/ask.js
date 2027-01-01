/**
 * The "Ask about this" dialog, for a moment of a lesson or a part of written notes. A question goes to the discussion on
 * that page with the words it is about; without internet it waits in the outbox.
 */
import { newKey, send } from '/assets/js/outbox.js';
import { openSketch, shrinkPhoto } from '/assets/js/sketchpad.js';

const dialog = document.querySelector('#ask-dialog');
const $ = (id) => dialog.querySelector(id);

let about = null;
let closed = () => {};
let key = null;
let drawing = null;

function showDrawing(d) {
    drawing = d;
    $('#ask-drawing-open').hidden = $('#ask-drawing-remove').hidden = !d;
    if (d) $('#ask-drawing-open img').src = d.picture;
    if ($('#ask-draw')) $('#ask-draw').textContent = !d ? 'Add a drawing' : d.strokes ? 'Change the drawing' : 'Draw on it';
}

/**
 * @param {{where: string, quote?: string, section?: string, block?: number, time_ms?: number, onClose?: (sent: boolean) => void}} what
 */
export function askAbout({ where, onClose = () => {}, ...what }) {
    if (!dialog) return;
    about = what;
    closed = onClose;
    key = newKey();
    showDrawing(null);
    $('#ask-where').textContent = where;
    $('#ask-quote').textContent = what.quote || '';
    $('#ask-quote').hidden = !what.quote;
    $('#ask-error').hidden = true;
    dialog.showModal();
    $('#ask-body').focus();
}

/** A short message that goes away by itself. */
export function toast(text, link = null) {
    document.querySelector('.toast')?.remove();
    const p = document.createElement('p');
    p.className = 'toast';
    p.setAttribute('role', 'status');
    p.append(text);
    if (link) {
        const a = document.createElement('a');
        a.href = link;
        a.textContent = 'See it';
        p.append(' ', a);
    }
    (document.fullscreenElement || document.body).append(p);
    setTimeout(() => p.remove(), 7000);
}

if (dialog) {
    const again = $('#ask-again');
    again?.addEventListener('change', () => { $('#ask-struggle').hidden = !again.checked; });
    const draw = async () => {
        const title = 'A drawing for your question';
        const tools = ['highlighter', 'text', 'lines', 'shapes', 'objects', 'tidy'];
        const done = await openSketch(drawing && !drawing.strokes ? { title, tools, picture: drawing.picture } : { title, tools, strokes: drawing?.strokes || [] });
        if (done) showDrawing({ picture: done.picture, strokes: done.strokes, kind: 'drawing' });
    };
    $('#ask-draw')?.addEventListener('click', draw);
    $('#ask-drawing-open').addEventListener('click', () => { if ($('#ask-draw')) draw(); });
    $('#ask-drawing-remove').addEventListener('click', () => showDrawing(null));
    $('#ask-photo').addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        e.target.value = '';
        if (!file) return;
        try {
            showDrawing(await shrinkPhoto(file));
        } catch {
            $('#ask-error').textContent = 'That file could not be opened as a picture. Please use a photo (JPG or PNG).';
            $('#ask-error').hidden = false;
        }
    });
    $('#ask-cancel').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        closed(false);
        closed = () => {};
    });
    $('#ask-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const body = $('#ask-body').value.trim();
        const fail = (text) => {
            $('#ask-error').textContent = text;
            $('#ask-error').hidden = false;
        };
        if (body.length < 2) {
            fail('Write your question first.');
            return;
        }
        const button = $('#ask-send');
        button.disabled = true;
        try {
            const r = await send('/ask', {
                place: dialog.dataset.place, id: Number(dialog.dataset.id), body, key, ...about,
                ...(drawing ? { drawing } : {}),
                ...(again?.checked ? { again: true, struggle_type: $('#ask-struggle-type').value } : {}),
            }, { key, keep: drawing !== null });
            if (r.state === 'refused') {
                fail(r.body?.error || 'This could not be sent. Please try again.');
                return;
            }
            const { onSent } = askAbout;
            $('#ask-body').value = '';
            if (again) {
                again.checked = false;
                $('#ask-struggle').hidden = true;
            }
            dialog.close();
            if (r.state === 'waiting') toast('Saved on this device. Your question is sent when you have internet again.');
            else toast(`Your question is sent${r.body?.requested ? ', and the tutor knows you would like this topic explained again' : ''}. You will be told when someone answers.`);
            onSent?.({ ...about, body, waiting: r.state === 'waiting' });
        } finally {
            button.disabled = false;
        }
    });
    document.addEventListener('outbox', (e) => {
        if (e.detail.item.url === '/ask') {
            toast(e.detail.state === 'sent' ? 'Your waiting question has been sent.' : `A question that was waiting could not be sent: ${e.detail.body?.error || ''} It was: “${e.detail.item.data.body}”`);
        }
    });
}
