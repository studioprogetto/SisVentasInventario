(() => {
  const root = document.querySelector('[data-customer-display]');
  if (!root) return;
  const $ = selector => root.querySelector(selector);
  const money = (currency, value) => `${currency || 'S/'} ${Number(value || 0).toLocaleString('es-PE', {minimumFractionDigits:2, maximumFractionDigits:2})}`;
  let previousVersion = -1;
  async function refresh() {
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 5000);
    try {
      const response = await fetch(root.dataset.stateUrl, {cache:'no-store', signal:controller.signal, headers:{Accept:'application/json'}});
      if (!response.ok) throw new Error('Pantalla temporalmente desconectada');
      const state = await response.json();
      if (Number(state.version) !== previousVersion) render(state);
      previousVersion = Number(state.version);
      $('[data-display-status]').textContent = state.phase === 'completed' ? 'Compra finalizada' : state.phase === 'calculating' ? 'Actualizando precios…' : state.enabled ? 'En tiempo real' : 'Conectada · esperando al POS';
    } catch {
      $('[data-display-status]').textContent = 'Reconectando con el punto de venta…';
    } finally {
      window.clearTimeout(timeout);
      window.setTimeout(refresh, 1000);
    }
  }
  function render(state) {
    const content = $('[data-display-content]');
    const thanks = $('[data-display-thanks]');
    content.hidden = false;
    thanks.hidden = !state.enabled || state.phase !== 'completed';
    const greeting = $('[data-display-greeting]');
    greeting.hidden = !state.customer;
    if (state.customer) $('[data-display-customer]').textContent = state.customer;
    const loyalty = $('[data-display-loyalty]');
    loyalty.hidden = !state.customer || !Number(state.loyalty);
    $('[data-display-stamps]').textContent = String(Number(state.loyalty) || 0);
    const lines = $('[data-display-items]');
    lines.replaceChildren();
    for (const item of state.items || []) {
      const row = document.createElement('tr');
      for (const [value, className, label] of [[item.name, 'name', 'Producto'], [new Intl.NumberFormat('es-PE').format(item.quantity), 'quantity', 'Cantidad'], [money(state.currency, item.unit_price), 'price', 'Precio'], [money(state.currency, item.subtotal), 'subtotal', 'Importe']]) {
        const cell = document.createElement('td'); cell.textContent = value; cell.className = className; cell.dataset.label = label; row.append(cell);
      }
      lines.append(row);
    }
    const itemCount = (state.items || []).length;
    $('[data-display-empty]').hidden = itemCount > 0;
    $('[data-display-table]').hidden = itemCount === 0;
    $('[data-display-total-wrap]').hidden = !state.enabled || state.phase === 'calculating';
    $('[data-display-total]').textContent = money(state.currency, state.total);
    $('[data-display-phase]').textContent = state.phase === 'completed' ? 'Total de tu compra' : 'Total a pagar';
  }
  refresh();
})();
