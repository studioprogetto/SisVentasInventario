@extends('layouts.app')
@section('title', 'Categorías | '.config('business.name', 'Studio & Progetto'))
@section('content')
<section class="categories-page">
    <header class="cat-heading">
        <div><span class="eyebrow">Operaciones y recursos</span><h1>Categorías</h1><p>Organiza los productos publicados en el catálogo y el inventario.</p></div>
        <a class="btn btn-secondary" href="{{ route('categorias.index', ['search' => $search, 'estado' => $estado === 'active' ? null : 'active']) }}"><x-icon name="filter" />{{ $estado === 'active' ? 'Ver todas las categorías' : 'Ver categorías activas' }}</a>
    </header>
    <div class="cat-split cat-list-only">
        <section class="cat-surface cat-list">
            <div class="cat-padding">
                <div class="cat-list-heading">
                    <div><h2>Categorías registradas</h2><p>«Publicada» controla su presencia en el catálogo del sitio web; solo las categorías activas y publicadas se muestran allí.</p></div>
                    @can('create', App\Models\Categoria::class)
                        <button type="button" class="btn btn-success cat-new-button" data-open-create="nueva-categoria"><span aria-hidden="true">＋</span> Nueva categoría</button>
                    @endcan
                </div>
                @can('create', App\Models\Categoria::class)
                    <x-create-dialog id="nueva-categoria" title="Nueva categoría">
                        <section class="cat-padding">
                            <div class="cat-section-heading"><x-icon name="tag"/><div><h2>Nueva categoría</h2><p>Registrar categoría para productos.</p></div></div>
                            <form method="POST" action="{{ route('categorias.store') }}" class="cat-form" id="cat-create-form">
                                @csrf
                                <label for="cat-name">Nombre de la categoría</label>
                                <input id="cat-name" name="nombre" maxlength="100" value="{{ old('_category_id') ? '' : old('nombre') }}" placeholder="Ej. Papelería y arte" required>
                                <label class="cat-check" for="cat-publish"><input type="hidden" name="publicado" value="0"><input id="cat-publish" type="checkbox" name="publicado" value="1" @checked(!old('_category_id') && old('publicado', false))><span>Publicar categoría<small>Publicación independiente del estado activo.</small></span></label>
                                <button type="submit" class="btn btn-success">Guardar categoría</button>
                            </form>
                        </section>
                        <section class="cat-padding cat-preview" aria-label="Vista previa del nombre">
                            <span class="eyebrow">Vista previa · sin guardar</span>
                            <div class="cat-preview-inset"><x-icon name="tag"/><strong id="cat-preview-name">Nueva categoría</strong><span id="cat-preview-status" class="cat-badge">Sin publicar</span></div>
                            <p>El registro se guarda únicamente al enviar el formulario.</p>
                        </section>
                    </x-create-dialog>
                @endcan
                <nav class="cat-filters" aria-label="Filtrar categorías por estado">
                    <a class="btn btn-secondary {{ $estado === '' ? 'is-selected' : '' }}" @if($estado === '') aria-current="page" @endif href="{{ route('categorias.index', ['search' => $search]) }}">Todas ({{ $total }})</a>
                    <a class="btn btn-secondary {{ $estado === 'active' ? 'is-selected' : '' }}" @if($estado === 'active') aria-current="page" @endif href="{{ route('categorias.index', ['search' => $search, 'estado' => 'active']) }}">Activas ({{ $active }})</a>
                    <a class="btn btn-secondary {{ $estado === 'inactive' ? 'is-selected' : '' }}" @if($estado === 'inactive') aria-current="page" @endif href="{{ route('categorias.index', ['search' => $search, 'estado' => 'inactive']) }}">Inactivas ({{ $total - $active }})</a>
                </nav>
                <form method="GET" action="{{ route('categorias.index') }}" class="cat-search">
                    @if($estado !== '')<input type="hidden" name="estado" value="{{ $estado }}">@endif
                    <label for="cat-search">Buscar por nombre</label>
                    <div><input id="cat-search" name="search" value="{{ $search }}" maxlength="100" placeholder="Buscar categoría…"><button type="submit" class="btn btn-secondary"><x-icon name="search" />Buscar</button><a class="btn btn-secondary" href="{{ route('categorias.index', ['estado' => $estado ?: null]) }}">Limpiar</a></div>
                </form>
            </div>
            <div data-search-results>
<div class="cat-table-scroll">
                <table class="cat-table"><thead><tr><th>N.º</th><th>Nombre</th><th>Estado interno / sitio web</th><th>Acciones</th></tr></thead><tbody>
                @forelse($categorias as $categoria)
                    <tr>
                        <td>{{ ($categorias->firstItem() ?? 1) + $loop->index }}</td>
                        <td><strong>{{ $categoria->nombre }}</strong></td>
                        <td><span class="cat-badge {{ $categoria->activo ? 'is-active' : '' }}">{{ $categoria->activo ? 'Activa' : 'Inactiva' }}</span><small class="cat-publication">{{ $categoria->publicado ? 'Publicada en el sitio web' : 'No publicada en el sitio web' }}</small></td>
                        <td><div class="cat-actions table-actions">
                            @can('update', $categoria)
                            <form method="POST" action="{{ route('categorias.publication', $categoria) }}" class="cat-publication-form">@csrf @method('PATCH')<input type="hidden" name="publicado" value="{{ $categoria->publicado ? 0 : 1 }}"><button type="submit" class="table-icon-action {{ $categoria->publicado ? '' : 'is-success' }}" aria-label="{{ $categoria->publicado ? 'Retirar' : 'Publicar' }} categoría {{ $categoria->nombre }} {{ $categoria->publicado ? 'del' : 'en el' }} catálogo del sitio web" title="{{ $categoria->publicado ? 'Retirar del sitio web' : 'Publicar en el sitio web' }}"><x-icon :name="$categoria->publicado ? 'eye-off' : 'eye'"/><span class="sr-only">{{ $categoria->publicado ? 'Retirar del catálogo web' : 'Publicar en el catálogo web' }}</span></button></form>
                            <details class="cat-edit" data-category-id="{{ $categoria->getKey() }}" @if($errors->any() && (string) old('_category_id') === (string) $categoria->getKey()) open data-reopen @endif>
                                <summary class="btn btn-success record-icon-action record-icon-action--edit" aria-label="Editar categoría {{ $categoria->nombre }}" title="Editar categoría"><x-icon name="edit"/><span class="sr-only">Editar {{ $categoria->nombre }}</span></summary>
                                <div class="cat-edit-content">
                                    <h2>Editar categoría</h2><p>Actualiza el nombre y la publicación de esta categoría.</p>
                                    <form method="POST" action="{{ route('categorias.update', $categoria) }}" class="cat-form">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="_category_id" value="{{ $categoria->getKey() }}">
                                        <label for="cat-edit-name-{{ $categoria->getKey() }}">Nombre de la categoría</label>
                                        <input id="cat-edit-name-{{ $categoria->getKey() }}" name="nombre" maxlength="100" value="{{ (string) old('_category_id') === (string) $categoria->getKey() ? old('nombre', $categoria->nombre) : $categoria->nombre }}" required>
                                        <label class="cat-check"><input type="hidden" name="publicado" value="0"><input type="checkbox" name="publicado" value="1" @checked((string) old('_category_id') === (string) $categoria->getKey() ? old('publicado', $categoria->publicado) : $categoria->publicado)> Publicar categoría</label>
                                        <button type="submit" class="table-icon-action is-success" aria-label="Guardar cambios de la categoría {{ $categoria->nombre }}" title="Guardar cambios"><x-icon name="check-circle"/><span class="sr-only">Guardar cambios</span></button>
                                    </form>
                                </div>
                            </details>
                            @endcan
                            @can('categorias_cambiar_estado')
                            <form method="POST" action="{{ route('categorias.state', $categoria) }}" class="cat-state-form" data-confirm="¿{{ $categoria->activo ? 'Desactivar' : 'Activar' }} la categoría {{ $categoria->nombre }}?">@csrf @method('PATCH')<input type="hidden" name="activo" value="{{ $categoria->activo ? 0 : 1 }}"><button type="submit" class="btn {{ $categoria->activo ? 'btn-danger record-icon-action record-icon-action--deactivate' : 'btn-success record-icon-action record-icon-action--activate' }}" aria-label="{{ $categoria->activo ? 'Desactivar' : 'Activar' }} categoría {{ $categoria->nombre }}" title="{{ $categoria->activo ? 'Desactivar' : 'Activar' }} categoría"><x-icon :name="$categoria->activo ? 'ban' : 'check-circle'"/><span class="sr-only">{{ $categoria->activo ? 'Desactivar' : 'Activar' }} {{ $categoria->nombre }}</span></button></form>
                            @endcan
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="cat-empty"><x-icon name="search" /><h3>No se encontraron categorías</h3><p>Prueba con otro nombre o cambia el filtro de estado.</p></td></tr>
                @endforelse
                </tbody></table>
            </div>
            <div class="cat-summary">Mostrando {{ $categorias->count() }} de {{ $categorias->total() }} resultados · {{ $total }} categorías registradas</div>
            <div class="cat-pagination">{{ $categorias->links('vendor.pagination.tailwind') }}</div>
</div>
        </section>
    </div>
    <dialog id="cat-edit-dialog" aria-labelledby="cat-dialog-title"><div class="cat-dialog-heading"><strong id="cat-dialog-title">Editar categoría</strong><button type="button" class="btn btn-secondary" id="cat-close-dialog">Cerrar</button></div><div id="cat-dialog-body"></div></dialog>
</section>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/category-modules.css') }}">
@endpush

@push('scripts')
<script defer src="{{ asset('js/categories.js') }}"></script>
@endpush
