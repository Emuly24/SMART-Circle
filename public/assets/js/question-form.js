// Question forms: show only the fields for the chosen type and section (all stay visible without JavaScript).
(() => {
    const type = document.querySelector('.js-question-type');
    if (type) {
        const sets = document.querySelectorAll('.type-fields');
        const update = () => sets.forEach((s) => { s.hidden = s.dataset.type !== undefined && !s.dataset.type.split(' ').includes(type.value); });
        type.addEventListener('change', update);
        update();
        // Any question can have a drawing beside its answer; for a drawing question it is the answer.
        const on = document.querySelector('.js-draw-on');
        const drawing = () => {
            const always = type.value === 'drawing';
            document.querySelector('.js-draw-choice').hidden = always;
            document.querySelector('.js-draw-fields').hidden = !always && !on.checked;
        };
        type.addEventListener('change', drawing);
        on.addEventListener('change', drawing);
        drawing();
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
