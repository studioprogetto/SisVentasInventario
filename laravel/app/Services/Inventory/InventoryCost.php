<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InventoryCost
{
    public static function round(string $value, int $scale = 6): string
    {
        return bcadd($value, '0.'.str_repeat('0', $scale).'5', $scale);
    }

    public static function recovery(string $cost, string $margin = '0'): string
    {
        $price = bcmul($cost, bcadd('1', bcdiv($margin, '100', 6), 6), 8);
        $cents = bcmul($price, '100', 6);
        $whole = bcdiv($cents, '1', 0);
        if (bccomp($cents, $whole, 6) > 0) {
            $whole = bcadd($whole, '1', 0);
        }

        return bcdiv($whole, '100', 2);
    }

    public function receive(int $productId, int $quantity, string $totalBase): void
    {
        $product = DB::table('productos')->where('id_producto', $productId)->lockForUpdate()->firstOrFail();
        $stock = (int) DB::table('existencias')->where('id_producto', $productId)->sum('stock');
        if ($stock < 0) {
            throw ValidationException::withMessages(['inventario' => 'Revisa las existencias negativas antes de recibir mercadería.']);
        }
        $value = bcadd(bcmul($product->costo_promedio ?? $product->precio_compra, (string) $stock, 8), $totalBase, 8);
        $average = self::round(bcdiv($value, (string) ($stock + $quantity), 8));
        $changes = ['costo_promedio' => $average, 'precio_compra' => self::round($average, 2)];
        if ($product->producto_original_id) {
            $changes['precio_venta'] = self::recovery($average, (string) $product->margen_recuperacion);
        }
        DB::table('productos')->where('id_producto', $productId)->update($changes);
    }
}
