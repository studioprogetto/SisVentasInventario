@extends('layouts.app')
@section('title', 'Gestión de Compras — '.config('business.name'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/category-modules.css') }}">
@endpush
@section('content')
<section class="categories-page module-shell purchases-page">
    <header class="cat-heading module-header"><div><span class="eyebrow">Abastecimiento y proveedores</span><h1>Gestión de Compras</h1><p>Administra órdenes de compra, recepción de mercadería y costos documentados.</p></div><div class="module-actions">@can('compras_crear')<button type="button" class="btn btn-success" data-open-create="nueva-orden">Nueva orden de compra</button>@endcan<a class="btn btn-secondary" href="{{ route('reports.show', 'compras') }}?formato=xlsx">Exportar Excel</a><a class="btn btn-secondary" href="{{ route('reports.show', 'compras') }}?formato=pdf">Exportar PDF</a></div></header>
    <div class="purchase-kpis business-kpis">
    @foreach(['pendientes'=>'Órdenes pendientes','parciales'=>'Recepción parcial','proximas'=>'Llegan en 7 días','recibidas'=>'Recibidas','defectuosas'=>'Unidades defectuosas','costo'=>'Inversión recibida S/','transporte'=>'Transporte S/'] as $key=>$label)
        <article class="panel"><span>{{ $label }}</span><strong>{{ number_format($stats[$key], in_array($key,['costo','transporte']) ? 2 : 0) }}</strong></article>
    @endforeach</div>
    <form method="GET" class="filters">
        <label>Producto<input name="q" type="search" value="{{ request('q') }}"></label>
        <label>Proveedor<select name="proveedor"><option value="">Todos</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id_proveedor }}" @selected(request('proveedor')==$supplier->id_proveedor)>{{ $supplier->nombre_proveedor }}</option>@endforeach</select></label>
        <label>Estado<select name="estado"><option value="">Todos</option>@foreach($states as $key=>$label)<option value="{{ $key }}" @selected(request('estado')===$key)>{{ $label }}</option>@endforeach</select></label>
        <label>Desde<input type="date" name="desde" value="{{ request('desde') }}"></label>
        <label>Hasta<input type="date" name="hasta" value="{{ request('hasta') }}"></label>
        <label>Recepción #<input name="recepcion" type="number" min="1" value="{{ request('recepcion') }}"></label>
        <label><input name="defectuosos" type="checkbox" value="1" @checked(request('defectuosos'))>Con defectuosos</label>
        <button class="btn btn-secondary">Filtrar</button>
    </form>
    @can('compras_crear')<x-create-dialog id="nueva-orden" title="Nueva orden de compra">
<form method="POST" action="{{ route('purchases.store') }}" data-item-url="{{ route('items.search') }}" data-products-only>@csrf<input type="hidden" name="idempotency_key" value="{{ Illuminate\Support\Str::uuid() }}"><div class="form-grid"><label>Proveedor<select name="id_proveedor" required><option value="">Seleccionar proveedor</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id_proveedor }}">{{ $supplier->nombre_proveedor }}</option>@endforeach</select></label><label>Almacén receptor<select name="id_almacen" required><option value="">Seleccionar almacén</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->nombre }}</option>@endforeach</select></label><label>Moneda<select name="id_moneda">@foreach($currencies as $currency)<option value="{{ $currency->id }}" @selected($currencies->contains('id',config('business.operating_currency_id')) ? $currency->id == config('business.operating_currency_id') : $currency->principal)>{{ $currency->codigo }}</option>@endforeach</select></label></div><div class="form-grid"><label>Llegada estimada<input type="date" name="fecha_estimada" min="{{ today()->toDateString() }}" data-arrival-date><small data-arrival-weekday></small></label><label>Estado inicial<select name="estado"><option value="borrador">Borrador</option><option value="pendiente_envio">Pendiente de envío</option><option value="pedido_realizado" selected>Pedido realizado</option></select></label><label>Observaciones<textarea name="observaciones"></textarea></label></div>@include('components.item-lines',['prefix'=>'productos','costs'=>true])<p data-order-total aria-live="polite">Total de la orden: 0.00</p><button type="submit" class="btn btn-success">Guardar orden de compra</button></form>
</x-create-dialog>@endcan
    <div data-search-results><div class="table-wrap"><table><thead><tr><th>Orden</th><th>Proveedor</th><th>Creación</th><th>Llegada estimada</th><th>Total pedido</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
    @forelse($purchases as $purchase)<tr><td>#{{ $purchase->id_compra }}</td><td>{{ $purchase->proveedor?->nombre_proveedor }}</td><td>{{ $purchase->fecha_compra }}</td><td>{{ $purchase->fecha_estimada ? \Carbon\Carbon::parse($purchase->fecha_estimada)->locale('es')->translatedFormat('l d/m/Y') : 'Sin fecha acordada' }}</td><td>{{ $purchase->moneda_codigo }} {{ number_format($purchase->total_compra,2) }}</td><td>{{ $states[$purchase->estado] ?? $purchase->estado }}</td><td class="table-actions"><a class="table-icon-action is-success" href="{{ route('purchases.show',$purchase->id_compra) }}" aria-label="Ver orden de compra {{ $purchase->id_compra }} y gestionar recepción" title="Ver orden / recibir"><x-icon name="eye"/><span class="sr-only">Ver orden / recibir</span></a></td></tr>
    @empty<tr><td colspan="7">No hay órdenes con estos filtros.</td></tr>@endforelse
    </tbody></table></div>{{ $purchases->links('vendor.pagination.tailwind') }}</div>
</section>
@endsection
