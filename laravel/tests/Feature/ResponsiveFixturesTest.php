<?php

namespace Tests\Feature;

use App\Services\Purchases\PurchaseReceipt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\CommercialTestCase;

/** Optional local rendering artifacts; fixture data exists only in the isolated test database. */
final class ResponsiveFixturesTest extends CommercialTestCase
{
    public function test_render_every_module_for_responsive_review(): void
    {
        DB::table('roles')->where('id_rol', $this->operator->id_rol)->update(['nombre_rol' => 'administrador']);
        $this->operator->unsetRelation('rol');
        $this->actingAs($this->operator);
        $supplier = DB::table('proveedores')->insertGetId(['nombre_proveedor' => 'Proveedor de verificación visual'], 'id_proveedor');
        $order = app(PurchaseReceipt::class)->order($this->operator->getKey(), ['idempotency_key' => (string) Str::uuid(), 'id_proveedor' => $supplier, 'id_almacen' => $this->warehouse, 'productos' => [['id_producto' => $this->product, 'cantidad' => 100, 'costo_unitario' => '2.00', 'id_almacen' => $this->warehouse, 'unidad_medida' => 'unidad']]]);
        $category = DB::table('categorias_gasto')->insertGetId(['nombre' => 'Servicios del local']);
        DB::table('gastos_externos')->insert(['nombre' => 'Servicio registrado para prueba aislada', 'categoria' => $category, 'importe' => 12, 'fecha' => today()->toDateString(), 'responsable' => $this->operator->getKey(), 'metodo_pago' => 'efectivo', 'creado_por' => $this->operator->getKey(), 'modificado_por' => $this->operator->getKey(), 'created_at' => now(), 'updated_at' => now()]);
        app(\App\Services\Cash\CashSession::class)->open($this->operator->getKey(), '0');
        app(\App\Services\Sales\SaleCheckout::class)->checkout($this->operator->getKey(), $this->cart());
        $directory = storage_path('app/qa/business');
        $export = (bool) getenv('EXPORT_RESPONSIVE_FIXTURES');
        if ($export && ! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $paths = ['home', 'venta', 'venta/historial', 'producto', 'categoria', 'cliente', 'proveedor', 'almacen', 'servicio', 'transferencia', 'compra', 'compra/'.$order['id_compra'], 'gastos', 'caja', 'reporte', 'reporte/resultados', 'reporte/gastos', 'usuario', 'caja/backups', 'configuracion', 'perfil', 'notificaciones', 'venta/cambios', 'producto/'.$this->product.'/kardex'];
        foreach ($paths as $path) {
            $response = $this->get('/'.$path)->assertOk();
            if ($export) {
                file_put_contents($directory.'/'.str_replace('/', '_', $path).'.html', $response->getContent());
            }
        }
        if ($export) {
            file_put_contents($directory.'/pos-items.json', $this->getJson(route('pos.items'))->assertOk()->getContent());
            file_put_contents($directory.'/pages.json', json_encode(array_map(fn ($path) => str_replace('/', '_', $path).'.html', $paths)));
        }
    }
}
