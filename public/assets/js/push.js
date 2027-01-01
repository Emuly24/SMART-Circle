/* The switch "Messages on this phone" on the profile page (flag realtime_push). */
const box = document.querySelector('#push');
const button = box?.querySelector('button'), note = box?.querySelector('[role=status]');
const bytes = (s) => Uint8Array.from(atob(s.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const send = (path, fields) => fetch(path, { method: 'POST', headers: { Accept: 'application/json' }, body: new URLSearchParams({ _token: token, ...fields }) });

/** Who switched it on: pwa.js ends it when that person logs out. */
const owner = (id) => { try { if (id === null) localStorage.removeItem('sc-push'); else localStorage.setItem('sc-push', id); } catch (e) { /* private mode */ } };

async function start() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        note.textContent = /iphone|ipad/i.test(navigator.userAgent) ? 'On an iPhone or iPad, first put SMART Circle on the home screen and open it from there.' : 'This browser cannot show messages. The bell on the site still does.';
        return;
    }
    const worker = await navigator.serviceWorker.ready;
    let sub = await worker.pushManager.getSubscription();
    const show = (text = '') => {
        button.hidden = false;
        button.textContent = sub ? 'Switch off on this device' : 'Switch on for this device';
        note.textContent = text || (sub ? 'On: you hear about news also when the site is closed.' : '');
    };
    show();
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            if (sub) {
                await send('/push/remove', { endpoint: sub.endpoint });
                await sub.unsubscribe();
                sub = null;
                owner(null);
                show('Off on this device.');
                return;
            }
            if (await Notification.requestPermission() !== 'granted') {
                show('Your browser blocks messages from this site. You can allow them in the settings of the browser.');
                return;
            }
            sub = await worker.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(box.dataset.key) });
            const { keys } = sub.toJSON();
            if (!(await send('/push', { endpoint: sub.endpoint, key: keys.p256dh, auth: keys.auth })).ok) {
                await sub.unsubscribe();
                sub = null;
                throw new Error('refused');
            }
            owner(document.querySelector('meta[name="user-ref"]').content);
            show();
        } catch (e) {
            show('That did not work. Please try again when the internet is better.');
        } finally {
            button.disabled = false;
        }
    });
}
if (box) start();
