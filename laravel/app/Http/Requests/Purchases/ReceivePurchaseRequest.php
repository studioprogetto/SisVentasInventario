<?php

namespace App\Http\Requests\Purchases;

use Illuminate\Foundation\Http\FormRequest;

final class ReceivePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('compras_recibir');
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => 'required|string|regex:/^[a-zA-Z0-9_-]{16,64}$/D',
            'transporte' => 'required|numeric|decimal:0,2|min:0|max:99999999',
            'observaciones' => 'nullable|string|max:2000', 'confirmar_defectuosos' => 'sometimes|accepted',
            'lineas' => 'required|array|min:1|max:200',
            'lineas.*.detalle' => 'required|integer|distinct',
            'lineas.*.buenas' => 'required|integer|min:0|max:100000',
            'lineas.*.defectuosas' => 'required|integer|min:0|max:100000',
            'lineas.*.falla' => 'nullable|string|max:180',
            'lineas.*.margen' => 'nullable|numeric|decimal:0,2|min:0|max:999',
            'lineas.*.observaciones' => 'nullable|string|max:1000',
        ];
    }
}
