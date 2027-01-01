/* The front page of the writing studio: the drafts on this device and, for a student, on the site. Also the reasons beside an example. */
import { change, device, empty, load, merge, waiting } from './store.js';
import { send } from '../outbox.js';

const box = document.getElementById('writing-drafts');
if (box) {
    const kinds = JSON.parse(box.dataset.kinds);
    const student = box.dataset.student === '1';
    const show = () => {
        const list = Object.values(load().drafts).filter((d) => !empty(d) && kinds[d.kind]).sort((a, b) => b.edited - a.edited);
        box.hidden = list.length === 0;
        const ul = document.createElement('ul');
        ul.className = 'writing-list';
        for (const d of list) {
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = `/english/writing/${d.kind}/write#draft=${d.uid}`;
            a.append(Object.assign(document.createElement('strong'), { textContent: d.title || kinds[d.kind] }));
            const about = Object.assign(document.createElement('span'), { className: 'muted', textContent: `${kinds[d.kind]} · ${new Date(d.edited).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })}` });
            li.append(a, ' ', about);
            if (student && waiting(d)) li.append(' ', Object.assign(document.createElement('span'), { className: 'chip chip--open', textContent: 'Only on this device' }));
            ul.append(li);
        }
        box.replaceChildren(Object.assign(document.createElement('h2'), { className: 'h3', textContent: 'Go on with your drafts' }), ul);
    };
    show();
    if (student) catchUp().then(show).catch(() => {});
}

/** Joins the two lists, and sends what the site does not have. */
async function catchUp() {
    const res = await fetch('/english/writing/drafts', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    if (!res.ok || !(res.headers.get('Content-Type') || '').includes('json')) return;
    const there = (await res.json()).drafts;
    change((all) => Object.assign(all, merge(all, there, device())));
    for (const uid of load().gone) send('/english/writing/drafts/delete', { uid }, { key: `draft:${uid}` });
    for (const d of Object.values(load().drafts).filter((x) => waiting(x) && !empty(x))) {
        const r = await send('/english/writing/drafts', { ...d, device: device() }, { key: `draft:${d.uid}` });
        if (r.state === 'sent') {
            change((all) => {
                const now = all.drafts[d.uid];
                if (!now) return;
                delete all.drafts[d.uid];
                all.drafts[r.body.uid] = { ...now, uid: r.body.uid, rev: r.body.rev, sent: d.edited };
            });
        }
    }
}

const why = document.querySelector('.js-why');
if (why) {
    why.hidden = false;
    why.addEventListener('click', () => {
        const off = document.getElementById('model').classList.toggle('is-plain');
        why.setAttribute('aria-pressed', String(!off));
        why.textContent = off ? 'Show the reasons' : 'Hide the reasons';
    });
}
