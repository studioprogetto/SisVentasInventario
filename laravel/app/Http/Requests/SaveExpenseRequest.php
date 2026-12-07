<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('id') ? 'gastos_editar' : 'gastos_crear');
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => $this->route('id') ? 'nullable|string' : 'required|string|regex:/^[a-zA-Z0-9_-]{16,64}$/D',
            'nombre' => 'required|string|max:150', 'categoria' => ['required', 'integer', Rule::exists('categorias_gasto', 'id')->where('activo', 1)],
            'descripcion' => 'nullable|string|max:2000', 'importe' => 'required|numeric|decimal:0,2|gt:0|max:99999999',
            'fecha' => 'required|date_format:Y-m-d|before_or_equal:today', 'responsable' => ['required', 'integer', Rule::exists('usuarios', 'id_usuario')->where('activo', 1)],
            'establecimiento' => 'nullable|string|max:150', 'metodo_pago' => ['required', Rule::in(['efectivo', 'yape', 'plin', 'agora', 'transferencia', 'tarjeta'])],
            'comprobante' => 'nullable|string|max:100', 'sustento' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'version' => $this->route('id') ? 'required|integer|min:1' : 'nullable|integer',
            'periodicidad' => ['required', Rule::in(['unica','diaria','mensual'])],
        ];
    }
}
