<?php

namespace Tests\Feature;

use App\Services\Cash\CashSession;
use App\Services\Dashboard\DashboardQuery;
use App\Services\Purchases\PurchaseReceipt;
use App\Services\Reports\ReportQuery;
use App\Services\Sales\ReturnCredit;
use App\Services\Sales\SaleCheckout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\CommercialTestCase;

final class BusinessCostsTest extends CommercialTestCase
{
    private function admin(): void
    {
        DB::table('roles')->where('id_rol', $this->operator->id_rol)->update(['nombre_rol' => 'administrador']);
        $this->operator->unsetRelation('rol');
        $this->actingAs($this->operator);
    }

    private function purchase(int $quantity = 100, string $cost = '2.00'): array
    {
        $supplier = DB::table('proveedores')->insertGetId(['nombre_proveedor' => 'Proveedor costos'], 'id_proveedor');
        $result = app(PurchaseReceipt::class)->order($this->operator->getKey(), [
            'idempotency_key' => (string) Str::uuid(), 'id_proveedor' => $supplier, 'id_almacen' => $this->warehouse,
            'fecha_estimada' => today()->addDays(3)->toDateString(), 'estado' => 'pedido_realizado',
            'productos' => [['id_producto' => $this->product, 'cantidad' => $quantity, 'costo_unitario' => $cost, 'id_almacen' => $this->warehouse, 'unidad_medida' => 'unidad']],
        ]);

        return [$result['id_compra'], DB::table('detalle_compras')->where('id_compra', $result['id_compra'])->value('id_detalle_compra')];
    }

    private function receipt(int $detail, int $good, int $bad, string $freight): array
    {
        return ['idempotency_key' => (string) Str::uuid(), 'transporte' => $freight, 'confirmar_defectuosos' => 1,
            'lineas' => [['detalle' => $detail, 'buenas' => $good, 'defectuosas' => $bad, 'falla' => 'Esquina dañada', 'margen' => '0']]];
    }

    public function test_freight_is_distributed_over_all_units_and_partial_receipts_preserve_lots(): void
    {
        $this->admin();
        [$order,$detail] = $this->purchase();
        $data = $this->receipt($detail, 45, 5, '20');
        $result = app(PurchaseReceipt::class)->receive($this->operator->getKey(), $order, $data);
        $this->assertSame($result, app(PurchaseReceipt::class)->receive($this->operator->getKey(), $order, $data));
        $this->assertDatabaseHas('compras', ['id_compra' => $order, 'estado' => 'recepcion_parcial']);
        $this->assertEquals(120, DB::table('lotes_compra')->sum('costo_total_base'));
        $this->assertEquals(2.4, DB::table('lotes_compra')->where('defectuoso', 1)->value('costo_unitario_base'));
        $variant = DB::table('productos')->where('producto_original_id', $this->product)->first();
        $this->assertEquals(2.4, $variant->precio_venta);
        $this->assertEquals(5, $variant->stock);
        $this->assertEquals(3.781818, DB::table('productos')->where('id_producto', $this->product)->value('costo_promedio'));
        $originalLots = DB::table('lotes_compra')->get()->toJson();
        $this->postJson(route('purchases.receive', $order), $this->receipt($detail, 51, 0, '20'))->assertUnprocessable();
        $this->assertSame($originalLots, DB::table('lotes_compra')->get()->toJson());
        app(PurchaseReceipt::class)->receive($this->operator->getKey(), $order, $this->receipt($detail, 45, 5, '20'));
        $this->assertDatabaseHas('compras', ['id_compra' => $order, 'estado' => 'recibida']);
        $this->assertEquals(240, DB::table('lotes_compra')->sum('costo_total_base'));
        $this->assertEquals(40, DB::table('lotes_compra')->sum('transporte_asignado'));
        $this->assertEquals(1, DB::table('productos')->where('producto_original_id', $this->product)->count());
        $this->get(route('purchases.index'))->assertOk()->assertSee('Gestión de Compras');
        $this->get(route('purchases.show', $order))->assertOk()->assertSee('Recepciones y costos documentados');
    }

    public function test_fractional_freight_does_not_lose_cents_and_bad_receipt_is_atomic(): void
    {
        $this->admin();
        [$order,$detail] = $this->purchase(3, '2');
        $bad = $this->receipt($detail, 1, 2, '0.01');
        unset($bad['confirmar_defectuosos']);
        $this->postJson(route('purchases.receive', $order), $bad)->assertUnprocessable();
        $this->assertDatabaseCount('recepciones_compra', 0);
        $this->assertDatabaseCount('lotes_compra', 0);
        $this->postJson(route('purchases.receive', $order), $this->receipt($detail, 1, 2, '0.01'))->assertOk();
        $this->assertEquals(.01, DB::table('lotes_compra')->sum('transporte_asignado'));
        $this->assertEquals(6.01, DB::table('lotes_compra')->sum('costo_total_base'));
    }

    public function test_defective_price_sales_stock_exhaustion_and_reactivation(): void
    {
        $this->admin();
        [$order,$detail] = $this->purchase(1);
        app(PurchaseReceipt::class)->receive($this->operator->getKey(), $order, $this->receipt($detail, 0, 1, '0.40'));
        $variant = DB::table('productos')->where('producto_original_id', $this->product)->first();
        $this->getJson(route('pos.items', ['term' => 'DEFECTUOSO']))->assertOk()->assertJsonPath('data.0.defectuoso', true)->assertJsonPath('data.0.precio_venta', '2.40');
        app(CashSession::class)->open($this->operator->getKey(), '0');
        $cart = $this->cart(['id_cliente' => null, 'carrito' => [['id' => $variant->id_producto, 'tipo' => 'producto', 'cantidad' => 1, 'id_almacen' => $this->warehouse]], 'descuento_manual' => '0.40']);
        $this->postJson(route('sales.store'), $cart)->assertUnprocessable();
        $this->assertDatabaseCount('ventas', 0);
        $cart['autorizar_bajo_costo'] = 1;
        $cart['motivo_bajo_costo'] = 'Liquidación autorizada por daño';
        $this->postJson(route('sales.store'), $cart)->assertOk();
        $this->assertDatabaseHas('productos', ['id_producto' => $variant->id_producto, 'stock' => 0, 'activo' => 0]);
        $this->assertDatabaseHas('detalle_ventas', ['id_producto' => $variant->id_producto, 'costo_unitario_base' => 2.4, 'importe_neto' => 2]);
        $this->assertDatabaseHas('auditoria_operaciones', ['accion' => 'venta_bajo_costo']);
        [$next,$nextDetail] = $this->purchase(1, '3');
        app(PurchaseReceipt::class)->receive($this->operator->getKey(), $next, $this->receipt($nextDetail, 0, 1, '0'));
        $this->assertDatabaseHas('productos', ['id_producto' => $variant->id_producto, 'stock' => 1, 'activo' => 1, 'precio_venta' => 3]);
        $this->assertEquals(1, DB::table('productos')->whereNotNull('producto_original_id')->count());
    }

    public function test_product_duplicates_and_backend_permissions(): void
    {
        $fields = ['nombre' => 'Papel', 'id_almacen' => $this->warehouse, 'precio_compra' => 2, 'precio_venta' => 5, 'stock_minimo' => 1, 'publicado' => 0];
        $this->actingAs($this->operator)->postJson(route('products.store'), $fields)->assertForbidden();
        $this->putJson(route('products.update', $this->product), $fields)->assertForbidden();
        $this->postJson(route('inventory.adjust'), ['idempotency_key' => (string) Str::uuid(), 'id_producto' => $this->product, 'id_almacen' => $this->warehouse, 'delta' => 1, 'motivo' => 'Conteo físico'])->assertForbidden();
        $this->admin();
        $this->postJson(route('products.store'), array_replace($fields, ['nombre' => '  PAPEL  ']))->assertUnprocessable();
        $this->postJson(route('products.store'), array_replace($fields, ['nombre' => 'Nuevo nombre', 'codigo_barra' => 'AB-123', 'stock_inicial' => 3]))->assertOk();
        $id = DB::table('productos')->where('codigo_barra', 'AB-123')->value('id_producto');
        $this->postJson(route('products.store'), array_replace($fields, ['nombre' => 'Otro producto', 'codigo_barra' => 'ab-123']))->assertUnprocessable();
        $this->putJson(route('products.update', $id), array_replace($fields, ['nombre' => 'Otro nuevo nombre', 'codigo_barra' => 'CD-456', 'precio_venta' => 7]))->assertOk();
        $this->assertDatabaseHas('existencias', ['id_producto' => $id, 'stock' => 3]);
        $this->assertDatabaseHas('productos', ['id_producto' => $id, 'precio_venta' => 7]);
        $this->assertDatabaseHas('movimientos_inventario', ['id_producto' => $id, 'cantidad' => 3]);
        $this->putJson(route('products.update', $id), $fields + ['stock_inicial' => 20])->assertUnprocessable();
    }

    public function test_staff_cannot_receive_defectives_or_authorize_loss(): void
    {
        [$order,$detail] = $this->purchase(2);
        $this->actingAs($this->operator)->postJson(route('purchases.receive', $order), $this->receipt($detail, 1, 1, '0'))->assertForbidden();
        $this->assertDatabaseCount('recepciones_compra', 0);
        $this->postJson(route('purchases.receive', $order), $this->receipt($detail, 1, 0, '0'))->assertOk();
        $this->postJson(route('purchases.transition', $order), ['estado' => 'cancelada', 'motivo' => 'No continuar'])->assertForbidden();
    }

    public function test_expenses_affect_net_profit_without_expensing_purchases_and_freight_twice(): void
    {
        $this->admin();
        [$order,$detail] = $this->purchase(100);
        app(PurchaseReceipt::class)->receive($this->operator->getKey(), $order, $this->receipt($detail, 100, 0, '40'));
        app(CashSession::class)->open($this->operator->getKey(), '0');
        app(SaleCheckout::class)->checkout($this->operator->getKey(), $this->cart(['id_cliente' => null]));
        $this->post(route('expenses.category'), ['nombre' => 'Servicios'])->assertRedirect();
        $data = ['idempotency_key' => (string) Str::uuid(), 'nombre' => 'Electricidad', 'categoria' => DB::table('categorias_gasto')->value('id'), 'importe' => '12.00', 'fecha' => today()->toDateString(), 'responsable' => $this->operator->getKey(), 'metodo_pago' => 'efectivo', 'periodicidad' => 'unica'];
        $this->post(route('expenses.store'), $data)->assertRedirect();
        $this->post(route('expenses.store'), $data)->assertRedirect();
        $this->assertDatabaseCount('gastos_externos', 1);
        $this->postJson(route('expenses.store'), array_replace($data, ['importe' => '99']))->assertUnprocessable();
        $id = DB::table('gastos_externos')->value('id');
        $report = app(ReportQuery::class)->financialSummary(today()->toDateString(), today()->toDateString());
        $this->assertEquals(50, $report['ingresos_base']);
        $this->assertEquals(6.18, $report['costo_ventas']); // (100 legacy + 240 received)/110 * 2
        $this->assertEquals(31.82, $report['utilidad_neta']);
        $this->put(route('expenses.update', $id), array_replace($data, ['importe' => '15', 'version' => 1]))->assertRedirect();
        $this->putJson(route('expenses.update', $id), array_replace($data, ['importe' => '20', 'version' => 1]))->assertUnprocessable();
        $this->get(route('expenses.index'))->assertOk()->assertSee('Utilidad neta documentada');
        $this->get(route('expenses.list'))->assertOk()->assertSee('Electricidad')->assertDontSee('Evolución del gasto');
        foreach (['gastos', 'resultados', 'recepciones'] as $type) {
            $this->get(route('reports.show', $type))->assertOk();
            $this->get(route('reports.show', ['type' => $type, 'formato' => 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->get(route('reports.show', ['type' => $type, 'formato' => 'xlsx']))->assertOk();
        }
        $this->post(route('expenses.cancel', $id), ['motivo' => 'Registro equivocado'])->assertRedirect();
        $this->assertDatabaseHas('gastos_externos', ['id' => $id, 'estado' => 'anulado']);
        $this->assertEquals(0, app(ReportQuery::class)->financialSummary(today()->toDateString(), today()->toDateString())['gastos_externos']);
    }

    public function test_expense_module_opens_charts_and_links_to_separate_lists(): void
    {
        $this->admin();
        $this->post(route('expenses.category'), ['nombre' => 'Servicios'])->assertRedirect();
        $this->post(route('expenses.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'nombre' => 'Electricidad',
            'categoria' => DB::table('categorias_gasto')->where('nombre', 'Servicios')->value('id'),
            'importe' => '12.00',
            'fecha' => today()->toDateString(),
            'responsable' => $this->operator->getKey(),
            'metodo_pago' => 'transferencia',
            'periodicidad' => 'unica',
        ])->assertRedirect(route('expenses.list'));

        $this->get(route('expenses.index'))->assertOk()
            ->assertSeeInOrder(['Ver gastos', 'Ver categorías', 'Evolución del gasto', 'Utilidad neta documentada'])
            ->assertDontSee('Electricidad');
        $this->get(route('expenses.list', ['q' => 'Electricidad']))->assertOk()
            ->assertSee('Electricidad')->assertSee('Ver gráficos')->assertDontSee('Evolución del gasto');
        $this->get(route('expenses.categories'))->assertOk()->assertSee('Servicios')->assertSee('Nueva categoría');
    }

    public function test_dashboard_low_stock_uses_sum_of_warehouses(): void
    {
        $this->admin();
        DB::table('productos')->where('id_producto', $this->product)->update(['stock' => 100, 'stock_minimo' => 10]);
        $summary = app(DashboardQuery::class)->summary();
        $this->assertSame('Productos bajos de stock', $summary['cards'][2]['label']);
        $this->assertSame('1', $summary['cards'][2]['value']);
        $this->get(route('products.index', ['bajo' => 1]))->assertOk()->assertSee('Papel')->assertSee('Stock / mínimo');
        DB::table('existencias')->insert(['id_producto' => $this->product, 'id_almacen' => $this->destination, 'stock' => 1, 'saldo_inicial' => 1, 'created_at' => now()]);
        $this->assertSame('0', app(DashboardQuery::class)->summary()['cards'][2]['value']);
    }

    public function test_multiple_products_receive_freight_in_the_configured_currency(): void
    {
        $this->admin();
        $supplier = DB::table('proveedores')->insertGetId(['nombre_proveedor' => 'Importador'], 'id_proveedor');
        $second = DB::table('productos')->insertGetId(['nombre' => 'Segundo producto', 'id_almacen' => $this->warehouse, 'precio_compra' => 3, 'precio_venta' => 15, 'stock' => 0, 'stock_minimo' => 1, 'activo' => 1], 'id_producto');
        $data = ['idempotency_key' => (string) Str::uuid(), 'id_proveedor' => $supplier, 'id_almacen' => $this->warehouse, 'fecha_estimada' => today()->addDays(2)->toDateString(), 'estado' => 'pedido_realizado',
            'productos' => [['id_producto' => $this->product, 'cantidad' => 100, 'costo_unitario' => '2', 'id_almacen' => $this->warehouse, 'unidad_medida' => 'unidad'], ['id_producto' => $second, 'cantidad' => 50, 'costo_unitario' => '3', 'id_almacen' => $this->destination, 'unidad_medida' => 'unidad']]];
        $order = $this->postJson(route('purchases.store'), $data)->assertOk()->json('id_compra');
        $lines = DB::table('detalle_compras')->where('id_compra', $order)->orderBy('id_producto')->get();
        $payload = ['idempotency_key' => (string) Str::uuid(), 'transporte' => '40', 'lineas' => [
            ['detalle' => $lines[0]->id_detalle_compra, 'buenas' => 100, 'defectuosas' => 0], ['detalle' => $lines[1]->id_detalle_compra, 'buenas' => 50, 'defectuosas' => 0]]];
        $this->postJson(route('purchases.receive', $order), $payload)->assertOk();
        $this->assertEquals(40, DB::table('lotes_compra')->sum('transporte_asignado'));
        $this->assertEquals(390, DB::table('lotes_compra')->sum('costo_total_base'));
        $this->assertDatabaseHas('recepciones_compra', ['compra' => $order, 'transporte_base' => 40]);
    }

    public function test_missing_historical_cost_does_not_display_zero_profit_as_a_result(): void
    {
        $this->admin();
        app(CashSession::class)->open($this->operator->getKey(), '0');
        $sale = app(SaleCheckout::class)->checkout($this->operator->getKey(), $this->cart(['id_cliente' => null]));
        DB::table('detalle_ventas')->where('id_venta', $sale['id_venta'])->update(['costo_unitario_base' => null, 'importe_neto' => null]);
        $result = app(ReportQuery::class)->financialSummary(today()->toDateString(), today()->toDateString());
        $this->assertEquals(50, $result['ingresos_base']);
        $this->assertNull($result['utilidad_neta']);
        $this->assertSame(1, $result['lineas_sin_costo']);
    }

    public function test_defective_return_preserves_the_loss_and_conforming_return_restores_cost(): void
    {
        $this->admin();
        app(CashSession::class)->open($this->operator->getKey(), '0');
        $sale = app(SaleCheckout::class)->checkout($this->operator->getKey(), $this->cart());
        $detail = DB::table('detalle_ventas')->where('id_venta', $sale['id_venta'])->value('id_detalle_venta');
        app(ReturnCredit::class)->refund($this->operator->getKey(), ['idempotency_key' => (string) Str::uuid(), 'id_venta_original' => $sale['id_venta'], 'destino' => 'saldo', 'condicion' => 'defectuoso', 'observacion' => 'Artículo defectuoso', 'productos' => [['id_detalle_venta' => $detail, 'cantidad' => 1]]]);
        $result = app(ReportQuery::class)->financialSummary(today()->toDateString(), today()->toDateString());
        $this->assertEquals(25, $result['ingresos_base']);
        $this->assertEquals(20, $result['costo_ventas']);
        $this->assertEquals(5, $result['utilidad_neta']);
        app(ReturnCredit::class)->refund($this->operator->getKey(), ['idempotency_key' => (string) Str::uuid(), 'id_venta_original' => $sale['id_venta'], 'destino' => 'saldo', 'condicion' => 'conforme', 'observacion' => 'Producto sin uso', 'productos' => [['id_detalle_venta' => $detail, 'cantidad' => 1]]]);
        $result = app(ReportQuery::class)->financialSummary(today()->toDateString(), today()->toDateString());
        $this->assertEquals(0, $result['ingresos_base']);
        $this->assertEquals(10, $result['costo_ventas']);
        $this->assertEquals(-10, $result['utilidad_neta']);
        $this->assertDatabaseHas('existencias', ['id_producto' => $this->product, 'stock' => 9]);
    }
}
