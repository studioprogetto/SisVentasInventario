<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CatalogProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->resource;
        $stockTotal = (int) ($product->stock_total ?? 0);

        return ['id' => $product->id_producto, 'slug' => $product->catalogSlug(), 'nombre' => $product->nombre, 'descripcion' => $product->descripcion,
            'precio' => $product->precio_venta, 'moneda' => 'PEN', 'cantidad_maxima' => min(99, max(0, $stockTotal)), 'disponible' => $stockTotal > 0,
            'imagen' => route('catalog.image', $product->id_producto), 'tiene_imagen' => filled($product->imagen_path) || filled($product->imagen_url),
            'categoria' => ['id' => $product->categoria->id_categoria, 'nombre' => $product->categoria->nombre, 'slug' => $product->categoria->slug]];
    }
}
