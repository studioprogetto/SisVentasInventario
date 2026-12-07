@if($prefix === 'carrito')
<div data-lines><fieldset class="line card" data-line><legend>Producto o servicio</legend>
<label>Buscar por nombre o código<input type="search" data-item-search autocomplete="off" placeholder="Escribe al menos dos caracteres"></label>
<label>Resultado<select data-item-result required><option value="">Selecciona un resultado</option></select></label>
<input type="hidden" name="carrito[0][id]" data-item-id><input type="hidden" name="carrito[0][tipo]" value="producto" data-item-type>
<label>Cantidad<input type="number" name="carrito[0][cantidad]" min="1" max="100000" value="1" required></label>
<label>Almacén<select name="carrito[0][id_almacen]" data-warehouse>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->nombre }}</option>@endforeach</select></label>
<p data-price role="status"></p><button type="button" data-remove-line>Quitar línea</button></fieldset></div><button type="button" data-add-line>Agregar línea</button>
@else
<div class="item-line-builder" data-item-picker>
    <label>Buscar producto por nombre o código<input type="search" data-item-search autocomplete="off" placeholder="Escribe parte del nombre o el código" minlength="2"></label>
    <label>Producto encontrado<select data-item-result><option value="">Escribe para buscar y selecciona un producto</option></select></label>
    <button type="button" class="btn btn-secondary" data-add-selected-item disabled>Añadir producto</button>
    <p data-picker-status role="status">Busca y añade productos; puedes volver a buscar para agregar más.</p>
</div>
<div data-lines data-allow-empty class="selected-item-lines" aria-live="polite"></div>
<template data-line-template>
    <fieldset class="line card" data-line>
        <legend data-line-title>Producto</legend>
        <input type="hidden" data-item-id>
        <div class="line-entry-grid">
            <label>Cantidad<div class="quantity-control"><input type="number" data-line-quantity min="1" max="100000" value="1" required>@if($prefix === 'transferencia')<button type="button" class="btn btn-secondary" data-transfer-all disabled>Transferir todo</button>@endif</div></label>
            <label>Unidad de medida<select data-line-unit required><option value="unidad">Unidad</option><option value="caja">Caja</option><option value="paquete">Paquete</option><option value="plancha">Plancha</option><option value="botella">Botella</option><option value="bolsa">Bolsa</option><option value="docena">Docena</option><option value="metro">Metro</option><option value="rollo">Rollo</option><option value="otro">Otro</option></select></label>
            <label data-custom-unit-wrap hidden>Especifica la unidad<input type="text" data-custom-unit maxlength="30" placeholder="Ej. bandeja"></label>
            @if($prefix === 'productos' && ($costs ?? false))<label>Costo por unidad de compra<input type="number" data-line-cost min="0" step="0.01" required placeholder="0.00"><small>Precio por la unidad indicada.</small></label>@endif
            @if($prefix === 'productos')<label>Almacén receptor<select data-line-warehouse required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->nombre }}</option>@endforeach</select></label>@endif
            @if($prefix === 'transferencia')<div class="transfer-available"><span>Disponible en el origen</span><strong data-line-stock>—</strong></div>@endif
        </div>
        <div class="line-footer"><p data-price role="status"></p><button type="button" class="btn btn-danger" data-remove-line aria-label="Quitar producto" title="Quitar producto"><x-icon name="ban"/><span class="sr-only">Quitar producto</span></button></div>
    </fieldset>
</template>
<script type="application/json" data-restored-lines>{!! json_encode($restoredLines ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endif
