/*
 * SMART Circle on a device with little or no internet.
 *
 * Four stores, each with its own rule:
 *   sc-shell    the offline page and what it needs; always there.
 *   sc-assets   scripts, styles, fonts and pictures of one version of the site ("build"). Read from the device first, which
 *               saves data. Every page says which build it belongs to (X-Build); when that changes, this store is emptied
 *               before the page is shown, so old and new scripts never mix.
 *   sc-pages    pages opened lately, only those the site allows (X-Offline-Copy: how many seconds). After that time a copy is
 *               not shown any more: what a student may open is the site's decision, not the device's.
 *   sc-offline-v1  lessons and notes a student chose to "Save for offline" (offline.js).
 * Pages always come from the network when there is one. Logging out removes sc-pages and sc-offline-v1 (site.js). When the
 * site says that a page is closed (403) or gone (404), its copies go too.
 */
const SAVED = 'sc-offline-v1';
const SHELL = 'sc-shell-v1';
const ASSETS = 'sc-assets-v1';
const PAGES = 'sc-pages-v1';
const OFFLINE = '/offline.html';
const SHELL_FILES = [OFFLINE, '/assets/js/offline-page.js', '/assets/css/app.css', '/assets/js/theme.js', '/assets/fonts/inter-regular.woff2', '/assets/fonts/inter-bold.woff2', '/assets/fonts/inter-display-bold.woff2', '/assets/fonts/inter-display-semibold.woff2', '/assets/brand/logo-mark.svg'];
const BUILD = '/__build';
const MOST_PAGES = 60;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(SHELL).then((c) => c.addAll(SHELL_FILES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

let build = null;
/** The build whose files are in sc-assets ('' when none may be used). */
async function currentBuild() {
    if (build === null) {
        const kept = await (await caches.open(ASSETS)).match(BUILD);
        build = kept ? await kept.text() : '';
    }
    return build;
}

/** A page of another build came: start the store of files again, and bring what was saved up to date. */
async function changeBuild(to, event) {
    await caches.delete(ASSETS);
    await (await caches.open(ASSETS)).put(BUILD, new Response(to));
    build = to;
    event.waitUntil((async () => {
        if (to === '') return;
        await (await caches.open(SHELL)).addAll(SHELL_FILES.map((u) => new Request(u, { cache: 'no-cache' }))).catch(() => {});
        const saved = await caches.open(SAVED);
        for (const req of await saved.keys()) {
            const u = new URL(req.url);
            if (!u.pathname.startsWith('/assets/')) continue;
            const res = await fetch(req, { cache: 'no-cache' }).catch(() => null);
            if (good(res)) await saved.put(req, res);
        }
    })());
}

/** A real file: not an error, and not the host's own "checking your browser" page. */
const good = (res) => !!res && res.ok && res.type === 'basic' && !res.redirected && !(res.headers.get('Content-Type') || '').startsWith('text/html');

async function asset(event) {
    const req = event.request;
    if (await currentBuild() !== '') {
        const hit = await (await caches.open(ASSETS)).match(req);
        if (hit) return hit;
    }
    const wanted = build;
    try {
        const res = await fetch(req);
        if (wanted !== '' && wanted === build && good(res) && res.status === 200) {
            const copy = res.clone();
            event.waitUntil(caches.open(ASSETS).then((c) => c.put(req, copy)).catch(() => {})); // a full device: only not kept
        }
        return res;
    } catch (e) {
        for (const name of [ASSETS, SAVED, SHELL]) {
            const hit = await (await caches.open(name)).match(req, { ignoreSearch: true });
            if (hit) return hit;
        }
        return Response.error();
    }
}

async function drop(url) {
    const file = /^\/lessons\/\d+$/.test(url.pathname) ? [url.pathname + '/file'] : [];
    for (const name of [PAGES, SAVED]) {
        const c = await caches.open(name);
        for (const u of [url.pathname, ...file]) await c.delete(u, { ignoreSearch: true });
    }
}

async function keepPage(req, res, seconds) {
    const c = await caches.open(PAGES);
    const headers = new Headers(res.headers);
    headers.set('X-Kept-Until', String(Date.now() + seconds * 1000));
    await c.put(req.url, new Response(await res.blob(), { status: 200, headers }));
    const all = await c.keys();
    for (const old of all.slice(0, Math.max(0, all.length - MOST_PAGES))) await c.delete(old);
}

async function page(event) {
    const req = event.request;
    const url = new URL(req.url);
    let res;
    try {
        res = await fetch(req);
    } catch (e) {
        const kept = await (await caches.open(PAGES)).match(req.url);
        if (kept && Number(kept.headers.get('X-Kept-Until')) > Date.now()) return kept;
        if (kept) await (await caches.open(PAGES)).delete(req.url);
        return await (await caches.open(SAVED)).match(req, { ignoreSearch: true }) ?? await (await caches.open(SHELL)).match(OFFLINE) ?? Response.error();
    }
    const said = res.headers.get('X-Build');
    if (said !== null) {
        const to = said === 'off' ? '' : said;
        if (to !== await currentBuild()) await changeBuild(to, event);
    }
    if (!res.redirected && (res.status === 403 || res.status === 404)) event.waitUntil(drop(url));
    const seconds = Number(res.headers.get('X-Offline-Copy')) || 0;
    if (res.status === 200 && !res.redirected && seconds > 0) event.waitUntil(keepPage(req, res.clone(), seconds).catch(() => {}));
    return res;
}

self.addEventListener('fetch', (event) => {
    const req = event.request;
    const url = new URL(req.url);
    if (req.method !== 'GET' || url.origin !== self.location.origin) return;
    if (url.pathname.startsWith('/media/')) return; // films: the browser asks for pieces of them by itself
    // Saved lesson files and note pictures: from the device first (no data used).
    if (/^\/lessons\/\d+\/file$/.test(url.pathname) || /^\/notes\/\d+\/images\/\d+$/.test(url.pathname)) {
        event.respondWith(caches.open(SAVED).then((c) => c.match(req)).then((hit) => hit || fetch(req)));
    } else if (url.pathname.startsWith('/assets/') && !req.headers.has('range')) {
        event.respondWith(asset(event));
    } else if (req.mode === 'navigate') {
        event.respondWith(page(event));
    } else {
        // Anything else a page asks for: the network, or what was saved with the page.
        event.respondWith(fetch(req).catch(() => caches.open(SAVED).then((c) => c.match(req)).then((hit) => hit || Response.error())));
    }
});

// ----- Messages while the site is closed (flag realtime_push) -----
self.addEventListener('push', (event) => {
    let d = {};
    try { d = event.data.json(); } catch (e) { /* shown without words of its own */ }
    event.waitUntil(self.registration.showNotification('SMART Circle', { body: d.title || 'There is something new for you.', icon: '/assets/brand/icon-192.png', tag: 'news', data: typeof d.link === 'string' && /^\/(?![/\\])/.test(d.link) ? d.link : '/notifications' }));
});
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(self.clients.matchAll({ type: 'window' }).then((open) => {
        const page = open.find((c) => c.visibilityState === 'visible') || open[0];
        return page ? page.navigate(event.notification.data).then((c) => c && c.focus()) : self.clients.openWindow(event.notification.data);
    }));
});
