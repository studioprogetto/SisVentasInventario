<!doctype html>
<html lang="es-PE">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
@php
    $brand = config('business.name') ?: 'Studio & Progetto';
    $heading = trim($__env->yieldContent('title', 'Catálogo de productos'));
    $description = trim($__env->yieldContent('description', $heading.' de '.$brand.'. Papelería, útiles y materiales para arquitectura, arte y diseño en Trujillo, Perú.'));
    $canonical = request()->routeIs('catalog.index') ? request()->fullUrl() : url()->current();
@endphp
<title>{{ $heading }} · {{ $brand }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
@if(request()->routeIs('store.lista-deseo') || request()->hasAny(['q','minimo','maximo','orden']))
<meta name="robots" content="noindex,follow">
@endif
<meta property="og:title" content="{{ $heading }} · {{ $brand }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ isset($product) ? route('catalog.image',$product->id_producto) : route('brand.logo') }}">
<link rel="icon" href="{{ route('brand.logo') }}">
<link rel="stylesheet" href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}">
<script defer src="{{ asset('js/store.js') }}?v={{ filemtime(public_path('js/store.js')) }}"></script>
</head>
<body data-phone="{{ preg_replace('/[^0-9]/', '', config('business.phone')) }}" data-products="{{ route('catalog.api.products') }}" data-detail="{{ route('catalog.product','SLUG') }}" data-selection="{{ route('store.selection') }}">
<a class="skip" href="#main">Saltar al contenido</a>
<header><div class="wrap bar">
<a class="brand" href="{{ route('store.home') }}"><img src="{{ route('brand.logo') }}" alt="" width="46" height="46">{{ $brand }}</a>
<nav aria-label="Principal">
@foreach(['store.home'=>'Inicio','catalog.index'=>'Catálogo','store.nosotros'=>'Nosotros','store.contacto'=>'Contacto'] as $dest=>$text)
<a href="{{ route($dest) }}" @if(request()->routeIs($dest)) aria-current="page" @endif>{{ $text }}</a>
@endforeach
</nav>
<a class="pill" href="{{ route('store.lista-deseo') }}">♡ Mi lista <span data-count>0</span></a>
</div></header>
<main class="wrap" id="main">@yield('content')</main>
<p role="status" id="message"></p>
<footer><div class="wrap"><strong>{{ $brand }}</strong><nav aria-label="Ayuda">
@foreach(['contacto'=>'Contacto','preguntasFrecuentes'=>'Preguntas frecuentes','terminosCondiciones'=>'Términos y condiciones','politicasPrivacidad'=>'Privacidad'] as $page=>$text)
<a href="{{ route('store.'.$page) }}">{{ $text }}</a>
@endforeach
<a href="https://www.instagram.com/studioprogettosac/">Instagram</a>
</nav></div></footer>
</body></html>