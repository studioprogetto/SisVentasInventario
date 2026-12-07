<div class="form-grid">
<label>Nombre del gasto<input name="nombre" required maxlength="150" value="{{ old('nombre',$expense->nombre ?? '') }}"></label>
<label>Categoría<select name="categoria" required><option value="">Seleccionar</option>@foreach($categories->where('activo',1) as $category)<option value="{{ $category->id }}" @selected(old('categoria',$expense->categoria ?? null)==$category->id)>{{ $category->nombre }}</option>@endforeach</select></label>
<label>Importe (PEN)<input name="importe" type="number" min="0.01" step="0.01" required value="{{ old('importe',$expense->importe ?? '') }}"></label>
<label>Fecha<input name="fecha" type="date" required max="{{ today()->toDateString() }}" value="{{ old('fecha',$expense->fecha ?? today()->toDateString()) }}"></label>
<label>Responsable<select name="responsable" required>@foreach($users as $person)<option value="{{ $person->id_usuario }}" @selected(old('responsable',$expense->responsable ?? auth()->id())==$person->id_usuario)>{{ $person->nombre_completo }}</option>@endforeach</select></label>
<label>Método de pago<select name="metodo_pago">@foreach(['efectivo','yape','plin','agora','transferencia','tarjeta'] as $method)<option @selected(old('metodo_pago',$expense->metodo_pago ?? '')===$method)>{{ $method }}</option>@endforeach</select></label>
<label>Establecimiento<input name="establecimiento" maxlength="150" value="{{ old('establecimiento',$expense->establecimiento ?? '') }}"></label><label>Número de comprobante<input name="comprobante" maxlength="100" value="{{ old('comprobante',$expense->comprobante ?? '') }}"></label>
<label>Descripción<textarea name="descripcion" maxlength="2000">{{ old('descripcion',$expense->descripcion ?? '') }}</textarea></label><label>Sustento (imagen o PDF, hasta 5 MB)<input name="sustento" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"><small>Al editar, se conserva el archivo si no seleccionas uno nuevo.</small></label>
</div>
@isset($expense)<input type="hidden" name="version" value="{{ $expense->version }}">@endisset

@if(empty($expense))<input type="hidden" name="idempotency_key" value="{{ old('idempotency_key',(string)\Illuminate\Support\Str::uuid()) }}">@endif
