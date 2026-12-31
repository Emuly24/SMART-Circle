/*
 * Notes editor "Insert" toolbar: types notes markup (tables, symbols, equations, fractions, boxes,
 * reference tables) into the text box next to it, at the cursor.
 */
(function () {
    // "Link": choose other notes, a standard table or a website; it types [words](target).
    function linkPop(pop, box, put) {
        var type = pop.querySelector('.js-link-type'), words = pop.querySelector('.js-link-words');
        var note = pop.querySelector('.js-link-note'), table = pop.querySelector('.js-link-table'), web = pop.querySelector('.js-link-web');
        var msg = pop.querySelector('[data-link-msg]'), loaded = false;
        function load() {
            if (loaded || pop.hidden || type.value !== 'note') { return; }
            loaded = true;
            fetch(note.getAttribute('data-list'), { credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) { throw new Error(String(r.status)); } return r.json(); })
                .then(function (d) { d.notes.forEach(function (n) { note.append(new Option('Form ' + n.form + ' ' + n.subject + ': ' + n.title, n.id)); }); })
                .catch(function () { loaded = false; msg.textContent = 'Your notes could not be listed. Check your connection.'; });
        }
        new MutationObserver(function () {
            var chosen = box.value.slice(box.selectionStart, box.selectionEnd);
            if (!pop.hidden && chosen && chosen.indexOf('\n') === -1) { words.value = chosen; }
            load();
        }).observe(pop, { attributes: true, attributeFilter: ['hidden'] });
        type.addEventListener('change', function () {
            pop.querySelectorAll('[data-link]').forEach(function (l) { l.hidden = l.getAttribute('data-link') !== type.value; });
            load();
        });
        pop.querySelector('.js-link-insert').addEventListener('click', function () {
            var picked = type.value === 'note' ? note : table;
            var target = type.value === 'web' ? web.value.trim() : (picked.value ? type.value + ':' + picked.value : '');
            var text = words.value.replace(/[\[\]]/g, '').trim() || (type.value === 'web' ? '' : (picked.selectedOptions[0] || {}).text || '');
            if (!target || !text || (type.value === 'web' && !/^https?:\/\/[^\s"'<>]+$/i.test(target))) {
                msg.textContent = type.value === 'web' ? 'Type the words, and an address that starts with https://' : 'Choose where the link goes.';
                return;
            }
            put('[' + text + '](' + target + ')');
            pop.hidden = true;
            words.value = web.value = '';
        });
    }

    // "Preview": how the text will look, made by the same code as the real page.
    function preview(bar, form, box) {
        var button = bar.querySelector('.js-preview'), out = bar.parentNode.querySelector('.js-preview-box');
        var token = form.querySelector('input[name="_token"]');
        if (!button || !out || !token) { return; }
        button.addEventListener('click', function () {
            if (!out.hidden) { out.hidden = true; button.setAttribute('aria-pressed', 'false'); return; }
            var data = new FormData();
            data.append('_token', token.value);
            data.append('body', box.value);
            fetch(button.getAttribute('data-preview'), { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) { throw new Error(String(r.status)); } return r.json(); })
                .then(function (d) { out.innerHTML = d.html || 'Nothing typed yet.'; })
                .catch(function () { out.textContent = 'The preview could not be loaded. Your text is safe; try again.'; })
                .then(function () { out.hidden = false; button.setAttribute('aria-pressed', 'true'); });
        });
        box.addEventListener('input', function () { out.hidden = true; button.setAttribute('aria-pressed', 'false'); });
    }

    // The formatting guide: copy an example.
    document.querySelectorAll('.js-copy-example').forEach(function (b) {
        if (!navigator.clipboard) { return; }
        b.hidden = false;
        b.addEventListener('click', function () {
            navigator.clipboard.writeText(b.parentNode.querySelector('code').textContent).then(function () {
                b.textContent = 'Copied ✓';
                setTimeout(function () { b.textContent = 'Copy'; }, 2000);
            });
        });
    });
    document.querySelectorAll('[data-open-guide]').forEach(function (a) {
        a.addEventListener('click', function () { document.getElementById('format-guide').open = true; });
    });

    document.querySelectorAll('.js-insert-bar').forEach(function (bar) {
        var form = bar.closest('form');
        var box = form ? form.querySelector('textarea') : null;
        if (!box) { return; }
        bar.hidden = false;
        var symbols = bar.parentNode.querySelector('.js-pop-symbols');
        var table = bar.parentNode.querySelector('.js-pop-table');

        function put(text, opts) {
            opts = opts || {};
            var start = box.selectionStart, end = box.selectionEnd, value = box.value;
            var before = value.slice(0, start), chosen = value.slice(start, end), after = value.slice(end);
            if (opts.line && before !== '' && !/\n$/.test(before)) { text = '\n' + text; }
            if (opts.block) {
                if (before !== '' && !/\n\n$/.test(before)) { text = (/\n$/.test(before) ? '\n' : '\n\n') + text; }
                if (after !== '' && !/^\n/.test(after)) { text = text + '\n'; }
            }
            var caret;
            if (text.indexOf('|') !== -1 && opts.wrap) {
                var parts = text.split('|');
                var middle = chosen || (parts[0] === '**' ? 'bold words' : 'a');
                text = parts[0] + middle + parts.slice(1).join('|');
                caret = before.length + parts[0].length + middle.length;
                box.value = before + text + after;
                box.setSelectionRange(before.length + parts[0].length, caret);
            } else {
                box.value = before + text + after;
                caret = before.length + text.length;
                box.setSelectionRange(caret, caret);
            }
            box.focus();
            box.dispatchEvent(new Event('input', { bubbles: true }));
        }

        bar.querySelectorAll('[data-wrap]').forEach(function (b) {
            b.addEventListener('click', function () { put(b.getAttribute('data-wrap'), { wrap: true }); });
        });
        bar.querySelectorAll('[data-insert]').forEach(function (b) {
            b.addEventListener('click', function () { put(b.getAttribute('data-insert'), { line: b.hasAttribute('data-line') }); });
        });
        var pops = { symbols: symbols, table: table, link: bar.parentNode.querySelector('.js-pop-link') };
        bar.querySelectorAll('[data-pop]').forEach(function (b) {
            b.addEventListener('click', function () {
                var name = b.getAttribute('data-pop');
                Object.keys(pops).forEach(function (k) { if (pops[k]) { pops[k].hidden = k !== name || !pops[k].hidden; } });
            });
        });
        if (pops.link) { linkPop(pops.link, box, put); }
        preview(bar, form, box);
        bar.querySelector('.js-insert-box').addEventListener('change', function (e) {
            if (e.target.value) { put(e.target.value, { line: true }); }
            e.target.value = '';
        });
        bar.querySelector('.js-insert-ref').addEventListener('change', function (e) {
            if (e.target.value) { put('[table: ' + e.target.value + ']', { block: true }); }
            e.target.value = '';
        });
        if (symbols) {
            symbols.querySelectorAll('[data-sym]').forEach(function (s) {
                s.addEventListener('click', function () { put(s.getAttribute('data-sym')); });
            });
        }
        if (table) {
            table.querySelector('.js-table-insert').addEventListener('click', function () {
                var cols = Math.max(1, Math.min(8, parseInt(table.querySelector('.js-table-cols').value, 10) || 3));
                var rows = Math.max(1, Math.min(30, parseInt(table.querySelector('.js-table-rows').value, 10) || 3));
                var head = [], sep = [], lines = [];
                for (var c = 1; c <= cols; c++) { head.push('Heading ' + c); sep.push('---'); }
                lines.push('| ' + head.join(' | ') + ' |', '| ' + sep.join(' | ') + ' |');
                for (var r = 0; r < rows; r++) {
                    var cells = [];
                    for (var k = 0; k < cols; k++) { cells.push('   '); }
                    lines.push('|' + cells.join('|') + '|');
                }
                put(lines.join('\n'), { block: true });
                table.hidden = true;
            });
        }
    });
})();
