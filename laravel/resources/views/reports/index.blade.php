@extends('layouts.app')
@section('title', 'Centro de inteligencia | '.config('business.name'))
@section('content')
@php
    $dates = request()->only(['desde', 'hasta']);
    $visibleCardCount = $typeCount
        + (auth()->user()->can('productos_ver_lista') ? 1 : 0)
        + (auth()->user()->can('caja_gestionar') ? 1 : 0);
@endphp
<section class="report-center">
    <div class="rc-banner">
        <div class="rc-banner-copy"><span class="eyebrow">Centro de inteligencia · {{ $visibleCardCount }} módulos</span><h1>Reportes consolidados</h1><p>Consulta indicadores, operaciones y exportaciones en un solo espacio.</p></div>
        <form method="GET" action="{{ route('reports.index') }}" class="rc-date-filter">
            <label>Desde<input type="date" name="desde" value="{{ $reportDates['desde'] }}" required></label>
            <label>Hasta<input type="date" name="hasta" value="{{ $reportDates['hasta'] }}" required></label>
            <button class="btn btn-primary" type="submit">Actualizar panel</button>
        </form>
        <div class="rc-controls"><label>Buscar reporte<input id="report-search" type="search" placeholder="Nombre del reporte"></label><label>Área<select id="report-area"><option value="all">Todas las áreas</option><option value="comercial">Comercial</option><option value="inventario">Inventario</option><option value="finanzas">Finanzas y caja</option></select></label></div>
    </div>
    <div class="rc-grid">
    @foreach($types as $type => $definition)
        @can($definition[1])
        @php
            $area = in_array($type, ['inventario','movimientos','top-productos','stock-bajo']) ? 'inventario' : (in_array($type, ['ventas','compras','clientes','proveedores']) ? 'comercial' : 'finanzas');
            $icon = match($area) { 'inventario' => 'box', 'comercial' => 'cart', default => 'wallet' };
            $description = match($type) {
                'ventas' => 'Operaciones, clientes, moneda, importes y estado de cada venta.',
                'inventario' => 'Existencias actuales y valoración a precios actuales. No es un snapshot histórico.',
                'stock-bajo' => 'Existencias actuales por debajo o iguales al mínimo de reposición.',
                'rentabilidad' => 'Ganancia base según importe neto, cambio aplicado, costo documentado y devoluciones.',
                'clientes','proveedores','saldos' => 'Estado actual del registro; no representa un snapshot del periodo.',
                default => 'Información operativa documentada, filtros de fechas y exportaciones.'
            };
        @endphp
        <article class="rc-card rc-card--{{ $area }}" data-area="{{ $area }}" data-name="{{ $definition[0] }}">
            <div class="rc-card-head"><span class="rc-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><x-icon :name="$icon" /></div>
            <h2>{{ $definition[0] }}</h2>
            <p>{{ $description }}</p>
            <div class="rc-card-foot"><small>{{ ucfirst($area) }}</small><a class="btn btn-secondary" href="{{ route('reports.show', ['type' => $type] + $dates) }}">Ver reporte <x-icon name="arrow" /></a></div>
        </article>
        @endcan
    @endforeach
    @include('reports.operations')
    @can('caja_gestionar')
        <article class="rc-card rc-card--finanzas" data-area="finanzas" data-name="Control de caja">
            <div class="rc-card-head"><span class="rc-number">{{ str_pad((string) ($typeCount + (auth()->user()->can('productos_ver_lista') ? 1 : 0) + 1), 2, '0', STR_PAD_LEFT) }}</span><x-icon name="wallet" /></div>
            <h2>Control de caja</h2>
            <p>Revisa tus turnos y movimientos de efectivo.</p>
            <div class="rc-card-foot"><small>Finanzas y caja</small><a class="btn btn-secondary" href="{{ route('reports.my-cash') }}">Ver reporte <x-icon name="arrow" /></a></div>
        </article>
    @endcan
    </div><p id="report-empty" hidden>No hay reportes que coincidan con la búsqueda.</p>
</section>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/reports.css') }}?v={{ filemtime(public_path('css/reports.css')) }}">
@endpush
@push('scripts')
<script defer src="{{ asset('js/report-search.js') }}"></script>
@endpush
