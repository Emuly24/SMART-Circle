// Notes editor: drag parts into a new order (one request saves all of it), and "Add here" between two parts.
// The ↑ and ↓ buttons do the same without dragging.
(() => {
    const list = document.querySelector('.note-blocks');
    const form = document.getElementById('note-order');
    const add = document.getElementById('add');
    if (!list || !form) return;
    const status = document.querySelector('[data-order-status]');
    const blocks = () => [...list.querySelectorAll(':scope > [data-block]')];
    const ids = () => blocks().map((b) => b.dataset.block);

    /* ---------- Add here ---------- */
    const home = document.createComment('add');
    if (add) {
        (list.contains(add) ? form : add).before(home);
        document.addEventListener('click', (e) => {
            const link = e.target.closest('[data-add-after]');
            if (!link) return;
            const typed = [...add.querySelectorAll('textarea, input[type="text"]')].some((f) => f.value.trim() !== '');
            e.preventDefault();
            const after = link.dataset.addAfter;
            const gap = after === '' ? null : list.querySelector(`[data-gap="${after}"]`);
            list.querySelectorAll('.note-insert').forEach((p) => { p.hidden = false; });
            if (gap) {
                gap.querySelector('.note-insert')?.setAttribute('hidden', '');
                gap.append(add);
            } else {
                home.after(add);
            }
            add.querySelectorAll('input[name="after"]').forEach((i) => { i.value = after; });
            add.querySelector('.js-drawpad-open')?.setAttribute('data-after', after);
            const where = add.querySelector('[data-add-where]');
            where.hidden = !gap;
            where.firstChild.textContent = after === '0' ? 'Adding before the first part. ' : 'Adding here, between two parts. ';
            add.scrollIntoView({ block: 'nearest' });
            if (!typed) add.querySelector('textarea').focus({ preventScroll: true });
        });
    }

    /* ---------- Dragging ---------- */
    let drag = null;
    const save = async (before) => {
        const data = new FormData(form);
        ids().forEach((id) => data.append('ids[]', id));
        status.textContent = 'Saving the new order…';
        try {
            const answer = await fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } });
            const result = await answer.json();
            if (result.error) throw new Error(result.error);
            // The "Add here" links and part numbers belong to places, so show the page as it is now.
            location.reload();
        } catch (e) {
            before.forEach((b) => list.append(b));
            status.textContent = e instanceof SyntaxError || e instanceof TypeError ? 'The new order was not saved. Check your connection and try again.' : e.message;
        }
    };
    const place = () => {
        const { block, y } = drag;
        const next = blocks().find((b) => {
            const r = b.getBoundingClientRect();
            return b !== block && y < r.top + r.height / 2;
        });
        if (next) next.before(block); else list.append(block);
    };
    // Near the top or bottom of the screen the page moves along, also when the finger stays still.
    const roll = () => {
        if (!drag) return;
        const step = drag.y < 100 ? -9 : drag.y > innerHeight - 70 ? 9 : 0;
        if (step !== 0) { scrollBy(0, step); place(); }
        requestAnimationFrame(roll);
    };
    list.querySelectorAll('.js-grip').forEach((grip) => {
        grip.hidden = false;
        grip.addEventListener('pointerdown', (e) => {
            if (e.button !== 0 || drag) return;
            e.preventDefault();
            const block = grip.closest('[data-block]');
            const top = block.getBoundingClientRect().top;
            drag = { block, all: [...list.children], from: ids().join(), pointer: e.pointerId, y: e.clientY };
            // Parts fold to one line each while you drag; keep this one under the finger.
            list.classList.add('is-sorting');
            block.classList.add('is-dragged');
            scrollBy(0, block.getBoundingClientRect().top - top);
            requestAnimationFrame(roll);
        });
    });
    // On the document, because moving a part in the page lets go of a pointer that is held by its grip.
    document.addEventListener('pointermove', (e) => {
        if (!drag || e.pointerId !== drag.pointer) return;
        drag.y = e.clientY;
        place();
    });
    const end = (e) => {
        if (!drag || e.pointerId !== drag.pointer) return;
        const { block, all, from } = drag;
        drag = null;
        list.classList.remove('is-sorting');
        block.classList.remove('is-dragged');
        if (e.type === 'pointerup' && ids().join() !== from) save(all);
        else all.forEach((b) => list.append(b));
        block.scrollIntoView({ block: 'nearest' });
    };
    document.addEventListener('pointerup', end);
    document.addEventListener('pointercancel', end);
})();
