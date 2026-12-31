// Question forms: show only the fields for the chosen type and section (all stay visible without JavaScript).
(() => {
    const type = document.querySelector('.js-question-type');
    if (type) {
        const sets = document.querySelectorAll('.type-fields');
        const update = () => sets.forEach((s) => { s.hidden = s.dataset.type !== type.value; });
        type.addEventListener('change', update);
        update();
    }
    const section = document.querySelector('.js-section');
    if (section) {
        const fields = document.querySelector('.js-new-section');
        const update = () => { fields.hidden = section.value !== 'new'; };
        section.addEventListener('change', update);
        update();
    }
    // Adding many at once: the total follows the marks.
    const total = document.querySelector('.js-total');
    const marks = [...document.querySelectorAll('.js-marks')];
    marks.forEach((m) => m.addEventListener('input', () => { total.textContent = marks.reduce((sum, x) => sum + (Number(x.value) || 0), 0); }));
})();
