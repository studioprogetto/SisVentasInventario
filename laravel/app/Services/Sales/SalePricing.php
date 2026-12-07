<?php

declare(strict_types=1);

namespace App\Services\Sales;

use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SalePricing
{
    public function lines(array $cart, array $quote): array
    {
        if (empty($cart) || count($cart) > 200) {
            throw ValidationException::withMessages(['carrito' => 'El carrito debe contener entre 1 y 200 líneas.']);
        }
        $lines = [];
        $gross = 0;
        $requested = [];
        foreach ($cart as $line) {
            if (! in_array($line['tipo'], ['producto', 'servicio'], true) || (int) $line['cantidad'] <= 0) {
                throw ValidationException::withMessages(['carrito' => 'Tipo o cantidad inválidos.']);
            }
            $physical = $line['tipo'] === 'producto';
            $record = DB::table($physical ? 'productos' : 'servicios')->where($physical ? 'id_producto' : 'id_servicio', $line['id'])->where('activo', 1)->first();
            if (! $record) {
                throw ValidationException::withMessages(['carrito' => 'Producto o servicio no disponible.']);
            }
            if ($physical) {
                $warehouse = (int) ($line['id_almacen'] ?? $record->id_almacen);
                $key = $record->id_producto.':'.$warehouse;
                $requested[$key] = ($requested[$key] ?? 0) + (int) $line['cantidad'];
                $available = DB::table('existencias as e')->join('almacenes as a', 'a.id', '=', 'e.id_almacen')->where('a.activo', 1)->where('e.id_producto', $record->id_producto)->where('e.id_almacen', $warehouse)->value('e.stock');
                if ($available === null || $requested[$key] > (int) $available) {
                    throw ValidationException::withMessages(['inventario' => 'Stock insuficiente en el almacén seleccionado para '.$record->nombre.'.']);
                }
            }
            $price = bcadd(bcdiv((string) $record->precio_venta, $quote['tipo_cambio_aplicado'], 4), '0.005', 2);
            $gross += Money::cents($price) * (int) $line['cantidad'];
            $lines[] = ['id' => (int) $line['id'], 'tipo' => $line['tipo'], 'cantidad' => (int) $line['cantidad'], 'precio' => $price, 'costo' => $physical ? (string) ($record->costo_promedio ?? $record->precio_compra) : null, 'defectuoso' => $physical && $record->producto_original_id !== null, 'almacen' => $physical ? (int) ($line['id_almacen'] ?? $record->id_almacen) : null];
        }
        if ($gross > 9999999999) {
            throw ValidationException::withMessages(['carrito' => 'El importe excede la capacidad monetaria del esquema existente.']);
        }

        return ['lines' => $lines, 'gross' => $gross];
    }
}
