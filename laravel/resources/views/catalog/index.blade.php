@extends('catalog.layout')
@section('title','Catálogo de materiales')
@section('content')
<div class="wrap catalogue-page">
<nav class="breadcrumbs" aria-label="Ruta"><a href="{{ route('store.home') }}">Inicio</a><span aria-hidden="true">/</span><span>Catálogo</span></nav>
<div class="catalogue-heading"><div><span class="eyebrow">MATERIALES PARA CREAR</span><h1>El catálogo <em>para tus ideas.</em></h1><p>Encuentra lo que necesitas para imaginar, diseñar y construir.</p></div><span class="catalogue-count">{{ $products->total() }} productos</span></div>
<form method="GET" class="catalogue-layout" id="catalog-filters">
<aside class="filter-panel" aria-labelledby="filter-heading"><div class="filter-top"><h2 id="filter-heading">Filtros</h2><a href="{{ route('catalog.index') }}">Limpiar</a></div><div class="filter-body">
<label class="filter-field">Buscar producto<div class="search-field"><svg><use href="#i-search"/></svg><input name="q" value="{{ request('q') }}" maxlength="100" placeholder="¿Qué buscas?" type="search"></div></label>
<label class="filter-field">Categoría<select name="categoria"><option value="">Todas las categorías</option>@foreach($categories as $category)<option value="{{ $category->id_categoria }}" @selected(request('categoria') == $category->id_categoria)>{{ $category->nombre }}</option>@endforeach</select></label>
<fieldset class="filter-field"><legend>Precio (S/)</legend><div class="price-range"><label>Mínimo<input name="minimo" type="number" min="0" step="0.01" value="{{ request('minimo') }}" placeholder="0"></label><label>Máximo<input name="maximo" type="number" min="0" step="0.01" value="{{ request('maximo') }}" placeholder="Sin límite"></label></div></fieldset>
<label class="filter-field">Disponibilidad<select name="disponibilidad"><option value="">Todos</option><option value="disponibles" @selected(request('disponibilidad') === 'disponibles')>Disponibles</option><option value="agotados" @selected(request('disponibilidad') === 'agotados')>Agotados</option></select></label>
<button class="btn btn-dark filter-submit" type="submit">Aplicar filtros <svg><use href="#i-arrow"/></svg></button></div></aside>
<div class="catalogue-results"><div class="results-toolbar"><span>{{ $products->total() }} resultados</span><label>Ordenar por <select name="orden" data-auto-submit><option value="nombre" @selected(request('orden','nombre') === 'nombre')>Nombre</option><option value="nuevos" @selected(request('orden') === 'nuevos')>Novedades</option><option value="precio_asc" @selected(request('orden') === 'precio_asc')>Menor precio</option><option value="precio_desc" @selected(request('orden') === 'precio_desc')>Mayor precio</option></select></label></div>
@include('store::cards')
<div class="pagination-area">{{ $products->links('vendor.pagination.tailwind') }}</div></div>
</form></div>
@endsection
