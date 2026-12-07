@extends('layouts.app')
@section('content')
<h1>Reporte personal de caja</h1>
<h2>Resultado del mes · {{ now()->locale('es')->translatedFormat('F Y') }}</h2>
<div class="business-kpis"><article class="panel"><span>Ventas netas</span><strong>S/ {{ number_format($monthlyFinancials['ingresos_base'] ?? 0,2) }}</strong></article><article class="panel"><span>Costo de productos vendidos</span><strong>S/ {{ number_format($monthlyFinancials['costo_ventas'] ?? 0,2) }}</strong></article><article class="panel"><span>Ganancia bruta</span><strong>{{ $monthlyFinancials['utilidad_bruta'] === null ? 'Pendiente' : 'S/ '.number_format($monthlyFinancials['utilidad_bruta'],2) }}</strong></article><article class="panel"><span>Gasto externo</span><strong>S/ {{ number_format($monthlyFinancials['gastos_externos'] ?? 0,2) }}</strong></article><article class="panel"><span>Ganancia neta real</span><strong>{{ $monthlyFinancials['utilidad_neta'] === null ? 'Pendiente de documentar' : 'S/ '.number_format($monthlyFinancials['utilidad_neta'],2) }}</strong></article></div>
@if($active)
<h2>Movimientos del turno</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>N.º</th>
                <th>Fecha</th>
                <th>Tipo</th>
                <th>Monto</th>
                <th>Motivo</th>
            </tr>
        </thead>
        <tbody>@foreach($movements as $movement)<tr>
                <td>{{ ($movements->firstItem() ?? 1) + $loop->index }}</td>
                <td>{{ $movement->fecha }}</td>
                <td>{{ $movement->tipo_movimiento }}</td>
                <td>{{ $movement->monto }}</td>
                <td>{{ $movement->descripcion }}</td>
            </tr>@endforeach</tbody>
    </table>
</div>{{ $movements->links('vendor.pagination.tailwind') }}
@endif
<h2>Mis turnos</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>N.º</th>
                <th>Apertura</th>
                <th>Cierre</th>
                <th>Ventas</th><th>Costo de ventas</th><th>Ganancia bruta</th><th>Gasto externo</th><th>Ganancia neta</th><th>Esperado</th>
                <th>Declarado</th>
                <th>Diferencia</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>@foreach($turns as $turn)<tr>
                <td>{{ ($turns->firstItem() ?? 1) + $loop->index }}</td>
                <td>{{ $turn->fecha_apertura }}</td>
                <td>{{ $turn->fecha_cierre }}</td>
                <td>S/ {{ number_format($turn->ingresos,2) }}</td><td>S/ {{ number_format($turn->costo_ventas,2) }}</td><td>S/ {{ number_format($turn->utilidad_bruta,2) }}</td><td>S/ {{ number_format($turn->gastos_externos,2) }}</td><td>S/ {{ number_format($turn->utilidad_neta,2) }}</td><td>{{ $turn->monto_final_sistema }}</td>
                <td>{{ $turn->monto_final_real }}</td>
                <td>{{ $turn->diferencia }}</td>
                <td>{{ $turn->estado }}</td>
            </tr>@endforeach</tbody>
    </table>
</div>{{ $turns->links('vendor.pagination.tailwind') }}
@endsection
