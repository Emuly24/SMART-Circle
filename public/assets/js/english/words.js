/* The word lists: remembers on this device what has been read, reads words aloud, and offers the playground. */
import { change, due, has, ids, LATER_MS, load, mark, unpack } from './store.js';

const READ_MS = 4000;
const page = document.querySelector('[data-english]');

// The list of topics: how much of each this device has read.
document.querySelectorAll('[data-english-topic]').forEach((card) => {
    const n = ids(unpack(load(card.dataset.englishTopic).read)).length;
    const label = card.querySelector('.js-read-count');
    if (n > 0 && label) { label.textContent = `${n.toLocaleString('en')} read`; label.hidden = false; }
});

if (page) {
    const topic = page.dataset.english;
    const many = page.dataset.many;
    const total = page.querySelector('.js-read-total');
    const card = document.querySelector('.js-practise-card');

    const offer = () => {
        const s = load(topic);
        const show = due(s);
        if (show && card.hidden) {
            card.querySelector('.js-practise-words').textContent = `You have read ${s.since} ${many} since you last practised. A few questions now will help you remember them.`;
        }
        card.hidden = !show;
    };
    const count = () => {
        const n = ids(unpack(load(topic).read)).length;
        total.hidden = n === 0;
        total.textContent = n === 0 ? '' : `You have read ${n.toLocaleString('en')} here. This is remembered on this device only.`;
    };
    const show = (word, on) => {
        word.classList.toggle('is-read', on);
        word.querySelector('.js-read-label').textContent = on ? '(read)' : '';
        const b = word.querySelector('.js-know');
        b.setAttribute('aria-pressed', String(on));
        b.textContent = on ? 'Read ✓' : 'I know this';
    };
    const set = (word, on) => { mark(topic, Number(word.dataset.word), on); show(word, on); count(); offer(); };

    const bytes = unpack(load(topic).read);
    const canSay = 'speechSynthesis' in window;
    page.querySelectorAll('.word').forEach((word) => {
        show(word, has(bytes, Number(word.dataset.word)));
        const know = word.querySelector('.js-know');
        know.hidden = false;
        know.addEventListener('click', () => set(word, know.getAttribute('aria-pressed') !== 'true'));
        const say = word.querySelector('.js-say');
        say.hidden = !canSay;
        say.addEventListener('click', () => {
            const u = new SpeechSynthesisUtterance(say.dataset.say.replaceAll('**', ''));
            u.lang = 'en-GB';
            u.rate = .9;
            speechSynthesis.cancel();
            speechSynthesis.speak(u);
        });
        // Read: open for a few seconds while the page is in front.
        let timer = 0;
        word.addEventListener('toggle', () => {
            clearTimeout(timer);
            if (word.open && !word.classList.contains('is-read')) {
                timer = setTimeout(() => { if (word.open && !document.hidden) set(word, true); }, READ_MS);
            }
        });
    });
    count();
    offer();
    setInterval(offer, 60000);
    card.querySelector('.js-practise-later').addEventListener('click', () => { change(topic, (s) => { s.later = Date.now() + LATER_MS; }); offer(); });
    // A link to one word opens it.
    if (/^#w\d+$/.test(location.hash)) document.querySelector(location.hash)?.setAttribute('open', '');
}
