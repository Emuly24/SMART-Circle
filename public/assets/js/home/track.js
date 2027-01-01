/* On every page but the dashboard: remembers, on this device only, which card this page belongs to. */
import { cardFor, note } from './cards.js';
import { cards, load, save } from './store.js';

const id = cardFor(location.pathname, cards());
if (id !== null) {
    save(note(load(), id, Date.now()));
    document.querySelector('main')?.addEventListener('submit', () => save(note(load(), id, Date.now(), true)));
}
