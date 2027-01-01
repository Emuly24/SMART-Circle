/* The page shown without internet: saved lessons and notes, pages opened lately that are still kept, and trying again. */
(function () {
    function read(key) { try { return JSON.parse(localStorage.getItem(key) || '[]') || []; } catch (e) { return []; } }
    function fill(id, items) {
        var list = document.getElementById(id);
        if (!list || items.length === 0) { return; }
        list.textContent = '';
        items.forEach(function (it) {
            var li = document.createElement('li');
            var a = document.createElement('a');
            a.href = it.url;
            a.textContent = it.title;
            li.appendChild(a);
            list.appendChild(li);
        });
        list.parentElement.hidden = false;
    }
    /** Only what really is on the device, and may still be shown. */
    function kept(cacheName, items) {
        if (!('caches' in window)) { return Promise.resolve([]); }
        return caches.open(cacheName).then(function (c) {
            return Promise.all(items.map(function (it) {
                return c.match(it.url).then(function (hit) {
                    var until = hit ? hit.headers.get('X-Kept-Until') : null;
                    return hit && (until === null || Number(until) > Date.now()) ? it : null;
                });
            }));
        }).then(function (all) { return all.filter(Boolean); }).catch(function () { return []; });
    }
    var saved = read('sc-offline-index');
    kept('sc-offline-v1', saved).then(function (items) { fill('saved', items); });
    kept('sc-pages-v1', read('sc-pages').filter(function (p) { return !saved.some(function (s) { return s.url === p.url; }); })).then(function (items) { fill('lately', items.slice(0, 15)); });
    document.getElementById('again').addEventListener('click', function () { location.reload(); });
    window.addEventListener('online', function () { location.reload(); });
})();
