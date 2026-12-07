<?php

declare(strict_types=1);

namespace App\Services\Sales;

use App\Services\Cash\CashSession;
use App\Services\Inventory\InventoryCost;
use App\Services\Inventory\StockLedger;
use App\Services\Operations\AuditTrail;
use App\Services\Operations\Idempotency;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReturnCredit
{
    public function __construct(private Idempotency $requests, private StockLedger $stock, private AuditTrail $audit, private CashSession $cash) {}

    public function refund(int $user, array $data, bool $immediateExchange = false): array
    {
        return $this->requests->execute($user, 'devolucion', $data['idempotency_key'], $data, function () use ($user, $data, $immediateExchange): array {
            if (! in_array($data['destino'] ?? 'saldo', ['saldo', 'cambio'], true)) {
                throw ValidationException::withMessages(['destino' => 'Solo se admite cambio de producto o saldo a favor.']);
            }
            $sale = DB::table('ventas')->where('id_venta', $data['id_venta_original'])->lockForUpdate()->first();
            if (! $sale || ! in_array($sale->estado, ['completada', 'parcialmente_devuelta'], true) || ! $sale->id_moneda) {
                throw ValidationException::withMessages(['venta' => 'Esta venta no admite cambios.']);
            }
            if (now()->gt(Carbon::parse($sale->fecha_venta)->addDays(2))) {
                throw ValidationException::withMessages(['venta' => 'El plazo de 48 horas desde la compra ha terminado.']);
            }
            $originalClient = $sale->id_cliente;
            $clientId = $originalClient ?: ($data['id_cliente'] ?? null);
            if ((! $clientId && ! $immediateExchange) || ($clientId && ! DB::table('clientes')->where(['id_cliente' => $clientId, 'activo' => 1])->exists())) {
                throw ValidationException::withMessages(['id_cliente' => 'Registra y selecciona al cliente titular.']);
            }
            if (! $originalClient && $clientId) {
                DB::table('ventas')->where('id_venta', $sale->id_venta)->update(['id_cliente' => $clientId]);
                $sale->id_cliente = $clientId;
            }
            $details = DB::table('detalle_ventas')->where('id_venta', $sale->id_venta)->orderBy('id_detalle_venta')->lockForUpdate()->get()->keyBy('id_detalle_venta');
            $this->stock->lockProducts($details->whereNotNull('id_producto')->pluck('id_producto')->all());
            $change = DB::table('cambios_ventas')->insertGetId(['id_venta_original' => $sale->id_venta, 'id_cliente' => $sale->id_cliente,
                'fecha_cambio' => now(), 'id_usuario' => $user, 'tipo' => 'devolucion', 'estado' => 'completado', 'monto_saldo' => 0, 'observacion' => $data['observacion'] ?? ''], 'id_cambio');
            $amount = 0;
            $seen = [];
            foreach ($data['productos'] as $input) {
                $id = (int) $input['id_detalle_venta'];
                $line = $details->get($id);
                $quantity = (int) $input['cantidad'];
                if (isset($seen[$id]) || ! $line || ! $line->id_producto || ($line->id_producto && ! $line->id_almacen) || $line->importe_neto === null || $quantity <= 0) {
                    throw ValidationException::withMessages(['productos' => 'Detalle ajeno, repetido, histórico incompleto o cantidad inválida.']);
                }
                $seen[$id] = true;
                $returned = (int) DB::table('detalles_cambio')->join('cambios_ventas', 'cambios_ventas.id_cambio', '=', 'detalles_cambio.id_cambio')
                    ->where('detalles_cambio.id_detalle_venta', $id)->where('detalles_cambio.tipo', 'devolucion')->where('cambios_ventas.estado', 'completado')->sum('cantidad');
                if ($returned + $quantity > $line->cantidad) {
                    throw ValidationException::withMessages(['productos' => 'La cantidad supera lo que falta devolver.']);
                }
                $net = Money::cents($line->importe_neto);
                $value = intdiv($net * ($returned + $quantity), $line->cantidad) - intdiv($net * $returned, $line->cantidad);
                $amount += $value;
                DB::table('detalles_cambio')->insert(['id_cambio' => $change, 'id_producto' => $line->id_producto, 'id_servicio' => $line->id_servicio,
                    'id_detalle_venta' => $id, 'cantidad' => $quantity, 'precio' => $line->precio_unitario, 'tipo' => 'devolucion', 'reintegrado' => $line->id_producto && ($data['condicion'] ?? 'conforme') !== 'defectuoso']);
                if ($line->id_producto && ($data['condicion'] ?? 'conforme') !== 'defectuoso') {
                    if ($line->costo_unitario_base !== null) {
                        app(InventoryCost::class)->receive($line->id_producto, $quantity, bcmul((string) $line->costo_unitario_base, (string) $quantity, 6));
                    }
                    $this->stock->move($line->id_producto, $line->id_almacen, $quantity, 'devolucion', $user, $change);
                }
            }
            DB::table('cambios_ventas')->where('id_cambio', $change)->update(['monto_saldo' => Money::decimal($amount)]);
            if ($amount > 0 && $sale->id_cliente) {
                DB::table('saldos_clientes')->insert(['id_cliente' => $sale->id_cliente, 'id_moneda' => $sale->id_moneda, 'saldo' => Money::decimal($amount), 'estado' => 'pendiente']);
            }
            $totalQuantity = (int) $details->sum('cantidad');
            $returnedTotal = (int) DB::table('detalles_cambio')->join('cambios_ventas', 'cambios_ventas.id_cambio', '=', 'detalles_cambio.id_cambio')
                ->where('cambios_ventas.id_venta_original', $sale->id_venta)->where('cambios_ventas.estado', 'completado')->where('detalles_cambio.tipo', 'devolucion')->sum('cantidad');
            $full = $returnedTotal === $totalQuantity;
            DB::table('ventas')->where('id_venta', $sale->id_venta)->update(['estado' => $full ? 'anulada' : 'parcialmente_devuelta']);
            if ($full) {
                if ($originalClient && $details->whereNotNull('id_producto')->isNotEmpty() && ! $sale->es_cambio) {
                    $client = DB::table('clientes')->where('id_cliente', $sale->id_cliente)->lockForUpdate()->first();
                    DB::table('clientes')->where('id_cliente', $client->id_cliente)->update(['sellos' => max(0, (int) $client->sellos - 1)]);
                }
                DB::table('ventas_anuladas')->insert(['id_venta_original' => $sale->id_venta, 'id_cliente' => $sale->id_cliente, 'monto_reembolsado' => Money::decimal($amount), 'motivo' => $data['observacion'] ?? '', 'id_cambio' => $change, 'fecha_anulacion' => now()]);
            }
            DB::table('auditoria_cambios')->insert(['id_venta_original' => $sale->id_venta, 'id_cambio' => $change, 'id_cliente' => $sale->id_cliente,
                'tipo_operacion' => 'devolucion', 'monto_original' => $sale->total_venta, 'saldo_generado' => Money::decimal($amount), 'fecha_auditoria' => now()]);
            $this->audit->record($user, 'cambio_o_saldo', 'cambios_ventas', $change, ['condicion' => $data['condicion'] ?? 'conforme', 'motivo' => $data['observacion'] ?? '']);

            return ['success' => true, 'id_cambio' => $change, 'saldo_generado' => Money::decimal($amount), 'monto_devuelto' => Money::decimal($amount), 'id_cliente' => $sale->id_cliente, 'id_moneda' => $sale->id_moneda];
        });
    }
}
