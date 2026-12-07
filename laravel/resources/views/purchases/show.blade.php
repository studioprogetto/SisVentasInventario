@extends('layouts.app')
@section('title','Orden de compra · '.config('business.name', 'Studio & Progetto'))
@section('content')
<section class="module-shell">
<header class="module-header"><div><span class="eyebrow">Abastecimiento</span><h1>Orden de compra</h1><p>{{ $purchase->proveedor?->nombre_proveedor }} · {{ $purchase->almacen?->nombre }} · {{ $states[$purchase->estado] ?? $purchase->estado }}</p></div><a class="btn btn-secondary" href="{{ route('purchases.index') }}">Volver a compras</a></header>
<div class="business-kpis"><article class="panel"><span>Total pedido</span><strong>{{ $purchase->moneda_codigo }} {{ number_format($purchase->total_compra,2) }}</strong></article><article class="panel"><span>Llegada estimada</span><strong>{{ $purchase->fecha_estimada ? \Carbon\Carbon::parse($purchase->fecha_estimada)->locale('es')->translatedFormat('l d/m/Y') : 'Sin fecha acordada' }}</strong></article><article class="panel"><span>Recibidas / pedidas</span><strong>{{ $received->sum() }} / {{ $purchase->detalles->sum('cantidad') }}</strong></article></div>
<p>Creada {{ $purchase->fecha_compra?->format('d/m/Y H:i') }} · Responsable: {{ $purchase->usuario?->nombre_completo }}</p><p>{{ $purchase->observaciones }}</p>
<div class="table-wrap"><table><caption>Productos solicitados</caption><thead><tr><th>N.º</th><th>Producto</th><th>Unidad</th><th>Almacén receptor</th><th>Pedidos</th><th>Recibidos</th><th>Pendientes</th><th>Costo de compra</th><th>Subtotal</th></tr></thead><tbody>
@foreach($purchase->detalles->sortBy(fn ($line) => $line->producto?->nombre ?? "") as $line)<tr><td>{{ $loop->iteration }}</td><td>{{ $line->producto?->nombre }}</td><td>{{ ucfirst($line->unidad_medida ?? 'unidad') }}</td><td>{{ $line->almacen?->nombre ?? $purchase->almacen?->nombre }}</td><td>{{ $line->cantidad }}</td><td>{{ $received[$line->id_detalle_compra] ?? 0 }}</td><td>{{ $line->cantidad-($received[$line->id_detalle_compra] ?? 0) }}</td><td>{{ $purchase->moneda_codigo }} {{ number_format($line->costo_unitario,2) }}</td><td>{{ number_format($line->cantidad*$line->costo_unitario,2) }}</td></tr>@endforeach
</tbody></table></div>
@can('compras_recibir')
@if(in_array($purchase->estado,['solicitada','pedido_realizado','recepcion_parcial']))
<button type="button" class="btn btn-success" data-open-create="recibir-compra">Registrar recepción</button>
<x-create-dialog id="recibir-compra" title="Recepción de mercadería">
<form method="POST" action="{{ route('purchases.receive',$purchase->id_compra) }}" data-receipt-form>@csrf
<input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string)\Illuminate\Support\Str::uuid()) }}">
<p>Registra únicamente las unidades que llegaron en esta entrega. El transporte se reparte entre todas: buenas y defectuosas.</p>
<label>Transporte de esta entrega ({{ $purchase->moneda_codigo }})<input type="number" name="transporte" min="0" step="0.01" required value="{{ old('transporte') }}"><small>Escribe 0 si no hubo costo de transporte.</small></label>
@foreach($purchase->detalles as $index=>$line)
@php($remaining=$line->cantidad-($received[$line->id_detalle_compra] ?? 0))
@if($remaining>0)<fieldset class="receipt-line" data-cost="{{ $line->costo_unitario }}"><legend>{{ $line->producto?->nombre }} · pendientes {{ $remaining }}</legend>
<input type="hidden" name="lineas[{{ $index }}][detalle]" value="{{ $line->id_detalle_compra }}">
<div class="form-grid"><label>Buenas<input type="number" name="lineas[{{ $index }}][buenas]" value="{{ old('lineas.'.$index.'.buenas',0) }}" min="0" max="{{ $remaining }}" required data-received-quantity></label><label>Defectuosas<input type="number" name="lineas[{{ $index }}][defectuosas]" value="{{ old('lineas.'.$index.'.defectuosas',0) }}" min="0" max="{{ $remaining }}" required data-received-quantity @readonly(!auth()->user()->isAdministrator())></label>
@if(auth()->user()->isAdministrator())<label>Falla encontrada<input name="lineas[{{ $index }}][falla]" maxlength="180" value="{{ old('lineas.'.$index.'.falla') }}"></label><label>Margen de recuperación (%)<input type="number" name="lineas[{{ $index }}][margen]" min="0" max="999" step="0.01" value="{{ old('lineas.'.$index.'.margen',$defectiveMargins[$line->id_producto] ?? 0) }}"></label>@endif</div><p data-receipt-line-preview></p></fieldset>@endif
@endforeach
<p data-receipt-preview aria-live="polite">Completa las cantidades para previsualizar el costo.</p>
@if(auth()->user()->isAdministrator())<label class="check-row"><input type="checkbox" name="confirmar_defectuosos" value="1">Confirmo las fallas y el registro de las variantes defectuosas con precio de recuperación.</label>@endif
<label>Observaciones<textarea name="observaciones" maxlength="1000" placeholder="Anota diferencias, incidencias o detalles de la entrega.">{{ old('observaciones') }}</textarea><small>Máximo 1,000 caracteres.</small></label><button class="btn btn-success">Confirmar recepción</button></form></x-create-dialog>
@endif
@endcan
@can('compras_crear')
@php($targets=match($purchase->estado){'borrador'=>['pendiente_envio','cancelada'],'pendiente_envio'=>['pedido_realizado','cancelada'],'pedido_realizado','solicitada'=>['cancelada'],default=>[]})
@if($targets)<form method="POST" action="{{ route('purchases.transition',$purchase->id_compra) }}" class="panel form-grid">@csrf<label>Nuevo estado<select name="estado">@foreach($targets as $target)@if($target!=='cancelada'||auth()->user()->isAdministrator())<option value="{{ $target }}">{{ $states[$target] }}</option>@endif @endforeach</select></label><label>Motivo<input name="motivo" required minlength="5" maxlength="255"></label><button class="btn btn-primary">Actualizar estado</button></form>@endif
@endcan
<h2>Recepciones y costos documentados</h2>
@forelse($receipts as $receipt)<section class="panel"><h3>Recepción {{ $loop->iteration }} · {{ $receipt->fecha }}</h3><p>{{ $receipt->nombre_completo }} · {{ $receipt->unidades }} unidades · Transporte {{ $purchase->moneda_codigo }} {{ number_format($receipt->transporte,2) }}</p><p>{{ $receipt->observaciones }}</p><div class="table-wrap"><table><thead><tr><th>N.º</th><th>Producto / condición</th><th>Almacén</th><th>Unidades</th><th>Transporte asignado</th><th>Costo real unitario PEN</th><th>Costo total PEN</th><th>Falla / observaciones</th></tr></thead><tbody>@foreach($lots->where('recepcion',$receipt->id)->sortBy('nombre') as $lot)<tr><td>{{ $loop->iteration }}</td><td>{{ $lot->nombre }} · {{ $lot->defectuoso?'Defectuoso':'Conforme' }}</td><td>{{ $lot->almacen_nombre ?? $purchase->almacen?->nombre }}</td><td>{{ $lot->cantidad }}</td><td>{{ number_format($lot->transporte_asignado,2) }}</td><td>{{ number_format($lot->costo_unitario_base,6) }}</td><td>{{ number_format($lot->costo_total_base,2) }}</td><td>{{ $lot->observaciones }}</td></tr>@endforeach</tbody></table></div></section>
@empty<p class="panel">Esta orden todavía no tiene recepciones documentadas en el nuevo registro de lotes. Los movimientos históricos se conservan en el kardex.</p>@endforelse
<details class="panel"><summary>Historial de la orden</summary><ul>@foreach($events as $event)<li>{{ $event->created_at }} · {{ $event->accion }} · Usuario {{ $event->nombre_completo ?? 'Sistema' }}</li>@endforeach</ul></details>
</section>
@endsection
