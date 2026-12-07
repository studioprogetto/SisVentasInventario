@extends('catalog.layout')
@section('title','Mi lista de deseos')
@section('content')
<section class="wrap favorites-page"><span class="eyebrow">TU SELECCIÓN PERSONAL</span><h1>Mis <em>favoritos.</em></h1>
<p>Tu selección se guarda en este navegador. Los precios y la disponibilidad se actualizan desde nuestro catálogo.</p>
<a class="text-link" href="{{ route('catalog.index') }}">Seguir explorando <svg><use href="#i-arrow"/></svg></a>
<p data-status role="status"></p>
<div class="cards" data-list></div>
<a class="btn btn-dark" data-order hidden target="_blank" rel="noopener">Consultar mi lista por WhatsApp <svg><use href="#i-arrow"/></svg></a></section>
@endsection
