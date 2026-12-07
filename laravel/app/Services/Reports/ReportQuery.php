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

    public function operationalSummary(string $since, string $until): array
    {
        $start = $since.' 00:00:00';
        $end = $until.' 23:59:59';
        $stockTotals = DB::table('existencias')->select('id_producto')->selectRaw('SUM(stock) as stock')->groupBy('id_producto');
        $inventory = DB::table('productos as p')->leftJoinSub($stockTotals, 'i', 'i.id_producto', '=', 'p.id_producto')->where('p.activo', true);
        $lowStock = (clone $inventory)->whereRaw('COALESCE(i.stock, 0) <= p.stock_minimo');
        $inventoryHealth = (clone $inventory)->selectRaw('COUNT(*) as total, SUM(CASE WHEN COALESCE(i.stock, 0) <= 0 THEN 1 ELSE 0 END) as agotados, SUM(CASE WHEN COALESCE(i.stock, 0) > 0 AND COALESCE(i.stock, 0) <= p.stock_minimo THEN 1 ELSE 0 END) as reposicion, SUM(CASE WHEN COALESCE(i.stock, 0) > p.stock_minimo THEN 1 ELSE 0 END) as suficiente')->first();
        $latestSales = DB::table('ventas as v')
            ->leftJoin('clientes as c', 'c.id_cliente', '=', 'v.id_cliente')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->whereBetween('v.fecha_venta', [$start, $end])
            ->select('v.id_venta as id_venta', 'v.fecha_venta as fecha_venta', DB::raw('COALESCE(c.nombre_cliente, "Venta sin cliente") as cliente'), 'v.total_venta as total_venta', 'v.estado', 'v.moneda_codigo', 'v.id_usuario', 'u.nombre_completo as usuario')
            ->orderByDesc('v.fecha_venta')->orderByDesc('v.id_venta')
            ->paginate(config('business.pagination'), ['*'], 'ventas')->withQueryString();

        $operations = [
            'transferencias' => DB::table('movimientos_inventario')->whereBetween('fecha', [$start, $end])->where('tipo_movimiento', 'transferencia_salida')->count() + DB::table('movimientos_inventario')->whereBetween('fecha', [$start, $end])->where('tipo_movimiento', 'transferencia_entrada')->count(),
        ];

        return [
            'inventory_health' => $inventoryHealth,
            'low_stock' => (clone $lowStock)->count(),
            'inventory_alerts' => (clone $lowStock)->select('p.id_producto', 'p.nombre', 'p.stock_minimo')->selectRaw('COALESCE(i.stock, 0) as stock')->orderBy('stock')->limit(5)->get(),
            'latest_sales' => $latestSales,
            'operations' => $operations,
        ];
    }

    public function build(string $type, string $since, string $until): Builder
    {
        $start = $since.' 00:00:00';
        $end = $until.' 23:59:59';
        $sales = DB::table('ventas as v')->whereBetween('v.fecha_venta', [$start, $end]);

        return match ($type) {
            'gastos' => DB::table('gastos_externos as g')->join('categorias_gasto as c', 'c.id', '=', 'g.categoria')->join('usuarios as u', 'u.id_usuario', '=', 'g.responsable')->whereBetween('g.fecha', [$since, $until])->where('g.estado', 'activo')->select('g.id', 'g.fecha', 'g.nombre', 'c.nombre as categoria', 'g.importe as importe_PEN', 'g.metodo_pago', 'u.nombre_completo as responsable', 'g.comprobante')->orderByDesc('g.fecha'),
            'resultados' => $this->financialRows($since, $until),
            'recepciones' => DB::table('lotes_compra as l')->join('recepciones_compra as r', 'r.id', '=', 'l.recepcion')->join('productos as p', 'p.id_producto', '=', 'l.producto')->whereBetween('r.fecha', [$start, $end])->select('r.compra', 'r.id as recepcion', 'r.fecha', 'p.nombre as producto', 'l.cantidad', 'l.defectuoso', 'l.costo_unitario_base as costo_unitario_PEN', 'l.costo_total_base as costo_total_PEN')->orderByDesc('r.id'),
            'ventas' => $sales->leftJoin('clientes as c', 'v.id_cliente', '=', 'c.id_cliente')->leftJoin('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
                ->select('v.id_venta as operacion', 'v.fecha_venta as fecha', 'c.nombre_cliente as cliente', 'u.nombre_completo as usuario', DB::raw("COALESCE(v.moneda_codigo, CASE WHEN v.id_moneda IS NULL AND v.tipo_cambio_aplicado IS NULL THEN 'PEN' ELSE 'Sin documentar' END) as moneda"), 'v.total_venta as importe', 'v.metodo_pago as pago', 'v.estado')->orderByDesc('v.id_venta'),
            'compras' => DB::table('compras as c')->leftJoin('proveedores as p', 'p.id_proveedor', '=', 'c.id_proveedor')->whereBetween('c.fecha_compra', [$start, $end])->select('c.id_compra as operacion', 'c.fecha_compra as fecha', 'p.nombre_proveedor as proveedor', 'c.moneda_codigo as moneda', 'c.total_compra as importe', 'c.estado')->orderByDesc('c.id_compra'),
            'inventario', 'stock-bajo' => $this->inventory($type),
            'movimientos' => DB::table('movimientos_inventario as m')->join('productos as p', 'm.id_producto', '=', 'p.id_producto')->whereBetween('m.fecha', [$start, $end])->select('m.id_movimiento as movimiento', 'm.fecha', 'p.nombre as producto', 'm.id_almacen as almacen', 'm.tipo_movimiento as causa', 'm.cantidad', 'm.stock_anterior as antes', 'm.stock_nuevo as despues', 'm.id_usuario as usuario', 'm.referencia_id as referencia')->orderByDesc('m.id_movimiento'),
            'metodos-pago' => $sales->groupBy('v.moneda_codigo', 'v.metodo_pago')->select('v.moneda_codigo as moneda', 'v.metodo_pago as pago')->selectRaw('COUNT(*) as operaciones, SUM(v.total_venta) as importe, SUM(v.saldo_utilizado) as saldo_utilizado, SUM(v.cobro_base) as cobro_base')->orderBy('v.metodo_pago'),
            'clientes' => DB::table('clientes')->select('id_cliente as cliente', 'nombre_cliente as nombre', 'documento_identidad as documento', 'telefono', 'email', 'total_compras as compras', 'sellos')->orderBy('nombre_cliente'),
            'proveedores' => DB::table('proveedores')->select('id_proveedor as proveedor', 'nombre_proveedor as nombre', 'ruc', 'telefono', 'email', 'activo')->orderBy('nombre_proveedor'),
            'caja' => DB::table('turnos_caja')->whereBetween('fecha_apertura', [$start, $end])->select('id_turno as turno', 'id_usuario as usuario', 'fecha_apertura as apertura', 'fecha_cierre as cierre', 'monto_inicial as inicial', 'monto_final_sistema as esperado', 'monto_final_real as declarado', 'diferencia', 'estado')->orderByDesc('id_turno'),
            'saldos' => DB::table('saldos_clientes as s')->leftJoin('clientes as c', 'c.id_cliente', '=', 's.id_cliente')->leftJoin('tipo_moneda as m', 'm.id', '=', 's.id_moneda')->select('s.id_saldo as registro', 'c.nombre_cliente as cliente', 's.saldo', 's.estado', 'm.codigo as moneda', 's.fecha_actualizacion as fecha')->orderBy('s.id_saldo'),
            'movimientos-caja' => DB::table('movimientos_caja')->whereBetween('fecha', [$start, $end])->select('id_movimiento_caja as movimiento', 'id_turno as turno', 'id_usuario as usuario', 'tipo_movimiento as causa', 'monto as importe', 'descripcion', 'fecha')->orderByDesc('id_movimiento_caja'),
            'devoluciones' => DB::table('cambios_ventas')->whereBetween('fecha_cambio', [$start, $end])->select('id_cambio as cambio', 'id_venta_original as venta_original', 'id_venta_nueva as venta_nueva', 'id_usuario as usuario', 'tipo', 'monto_saldo as importe', 'estado', 'observacion', 'fecha_cambio as fecha')->orderByDesc('id_cambio'),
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
            'ventas' => (array) DB::table('ventas')->whereBetween('fecha_venta', [$start, $end])->whereIn('estado', ['completada', 'parcialmente_devuelta'])->selectRaw('COALESCE(SUM(total_venta), 0) as ingresos, COUNT(*) as ventas')->first(),
            'compras' => (array) DB::table('compras')->whereBetween('fecha_compra', [$start, $end])->selectRaw('COALESCE(SUM(total_compra), 0) as total_compras, COUNT(*) as ordenes')->first(),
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

        return DB::table('productos as p')->leftJoinSub($totals, 'i', 'i.id_producto', '=', 'p.id_producto')->where('p.activo', 1)
            ->when($type === 'stock-bajo', fn ($query) => $query->whereRaw('COALESCE(i.stock, 0) <= p.stock_minimo'))
            ->select('p.id_producto as producto', 'p.nombre', 'p.stock_minimo as minimo', DB::raw('COALESCE(p.costo_promedio,p.precio_compra) as costo_actual'), 'p.precio_venta as precio_venta')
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
            return $query->groupBy('p.id_producto', 'p.nombre')->select('p.id_producto as producto', 'p.nombre')->selectRaw('SUM(d.cantidad - COALESCE(r.cantidad,0)) as unidades_netas')->orderByDesc('unidades_netas')->limit(5);
        }

        return $query->select('v.id_venta as venta', 'p.nombre as producto', 'v.moneda_codigo as moneda')->selectRaw('d.cantidad-COALESCE(r.cantidad,0) as unidades_netas')
            ->selectRaw('CASE WHEN d.importe_neto IS NULL OR d.costo_unitario_base IS NULL OR v.tipo_cambio_aplicado IS NULL THEN NULL ELSE ROUND((d.importe_neto*v.tipo_cambio_aplicado/d.cantidad-d.costo_unitario_base)*(d.cantidad-COALESCE(r.cantidad,0)),2) END as ganancia_base_documentada')->orderByDesc('v.id_venta');
    }
}
