@extends('layouts.app')

@section('title', 'Preparar etiquetas — '.config('business.name'))

@section('content')
<section class="label-manager" aria-labelledby="labels-title">
    <header class="label-manager__heading">
        <div>
            <span class="label-manager__eyebrow">Impresión para estantes</span>
            <h1 id="labels-title">Preparar etiquetas</h1>
            <p>Elige productos por estante, categoría o disponibilidad y quita de la selección los que no necesites.</p>
        </div>
        <a class="label-button label-button--soft" href="{{ route('products.index') }}">Volver al inventario</a>
    </header>

    <form class="label-filters" method="GET" action="{{ route('products.labels') }}" id="label-filter-form">
        <label class="label-field label-field--search">Buscar producto
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Nombre, descripción o código" maxlength="100">
        </label>
        <label class="label-field">Categoría
            <select name="id_categoria"><option value="">Todas las categorías</option>@foreach($categories as $category)<option value="{{ $category->id_categoria }}" @selected((string) request('id_categoria') === (string) $category->id_categoria)>{{ $category->nombre }}</option>@endforeach</select>
        </label>
        <label class="label-field">Estante / almacén
            <select name="id_almacen"><option value="">Todos los estantes</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((string) request('id_almacen') === (string) $warehouse->id)>{{ $warehouse->nombre }}</option>@endforeach</select>
        </label>
        <label class="label-field">Disponibilidad
            <select name="existencia"><option value="">Todos</option><option value="disponibles" @selected(request('existencia') === 'disponibles')>Con existencias</option><option value="bajo" @selected(request('existencia') === 'bajo')>Stock bajo</option></select>
        </label>
        <div class="label-filter-actions"><button class="label-button label-button--primary" type="submit">Aplicar filtros</button><a class="label-button label-button--soft" href="{{ route('products.labels') }}">Limpiar</a></div>
    </form>

    <div class="label-selection-bar">
        <div><strong>{{ $products->total() }}</strong> productos encontrados <span aria-hidden="true">·</span> <strong data-selected-count>0</strong> seleccionados</div>
        <div class="label-selection-actions">
            <button type="button" class="label-button label-button--soft" data-select-visible>Seleccionar visibles</button>
            <button type="button" class="label-button label-button--soft" data-clear-selection>Limpiar selección</button>
            <form method="GET" action="{{ route('products.labels') }}" data-label-print-form>
                <button class="label-button label-button--primary" type="submit">Preparar e imprimir etiquetas</button>
            </form>
        </div>
    </div>
    <p class="label-feedback" data-label-feedback role="status" aria-live="polite" hidden></p>

    <div class="label-product-grid">
        @forelse($products as $product)
            <label class="label-product-card">
                <input type="checkbox" value="{{ $product->id_producto }}" data-label-product>
                <img src="{{ route('products.image', $product->id_producto) }}" alt="" loading="lazy" data-image-fallback="{{ asset('img/logo.png') }}">
                <span class="label-product-card__copy"><strong>{{ $product->nombre }}</strong><small>{{ $product->descripcion ?: 'Sin descripción' }}</small><span>S/ {{ number_format((float) $product->precio_venta, 2, '.', ',') }}</span></span>
                <small class="label-product-card__location">{{ $product->almacen?->nombre ?? 'Sin estante asignado' }} · {{ $product->categoria?->nombre ?? 'Sin categoría' }}</small>
            </label>
        @empty
            <div class="label-empty"><strong>No hay productos con esos filtros</strong><span>Prueba otra categoría, estante o condición de stock.</span></div>
        @endforelse
    </div>

    <nav class="label-pagination" aria-label="Paginación de productos">{{ $products->links('vendor.pagination.tailwind') }}</nav>
</section>
@endsection

@push('styles')
<style>
.label-manager{display:grid;gap:18px;max-width:1600px;margin:0 auto;color:var(--text)}
.label-manager__heading,.label-selection-bar{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
.label-manager__heading h1{margin:5px 0;font-size:clamp(1.5rem,2.4vw,2rem);font-weight:750;letter-spacing:-.035em}
.label-manager__heading p{margin:0;color:var(--muted);font-size:.9rem}
.label-manager__eyebrow{color:var(--green);font-size:.7rem;font-weight:750;letter-spacing:.12em;text-transform:uppercase}
.label-filters,.label-selection-bar{padding:16px;border:1px solid var(--line);border-radius:18px;background:var(--surface);box-shadow:var(--shadow)}
.label-filters{display:grid;grid-template-columns:minmax(220px,1.5fr) repeat(3,minmax(150px,1fr)) auto;align-items:end;gap:12px}
.label-field{display:grid;gap:6px;min-width:0;color:var(--muted);font-size:.76rem;font-weight:650}
.label-field input,.label-field select{width:100%;min-width:0;height:40px;padding:0 11px;border:1px solid var(--line);border-radius:10px;background:var(--raised);color:var(--text);box-shadow:var(--inset);font:inherit}
.label-filter-actions,.label-selection-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.label-selection-actions form{margin:0}
.label-button{display:inline-flex;min-height:40px;align-items:center;justify-content:center;padding:8px 13px;border-radius:11px;border:1px solid var(--line);font-size:.78rem;font-weight:700;text-decoration:none;cursor:pointer;white-space:nowrap}
.label-button--primary{background:#3456bb;color:#fff;box-shadow:4px 4px 9px #0002}
.label-button--soft{background:var(--raised);color:var(--text);box-shadow:var(--shadow)}
.label-product-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,230px),1fr));gap:12px}
.label-product-card{position:relative;display:grid;grid-template-columns:64px minmax(0,1fr);align-items:center;gap:10px;min-width:0;padding:12px;border:1px solid var(--line);border-radius:15px;background:var(--surface);box-shadow:var(--shadow);cursor:pointer}
.label-product-card:has(input:checked){border-color:var(--green);box-shadow:0 0 0 2px color-mix(in srgb,var(--green) 32%,transparent),var(--shadow)}
.label-product-card input{position:absolute;top:10px;right:10px;width:19px;height:19px;accent-color:var(--green)}
.label-product-card img{width:64px;height:64px;object-fit:contain;border-radius:10px;background:var(--raised)}
.label-product-card__copy{display:grid;gap:4px;min-width:0;padding-right:20px}
.label-product-card__copy strong{overflow:hidden;color:var(--text);font-size:.82rem;line-height:1.3;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.label-product-card__copy small{overflow:hidden;color:var(--muted);font-size:.69rem;line-height:1.3;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.label-product-card__copy>span{color:var(--green);font-size:.8rem;font-weight:750}
.label-product-card__location{grid-column:1/-1;color:var(--muted);font-size:.67rem}
.label-empty{grid-column:1/-1;display:grid;gap:5px;padding:24px;border:1px dashed var(--line);border-radius:14px;color:var(--muted);text-align:center}
.label-empty strong{color:var(--text)}.label-pagination{overflow:auto}
.label-feedback{margin:0;padding:10px 13px;border:1px solid var(--line);border-radius:11px;background:var(--raised);color:var(--text);font-size:.82rem}
@media(max-width:900px){.label-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.label-field--search{grid-column:1/-1}.label-filter-actions{grid-column:1/-1}}
@media(max-width:560px){.label-filters{grid-template-columns:minmax(0,1fr)}.label-field--search,.label-filter-actions{grid-column:auto}.label-filter-actions .label-button{flex:1}.label-selection-bar{align-items:stretch}.label-selection-actions{display:grid;grid-template-columns:1fr 1fr;width:100%}.label-selection-actions form{grid-column:1/-1}.label-selection-actions .label-button{width:100%}.label-product-grid{grid-template-columns:1fr}}
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/labels.js') }}?v={{ filemtime(public_path('js/labels.js')) }}" defer></script>
@endpush
