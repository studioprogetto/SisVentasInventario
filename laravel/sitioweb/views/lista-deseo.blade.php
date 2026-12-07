@extends('catalog.layout')
@section('title','Mi lista de deseos')
@section('content')
<h1>Mi lista de deseos</h1>
<p>Tu selección se guarda en este navegador. Confirma disponibilidad y cantidades por WhatsApp.</p>
<a href="{{ route('catalog.index') }}">Seguir explorando →</a>
<p data-status role="status"></p>
<div class="cards" data-list></div>
<a class="btn" data-order hidden>Consultar mi lista por WhatsApp</a>
@endsection