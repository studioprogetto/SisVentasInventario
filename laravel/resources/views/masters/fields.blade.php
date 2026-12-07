@foreach($definition['fields'] as $name => $field)
    @php
        $rules = explode('|', $field['rules']);
        preg_match('/(?:^|\\|)max:(\\d+)/', $field['rules'], $maxRule);
        preg_match('/(?:^|\\|)digits:(\\d+)/', $field['rules'], $digitsRule);
        $fieldId = 'master-'.$module.'-'.($record?->getKey() ?? 'nuevo').'-'.$name;
        $fieldType = str_contains($field['rules'], 'email') ? 'email' : (str_contains($field['rules'], 'numeric') || str_contains($field['rules'], 'decimal:') ? 'number' : (str_contains($name, 'telefono') ? 'tel' : 'text'));
        $fieldValue = $restoreOld ? old($name, $record?->getAttribute($name)) : $record?->getAttribute($name);
        $isLongText = in_array($name, ['direccion', 'descripcion'], true);
    @endphp
    <label class="master-field" for="{{ $fieldId }}">
        <span>{{ $field['label'] }}@if(in_array('required', $rules, true)) <span aria-hidden="true">*</span>@endif</span>
        @if($isLongText)
            <textarea id="{{ $fieldId }}" name="{{ $name }}" placeholder="{{ $field['placeholder'] ?? 'Escribe aquí…' }}" @if(isset($maxRule[1])) maxlength="{{ $maxRule[1] }}" @endif @required(in_array('required', $rules, true))>{{ $fieldValue }}</textarea>
        @else
            <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $fieldType }}" value="{{ $fieldValue }}" placeholder="{{ $field['placeholder'] ?? '' }}" @if(isset($maxRule[1])) maxlength="{{ $maxRule[1] }}" @endif @if(isset($digitsRule[1])) minlength="{{ $digitsRule[1] }}" maxlength="{{ $digitsRule[1] }}" inputmode="numeric" @endif @if($fieldType === 'number') min="{{ str_contains($field['rules'], 'min:0.01') ? '0.01' : '0' }}" step="{{ str_contains($field['rules'], 'decimal:') ? '0.01' : 'any' }}" @endif @required(in_array('required', $rules, true))>
        @endif
        <small>{{ $field['help'] ?? (isset($field['unique']) ? 'Este dato no puede repetirse.' : 'Máximo '.($maxRule[1] ?? '—').' caracteres.') }}</small>
    </label>
@endforeach
