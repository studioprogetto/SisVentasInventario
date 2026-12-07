(() => {
  'use strict';
  const form = document.querySelector('[data-pos]');
  if (!form) return;
  const $ = selector => form.querySelector(selector);
  const node = (tag, className, text) => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
  };
  const button = (text, className, action) => {
    const element = node('button', className, text); element.type = 'button';
    element.addEventListener('click', action); return element;
  };
  let page = 1, lastPage = 1;
  let revision = 0, quoteTimer, searchTimer, clientTimer;
  let searchController, clientController, quoteController, clientRevision = 0;
  let currency = 'S/', selectedClient = null, cart = [];
  let pendingClient = false, due = 0;
  let customerDisplayEnabled = false, customerDisplayVersion = 0, customerDisplayTimer = 0, customerDisplayHeartbeat = 0, quoteLines = null;
  let customerDisplayQueue = Promise.resolve(), preserveCompletedDisplay = false;
  const toNumber = value => Number.parseFloat(String(value ?? 0).replace(/[^\d.-]/g, '')) || 0;
  const money = amount => `${currency || 'S/'} ${Number(amount).toLocaleString('es-PE', {minimumFractionDigits:2, maximumFractionDigits:2})}`;
  const key = item => `${item.tipo}:${item.id}:${item.id_almacen || 0}`;
  function customerDisplayPayload(phase = 'active') {
    const items = cart.map((item, index) => {
      if (!Number.isInteger(item.cantidad) || item.cantidad < 1) return null;
      const quoted = quoteLines?.[index];
      const unitPrice = toNumber(quoted?.precio ?? item.precio_venta);
      return {name:item.nombre, quantity:item.cantidad, unit_price:unitPrice, subtotal:toNumber(quoted?.subtotal ?? unitPrice * item.cantidad)};
    }).filter(Boolean);
    const fallbackTotal = items.reduce((sum, item) => sum + item.subtotal, 0);
    const stamps = Number.parseInt($('[data-client-stamps]')?.textContent || '0', 10) || 0;
    const calculating = phase === 'active' && cart.length > 0 && (!quoteLines || quoteLines.length !== items.length);
    return {version:++customerDisplayVersion, phase:calculating ? 'calculating' : phase, currency,
      total:calculating ? 0 : (quoteLines && quoteLines.length === items.length ? due : fallbackTotal),
      customer:selectedClient ? $('[data-client-name]')?.textContent?.trim() || null : null,
      loyalty:selectedClient ? Math.min(12, stamps) : 0, items};
  }
  async function publishCustomerDisplay(phase = 'active') {
    if (!customerDisplayEnabled) return;
    clearTimeout(customerDisplayTimer);
    const token = form.querySelector('[name=_token]')?.value || '';
    const payload = customerDisplayPayload(phase);
    customerDisplayQueue = customerDisplayQueue.catch(() => {}).then(() => json(form.dataset.displayPublishUrl, {
      method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token}, body:JSON.stringify(payload),
    }));
    try { await customerDisplayQueue; } catch { /* La pantalla auxiliar nunca detiene una venta. */ }
  }
  function scheduleCustomerDisplay() {
    if (!customerDisplayEnabled) return;
    clearTimeout(customerDisplayTimer);
    customerDisplayTimer = setTimeout(() => publishCustomerDisplay('active'), 100);
  }
  function startCustomerDisplayHeartbeat() {
    clearInterval(customerDisplayHeartbeat);
    customerDisplayHeartbeat = window.setInterval(() => {
      if (customerDisplayEnabled) publishCustomerDisplay('active');
    }, 15000);
  }
  async function json(url, options = {}) {
    const response = await fetch(url, {credentials:'same-origin', ...options, headers:{Accept:'application/json', ...options.headers}});
    const data = await response.json();
    if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'No se pudo completar la consulta.');
    return data;
  }
  function syncPaymentState() {
    const method = (String($('[name=metodo_pago]')?.value || 'efectivo')).toLowerCase();
    const cashPanel = $('[data-pos-cash-fields]');
    const status = $('[data-pos-payment-status]');
    const receivedField = $('[name=monto_recibido]');
    if (!cashPanel || !status || !receivedField) return;
    const shouldShowCash = method === 'efectivo' || method === 'mixto';
    cashPanel.hidden = !shouldShowCash;
    // El monto recibido se valida al finalizar, no al cotizar. Esto permite
    // agregar varias líneas y calcular el total antes de registrar el pago.
    receivedField.required = false;
    receivedField.setAttribute('aria-required', 'false');
    if (!shouldShowCash) receivedField.value = '0';
    if (!cart.length || !$('[name=accepted_total]').value) {
      status.textContent = shouldShowCash ? `Vuelto: ${money(0)}` : 'Pago registrado.';
      return;
    }
    if (!shouldShowCash) {
      status.textContent = 'Pago registrado.';
      return;
    }
    const total = due;
    const received = toNumber(receivedField.value);
    const delta = received - total;
    status.textContent = delta >= 0 ? `Vuelto: ${money(delta)}` : `Falta: ${money(Math.abs(delta))}`;
  }
  function invalidate() {
    revision++;
    quoteLines = null;
    clearTimeout(quoteTimer); quoteController?.abort();
    $('[data-confirm-sale]').disabled = true;
    $('[name=accepted_total]').value = '';
    $('[data-pos-total]').textContent = '—';
    $('[data-pos-breakdown]').hidden = true;
    form.querySelectorAll('.pos-line-subtotal').forEach(cell => { cell.textContent = '—'; });
    syncPaymentState();
    $('[data-pos-quote-status]').textContent = cart.length ? 'Actualizando total…' : 'Agrega un producto para calcular el total.';
    scheduleCustomerDisplay();
    if (cart.length && !pendingClient) quoteTimer = setTimeout(calculate, 350);
  }
  function renderCart() {
    const body = $('[data-pos-cart]'); body.replaceChildren();
    $('[data-pos-empty]').hidden = cart.length > 0;
    $('[data-pos-count]').textContent = `${cart.reduce((n, line) => n + line.cantidad, 0)} artículos`;
    cart.forEach((item, index) => {
      const row = node('tr');
      row.append(node('td','pos-line-number',String(index + 1)));
      const name = node('td'); name.append(node('strong','',item.nombre), node('small','',item.almacen));
      for (const [field,value] of Object.entries({id:item.id,tipo:item.tipo,id_almacen:item.id_almacen})) {
        if (value === null) continue;
        const hidden = node('input'); hidden.type='hidden'; hidden.name=`carrito[${index}][${field}]`; hidden.value=String(value); name.append(hidden);
      }
      const quantityCell = node('td');
      const quantity = node('input','pos-quantity'); quantity.type='number'; quantity.min='1'; quantity.max=String(item.stock === null ? 100000 : item.stock);
      quantity.step='1'; quantity.value=String(item.cantidad); quantity.name=`carrito[${index}][cantidad]`; quantity.setAttribute('aria-label',`Cantidad de ${item.nombre} en ${item.almacen}`);
      quantity.addEventListener('input', () => {
        const value = Number(quantity.value);
        item.cantidad = Number.isInteger(value) && value > 0 ? value : 0;
        $('[data-pos-count]').textContent = `${cart.reduce((n,line)=>n+line.cantidad,0)} artículos`;
        invalidate();
      });
      quantityCell.append(quantity);
      const price = node('td','pos-line-price',money(item.precio_venta));
      const subtotal = node('td','pos-line-subtotal','—');
      const removeCell = node('td');
      const remove = button('×','pos-remove',()=>{cart.splice(index,1);renderCart();invalidate();});
      remove.setAttribute('aria-label',`Quitar ${item.nombre} de ${item.almacen}`); removeCell.append(remove);
      row.append(name,quantityCell,price,subtotal,removeCell); body.append(row);
    });
    scheduleCustomerDisplay();
  }
  async function calculate() {
    clearTimeout(quoteTimer);
    if (!cart.length || pendingClient) return;
    if (!form.checkValidity()) {
      $('[data-pos-quote-status]').textContent = 'Revisa las cantidades y los datos de pago.'; return;
    }
    quoteController?.abort(); quoteController = new AbortController();
    const current = revision;
    $('[data-confirm-sale]').disabled = true;
    $('[data-pos-quote-status]').textContent = 'Validando precios y descuentos…';
    try {
      const data = await json(form.dataset.quoteUrl, {method:'POST', body:new FormData(form), signal:quoteController.signal});
      if (current !== revision) return;
      due = toNumber(data.por_cobrar);
      quoteLines = data.lineas || [];
      currency = data.moneda_codigo;
      $('[name=accepted_total]').value = data.total;
      $('[data-pos-total]').textContent = money(data.total);
      const breakdown = $('[data-pos-breakdown]'); breakdown.replaceChildren(); breakdown.hidden = false;
      for (const [label,value] of [['Subtotal',data.subtotal],['Descuento de fidelidad',data.descuento_sellos],['Descuento autorizado',data.descuento_manual],['Saldo aplicado',data.saldo_aplicable],['Por cobrar',data.por_cobrar]]) {
        const line = node('div'); line.append(node('span','',label),node('strong','',money(value))); breakdown.append(line);
      }
      [...$('[data-pos-cart]').children].forEach((row,index)=>{
        const line = data.lineas[index];
        row.querySelector('.pos-line-price').textContent = money(line.precio);
        row.querySelector('.pos-line-subtotal').textContent = money(line.subtotal);
      });
      syncPaymentState();
      $('[data-pos-quote-status]').textContent = 'Total actualizado. Revisa y finaliza la venta.';
      $('[data-confirm-sale]').disabled = false;
      scheduleCustomerDisplay();
    } catch (error) {
      if (error.name !== 'AbortError' && current === revision) $('[data-pos-quote-status]').textContent = error.message;
    }
  }
  function add(item) {
    const existing = cart.find(line=>key(line)===key(item));
    if (existing) {
      $('[data-pos-quote-status]').textContent = `${item.nombre} ya está en el carrito. Ajusta la cantidad en el resumen.`;
      const quantity = [...form.querySelectorAll('.pos-quantity')].find(input => input.name.includes(`[${cart.indexOf(existing)}]`));
      quantity?.focus();
      return;
    }
    if (item.stock !== null && item.stock < 1) {
      $('[data-pos-quote-status]').textContent = 'No hay existencias disponibles en este almacén.'; return;
    }
    if (cart.length < 200) cart.push({...item,cantidad:1});
    else { $('[data-pos-quote-status]').textContent = 'El carrito admite hasta 200 líneas.'; return; }
    renderCart(); invalidate();
  }
  async function loadItems() {
    clearTimeout(searchTimer); searchController?.abort(); searchController = new AbortController();
    const url = new URL(form.dataset.itemsUrl);
    url.searchParams.set('term',$('[data-pos-search]').value.trim()); url.searchParams.set('page',page);
    url.searchParams.set('id_moneda',$('[name=id_moneda]').value);
    $('[data-pos-status]').textContent = 'Buscando productos…'; $('[data-pos-products]').setAttribute('aria-busy','true');
    form.querySelectorAll('.pos-add').forEach(button => { button.disabled = true; });
    try {
      const data = await json(url,{signal:searchController.signal});
      currency = data.currency; lastPage = data.last_page;
      const grid = $('[data-pos-products]'); grid.replaceChildren();
      data.data.forEach(item=>{
        const card = node('article','pos-product');
        const visual = node('div','pos-product-image');
        if (item.imagen) {
          const image = node('img'); image.src = item.imagen; image.alt = ''; image.loading='lazy';
          image.addEventListener('error',()=>{visual.replaceChildren(node('span','pos-service-icon','▧'));},{once:true}); visual.append(image);
        } else visual.append(node('span','pos-service-icon','✦'));
        const name = node('h3','',item.nombre);
        const location = node('p','pos-product-location',item.almacen);
        const stock = node('small','pos-stock-label',item.stock === null ? 'Servicio' : `Stock: ${new Intl.NumberFormat('es-PE').format(Number(item.stock) || 0)}`);
        const footer = node('div','pos-product-footer');
        const addButton = button('+','pos-add',()=>add(item)); addButton.setAttribute('aria-label',`Agregar ${item.nombre} de ${item.almacen}`);
        addButton.disabled = item.stock !== null && item.stock < 1;
        footer.append(node('strong','pos-product-price',money(item.precio_venta)),addButton);
        if(item.defectuoso){card.append(node('span','defective-badge','DEFECTUOSO'),node('p','',item.falla || 'Revisar condición antes de vender'));if(Number(item.precio_original)>Number(item.precio_venta)){const original=node('del','',money(item.precio_original));footer.prepend(original);card.append(node('small','',`${money(Number(item.precio_original)-Number(item.precio_venta))} de ahorro · ${Math.round((1-Number(item.precio_venta)/Number(item.precio_original))*100)}% menos que el producto original`));}}
        card.append(visual,name,location,stock,footer); grid.append(card);
      });
      if (!data.data.length) grid.append(node('p','empty-state','No hay resultados. Prueba otro nombre, código o almacén.'));
      $('[data-pos-status]').textContent = `${data.total} resultados · precios en ${currency}`;
      $('[data-pos-page]').textContent = `${data.current_page} / ${lastPage}`;
      $('[data-pos-prev]').disabled = page <= 1; $('[data-pos-next]').disabled = page >= lastPage;
    } catch (error) {
      if (error.name !== 'AbortError') { $('[data-pos-status]').textContent = error.message; $('[data-pos-products]').replaceChildren(); }
    } finally { $('[data-pos-products]').setAttribute('aria-busy','false'); }
  }
  function resetPage() { page=1;loadItems(); }
  $('[data-pos-search]').addEventListener('input',()=>{
    clearTimeout(searchTimer); searchController?.abort();
    $('[data-pos-status]').textContent = 'Esperando 300 ms para buscar…';
    searchTimer=setTimeout(resetPage,300);
  });
  $('[data-pos-search]').addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();resetPage();}});
  $('[data-pos-search-now]').addEventListener('click',resetPage);
  $('[data-customer-display-toggle]')?.addEventListener('click', async event => {
    const control = event.currentTarget;
    if (customerDisplayEnabled) {
      customerDisplayEnabled = false;
      clearTimeout(customerDisplayTimer);
      clearInterval(customerDisplayHeartbeat);
      try {
        await customerDisplayQueue.catch(() => {});
        const closed = await json(form.dataset.displayCloseUrl, {method:'DELETE', headers:{'X-CSRF-TOKEN':form.querySelector('[name=_token]').value}});
        customerDisplayVersion = Math.max(customerDisplayVersion, Number(closed.version) || 0);
        control.setAttribute('aria-pressed','false');
        control.setAttribute('aria-label','Mostrar al cliente');
        control.title = 'La pantalla del cliente está oculta';
      } catch (error) { customerDisplayEnabled = true; window.alert(error.message); }
      return;
    }
    const screen = window.open('about:blank', '_blank');
    if (!screen) {
      window.alert('El navegador bloqueó la nueva pantalla. Permite ventanas emergentes para este sistema e inténtalo otra vez.');
      return;
    }
    screen.opener = null;
    screen.location = form.dataset.displayUrl;
    customerDisplayEnabled = true;
    preserveCompletedDisplay = false;
    startCustomerDisplayHeartbeat();
    control.setAttribute('aria-pressed','true');
    control.setAttribute('aria-label','Ocultar pantalla del cliente');
    control.title = 'La pantalla del cliente está activa';
    await publishCustomerDisplay('active');
  });
  window.addEventListener('pagehide', () => {
    if (!customerDisplayEnabled || preserveCompletedDisplay) return;
    customerDisplayEnabled = false;
    clearTimeout(customerDisplayTimer);
    clearInterval(customerDisplayHeartbeat);
    const token = form.querySelector('[name=_token]')?.value || '';
    fetch(form.dataset.displayCloseUrl, {method:'DELETE', credentials:'same-origin', keepalive:true,
      headers:{'Accept':'application/json','X-CSRF-TOKEN':token}}).catch(() => {});
  });
  $('[name=metodo_pago]')?.addEventListener('change', syncPaymentState);
  $('[name=monto_recibido]')?.addEventListener('input', syncPaymentState);
  $('[data-pos-prev]').addEventListener('click',()=>{if(page>1){page--;loadItems();}});
  $('[data-pos-next]').addEventListener('click',()=>{if(page<lastPage){page++;loadItems();}});

  function clearClient() {
    $('[name=usar_saldo]').checked = false; clientRevision++; selectedClient=null;pendingClient=false;clientController?.abort();clearTimeout(clientTimer);
    $('[name=id_cliente]').value='';$('[data-pos-client-card]').hidden=true;
    $('[data-pos-client-results]').replaceChildren();$('[data-pos-client-search]').value='';
    $('[data-pos-client-search]').setAttribute('aria-expanded','false');
    $('[data-pos-client-status]').textContent='Venta sin cliente. Selecciona uno para consultar fidelidad y saldo.'; invalidate();
  }
  async function selectClient(id) {
    const current=++clientRevision;pendingClient=true;invalidate();
    $('[data-pos-client-results]').replaceChildren();$('[data-pos-client-search]').setAttribute('aria-expanded','false');
    $('[data-pos-client-card]').hidden=true;$('[data-pos-client-status]').textContent='Consultando compras, saldo y fidelidad…';
    try {
      const url=new URL(form.dataset.clientDetailUrl+'/'+id);url.searchParams.set('id_moneda',$('[name=id_moneda]').value);
      const data=await json(url);if(current!==clientRevision)return;
      selectedClient=id;$('[name=id_cliente]').value=String(id);pendingClient=false;
      $('[data-pos-client-search]').value=data.nombre_cliente;$('[data-pos-client-status]').textContent='Cliente seleccionado.';
      $('[data-pos-client-card]').hidden=false;$('[data-client-name]').textContent=data.nombre_cliente;
      $('[data-client-document]').textContent=data.documento_identidad ? `DNI / documento: ${data.documento_identidad}` : 'Sin documento registrado';
      $('[data-client-sales]').textContent=data.ventas_completadas;
      const toast = document.querySelector('[data-client-notice]');
      toast.textContent = data.nombre_cliente + ' · A favor: ' + data.moneda_codigo + ' ' + data.saldo_disponible + ' · Por pagar: ' + data.moneda_codigo + ' ' + data.deuda_pendiente;
      const sheet = document.querySelector('.cart-sheet[open]');
      (sheet || document.body).append(toast);
      toast.hidden = false;
      clearTimeout(toast.hideTimer); toast.hideTimer = setTimeout(() => toast.hidden = true, 7000);
      $('[name=usar_saldo]').checked = Number(data.saldo_disponible) > 0;
      $('[data-client-debt]').textContent = data.moneda_codigo + ' ' + data.deuda_pendiente;
      $('[data-client-credit]').textContent=`${data.moneda_codigo} ${data.saldo_disponible}`;
      const stamps=Math.max(0,Math.min(11,Number(data.sellos)));
      $('[data-client-stamps]').textContent=`${stamps} / 12 sellos`;
      const stars=$('[data-loyalty-stars]');stars.replaceChildren();stars.setAttribute('aria-label',`${stamps} de 12 sellos acumulados`);
      for(let index=0;index<12;index++) {const star=node('span',index<stamps?'is-earned':(index===stamps?'is-next':''),'★');star.setAttribute('aria-hidden','true');stars.append(star);}
      $('[data-loyalty-message]').textContent=data.descuento_proxima_compra ? `Esta compra con productos alcanza el ${data.descuento_proxima_compra}% de descuento.` : '6.ª compra: 5% · 12.ª compra: 10%. Sólo compras con productos suman sellos.';
      invalidate();
    } catch(error) {
      if(current!==clientRevision)return;pendingClient=false;selectedClient=null;$('[name=id_cliente]').value='';
      $('[data-pos-client-status]').textContent=error.message+' Selecciona nuevamente el cliente.';invalidate();
    }
  }
  async function searchClients() {
    clearTimeout(clientTimer);clientController?.abort();const term=$('[data-pos-client-search]').value.trim();
    const results=$('[data-pos-client-results]');results.replaceChildren();
    if(term.length<2){$('[data-pos-client-status]').textContent='Escribe al menos dos caracteres del nombre o DNI.';return;}
    clientController=new AbortController();$('[data-pos-client-status]').textContent='Buscando clientes…';
    try {
      const url=new URL(form.dataset.clientUrl);url.searchParams.set('term',term);
      const rows=await json(url,{signal:clientController.signal});if($('[data-pos-client-search]').value.trim()!==term)return;
      rows.forEach(row=>{
        const result=button('','pos-client-option',()=>selectClient(row.id_cliente));
        result.append(node('strong','',row.nombre_cliente),node('small','',row.documento_identidad || 'Sin documento'));results.append(result);
      });
      $('[data-pos-client-search]').setAttribute('aria-expanded',String(rows.length>0));
      $('[data-pos-client-status]').textContent=rows.length ? 'Selecciona el cliente de los resultados.' : 'No se encontraron clientes activos.';
    }catch(error){if(error.name!=='AbortError')$('[data-pos-client-status]').textContent=error.message;}
  }
  $('[data-pos-client-search]').addEventListener('input',()=>{
    if(selectedClient || pendingClient){$('[name=usar_saldo]').checked=false;clientRevision++;pendingClient=false;selectedClient=null;$('[name=id_cliente]').value='';$('[data-pos-client-card]').hidden=true;invalidate();}
    clearTimeout(clientTimer);clientController?.abort();$('[data-pos-client-results]').replaceChildren();
    clientTimer=setTimeout(searchClients,300);
  });
  $('[data-pos-client-search]').addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();searchClients();}if(event.key==='Escape'){$('[data-pos-client-results]').replaceChildren();$('[data-pos-client-search]').setAttribute('aria-expanded','false');}});
  $('[data-pos-client-now]').addEventListener('click',searchClients);
  $('[data-pos-clear-client]').addEventListener('click',clearClient);
  for(const name of ['id_moneda','metodo_pago','descuento_manual','usar_saldo','observacion']) {
    const field=$(`[name=${name}]`);if(!field)continue;
    field.addEventListener(name==='descuento_manual'||name==='observacion'?'input':'change',()=>{
      invalidate();
      if(name==='id_moneda'){resetPage();if(selectedClient)selectClient(selectedClient);}
    });
  }
  $('[data-pos-quote]').addEventListener('click',calculate);
  let submitting = false;
  form.addEventListener('submit',async event=>{
    event.preventDefault();
    if (submitting) return;
    const method = $('[name=metodo_pago]')?.value || 'efectivo';
    const amount = toNumber($('[name=monto_recibido]')?.value || 0);
    const total = due;
    if(!cart.length || pendingClient || !$('[name=accepted_total]').value){event.preventDefault();$('[data-pos-quote-status]').textContent='Espera el cálculo del total antes de finalizar.';return;}
    if((method === 'efectivo' || method === 'mixto') && amount < total){
      event.preventDefault();
      $('[data-pos-quote-status]').textContent = 'Ingresa el monto recibido para poder finalizar la venta en efectivo.';
      syncPaymentState();
      return;
    }
    submitting = true;
    $('[data-confirm-sale]').disabled = true;
    const status = $('[data-pos-quote-status]');
    status.setAttribute('role', 'alert');
    status.textContent = 'Registrando venta…';
    try {
      const result = await json(form.action, {method:'POST', body:new FormData(form)});
      if (!result.success || !result.id_venta || !result.ticket_url) throw new Error('No se recibió la confirmación. Reintenta sin cambiar el carrito.');
      preserveCompletedDisplay = true;
      await publishCustomerDisplay('completed');
      customerDisplayEnabled = false;
      clearInterval(customerDisplayHeartbeat);
      status.textContent = 'Venta registrada. Abriendo ticket…';
      window.location.assign(result.ticket_url);
    } catch (error) {
      status.textContent = error.message;
      status.tabIndex = -1; status.focus();
      submitting = false; syncPaymentState();
    }
  });
  syncPaymentState();
  const firstPage = $('[data-pos-page]');
  lastPage = Number(firstPage.dataset.lastPage);
  currency = firstPage.dataset.currency;
  $('[data-pos-prev]').disabled = true;
  $('[data-pos-next]').disabled = lastPage <= 1;
  form.querySelectorAll('[data-first-item]').forEach(control => {
    control.addEventListener('click', () => add(JSON.parse(control.dataset.firstItem)));
  });
})();
