/**
 * Written notes: choose a paragraph, picture or table (or some words), and ask about exactly that.
 */
import { askAbout } from '/assets/js/ask.js';

const BLOCKS = 'h2, h3, h4, p:not(.watch-this), li, table, figure, blockquote, pre, .note-callout, .note-formula';
const reader = document.querySelector('.reader');
const tidy = (text) => text.replace(/\s+/g, ' ').trim();

if (reader && document.querySelector('#ask-dialog')) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn--small ask-float';
    button.textContent = 'Ask about this';
    button.hidden = true;
    document.body.append(button);
    let chosen = null;

    const part = (node) => (node.nodeType === 1 ? node : node.parentElement)?.closest('[data-ask-block], .note-figure[id^="block-"]');
    const section = (el, box) => {
        // The nearest heading above, so the tutor knows where this is.
        const heads = [...box.querySelectorAll('h2, h3, h4')].filter((h) => h === el || h.contains(el) || h.compareDocumentPosition(el) & Node.DOCUMENT_POSITION_FOLLOWING);
        return tidy(heads.pop()?.textContent || document.querySelector('h1').textContent);
    };
    const quoteOf = (el) => tidy(el.matches('figure') ? el.querySelector('figcaption')?.textContent || el.querySelector('img')?.alt || 'Picture'
        : el.matches('table') ? el.caption?.textContent || el.textContent : el.textContent);

    const place = (rect) => {
        button.hidden = false;
        button.style.left = `${Math.max(8, Math.min(window.innerWidth - button.offsetWidth - 8, rect.right - button.offsetWidth)) + window.scrollX}px`;
        button.style.top = `${rect.bottom + 6 + window.scrollY}px`;
    };
    const clear = () => {
        document.querySelectorAll('.is-asked').forEach((el) => el.classList.remove('is-asked'));
        button.hidden = true;
        chosen = null;
    };
    const choose = (el, box, quote = quoteOf(el), rect = el.getBoundingClientRect(), mark = true) => {
        clear();
        chosen = { quote, section: section(el, box), block: Number(box.dataset.askBlock || box.id.replace('block-', '')) };
        if (mark) el.classList.add('is-asked');
        place(rect);
    };

    reader.addEventListener('click', (e) => {
        const box = part(e.target);
        if (!box || e.target.closest('a, button, input, summary, label')) {
            if (!e.target.closest('.ask-float')) clear();
            return;
        }
        if (String(window.getSelection())) return;
        const el = box.matches('figure') ? box : e.target.closest(BLOCKS);
        if (!el || el.classList.contains('is-asked')) clear();
        else choose(el, box);
    });
    // Some words were selected: ask about those.
    document.addEventListener('selectionchange', () => {
        const sel = window.getSelection();
        if (!sel.rangeCount || sel.isCollapsed) return;
        const box = part(sel.anchorNode);
        const text = tidy(String(sel));
        if (box && reader.contains(box) && text.length > 1) choose(sel.anchorNode.parentElement, box, text, sel.getRangeAt(0).getBoundingClientRect(), false);
    });
    // Keyboard and screen readers: each heading has its own button.
    reader.querySelectorAll('[data-ask-block] :is(h2, h3)').forEach((h) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'ask-head';
        b.title = 'Ask about this part';
        b.setAttribute('aria-label', `Ask about “${tidy(h.textContent)}”`);
        b.addEventListener('click', () => {
            choose(h, part(h), tidy(h.textContent));
            button.click();
        });
        h.append(b);
    });
    button.addEventListener('click', () => {
        if (!chosen) return;
        const what = chosen;
        clear();
        window.getSelection().removeAllRanges();
        askAbout({ where: what.section, ...what });
    });
}
