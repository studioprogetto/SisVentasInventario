(() => {
    'use strict';

    document.addEventListener('error', (event) => {
        const image = event.target;
        if (!(image instanceof HTMLImageElement) || !image.dataset.imageFallback || image.dataset.fallbackApplied) return;

        image.dataset.fallbackApplied = 'true';
        image.src = image.dataset.imageFallback;
    }, true);
})();
