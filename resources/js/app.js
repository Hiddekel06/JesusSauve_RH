import Alpine from 'alpinejs';

window.Alpine = Alpine;

// ---- Notifications push (PWA) ----
const pushSupported = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

if (pushSupported()) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;
const vapidKey = () => document.querySelector('meta[name=vapid-public-key]')?.content;

function base64ToBytes(base64) {
    const padded = (base64 + '='.repeat((4 - (base64.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(padded), (c) => c.charCodeAt(0));
}

async function subscribeDevice() {
    const registration = await navigator.serviceWorker.ready;
    let subscription = await registration.pushManager.getSubscription();
    if (!subscription) {
        subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: base64ToBytes(vapidKey()) });
    }
    const encodings = PushManager.supportedContentEncodings || ['aesgcm'];
    await fetch('/push/abonnements', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ ...subscription.toJSON(), contentEncoding: encodings.includes('aes128gcm') ? 'aes128gcm' : encodings[0] }),
    });
}

// État de l'appareil : unsupported, insecure (http), default (à activer), denied (bloqué), subscribed.
Alpine.data('pushToggle', () => ({
    state: 'unsupported',
    busy: false,
    async init() {
        if (!window.isSecureContext) { this.state = 'insecure'; return; }
        if (!pushSupported() || !vapidKey()) { this.state = 'unsupported'; return; }
        if (Notification.permission === 'denied') { this.state = 'denied'; return; }
        if (Notification.permission === 'granted') {
            this.state = 'subscribed';
            subscribeDevice().catch(() => {}); // garde l'abonnement à jour côté serveur
            return;
        }
        this.state = 'default';
    },
    async enable() {
        this.busy = true;
        try {
            const permission = await Notification.requestPermission();
            if (permission === 'granted') {
                await subscribeDevice();
                this.state = 'subscribed';
            } else {
                this.state = permission === 'denied' ? 'denied' : 'default';
            }
        } catch (e) {
            this.state = 'default';
        } finally {
            this.busy = false;
        }
    },
}));


// ---- Fenêtre de confirmation de l'application (remplace l'alerte confirm() du navigateur) ----
// En JS : if (await window.confirmDialog({ title, message, button, tone: 'danger' | 'warning' })) { … }
window.confirmDialog = (options = {}) => new Promise((resolve) => {
    window.dispatchEvent(new CustomEvent('confirm-dialog', { detail: { ...options, resolve } }));
});

// En HTML : <form data-confirm="Message" data-confirm-title="…" data-confirm-button="Supprimer">
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
    if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
    event.preventDefault();
    event.stopPropagation();
    const submitter = event.submitter && event.submitter.form === form ? event.submitter : null;
    window.confirmDialog({
        title: form.dataset.confirmTitle,
        message: form.dataset.confirm,
        button: form.dataset.confirmButton,
        tone: form.dataset.confirmTone || 'danger',
    }).then((ok) => {
        if (!ok) return;
        form.dataset.confirmed = '1';
        submitter ? form.requestSubmit(submitter) : form.requestSubmit();
    });
}, true);

Alpine.data('confirmDialog', () => ({
    open: false,
    title: '',
    message: '',
    button: '',
    tone: 'danger',
    resolve: null,
    ask(detail) {
        this.resolve?.(false);
        this.title = detail.title || 'Confirmer';
        this.message = detail.message || '';
        this.button = detail.button || 'Confirmer';
        this.tone = detail.tone || 'danger';
        this.resolve = detail.resolve;
        this.open = true;
        this.$nextTick(() => this.$refs.cancel?.focus());
    },
    answer(ok) {
        this.open = false;
        const resolve = this.resolve;
        this.resolve = null;
        resolve?.(ok);
    },
}));

Alpine.start();
