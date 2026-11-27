if (window.isSecureContext && 'serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
        try {
            const registration = await navigator.serviceWorker.register('/sw.js');
            const showUpdate = () => {
                if (!registration.waiting || !navigator.serviceWorker.controller) return;
                const button = document.querySelector('[data-pwa-update]');
                if (button) {
                    button.hidden = false;
                    button.onclick = () => {
                        navigator.serviceWorker.addEventListener('controllerchange', () => location.reload(), {once: true});
                        registration.waiting?.postMessage('activate-update');
                    };
                }
            };
            showUpdate();
            registration.addEventListener('updatefound', () => registration.installing?.addEventListener('statechange', showUpdate));
        } catch {
            // Core navigation remains available when registration fails.
        }
    });
}
window.addEventListener('beforeinstallprompt', event => {
    const button = document.querySelector('[data-pwa-install]');
    const panel = document.querySelector('[data-pwa-install-panel]');
    if (!button || window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true) return;
    event.preventDefault();
    if (panel) panel.hidden = false;
    button.hidden = false;
    button.onclick = async () => {
        try { await event.prompt(); } finally { button.hidden = true; if (panel) panel.hidden = true; }
    };
});
window.addEventListener('appinstalled', () => {
    const panel = document.querySelector('[data-pwa-install-panel]');
    if (panel) panel.hidden = true;
});
const showOffline = () => {
    const status = document.querySelector('[data-pwa-offline]');
    if (status) status.hidden = navigator.onLine;
};
window.addEventListener('online', showOffline);
window.addEventListener('offline', showOffline);
document.addEventListener('DOMContentLoaded', showOffline);
