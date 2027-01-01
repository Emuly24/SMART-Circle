/*
 * SMART Circle as an app: starts the offline helper (/sw.js), says when there is no internet and what still waits to be sent,
 * offers to put the site on the home screen, and makes sure that one person's pages are never shown to the next.
 */
const PRIVATE = ['sc-pages-v1', 'sc-offline-v1'];
const user = document.querySelector('meta[name="user-ref"]')?.content ?? '';
const remember = (k, v) => { try { if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) { /* private mode */ } };
const recall = (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } };

if ('serviceWorker' in navigator && 'caches' in window) {
    // Somebody else's device copies: gone before anything of this person is kept.
    const practice = document.querySelector('.practice-bar') !== null; // the admin trying a role: nothing is kept or removed
    const ready = !practice && user !== '' && (recall('sc-user') ?? user) !== user
        ? Promise.all(PRIVATE.map((c) => caches.delete(c))).then(() => { remember('sc-offline-index', null); remember('sc-pages', null); })
        : Promise.resolve();
    ready.then(() => {
        if (practice) return navigator.serviceWorker.register('/sw.js');
        if (user !== '') remember('sc-user', user);
        // The names of the pages this device may keep, for the offline page.
        if (document.querySelector('meta[name="offline-copy"]') && navigator.onLine) {
            let list = [];
            try { list = JSON.parse(recall('sc-pages')) || []; } catch (e) { list = []; }
            const url = location.pathname + location.search;
            list = [{ url, title: document.title.replace(/ · SMART Circle$/, '') }, ...list.filter((p) => p.url !== url)].slice(0, 60);
            remember('sc-pages', JSON.stringify(list));
        }
        return navigator.serviceWorker.register('/sw.js');
    }).catch(() => { /* the site works without it */ });
}

// Messages to this device stop when its person logs out, or when somebody else signs in.
document.querySelectorAll('form[action="/logout"]').forEach((f) => f.addEventListener('submit', () => { if (recall('sc-push')) remember('sc-push', 'stop'); }));
const told = recall('sc-push');
if (told && 'serviceWorker' in navigator && (told === 'stop' || (user !== '' && told !== user && !document.querySelector('.practice-bar')))) {
    navigator.serviceWorker.getRegistration().then((r) => r?.pushManager?.getSubscription()).then((s) => s?.unsubscribe()).then(() => remember('sc-push', null)).catch(() => {});
}

// ----- No internet, and what waits -----
const strip = document.createElement('p');
strip.className = 'net-strip no-print';
strip.setAttribute('role', 'status');
strip.hidden = true;
document.body.append(strip);
let waiting = 0;
const show = () => {
    const things = waiting === 1 ? '1 thing waits' : `${waiting} things wait`;
    const text = !navigator.onLine
        ? `No internet. ${waiting > 0 ? `${things} on this device and will be sent when it is back.` : 'Saved and lately opened pages still open.'}`
        : (waiting > 0 ? `Pending: ${things} to be sent.` : '');
    if (strip.textContent !== text) strip.textContent = text;
    strip.hidden = text === '';
};
const count = () => (user !== '' && document.body.dataset.role === 'student'
    ? import('./outbox.js').then((o) => o.waiting()).then((n) => { waiting = n; }).catch(() => {}).then(show) : show());
addEventListener('online', show);
addEventListener('offline', show);
document.addEventListener('outbox', count);
count();

// ----- On the home screen -----
const offer = document.querySelector('.install-app');
const inApp = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
if (offer && !inApp) {
    let prompt = null;
    addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); prompt = e; offer.hidden = false; });
    addEventListener('appinstalled', () => { offer.hidden = true; });
    const iPhone = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    if (iPhone) offer.hidden = false;
    offer.querySelector('button').addEventListener('click', () => {
        if (prompt) { prompt.prompt(); prompt = null; offer.hidden = true; } else { offer.querySelector('span').hidden = false; }
    });
}
