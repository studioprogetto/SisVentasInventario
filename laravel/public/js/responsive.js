(() => {
    const compact = matchMedia('(max-width:767px), (min-width:768px) and (max-width:1023px) and (orientation:portrait)');
    const compactActions = matchMedia('(max-width:359px)');
    function labelCompactIconActions() {
        if (!compactActions.matches) return;
        document.querySelectorAll('#content .module-actions button, #content .module-actions a, #content .page-actions button, #content .page-actions a, #content .table-actions button, #content .table-actions a, #content .user-actions button, #content .user-actions a, #content .cat-actions button, #content .cat-actions a, #content .inventory-heading-actions button, #content .inventory-heading-actions a').forEach(control => {
            if (![...control.children].some(child => child.classList?.contains('icon'))) return;
            const label = control.textContent.replace(/\s+/g, ' ').trim();
            if (!label) return;
            if (!control.hasAttribute('aria-label')) control.setAttribute('aria-label', label);
            if (!control.hasAttribute('title')) control.title = control.getAttribute('aria-label');
        });
    }
    document.addEventListener('DOMContentLoaded', labelCompactIconActions, {once:true});
    compactActions.addEventListener('change', labelCompactIconActions);
    document.addEventListener('inventory:updated', labelCompactIconActions);
    document.addEventListener('search:updated', labelCompactIconActions);
    document.addEventListener('alpine:init', () => {
        Alpine.data('recordRow', () => ({
            open: false,
            toggle() { this.open = !this.open; },
            get expanded() { return this.open ? 'true' : 'false'; }
        }));
        function prepareTables() {
            if (!compact.matches) return;
            document.querySelectorAll('#content table:not(.pos-cart):not(.ticket-table)').forEach(table => {
                const cleanHeader = cell => {
                    const sortTitle = cell.querySelector('.sort-column')?.title || '';
                    const titleMatch = sortTitle.match(/\bpor\s+(.+)$/i);
                    return (titleMatch?.[1] || cell.textContent)
                        .replace(/[↕↗↘]/g, '')
                        .replace(/\s+/g, ' ')
                        .trim();
                };
                const labels = Array.from(table.tHead?.rows[0]?.cells || [], cleanHeader);
                if (!labels.length) return;
                const normalize = value => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
                const isSequenceLabel = label => {
                    const value = normalize(label);
                    return String(label ?? '').trim() === '#' || /^(?:n|no|nro|num|numero|item|fila|correlativo|indice|index)(?:\s+(?:de\s+)?(?:fila|item))?$/.test(value) || /^\d+$/.test(value);
                };
                const isOrdinal = label => !normalize(label) || isSequenceLabel(label) || normalize(label) === 'id';
                const isAction = label => /^(?:acciones?|opciones?|operaciones?|comandos?|acciones disponibles)$/.test(normalize(label));
                const preferredName = /\b(?:nombre|producto|articulo|cliente|proveedor|archivo|servicio|descripcion|concepto|razon social|comprobante)\b/;
                for (const cell of table.tHead.rows[0].cells) cell.setAttribute('scope', 'col');
                table.classList.add('adaptive-list');
                for (const body of table.tBodies) for (const row of body.rows) {
                    if (row.hasAttribute('x-data') || row.cells.length < 2) continue;
                    const cells = Array.from(row.cells);
                    const candidates = labels.map((label, index) => ({label, index, text:cells[index]?.textContent.trim() || ''}))
                        .filter(item => item.index < cells.length && !isOrdinal(item.label) && !isAction(item.label) && item.text);
                    const firstNamedValue = cells.findIndex((cell, index) => !isOrdinal(labels[index]) && !isAction(labels[index]) && cell.textContent.trim() && !/^\d+(?:[.,]\d+)?$/.test(cell.textContent.trim()));
                    const primary = candidates.find(item => preferredName.test(normalize(item.label)))?.index ?? candidates.find(item => !/^\d+(?:[.,]\d+)?$/.test(item.text))?.index ?? candidates[0]?.index ?? (firstNamedValue >= 0 ? firstNamedValue : 0);
                    const value = candidates.find(item => item.index !== primary && /\b(?:estado|total|importe|monto|stock|saldo)\b/.test(normalize(item.label)))?.index ?? -1;
                    const toggle = document.createElement('button');
                    toggle.type = 'button';
                    toggle.className = 'record-toggle';
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.setAttribute('x-on:click', 'toggle');
                    toggle.setAttribute('x-bind:aria-expanded', 'expanded');
                    for (const index of new Set([primary, value])) {
                        if (index < 0) continue;
                        const span = document.createElement('span');
                        span.textContent = (cells[index].querySelector('strong') || cells[index]).textContent.replace(/\s+/g, ' ').trim();
                        toggle.append(span);
                    }
                    cells.forEach((cell,index) => {
                        if (isSequenceLabel(labels[index])) {
                            cell.classList.add('adaptive-list__sequence');
                            return;
                        }
                        cell.dataset.field = labels[index] || (cell.querySelector('button, a') ? 'Acciones' : 'Dato');
                    });
                    const heading = row.insertCell(0);
                    heading.className = 'record-heading';
                    heading.append(toggle);
                    row.setAttribute('x-bind:data-expanded','expanded');
                    row.setAttribute('x-data','recordRow');
                }
            });
        }
        prepareTables();
        compact.addEventListener('change',prepareTables);
        document.addEventListener('inventory:updated',prepareTables);
        document.addEventListener('search:updated',prepareTables);
    });
    const cart = document.querySelector('#checkout-sheet');
    if (!cart) return;
    const layout = cart.parentElement;
    const form = layout.closest('form');
    const sheet = document.createElement('dialog');
    sheet.className = 'cart-sheet';
    sheet.setAttribute('aria-label','Carrito de venta');
    form.append(sheet);
    const opener = form.querySelector('[data-show-cart]');
    const mobile = matchMedia('(max-width:1023px)');
    function syncCart() {
        if (mobile.matches) sheet.append(cart);
        else { sheet.close(); layout.append(cart); }
    }
    syncCart();
    mobile.addEventListener('change', syncCart);
    opener.addEventListener('click', () => { sheet.showModal(); opener.setAttribute('aria-expanded','true'); });
    cart.querySelector('[data-dismiss-cart]').addEventListener('click', () => sheet.close());
    sheet.addEventListener('close', () => opener.setAttribute('aria-expanded','false'));
    const total = cart.querySelector('[data-pos-total]');
    const dock = form.querySelector('[data-dock-total]');
    new MutationObserver(() => { dock.textContent = total.textContent; }).observe(total,{childList:true,subtree:true,characterData:true});
})();
