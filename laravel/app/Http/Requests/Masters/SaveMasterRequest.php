<?php

declare(strict_types=1);

namespace App\Http\Requests\Masters;

use App\Services\Masters\MasterData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveMasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(app(MasterData::class)->permission($this->route('maestro'), 'crear_editar'));
    }

    public function rules(MasterData $masters): array
    {
        $module = $this->route('maestro');
        $model = $masters->model($module);
        $rules = [];
        foreach ($masters->definition($module)['fields'] as $name => $field) {
            $rules[$name] = explode('|', $field['rules']);
            if ($field['unique'] ?? false) {
                $rules[$name][] = Rule::unique($model->getTable(), $name)->ignore($this->route('id'), $model->getKeyName());
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'documento_identidad.unique' => 'No se puede guardar el cliente: ya existe otro cliente con ese DNI o documento de identidad.',
            'ruc.unique' => 'No se puede guardar el proveedor: ya existe otro proveedor con ese RUC.',
            'ruc.digits' => 'El RUC debe contener exactamente 11 dígitos.',
            'nombre.unique' => 'Ya existe un registro con ese nombre. Verifica la información antes de continuar.',
            'codigo.unique' => 'Ya existe una moneda con ese código ISO.',
            'codigo.regex' => 'El código ISO debe contener exactamente tres letras mayúsculas, por ejemplo PEN.',
            'email.email' => 'Ingresa un correo válido, por ejemplo nombre@correo.com.',
            'precio_venta.min' => 'El precio del servicio debe ser mayor que S/ 0.00.',
        ];
    }

    public function attributes(): array
    {
        $module = $this->route('maestro');
        $fields = app(MasterData::class)->definition($module)['fields'];

        return array_map(static fn (array $field): string => $field['label'], $fields);
    }
}
