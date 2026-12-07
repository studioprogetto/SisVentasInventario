@extends('layouts.app')
@section('title','Categorías de gastos')
@section('content')
<section class="module-shell expense-module">
    <header class="module-header">
        <h1>Categorías de gastos</h1>
        @include('expenses.navigation')
    </header>
    <div class="module-actions">
        <button type="button" class="btn btn-success" data-open-create="categoria-gasto">Nueva categoría</button>
    </div>
<div class="table-wrap"><table><thead><tr><th>N.º</th><th>Categoría</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>@foreach($categories as $category)<tr><td>{{ $loop->iteration }}</td><td>{{ $category->nombre }}</td><td>{{ $category->activo ? 'Activa' : 'Inactiva' }}</td><td class="table-actions"><button type="button" class="table-icon-action is-edit" data-open-create="editar-categoria-gasto-{{ $category->id }}" title="Editar categoría" aria-label="Editar categoría {{ $category->nombre }}"><x-icon name="edit"/><span class="sr-only">Editar categoría</span></button><form method="POST" action="{{ route('expenses.category.state',$category->id) }}" data-confirm="¿{{ $category->activo ? 'Desactivar' : 'Activar' }} la categoría {{ $category->nombre }}?">@csrf @method('PATCH')<input type="hidden" name="activo" value="{{ $category->activo ? 0 : 1 }}"><button class="table-icon-action {{ $category->activo ? 'is-danger' : 'is-success' }}" title="{{ $category->activo ? 'Desactivar categoría' : 'Activar categoría' }}" aria-label="{{ $category->activo ? 'Desactivar' : 'Activar' }} {{ $category->nombre }}"><x-icon :name="$category->activo ? 'ban' : 'check-circle'"/><span class="sr-only">{{ $category->activo ? 'Desactivar' : 'Activar' }}</span></button></form></td></tr>
@endforeach</tbody></table></div>
@foreach($categories as $category)<x-create-dialog id="editar-categoria-gasto-{{ $category->id }}" title="Editar categoría de gasto"><form method="POST" action="{{ route('expenses.category.update',$category->id) }}">@csrf @method('PUT')<label>Nombre de la categoría<input name="nombre" required maxlength="100" value="{{ $category->nombre }}" placeholder="Ej. Servicios básicos"></label><small>El nombre debe ser único y fácil de reconocer.</small><button class="btn btn-success">Guardar cambios</button></form></x-create-dialog>@endforeach
<x-create-dialog id="categoria-gasto" title="Nueva categoría"><form method="POST" action="{{ route('expenses.category') }}">@csrf<label>Nombre<input name="nombre" required maxlength="100" placeholder="Ej. Servicios básicos"></label><small>Usa un nombre único para identificar este tipo de gasto.</small><button class="btn btn-success">Crear categoría</button></form></x-create-dialog>
</section>
@endsection
