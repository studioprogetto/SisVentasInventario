@extends('catalog.layout')
@section('title','Papelería y materiales de diseño en Trujillo')
@section('content')
<section class="hero">
<div><small>TRUJILLO · PERÚ</small>
<h1>De la idea<br>al papel<span>.</span></h1>
<p>Encuentra útiles escolares, papelería y materiales para tus proyectos de arquitectura y diseño.</p>
<form action="{{ route('catalog.index') }}" role="search"><input type="search" name="q" maxlength="100" placeholder="¿Qué necesitas hoy?" aria-label="Buscar productos" data-suggest autocomplete="off"><button>Buscar</button></form>
<div data-suggestions aria-live="polite"></div>
<a href="{{ route('catalog.index') }}">Explorar todo el catálogo →</a></div>
<video muted playsinline loop controls preload="metadata" aria-label="Conoce Studio & Progetto" src="{{ asset('studio.mp4') }}"></video>
</section>
<nav class="chips" aria-label="Categorías">
@foreach($categories as $category)
<a class="pill" href="{{ route('catalog.index',['categoria'=>$category->id_categoria]) }}">{{ $category->nombre }}</a>
@endforeach
</nav>
<h2>Lo último en tienda</h2>
@include('store::cards')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'Store','name'=>$brand ?? config('business.name'),'url'=>route('store.home'),'telephone'=>config('business.phone'),'address'=>['@type'=>'PostalAddress','streetAddress'=>config('business.address'),'addressLocality'=>'Trujillo','addressCountry'=>'PE']],JSON_HEX_TAG) !!}</script>
@endsection