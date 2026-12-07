<?php

declare(strict_types=1);

namespace App\Services\Products;

use App\Models\Producto;

final class LabelSheet
{
    public function labels(array $ids): array
    {
        return Producto::query()->whereIn('id_producto', $ids)->where('activo', 1)->orderBy('nombre')->get()->map(function ($product): array {
            return [
                'id' => $product->getKey(),
                'nombre' => $product->getAttribute('nombre'),
                'descripcion' => $product->getAttribute('descripcion'),
                'precio' => $product->getAttribute('precio_venta'),
                'imagen' => route('products.image', $product->getKey()),
            ];
        })->all();
    }
}
