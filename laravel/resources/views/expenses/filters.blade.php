<form method="GET" action="{{ route($filterRoute) }}" class="filters">@if($filterRoute === 'expenses.list')
<label>Buscar gasto<input type="search" name="q" value="{{ request('q') }}"></label>@endif
<label>Desde<input name="desde" type="date" value="{{ $since }}"></label>
<label>Hasta<input name="hasta" type="date" value="{{ $until }}"></label>
<label>Categoría<select name="categoria"><option value="">Todas</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('categoria')==$category->id)>{{ $category->nombre }}</option>@endforeach</select></label>@if($filterRoute === 'expenses.list')
<label>Estado<select name="estado"><option value="activo">Activos</option><option value="anulado" @selected(request('estado')==='anulado')>Anulados</option></select></label>@endif
<button type="submit" class="btn btn-primary">Filtrar</button>
<a class="btn btn-secondary filter-clear" href="{{ route($filterRoute) }}">Limpiar</a>
</form>
