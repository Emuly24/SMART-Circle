/* The writer: one box for each part, saved while you type, with a checklist that looks along. */
import { check, words } from './checks.js';
import { change, device, empty, fresh, load, merge } from './store.js';
import { forget, newKey, send, waitingFor } from '../outbox.js';

const root = document.getElementById('writer');
const G = JSON.parse(root.dataset.guide);
const $ = (s) => root.querySelector(s);
const boxes = new Map([...root.querySelectorAll('[data-part]')].map((p) => [p.dataset.part, p.querySelector('textarea')]));
const body = G.parts.filter((p) => p.body).map((p) => p.key);
let draft = fresh(G.kind);

const text = () => Object.fromEntries([...boxes].map(([k, b]) => [k, b.value]));
const label = (k) => G.parts.find((p) => p.key === k).label;
const tell = (words, bad = false) => { $('.js-told').textContent = words; $('.js-told').classList.toggle('is-bad', bad); };

/* ---------- Opening a draft ---------- */

const mark = (key, value) => history.replaceState(null, '', value === null ? location.pathname : `#${key}=${value}`);

function open(d) {
    draft = d;
    for (const [k, b] of boxes) { b.value = d.parts[k] ?? ''; grow(b); }
    const i = G.prompts.indexOf(d.prompt);
    $('.js-task').value = i >= 0 ? String(i) : '';
    task();
    look();
    mark('draft', d.edited ? d.uid : null);
}

function start() {
    const h = new URLSearchParams(location.hash.slice(1));
    const mine = Object.values(load().drafts).filter((d) => d.kind === G.kind && !empty(d)).sort((a, b) => b.edited - a.edited);
    const wanted = h.get('draft') && load().drafts[h.get('draft')];
    const d = h.has('task') ? { ...fresh(G.kind), prompt: G.prompts[Number(h.get('task'))] ?? '' } : wanted || (h.has('draft') ? fresh(G.kind) : mine[0] || fresh(G.kind));
    open(d);
    return !h.has('draft') || Boolean(wanted);
}

/* ---------- Saving: on the device at once, on the site a little later ---------- */

let timer = null;
const saved = (words) => { $('.js-saved').textContent = words; };

function keep() {
    const parts = Object.fromEntries(Object.entries(text()).filter(([, v]) => v.trim()));
    const title = (parts.title || parts.subject || (parts.greeting ?? '').split('\n')[0] || '').trim().slice(0, 150);
    draft = { ...draft, title, prompt: G.prompts[Number($('.js-task').value || NaN)] ?? '', parts, edited: Date.now() };
    const ok = change((all) => { all.drafts[draft.uid] = draft; });
    mark('draft', draft.uid);
    saved(ok ? (G.student ? 'Saved on this device' : 'Saved on this device only') : 'This browser cannot keep your words. Copy them before you leave.');
    clearTimeout(timer);
    if (G.student) timer = setTimeout(upload, 4000);
}

let uploading = Promise.resolve();
function upload() {
    clearTimeout(timer);
    uploading = uploading.then(async () => {
        const d = draft;
        if (!d.edited || d.edited <= d.sent || empty(d)) return;
        const r = await send('/english/writing/drafts', { ...d, device: device() }, { key: `draft:${d.uid}` });
        if (r.state === 'sent') {
            stored(d.uid, r.body, d.edited);
            saved('Saved ✓');
        } else saved(r.state === 'waiting' ? 'Saved on this device. It goes to your account when there is internet.' : r.body.error);
    }).catch(() => {});
    return uploading;
}
/** The site has the version of this time; it may have given it a name of its own. */
function stored(uid, { uid: now, rev }, edited) {
    change((all) => {
        const d = all.drafts[uid];
        if (!d) return;
        delete all.drafts[uid];
        all.drafts[now] = { ...d, uid: now, rev, sent: Math.max(d.sent, edited) };
    });
    if (draft.uid === uid) {
        draft = { ...draft, uid: now, rev, sent: Math.max(draft.sent, edited) };
        mark('draft', now);
    }
}
document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden' && G.student) upload(); });
document.addEventListener('outbox', ({ detail: { item, state, body: b } }) => {
    if (item.url === '/english/writing/drafts' && state === 'sent') { stored(item.data.uid, b, item.data.edited); saved('Saved ✓'); }
    if (item.url === '/english/writing/send' && item.data.uid === draft.uid) answered({ state, body: b });
});

/** What changed on another device since. Typing that has begun is never replaced. */
async function catchUp() {
    const res = await fetch('/english/writing/drafts', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    if (!res.ok || !(res.headers.get('Content-Type') || '').includes('json')) return;
    const { drafts: there, sent } = await res.json();
    change((all) => Object.assign(all, merge(all, there, device())));
    const wanted = new URLSearchParams(location.hash.slice(1)).get('draft');
    const now = load().drafts[wanted || draft.uid];
    if (now && now.edited !== draft.edited && !(draft.edited > draft.sent)) open(now);
    else if (now) draft = { ...draft, rev: now.rev, sent: now.sent };
    // A piece that this device believes to be on its way, but the site never took.
    if (draft.piece && !sent.some((p) => p.key === draft.piece) && !(await waitingFor(`piece:${draft.uid}`))) piece(null);
    const last = sent.find((p) => p.uid === draft.uid);
    if (last && !draft.piece) tell('');
    if (last) told(last);
    upload();
}

/* ---------- Typing ---------- */

function grow(b) {
    b.style.height = 'auto';
    b.style.height = `${b.scrollHeight + 4}px`;
}

let looking = null;
function look() {
    const t = text();
    const n = words(body.map((k) => t[k]).join('\n'));
    $('.js-count').textContent = n.toLocaleString('en');
    $('.js-bar').value = Math.min(n, G.min);
    const list = check(G, t);
    $('.js-checked').textContent = `${list.filter((c) => c.ok).length} of ${list.length}`;
    $('.js-checks').replaceChildren(...list.map((c) => {
        const li = document.createElement('li');
        li.className = c.ok === null ? 'is-open' : c.ok ? 'is-ok' : 'is-look';
        li.append(Object.assign(document.createElement('span'), { className: 'sr-only', textContent: c.ok === null ? 'Not yet to check: ' : c.ok ? 'Good: ' : 'Look again: ' }), c.label);
        if (c.tip) {
            const tip = document.createElement(c.part ? 'button' : 'span');
            tip.className = 'writer__tip';
            tip.textContent = c.tip;
            if (c.part) { tip.type = 'button'; tip.title = `Go to: ${label(c.part)}`; tip.addEventListener('click', () => boxes.get(c.part).focus()); }
            li.append(tip);
        }
        return li;
    }));
}

function typed(b) {
    grow(b);
    clearTimeout(looking);
    looking = setTimeout(() => { keep(); look(); }, 500);
}
for (const b of boxes.values()) b.addEventListener('input', () => typed(b));
window.addEventListener('pagehide', () => { if (looking) { clearTimeout(looking); keep(); } });

root.querySelectorAll('.js-start').forEach((s) => s.addEventListener('click', () => {
    const b = s.closest('[data-part]').querySelector('textarea');
    const words = fill(s.textContent);
    const before = b.value.slice(0, b.selectionEnd), after = b.value.slice(b.selectionEnd);
    const gap = before === '' || /\s$/.test(before) ? '' : ' ';
    b.value = before + gap + words + ' ' + after.trimStart();
    b.focus();
    b.selectionStart = b.selectionEnd = (before + gap + words + ' ').length;
    typed(b);
}));

function task() {
    const t = G.prompts[Number($('.js-task').value || NaN)];
    $('.js-task-text').hidden = !t;
    $('.js-task-text').textContent = t ?? '';
}
$('.js-task').addEventListener('change', () => { task(); if (!empty({ parts: text() })) keep(); });

/* ---------- The ready letter: the subject can change at any time ---------- */

const subject = $('.js-subject');
const wa = (s) => (G.whatsapp ? `${G.whatsapp}?text=${encodeURIComponent(`Hello. I have read a letter about SMART Circle, and I would like to help students with ${s}. Please send me my setup code.`)}` : '(ask the student who gave you this letter)');
function fill(t, s = subject?.value ?? '') {
    return t.replaceAll('{SUBJECT}', s.toUpperCase()).replaceAll('{subject}', s).replaceAll('{site}', G.site).replaceAll('{whatsapp}', wa(s));
}
if (subject) {
    let was = subject.value;
    const swap = (from, to) => {
        for (const b of boxes.values()) {
            const next = b.value.replaceAll(wa(from), wa(to)).replaceAll(from.toUpperCase(), to.toUpperCase()).replaceAll(from, to);
            if (next !== b.value) { b.value = next; typed(b); }
        }
    };
    subject.addEventListener('change', () => { swap(was, subject.value); was = subject.value; });
    $('.js-ready').addEventListener('click', () => {
        if (!empty({ parts: text() }) && !window.confirm('Replace what is written here with the ready letter?')) return;
        for (const [k, b] of boxes) { b.value = fill(G.ready[k] ?? ''); typed(b); }
        tell('Now put in the names, and write the paragraph “Why this teacher” in your own words.');
    });
    // An earlier draft: which subject does it name?
    addEventListener('draft-open', () => {
        const named = [...subject.options].map((o) => o.value).find((s) => (boxes.get('subject').value).includes(s.toUpperCase()));
        if (named) was = subject.value = named;
    });
}

/* ---------- On paper ---------- */

const paper = $('.js-paper');
const plain = () => [...boxes].map(([, b]) => b.value.trim()).filter(Boolean).join('\n\n');
$('.js-look').addEventListener('click', () => {
    $('.js-sheet').replaceChildren(...[...boxes].filter(([, b]) => b.value.trim()).map(([k, b]) => {
        const part = document.createElement('div');
        part.className = `sheet__part sheet__part--${k}`;
        b.value.trim().split(/\n\s*\n/).forEach((p) => part.append(Object.assign(document.createElement('p'), { innerText: p })));
        return part;
    }));
    if (!$('.js-sheet').childElementCount) { tell('Write something first.', true); return; }
    $('.js-whatsapp').href = `https://wa.me/?text=${encodeURIComponent(plain().slice(0, 6000))}`;
    paper.showModal();
});
$('.js-close').addEventListener('click', () => paper.close());
$('.js-print').addEventListener('click', () => window.print());
$('.js-copy').addEventListener('click', async (e) => {
    try { await navigator.clipboard.writeText(plain()); e.target.textContent = 'Copied ✓'; } catch { e.target.textContent = 'Select the words and copy them'; }
    setTimeout(() => { e.target.textContent = 'Copy the words'; }, 2500);
});

/* ---------- Drafts and sending ---------- */

$('.js-new').addEventListener('click', () => { if (looking) keep(); clearTimeout(looking); upload(); open(fresh(G.kind)); saved(''); tell(''); boxes.values().next().value.focus(); });
$('.js-delete').addEventListener('click', async () => {
    if (!draft.edited) return;
    if (!window.confirm('Delete this draft? This cannot be undone.')) return;
    clearTimeout(timer); clearTimeout(looking);
    await uploading;
    const d = draft;
    change((all) => { delete all.drafts[d.uid]; if (d.sent) all.gone.push(d.uid); });
    forget(`draft:${d.uid}`);
    if (G.student && d.sent) send('/english/writing/drafts/delete', { uid: d.uid }, { key: `draft:${d.uid}` });
    open(fresh(G.kind));
    saved('');
    tell('The draft is deleted.');
});

function piece(key) {
    draft = { ...draft, piece: key ?? undefined };
    change((all) => { if (all.drafts[draft.uid]) all.drafts[draft.uid].piece = draft.piece; });
}
function told(p) {
    const a = Object.assign(document.createElement('a'), { href: `/english/writing/sent/${p.id}`, textContent: p.marked ? 'Read what your teacher says' : 'See what you sent' });
    $('.js-told').replaceChildren(p.marked ? 'Your teacher answered. ' : 'Sent to your teacher. ', a);
    $('.js-told').classList.remove('is-bad');
}
function answered(r) {
    if (r.state === 'sent') told({ id: r.body.id, marked: false });
    else if (r.state === 'waiting') tell('Kept on this device. It goes to your teacher when there is internet.');
    else { piece(null); tell(r.body?.error ?? 'This could not be sent.', true); }
}
$('.js-send')?.addEventListener('click', async (e) => {
    clearTimeout(looking);
    keep();
    look();
    const open = check(G, text()).filter((c) => c.ok === false);
    if (open.length && !window.confirm(`The checklist still has ${open.length === 1 ? 'one point' : `${open.length} points`}: ${open.slice(0, 3).map((c) => c.label.toLowerCase()).join('; ')}. Send it now?`)) return;
    e.target.disabled = true;
    await upload();
    const key = newKey();
    piece(key);
    answered(await send('/english/writing/send', { key, uid: draft.uid, kind: G.kind, title: draft.title, prompt: draft.prompt, parts: draft.parts }, { key: `piece:${draft.uid}`, keep: true }));
    e.target.disabled = false;
});

$('.js-form').hidden = false;
$('.js-side').hidden = false;
$('.js-form').addEventListener('submit', (e) => e.preventDefault());
const found = start();
dispatchEvent(new Event('draft-open'));
if (G.student) catchUp().then(() => dispatchEvent(new Event('draft-open'))).catch(() => {});
else if (!found) tell('That draft is not on this device.');
window.addEventListener('hashchange', () => { if (new URLSearchParams(location.hash.slice(1)).get('draft') !== draft.uid) start(); });
