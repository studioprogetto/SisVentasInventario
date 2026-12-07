@extends('layouts.app')
@section('title','Gastos externos')
@section('content')
<section class="module-shell expense-module">
    <header class="module-header">
        <h1>Gastos externos</h1>
        @include('expenses.navigation')
    </header>
    <div class="business-chart-grid">
        <section class="panel">
            <h2>Evolución del gasto</h2>
            <div class="business-chart">
                <canvas data-expense-chart="line" data-points="{{ $daily->toJson() }}" role="img" aria-label="Gastos por día"></canvas>
            </div>
            @if($daily->isNotEmpty())
                <details>
                    <summary>Ver valores diarios</summary>
                    @foreach($daily as $day)
                        <p>{{ $day->fecha }} · S/ {{ number_format($day->importe,2) }}</p>
                    @endforeach
                </details>
            @endif
        </section>
        <section class="panel">
            <h2>Gastos por categoría</h2>
            <div class="business-chart">
                <canvas data-expense-chart="doughnut" data-points="{{ $distribution->toJson() }}" role="img" aria-label="Distribución de gastos por categoría"></canvas>
            </div>
        </section>
    </div>
    @include('expenses.filters', ['filterRoute' => 'expenses.index'])
    <div class="module-actions">
        <a class="btn btn-secondary" href="{{ route('reports.show',['type'=>'gastos','desde'=>$since,'hasta'=>$until,'formato'=>'xlsx']) }}">Excel</a>
        <a class="btn btn-secondary" href="{{ route('reports.show',['type'=>'gastos','desde'=>$since,'hasta'=>$until,'formato'=>'pdf']) }}">PDF</a>
    </div>
<div class="business-kpis">@foreach($totals as $label=>$value)<article class="panel"><span>Gastos · {{ $label }}</span><strong>S/ {{ number_format($value,2) }}</strong></article>@endforeach</div>
<div class="business-kpis">@foreach(['ingresos_base'=>'Ingresos netos documentados','costo_ventas'=>'Costo de ventas documentado','utilidad_bruta'=>'Utilidad bruta documentada','gastos_externos'=>'Gastos externos','utilidad_neta'=>'Utilidad neta documentada'] as $key=>$label)<article class="panel"><span>{{ $label }}</span><strong>{{ $profit[$key] === null ? 'Pendiente de documentar' : 'S/ '.number_format($profit[$key],2) }}</strong></article>@endforeach</div>
<p>Resultados generales del período en PEN. {{ $profit['lineas_sin_costo'] }} líneas sin costo histórico; {{ $profit['lineas_sin_ingreso'] }} sin ingreso neto documentado. {{ $profit['ventas_sin_base'] }} ventas sin importe base y {{ $profit['devoluciones_sin_documentar'] }} devoluciones incompletas. No se calcula utilidad definitiva mientras falte documentación.</p>
</section>
@endsection
@push('scripts')<script defer src="{{ asset('js/vendor/chart.umd.min.js') }}"></script>@endpush
