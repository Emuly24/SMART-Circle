// Runs in <head> before the page draws: applies the saved theme (no flash of the wrong colours).
// Saved per device. "auto" (nothing saved) follows the device's own light/dark setting.
(function () {
    var root = document.documentElement;
    root.classList.add('js');
    try {
        // "Less movement" in the theme menu, and the board's own setting: one choice for this device.
        if (window.localStorage.getItem('sc-board-still') === '1') root.setAttribute('data-motion', 'reduce');
        // Before the first paint, so that nothing is drawn twice (alive.js).
        else if (window.matchMedia('(prefers-reduced-motion: no-preference)').matches) root.classList.add('alive');
    } catch (e) { /* private mode: the device's own setting still counts */ }
    if (root.hasAttribute('data-theme-fixed')) return;   // letters and the board stay light
    try {
        var t = window.localStorage.getItem('sc-theme');
        if (t === 'light' || t === 'comfort' || t === 'dark') root.setAttribute('data-theme', t);
    } catch (e) { /* private mode: stay on auto */ }
})();
