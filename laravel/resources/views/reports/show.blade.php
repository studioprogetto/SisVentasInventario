@extends('layouts.app')
@section('title', $title.' — '.config('business.name'))
@section('content')
<section class="module-shell reports-page report-detail">
    <header class="module-header"><div><a href="{{ route('reports.index', ['desde' => $since, 'hasta' => $until]) }}" class="muted">← Todos los reportes</a><span class="eyebrow">Análisis consolidado</span><h1>{{ $title }}</h1><p>@if(in_array($type, ['inventario', 'stock-bajo', 'clientes', 'proveedores', 'saldos']))Estado actual de los registros. Las fechas no reconstruyen un snapshot histórico.@elseInformación documentada entre {{ $since }} y {{ $until }}.@endif</p></div></header>
    <form method="GET" action="{{ route('reports.show', $type) }}" class="filters report-filters"><label>Fecha de inicio<input type="date" name="desde" value="{{ $since }}"></label><label>Fecha de fin<input type="date" name="hasta" value="{{ $until }}"></label><button type="submit" class="btn btn-primary">Consultar</button><a class="btn btn-secondary filter-clear" href="{{ route('reports.show', $type) }}">Limpiar</a></form>
    @if($summary)
        <div class="report-summary-grid">
            @foreach($summary as $key => $value)
                @php
                    $summaryLabel = match($key) {
                        'ingresos' => 'Ingresos del periodo',
                        'ventas' => 'Ventas registradas',
                        'productos' => 'Productos activos',
                        'unidades' => 'Unidades en almacén',
                        'valor_costo' => 'Valorización al costo',
                        'valor_venta' => 'Valor de venta',
                        'reposicion' => 'Productos por reponer',
                        'ordenes' => 'Órdenes registradas',
                        default => ucfirst(str_replace('_', ' ', $key)),
                    };
                    $moneySummary = in_array($key, ['ingresos', 'valor_costo', 'valor_venta'], true);
                @endphp
                <article class="report-summary-card"><span>{{ $summaryLabel }}</span><strong>{{ $value === null ? '—' : ($moneySummary ? 'S/ ' : '').number_format((float) $value, $moneySummary ? 2 : 0, ',', '.') }}</strong></article>
            @endforeach
        </div>
    @endif
    @if($type === 'stock-bajo')
        <section class="report-stock-alerts-card">
            <header class="report-results-card__heading">
                <div><span class="report-kicker">Atención requerida</span><h2>Productos bajo stock</h2></div>
                <span>{{ number_format((int) ($summary['reposicion'] ?? $rows->total())) }} productos</span>
            </header>
            <p>Existencias iguales o inferiores al mínimo de reposición. La lista completa está en el detalle de abajo.</p>
            <ul class="report-stock-alerts-list">
                @forelse($inventoryAlerts as $alert)
                    <li>
                        <div><strong>{{ $alert->producto }}</strong><small>Stock {{ number_format((float) $alert->stock, 2, ',', '.') }} <span>·</span> Mínimo {{ number_format((float) $alert->minimo, 2, ',', '.') }} <span>·</span> {{ $alert->almacen ?: 'Sin almacén asignado' }}</small></div>
                        <span class="report-stock-alerts-state {{ (float) $alert->stock <= 0 ? 'is-empty' : '' }}">{{ (float) $alert->stock <= 0 ? 'Agotado' : 'Por reponer' }}</span>
                    </li>
                @empty
                    <li class="report-empty-row">No hay productos por reponer.</li>
                @endforelse
            </ul>
        </section>
    @endif
    <section class="report-visual-card report-visual-card--{{ $type }}">
            <header class="report-visual-card__heading">
                <div><span class="report-kicker">Lectura visual</span><h2>{{ $visualization['title'] }}</h2><p>{{ $visualization['label'] }} · {{ in_array($type, ['inventario', 'stock-bajo', 'clientes', 'proveedores', 'saldos'], true) ? 'Estado actual' : $since.' al '.$until }}</p></div>
                <span class="report-visual-card__type">{{ strtoupper($visualization['type']) }}</span>
            </header>
            @if($visualization['data'] !== [])
                <div class="report-detail-chart">
                    <canvas
                        data-report-chart
                        data-chart-type="{{ $visualization['type'] }}"
                        data-chart-label="{{ $visualization['label'] }}"
                        data-chart-labels="{{ json_encode(array_keys($visualization['data']), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
                        data-chart-values="{{ json_encode(array_values($visualization['data']), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
                        data-chart-colors="{{ json_encode($visualization['palette']) }}"
                        role="img"
                        aria-label="{{ $visualization['title'] }}">
                    </canvas>
                </div>
            @else
                <p class="report-empty-chart" role="status">No hay información para graficar en este periodo.</p>
            @endif
    </section>
    <div class="report-toolbar"><strong>{{ $rows->total() }} registros encontrados</strong><div class="actions"><a class="btn btn-success" href="{{ route('reports.show', $type) }}?{{ http_build_query(['desde'=>$since,'hasta'=>$until,'formato'=>'xlsx']) }}">Exportar Excel</a><a class="btn btn-danger" href="{{ route('reports.show', $type) }}?{{ http_build_query(['desde'=>$since,'hasta'=>$until,'formato'=>'pdf']) }}">Exportar PDF</a><a class="btn btn-secondary" href="{{ route('reports.show', $type) }}?{{ http_build_query(['desde'=>$since,'hasta'=>$until,'formato'=>'csv']) }}">CSV</a><button type="button" class="btn btn-ghost" data-print>Imprimir</button></div></div>
    @php
        $reportFirstItem = (int) ($rows->firstItem() ?? 1);
        $reportFields = $rows->isNotEmpty() ? array_keys(\App\Services\Exports\ReportPresentation::numberedRecord((array) $rows->first(), $reportFirstItem)) : [];
    @endphp
    <section class="report-results-card">
        <header class="report-results-card__heading"><div><span class="report-kicker">Detalle documentado</span><h2>{{ $title }}</h2></div><span>{{ $rows->total() }} registros</span></header>
        <div class="table-wrap report-table {{ $type === 'ventas' ? 'report-table--sales' : '' }}">
            @if($type === 'ventas')
                <table>
                    <caption>Ventas del {{ $since }} al {{ $until }}</caption>
                    <thead><tr><th>Venta / Fecha</th><th>Cliente</th><th>Atendió</th><th>Total original</th><th>Medio de pago</th><th>Estado</th><th>Doc.</th></tr></thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <td><strong>#{{ $row->id_venta }}</strong><small>{{ \Carbon\Carbon::parse($row->fecha)->format('d/m/Y H:i') }}</small></td>
                                <td>{{ $row->cliente ?: 'Venta sin cliente' }}</td>
                                <td>{{ $row->usuario ?: 'No registrado' }}</td>
                                <td><strong>{{ $row->moneda ?: 'Sin moneda' }} {{ number_format((float) $row->importe, 2, ',', '.') }}</strong></td>
                                <td>{{ $row->pago ?: 'No documentado' }}</td>
                                <td><span class="sale-state {{ $row->estado === 'completada' ? 'positive' : 'negative' }}">{{ ucfirst($row->estado) }}</span></td>
                                <td>
                                    @if(auth()->user()->can('ventas_ver_listado') || (auth()->user()->can('ventas_crear') && (int) $row->id_usuario === (int) auth()->id()))
                                        <a class="table-icon-action" href="{{ route('sales.ticket', $row->id_venta) }}" aria-label="Ver ticket de venta" title="Ver ticket"><x-icon name="receipt"/><span class="sr-only">Ver ticket</span></a>
                                    @endif
                                </td>
                            </tr>
                        @empty<tr><td colspan="7">No hay resultados para este periodo.</td></tr>@endforelse
                    </tbody>
                </table>
            @else
                <table>
                    <caption>{{ $title }} · {{ $since }} al {{ $until }}</caption>
                    @if($reportFields !== [])<thead><tr>@foreach($reportFields as $key)<th>{{ \App\Services\Exports\ReportPresentation::fieldLabel((string) $key) }}</th>@endforeach</tr></thead>@endif
                    <tbody>@forelse($rows as $row)<tr>@foreach(\App\Services\Exports\ReportPresentation::numberedRecord((array) $row, $reportFirstItem + $loop->index) as $value)<td>{{ $value ?? 'No documentado' }}</td>@endforeach</tr>@empty<tr><td colspan="12">No hay resultados para este periodo.</td></tr>@endforelse</tbody>
                </table>
            @endif
        </div>
        {{ $rows->links('vendor.pagination.tailwind') }}
    </section>
</section>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/reports.css') }}?v={{ filemtime(public_path('css/reports.css')) }}">
@endpush
@push('scripts')
<script defer src="{{ asset('js/vendor/chart.umd.min.js') }}"></script>
<script defer src="{{ asset('js/reports.js') }}?v={{ filemtime(public_path('js/reports.js')) }}"></script>
@endpush
