// Keeps the theme in step after load; the inline head script sets it before first paint.
(() => {
    const root = document.documentElement;
    if (root.dataset.forceTheme) {
        root.dataset.theme = root.dataset.forceTheme;
        root.classList.toggle('dark', root.dataset.forceTheme === 'dark');
    }
})();
