@can('productos_ver_lista')
    @php
        $inventoryHealth = $summary['inventory_health'];
        $inventoryTotal = max(1, (int) ($inventoryHealth->total ?? 0));
    @endphp
    <article class="rc-card rc-card--inventario rc-card--health" data-area="inventario" data-name="Salud del inventario">
        <div class="rc-card-head"><span class="rc-number">{{ str_pad((string) ($typeCount + 1), 2, '0', STR_PAD_LEFT) }}</span><x-icon name="box" /></div>
        <h2>Salud del inventario</h2>
        <p>{{ number_format((int) ($inventoryHealth->total ?? 0)) }} productos activos · existencias actuales en todos los almacenes.</p>
        <dl class="health-values">
            @foreach([
                'suficiente' => ['Sobre mínimo', 'report-metric--good'],
                'reposicion' => ['Por reponer', 'report-metric--warning'],
                'agotados' => ['Agotados', 'report-metric--danger'],
            ] as $key => [$label, $tone])
                @php($value = (int) ($inventoryHealth->$key ?? 0))
                <div class="report-metric {{ $tone }}">
                    <dt>{{ $label }}</dt>
                    <dd>{{ number_format($value) }}</dd>
                    <span class="report-meter" aria-hidden="true"><i style="width: {{ min(100, $value / $inventoryTotal * 100) }}%"></i></span>
                </div>
            @endforeach
        </dl>
        <div class="rc-card-foot"><small>Inventario</small><a class="btn btn-secondary" href="{{ route('reports.show', ['type' => 'inventario'] + $dates) }}">Ver reporte <x-icon name="arrow" /></a></div>
    </article>
@endcan
