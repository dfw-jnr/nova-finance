// Register the service worker (offline support) and show an offline banner.
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
const banner = document.getElementById('offline-banner');
const syncOnline = () => { if (banner) banner.hidden = navigator.onLine; };
window.addEventListener('online', syncOnline);
window.addEventListener('offline', syncOnline);
syncOnline();
