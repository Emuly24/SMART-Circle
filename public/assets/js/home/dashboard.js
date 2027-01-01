/* The dashboard's cards: recently used ones first, and each can be pinned, moved or hidden. Works on top of plain links. */
import { WHY, move, order, recent, toggle } from './cards.js';
import { cards, forget, load, save } from './store.js';

const grid = document.querySelector('[data-cards]');
const still = () => document.documentElement.dataset.motion === 'reduce' || matchMedia('(prefers-reduced-motion: reduce)').matches;
const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; return n; };

if (grid) {
    const byId = new Map();
    for (const link of [...grid.querySelectorAll(':scope > a[href^="/"]')]) {
        const id = link.getAttribute('href');
        const title = (link.querySelector('h2, strong')?.textContent ?? id).trim();
        const box = el('div', 'home-card');
        link.before(box);
        box.append(link);
        byId.set(id, { id, title, box, link });
    }
    const usual = [...byId.keys()];
    cards(usual);
    let state = load();
    const say = el('p', 'sr-only');
    say.setAttribute('role', 'status');
    grid.after(say);

    // ----- The small menu on each card -----
    const button = (text, run) => { const b = el('button', 'home-menu__do', text); b.type = 'button'; b.addEventListener('click', run); return b; };
    const closeAll = (but) => grid.querySelectorAll('.home-menu[open]').forEach((m) => { if (m !== but) m.open = false; });
    const fill = (card, why) => {
        const { id, title, box } = card;
        let menu = box.querySelector('.home-menu');
        if (!menu) {
            menu = el('details', 'home-menu');
            const open = el('summary', '', '⋯');
            open.setAttribute('aria-label', `${title}: why is this here, pin, move or hide`);
            open.title = 'Why is this here?';
            menu.append(open, el('div', 'home-menu__panel'));
            menu.addEventListener('toggle', () => { if (menu.open) closeAll(menu); });
            box.append(menu);
        }
        const pinned = state.pins.includes(id);
        const at = state.pins.filter((p) => byId.has(p)).indexOf(id);
        const last = state.pins.filter((p) => byId.has(p)).length - 1;
        const panel = menu.querySelector('.home-menu__panel');
        panel.replaceChildren(el('p', 'home-menu__why', `Why is this here? ${WHY[why]}`));
        panel.append(button(pinned ? 'Unpin' : 'Pin to the top', () => act(() => toggle(state, 'pins', id), `${title}: ${pinned ? 'not pinned any more' : 'pinned'}`, id)));
        if (pinned && at > 0) panel.append(button('Move up', () => act(() => step(id, -1), `${title}: moved up`, id)));
        if (pinned && at < last) panel.append(button('Move down', () => act(() => step(id, 1), `${title}: moved down`, id)));
        panel.append(button('Hide', () => act(() => toggle(state, 'hide', id), `${title}: hidden. You can show it again below the cards.`)));
        box.classList.toggle('is-pinned', pinned);
        box.draggable = pinned;
    };
    // Cards that this person does not have now (switched off) keep their pin, so a step jumps over them.
    const step = (id, by) => { const mine = state.pins.filter((p) => byId.has(p)); move(state, id, mine[mine.indexOf(id) + by]); };

    // ----- Below the cards: what is hidden, and starting again -----
    const foot = el('div', 'home-foot');
    grid.after(foot);
    const drawFoot = () => {
        foot.replaceChildren();
        const hidden = state.hide.filter((id) => byId.has(id));
        if (hidden.length > 0) {
            const d = el('details', 'home-hidden');
            d.append(el('summary', '', `Hidden cards (${hidden.length})`));
            for (const id of hidden) d.append(button(`Show ${byId.get(id).title}`, () => act(() => toggle(state, 'hide', id), `${byId.get(id).title}: shown again`, id)));
            foot.append(d);
        }
        if (hidden.length > 0 || state.pins.length > 0 || Object.keys(state.use).length > 0) {
            foot.append(button('Reset my cards', () => act(() => { forget(); state = load(); }, 'The cards are back in their usual order.')));
        }
    };

    // ----- Recently used -----
    let ribbon = null;
    const drawRibbon = (now) => {
        ribbon?.remove();
        const ids = recent(usual, state, now);
        if (ids.length < 2) { ribbon = null; return; }
        ribbon = el('nav', 'home-recent');
        ribbon.setAttribute('aria-label', 'Recently used');
        const first = byId.get(ids[0]);
        const jump = el('a', 'btn btn--small home-recent__jump', `Jump back in: ${first.title}`);
        jump.href = first.id;
        ribbon.append(el('span', 'home-recent__label', 'Recently used'), jump);
        for (const id of ids.slice(1)) { const a = el('a', 'chip home-recent__chip', byId.get(id).title); a.href = id; ribbon.append(a); }
        grid.before(ribbon);
        byId.forEach((c) => c.box.classList.toggle('is-latest', c.id === ids[0]));
    };

    // ----- Putting them in order: each card glides from where it was -----
    const arrange = (glide) => {
        const now = Date.now();
        const shown = order(usual, state, now);
        const before = new Map([...byId.values()].map((c) => [c.id, c.box.getBoundingClientRect()]));
        drawRibbon(now);
        byId.forEach((c) => { c.box.hidden = true; });
        for (const { id, why } of shown) { const c = byId.get(id); c.box.hidden = false; grid.append(c.box); fill(c, why); }
        drawFoot();
        if (!glide || still() || !Element.prototype.animate) return;
        for (const { id } of shown) {
            const c = byId.get(id);
            const a = before.get(id);
            const b = c.box.getBoundingClientRect();
            const dx = a.left - b.left;
            const dy = a.top - b.top;
            const near = (r) => r.bottom > -200 && r.top < innerHeight + 200;
            if (a.width > 0 && (dx !== 0 || dy !== 0) && (near(a) || near(b))) {
                c.box.animate([{ transform: `translate(${dx}px, ${dy}px)` }, { transform: 'none' }], { duration: 420, easing: 'cubic-bezier(.2, 1.15, .4, 1)' });
            }
        }
    };
    const act = (change, said, focus) => {
        change();
        save(state);
        arrange(true);
        say.textContent = said;
        const at = focus ? byId.get(focus) : null;
        closeAll(null);
        (at ? at.box.querySelector('summary') : foot.querySelector('summary, button'))?.focus({ preventScroll: !at });
    };

    // ----- Dragging a pinned card onto another pinned one (the menu does the same without dragging) -----
    let dragged = null;
    grid.addEventListener('dragstart', (e) => { dragged = [...byId.values()].find((c) => c.box === e.target.closest('.home-card') && c.box.draggable)?.id ?? null; });
    grid.addEventListener('dragover', (e) => { if (dragged && e.target.closest('.home-card.is-pinned')) e.preventDefault(); });
    grid.addEventListener('drop', (e) => {
        const box = e.target.closest('.home-card.is-pinned');
        const onto = [...byId.values()].find((c) => c.box === box)?.id;
        if (dragged && onto && dragged !== onto) { e.preventDefault(); const id = dragged; act(() => move(state, id, onto), `${byId.get(id).title}: moved`, id); }
        dragged = null;
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('.home-menu')) closeAll(null); });
    grid.addEventListener('keydown', (e) => {
        const menu = e.key === 'Escape' ? e.target.closest('.home-menu[open]') : null;
        if (menu) { menu.open = false; menu.querySelector('summary').focus(); }
    });

    arrange(true);
}
