@extends('layouts.app')
@section('title','Notificaciones')
@push('styles')
<style>
    .notifications-heading{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap}
    .notifications-heading h1{margin:0}
    .notifications-toolbar,.notifications-bulk-form{display:flex;align-items:center;justify-content:flex-end;gap:.65rem;flex-wrap:wrap}
    .activity-center .notifications-bulk-form{display:flex;gap:.65rem;margin:0}
    .notifications-bulk-form .btn{min-height:42px;padding:.62rem .9rem;white-space:nowrap}
    .notifications-bulk-form .icon{width:1.05rem;height:1.05rem;flex:none}
    .notifications-bulk-form button:disabled{opacity:.48;cursor:not-allowed;filter:grayscale(.2)}
    .notifications-status{padding:.85rem 1rem;border-left:4px solid var(--success,#168a66)}
    .stock-alert-summary{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-block:1rem;padding:1.15rem 1.25rem;border:1px solid color-mix(in srgb,#d44d62 28%,var(--line));border-inline-start:5px solid #d44d62;background:linear-gradient(115deg,color-mix(in srgb,#d44d62 9%,var(--surface)),var(--surface))}
    .stock-alert-summary__copy{display:flex;align-items:center;gap:.9rem;min-width:0}
    .stock-alert-summary__icon{display:grid;place-items:center;flex:none;width:42px;height:42px;border-radius:13px;background:color-mix(in srgb,#d44d62 14%,var(--surface));color:#b32f49}
    .stock-alert-summary h2{margin:0;font-size:1rem}
    .stock-alert-summary p{margin:.2rem 0 0;color:var(--muted);font-size:.85rem}
    .stock-alert-summary p strong{color:#b32f49;font-size:1rem}
    @media(max-width:640px){.stock-alert-summary{align-items:stretch;flex-direction:column}.stock-alert-summary .btn{width:100%}}
    @media(max-width:640px){.notifications-heading,.notifications-toolbar{align-items:stretch;width:100%}.notifications-toolbar{flex-direction:column}.activity-center .notifications-bulk-form{display:grid;grid-template-columns:1fr}.notifications-bulk-form .btn,.notifications-toolbar>.btn{width:100%}}
</style>
@endpush
@section('content')
<section class="activity-center" @unless($trash) data-notification-inbox data-latest-notification="{{ $latest }}" data-notification-user="{{ auth()->id() }}" @endunless>
<header class="notifications-heading"><h1>{{ $trash ? 'Notificaciones eliminadas' : 'Notificaciones' }}</h1>
<div class="notifications-toolbar">
<a class="btn btn-secondary" href="{{ route('notifications.index', $trash ? ['conservar'=>1] : ['eliminadas'=>1]) }}">{{ $trash ? 'Volver a la bandeja' : 'Ver eliminadas' }}</a>
@unless($trash)
<button class="btn btn-secondary" type="button" data-notification-sound aria-pressed="false" hidden>Activar sonido</button>
<form method="POST" action="{{ route('notifications.bulk') }}" class="notifications-bulk-form">
@csrf
<button class="btn btn-success" type="submit" name="accion" value="leer_todas" @disabled($unreadCount === 0) aria-label="Marcar todas las notificaciones como leídas" title="Marcar todas como leídas">
<x-icon name="check-circle"/><span>Marcar todas como leídas</span>
</button>
<button class="btn btn-danger" type="submit" name="accion" value="eliminar_todas" @disabled($activeCount === 0) aria-label="Mover todas las notificaciones a eliminadas" title="Mover todas a eliminadas">
<x-icon name="ban"/><span>Eliminar todas</span>
</button>
</form>
@endunless
</div></header>
@unless($trash)
<div class="neo-card notifications-status" data-notification-new hidden>
    <span role="status">Hay notificaciones nuevas.</span>
    <a class="btn btn-secondary" href="{{ route('notifications.index') }}">Actualizar bandeja</a>
</div>
@endunless
@if(session('status'))<div class="neo-card notifications-status" role="status" aria-live="polite">{{ session('status') }}</div>@endif
@if($lowStockCount !== null)
<section class="neo-card stock-alert-summary" data-low-stock-summary aria-labelledby="stock-alert-summary-title" @if($lowStockCount === 0) hidden @endif>
    <div class="stock-alert-summary__copy">
        <span class="stock-alert-summary__icon" aria-hidden="true"><x-icon name="alert"/></span>
        <div>
            <h2 id="stock-alert-summary-title">Alerta de inventario</h2>
            <p>Tienes <strong data-low-stock-count>{{ number_format($lowStockCount) }}</strong> <span data-low-stock-unit>{{ $lowStockCount === 1 ? 'producto' : 'productos' }}</span> con bajo stock.</p>
        </div>
    </div>
    <a class="btn btn-primary" href="{{ $stockDetailUrl }}">Ver detalle <x-icon name="arrow"/></a>
</section>
@endif
@if($trash)<p>Las notificaciones se eliminan definitivamente después de 30 días.</p>
@else<form method="POST" action="{{ route('notifications.preference') }}">@csrf
<label><input type="checkbox" name="auto" value="1" @checked(auth()->user()->avisos_autolectura)> Marcar como leídas al abrir la bandeja</label>
<button class="btn btn-secondary">Guardar preferencia</button></form>@endif
@foreach($requests as $approval)
@php($details = json_decode($approval->datos,true))
<article class="neo-card activity-card"><div><h2>Solicitud {{ $loop->iteration }} · Cambio o saldo pendiente</h2>
<p>Destino: {{ $details['destino'] ?? 'saldo' }} · {{ $details['observacion'] }}</p>
@foreach($details['productos'] as $line)<p>{{ $line['cantidad'] }} unidades del producto solicitado</p>@endforeach
<a href="{{ route('sales.ticket',$approval->venta) }}">Revisar ticket</a></div>
<form method="POST" action="{{ route('returns.decide',$approval->id) }}">@csrf
<button class="btn btn-success" name="decision" value="aprobada">Aprobar solicitud</button>
<button class="btn btn-danger" name="decision" value="rechazada">Rechazar</button></form></article>
@endforeach
@if($requests instanceof \Illuminate\Pagination\LengthAwarePaginator){{ $requests->links('vendor.pagination.tailwind') }}@endif
@forelse($items as $item)
<article class="neo-card activity-card"><div><small>{{ $item->created_at }} · {{ $item->leido ? 'Leída' : 'Sin leer' }}</small><h2>{{ $item->titulo }}</h2>@if($item->titulo === \App\Services\Notifications\IncidentCause::TITLE)
<details class="incident-details" open><summary>¿Por qué ocurrió este error?</summary><p>{{ filled($item->mensaje) ? $item->mensaje : 'Este aviso antiguo no guardó la explicación. Los incidentes nuevos incluirán la causa detectada.' }}</p></details>
@else<p>{{ $item->mensaje }}</p>@endif</div>
<form method="POST" action="{{ route('notifications.update',$item->id) }}">@csrf @method('PATCH')
@if($trash)<button class="btn btn-secondary" name="accion" value="restaurar">Restaurar</button>
@else @if($item->url)<a class="btn btn-success" href="{{ $item->url }}">Ver detalle</a>@endif
<button class="btn btn-secondary" name="accion" value="{{ $item->leido ? 'pendiente' : 'leer' }}">{{ $item->leido ? 'Marcar sin leer' : 'Marcar leída' }}</button>
<button class="btn btn-danger" name="accion" value="eliminar">Eliminar</button>@endif</form></article>
@empty<p class="card">No hay notificaciones en esta bandeja.</p>@endforelse
{{ $items->links('vendor.pagination.tailwind') }}
</section>
@endsection
