(() => {
    function recover(image) {
        const fallback = image.getAttribute('data-fallback-src');
        if (!fallback || image.dataset.fallbackUsed) return;
        image.dataset.fallbackUsed = 'true';
        image.src = fallback;
    }
    document.addEventListener('error', event => {
        if (event.target instanceof HTMLImageElement) recover(event.target);
    }, true);
    document.querySelectorAll('img[data-fallback-src]').forEach(image => {
        if (image.complete && image.naturalWidth === 0) recover(image);
    });
})();
