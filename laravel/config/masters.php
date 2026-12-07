<?php

use App\Models\Almacen;
use App\Models\Cliente;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\TipoMoneda;

return [
    'cliente' => ['title' => 'Clientes', 'model' => Cliente::class, 'permission' => 'clientes', 'fields' => [
        'nombre_cliente' => ['label' => 'Nombre completo', 'placeholder' => 'Ej. Ana María Pérez', 'help' => 'Escribe los nombres y apellidos del cliente.', 'rules' => 'required|string|max:150'],
        'documento_identidad' => ['label' => 'DNI u otro documento', 'placeholder' => 'Ej. 12345678', 'help' => 'Opcional. Si lo registras, debe ser único y no puede pertenecer a otro cliente.', 'rules' => 'nullable|string|max:20', 'unique' => true],
        'telefono' => ['label' => 'Celular', 'placeholder' => 'Ej. 987 654 321', 'help' => 'Incluye el código de país si corresponde.', 'rules' => 'nullable|string|max:20'],
        'email' => ['label' => 'Correo electrónico', 'placeholder' => 'nombre@correo.com', 'help' => 'Debe tener formato de correo válido.', 'rules' => 'nullable|email|max:100'], 'direccion' => ['label' => 'Dirección', 'placeholder' => 'Distrito, calle y número, si el cliente desea registrarlos.', 'help' => 'Máximo 2,000 caracteres.', 'rules' => 'nullable|string|max:2000'],
    ]],
    'proveedor' => ['title' => 'Proveedores', 'model' => Proveedor::class, 'permission' => 'proveedores', 'fields' => [
        'nombre_proveedor' => ['label' => 'Razón social o nombre', 'placeholder' => 'Nombre registrado del proveedor', 'help' => 'Escribe el nombre tal como aparece en sus documentos.', 'rules' => 'required|string|max:150'], 'ruc' => ['label' => 'RUC', 'placeholder' => '11 dígitos', 'help' => 'Opcional. Si lo registras, debe tener 11 dígitos y no repetirse.', 'rules' => 'nullable|digits:11', 'unique' => true],
        'telefono' => ['label' => 'Celular o teléfono', 'placeholder' => 'Ej. 987 654 321', 'help' => 'Incluye el código de país si corresponde.', 'rules' => 'nullable|string|max:20'], 'email' => ['label' => 'Correo electrónico', 'placeholder' => 'ventas@empresa.com', 'help' => 'Debe tener formato de correo válido.', 'rules' => 'nullable|email|max:100'], 'direccion' => ['label' => 'Dirección', 'placeholder' => 'Dirección fiscal o comercial del proveedor.', 'help' => 'Máximo 2,000 caracteres.', 'rules' => 'nullable|string|max:2000'],
    ]],
    'almacen' => ['title' => 'Almacenes', 'model' => Almacen::class, 'permission' => 'almacenes', 'all_permission' => 'almacenes_gestionar', 'fields' => [
        'nombre' => ['label' => 'Nombre del almacén', 'placeholder' => 'Ej. Vitrina principal', 'help' => 'No puede repetirse en otro almacén.', 'rules' => 'required|string|max:100', 'unique' => true], 'ubicacion' => ['label' => 'Ubicación', 'placeholder' => 'Ej. Sala de ventas, pared norte', 'help' => 'Describe dónde encontrar este almacén.', 'rules' => 'nullable|string|max:255'],
    ]],
    'servicio' => ['title' => 'Servicios', 'model' => Servicio::class, 'permission' => 'servicios', 'all_permission' => 'servicios_gestionar', 'fields' => [
        'nombre' => ['label' => 'Nombre del servicio', 'placeholder' => 'Ej. Diseño de identidad visual', 'help' => 'No puede repetirse en otro servicio.', 'rules' => 'required|string|max:150', 'unique' => true], 'descripcion' => ['label' => 'Descripción', 'placeholder' => 'Explica qué incluye el servicio y qué recibirá el cliente.', 'help' => 'Máximo 5,000 caracteres.', 'rules' => 'nullable|string|max:5000'], 'precio_venta' => ['label' => 'Precio en soles', 'placeholder' => '0.00', 'help' => 'Ingresa un monto mayor que S/ 0.00, con hasta 2 decimales.', 'rules' => 'required|decimal:0,2|numeric|min:0.01|max:99999999'],
    ]],
    'tipomoneda' => ['title' => 'Monedas', 'model' => TipoMoneda::class, 'permission' => 'tipomoneda', 'all_permission' => 'tipomoneda_gestionar', 'fields' => [
        'descripcion' => ['label' => 'Nombre de la moneda', 'placeholder' => 'Ej. Sol peruano', 'help' => 'Nombre reconocible para el personal.', 'rules' => 'required|string|max:50'], 'simbolo' => ['label' => 'Símbolo', 'placeholder' => 'Ej. S/', 'help' => 'Máximo 5 caracteres.', 'rules' => 'required|string|max:5'], 'codigo' => ['label' => 'Código ISO', 'placeholder' => 'Ej. PEN', 'help' => 'Usa 3 letras mayúsculas. El código no puede repetirse.', 'rules' => 'required|regex:/^[A-Z]{3}$/', 'unique' => true],
    ]],
];
