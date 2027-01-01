// Topic lists: when the form or subject changes, fetch the topics that match (partials/topic_select.php).
(() => {
    document.querySelectorAll('select[data-topics]').forEach((select) => {
        const form = select.form.querySelector('[name="form"]');
        const subject = select.form.querySelector('[name="subject"]');
        if (!form || !subject) return;
        const note = select.parentElement.querySelector('[data-topics-note]');
        const none = select.options[0];
        const known = new Map([[`${form.value} ${subject.value}`, [...select.options].slice(1)]]);
        let wanted = '';
        const show = (options) => {
            select.replaceChildren(none, ...options);
            select.value = none.value;
            select.disabled = false;
            select.dispatchEvent(new Event('change'));
            if (note) note.textContent = options.length ? '' : 'Nothing is listed for this form and subject yet.';
        };
        const update = async () => {
            const key = wanted = `${form.value} ${subject.value}`;
            if (!Number(form.value) || !subject.value) {
                show([]);
                if (note) note.textContent = form.value === '0' ? '' : 'Choose the form and subject first.'; // 0: Standard 8, no topics
                return;
            }
            if (known.has(key)) return show(known.get(key));
            show([]);
            select.disabled = true;
            if (note) note.textContent = 'Loading the list…';
            try {
                const url = new URL(select.dataset.topics, location.href);
                url.searchParams.set('form', form.value);
                url.searchParams.set('subject', subject.value);
                const answer = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
                if (!answer.ok) throw new Error(String(answer.status));
                const options = (await answer.json()).topics.map((t) => new Option(t.label, t.id));
                known.set(key, options);
                if (wanted === key) show(options);
            } catch {
                if (wanted !== key) return;
                show([]);
                if (note) note.textContent = 'The list could not be loaded. Check your connection and choose the subject again.';
            }
        };
        form.addEventListener('change', update);
        subject.addEventListener('change', update);
    });
})();
