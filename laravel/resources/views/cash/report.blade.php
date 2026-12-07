@extends('layouts.app')
@section('title', 'Control de caja | '.config('business.name'))
@section('content')
<section class="module-shell reports-page report-detail cash-report">
    <header class="module-header">
        <div>
            <a href="{{ route('cash.index') }}" class="muted">← Volver a caja</a>
            <span class="eyebrow">Finanzas y caja · {{ auth()->user()->nombre_completo }}</span>
            <h1>Control de caja</h1>
            <p>Consulta tus turnos, cierres y movimientos registrados.</p>
        </div>
        <span class="report-cash-state {{ $active ? 'is-open' : 'is-closed' }}">{{ $active ? 'Turno abierto' : 'Sin turno abierto' }}</span>
    </header>

    @if($active)
        <section class="report-results-card">
            <header class="report-results-card__heading">
                <div><span class="report-kicker">Turno actual</span><h2>Información de apertura</h2></div>
                <a class="btn btn-secondary" href="{{ route('cash.index') }}">Administrar caja</a>
            </header>
            <div class="report-summary-grid">
                <article class="report-summary-card"><span>Apertura</span><strong>{{ $active->fecha_apertura?->format('d/m/Y H:i') ?? 'Sin fecha' }}</strong></article>
                <article class="report-summary-card"><span>Monto inicial</span><strong>S/ {{ number_format((float) $active->monto_inicial, 2, ',', '.') }}</strong></article>
                <article class="report-summary-card"><span>Gastos externos asociados</span><strong>S/ {{ number_format($activeExternalExpenses, 2, ',', '.') }}</strong></article>
            </div>
        </section>
    @endif

    @php($monthLabel = now()->locale('es')->translatedFormat('F Y'))
    <section class="report-results-card">
        <header class="report-results-card__heading">
            <div><span class="report-kicker">Resumen financiero</span><h2>Resultado del negocio · {{ $monthLabel }}</h2></div>
        </header>
        <div class="report-summary-grid">
            <article class="report-summary-card"><span>Ventas netas</span><strong>S/ {{ number_format((float) ($monthlyFinancials['ingresos_base'] ?? 0), 2, ',', '.') }}</strong></article>
            <article class="report-summary-card"><span>Costo de productos vendidos</span><strong>S/ {{ number_format((float) ($monthlyFinancials['costo_ventas'] ?? 0), 2, ',', '.') }}</strong></article>
            <article class="report-summary-card"><span>Ganancia bruta</span><strong>{{ ($monthlyFinancials['utilidad_bruta'] ?? null) === null ? 'Pendiente' : 'S/ '.number_format((float) $monthlyFinancials['utilidad_bruta'], 2, ',', '.') }}</strong></article>
            <article class="report-summary-card"><span>Gastos externos</span><strong>S/ {{ number_format((float) ($monthlyFinancials['gastos_externos'] ?? 0), 2, ',', '.') }}</strong></article>
            <article class="report-summary-card"><span>Ganancia neta</span><strong>{{ ($monthlyFinancials['utilidad_neta'] ?? null) === null ? 'Pendiente de documentar' : 'S/ '.number_format((float) $monthlyFinancials['utilidad_neta'], 2, ',', '.') }}</strong></article>
        </div>
    </section>

    <section class="report-results-card">
        <header class="report-results-card__heading">
            <div><span class="report-kicker">Historial personal</span><h2>Mis turnos</h2></div>
            <span>{{ number_format($turns->total()) }} turnos</span>
        </header>
        <div class="table-wrap report-table report-table--cash">
            <table>
                <caption>Turnos de caja registrados para tu usuario</caption>
                <thead><tr><th>Turno</th><th>Apertura</th><th>Cierre</th><th>Ventas</th><th>Costo</th><th>Ganancia bruta</th><th>Gastos</th><th>Ganancia neta</th><th>Esperado</th><th>Declarado</th><th>Diferencia</th><th>Estado</th></tr></thead>
                <tbody>
                    @forelse($turns as $turn)
                        <tr>
                            <td>#{{ $turn->id_turno }}</td>
                            <td>{{ $turn->fecha_apertura?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $turn->fecha_cierre?->format('d/m/Y H:i') ?? 'Abierto' }}</td>
                            <td>S/ {{ number_format((float) $turn->ingresos, 2, ',', '.') }}</td>
                            <td>S/ {{ number_format((float) $turn->costo_ventas, 2, ',', '.') }}</td>
                            <td>S/ {{ number_format((float) $turn->utilidad_bruta, 2, ',', '.') }}</td>
                            <td>S/ {{ number_format((float) $turn->gastos_externos, 2, ',', '.') }}</td>
                            <td>S/ {{ number_format((float) $turn->utilidad_neta, 2, ',', '.') }}</td>
                            <td>{{ $turn->monto_final_sistema === null ? '—' : 'S/ '.number_format((float) $turn->monto_final_sistema, 2, ',', '.') }}</td>
                            <td>{{ $turn->monto_final_real === null ? '—' : 'S/ '.number_format((float) $turn->monto_final_real, 2, ',', '.') }}</td>
                            <td>{{ $turn->diferencia === null ? '—' : 'S/ '.number_format((float) $turn->diferencia, 2, ',', '.') }}</td>
                            <td><span class="report-cash-state {{ $turn->estado === 'abierto' ? 'is-open' : 'is-closed' }}">{{ ucfirst($turn->estado) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="12">Aún no tienes turnos registrados. <a href="{{ route('cash.index') }}">Abre caja para iniciar un turno.</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $turns->links('vendor.pagination.tailwind') }}
    </section>

    <section class="report-results-card">
        <header class="report-results-card__heading">
            <div><span class="report-kicker">Ingresos y egresos manuales</span><h2>Movimientos de caja</h2></div>
            <span>{{ number_format($movements->total()) }} movimientos</span>
        </header>
        <div class="table-wrap report-table">
            <table>
                <caption>Movimientos de todos tus turnos</caption>
                <thead><tr><th>Movimiento</th><th>Turno</th><th>Fecha</th><th>Tipo</th><th>Monto</th><th>Motivo</th><th>Estado del turno</th></tr></thead>
                <tbody>
                    @forelse($movements as $movement)
                        <tr>
                            <td>#{{ $movement->id_movimiento_caja }}</td>
                            <td>#{{ $movement->id_turno }}</td>
                            <td>{{ $movement->fecha ? \Carbon\Carbon::parse($movement->fecha)->format('d/m/Y H:i') : '—' }}</td>
                            <td>{{ ucfirst($movement->tipo_movimiento) }}</td>
                            <td>S/ {{ number_format((float) $movement->monto, 2, ',', '.') }}</td>
                            <td>{{ $movement->descripcion ?: 'Sin motivo documentado' }}</td>
                            <td>{{ ucfirst($movement->estado_turno) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No hay movimientos manuales registrados en tus turnos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $movements->links('vendor.pagination.tailwind') }}
    </section>
</section>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/reports.css') }}?v={{ filemtime(public_path('css/reports.css')) }}">
@endpush
