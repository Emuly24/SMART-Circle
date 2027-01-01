/* The bell counts on while a page is open (flag realtime_stream). Only for the page in front, so that one person holds one connection. */
const bell = document.querySelector('.bell');
let source = null;
const more = () => {
    let n = bell.querySelector('.bell__count');
    if (!n) {
        n = document.createElement('span');
        n.className = 'bell__count';
        n.textContent = '0';
        bell.append(n);
    }
    if (n.textContent !== '99+') n.textContent = Number(n.textContent) >= 99 ? '99+' : String(Number(n.textContent) + 1);
    bell.setAttribute('aria-label', `Notifications, ${n.textContent} unread`);
};
const follow = () => {
    if (document.hidden) {
        source?.close();
        source = null;
    } else if (!source) {
        source = new EventSource('/notifications/stream');
        source.addEventListener('notification', more);
    }
};
if (bell && 'EventSource' in window) {
    document.addEventListener('visibilitychange', follow);
    addEventListener('pagehide', () => { source?.close(); source = null; });
    follow();
}
