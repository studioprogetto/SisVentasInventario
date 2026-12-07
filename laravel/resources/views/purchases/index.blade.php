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
        <label>N.º de recepción<input name="recepcion" type="number" min="1" value="{{ request('recepcion') }}"></label>
        <label><input name="defectuosos" type="checkbox" value="1" @checked(request('defectuosos'))>Con defectuosos</label>
        <button type="submit" class="btn btn-primary">Filtrar</button>
        <a class="btn btn-secondary filter-clear" href="{{ route('purchases.index') }}">Limpiar</a>
    </form>
    @can('compras_crear')<x-create-dialog id="nueva-orden" title="Nueva orden de compra">
<form method="POST" action="{{ route('purchases.store') }}" data-item-url="{{ route('items.search') }}" data-products-only>@csrf<input type="hidden" name="idempotency_key" value="{{ Illuminate\Support\Str::uuid() }}">
<div class="form-grid"><label>Proveedor<select name="id_proveedor" required><option value="">Seleccionar proveedor</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id_proveedor }}" @selected(old('id_proveedor') == $supplier->id_proveedor)>{{ $supplier->nombre_proveedor }}</option>@endforeach</select></label></div>
<div class="form-grid"><label>Llegada estimada<input type="date" name="fecha_estimada" min="{{ today()->toDateString() }}" value="{{ old('fecha_estimada') }}" data-arrival-date><small data-arrival-weekday></small></label><label>Estado inicial<select name="estado"><option value="borrador" @selected(old('estado') === 'borrador')>Borrador</option><option value="pendiente_envio" @selected(old('estado') === 'pendiente_envio')>Pendiente de envío</option><option value="pedido_realizado" @selected(old('estado', 'pedido_realizado') === 'pedido_realizado')>Pedido realizado</option></select></label><label>Observaciones<textarea name="observaciones" maxlength="1000" placeholder="Acuerdo de entrega, transporte u otro detalle de esta orden.">{{ old('observaciones') }}</textarea><small>Máximo 1,000 caracteres.</small></label></div>
<h3>Productos de la orden</h3><p>Cada producto puede llegar en una unidad y almacenarse en un almacén distinto. La moneda de la orden se toma de la configuración global.</p>
@include('components.item-lines',['prefix'=>'productos','costs'=>true])<p data-order-total aria-live="polite">Total de la orden: 0.00</p><button type="submit" class="btn btn-success">Guardar orden de compra</button></form>
</x-create-dialog>@endcan
    <div data-search-results><div class="table-wrap"><table><thead><tr><th>N.º</th><th>Proveedor</th><th>Creación</th><th>Llegada estimada</th><th>Total pedido</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
    @forelse($purchases as $purchase)<tr><td>{{ ($purchases->firstItem() ?? 1) + $loop->index }}</td><td>{{ $purchase->proveedor?->nombre_proveedor }}</td><td>{{ $purchase->fecha_compra }}</td><td>{{ $purchase->fecha_estimada ? \Carbon\Carbon::parse($purchase->fecha_estimada)->locale('es')->translatedFormat('l d/m/Y') : 'Sin fecha acordada' }}</td><td>{{ $purchase->moneda_codigo }} {{ number_format($purchase->total_compra,2) }}</td><td>{{ $states[$purchase->estado] ?? $purchase->estado }}</td><td class="table-actions"><a class="table-icon-action is-success" href="{{ route('purchases.show',$purchase->id_compra) }}" aria-label="Ver orden de compra y gestionar recepción" title="Ver orden / recibir"><x-icon name="eye"/><span class="sr-only">Ver orden / recibir</span></a></td></tr>
    @empty<tr><td colspan="7">No hay órdenes con estos filtros.</td></tr>@endforelse
    </tbody></table></div>{{ $purchases->links('vendor.pagination.tailwind') }}</div>
</section>
@endsection
