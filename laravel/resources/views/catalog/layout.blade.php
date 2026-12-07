<!doctype html>
<html lang="es-PE"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
@php
 $brand = 'STUDIO & PROGETTO';
 $heading = trim($__env->yieldContent('title', 'Materiales para crear'));
 $description = trim($__env->yieldContent('description', 'Papelería, herramientas y materiales para arquitectura, arte y diseño en Trujillo. Descubre productos, precios y disponibilidad en Studio & Progetto.'));
 $canonical = request()->routeIs('catalog.index') && request()->filled('categoria') ? route('catalog.index', ['categoria' => request('categoria')]) : url()->current();
@endphp
<title>{{ $heading }} · {{ $brand }}</title><meta name="description" content="{{ $description }}"><link rel="canonical" href="{{ $canonical }}">
@if(request()->routeIs('store.lista-deseo') || request()->hasAny(['q','minimo','maximo','orden','disponibilidad','page']))<meta name="robots" content="noindex,follow">@endif
<meta name="theme-color" content="#1a2a44"><meta property="og:locale" content="es_PE"><meta property="og:site_name" content="{{ $brand }}">
<meta name="twitter:card" content="summary_large_image"><link rel="alternate" hreflang="es-PE" href="{{ $canonical }}">
<meta property="og:title" content="{{ $heading }} · {{ $brand }}"><meta property="og:description" content="{{ $description }}">
<meta property="og:type" content="{{ isset($product) ? 'product' : 'website' }}"><meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ isset($product) ? route('catalog.image',$product->id_producto) : asset('img/categories-editorial.jpg') }}">
<link rel="icon" href="{{ route('brand.logo') }}"><link rel="stylesheet" href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}">
<script defer src="{{ asset('js/store.js') }}?v={{ filemtime(public_path('js/store.js')) }}"></script>
</head>
<body data-phone="{{ preg_replace('/[^0-9]/', '', config('business.phone')) }}" data-products="{{ route('catalog.api.products') }}" data-detail="{{ route('catalog.product','SLUG') }}" data-api-detail="{{ route('catalog.api.product','SLUG') }}" data-selection="{{ route('store.selection') }}" data-catalog="{{ route('catalog.index') }}" data-scene-script="{{ asset('js/store-scene.js') }}" data-three-script="{{ asset('vendor/three.min.js') }}">
<svg class="svg-defs" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
<symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></symbol>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M20.8 8.6c0 4.4-8.8 10.1-8.8 10.1S3.2 13 3.2 8.6a4.6 4.6 0 0 1 8.8-1.8 4.6 4.6 0 0 1 8.8 1.8Z"/></symbol>
<symbol id="i-bag" viewBox="0 0 24 24"><path d="M4 8h16l-1 13H5L4 8Z M9 9V6a3 3 0 0 1 6 0v3"/></symbol>
<symbol id="i-arrow" viewBox="0 0 24 24"><path d="M4 12h16m-6-6 6 6-6 6"/></symbol>
<symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="3"/></symbol>
<symbol id="i-close" viewBox="0 0 24 24"><path d="M5 5 19 19M19 5 5 19"/></symbol>
<symbol id="i-menu" viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></symbol>
<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 4v16M4 12h16"/></symbol>
<symbol id="i-minus" viewBox="0 0 24 24"><path d="M4 12h16"/></symbol>
</svg>
<a class="skip" href="#main">Saltar al contenido</a>
<div class="promo"><div class="wrap promo-inner"><span>TRUJILLO · PERÚ</span><span>Delivery gratis en Trujillo por compras mayores a S/ 199</span><a href="{{ route('store.preguntasFrecuentes') }}">Conoce más ↗</a></div></div>
<header class="site-header"><div class="wrap header-inner">
<a class="brand" href="{{ route('store.home') }}" aria-label="Studio & Progetto, ir al inicio"><img src="{{ route('brand.logo') }}" alt="" width="44" height="44"><span>STUDIO <em>&</em> PROGETTO<small>Ideas que toman forma.</small></span></a>
<nav class="desktop-nav" aria-label="Principal"><a href="{{ route('store.home') }}" @if(request()->routeIs('store.home')) aria-current="page" @endif>Inicio</a><a href="{{ route('catalog.index') }}" @if(request()->routeIs('catalog.*')) aria-current="page" @endif>Catálogo</a><a href="{{ route('store.home') }}#colecciones">Colecciones</a><a href="{{ route('store.nosotros') }}">Nosotros</a><a href="{{ route('store.contacto') }}">Contacto</a></nav>
<div class="header-actions"><button class="icon-btn" type="button" data-search-open aria-label="Abrir búsqueda"><svg><use href="#i-search"/></svg></button><a class="icon-btn" href="{{ route('store.lista-deseo') }}" aria-label="Ver favoritos"><svg><use href="#i-heart"/></svg><span class="counter" data-count>0</span></a><button class="icon-btn" type="button" data-cart-open aria-label="Abrir carrito"><svg><use href="#i-bag"/></svg><span class="counter" data-cart-count>0</span></button><button class="icon-btn mobile-menu-btn" type="button" data-menu-open aria-label="Abrir menú" aria-expanded="false"><svg><use href="#i-menu"/></svg></button></div>
</div><nav class="mobile-nav wrap" data-mobile-nav aria-label="Menú móvil" hidden><a href="{{ route('store.home') }}">Inicio</a><a href="{{ route('catalog.index') }}">Catálogo</a><a href="{{ route('store.home') }}#colecciones">Colecciones</a><a href="{{ route('store.nosotros') }}">Nosotros</a><a href="{{ route('store.contacto') }}">Contacto</a></nav></header>
<div class="search-panel" data-search-panel hidden><form class="wrap search-panel-inner" action="{{ route('catalog.index') }}" role="search"><svg><use href="#i-search"/></svg><input type="search" name="q" maxlength="100" autocomplete="off" placeholder="Busca materiales, marcas o herramientas" aria-label="Buscar productos" data-suggest><button class="icon-btn" type="button" data-search-close aria-label="Cerrar búsqueda"><svg><use href="#i-close"/></svg></button><div class="suggestions" data-suggestions aria-live="polite"></div></form></div>
<main id="main">@yield('content')</main>
<div class="toast" id="message" role="status" aria-live="polite"></div>
<dialog class="store-dialog" data-quick-dialog aria-labelledby="quick-title"><button class="icon-btn dialog-close" type="button" data-dialog-close aria-label="Cerrar vista rápida"><svg><use href="#i-close"/></svg></button><div data-quick-content></div></dialog>
<dialog class="cart-drawer" data-cart-dialog aria-labelledby="cart-title"><div class="drawer-head"><div><span class="eyebrow">TU SELECCIÓN</span><h2 id="cart-title">Tu carrito <span data-cart-count-text>0</span></h2></div><button class="icon-btn" type="button" data-cart-close aria-label="Cerrar carrito"><svg><use href="#i-close"/></svg></button></div><div class="drawer-items" data-cart-items></div><div class="drawer-bottom"><p data-delivery-note></p><div class="drawer-total"><span>Subtotal estimado</span><strong data-cart-total>S/ 0.00</strong></div><small>Precio y disponibilidad se confirman antes de pagar.</small><a class="btn btn-lime" data-cart-checkout href="#" target="_blank" rel="noopener">Enviar pedido por WhatsApp <svg><use href="#i-arrow"/></svg></a></div></dialog>
<footer class="site-footer"><div class="wrap footer-grid"><div><a class="footer-brand" href="{{ route('store.home') }}">STUDIO <em>&</em> PROGETTO</a><p>Ideas que toman forma. Materiales para crear, imaginar y construir en Trujillo.</p><a href="https://www.instagram.com/studioprogettosac/" target="_blank" rel="noopener">Instagram ↗</a></div><div><h2>Explora</h2><a href="{{ route('catalog.index') }}">Catálogo</a><a href="{{ route('store.home') }}#colecciones">Colecciones</a><a href="{{ route('store.nosotros') }}">Nosotros</a><a href="{{ route('store.contacto') }}">Contacto</a></div><div><h2>Ayuda</h2><a href="{{ route('store.preguntasFrecuentes') }}">Preguntas frecuentes</a><a href="{{ route('store.terminosCondiciones') }}">Términos y condiciones</a><a href="{{ route('store.politicasPrivacidad') }}">Privacidad</a></div><div><h2>Encuéntranos</h2><p>{{ config('business.address') }}<br>{{ config('business.district') }}</p><a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', config('business.phone')) }}" target="_blank" rel="noopener">Escríbenos por WhatsApp ↗</a></div></div><div class="wrap footer-bottom"><span>© {{ date('Y') }} {{ $brand }}</span><span>Hecho para quienes crean.</span></div></footer>
</body></html>
