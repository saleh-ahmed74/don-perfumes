const registerStoreWorker = () => {
    if (!('serviceWorker' in navigator)) return;

    const register = () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    if ('requestIdleCallback' in window) {
        window.requestIdleCallback(register, { timeout: 2000 });
    } else {
        window.setTimeout(register, 1500);
    }
};

if (document.readyState === 'complete') {
    registerStoreWorker();
} else {
    window.addEventListener('load', registerStoreWorker, { once: true });
}
