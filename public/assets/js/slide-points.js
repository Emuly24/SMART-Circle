/** The points of a slide, in the order they appear: list items, steps of a calculation, and everything else whole. */
export function pointsOf(root) {
    return [...root.children].filter((el, i) => !(i === 0 && el.tagName === 'H2')).flatMap((el) => (
        el.matches('ul, ol, .note-calc') ? [...el.children] : [el]
    ));
}

/** The same as pieces of HTML for the lesson board; the first has the title. List items keep their numbers. */
export function pointsHtml(html) {
    const box = document.createElement('div');
    box.innerHTML = new DOMParser().parseFromString(html, 'text/html').body.innerHTML;
    const title = box.firstElementChild?.tagName === 'H2' ? box.firstElementChild.outerHTML : '';
    let number = 0;
    let list = null;
    const out = pointsOf(box).map((el) => {
        const parent = el.parentElement;
        if (parent === box) return el.outerHTML;
        const shell = parent.cloneNode(false);
        if (parent.tagName === 'OL') {
            if (parent !== list) number = parent.start;
            else number += 1;
            if (el.hasAttribute('value')) number = el.value;
            shell.setAttribute('start', String(number));
        }
        list = parent;
        shell.append(el.cloneNode(true));
        return shell.outerHTML;
    });

    return out.length === 0 ? [title] : [title + out[0], ...out.slice(1).map((p) => `<div class="board-point">${p}</div>`)];
}
