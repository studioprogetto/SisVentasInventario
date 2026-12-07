@extends('catalog.layout')
@section('content')
<h1>Catálogo de productos</h1>
<form method="GET" class="filters">
    <label>Buscar producto<input name="q" value="{{ request('q') }}" maxlength="100"></label>
    <label>Categoría<select name="categoria"><option value="">Todas</option>@foreach($categories as $category)<option value="{{ $category->id_categoria }}" @selected(request('categoria') == $category->id_categoria)>{{ $category->nombre }}</option>@endforeach</select></label>
    <label>Precio mínimo<input name="minimo" type="number" min="0" step="0.01" value="{{ request('minimo') }}"></label>
    <label>Precio máximo<input name="maximo" type="number" min="0" step="0.01" value="{{ request('maximo') }}"></label>
    <label>Orden<select name="orden"><option value="nombre">Nombre</option><option value="precio_asc" @selected(request('orden') === 'precio_asc')>Menor precio</option><option value="precio_desc" @selected(request('orden') === 'precio_desc')>Mayor precio</option></select></label>
    <button type="submit" class="btn btn-primary">Buscar</button>
    <a class="btn btn-secondary filter-clear" href="{{ route('catalog.index') }}">Limpiar</a>
</form>
<div data-search-results>
<p>{{ $products->total() }} productos encontrados.</p>
@include('store::cards')
{{ $products->links('vendor.pagination.tailwind') }}
</div>
@endsection
