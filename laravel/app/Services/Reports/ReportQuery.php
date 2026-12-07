<?php

declare(strict_types=1);

namespace App\Services\Reports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class ReportQuery
{
    public const TYPES = [
        'gastos' => ['Gastos externos', 'gastos_ver'],
        'resultados' => ['Estado de resultados documentado', 'reportes_ver_rentabilidad'],
        'recepciones' => ['Recepciones y costo real', 'compras_ver_lista'],
        'ventas' => ['Ventas', 'reportes_ver_ventas'], 'compras' => ['Compras', 'compras_ver_lista'],
        'inventario' => ['Inventario', 'productos_ver_lista'], 'movimientos' => ['Movimientos de inventario', 'reportes_ver_inventario'],
        'top-productos' => ['Productos más vendidos', 'reportes_ver_top_productos'], 'stock-bajo' => ['Stock bajo', 'reportes_ver_stock_bajo'],
        'rentabilidad' => ['Rentabilidad documentada', 'reportes_ver_rentabilidad'], 'metodos-pago' => ['Métodos de pago', 'reportes_ver_metodos_pago'],
        'clientes' => ['Clientes', 'clientes_ver_lista'], 'proveedores' => ['Proveedores', 'proveedores_ver_lista'], 'caja' => ['Caja', 'reportes_ver_caja'],
        'saldos' => ['Saldos de clientes y conciliación', 'clientes_ver_lista'],
        'movimientos-caja' => ['Movimientos de caja', 'reportes_ver_caja'],
        'devoluciones' => ['Cambios y devoluciones', 'ventas_ver_listado'],
    ];

    public function operationalSummary(): array
    {
        $stockTotals = DB::table('existencias')->select('id_producto')->selectRaw('SUM(stock) as stock')->groupBy('id_producto');
        $inventory = DB::table('productos as p')->leftJoinSub($stockTotals, 'i', 'i.id_producto', '=', 'p.id_producto')->where('p.activo', true);
        $inventoryHealth = (clone $inventory)->selectRaw('COUNT(*) as total, SUM(CASE WHEN COALESCE(i.stock, 0) <= 0 THEN 1 ELSE 0 END) as agotados, SUM(CASE WHEN COALESCE(i.stock, 0) > 0 AND COALESCE(i.stock, 0) <= p.stock_minimo THEN 1 ELSE 0 END) as reposicion, SUM(CASE WHEN COALESCE(i.stock, 0) > p.stock_minimo THEN 1 ELSE 0 END) as suficiente')->first();

        return [
            'inventory_health' => $inventoryHealth,
        ];
    }

    public function build(string $type, string $since, string $until): Builder
    {
        $start = $since.' 00:00:00';
        $end = $until.' 23:59:59';
        $sales = DB::table('ventas as v')->whereBetween('v.fecha_venta', [$start, $end]);

        return match ($type) {
            'gastos' => DB::table('gastos_externos as g')->join('categorias_gasto as c', 'c.id', '=', 'g.categoria')->join('usuarios as u', 'u.id_usuario', '=', 'g.responsable')->whereBetween('g.fecha', [$since, $until])->where('g.estado', 'activo')->select('g.fecha', 'g.nombre', 'c.nombre as categoria', 'g.importe as importe_PEN', 'g.metodo_pago', 'u.nombre_completo as responsable', 'g.comprobante')->orderBy('g.nombre'),
            'resultados' => $this->financialRows($since, $until),
            'recepciones' => DB::table('lotes_compra as l')->join('recepciones_compra as r', 'r.id', '=', 'l.recepcion')->join('productos as p', 'p.id_producto', '=', 'l.producto')->whereBetween('r.fecha', [$start, $end])->select('r.fecha', 'p.nombre as producto', 'l.cantidad', 'l.defectuoso', 'l.costo_unitario_base as costo_unitario_PEN', 'l.costo_total_base as costo_total_PEN')->orderBy('p.nombre'),
            'ventas' => $sales->leftJoin('clientes as c', 'v.id_cliente', '=', 'c.id_cliente')->leftJoin('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
                ->select('v.id_venta as id_venta', 'v.fecha_venta as fecha', 'c.nombre_cliente as cliente', 'u.nombre_completo as usuario', DB::raw("COALESCE(v.moneda_codigo, CASE WHEN v.id_moneda IS NULL AND v.tipo_cambio_aplicado IS NULL THEN 'PEN' ELSE 'Sin documentar' END) as moneda"), 'v.total_venta as importe', 'v.metodo_pago as pago', 'v.estado')->orderBy('v.fecha_venta')->orderBy('v.id_venta'),
            'compras' => DB::table('compras as c')->leftJoin('proveedores as p', 'p.id_proveedor', '=', 'c.id_proveedor')->whereBetween('c.fecha_compra', [$start, $end])->select('c.fecha_compra as fecha', 'p.nombre_proveedor as proveedor', 'c.moneda_codigo as moneda', 'c.total_compra as importe', 'c.estado')->orderBy('p.nombre_proveedor')->orderBy('c.fecha_compra'),
            'inventario', 'stock-bajo' => $this->inventory($type),
            'movimientos' => DB::table('movimientos_inventario as m')->join('productos as p', 'm.id_producto', '=', 'p.id_producto')->leftJoin('almacenes as a', 'a.id', '=', 'm.id_almacen')->leftJoin('usuarios as u', 'u.id_usuario', '=', 'm.id_usuario')->whereBetween('m.fecha', [$start, $end])->select('m.fecha', 'p.nombre as producto', 'a.nombre as almacen', 'm.tipo_movimiento as causa', 'm.cantidad', 'm.stock_anterior as antes', 'm.stock_nuevo as despues', 'u.nombre_completo as usuario')->orderBy('p.nombre')->orderBy('m.fecha'),
            'metodos-pago' => $sales->groupBy('v.moneda_codigo', 'v.metodo_pago')->select('v.moneda_codigo as moneda', 'v.metodo_pago as pago')->selectRaw('COUNT(*) as operaciones, SUM(v.total_venta) as importe, SUM(v.saldo_utilizado) as saldo_utilizado, SUM(v.cobro_base) as cobro_base')->orderBy('v.metodo_pago'),
            'clientes' => DB::table('clientes')->select('id_cliente as cliente', 'nombre_cliente as nombre', 'documento_identidad as documento', 'telefono', 'email', 'total_compras as compras', 'sellos')->orderBy('nombre_cliente'),
            'proveedores' => DB::table('proveedores')->select('id_proveedor as proveedor', 'nombre_proveedor as nombre', 'ruc', 'telefono', 'email', 'activo')->orderBy('nombre_proveedor'),
            'caja' => DB::table('turnos_caja as t')->leftJoin('usuarios as u', 'u.id_usuario', '=', 't.id_usuario')->whereBetween('t.fecha_apertura', [$start, $end])->select('u.nombre_completo as usuario', 't.fecha_apertura as apertura', 't.fecha_cierre as cierre', 't.monto_inicial as inicial', 't.monto_final_sistema as esperado', 't.monto_final_real as declarado', 't.diferencia', 't.estado')->orderBy('u.nombre_completo')->orderBy('t.fecha_apertura'),
            'saldos' => DB::table('saldos_clientes as s')->leftJoin('clientes as c', 'c.id_cliente', '=', 's.id_cliente')->leftJoin('tipo_moneda as m', 'm.id', '=', 's.id_moneda')->select('c.nombre_cliente as cliente', 's.saldo', 's.estado', 'm.codigo as moneda', 's.fecha_actualizacion as fecha')->orderBy('c.nombre_cliente'),
            'movimientos-caja' => DB::table('movimientos_caja as mc')->leftJoin('usuarios as u', 'u.id_usuario', '=', 'mc.id_usuario')->whereBetween('mc.fecha', [$start, $end])->select('u.nombre_completo as usuario', 'mc.tipo_movimiento as causa', 'mc.monto as importe', 'mc.descripcion', 'mc.fecha')->orderBy('u.nombre_completo')->orderBy('mc.fecha'),
            'devoluciones' => DB::table('cambios_ventas as cv')->leftJoin('usuarios as u', 'u.id_usuario', '=', 'cv.id_usuario')->whereBetween('cv.fecha_cambio', [$start, $end])->select('u.nombre_completo as usuario', 'cv.tipo', 'cv.monto_saldo as importe', 'cv.estado', 'cv.observacion', 'cv.fecha_cambio as fecha')->orderBy('u.nombre_completo')->orderBy('cv.fecha_cambio'),
            'top-productos', 'rentabilidad' => $this->productSales($type, $start, $end),
            default => abort(404),
        };
    }

    public function summary(string $type, string $since, string $until): array
    {
        $start = $since.' 00:00:00';
        $end = $until.' 23:59:59';

        return match ($type) {
            'resultados', 'rentabilidad', 'gastos' => $this->financialSummary($since, $until),
            'ventas' => (array) DB::table('ventas')->whereBetween('fecha_venta', [$start, $end])->selectRaw('COUNT(*) as ventas')->first(),
            'compras' => (array) DB::table('compras')->whereBetween('fecha_compra', [$start, $end])->selectRaw('COUNT(*) as ordenes')->first(),
            'inventario', 'stock-bajo' => (array) DB::table('productos as p')->leftJoinSub($this->inventoryTotals(), 'i', 'i.id_producto', '=', 'p.id_producto')->where('p.activo', 1)->selectRaw('COUNT(*) as productos, COALESCE(SUM(i.stock), 0) as unidades, COALESCE(SUM(i.stock * COALESCE(p.costo_promedio,p.precio_compra)), 0) as valor_costo, COALESCE(SUM(i.stock * p.precio_venta), 0) as valor_venta, COALESCE(SUM(CASE WHEN COALESCE(i.stock, 0) <= p.stock_minimo THEN 1 ELSE 0 END), 0) as reposicion')->first(),
            'caja', 'movimientos-caja' => (array) DB::table('turnos_caja')->whereBetween('fecha_apertura', [$start, $end])->selectRaw('COUNT(*) as turnos, COALESCE(SUM(monto_final_real), 0) as declarado, COALESCE(SUM(diferencia), 0) as diferencia')->first(),
            default => [],
        };
    }

    /** Period movements: returns reverse their original revenue and cost on their own date. */
    public function financialSummary(string $since, string $until): array
    {
        $dates = [$since.' 00:00:00', $until.' 23:59:59'];
        $lines = DB::table('detalle_ventas as d')->join('ventas as v', 'v.id_venta', '=', 'd.id_venta')->whereBetween('v.fecha_venta', $dates);
        // Returned sales may be marked anulada; only include those with documented completed returns.
        $lines->where(function ($q) {
            $q->whereIn('v.estado', ['completada', 'parcialmente_devuelta'])->orWhereExists(function ($r) {
                $r->selectRaw('1')->from('cambios_ventas as cv')->whereColumn('cv.id_venta_original', 'v.id_venta')->where('cv.estado', 'completado');
            });
        });
        $sales = $lines->selectRaw('COALESCE(SUM(d.importe_neto*v.tipo_cambio_aplicado),0) as ingresos, COALESCE(SUM(d.cantidad*d.costo_unitario_base),0) as costo, COALESCE(SUM(CASE WHEN d.costo_unitario_base IS NULL THEN 1 ELSE 0 END),0) as sin_costo, COALESCE(SUM(CASE WHEN d.importe_neto IS NULL OR v.tipo_cambio_aplicado IS NULL THEN 1 ELSE 0 END),0) as sin_ingreso')->first();
        $returns = DB::table('detalles_cambio as dc')->join('cambios_ventas as cv', 'cv.id_cambio', '=', 'dc.id_cambio')->join('detalle_ventas as d', 'd.id_detalle_venta', '=', 'dc.id_detalle_venta')->join('ventas as v', 'v.id_venta', '=', 'd.id_venta')->where('dc.tipo', 'devolucion')->where('cv.estado', 'completado')->whereBetween('cv.fecha_cambio', $dates)
            ->selectRaw('COALESCE(SUM(dc.cantidad*d.importe_neto*v.tipo_cambio_aplicado/NULLIF(d.cantidad,0)),0) as ingresos, COALESCE(SUM(CASE WHEN dc.reintegrado=1 THEN dc.cantidad*d.costo_unitario_base ELSE 0 END),0) as costo')->first();
        $headers = DB::table('ventas as v')->whereBetween('v.fecha_venta', $dates)->where(function ($q) {
            $q->whereIn('v.estado', ['completada', 'parcialmente_devuelta'])->orWhereExists(function ($r) {
                $r->selectRaw('1')->from('cambios_ventas as cv')->whereColumn('cv.id_venta_original', 'v.id_venta')->where('cv.estado', 'completado');
            });
        })->selectRaw('COALESCE(SUM(v.total_base),0) as ingresos, COALESCE(SUM(CASE WHEN v.total_base IS NULL THEN 1 ELSE 0 END),0) as sin_base')->first();
        $credits = DB::table('cambios_ventas as cv')->join('ventas as v', 'v.id_venta', '=', 'cv.id_venta_original')->where('cv.estado', 'completado')->whereBetween('cv.fecha_cambio', $dates)->selectRaw('COALESCE(SUM(cv.monto_saldo*v.tipo_cambio_aplicado),0) as reversado, COALESCE(SUM(CASE WHEN v.tipo_cambio_aplicado IS NULL THEN 1 ELSE 0 END),0) as sin_base')->first();
        $undocumentedReturns = DB::table('detalles_cambio as dc')->join('cambios_ventas as cv', 'cv.id_cambio', '=', 'dc.id_cambio')->join('detalle_ventas as d', 'd.id_detalle_venta', '=', 'dc.id_detalle_venta')->where('dc.tipo', 'devolucion')->where('cv.estado', 'completado')->whereBetween('cv.fecha_cambio', $dates)->where(function ($q) {
            $q->whereNull('dc.reintegrado')->orWhereNull('d.costo_unitario_base');
        })->count();
        $income = round((float) $headers->ingresos - (float) $credits->reversado, 2);
        $cost = round((float) $sales->costo - (float) $returns->costo, 2);
        $expenses = (float) DB::table('gastos_externos')->where('estado', 'activo')->whereBetween('fecha', [$since, $until])->sum('importe');
        $incomplete = (int) $sales->sin_costo + (int) $headers->sin_base + (int) $credits->sin_base + $undocumentedReturns > 0;

        return ['ingresos_base' => $income, 'costo_ventas' => $cost, 'utilidad_bruta' => $incomplete ? null : round($income - $cost, 2), 'gastos_externos' => $expenses, 'utilidad_neta' => $incomplete ? null : round($income - $cost - $expenses, 2), 'lineas_sin_costo' => (int) $sales->sin_costo, 'lineas_sin_ingreso' => (int) $sales->sin_ingreso, 'ventas_sin_base' => (int) $headers->sin_base, 'devoluciones_sin_documentar' => $undocumentedReturns + (int) $credits->sin_base];
    }

    private function financialRows(string $since, string $until): Builder
    {
        $summary = $this->financialSummary($since, $until);
        $query = null;
        foreach ($summary as $name => $amount) {
            $row = DB::query()->selectRaw('? as concepto, ? as valor', [str_replace('_', ' ', $name), $amount]);
            if ($query === null) {
                $query = $row;
            } else {
                $query->unionAll($row);
            }
        }

        return DB::query()->fromSub($query, 'resultado');
    }

    private function inventory(string $type): Builder
    {
        $totals = $this->inventoryTotals();

        $warehouseNames = DB::table('existencias as e')->join('almacenes as a', 'a.id', '=', 'e.id_almacen')
            ->select('e.id_producto', 'a.nombre')->distinct()->orderBy('a.nombre');
        $warehouseAggregate = match (DB::connection()->getDriverName()) {
            'sqlite' => "GROUP_CONCAT(nombre, ', ')",
            'pgsql' => "STRING_AGG(nombre, ', ' ORDER BY nombre)",
            default => "GROUP_CONCAT(nombre ORDER BY nombre SEPARATOR ', ')",
        };
        $warehouses = DB::query()->fromSub($warehouseNames, 'warehouse_names')->select('id_producto')
            ->selectRaw("{$warehouseAggregate} as almacenes")->groupBy('id_producto');

        return DB::table('productos as p')->leftJoinSub($totals, 'i', 'i.id_producto', '=', 'p.id_producto')->leftJoinSub($warehouses, 'w', 'w.id_producto', '=', 'p.id_producto')->where('p.activo', 1)
            ->when($type === 'stock-bajo', fn ($query) => $query->whereRaw('COALESCE(i.stock, 0) <= p.stock_minimo'))
            ->select('p.nombre as producto', 'w.almacenes as almacen', 'p.stock_minimo as minimo', DB::raw('COALESCE(p.costo_promedio,p.precio_compra) as costo_actual'), 'p.precio_venta as precio_venta')
            ->selectRaw('COALESCE(i.stock, 0) as stock')->selectRaw('ROUND(COALESCE(i.stock, 0) * COALESCE(p.costo_promedio,p.precio_compra), 2) as valor_actual')->selectRaw('ROUND(COALESCE(i.stock, 0) * (p.precio_venta - COALESCE(p.costo_promedio,p.precio_compra)), 2) as ganancia_potencial')->orderBy('p.nombre');
    }

    private function inventoryTotals(): Builder
    {
        return DB::table('existencias')->select('id_producto')->selectRaw('SUM(stock) as stock')->groupBy('id_producto');
    }

    private function productSales(string $type, string $start, string $end): Builder
    {
        $returned = DB::table('detalles_cambio as dc')->join('cambios_ventas as cv', 'cv.id_cambio', '=', 'dc.id_cambio')->where('dc.tipo', 'devolucion')->where('cv.estado', 'completado')
            ->groupBy('dc.id_detalle_venta')->select('dc.id_detalle_venta')->selectRaw('SUM(dc.cantidad) as cantidad');
        $query = DB::table('detalle_ventas as d')->join('ventas as v', 'v.id_venta', '=', 'd.id_venta')->join('productos as p', 'p.id_producto', '=', 'd.id_producto')
            ->leftJoinSub($returned, 'r', fn ($join) => $join->on('r.id_detalle_venta', '=', 'd.id_detalle_venta'))
            ->whereBetween('v.fecha_venta', [$start, $end])->whereIn('v.estado', ['completada', 'parcialmente_devuelta'])->where('d.tipo_item', 'producto');
        if ($type === 'top-productos') {
            return $query->groupBy('p.id_producto', 'p.nombre')->select('p.nombre as producto')->selectRaw('SUM(d.cantidad - COALESCE(r.cantidad,0)) as unidades_netas')->orderBy('p.nombre')->limit(5);
        }

        return $query->select('v.fecha_venta as fecha', 'p.nombre as producto', 'v.moneda_codigo as moneda')->selectRaw('d.cantidad-COALESCE(r.cantidad,0) as unidades_netas')
            ->selectRaw('CASE WHEN d.importe_neto IS NULL OR d.costo_unitario_base IS NULL OR v.tipo_cambio_aplicado IS NULL THEN NULL ELSE ROUND((d.importe_neto*v.tipo_cambio_aplicado/d.cantidad-d.costo_unitario_base)*(d.cantidad-COALESCE(r.cantidad,0)),2) END as ganancia_base_documentada')->orderBy('p.nombre')->orderBy('v.fecha_venta');
    }
}
