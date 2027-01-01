// The offline helper: never mixes two versions of the site, never shows a copy that is too old, and forgets closed pages.
import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import { readFileSync } from 'node:fs';

const source = readFileSync(new URL('../../public/sw.js', import.meta.url), 'utf8');
const HOST = 'https://x.example';
const abs = (r) => new URL(typeof r === 'string' ? r : r.url, HOST).href;
const bare = (u) => u.split('?')[0];

function site() {
    const stores = new Map();
    class Store {
        constructor() { this.m = new Map(); }
        async match(r, { ignoreSearch } = {}) { const u = abs(r); const k = this.m.has(u) ? u : ignoreSearch ? [...this.m.keys()].find((x) => bare(x) === bare(u)) : null; return k ? this.m.get(k).clone() : undefined; }
        async put(r, res) { this.m.set(abs(r), res); }
        async delete(r, { ignoreSearch } = {}) { const u = abs(r); let n = false; for (const k of [...this.m.keys()]) if (k === u || (ignoreSearch && bare(k) === bare(u))) n = this.m.delete(k); return n; }
        async keys() { return [...this.m.keys()].map((url) => ({ url })); }
        async addAll(rs) { for (const r of rs) this.m.set(abs(r), file(`shell ${abs(r)}`)); }
    }
    const caches = { open: async (n) => stores.get(n) ?? stores.set(n, new Store()).get(n), delete: async (n) => stores.delete(n) };
    const on = {};
    const net = { online: true, asked: [], answer: () => file('x') };
    const ctx = { caches, Response, Headers, URL, Date, Number, String, Math, Request: class { constructor(u) { this.url = abs(u); } },
        fetch: async (r) => { if (!net.online) throw new TypeError('offline'); net.asked.push(abs(r)); return net.answer(abs(r)); } };
    ctx.self = { location: { origin: HOST }, addEventListener: (k, f) => { on[k] = f; }, skipWaiting() {}, clients: { claim() {} } };
    vm.runInNewContext(source, ctx);
    const get = async (path, mode = 'no-cors') => {
        let out = null;
        const wait = [];
        on.fetch({ request: { method: 'GET', url: HOST + path, mode, headers: new Headers() }, respondWith: (p) => { out = p; }, waitUntil: (p) => wait.push(p) });
        const res = await out;
        while (wait.length) await wait.shift();
        return res;
    };
    return { net, get, caches, open: (p) => get(p, 'navigate') };
}
const mark = (res, over = {}) => { for (const [k, v] of Object.entries({ type: 'basic', redirected: false, ...over })) Object.defineProperty(res, k, { value: v }); const c = res.clone.bind(res); res.clone = () => mark(c(), over); return res; };
const file = (text, type = 'text/javascript') => mark(new Response(text, { headers: { 'Content-Type': type } }));
const html = (text, headers = {}, status = 200) => mark(new Response(text, { status, headers: { 'Content-Type': 'text/html', ...headers } }));

test('files come from the device until the site has a new version', async () => {
    const s = site();
    s.net.answer = (u) => (u.endsWith('.js') ? file('one') : html('page', { 'X-Build': 'b1' }));
    await s.open('/');
    await s.get('/assets/js/a.js');
    const before = s.net.asked.length;
    assert.equal(await (await s.get('/assets/js/a.js')).text(), 'one');
    assert.equal(s.net.asked.length, before);
    s.net.answer = (u) => (u.endsWith('.js') ? file('two') : html('page', { 'X-Build': 'b2' }));
    await s.open('/');
    assert.equal(await (await s.get('/assets/js/a.js')).text(), 'two');
});

test('switched off: nothing is read from the device while there is internet', async () => {
    const s = site();
    s.net.answer = (u) => (u.endsWith('.js') ? file('one') : html('page', { 'X-Build': 'off' }));
    await s.open('/');
    await s.get('/assets/js/a.js');
    const before = s.net.asked.length;
    await s.get('/assets/js/a.js');
    assert.equal(s.net.asked.length, before + 1);
});

test('the host’s own check page is never kept as a script', async () => {
    const s = site();
    s.net.answer = (u) => (u.endsWith('.js') ? file('<html>checking</html>', 'text/html') : html('page', { 'X-Build': 'b1' }));
    await s.open('/');
    await s.get('/assets/js/a.js');
    s.net.answer = () => file('real');
    assert.equal(await (await s.get('/assets/js/a.js')).text(), 'real');
});

test('a page opens offline only if the site allowed it, and not for ever', async () => {
    const s = site();
    s.net.answer = (u) => (u.endsWith('/notes/1') ? html('notes', { 'X-Offline-Copy': '100' }) : html('private'));
    await s.open('/notes/1');
    await s.open('/messages');
    s.net.online = false;
    assert.equal(await (await s.open('/notes/1')).text(), 'notes');
    assert.notEqual(await (await s.open('/messages').catch(() => ({ text: () => 'none' }))).text(), 'private');
    const real = Date.now;
    Date.now = () => real() + 101000;
    try { assert.notEqual(await (await s.open('/notes/1')).text(), 'notes'); } finally { Date.now = real; }
});

test('a lesson that the site has closed leaves the device, with its file', async () => {
    const s = site();
    const saved = await s.caches.open('sc-offline-v1');
    await saved.put('/lessons/4', html('lesson'));
    await saved.put('/lessons/4/file', file('strokes'));
    await saved.put('/lessons/5', html('other'));
    s.net.answer = () => html('closed', {}, 403);
    await s.open('/lessons/4');
    assert.deepEqual((await saved.keys()).map((k) => new URL(k.url).pathname), ['/lessons/5']);
});

test('an old saved page finds its script under the new version’s address', async () => {
    const s = site();
    s.net.answer = (u) => (u.includes('.js') ? file('new') : html('page', { 'X-Build': 'b2' }));
    await s.open('/');
    await s.get('/assets/js/a.js?v=2');
    s.net.online = false;
    assert.equal(await (await s.get('/assets/js/a.js?v=1')).text(), 'new');
});
