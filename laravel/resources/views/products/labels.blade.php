@extends('layouts.app')

@section('title', 'Etiquetas de productos — '.config('business.name'))

@section('content')
<section class="label-print-page">
    <header class="label-print-toolbar">
        <div><span>IMPRESIÓN DE ESTANTES</span><h1>Etiquetas preparadas</h1><p>{{ count($labels) }} etiquetas · tamaño físico 5 × 3 cm</p></div>
        <div><a href="{{ route('products.labels') }}" class="label-toolbar-button label-toolbar-button--soft">Cambiar selección</a><button type="button" class="label-toolbar-button label-toolbar-button--primary" data-print-labels>Imprimir etiquetas</button></div>
    </header>

    <div class="shelf-labels">
        @foreach($labels as $label)
            <article class="shelf-label">
                <div class="shelf-label__image"><img src="{{ $label['imagen'] }}" alt="{{ $label['nombre'] }}" data-image-fallback="{{ asset('img/logo.png') }}"></div>
                <div class="shelf-label__content">
                    <h2>{{ $label['nombre'] }}</h2>
                    <p>{{ $label['descripcion'] ?: ' ' }}</p>
                    <strong>S/ {{ number_format((float) $label['precio'], 2, '.', ',') }}</strong>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endsection

@push('styles')
<style>
.label-print-page{display:grid;gap:20px;color:var(--text)}
.label-print-toolbar{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:18px 20px;border:1px solid var(--line);border-radius:18px;background:var(--surface);box-shadow:var(--shadow)}
.label-print-toolbar>div:first-child>span{font-size:.68rem;font-weight:750;letter-spacing:.12em;color:var(--green)}
.label-print-toolbar h1{margin:4px 0;font-size:1.45rem}.label-print-toolbar p{margin:0;color:var(--muted);font-size:.82rem}
.label-print-toolbar>div:last-child{display:flex;gap:9px;flex-wrap:wrap}
.label-toolbar-button{min-height:42px;padding:9px 14px;border:1px solid var(--line);border-radius:11px;font:inherit;font-size:.8rem;font-weight:700;text-decoration:none;cursor:pointer}
.label-toolbar-button--primary{background:#3456bb;color:white}.label-toolbar-button--soft{background:var(--raised);color:var(--text)}
.shelf-labels{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));align-items:start;gap:14px}
.shelf-label{display:flex;align-items:center;gap:3mm;width:100%;aspect-ratio:5/3;min-height:0;padding:3mm;overflow:hidden;border:1px solid var(--line);border-radius:10px;background:#fff;color:#17253b;box-shadow:var(--shadow);break-inside:avoid;page-break-inside:avoid}
.shelf-label__image{flex:0 0 22%;height:100%;display:grid;place-items:center;overflow:hidden}
.shelf-label__image img{display:block;width:100%;height:100%;object-fit:contain}
.shelf-label__content{display:grid;grid-template-rows:auto 1fr auto;gap:1.1mm;min-width:0;height:100%;flex:1}
.shelf-label__content h2{display:-webkit-box;overflow:hidden;margin:0;font-size:clamp(8px,2.4vw,11px);line-height:1.12;font-weight:750;text-transform:uppercase;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.shelf-label__content p{display:-webkit-box;overflow:hidden;margin:0;color:#53647a;font-size:clamp(7px,1.8vw,9px);line-height:1.15;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.shelf-label__content strong{color:#176b50;font-size:clamp(10px,2.8vw,14px);line-height:1;font-weight:800}
@media(max-width:600px){.shelf-labels{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.shelf-label{padding:2mm;gap:2mm;border-radius:8px}}
@media print{
    @page{size:A4 portrait;margin:5mm}
    html,body{width:auto!important;min-width:0!important;margin:0!important;padding:0!important;background:#fff!important;color:#17253b!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    body.admin-app{background:#fff!important}
    .sidebar,.topbar,.footer,.label-print-toolbar{display:none!important}
    .workspace{width:100%!important;margin:0!important;padding:0!important}
    .shell{width:100%!important;max-width:none!important;margin:0!important;padding:0!important}
    .label-print-page{display:block!important;margin:0!important;padding:0!important}
    .shelf-labels{display:grid!important;grid-template-columns:repeat(3,50mm)!important;grid-auto-rows:30mm!important;gap:2mm!important;align-content:start!important;justify-content:start!important}
    .shelf-label{display:flex!important;box-sizing:border-box!important;width:50mm!important;height:30mm!important;min-height:30mm!important;max-height:30mm!important;aspect-ratio:auto!important;padding:2mm!important;gap:2mm!important;border:.25mm solid #b8c4d3!important;border-radius:1.5mm!important;background:#fff!important;color:#17253b!important;box-shadow:none!important;overflow:hidden!important}
    .shelf-label__image{flex-basis:22%!important;height:100%!important}.shelf-label__content{gap:1mm!important}
    .shelf-label__content h2{font-size:7.5pt!important;line-height:1.05!important}.shelf-label__content p{font-size:6pt!important;line-height:1.05!important;color:#475569!important}.shelf-label__content strong{font-size:9pt!important;color:#176b50!important}
}
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/label-print.js') }}?v={{ filemtime(public_path('js/label-print.js')) }}" defer></script>
@endpush
