@extends('layouts.app')

@section('title', 'Kardex — '.$product->nombre)

@section('content')
@php
    $totalStock = (int) $stocks->sum('stock');
    $minimumStock = (int) $product->stock_minimo;
    $lowStock = $totalStock <= $minimumStock;
    $money = fn ($amount, $decimals = 2) => 'S/ '.number_format((float) $amount, $decimals, '.', ',');
@endphp
<section class="ledger-page" aria-labelledby="ledger-title">
    <header class="ledger-heading">
        <div>
            <span class="ledger-eyebrow"><x-icon name="box"/> Control de inventario</span>
            <h1 id="ledger-title">Kardex del producto</h1>
            <p>Consulta existencias por almacén y el historial documentado de movimientos.</p>
        </div>
        <a class="ledger-back" href="{{ route('products.index') }}"><x-icon name="back"/> Volver al inventario</a>
    </header>

    <article class="ledger-product-card">
        <div class="ledger-product-visual">
            <div class="ledger-image-frame"><img src="{{ route('products.image', $product->id_producto) }}" alt="Imagen de {{ $product->nombre }}" data-image-fallback="{{ asset('img/logo.png') }}"></div>
            <span class="ledger-status {{ !$product->activo ? 'is-inactive' : ($lowStock ? 'is-low' : 'is-active') }}">
                <span aria-hidden="true"></span>{{ !$product->activo ? 'Inactivo' : ($lowStock ? 'Stock bajo' : 'Activo') }}
            </span>
        </div>
        <div class="ledger-product-info">
            <span class="ledger-detail-label">Detalle del producto</span>
            <h2>{{ $product->nombre }}</h2>
            <p class="ledger-description">{{ $product->descripcion ?: 'Sin descripción registrada.' }}</p>

            <div class="ledger-highlights" aria-label="Resumen de inventario">
                <div class="ledger-highlight ledger-highlight-price"><span>Precio de venta</span><strong>{{ $money($product->precio_venta) }}</strong></div>
                <div class="ledger-highlight"><span>Stock actual</span><strong class="{{ $lowStock ? 'is-low' : '' }}">{{ number_format($totalStock) }} <small>unid.</small></strong></div>
                <div class="ledger-highlight"><span>Stock mínimo</span><strong>{{ number_format($minimumStock) }} <small>unid.</small></strong></div>
            </div>

            <dl class="ledger-product-facts">
                <div><dt>Categoría</dt><dd>{{ $product->categoria?->nombre ?? 'Sin categoría' }}</dd></div>
                <div><dt>Almacén predeterminado</dt><dd>{{ $product->almacen?->nombre ?? 'No asignado' }}</dd></div>
                <div><dt>Precio de compra</dt><dd>{{ $money($product->precio_compra) }}</dd></div>
                <div><dt>Costo real vigente</dt><dd>{{ $money($product->costo_promedio ?? $product->precio_compra, 4) }}</dd></div>
            </dl>
        </div>
    </article>

    <section class="ledger-panel" aria-labelledby="warehouse-stock-title">
        <header class="ledger-panel-heading">
            <div><span class="ledger-heading-icon"><x-icon name="warehouse"/></span><div><h2 id="warehouse-stock-title">Existencias por almacén</h2><p>Saldo de corte y unidades disponibles en cada ubicación.</p></div></div>
            <span class="ledger-count">{{ $stocks->count() }} {{ $stocks->count() === 1 ? 'almacén' : 'almacenes' }}</span>
        </header>
        <div class="ledger-desktop-table"><div class="table-wrap"><table>
            <thead><tr><th>N.º</th><th>Almacén</th><th>Saldo al corte</th><th>Stock actual</th></tr></thead>
            <tbody>@forelse($stocks as $stock)<tr><td>{{ $loop->iteration }}</td><td><strong>{{ $stock->nombre }}</strong></td><td>{{ number_format((int) $stock->saldo_inicial) }} unid.</td><td><span class="ledger-stock-pill">{{ number_format((int) $stock->stock) }} unid.</span></td></tr>@empty<tr><td colspan="4">No hay existencias por almacén.</td></tr>@endforelse</tbody>
        </table></div></div>
        <div class="ledger-mobile-cards">
            @forelse($stocks as $stock)
                <article class="ledger-warehouse-card"><h3><x-icon name="warehouse"/> {{ $stock->nombre }}</h3><div><span>Saldo al corte</span><strong>{{ number_format((int) $stock->saldo_inicial) }} unid.</strong></div><div><span>Stock actual</span><strong class="ledger-stock-pill">{{ number_format((int) $stock->stock) }} unid.</strong></div></article>
            @empty<p class="ledger-empty">No hay existencias por almacén.</p>@endforelse
        </div>
    </section>

    @can('inventario_ajustar')
        <details class="ledger-adjustment">
            <summary><span class="ledger-heading-icon"><x-icon name="swap"/></span><span><strong>Ajuste de inventario autorizado</strong><small>Registra una entrada o salida con su motivo.</small></span><span class="ledger-adjustment-toggle" aria-hidden="true">＋</span></summary>
            <form method="POST" action="{{ route('inventory.adjust') }}" class="ledger-adjustment-form">
                @csrf<input type="hidden" name="idempotency_key" value="{{ Illuminate\Support\Str::uuid() }}"><input type="hidden" name="id_producto" value="{{ $product->id_producto }}">
                <label>Almacén<select name="id_almacen" required>@foreach($stocks as $stock)<option value="{{ $stock->id_almacen }}">{{ $stock->nombre }}</option>@endforeach</select></label>
                <label>Variación<input name="delta" type="number" step="1" required placeholder="Ej. 5 o -2"><small>Usa positivo para entrada y negativo para salida.</small></label>
                <label>Motivo<input name="motivo" minlength="5" maxlength="255" required placeholder="Describe el motivo del ajuste"></label>
                <button type="submit" class="btn btn-success">Registrar ajuste</button>
            </form>
        </details>
    @endcan

    <section class="ledger-panel ledger-movements" aria-labelledby="ledger-movements-title">
        <header class="ledger-panel-heading">
            <div><span class="ledger-heading-icon ledger-heading-icon-history"><x-icon name="clock"/></span><div><h2 id="ledger-movements-title">Movimientos del kardex</h2><p>Historial conservado de entradas, salidas y ajustes.</p></div></div>
            <span class="ledger-count">{{ number_format($movements->total()) }} {{ $movements->total() === 1 ? 'movimiento' : 'movimientos' }}</span>
        </header>
        <aside class="ledger-note"><x-icon name="alert"/><p>El saldo inicial corresponde al corte documentado al registrar las existencias. Los movimientos anteriores conservan su historial; no se reconstruyen movimientos inexistentes.</p></aside>
        <div class="ledger-desktop-table"><div class="table-wrap"><table>
            <thead><tr><th>N.º</th><th>Fecha</th><th>Movimiento</th><th>Cantidad</th><th>Antes</th><th>Después</th><th>Usuario</th><th>Motivo</th></tr></thead>
            <tbody>@forelse($movements as $movement)<tr><td>{{ ($movements->firstItem() ?? 1) + $loop->index }}</td><td>{{ $movement->fecha }}</td><td><span class="ledger-movement-type">{{ $movement->tipo_movimiento }}</span></td><td>{{ number_format((int) $movement->cantidad) }}</td><td>{{ number_format((int) $movement->stock_anterior) }}</td><td><strong>{{ number_format((int) $movement->stock_nuevo) }}</strong></td><td>{{ $movement->usuario ?? 'Sistema' }}</td><td>{{ $movement->motivo ?: str_replace('_', ' ', ucfirst($movement->tipo_movimiento)) }}</td></tr>@empty<tr><td colspan="8" class="ledger-empty-cell">No hay movimientos registrados para este producto.</td></tr>@endforelse</tbody>
        </table></div></div>
        <div class="ledger-mobile-cards">
            @forelse($movements as $movement)
                <article class="ledger-movement-card">
                    <header><span class="ledger-movement-type">{{ $movement->tipo_movimiento }}</span><time>{{ $movement->fecha }}</time></header>
                    <div class="ledger-movement-values"><div><span>Cantidad</span><strong>{{ number_format((int) $movement->cantidad) }}</strong></div><div><span>Antes</span><strong>{{ number_format((int) $movement->stock_anterior) }}</strong></div><div><span>Después</span><strong>{{ number_format((int) $movement->stock_nuevo) }}</strong></div></div>
                    <p><span>Usuario:</span> {{ $movement->usuario ?? 'Sistema' }}</p>
                    <small>{{ $movement->motivo ?: str_replace('_', ' ', ucfirst($movement->tipo_movimiento)) }}</small>
                </article>
            @empty<p class="ledger-empty">No hay movimientos registrados para este producto.</p>@endforelse
        </div>
        <div class="ledger-pagination">{{ $movements->links('vendor.pagination.tailwind') }}</div>
    </section>
</section>
@endsection
