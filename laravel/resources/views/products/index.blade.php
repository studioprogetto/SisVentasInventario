@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/products-index.css') }}?v={{ filemtime(public_path('css/products-index.css')) }}">
@endpush

@section('title', 'Inventario — '.config('business.name'))

@section('content')
@php
    $warehouseFilter = request('id_almacen');
    $activeState = request('estado', 'activos');
    $money = fn ($amount) => 'S/ '.number_format((float) $amount, 2, '.', ',');
@endphp
<section class="inventory-page" aria-labelledby="inventory-title">
    <header class="inventory-heading">
        <div>
            <span class="inventory-eyebrow"><span></span> Control de existencias</span>
            <h1 id="inventory-title">Inventario</h1>
            <p>Consulta productos, disponibilidad y alertas de reposición.</p>
        </div>
        <div class="inventory-heading-actions">
            <a class="inventory-button inventory-button-soft inventory-button--excel" href="{{ route('reports.show', 'inventario') }}?formato=xlsx" aria-label="Exportar inventario a Excel" title="Exportar inventario a Excel">
                <x-icon name="spreadsheet"/><span class="inventory-button__label">Excel</span>
            </a>
            <a class="inventory-button inventory-button-soft inventory-button--pdf" href="{{ route('reports.show', 'inventario') }}?formato=pdf" aria-label="Exportar inventario a PDF" title="Exportar inventario a PDF">
                <x-icon name="file-pdf"/><span class="inventory-button__label">PDF</span>
            </a>
            <a class="inventory-button inventory-button-soft inventory-button--labels" href="{{ route('products.labels') }}" aria-label="Preparar etiquetas" title="Preparar etiquetas">
                <x-icon name="tag"/><span class="inventory-button__label">Preparar etiquetas</span>
            </a>
            <a class="inventory-button inventory-button-soft inventory-button--state" href="{{ route('products.index', ['estado' => $activeState === 'activos' ? 'inactivos' : 'activos']) }}" aria-label="{{ $activeState === 'activos' ? 'Ver inactivos' : 'Ver activos' }}" title="{{ $activeState === 'activos' ? 'Ver inactivos' : 'Ver activos' }}">
                <x-icon name="box"/>
                <span class="inventory-button__label">{{ $activeState === 'activos' ? 'Ver inactivos' : 'Ver activos' }}</span>
            </a>
            @can('productos_crear')
                <button class="inventory-button inventory-button-primary" type="button" data-open-product-modal="new-product-modal" aria-label="Nuevo producto" title="Nuevo producto"><x-icon name="plus"/><span class="inventory-button__label">Nuevo producto</span></button>
            @endcan
        </div>
    </header>

    

    <section class="inventory-filter-panel" aria-label="Filtros de inventario">
        <form method="GET" action="{{ route('products.index') }}" class="inventory-filter-form">
            <input type="hidden" name="per_page" value="{{ $products->perPage() }}" data-inventory-page-size>
            <label class="inventory-filter inventory-search" for="inventory-search">
                <span>Buscar producto</span>
                <span class="inventory-control"><x-icon name="search"/><input id="inventory-search" type="search" name="q" value="{{ request('q') }}" placeholder="Nombre, descripción o código" maxlength="100"></span>
            </label>
            <label class="inventory-filter" for="inventory-category">
                <span>Categoría</span>
                <select id="inventory-category" name="id_categoria" class="inventory-control"><option value="">Todas</option>@foreach($categories as $category)<option value="{{ $category->id_categoria }}" @selected((string) request('id_categoria') === (string) $category->id_categoria)>{{ $category->nombre }}</option>@endforeach</select>
            </label>
            <label class="inventory-filter" for="inventory-warehouse">
                <span>Almacén</span>
                <select id="inventory-warehouse" name="id_almacen" class="inventory-control"><option value="">Todos</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((string) $warehouseFilter === (string) $warehouse->id)>{{ $warehouse->nombre }}</option>@endforeach</select>
            </label>
            <label class="inventory-filter" for="inventory-sort">
                <span>Ordenar por</span>
                <select id="inventory-sort" name="orden" class="inventory-control">
                    <option value="nombre" @selected(request('orden', 'nombre') === 'nombre')>Nombre A–Z</option>
                    <option value="precio_asc" @selected(request('orden') === 'precio_asc')>Menor precio</option>
                    <option value="precio_desc" @selected(request('orden') === 'precio_desc')>Mayor precio</option>
                    <option value="stock_asc" @selected(request('orden') === 'stock_asc')>Menor stock</option>
                    <option value="stock_desc" @selected(request('orden') === 'stock_desc')>Mayor stock</option>
                </select>
            </label>
            <label class="inventory-status-filter"><input type="checkbox" name="bajo" value="1" @checked(request()->boolean('bajo'))><span class="inventory-switch" aria-hidden="true"></span><span>Solo stock bajo</span></label>
            <input type="hidden" name="estado" value="{{ $activeState }}">
            <div class="inventory-filter-actions"><button class="inventory-button inventory-button-primary" type="submit"><x-icon name="search"/> Aplicar</button><a class="inventory-button inventory-button-soft" href="{{ route('products.index', ['estado' => $activeState]) }}">Limpiar</a></div>
        </form>
    </section>

    <div class="inventory-results-bar">
        <p>Mostrando <strong>{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}</strong> de <strong>{{ $products->total() }}</strong> productos</p>
        <div class="inventory-view-controls" role="group" aria-label="Tipo de vista">
            <button type="button" class="is-active" data-inventory-view="grid" aria-pressed="true"><span aria-hidden="true">▦</span> Tarjetas</button>
            <button type="button" data-inventory-view="table" aria-pressed="false"><span aria-hidden="true">▤</span> Tabla</button>
        </div>
    </div>

    <div class="inventory-product-grid" data-products-grid>
        @forelse($products as $product)
            @php
                $stock = $warehouseFilter ? (int) ($product->stock_scope_sum ?? 0) : (int) ($product->stock_total ?? 0);
                $isLow = $stock <= (int) $product->stock_minimo;
                $imageUrl = route('products.image', $product->id_producto);
            @endphp
            <article class="inventory-product-card">
                <div class="inventory-product-art">
                    <img src="{{ $imageUrl }}" alt="Imagen de {{ $product->nombre }}" loading="lazy" data-image-fallback="{{ asset('img/logo.png') }}">
                </div>
                <div class="inventory-product-body">
                    <h2 title="{{ $product->nombre }}">{{ $product->nombre }}</h2>
                    <div class="inventory-product-metrics">
                        <div class="inventory-price-value"><span>Precio</span><strong>{{ $money($product->precio_venta) }}</strong></div>
                        <div class="inventory-stock-value"><span>Cantidad</span><strong class="{{ $isLow ? 'is-low' : '' }}">{{ number_format($stock) }}</strong></div>
                    </div>
                </div>
                <footer class="inventory-card-actions">
                    @can('productos_ver_detalle')<a href="{{ route('products.ledger', $product->id_producto) }}" class="inventory-action-link inventory-action-icon" aria-label="Ver Kardex de {{ $product->nombre }}" title="Kardex"><x-icon name="eye"/><span class="sr-only">Kardex</span></a>@endcan
                    <a href="{{ route('products.labels', ['ids' => [$product->id_producto]]) }}" class="inventory-action-link inventory-action-icon" aria-label="Imprimir etiqueta de {{ $product->nombre }}" title="Etiqueta" target="_blank" rel="noopener"><x-icon name="tag"/><span class="sr-only">Etiqueta</span></a>
                    @can('productos_editar')<button type="button" class="inventory-action-link inventory-action-icon btn-success inventory-icon-action" aria-label="Editar {{ $product->nombre }}" title="Editar" data-open-product-modal="product-modal-{{ $product->id_producto }}"><x-icon name="edit"/><span class="sr-only">Editar</span></button>@endcan
                    @can('productos_cambiar_estado')<form method="POST" action="{{ route('products.state', $product->id_producto) }}" data-confirm="¿{{ $product->activo ? 'Desactivar' : 'Activar' }} este producto?">@csrf @method('PATCH')<input type="hidden" name="activo" value="{{ $product->activo ? 0 : 1 }}"><button class="inventory-action-link inventory-action-icon inventory-icon-action {{ $product->activo ? 'is-danger' : 'is-success' }}" type="submit" aria-label="{{ $product->activo ? 'Desactivar' : 'Activar' }} {{ $product->nombre }}" title="{{ $product->activo ? 'Desactivar' : 'Activar' }}"><x-icon :name="$product->activo ? 'ban' : 'check-circle'"/><span class="sr-only">{{ $product->activo ? 'Desactivar' : 'Activar' }}</span></button></form>@endcan
                </footer>
            </article>
        @empty
            <div class="inventory-empty"><span aria-hidden="true">⌕</span><h2>No hay productos que coincidan</h2><p>Prueba cambiando los filtros o busca por otro nombre o código.</p></div>
        @endforelse
    </div>

    <div class="inventory-table-wrap" data-products-table hidden>
        <table class="inventory-table">
            <thead><tr><th>N.º</th><th>Producto</th><th>Categoría</th><th>Almacén</th><th>Precio</th><th>Stock / mínimo</th><th>Acciones</th></tr></thead>
            <tbody>
            @forelse($products as $product)
                @php $stock = $warehouseFilter ? (int) ($product->stock_scope_sum ?? 0) : (int) ($product->stock_total ?? 0); $isLow = $stock <= (int) $product->stock_minimo; @endphp
                <tr>
                    <td>{{ ($products->firstItem() ?? 1) + $loop->index }}</td>
                    <td><div class="inventory-table-product"><img src="{{ route('products.image', $product->id_producto) }}" alt="" loading="lazy" data-image-fallback="{{ asset('img/logo.png') }}"><span><strong>{{ $product->nombre }}</strong><small>{{ $product->codigo_barra ?: 'Sin código' }}</small></span></div></td>
                    <td>{{ $product->categoria?->nombre ?? 'Sin categoría' }}</td><td>{{ $product->almacen?->nombre ?? 'No asignado' }}</td><td>{{ $money($product->precio_venta) }}</td>
                    <td class="{{ $isLow ? 'is-low' : '' }}">{{ number_format($stock) }} / {{ number_format((int) $product->stock_minimo) }}</td>
                    <td class="inventory-table-actions">
                        @can('productos_ver_detalle')<a class="inventory-action-link inventory-action-icon" href="{{ route('products.ledger', $product->id_producto) }}" aria-label="Ver Kardex de {{ $product->nombre }}" title="Kardex"><x-icon name="eye"/><span class="sr-only">Kardex</span></a>@endcan
                        <a class="inventory-action-link inventory-action-icon" href="{{ route('products.labels', ['ids' => [$product->id_producto]]) }}" target="_blank" rel="noopener" aria-label="Imprimir etiqueta de {{ $product->nombre }}" title="Etiqueta"><x-icon name="tag"/><span class="sr-only">Etiqueta</span></a>
                        @can('productos_editar')<button type="button" class="inventory-action-link inventory-action-icon btn-success inventory-icon-action record-icon-action record-icon-action--edit" data-open-product-modal="product-modal-{{ $product->id_producto }}" aria-label="Editar {{ $product->nombre }}" title="Editar"><x-icon name="edit"/><span class="sr-only">Editar {{ $product->nombre }}</span></button>@endcan
                        @can('productos_cambiar_estado')<form method="POST" action="{{ route('products.state', $product->id_producto) }}" data-confirm="¿{{ $product->activo ? 'Desactivar' : 'Activar' }} {{ $product->nombre }}?">@csrf @method('PATCH')<input type="hidden" name="activo" value="{{ $product->activo ? 0 : 1 }}"><button class="inventory-action-link inventory-action-icon inventory-icon-action {{ $product->activo ? 'is-danger' : 'is-success' }}" type="submit" aria-label="{{ $product->activo ? 'Desactivar' : 'Activar' }} {{ $product->nombre }}" title="{{ $product->activo ? 'Desactivar' : 'Activar' }}"><x-icon :name="$product->activo ? 'ban' : 'check-circle'"/><span class="sr-only">{{ $product->activo ? 'Desactivar' : 'Activar' }}</span></button></form>@endcan
                    </td>
                </tr>
            @empty<tr><td colspan="7">No hay productos con estos filtros.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    <nav class="inventory-pagination" aria-label="Paginación del inventario">{{ $products->links('vendor.pagination.tailwind') }}</nav>

    @can('productos_crear')
        <dialog class="product-modal" id="new-product-modal" aria-labelledby="new-product-title" @if($errors->any() && old('_product_form') === 'new') data-reopen @endif>
            <div class="product-modal__surface"><button type="button" class="product-modal__close" data-close-product-modal aria-label="Cerrar formulario">×</button><div class="product-modal__heading"><span class="product-modal__eyebrow">Nuevo registro</span><h2 id="new-product-title">Crear producto</h2><p>Completa la información comercial, de inventario e imagen.</p></div><form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="product-modal__form">@csrf<input type="hidden" name="_product_form" value="new">@include('products.form', ['product' => null])</form></div>
        </dialog>
    @endcan
    @foreach($products as $product)
        @can('productos_editar')
            <dialog class="product-modal" id="product-modal-{{ $product->id_producto }}" aria-labelledby="product-title-{{ $product->id_producto }}" @if($errors->any() && old('_product_form') === 'edit' && (string) old('_product_id') === (string) $product->id_producto) data-reopen @endif>
                <div class="product-modal__surface"><button type="button" class="product-modal__close" data-close-product-modal aria-label="Cerrar formulario">×</button><div class="product-modal__heading"><span class="product-modal__eyebrow">Edición de inventario</span><h2 id="product-title-{{ $product->id_producto }}">Editar producto</h2><p>Actualiza los datos del producto y guarda los cambios.</p></div><form method="POST" action="{{ route('products.update', $product->id_producto) }}" enctype="multipart/form-data" class="product-modal__form">@csrf @method('PUT')<input type="hidden" name="_product_form" value="edit"><input type="hidden" name="_product_id" value="{{ $product->id_producto }}">@include('products.form', ['product' => $product])</form></div>
            </dialog>
        @endcan
    @endforeach
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/products-index.js') }}?v={{ filemtime(public_path('js/products-index.js')) }}" defer></script>
@endpush
