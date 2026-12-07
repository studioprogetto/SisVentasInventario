@extends('catalog.layout')
@section('title','Contacto y horarios en Trujillo')
@section('content')
<section class="wrap contact-page"><div><span class="eyebrow">ESTAMOS CERCA DE TI</span><h1>Visítanos en <em>Trujillo.</em></h1>
<p id="Ubicacion">{{ config('business.address') }}, {{ config('business.district') }}</p>
<p id="horarios">{{ config('business.opening_hours.weekdays') }}<br>{{ config('business.opening_hours.weekend') }}</p>
<a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode(config('business.address').' '.config('business.district')) }}">Cómo llegar →</a>
<p><a href="tel:+{{ preg_replace('/[^0-9]/', '', config('business.phone')) }}">{{ config('business.phone') }}</a><br><a href="mailto:{{ config('business.email') }}">{{ config('business.email') }}</a></p></div>
<form action="https://wa.me/{{ preg_replace('/[^0-9]/', '', config('business.phone')) }}" method="get" class="contact"><h2>Escríbenos</h2><label>Tu consulta<textarea name="text" required maxlength="900" rows="5"></textarea></label><button>Continuar en WhatsApp</button><p>Podrás revisar tu mensaje antes de enviarlo.</p></form></section>
@endsection
