(() => {
    const api = document.body.dataset;
    const key = 'studio.favorites.v1';
    const list = document.querySelector('[data-list]');
    const status = document.querySelector('[data-status]');
    const order = document.querySelector('[data-order]');
    const message = document.querySelector('#message');
    const detail = item => api.detail.replace('SLUG', encodeURIComponent(item.slug));
    const saved = new Set();
    try {
        for (const id of JSON.parse(localStorage.getItem(key) || '[]')) {
            if (Number.isSafeInteger(id) && id > 0 && saved.size < 40) saved.add(id);
        }
    } catch { message.textContent = 'El almacenamiento local no está disponible.'; }

    function update() {
        document.querySelector('[data-count]').textContent = saved.size;
        document.querySelectorAll('[data-save]').forEach(button => {
            const on = saved.has(Number(button.dataset.save));
            button.textContent = on ? (list ? 'Quitar de mi lista' : '♥ Guardado') : '♡ Guardar';
            button.setAttribute('aria-pressed', String(on));
            const name = button.closest('article')?.querySelector('h1,h2')?.textContent;
            button.setAttribute('aria-label', (on ? 'Quitar de mi lista ' : 'Guardar ') + name);
        });
    }

    async function read(url, signal) {
        const response = await fetch(url, {signal, headers:{Accept:'application/json'}});
        if (!response.ok) throw new Error();
        return (await response.json()).data;
    }
    function element(tag, text) {
        const node = document.createElement(tag);
        node.textContent = text;
        return node;
    }
    let items = [];
    function render() {
        list.replaceChildren();
        items = items.filter(item => saved.has(Number(item.id)));
        const byId = new Map(items.map(item => [Number(item.id), item]));
        for (const id of saved) {
            const item = byId.get(id);
            const card = element('article','');
            card.className = 'card';
            if (item) {
                const link = element('a','');
                link.href = detail(item);
                const img = new Image();
                img.src = item.imagen;
                img.alt = '';
                link.append(img, element('h2',item.nombre));
                card.append(link,element('p','S/ ' + item.precio + (item.disponible ? ' · Disponible' : ' · Agotado')));
            } else card.append(element('h2','Producto retirado del catálogo'));
            const button = element('button','');
            button.dataset.save = id;
            card.append(button);
            list.append(card);
        }
        status.textContent = saved.size ? saved.size + ' en tu lista' : 'Tu lista está vacía. Usa Guardar en el catálogo para añadir productos.';
        order.hidden = !items.length;
        order.href = 'https://wa.me/' + api.phone + '?text=' + encodeURIComponent('Hola, quisiera consultar por:\n' + items.map(i => i.nombre + ' (#' + i.id + ')').join('\n'));
        update();
    }
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-save]');
        if (!button) return;
        const id = Number(button.dataset.save);
        if (saved.has(id)) saved.delete(id);
        else if (saved.size < 40) saved.add(id);
        else { message.textContent = 'Puedes guardar hasta 40 productos.'; return; }
        try { localStorage.setItem(key, JSON.stringify([...saved])); }
        catch { message.textContent = 'No se pudo guardar tu lista en este navegador.'; }
        if (list) {
            const index = [...list.children].indexOf(button.closest('article'));
            render();
            (list.children[Math.min(index,list.children.length-1)]?.querySelector('button') || document.querySelector('main a')).focus();
        } else update();
    });
    update();
    if (list) {
        const url = new URL(api.selection);
        saved.forEach(id => url.searchParams.append('ids[]', id));
        status.textContent = 'Actualizando tu lista…';
        if (!saved.size) render();
        else read(url).then(data => { items = data; render(); }).catch(() => {
            status.textContent = 'No pudimos actualizar los precios. Recarga la página para volver a intentar.';
        });
    }
    const video = document.querySelector('.hero video');
    if (video && !matchMedia('(prefers-reduced-motion: reduce)').matches && !navigator.connection?.saveData) video.play().catch(() => {});
    const input = document.querySelector('[data-suggest]');
    const results = document.querySelector('[data-suggestions]');
    let timer, pending;
    function clear() {
        clearTimeout(timer);
        pending?.abort();
        results.replaceChildren();
    }
    input?.addEventListener('keydown', e => { if (e.key === 'Escape') clear(); });
    input?.addEventListener('input', () => {
        clear();
        const q = input.value.trim();
        if (q.length < 2) return;
        timer = setTimeout(async () => {
            pending = new AbortController();
            const url = new URL(api.products);
            url.searchParams.set('q', q);
            try {
                const data = await read(url, pending.signal);
                for (const item of data.slice(0,4)) {
                    const link = element('a',item.nombre + ' · S/ ' + item.precio);
                    link.href = detail(item);
                    results.append(link);
                }
                if (!data.length) results.textContent = 'Sin coincidencias. Prueba otro nombre.';
            } catch (error) {
                if (error.name !== 'AbortError') results.textContent = 'Pulsa Buscar para consultar el catálogo.';
            }
        },350);
    });
})();