<?php

declare(strict_types=1);

namespace App\Services\Purchases;

use App\Http\Requests\Purchases\ReceivePurchaseRequest;
use App\Models\Usuario;
use App\Services\Currency\CurrencyQuote;
use App\Services\Inventory\InventoryCost;
use App\Services\Inventory\StockLedger;
use App\Services\Operations\AuditTrail;
use App\Services\Operations\Idempotency;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PurchaseReceipt
{
    public function __construct(private Idempotency $requests, private CurrencyQuote $currency, private StockLedger $stock, private AuditTrail $audit) {}

    public function order(int $user, array $data): array
    {
        abort_unless(Usuario::findOrFail($user)->can('compras_crear'), 403);

        return $this->requests->execute($user, 'compra', $data['idempotency_key'], $data, function () use ($user, $data): array {
            $quote = $this->currency->snapshot(null);
            $defaultWarehouse = (int) ($data['productos'][0]['id_almacen'] ?? $data['id_almacen'] ?? 0);
            if (! DB::table('proveedores')->where(['id_proveedor' => $data['id_proveedor'], 'activo' => 1])->exists()) {
                throw ValidationException::withMessages(['id_proveedor' => 'Selecciona un proveedor activo para la orden.']);
            }
            if (! in_array($data['estado'] ?? 'pedido_realizado', ['borrador', 'pendiente_envio', 'pedido_realizado'], true)) {
                throw ValidationException::withMessages(['estado' => 'Estado inicial no válido.']);
            }
            $seen = [];
            $products = [];
            $total = 0;
            foreach ($data['productos'] as $line) {
                if (isset($seen[$line['id_producto']]) || ! DB::table('productos')->where(['id_producto' => $line['id_producto'], 'activo' => 1])->whereNull('producto_original_id')->exists() || (int) $line['cantidad'] <= 0) {
                    throw ValidationException::withMessages(['productos' => 'El producto ya está repetido, no está disponible o tiene una cantidad incorrecta.']);
                }
                $warehouse = (int) ($line['id_almacen'] ?? $data['id_almacen'] ?? 0);
                if (! DB::table('almacenes')->where(['id' => $warehouse, 'activo' => 1])->exists()) {
                    throw ValidationException::withMessages(['productos' => 'Cada producto necesita un almacén receptor activo.']);
                }
                $unit = (string) ($line['unidad_medida'] ?? 'unidad');
                $allowedUnits = ['unidad', 'caja', 'paquete', 'plancha', 'botella', 'bolsa', 'docena', 'metro', 'rollo', 'otro'];
                if (! in_array($unit, $allowedUnits, true)) {
                    throw ValidationException::withMessages(['productos' => 'Selecciona una unidad de compra válida para cada producto.']);
                }
                $customUnit = trim((string) ($line['unidad_personalizada'] ?? ''));
                if ($unit === 'otro' && $customUnit === '') {
                    throw ValidationException::withMessages(['productos' => 'Especifica la unidad personalizada para cada producto marcado como «Otro».']);
                }
                $line['id_almacen'] = $warehouse;
                $line['unidad_medida'] = $unit === 'otro' ? $customUnit : $unit;
                $products[] = $line;
                $seen[$line['id_producto']] = true;
                $total += Money::cents($line['costo_unitario']) * (int) $line['cantidad'];
            }
            if ($total > 9999999999) {
                throw ValidationException::withMessages(['productos' => 'El importe excede la capacidad monetaria del esquema existente.']);
            }
            $id = DB::table('compras')->insertGetId($quote + ['id_usuario' => $user, 'id_proveedor' => $data['id_proveedor'], 'id_almacen' => $defaultWarehouse, 'total_compra' => Money::decimal($total), 'estado' => $data['estado'] ?? 'pedido_realizado', 'fecha_compra' => now(), 'fecha_estimada' => $data['fecha_estimada'] ?? null, 'observaciones' => $data['observaciones'] ?? null], 'id_compra');
            foreach ($products as $line) {
                DB::table('detalle_compras')->insert(['id_compra' => $id, 'id_producto' => $line['id_producto'], 'id_almacen' => $line['id_almacen'], 'cantidad' => $line['cantidad'], 'unidad_medida' => $line['unidad_medida'], 'costo_unitario' => Money::decimal(Money::cents($line['costo_unitario']))]);
            }
            $this->audit->record($user, 'solicitud', 'compras', $id);

            return ['success' => true, 'id_compra' => $id];
        });
    }

    public function receive(int $user, int $id, array $data): array
    {
        abort_unless(Usuario::findOrFail($user)->can('compras_recibir'), 403);
        validator($data, (new ReceivePurchaseRequest)->rules())->validate();

        return $this->requests->execute($user, 'recepcion_compra', $data['idempotency_key'], ['compra' => $id] + $data, function () use ($user, $id, $data) {
            $purchase = DB::table('compras')->where('id_compra', $id)->lockForUpdate()->firstOrFail();
            if (! in_array($purchase->estado, ['solicitada', 'pedido_realizado', 'recepcion_parcial'], true) || ! $purchase->tipo_cambio_aplicado) {
                throw ValidationException::withMessages(['compra' => 'Esta orden no admite recepción o falta documentar su moneda.']);
            }
            $lines = DB::table('detalle_compras')->where('id_compra', $id)->orderBy('id_producto')->get()->keyBy('id_detalle_compra');
            $previous = DB::table('lotes_compra')->whereIn('detalle_compra', $lines->keys())->select('detalle_compra')->selectRaw('SUM(cantidad) as cantidad')->groupBy('detalle_compra')->pluck('cantidad', 'detalle_compra');
            $totalUnits = 0;
            $seen = [];
            foreach ($data['lineas'] as $input) {
                $line = $lines->get($input['detalle']);
                $received = (int) $input['buenas'] + (int) $input['defectuosas'];
                if (! $line || isset($seen[$input['detalle']]) || $received > $line->cantidad - ($previous[$input['detalle']] ?? 0)) {
                    throw ValidationException::withMessages(['lineas' => 'Las cantidades exceden el saldo pedido, o la línea no pertenece a esta compra.']);
                }
                $seen[$input['detalle']] = true;
                if ($input['defectuosas'] > 0) {
                    abort_unless(Usuario::findOrFail($user)->isAdministrator(), 403);
                    if (empty($data['confirmar_defectuosos']) || empty(trim($input['falla'] ?? ''))) {
                        throw ValidationException::withMessages(['defectuosas' => 'Confirma el registro de defectuosos y describe cada falla.']);
                    }
                }
                $totalUnits += $received;
            }
            if ($totalUnits <= 0) {
                throw ValidationException::withMessages(['lineas' => 'Registra al menos una unidad recibida.']);
            }
            $transport = Money::cents($data['transporte']);
            $transportBase = InventoryCost::round(bcmul((string) $data['transporte'], (string) $purchase->tipo_cambio_aplicado, 8), 2);
            $receiptWarehouse = $lines->first()?->id_almacen ?: $purchase->id_almacen;
            $receipt = DB::table('recepciones_compra')->insertGetId(['compra' => $id, 'usuario' => $user, 'almacen' => $receiptWarehouse,
                'transporte' => Money::decimal($transport), 'transporte_base' => $transportBase, 'unidades' => $totalUnits, 'observaciones' => $data['observaciones'] ?? null, 'fecha' => now()]);
            $this->stock->lockProducts($lines->pluck('id_producto')->all());
            $unitShipping = intdiv($transport, $totalUnits);
            $remainder = $transport % $totalUnits;
            $shippingAssigned = 0;
            $baseAssigned = '0.00';
            foreach ($data['lineas'] as $input) {
                $line = $lines[$input['detalle']];
                $original = DB::table('productos')->where('id_producto', $line->id_producto)->firstOrFail();
                if ($original->producto_original_id) {
                    throw ValidationException::withMessages(['productos' => 'Pide el producto original y clasifica sus defectuosos durante la recepción.']);
                }
                foreach (['buenas', 'defectuosas'] as $condition) {
                    $quantity = (int) $input[$condition];
                    if (! $quantity) {
                        continue;
                    }
                    $isDefective = $condition === 'defectuosas';
                    $product = $isDefective ? app(DefectiveProduct::class)->obtain($original, $input['falla'], (string) ($input['margen'] ?? '0')) : $original->id_producto;
                    $extra = min($remainder, $quantity);
                    $shipping = $quantity * $unitShipping + $extra;
                    $remainder -= $extra;
                    $shippingAssigned += $shipping;
                    $shippingBaseTarget = InventoryCost::round(bcmul(Money::decimal($shippingAssigned), (string) $purchase->tipo_cambio_aplicado, 8), 2);
                    $shippingBase = bcsub($shippingBaseTarget, $baseAssigned, 2);
                    $baseAssigned = $shippingBaseTarget;
                    $cost = bcadd(InventoryCost::round(bcmul(bcmul((string) $line->costo_unitario, (string) $quantity, 4), (string) $purchase->tipo_cambio_aplicado, 8), 2), $shippingBase, 2);
                    $lineWarehouse = $line->id_almacen ?: $purchase->id_almacen;
                    DB::table('lotes_compra')->insert(['recepcion' => $receipt, 'detalle_compra' => $line->id_detalle_compra, 'producto' => $product, 'almacen' => $lineWarehouse, 'cantidad' => $quantity,
                        'defectuoso' => $isDefective, 'precio_original' => $line->costo_unitario, 'transporte_asignado' => Money::decimal($shipping),
                        'transporte_unitario' => bcdiv(Money::decimal($shipping), (string) $quantity, 6),
                        'costo_total_base' => $cost, 'costo_unitario_base' => InventoryCost::round(bcdiv($cost, (string) $quantity, 8)),
                        'observaciones' => $isDefective ? $input['falla'] : ($input['observaciones'] ?? null)]);
                    app(InventoryCost::class)->receive($product, $quantity, $cost);
                    $this->stock->move($product, $lineWarehouse, $quantity, 'compra', $user, $id, 'Recepción'.($isDefective ? ' · '.$input['falla'] : ' · Mercadería conforme'));
                }
            }
            $ordered = $lines->sum('cantidad');
            $allReceived = DB::table('lotes_compra')->whereIn('detalle_compra', $lines->keys())->sum('cantidad');
            DB::table('compras')->where('id_compra', $id)->update(['estado' => $allReceived >= $ordered ? 'recibida' : 'recepcion_parcial', 'fecha_recepcion' => now()]);
            $this->audit->record($user, 'recepcion', 'compras', $id, ['recepcion' => $receipt, 'unidades' => $totalUnits, 'transporte' => $data['transporte']]);

            return ['success' => true, 'id_compra' => $id, 'recepcion' => $receipt];
        });
    }

    public function transition(int $user, int $id, string $target, string $reason): void
    {
        abort_unless(Usuario::findOrFail($user)->can('compras_crear'), 403);
        abort_if($target === 'cancelada' && ! Usuario::findOrFail($user)->isAdministrator(), 403);
        DB::transaction(function () use ($user, $id, $target, $reason) {
            $row = DB::table('compras')->where('id_compra', $id)->lockForUpdate()->firstOrFail();
            $allowed = [
                'borrador' => ['pendiente_envio', 'cancelada'],
                'pendiente_envio' => ['pedido_realizado', 'cancelada'],
                'pedido_realizado' => ['cancelada'], 'solicitada' => ['pedido_realizado', 'cancelada'],
            ];
            if (! in_array($target, $allowed[$row->estado] ?? [], true)) {
                throw ValidationException::withMessages(['estado' => 'El cambio de estado no es válido para esta orden.']);
            }
            DB::table('compras')->where('id_compra', $id)->update(['estado' => $target]);
            $this->audit->record($user, $target, 'compras', $id, ['motivo' => $reason]);
        }, 3);
    }
}
