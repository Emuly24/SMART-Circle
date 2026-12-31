/** Small helpers shared by the board studio's modules: elements, messages, questions and menus. */

export const $ = (sel) => document.querySelector(sel);
export const $$ = (sel) => Array.from(document.querySelectorAll(sel));

export const say = (text) => { $('#status').textContent = text; };

export function el(tag, cls = '', text = '') {
    const node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text) node.textContent = text;
    return node;
}

export function openDialog(dialog) {
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', '');     // old tablets: shown, only not modal
}

export function closeDialog(dialog) {
    if (typeof dialog.close === 'function') dialog.close();
    else dialog.removeAttribute('open');
}

/**
 * A question with clear answers. Resolves with the value of the button, or null when it is closed.
 * @param {string} title
 * @param {string} text
 * @param {{label: string, value: any, look?: string}[]} answers the first one is the suggestion
 */
export function ask(title, text, answers) {
    const dialog = $('#ask-dialog');
    $('#ask-title').textContent = title;
    $('#ask-text').textContent = text;
    return new Promise((resolve) => {
        const done = (value) => {
            dialog.removeEventListener('cancel', cancelled);
            closeDialog(dialog);
            resolve(value);
        };
        const cancelled = (e) => {
            e.preventDefault();
            done(null);
        };
        dialog.addEventListener('cancel', cancelled);
        $('#ask-actions').replaceChildren(...answers.map((a) => {
            const b = el('button', `btn ${a.look || ''}`, a.label);
            b.type = 'button';
            b.addEventListener('click', () => done(a.value));
            return b;
        }));
        openDialog(dialog);
    });
}

/** Menus of the toolbar: one open at a time; a choice, a tap outside or Escape closes it. */
export function setUpMenus() {
    const menus = $$('details.menu');
    const closeAll = (but = null) => menus.forEach((m) => { if (m !== but) m.open = false; });
    menus.forEach((menu) => {
        menu.addEventListener('toggle', () => {
            if (!menu.open) return;
            closeAll(menu);
            // Keep the list on the screen, wherever its button ended up.
            const list = menu.querySelector('.menu__list');
            list.style.left = '0px';
            const { left, right } = list.getBoundingClientRect();
            list.style.left = `${Math.max(12 - left, Math.min(0, window.innerWidth - 12 - right))}px`;
        });
        menu.querySelectorAll('button').forEach((b) => b.addEventListener('click', () => { menu.open = false; }));
    });
    document.addEventListener('pointerdown', (e) => {
        if (!e.target.closest('details.menu')) closeAll();
    }, true);
    document.addEventListener('keydown', (e) => {
        const open = menus.find((m) => m.open);
        if (e.key === 'Escape' && open) {
            open.open = false;
            open.querySelector('summary').focus();
        }
    });
}

/** A yes/no choice kept on this device. */
export function setting(name, box, onChange = () => {}) {
    const key = `sc-board-${name}`;
    try {
        const saved = localStorage.getItem(key);
        if (saved !== null) box.checked = saved === '1';
    } catch {
        // Private mode: the choice lasts until the page closes.
    }
    onChange(box.checked);
    box.addEventListener('change', () => {
        try {
            localStorage.setItem(key, box.checked ? '1' : '0');
        } catch {
            // As above.
        }
        onChange(box.checked);
    });
}

export function formatBytes(bytes) {
    if (bytes < 1024) return `${Math.round(bytes)} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export async function getJson(url) {
    const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    return res.json();
}
