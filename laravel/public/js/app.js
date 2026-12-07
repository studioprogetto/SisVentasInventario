(() => {
  'use strict';

  const header = document.querySelector('.workspace > .topbar');
  if (header) {
    const measure = () => document.documentElement.style.setProperty('--header-height', header.offsetHeight + 'px');
    measure();
    new ResizeObserver(measure).observe(header);
  }
  const toggle = document.getElementById('nav-toggle');
  const sidebar = document.getElementById('main-nav');
  const backdrop = document.querySelector('[data-close-nav]');
  const mobile = window.matchMedia('(max-width: 1023px)');


  const closeMobileNav = () => {
    sidebar?.classList.remove('is-open');
    document.body.classList.remove('nav-open');
    toggle?.setAttribute('aria-expanded', 'false');
    backdrop?.setAttribute('aria-hidden', 'true');
    if (sidebar) sidebar.inert = true;
  };

  const openMobileNav = () => {
    sidebar?.classList.add('is-open');
    document.body.classList.add('nav-open');
    toggle?.setAttribute('aria-expanded', 'true');
    backdrop?.setAttribute('aria-hidden', 'false');
    if (sidebar) sidebar.inert = false;
  };

  const syncNavigation = () => {
    if (!sidebar) return;
    const isMobileMenuOpen = mobile.matches && toggle?.getAttribute('aria-expanded') === 'true';
    sidebar.inert = mobile.matches && !isMobileMenuOpen;
  };

  const setDesktopCollapsed = collapsed => {
    document.body.classList.toggle('sidebar-collapsed', collapsed);
    toggle?.setAttribute('aria-expanded', String(!collapsed));
    toggle?.setAttribute('aria-label', collapsed ? 'Expandir menú' : 'Contraer menú');

  };

  const syncResponsiveLayout = () => {
    if (mobile.matches) {
      document.body.classList.remove('sidebar-collapsed');
      if (toggle) toggle.setAttribute('aria-label', 'Abrir menú');
      closeMobileNav();
      return;
    }

    sidebar?.classList.remove('is-open');
    document.body.classList.remove('nav-open');
    if (sidebar) sidebar.inert = false;
    setDesktopCollapsed(true);
    if (backdrop) backdrop.setAttribute('aria-hidden', 'true');
  };

  mobile.addEventListener('change', syncResponsiveLayout);
  syncResponsiveLayout();
  window.addEventListener('pageshow', event => {
    if (event.persisted) syncResponsiveLayout();
  });

  toggle?.addEventListener('click', () => {
    if (mobile.matches) {
      const expanded = toggle.getAttribute('aria-expanded') === 'true';
      if (expanded) closeMobileNav(); else openMobileNav();
      syncNavigation();
      return;
    }

    const collapsed = document.body.classList.contains('sidebar-collapsed');
    setDesktopCollapsed(!collapsed);
  });

  backdrop?.addEventListener('click', closeMobileNav);

  sidebar?.querySelectorAll('a[href]').forEach(link => {
    link.addEventListener('click', () => {
      if (mobile.matches) closeMobileNav();
    });
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Tab' && mobile.matches && toggle?.getAttribute('aria-expanded') === 'true' && sidebar) {
      const links = [...sidebar.querySelectorAll('a[href]')];
      const first = links[0];
      const last = links[links.length - 1];
      if (!sidebar.contains(document.activeElement) || (!event.shiftKey && document.activeElement === last)) {
        event.preventDefault(); first?.focus();
      } else if (event.shiftKey && document.activeElement === first) {
        event.preventDefault(); last?.focus();
      }
    }

    if (event.key === 'Escape' && mobile.matches && toggle?.getAttribute('aria-expanded') === 'true') {
      closeMobileNav();
      toggle.focus();
    }
  });
  const saleToast = document.querySelector('[data-sale-toast]');
  if (saleToast) {
    let toastTimer;
    const hideToast = () => {
      saleToast.classList.remove('is-visible');
      if (toastTimer) window.clearTimeout(toastTimer);
    };
    const openTicket = () => {
      const url = saleToast.dataset.ticketUrl;
      if (url) window.location.href = url;
    };
    setTimeout(() => saleToast.classList.add('is-visible'), 80);
    toastTimer = window.setTimeout(hideToast, 3000);
    saleToast.querySelectorAll('[data-open-ticket]').forEach(button => button.addEventListener('click', event => {
      event.stopPropagation();
      openTicket();
    }));
    saleToast.querySelectorAll('[data-close-sale-toast]').forEach(button => button.addEventListener('click', event => {
      event.stopPropagation();
      hideToast();
    }));
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') hideToast();
    });
  }
  const systemToast = document.querySelector('[data-system-toast]');
  if (systemToast) {
    let dismissTimer;
    const dismiss = () => {
      window.clearTimeout(dismissTimer);
      systemToast.classList.add('is-leaving');
      window.setTimeout(() => systemToast.remove(), 220);
    };
    dismissTimer = window.setTimeout(dismiss, 3000);
    systemToast.querySelector('[data-close-system-toast]')?.addEventListener('click', dismiss);
    systemToast.addEventListener('keydown', event => {
      if (event.key === 'Escape') dismiss();
    });
  }
  const feedbackDialog = document.getElementById('system-feedback-dialog');
  if (feedbackDialog) {
    const resumeForm = () => {
      const productDialog = document.querySelector('.product-modal[data-reopen]');
      if (productDialog && !productDialog.open) {
        productDialog.showModal?.();
        productDialog.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
        return;
      }
      const categoryEdit = document.querySelector('.categories-page .cat-edit[data-reopen] > summary');
      if (categoryEdit) {
        categoryEdit.click();
        return;
      }
      const inlineEdit = document.querySelector('details[data-reopen] input:not([type="hidden"]), details[open] input:not([type="hidden"])');
      if (inlineEdit) {
        inlineEdit.focus();
        return;
      }
      const createDialog = document.querySelector('.create-dialog[data-reopen]');
      if (createDialog && !createDialog.open) {
        createDialog.showModal?.();
        createDialog.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
      }
    };
    feedbackDialog.querySelector('[data-dismiss-feedback]')?.addEventListener('click', () => feedbackDialog.close());
    feedbackDialog.addEventListener('close', resumeForm, {once:true});
    feedbackDialog.showModal?.();
  }
  const printTicket = () => window.print();
  const saveTicketAsPdf = () => {
    const previousTitle = document.title;
    const ticketNumber = document.querySelector('.ticket-meta strong')?.textContent?.trim() || 'ticket';
    document.title = ticketNumber.replace(/[^a-zA-Z0-9áéíóúÁÉÍÓÚñÑ# _-]/g, '').replace(/\s+/g, '-');
    const restoreTitle = () => {
      document.title = previousTitle;
      window.removeEventListener('afterprint', restoreTitle);
    };
    window.addEventListener('afterprint', restoreTitle, {once: true});
    window.print();
    window.setTimeout(restoreTitle, 1500);
  };
  document.querySelectorAll('[data-print-ticket], [data-print]').forEach(button => button.addEventListener('click', printTicket));
  document.querySelectorAll('[data-save-pdf]').forEach(button => button.addEventListener('click', saveTicketAsPdf));
  const confirmDialog = document.getElementById('system-confirm-dialog');
  const confirmMessage = confirmDialog?.querySelector('#system-confirm-message');
  const confirmAccept = confirmDialog?.querySelector('[data-confirm-accept]');
  let pendingConfirmation = null;
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.matches('form[data-confirm]')) return;
    if (form.dataset.confirmApproved === '1') {
      delete form.dataset.confirmApproved;
      return;
    }
    event.preventDefault();
    pendingConfirmation = form;
    if (!confirmDialog || typeof confirmDialog.showModal !== 'function') return;
    confirmMessage.textContent = form.dataset.confirm || 'Confirma que deseas continuar.';
    const destructive = /desactiv|elimin|borr|anul|cancel|rechaz/i.test(confirmMessage.textContent);
    confirmAccept.classList.toggle('is-danger', destructive);
    confirmAccept.style.background = destructive ? '#ad2940' : '#166b50';
    confirmDialog.showModal();
  });
  confirmDialog?.querySelector('[data-confirm-cancel]')?.addEventListener('click', () => {
    pendingConfirmation = null;
    confirmDialog.close();
  });
  confirmDialog?.querySelector('[data-confirm-accept]')?.addEventListener('click', () => {
    const form = pendingConfirmation;
    pendingConfirmation = null;
    confirmDialog.close();
    if (!form) return;
    form.dataset.confirmApproved = '1';
    form.requestSubmit();
  });
  const timers = new WeakMap();
  const invalidate=form=>{if(form?.matches('[data-pos]'))return;const button=form?.querySelector('[data-confirm-sale]');if(button){button.disabled=true;form.dataset.revision=String(Number(form.dataset.revision||0)+1);form.querySelector('[name=accepted_total]').value='';}};
  document.addEventListener('input',event=>invalidate(event.target.form));
  document.addEventListener('change',event=>invalidate(event.target.form));
  document.querySelectorAll('[data-quote]').forEach(button=>button.addEventListener('click',async()=>{
    const form=button.form;const output=form.querySelector('[data-total]');const revision=form.dataset.revision||'0';
    button.disabled=true;
    try{
      const response=await fetch(form.dataset.quoteUrl,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'},credentials:'same-origin'});
      const data=await response.json();
      if(!response.ok)throw new Error(Object.values(data.errors||{}).flat().join(' ')||'No se pudo calcular el total.');
      if((form.dataset.revision||'0')!==revision)throw new Error('Los datos cambiaron. Calcula nuevamente el total.');
      output.textContent=`${data.moneda_codigo}: subtotal ${data.subtotal} · descuento por sellos ${data.descuento_sellos} · descuento manual ${data.descuento_manual} · total ${data.total} · saldo aplicado ${data.saldo_aplicable} · por cobrar ${data.por_cobrar}`;
      form.querySelector('[data-confirm-sale]').disabled=false;
      form.querySelector('[name=accepted_total]').value=data.total;
    }catch(error){output.textContent=error.message;}finally{button.disabled=false;}
  }));
  document.addEventListener('input', event => {
    const input = event.target.closest('[data-item-search]');
    if (!input) return;
    clearTimeout(timers.get(input));
    const line = input.closest('[data-line]');
    const picker = input.closest('[data-item-picker]');
    const select = (line || picker)?.querySelector('[data-item-result]');
    if (!select) return;
    if (line) line.querySelector('[data-item-id]').value = '';
    if (picker) picker.querySelector('[data-add-selected-item]').disabled = true;
    const term = input.value.trim();
    select.replaceChildren(new Option(picker ? 'Buscando…' : 'Selecciona un resultado', ''));
    if (term.length < 2) return;
    timers.set(input, setTimeout(async () => {
      const url = new URL(input.form.dataset.itemUrl);
      url.searchParams.set('term', term);
      const category=input.form.querySelector('[data-category-filter]')?.value;if(category)url.searchParams.set('categoria',category);
      const origin=input.form.dataset.transferForm ? input.form.querySelector('[name="origen"]')?.value : null;
      if(origin)url.searchParams.set('almacen',origin);
      try {
        const response = await fetch(url, {headers:{Accept:'application/json'}, credentials:'same-origin'});
        if (!response.ok) throw new Error('No se pudo consultar el catálogo.');
        const items = await response.json();
        if (input.value.trim() !== term) return;
        select.replaceChildren(new Option(picker ? 'Selecciona el producto que deseas añadir' : 'Selecciona un resultado', ''));
        for (const item of items) {
          if (input.form.hasAttribute('data-products-only') && item.tipo !== 'producto') continue;
          const option = new Option(`${item.nombre} · ${item.tipo}${item.stock !== undefined ? ' · disponible: '+item.stock : ''}`, `${item.tipo}:${item.id}`);
          option.item = item;
          select.add(option);
        }
        const message=select.options.length > 1 ? 'Selecciona un resultado para añadirlo.' : 'No se encontraron productos con ese texto.';
        if (picker) picker.querySelector('[data-picker-status]').textContent=message;
        else line.querySelector('[data-price]').textContent=message;
      } catch (error) {
        if (picker) picker.querySelector('[data-picker-status]').textContent=error.message;
        else line.querySelector('[data-price]').textContent=error.message;
      }
    }, 300));
  });
  document.querySelectorAll('[data-client-search]').forEach(input=>input.addEventListener('input',()=>{
    clearTimeout(timers.get(input));const term=input.value.trim();if(term.length<2)return;
    timers.set(input,setTimeout(async()=>{
      const url=new URL(input.form.dataset.clientUrl);url.searchParams.set('term',term);
      try{const response=await fetch(url,{headers:{Accept:'application/json'}});if(!response.ok)return;const rows=await response.json();if(input.value.trim()!==term)return;const select=input.form.querySelector('[name=id_cliente]');select.replaceChildren(new Option('Venta sin cliente',''));rows.forEach(row=>select.add(new Option(row.nombre_cliente,row.id_cliente)));}
      catch{input.setCustomValidity('No se pudo buscar el cliente. Intenta nuevamente.');return;}
      input.setCustomValidity('');
    },300));
  }));
  document.addEventListener('change', event => {
    const origin = event.target.closest('form[data-transfer-form] [name="origen"]');
    if (origin) {
      const form = origin.form;
      const refreshStock = async () => {
        for (const line of form.querySelectorAll('[data-line]')) {
          const title = line.querySelector('[data-line-title]')?.textContent?.trim();
          if (!title) continue;
          const url = new URL(form.dataset.itemUrl);
          url.searchParams.set('term', title);
          url.searchParams.set('almacen', origin.value);
          try {
            const response = await fetch(url, {headers:{Accept:'application/json'}, credentials:'same-origin'});
            if (!response.ok) continue;
            const item = (await response.json()).find(row => String(row.id) === line.dataset.productId);
            const count = Number(item?.stock ?? 0);
            line.querySelector('[data-line-stock]').textContent = `${count} unidades`;
            line.querySelector('[data-price]').textContent = item ? `Disponible en el nuevo origen: ${count} unidades.` : 'No se encontró disponibilidad para este producto en el origen seleccionado.';
            const all = line.querySelector('[data-transfer-all]');
            if (all) { all.dataset.stock = String(count); all.disabled = count < 1; all.textContent = `Transferir todo (${count})`; }
          } catch {}
        }
      };
      refreshStock();
    }
    const unitSelect = event.target.closest('[data-line-unit]');
    if (unitSelect) {
      const custom = unitSelect.closest('[data-line]').querySelector('[data-custom-unit-wrap]');
      custom.hidden = unitSelect.value !== 'otro';
      custom.querySelector('[data-custom-unit]').required = !custom.hidden;
      return;
    }
    const select = event.target.closest('[data-item-result]');
    if (!select) return;
    const line = select.closest('[data-line]');
    const item = select.selectedOptions[0]?.item;
    const picker = select.closest('[data-item-picker]');
    if (picker) {
      picker.querySelector('[data-add-selected-item]').disabled = !item;
      picker.querySelector('[data-picker-status]').textContent = item ? `${item.nombre} seleccionado · ${item.stock ?? 0} disponibles en el origen.` : 'Selecciona un resultado para continuar.';
      return;
    }
    line.querySelector('[data-item-id]').value = item?.id || '';
    if (line.querySelector('[data-item-type]')) line.querySelector('[data-item-type]').value = item?.tipo || 'producto';
    if (item?.id_almacen && line.querySelector('[data-warehouse]')) line.querySelector('[data-warehouse]').value = item.id_almacen;
    line.querySelector('[data-price]').textContent = item ? `Precio de catálogo en moneda principal: ${Number(item.precio_venta).toFixed(2)}` : '';
  });
  document.addEventListener('click', event => {
    const transferAll = event.target.closest('[data-transfer-all]');
    if (transferAll) {
      const quantity = transferAll.closest('[data-line]').querySelector('[data-line-quantity]');
      quantity.value = transferAll.dataset.stock || '0';
      quantity.dispatchEvent(new Event('input', {bubbles:true}));
      return;
    }
    const add = event.target.closest('[data-add-line]');
    const remove = event.target.closest('[data-remove-line]');
    const addSelected = event.target.closest('[data-add-selected-item]');
    if (!add && !remove && !addSelected) return;
    if (addSelected) {
      const form = addSelected.closest('form');
      const picker = addSelected.closest('[data-item-picker]');
      const selected = picker.querySelector('[data-item-result]').selectedOptions[0];
      const item = selected?.item;
      if (!item) return;
      const container = form.querySelector('[data-lines]');
      if ([...container.querySelectorAll('[data-line]')].some(row => row.dataset.productId === String(item.id))) {
        picker.querySelector('[data-picker-status]').textContent = 'Este producto ya está añadido. Ajusta su cantidad en la línea existente.';
        return;
      }
      const row = form.querySelector('[data-line-template]').content.firstElementChild.cloneNode(true);
      row.dataset.productId = item.id;
      row.querySelector('[data-item-id]').value = item.id;
      row.querySelector('[data-line-title]').textContent = item.nombre;
      row.querySelector('[data-price]').textContent = `Precio de catálogo: S/ ${Number(item.precio_venta || 0).toFixed(2)}${item.stock !== undefined ? ` · ${item.stock} disponibles en el almacén de origen` : ''}`;
      if (row.querySelector('[data-line-stock]')) row.querySelector('[data-line-stock]').textContent = `${item.stock ?? 0} unidades`;
      const allButton = row.querySelector('[data-transfer-all]');
      if (allButton) {
        allButton.dataset.stock = String(item.stock ?? 0);
        allButton.disabled = Number(item.stock ?? 0) < 1;
        allButton.textContent = `Transferir todo (${item.stock ?? 0})`;
      }
      container.append(row);
      const index = container.querySelectorAll('[data-line]').length - 1;
      row.querySelector('[data-item-id]').name = `productos[${index}][id_producto]`;
      row.querySelector('[data-line-quantity]').name = `productos[${index}][cantidad]`;
      row.querySelector('[data-line-unit]').name = `productos[${index}][unidad_medida]`;
      row.querySelector('[data-custom-unit]').name = `productos[${index}][unidad_personalizada]`;
      row.querySelector('[data-line-cost]')?.setAttribute('name', `productos[${index}][costo_unitario]`);
      row.querySelector('[data-line-warehouse]')?.setAttribute('name', `productos[${index}][id_almacen]`);
      picker.querySelector('[data-item-search]').value = '';
      picker.querySelector('[data-item-result]').replaceChildren(new Option('Escribe para buscar y selecciona un producto', ''));
      addSelected.disabled = true;
      picker.querySelector('[data-picker-status]').textContent = `${item.nombre} añadido. Busca otro producto para continuar.`;
      invalidate(form);
      picker.querySelector('[data-item-search]').focus();
      return;
    }
    const form = (add || remove).closest('form');
    const container = form.querySelector('[data-lines]');
    invalidate(form);
    if (add) {
      const clone = container.querySelector('[data-line]').cloneNode(true);
      clone.querySelectorAll('input').forEach(input => { input.value = input.type === 'number' ? '1' : (input.hasAttribute('data-item-type') ? 'producto' : ''); });
      clone.querySelector('[data-item-result]').replaceChildren(new Option('Selecciona un resultado', ''));
      clone.querySelector('[data-price]').textContent = '';
      container.append(clone);
      clone.querySelector('input').focus();
    } else if (container.children.length > 1 || container.hasAttribute('data-allow-empty')) remove.closest('[data-line]').remove();
    for (const [index,line] of [...container.children].entries()) {
      line.querySelectorAll('[name]').forEach(input => { input.name = input.name.replace(/\[\d+\]/,`[${index}]`); });
    }
  });
  document.querySelectorAll('form [data-restored-lines]').forEach(script => {
    const form = script.closest('form');
    const container = form?.querySelector('[data-lines]');
    const template = form?.querySelector('[data-line-template]');
    if (!container || !template) return;
    let restored = [];
    try { restored = JSON.parse(script.textContent || '[]'); } catch {}
    restored.forEach((item, index) => {
      const row = template.content.firstElementChild.cloneNode(true);
      row.dataset.productId = item.id;
      row.querySelector('[data-item-id]').value = item.id;
      row.querySelector('[data-item-id]').name = `productos[${index}][id_producto]`;
      row.querySelector('[data-line-title]').textContent = item.nombre;
      row.querySelector('[data-line-quantity]').value = item.cantidad || 1;
      row.querySelector('[data-line-quantity]').name = `productos[${index}][cantidad]`;
      const unit = row.querySelector('[data-line-unit]');
      const allowed = [...unit.options].some(option => option.value === item.unidad_medida);
      unit.value = allowed ? (item.unidad_medida || 'unidad') : 'otro';
      row.querySelector('[data-line-unit]').name = `productos[${index}][unidad_medida]`;
      const custom = row.querySelector('[data-custom-unit-wrap]');
      const customValue = item.unidad_personalizada || (allowed ? '' : item.unidad_medida);
      custom.hidden = unit.value !== 'otro';
      custom.querySelector('[data-custom-unit]').required = !custom.hidden;
      custom.querySelector('[data-custom-unit]').value = customValue || '';
      custom.querySelector('[data-custom-unit]').name = `productos[${index}][unidad_personalizada]`;
      row.querySelector('[data-line-cost]')?.setAttribute('name', `productos[${index}][costo_unitario]`);
      if (row.querySelector('[data-line-cost]')) row.querySelector('[data-line-cost]').value = item.costo_unitario || '';
      const lineWarehouse = row.querySelector('[data-line-warehouse]');
      if (lineWarehouse) { lineWarehouse.name = `productos[${index}][id_almacen]`; lineWarehouse.value = item.id_almacen || lineWarehouse.value; }
      row.querySelector('[data-price]').textContent = `Producto recuperado · ${item.stock ?? 0} disponibles.`;
      if (row.querySelector('[data-line-stock]')) row.querySelector('[data-line-stock]').textContent = `${item.stock ?? 0} unidades`;
      const all = row.querySelector('[data-transfer-all]');
      if (all) { all.dataset.stock = String(item.stock ?? 0); all.disabled = Number(item.stock ?? 0) < 1; all.textContent = `Transferir todo (${item.stock ?? 0})`; }
      container.append(row);
    });
  });
  document.querySelectorAll('form').forEach(form => form.addEventListener('submit', () => {
    if (form.checkValidity()) form.querySelectorAll('button[type=submit],button:not([type])').forEach(button => { if (!button.name) button.disabled = true; });
  }));
})();
