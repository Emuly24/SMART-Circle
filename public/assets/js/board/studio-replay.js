/**
 * The Replay tab of the studio: parts saved on this device, uploading them to the site, and playing them back.
 */
import { decodeLesson, deleteLocal, listLocal, loadLocal, saveLocal } from './lesson-file.js';
import { uploadLesson } from './lesson-upload.js';
import { formatTime, LessonPlayer } from './player.js';
import { $, $$, ask, el, formatBytes, say } from './studio-ui.js';

let player = null;
let exportUrl = null;
const AUTOSAVE = '-autosave';

export const replay = {
    refit() {
        player?.refit();
    },
    pause() {
        player?.pause();
    },
};

/**
 * @param {string|null} busy the part being recorded now, whose safety copy is not a leftover
 */
export async function refreshLibrary(busy = null) {
    const all = await listLocal();
    await showUnfinished(all.filter((i) => i.id.endsWith(AUTOSAVE) && i.id !== busy + AUTOSAVE));
    const items = all.filter((i) => !i.id.endsWith(AUTOSAVE));
    const list = $('#library');
    list.replaceChildren(...items.map((item) => {
        const li = document.createElement('li');
        const open = document.createElement('button');
        open.type = 'button';
        open.className = 'library__item';
        open.textContent = `${item.title} · ${formatBytes(item.size)}`;
        open.addEventListener('click', async () => openLesson(await loadLocal(item.id), `${item.id}.scl`));
        const del = document.createElement('button');
        del.type = 'button';
        del.className = 'library__delete';
        del.setAttribute('aria-label', `Delete ${item.title}`);
        del.textContent = '✕';
        del.addEventListener('click', async () => {
            if (await ask('Delete this part?', `“${item.title}” will be deleted from this device. A copy on the site stays.`, [{ label: 'Delete it', value: true }, { label: 'Keep it', value: false, look: 'btn--ghost' }])) {
                await deleteLocal(item.id);
                refreshLibrary();
            }
        });
        const up = document.createElement('button');
        up.type = 'button';
        up.className = 'library__upload-btn';
        const uploadedId = uploadedLessonId(item.id);
        up.textContent = uploadedId ? '✓ On site' : '⬆ Upload';
        up.setAttribute('aria-label', `Upload ${item.title} to the site`);
        up.addEventListener('click', () => uploadItem(item, up));
        li.append(open, up, del);
        return li;
    }));
    $('#library-empty').hidden = items.length > 0;
}

/** A recording that was cut off (the tab closed, the battery died) can be kept as a part, or deleted. */
async function showUnfinished(items) {
    const box = $('#library-found');
    box.hidden = items.length === 0;
    box.replaceChildren(...items.map((item) => {
        const card = el('div', 'library__card');
        card.append(el('p', '', `A recording from ${new Date(item.savedAt).toLocaleString()} was not finished. It is safe here (${formatBytes(item.size)}).`));
        const keep = el('button', 'btn btn--small', 'Keep it as a part');
        const drop = el('button', 'btn btn--small btn--ghost', 'Delete');
        keep.type = drop.type = 'button';
        keep.addEventListener('click', async () => {
            await saveLocal(item.id.slice(0, -AUTOSAVE.length), `Recovered part, ${new Date(item.savedAt).toLocaleString()}`, await loadLocal(item.id));
            await deleteLocal(item.id);
            refreshLibrary();
        });
        drop.addEventListener('click', async () => {
            if (!await ask('Delete the unfinished recording?', 'It cannot be brought back.', [{ label: 'Delete it', value: true }, { label: 'Keep it', value: false, look: 'btn--ghost' }])) return;
            await deleteLocal(item.id);
            refreshLibrary();
        });
        card.append(keep, drop);
        return card;
    }));
}

function uploadedLessonId(localId) {
    try {
        return localStorage.getItem(`sc-uploaded-${localId}`);
    } catch {
        return null;
    }
}

let uploading = false;
async function uploadItem(item, button) {
    if (uploading) return;
    const note = $('#upload-status');
    const existing = uploadedLessonId(item.id);
    if (existing) {
        window.location.href = `/studio/lessons/${existing}`;
        return;
    }
    uploading = true;
    button.disabled = true;
    note.hidden = false;
    try {
        const blob = await loadLocal(item.id);
        const lessonId = await uploadLesson(blob, {
            clientKey: item.id,
            title: item.title,
            onProgress: (sent, total, msg) => {
                const pct = total ? Math.round((sent / total) * 100) : 0;
                note.textContent = `Uploading "${item.title}": ${pct}% ${msg || ''}`;
                button.textContent = `${pct}%`;
            },
        });
        try {
            localStorage.setItem(`sc-uploaded-${item.id}`, String(lessonId));
        } catch {
            // Private mode: the site still has the lesson.
        }
        note.textContent = 'Uploaded. Add the real-life sections and publish it on the lesson page.';
        button.textContent = '✓ On site';
        say('Lesson uploaded to the site');
        const link = document.createElement('a');
        link.href = `/studio/lessons/${lessonId}`;
        link.className = 'library__link';
        link.textContent = 'Open lesson details →';
        note.append(' ', link);
    } catch (err) {
        console.error(err);
        note.textContent = err.message || 'Upload failed. Your lesson is still saved on this device.';
        button.textContent = '⬆ Retry';
    } finally {
        uploading = false;
        button.disabled = false;
    }
}

$('#import').addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    if (file) await openLesson(file, file.name);
    e.target.value = '';
});

export async function openLesson(blob, filename) {
    try {
        const { lesson, audio } = await decodeLesson(blob);
        player?.destroy();
        player = new LessonPlayer($('#replay'), lesson, audio);
        player.onTick = (t, playing) => {
            $('#play-time').textContent = `${formatTime(t)} / ${formatTime(player.duration)}`;
            $('#seek').value = player.duration ? String(Math.round((t / player.duration) * 1000)) : '0';
            $('#play').textContent = playing ? '❚❚' : '▶';
            $('#play').setAttribute('aria-label', playing ? 'Pause' : 'Play');
        };
        player.onTick(0, false);
        $('#play').disabled = false;
        $('#seek').disabled = false;

        if (exportUrl) URL.revokeObjectURL(exportUrl);
        exportUrl = URL.createObjectURL(blob);
        const link = $('#export');
        link.href = exportUrl;
        link.download = filename.endsWith('.scl') ? filename : `${filename}.scl`;
        link.hidden = false;

        const strokes = lesson.events.filter((ev) => ev.type === 'stroke').length;
        $('#player-info').textContent = `${lesson.title || 'Lesson'} · ${formatTime(lesson.durationMs)} · ${strokes} strokes · ${audio ? `voice ${audio.type.split(';')[0] || 'audio'}` : 'no voice'} · ${formatBytes(blob.size)}`;
        say('Lesson loaded');
    } catch (err) {
        console.error(err);
        say(err.message || 'Could not open that lesson');
    }
}

$('#play').addEventListener('click', async () => {
    if (!player) return;
    if (player.playing) {
        player.pause();
    } else {
        try {
            await player.play();
        } catch (err) {
            console.error(err);
            say(`This device cannot play this recording's audio (${err.message || err.name})`);
        }
    }
});
$('#seek').addEventListener('input', (e) => {
    if (player) player.seek((Number(e.target.value) / 1000) * player.duration);
});
$$('[data-rate]').forEach((btn) => btn.addEventListener('click', () => {
    player?.setRate(Number(btn.dataset.rate));
    $$('[data-rate]').forEach((b) => b.classList.toggle('is-active', b === btn));
}));
