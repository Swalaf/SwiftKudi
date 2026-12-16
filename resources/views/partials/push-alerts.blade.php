{{-- Browser alerts for everyone, signed in or not. Nothing is asked until the person taps "Turn on". --}}
<script>
(function () {
    // The service worker makes SwiftKudi installable and shows a friendly page when offline.
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
    }

    const VAPID_PUBLIC_KEY = @json(config('services.vapid.public_key'));
    const SAVE_URL = @json(auth()->check() ? route('push.subscribe') : route('push.join'));
    const supported = VAPID_PUBLIC_KEY && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    if (!supported) return;

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const raw = atob((base64String + padding).replace(/-/g, '+').replace(/_/g, '/'));
        const output = new Uint8Array(raw.length);
        for (let i = 0; i < raw.length; ++i) output[i] = raw.charCodeAt(i);
        return output;
    }

    async function registerPush() {
        try {
            const reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
            await navigator.serviceWorker.ready;
            if (Notification.permission !== 'granted') return false;

            let sub = await reg.pushManager.getSubscription();
            if (!sub) {
                sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY) });
            }
            const json = sub.toJSON();
            const res = await fetch(SAVE_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                credentials: 'same-origin',
                body: JSON.stringify({ endpoint: json.endpoint, keys: json.keys, contentEncoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0] }),
            });
            return res.ok;
        } catch (e) {
            return false; // push is a progressive enhancement
        }
    }

    async function turnOn() {
        if (Notification.permission === 'denied') return 'blocked';
        const result = Notification.permission === 'granted' ? 'granted' : await Notification.requestPermission();
        if (result !== 'granted') return 'declined';
        return (await registerPush()) ? 'on' : 'error';
    }

    // Keep an already-allowed browser saved (and move a visitor's browser to their account after sign-in).
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', registerPush); else registerPush();

    // Footer button: always available where the browser supports push.
    document.querySelectorAll('[data-alerts-open]').forEach(function (btn) {
        btn.hidden = false;
        if (Notification.permission === 'granted') { btn.textContent = 'Alerts are on'; return; }
        btn.addEventListener('click', async function () {
            const state = await turnOn();
            btn.textContent = state === 'on' ? 'Alerts are on ✓' : state === 'blocked' ? 'Allow notifications in your browser settings' : state === 'declined' ? 'Alerts not turned on' : 'Could not turn on alerts';
        });
    });

    // A gentle one-time offer after people have looked around. The browser only asks when they tap Turn on.
    if (@json(request()->routeIs('start', 'chat.*', 'support.chat'))) return;
    let dismissedAt = 0;
    try { dismissedAt = Number(localStorage.getItem('sk-alerts-dismissed') || 0); } catch (e) {}
    if (Notification.permission !== 'default' || Date.now() - dismissedAt < 14 * 864e5) return;
    setTimeout(function () {
        const bar = document.createElement('div');
        bar.className = 'sk-alert-offer';
        bar.setAttribute('role', 'dialog');
        bar.innerHTML = '<span>🔔 Get an alert when new jobs, grants and scholarships are posted.</span><div><button type="button" data-alerts-on>Turn on</button><button type="button" data-alerts-later>Not now</button></div>';
        document.body.appendChild(bar);
        bar.querySelector('[data-alerts-on]').addEventListener('click', async function () {
            const state = await turnOn();
            if (state === 'on') {
                bar.querySelector('span').textContent = '✓ Alerts are on. You can turn them off in your browser settings.';
                bar.querySelector('div').remove();
                setTimeout(function () { bar.remove(); }, 3500);
            } else {
                bar.remove();
            }
        });
        bar.querySelector('[data-alerts-later]').addEventListener('click', function () {
            try { localStorage.setItem('sk-alerts-dismissed', String(Date.now())); } catch (e) {}
            bar.remove();
        });
    }, 20000);
}());
</script>
