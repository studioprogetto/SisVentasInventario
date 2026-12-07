(() => {
  const money = n => new Intl.NumberFormat('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2}).format(n);
  const quantity = input => Math.max(0,Number(input?.value)||0);
  function calculations(form) {
    const total=form.querySelector('[data-order-total]');
    if(total){let sum=0;form.querySelectorAll('[data-line]').forEach(line=>{const subtotal=quantity(line.querySelector('[name$="[cantidad]"]'))*quantity(line.querySelector('[name$="[costo_unitario]"]'));sum+=subtotal;let output=line.querySelector('[data-line-subtotal]');if(!output){output=document.createElement('p');output.dataset.lineSubtotal='';line.append(output);}output.textContent='Subtotal: '+money(subtotal);});total.textContent='Total de la orden: '+money(sum)+' (moneda seleccionada)';}
    const date=form.querySelector('[data-arrival-date]');
    if(date && form.querySelector('[data-arrival-weekday]')) form.querySelector('[data-arrival-weekday]').textContent=date.value ? new Date(date.value+'T12:00:00').toLocaleDateString('es-PE',{weekday:'long'}) : '';
    if(!form.matches('[data-receipt-form]'))return;
    const units=[...form.querySelectorAll('[data-received-quantity]')].reduce((n,input)=>n+quantity(input),0);
    const freight=quantity(form.querySelector('[name=transporte]'));
    form.querySelector('[data-receipt-preview]').textContent=units ? `${units} unidades · Transporte ${money(freight)} · Envío estimado por unidad ${money(freight/units)}. El servidor asignará los céntimos restantes sin perder importe.` : 'Registra las unidades recibidas.';
    form.querySelectorAll('.receipt-line').forEach(line=>{const count=[...line.querySelectorAll('[data-received-quantity]')].reduce((n,input)=>n+quantity(input),0);line.querySelector('[data-receipt-line-preview]').textContent=units && count ? `Costo unitario estimado: ${money(Number(line.dataset.cost)+freight/units)} en la moneda de compra.` : '';});
  }
  document.addEventListener('input',event=>{if(event.target.form)calculations(event.target.form);});
  document.addEventListener('change',event=>{if(event.target.form)calculations(event.target.form);});
  document.addEventListener('click',event=>{if(event.target.closest('[data-add-line],[data-remove-line]')){const form=event.target.closest('form');if(form)setTimeout(()=>calculations(form),0);}});
  const pending=new WeakMap();
  document.addEventListener('input',event=>{
    const container=event.target.closest('[data-product-identity]');
    if(!container || !['nombre','codigo_barra'].includes(event.target.name))return;
    const previous=pending.get(container);clearTimeout(previous?.timer);previous?.controller?.abort();
    const state={controller:new AbortController()};pending.set(container,state);
    state.timer=setTimeout(async()=>{
      let message=container.querySelector('.duplicate-message');if(!message){message=document.createElement('p');message.className='duplicate-message';message.setAttribute('role','status');container.append(message);}
      const url=new URL(container.dataset.productIdentity);for(const key of ['nombre','codigo_barra'])url.searchParams.set(key,container.querySelector(`[name=${key}]`)?.value||'');if(container.dataset.productId)url.searchParams.set('except',container.dataset.productId);
      try{const response=await fetch(url,{headers:{Accept:'application/json'},signal:state.controller.signal});if(!response.ok)throw new Error();const duplicate=await response.json();message.textContent=duplicate ? `Este producto ya se encuentra registrado (#${duplicate.id}: ${duplicate.nombre}). Verifica la información antes de continuar.` : '';}
      catch(error){if(error.name!=='AbortError')message.textContent='No se pudo comprobar el nombre ahora. Se validará al guardar.';}
    },300);
  });
  function charts(){
    if(!window.Chart)return;
    document.querySelectorAll('[data-expense-chart]').forEach(canvas=>{
      Chart.getChart(canvas)?.destroy();const points=JSON.parse(canvas.dataset.points);let empty=canvas.parentElement.querySelector('[data-empty-chart]');if(!points.length){if(!empty){empty=document.createElement('p');empty.dataset.emptyChart='';empty.textContent='Sin gastos registrados en este período.';canvas.parentElement.append(empty);}canvas.hidden=true;return;}if(empty)empty.remove();canvas.hidden=false;const colors=getComputedStyle(document.documentElement);const text=colors.getPropertyValue('--text').trim();
      new Chart(canvas,{type:canvas.dataset.expenseChart,data:{labels:points.map(row=>row.fecha||row.nombre),datasets:[{label:'Gastos PEN',data:points.map(row=>Number(row.importe)),borderColor:'#5288ed',backgroundColor:canvas.dataset.expenseChart==='line'?'#5288ed33':['#5288ed','#238b70','#cc7a31','#9b6fca','#d0617f'],fill:true,tension:.25}]},options:{responsive:true,maintainAspectRatio:false,animation:false,plugins:{legend:{display:canvas.dataset.expenseChart!=='line',labels:{color:text}}},...(canvas.dataset.expenseChart==='line'?{scales:{x:{ticks:{color:text}},y:{beginAtZero:true,ticks:{color:text}}}}:{})}});
    });
  }
  // Sorting is explicitly scoped to the visible page; server filters/pagination remain authoritative.
  function sorting(){document.querySelectorAll('#content .table-wrap table:not(.pos-cart):not(.ticket-table)').forEach(table=>{
    [...(table.tHead?.rows[0]?.cells||[])].forEach((cell,index)=>{if(cell.querySelector('button,a') || /acciones|detalle/i.test(cell.textContent))return;const label=cell.textContent.trim();const button=document.createElement('button');button.type='button';button.className='sort-column';button.textContent=label+' ↕';button.title='Ordenar esta página por '+label;cell.replaceChildren(button);button.addEventListener('click',()=>{const ascending=cell.getAttribute('aria-sort')!=='ascending';table.querySelectorAll('th[aria-sort]').forEach(h=>h.removeAttribute('aria-sort'));cell.setAttribute('aria-sort',ascending?'ascending':'descending');const body=table.tBodies[0];const rows=[...body.rows];const value=row=>row.cells[index+(row.cells[0]?.classList.contains('record-heading')?1:0)]?.textContent.trim()||'';rows.sort((a,b)=>value(a).localeCompare(value(b),'es',{numeric:true})*(ascending?1:-1)).forEach(row=>body.append(row));});});
  });}
  document.addEventListener('DOMContentLoaded',()=>{charts();sorting();document.querySelectorAll('form').forEach(calculations);});
  document.addEventListener('search:updated',()=>{charts();sorting();});
  document.addEventListener('inventory:updated',sorting);
  new MutationObserver(charts).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});
})();

;(() => {
 const atmosphere = document.querySelector('.seasonal-atmosphere');
 const drawer = document.querySelector('[data-season-drawer]');
 const banner = drawer?.querySelector('.season-greeting');
 const toggle = drawer?.querySelector('[data-toggle-season]');
 if (!atmosphere) return;
 const date = atmosphere.dataset.seasonDate;
 let dismissed = false;
 try { dismissed = localStorage.getItem('season-hidden') === date; } catch (_) {}
 const logo = document.querySelector('.brand-logo');
 const icons = { birthday:'🎈', christmas:'🎄', 'new-year':'✨', peru:'🇵🇪', valentine:'💝', remembrance:'🌼', saints:'🕯️', criolla:'♫', earth:'🌎', spring:'🌷', everyday:'✦' };
 if (logo && !logo.querySelector('.brand-season')) { const badge = document.createElement('span'); badge.className='brand-season'; badge.setAttribute('aria-hidden','true'); badge.textContent=banner?.querySelector('.season-symbol')?.textContent || icons[atmosphere.dataset.season] || icons.everyday; logo.append(badge); }
 if (dismissed) { drawer?.remove(); atmosphere.classList.add('season-dismissed'); }
 toggle?.addEventListener('click', () => {
   const open = toggle.getAttribute('aria-expanded') !== 'true';
   toggle.setAttribute('aria-expanded', String(open));
   if (banner) banner.hidden = !open;
   drawer?.classList.toggle('is-open', open);
 });
 drawer?.querySelector('[data-close-season]')?.addEventListener('click', () => {
   if (banner) banner.hidden = true;
   toggle?.setAttribute('aria-expanded', 'false');
   drawer.classList.remove('is-open');
   toggle?.focus();
 });
 banner?.querySelector('[data-hide-season]')?.addEventListener('click', () => { drawer?.remove(); atmosphere.classList.add('season-dismissed'); document.querySelector('.brand-season')?.remove(); try { localStorage.setItem('season-hidden', date); } catch (_) {} });
})();
