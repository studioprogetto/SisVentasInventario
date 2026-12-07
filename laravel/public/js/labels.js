(() => {
    'use strict';

    const selectionKey = 'studio-label-selection-v1';
    const selected = new Set();
    const productChecks = [...document.querySelectorAll('[data-label-product]')];
    const selectedCount = document.querySelector('[data-selected-count]');
    const feedback = document.querySelector('[data-label-feedback]');
    const printForm = document.querySelector('[data-label-print-form]');
    const maxSelection = 120;

    if (!selectedCount || !printForm) return;

    const announce = (message) => {
        if (!feedback) return;
        feedback.textContent = message;
        feedback.hidden = false;
    };

    const persist = () => {
        selectedCount.textContent = String(selected.size);
        try {
            localStorage.setItem(selectionKey, JSON.stringify([...selected]));
        } catch {
            announce('El navegador no permite guardar la selección entre páginas. Puedes imprimir los productos visibles.');
        }
    };

    let previous = [];
    try {
        const stored = JSON.parse(localStorage.getItem(selectionKey) || '[]');
        if (Array.isArray(stored)) previous = stored;
    } catch {
        try { localStorage.removeItem(selectionKey); } catch { /* almacenamiento bloqueado */ }
    }
    previous.slice(0, maxSelection).forEach((id) => selected.add(String(id)));

    productChecks.forEach((checkbox) => {
        checkbox.checked = selected.has(checkbox.value);
        checkbox.addEventListener('change', () => {
            if (checkbox.checked && !selected.has(checkbox.value) && selected.size >= maxSelection) {
                checkbox.checked = false;
                announce(`Puedes preparar hasta ${maxSelection} etiquetas por tanda. Imprime la selección actual y continúa con la siguiente.`);
                return;
            }
            if (checkbox.checked) selected.add(checkbox.value);
            else selected.delete(checkbox.value);
            persist();
            if (feedback) feedback.hidden = true;
        });
    });

    document.querySelector('[data-select-visible]')?.addEventListener('click', () => {
        let added = 0;
        productChecks.forEach((checkbox) => {
            if (selected.has(checkbox.value)) {
                checkbox.checked = true;
                return;
            }
            if (selected.size >= maxSelection) return;
            checkbox.checked = true;
            selected.add(checkbox.value);
            added++;
        });
        persist();
        announce(added ? `${added} productos visibles añadidos a la selección.` : 'No quedan productos visibles por añadir o alcanzaste el máximo por tanda.');
    });

    document.querySelector('[data-clear-selection]')?.addEventListener('click', () => {
        selected.clear();
        productChecks.forEach((checkbox) => { checkbox.checked = false; });
        persist();
        announce('Selección limpiada. Puedes elegir otros productos.');
    });

    printForm.addEventListener('submit', (event) => {
        printForm.querySelectorAll('[data-selected-id]').forEach((input) => input.remove());
        if (selected.size === 0) {
            event.preventDefault();
            announce('Selecciona al menos un producto antes de preparar las etiquetas.');
            return;
        }
        if (selected.size > maxSelection) {
            event.preventDefault();
            announce(`La selección supera el máximo de ${maxSelection} productos por tanda.`);
            return;
        }
        selected.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = id;
            input.dataset.selectedId = '';
            printForm.append(input);
        });
        const button = printForm.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.textContent = 'Preparando…';
        }
    });

    persist();
})();
