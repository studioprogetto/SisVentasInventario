@extends('layouts.app')
@section('title','Listado de gastos externos')
@section('content')
<section class="module-shell expense-module">
    <header class="module-header">
        <h1>Listado de gastos externos</h1>
        @include('expenses.navigation')
    </header>
    <div class="module-actions">
@can('gastos_crear')<button type="button" class="btn btn-success" data-open-create="nuevo-gasto">Nuevo gasto</button>@endcan
    </div>
    @include('expenses.filters', ['filterRoute' => 'expenses.list'])
<div data-search-results>
<div class="table-wrap"><table><thead><tr><th>N.º</th><th>Nombre</th><th>Fecha</th><th>Categoría</th><th>Importe</th><th>Responsable</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>@forelse($rows as $row)<tr><td>{{ ($rows->firstItem() ?? 1) + $loop->index }}</td><td>{{ $row->nombre }}<small>{{ $row->establecimiento }} · {{ $row->comprobante }}</small></td><td>{{ $row->fecha }}</td><td>{{ $row->categoria_nombre }}</td><td>S/ {{ number_format($row->importe,2) }}</td><td>{{ $row->nombre_completo }}</td><td>{{ $row->estado }}</td><td><div class="table-actions">@if($row->sustento)<a class="table-icon-action" href="{{ route('expenses.attachment',$row->id) }}" aria-label="Ver sustento de {{ $row->nombre }}" title="Ver sustento"><x-icon name="file"/><span class="sr-only">Ver sustento</span></a>@endif @if($row->estado==='activo')@can('gastos_editar')<button type="button" class="table-icon-action is-edit" data-open-create="gasto-{{ $row->id }}" aria-label="Editar gasto {{ $row->nombre }}" title="Editar gasto"><x-icon name="edit"/><span class="sr-only">Editar {{ $row->nombre }}</span></button>@endcan @can('gastos_anular')<button type="button" class="table-icon-action is-danger" data-open-create="anular-{{ $row->id }}" aria-label="Anular gasto {{ $row->nombre }}" title="Anular gasto"><x-icon name="ban"/><span class="sr-only">Anular {{ $row->nombre }}</span></button>@endcan @endif</div></td></tr>@empty<tr><td colspan="8">No hay gastos registrados con estos filtros.</td></tr>@endforelse</tbody></table></div>{{ $rows->links('vendor.pagination.tailwind') }}
@foreach($rows as $expense)
@can('gastos_editar')<x-create-dialog id="gasto-{{ $expense->id }}" title="Editar gasto"><form method="POST" enctype="multipart/form-data" action="{{ route('expenses.update',$expense->id) }}">@csrf @method('PUT')@include('expenses.form')<button class="btn btn-success">Guardar cambios</button></form></x-create-dialog>@endcan
@can('gastos_anular')<x-create-dialog id="anular-{{ $expense->id }}" title="Anular gasto"><form method="POST" action="{{ route('expenses.cancel',$expense->id) }}">@csrf<label>Motivo de anulación<input name="motivo" minlength="5" maxlength="255" required></label><button class="btn btn-danger">Confirmar anulación</button></form></x-create-dialog>@endcan
@endforeach
</div>
@can('gastos_crear')<x-create-dialog id="nuevo-gasto" title="Nuevo gasto externo"><form method="POST" enctype="multipart/form-data" action="{{ route('expenses.store') }}">@csrf @include('expenses.form',['expense'=>null])<button class="btn btn-success">Registrar gasto</button></form></x-create-dialog>@endcan
</section>
@endsection
