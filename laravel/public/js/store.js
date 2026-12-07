(() => {
  'use strict';
  const api = document.body.dataset;
  const favoriteKey = 'studio.favorites.v1';
  const cartKey = 'studio.cart.v1';
  const money = value => 'S/ ' + Number(value || 0).toFixed(2);
  const detailUrl = item => api.detail.replace('SLUG', encodeURIComponent(item.slug));
  const by = selector => document.querySelector(selector);
  const all = selector => [...document.querySelectorAll(selector)];
  const node = (tag, value = '', className = '') => { const element = document.createElement(tag); element.textContent = value; if (className) element.className = className; return element; };
  const icon = name => { const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); const use = document.createElementNS('http://www.w3.org/2000/svg', 'use'); use.setAttribute('href', '#i-' + name); svg.append(use); svg.setAttribute('aria-hidden', 'true'); return svg; };
  const message = by('#message');
  let toastTimer;
  function toast(value) { message.textContent = value; clearTimeout(toastTimer); toastTimer = setTimeout(() => message.textContent = '', 4200); }
  function load(key, fallback) { try { return JSON.parse(localStorage.getItem(key) || 'null') || fallback; } catch { return fallback; } }
  function save(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch { toast('No pudimos guardar tu selección en este navegador.'); } }
  const favorites = new Set((Array.isArray(load(favoriteKey, [])) ? load(favoriteKey, []) : []).filter(id => Number.isSafeInteger(id) && id > 0).slice(0, 40));
  const cart = new Map();
  const storedCart = load(cartKey, []);
  if (Array.isArray(storedCart)) for (const line of storedCart.slice(0, 40)) {
    const id = Number(line.id), quantity = Number(line.quantity);
    if (Number.isSafeInteger(id) && id > 0 && Number.isSafeInteger(quantity) && quantity > 0) cart.set(id, Math.min(99, quantity));
  }
  const productCache = new Map();
  let selectionLoaded = false;
  let selectionFailed = false;
  function recordFrom(element) {
    if (!element) return null;
    const data = element.dataset;
    return { id: Number(data.productId), slug: data.productSlug, nombre: data.productName, precio: data.productPrice, stock: Number(data.productStock), disponible: Number(data.productStock) > 0, categoria: { nombre: data.productCategory }, imagen: element.querySelector('.has-photo img')?.src || '', tiene_imagen: !!element.querySelector('.has-photo img') };
  }
  all('[data-product-id]').forEach(element => { const item = recordFrom(element); if (item) productCache.set(item.id, item); });
  function placeholder(category) {
    const box = node('div', '', 'product-placeholder');
    const mark = node('span', 'S&P', 'placeholder-mark');
    const line = node('span', '', 'placeholder-line');
    const label = node('span', category || 'STUDIO & PROGETTO', 'placeholder-category');
    box.setAttribute('aria-label', 'Fotografía no disponible');
    box.append(mark, line, label);
    return box;
  }
  function handleImageError(image) {
    const media = image.closest('.product-media,.detail-media');
    if (!media) return;
    const card = media.closest('[data-product-id]');
    const category = card?.dataset.productCategory || '';
    image.replaceWith(placeholder(category));
    media.classList.remove('has-photo'); media.classList.add('without-photo');
    const item = productCache.get(Number(card?.dataset.productId));
    if (item) { item.tiene_imagen = false; item.imagen = ''; }
  }
  all('.product-media img,.detail-media img').forEach(image => {
    image.addEventListener('error', () => handleImageError(image), { once: true });
    if (image.complete && image.naturalWidth === 0) handleImageError(image);
  });
  async function read(url, signal) { const response = await fetch(url, { signal, headers: { Accept: 'application/json' } }); if (!response.ok) throw new Error('Error de red'); return (await response.json()).data; }
  async function refreshSelection(ids) {
    if (!ids.length) return;
    const url = new URL(api.selection);
    ids.forEach(id => url.searchParams.append('ids[]', id));
    const products = await read(url);
    const found = new Set();
    products.forEach(item => { item.id = Number(item.id); item.stock = Number(item.cantidad_maxima || 0); productCache.set(item.id, item); found.add(item.id); });
    for (const id of cart.keys()) {
      if (!found.has(id) || Number(productCache.get(id)?.stock) < 1) cart.delete(id);
      else cart.set(id, Math.min(cart.get(id), Number(productCache.get(id).stock)));
    }
    if (cart.size) saveCart();
    selectionLoaded = true;
    updateCart();
    if (by('[data-list]')) renderFavorites();
  }
  function updateFavorites() {
    all('[data-count]').forEach(element => element.textContent = favorites.size);
    all('[data-save]').forEach(button => {
      const active = favorites.has(Number(button.dataset.save));
      button.setAttribute('aria-pressed', String(active));
      const item = productCache.get(Number(button.dataset.save));
      button.setAttribute('aria-label', (active ? 'Quitar de favoritos: ' : 'Guardar en favoritos: ') + (item?.nombre || 'producto'));
      if (button.classList.contains('detail-save')) button.lastChild.textContent = active ? ' Quitar de favoritos' : ' Guardar en favoritos';
      else if (!button.querySelector('svg')) button.textContent = active ? 'Quitar de mi lista' : 'Quitar de mi lista';
    });
  }
  function saveCart() { save(cartKey, [...cart].map(([id, quantity]) => ({ id, quantity }))); }
  function addToCart(id, quantity = 1) {
    const item = productCache.get(id);
    if (!item) { toast('No pudimos cargar este producto.'); return; }
    const stock = Number(item.stock || 0);
    if (stock < 1) { toast('Este producto está agotado.'); return; }
    const next = Math.min(stock, (cart.get(id) || 0) + quantity);
    cart.set(id, next); saveCart(); updateCart(); toast(item.nombre + ' se agregó al carrito.');
  }
  function changeQuantity(id, delta) {
    const item = productCache.get(id);
    const next = (cart.get(id) || 0) + delta;
    if (next <= 0) cart.delete(id);
    else cart.set(id, Math.min(Number(item?.stock || next), next));
    saveCart(); updateCart();
  }
  function cartImage(item) {
    const box = node('div', '', 'cart-item-image');
    if (item.imagen && item.tiene_imagen) { const image = new Image(); image.src = item.imagen; image.alt = ''; image.onerror = () => { image.remove(); box.append(node('span', 'S&P')); }; box.append(image); }
    else box.append(node('span', 'S&P'));
    return box;
  }
  function updateCart() {
    const count = [...cart.values()].reduce((sum, quantity) => sum + quantity, 0);
    all('[data-cart-count]').forEach(element => element.textContent = count);
    by('[data-cart-count-text]').textContent = count;
    const target = by('[data-cart-items]'); target.replaceChildren();
    let total = 0;
    for (const [id, quantity] of cart) {
      const item = productCache.get(id);
      if (!item) continue;
      if (Number(item.stock) < 1) continue;
      const price = Number(item.precio) || 0;
      total += price * quantity;
      const row = node('div', '', 'cart-item');
      const info = node('div', '', 'cart-item-info');
      const link = node('a', item.nombre); link.href = detailUrl(item);
      const priceText = node('span', money(price) + ' c/u');
      const controls = node('div', '', 'cart-item-controls');
      const minus = node('button', '−'); minus.type = 'button'; minus.dataset.cartMinus = id; minus.setAttribute('aria-label', 'Quitar una unidad de ' + item.nombre);
      const amount = node('span', String(quantity));
      const plus = node('button', '+'); plus.type = 'button'; plus.dataset.cartPlus = id; plus.setAttribute('aria-label', 'Agregar una unidad de ' + item.nombre); plus.disabled = quantity >= Number(item.stock);
      const remove = node('button', 'Eliminar', 'remove'); remove.type = 'button'; remove.dataset.cartRemove = id;
      controls.append(minus, amount, plus, remove); info.append(link, priceText, controls); row.append(cartImage(item), info); target.append(row);
    }
    if (!target.childElementCount) target.append(node('p', 'Tu carrito está vacío. Explora el catálogo y añade materiales para tu proyecto.', 'empty-cart'));
    by('[data-cart-total]').textContent = money(total);
    by('[data-delivery-note]').textContent = total > 199 ? 'Tu selección supera S/ 199: delivery gratis dentro de Trujillo.' : total > 0 ? 'Te faltan ' + money(199.01 - total) + ' para el delivery gratis en Trujillo.' : 'Delivery gratis en Trujillo por compras mayores a S/ 199.';
    const checkout = by('[data-cart-checkout]');
    const lines = [...cart].map(([id, quantity]) => ({ item: productCache.get(id), quantity })).filter(line => line.item?.stock > 0);
    checkout.setAttribute('aria-disabled', String(!lines.length));
    checkout.tabIndex = lines.length ? 0 : -1;
    checkout.href = lines.length ? 'https://wa.me/' + api.phone + '?text=' + encodeURIComponent('Hola, quisiera confirmar este pedido de Studio & Progetto:\n' + lines.map(({ item, quantity }) => quantity + ' × ' + item.nombre + ' — ' + money(Number(item.precio) * quantity)).join('\n') + '\nSubtotal estimado: ' + money(total) + '\nPor favor confirmen disponibilidad y delivery.') : '#';
  }
  function renderFavorites() {
    const list = by('[data-list]'), status = by('[data-status]'), order = by('[data-order]');
    if (!list) return;
    list.replaceChildren();
    for (const id of favorites) {
      const item = productCache.get(id);
      const card = node('article', '', 'card');
      if (item) {
        const link = node('a'); link.href = detailUrl(item);
        if (item.imagen && item.tiene_imagen) { const image = new Image(); image.src = item.imagen; image.alt = ''; link.append(image); }
        link.append(node('h2', item.nombre));
        card.append(link, node('p', money(item.precio) + (item.stock > 0 ? ' · Disponible' : ' · Agotado')));
        if (item.stock > 0) { const add = node('button', 'Agregar al carrito'); add.type = 'button'; add.dataset.add = id; card.append(add); }
      } else card.append(node('h2', !selectionLoaded ? 'Actualizando producto…' : selectionFailed ? 'No pudimos actualizar este producto' : 'Producto retirado del catálogo'));
      const remove = node('button', 'Quitar de mi lista'); remove.type = 'button'; remove.dataset.save = id; card.append(remove); list.append(card);
    }
    status.textContent = favorites.size && !selectionLoaded ? 'Actualizando precios y disponibilidad…' : favorites.size ? favorites.size + ' productos en tu lista.' : 'Tu lista está vacía. Explora el catálogo para guardar productos.';
    order.hidden = !favorites.size || !selectionLoaded || selectionFailed;
    order.href = 'https://wa.me/' + api.phone + '?text=' + encodeURIComponent('Hola, quisiera consultar por:\n' + [...favorites].map(id => productCache.get(id)?.nombre || 'Producto #' + id).join('\n'));
    updateFavorites();
  }
  const cartDialog = by('[data-cart-dialog]');
  by('[data-cart-open]')?.addEventListener('click', async () => { cartDialog.showModal(); try { await refreshSelection([...new Set([...cart.keys(), ...favorites])].slice(0, 40)); } catch { toast('No pudimos actualizar precios y stock. Comprueba la disponibilidad antes de enviar el pedido.'); } });
  by('[data-cart-close]')?.addEventListener('click', () => cartDialog.close());
  const quickDialog = by('[data-quick-dialog]');
  async function openQuick(slug) {
    const target = by('[data-quick-content]'); target.replaceChildren(node('p', 'Cargando producto…')); quickDialog.showModal();
    try {
      const item = await read(api.apiDetail.replace('SLUG', encodeURIComponent(slug)));
      item.id = Number(item.id); item.stock = Number(item.cantidad_maxima || 0); productCache.set(item.id, item);
      const grid = node('div', '', 'quick-grid'), media = node('div', '', 'quick-image'), copy = node('div', '', 'quick-copy');
      if (item.tiene_imagen) { const image = new Image(); image.src = item.imagen; image.alt = item.nombre; image.onerror = () => media.replaceChildren(placeholder(item.categoria?.nombre)); media.append(image); }
      else media.append(node('span', 'S&P', 'quick-placeholder'));
      const heading = node('h2', item.nombre); heading.id = 'quick-title';
      copy.append(node('span', item.categoria?.nombre || '', 'eyebrow'), heading);
      if (item.descripcion && item.descripcion.trim().toLocaleLowerCase() !== item.nombre.trim().toLocaleLowerCase()) copy.append(node('p', item.descripcion));
      copy.append(node('strong', money(item.precio), 'product-price'), node('p', item.stock > 0 ? 'Disponible' : 'Agotado por el momento'));
      const actions = node('div', '', 'quick-actions'); const link = node('a', 'Ver detalles', 'btn btn-dark'); link.href = detailUrl(item); actions.append(link);
      if (item.stock > 0) { const add = node('button', 'Agregar al carrito', 'btn btn-lime'); add.type = 'button'; add.dataset.add = item.id; actions.append(add); }
      else { const notify = node('a', 'Consultar disponibilidad', 'btn btn-lime'); notify.href = 'https://wa.me/' + api.phone + '?text=' + encodeURIComponent('Hola, avísenme cuando esté disponible ' + item.nombre); notify.target = '_blank'; notify.rel = 'noopener'; actions.append(notify); }
      copy.append(actions); grid.append(media, copy); target.replaceChildren(grid);
    } catch { target.replaceChildren(node('p', 'No pudimos cargar la vista rápida. Inténtalo de nuevo.')); }
  }
  by('[data-dialog-close]')?.addEventListener('click', () => quickDialog.close());
  [cartDialog, quickDialog].forEach(dialog => dialog?.addEventListener('click', event => { if (event.target === dialog) dialog.close(); }));
  document.addEventListener('click', event => {
    const saveButton = event.target.closest('[data-save]');
    if (saveButton) {
      const id = Number(saveButton.dataset.save);
      if (favorites.has(id)) favorites.delete(id);
      else if (favorites.size < 40) favorites.add(id);
      else { toast('Puedes guardar hasta 40 productos.'); return; }
      save(favoriteKey, [...favorites]); updateFavorites(); if (by('[data-list]')) renderFavorites();
      toast(favorites.has(id) ? 'Producto guardado en favoritos.' : 'Producto eliminado de favoritos.');
      return;
    }
    const add = event.target.closest('[data-add]');
    if (add) { const parent = add.closest('[data-product-id]'); const qty = Number(parent?.querySelector('[data-qty]')?.value || 1); addToCart(Number(add.dataset.add), Math.max(1, Number.isSafeInteger(qty) ? qty : 1)); return; }
    const addSet = event.target.closest('[data-add-set]');
    if (addSet) { addSet.dataset.addSet.split(',').map(Number).filter(Number.isSafeInteger).forEach(id => addToCart(id)); by('[data-cart-open]')?.click(); return; }
    const quick = event.target.closest('[data-quick]'); if (quick) { openQuick(quick.dataset.quick); return; }
    const plus = event.target.closest('[data-cart-plus]'); if (plus) { changeQuantity(Number(plus.dataset.cartPlus), 1); return; }
    const minus = event.target.closest('[data-cart-minus]'); if (minus) { changeQuantity(Number(minus.dataset.cartMinus), -1); return; }
    const remove = event.target.closest('[data-cart-remove]'); if (remove) { cart.delete(Number(remove.dataset.cartRemove)); saveCart(); updateCart(); return; }
    const qtyMinus = event.target.closest('[data-qty-minus]'); const qtyPlus = event.target.closest('[data-qty-plus]');
    if (qtyMinus || qtyPlus) { const input = by('[data-qty]'); const next = Number(input.value || 1) + (qtyPlus ? 1 : -1); input.value = Math.max(1, Math.min(Number(input.max || 99), next)); }
  });
  by('[data-qty]')?.addEventListener('change', event => { const input = event.target; input.value = Math.max(1, Math.min(Number(input.max || 99), Number(input.value) || 1)); });
  const menuButton = by('[data-menu-open]'), menu = by('[data-mobile-nav]');
  menuButton?.addEventListener('click', () => { menu.hidden = !menu.hidden; menuButton.setAttribute('aria-expanded', String(!menu.hidden)); });
  menu?.addEventListener('click', event => { if (event.target.closest('a')) { menu.hidden = true; menuButton.setAttribute('aria-expanded', 'false'); } });
  const searchPanel = by('[data-search-panel]'), searchInput = by('[data-suggest]'), searchResults = by('[data-suggestions]');
  by('[data-search-open]')?.addEventListener('click', () => { searchPanel.hidden = false; searchInput.focus(); });
  by('[data-search-close]')?.addEventListener('click', () => { searchPanel.hidden = true; searchResults.replaceChildren(); });
  let searchTimer, searchController;
  searchInput?.addEventListener('input', () => {
    clearTimeout(searchTimer); searchController?.abort(); searchResults.replaceChildren();
    const value = searchInput.value.trim(); if (value.length < 2) return;
    searchTimer = setTimeout(async () => {
      searchController = new AbortController();
      const url = new URL(api.products); url.searchParams.set('q', value);
      try { const items = await read(url, searchController.signal); for (const item of items.slice(0, 5)) { const link = node('a', item.nombre + ' · ' + money(item.precio)); link.href = detailUrl(item); searchResults.append(link); } if (!items.length) searchResults.append(node('p', 'Sin coincidencias. Prueba otra búsqueda.')); }
      catch (error) { if (error.name !== 'AbortError') searchResults.append(node('p', 'Pulsa Enter para buscar en el catálogo.')); }
    }, 300);
  });
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && !searchPanel.hidden) searchPanel.hidden = true; });
  by('[data-auto-submit]')?.addEventListener('change', event => event.target.form.requestSubmit());
  const header = by('.site-header');
  let scrollFrame = 0;
  window.addEventListener('scroll', () => { if (scrollFrame) return; scrollFrame = requestAnimationFrame(() => { header?.classList.toggle('is-scrolled', scrollY > 24); scrollFrame = 0; }); }, { passive: true });
  if (!matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
    const reveal = new IntersectionObserver(entries => { for (const entry of entries) if (entry.isIntersecting) { entry.target.classList.add('is-visible'); reveal.unobserve(entry.target); } }, { rootMargin: '0px 0px -35px 0px', threshold: .08 });
    all('.section-heading,.category-tile,.product-card,.project-intro,.combo-section,.closing-cta').forEach(element => { element.classList.add('reveal-ready'); reveal.observe(element); });
  }
  updateFavorites(); updateCart(); if (by('[data-list]')) renderFavorites();
  const ids = [...new Set([...cart.keys(), ...favorites])].slice(0, 40);
  if (ids.length) refreshSelection(ids).catch(() => { selectionLoaded = true; selectionFailed = true; if (by('[data-list]')) { renderFavorites(); by('[data-status]').textContent = 'No pudimos actualizar precios y disponibilidad. Recarga para intentarlo otra vez.'; } });
  const stage = by('[data-scene]');
  if (stage && !matchMedia('(max-width: 700px), (prefers-reduced-motion: reduce)').matches && !navigator.connection?.saveData && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => { if (!entries.some(entry => entry.isIntersecting)) return; observer.disconnect(); const script = document.createElement('script'); script.src = document.body.dataset.sceneScript || new URL('store-scene.js', document.currentScript?.src || location.href).href; script.defer = true; document.head.append(script); }, { rootMargin: '300px' });
    observer.observe(stage);
  }
})();
