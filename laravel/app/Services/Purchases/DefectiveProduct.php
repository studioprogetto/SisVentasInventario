<?php

namespace App\Services\Purchases;

use App\Services\Products\ProductIdentity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DefectiveProduct
{
    public function obtain(object $original, string $failure, string $margin): int
    {
        $existing = DB::table('productos')->where('producto_original_id', $original->id_producto)->lockForUpdate()->first();
        if ($existing) {
            DB::table('productos')->where('id_producto', $existing->id_producto)->update(['falla' => $failure, 'margen_recuperacion' => $margin]);

            return $existing->id_producto;
        }
        $name = mb_substr($original->nombre, 0, 242).' - DEFECTUOSO';
        if (app(ProductIdentity::class)->duplicate(['nombre' => $name])) {
            throw ValidationException::withMessages(['productos' => 'Ya existe un producto con el nombre defectuoso previsto. Revisa su vinculación antes de recibir.']);
        }
        $id = DB::table('productos')->insertGetId([
            'nombre' => $name, 'producto_original_id' => $original->id_producto, 'descripcion' => $original->descripcion,
            'id_categoria' => $original->id_categoria, 'id_almacen' => $original->id_almacen, 'id_proveedor_preferido' => $original->id_proveedor_preferido,
            'imagen_path' => $original->imagen_path, 'imagen_url' => $original->imagen_url, 'precio_compra' => 0, 'precio_venta' => 0,
            'stock' => 0, 'stock_minimo' => 0, 'activo' => 0, 'publicado' => 0, 'falla' => $failure, 'margen_recuperacion' => $margin,
        ], 'id_producto');
        DB::table('productos')->where('id_producto', $id)->update(['slug' => 'producto-'.$id]);
        app(ProductIdentity::class)->reserve($id, ['nombre' => $name]);

        return $id;
    }
}
