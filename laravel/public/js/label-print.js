(() => {
    'use strict';

    const button = document.querySelector('[data-print-labels]');
    if (!button) return;

    button.addEventListener('click', async () => {
        const original = button.textContent;
        button.disabled = true;
        button.textContent = 'Preparando impresión…';
        try {
            const images = [...document.querySelectorAll('.shelf-label img')];
            await Promise.all(images.map(async (image) => {
                if (image.complete && image.naturalWidth > 0) return;
                if (typeof image.decode === 'function') {
                    try { await image.decode(); return; } catch { /* usa fallback */ }
                }
                await new Promise((resolve) => {
                    image.addEventListener('load', resolve, {once:true});
                    image.addEventListener('error', resolve, {once:true});
                    window.setTimeout(resolve, 2500);
                });
            }));
            window.requestAnimationFrame(() => window.print());
        } finally {
            window.setTimeout(() => {
                button.disabled = false;
                button.textContent = original;
            }, 500);
        }
    });
})();
