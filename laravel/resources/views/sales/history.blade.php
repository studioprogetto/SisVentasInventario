@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="{{ asset('css/tickets.css') }}?v={{ filemtime(public_path('css/tickets.css')) }}">@endpush
@section('content')
<h1>Historial de ventas</h1>
<form method="GET" class="filters"><label>Operación<input name="id" type="number" min="1" value="{{ request('id') }}"></label><label>Desde<input name="desde" type="date" value="{{ request('desde') }}"></label><label>Hasta<input name="hasta" type="date" value="{{ request('hasta') }}"></label>
<label>Nombre del cliente<input name="cliente" value="{{ request('cliente') }}" maxlength="150"></label><label>Nombre del vendedor<input name="usuario" value="{{ request('usuario') }}" maxlength="100"></label>
<label>Método<select name="metodo_pago"><option value="">Todos</option>@foreach(config('business.payment_methods') as $method)<option @selected(request('metodo_pago')===$method)>{{ $method }}</option>@endforeach</select></label>
<label>Estado<select name="estado"><option value="">Todos</option>@foreach(['completada','parcialmente_devuelta','anulada'] as $state)<option @selected(request('estado')===$state)>{{ $state }}</option>@endforeach</select></label><button type="submit" class="btn btn-primary">Filtrar</button><a class="btn btn-secondary filter-clear" href="{{ route('sales.history') }}">Limpiar</a></form>
<div data-search-results>
<div class="table-wrap"><table class="sales-history-table"><caption>Operaciones de venta</caption><thead><tr><th>N.º</th><th>Fecha</th><th>Cliente</th><th>Usuario</th><th>Importe</th><th>Pago</th><th>Estado</th><th>Detalle</th><th>Duración QR</th><th>Entregar ticket</th></tr></thead><tbody>
@forelse($sales as $sale)<tr><td>{{ ($sales->firstItem() ?? 1) + $loop->index }}</td><td>{{ $sale->fecha_venta }}</td><td>{{ $sale->cliente?->nombre_cliente ?? 'Venta sin cliente' }}</td><td>{{ $sale->usuario?->nombre_completo }}</td><td>{{ $sale->moneda_codigo ?? $sale->usuario?->moneda ?? config('business.display_currency', 'S/') }} {{ $sale->total_venta }}</td><td><span class="payment-badge" data-payment="{{ strtolower(trim((string) $sale->metodo_pago)) }}">{{ ucfirst($sale->metodo_pago ?? 'Sin documentar') }}</span></td><td>{{ $sale->estado }}</td><td class="table-actions"><a class="table-icon-action is-success" href="{{ route('sales.ticket',$sale->id_venta) }}" aria-label="Ver comprobante de venta" title="Ver / imprimir comprobante"><x-icon name="receipt"/><span class="sr-only">Ver / imprimir</span></a></td><td>
@if(auth()->user()->can('ventas_crear') && (auth()->user()->isAdministrator() || (int)$sale->id_usuario === (int)auth()->id()))
<form id="qr-sale-{{ $sale->id_venta }}" class="history-qr" method="POST" action="{{ route('tickets.manage',$sale->id_venta) }}">@csrf
    <input type="hidden" name="accion" value="publicar">
    <label class="sr-only" for="qr-duration-{{ $sale->id_venta }}">Duración del QR de la venta</label><select id="qr-duration-{{ $sale->id_venta }}" name="segundos">@foreach([10,30,60,120,0] as $seconds)<option value="{{ $seconds }}" @selected($seconds===60)>{{ $seconds ? $seconds.' s' : 'Manual' }}</option>@endforeach</select>

</form>
@else<span>Sin permiso de entrega</span>@endif
</td><td class="table-actions">@if(auth()->user()->can('ventas_crear') && (auth()->user()->isAdministrator() || (int)$sale->id_usuario === (int)auth()->id()))<button class="table-icon-action" type="submit" form="qr-sale-{{ $sale->id_venta }}" aria-label="Mostrar ticket por QR" title="Mostrar ticket por QR"><x-icon name="qr"/><span class="sr-only">Mostrar ticket por QR</span></button>@else<span>—</span>@endif</td></tr>@empty<tr><td colspan="10">No hay ventas con estos filtros.</td></tr>@endforelse
</tbody></table></div>{{ $sales->links('vendor.pagination.tailwind') }}
</div>
@endsection

