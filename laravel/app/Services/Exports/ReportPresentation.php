<?php

declare(strict_types=1);

namespace App\Services\Exports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ReportPresentation
{
    private const FIELD_LABELS = [
        'id' => 'N.º', 'operacion' => 'Operación', 'fecha' => 'Fecha', 'cliente' => 'Cliente',
        'usuario' => 'Responsable', 'moneda' => 'Moneda', 'importe' => 'Importe (S/)', 'pago' => 'Método de pago',
        'metodo_pago' => 'Método de pago', 'estado' => 'Estado', 'compra' => 'Compra', 'recepcion' => 'Recepción',
        'producto' => 'Producto', 'nombre' => 'Nombre', 'cantidad' => 'Cantidad', 'defectuoso' => 'Defectuosos',
        'costo_unitario_PEN' => 'Costo unitario (S/)', 'costo_total_PEN' => 'Costo total (S/)',
        'minimo' => 'Stock mínimo', 'costo_actual' => 'Costo actual (S/)', 'precio_venta' => 'Precio de venta (S/)',
        'stock' => 'Stock actual', 'valor_actual' => 'Valor de inventario (S/)', 'ganancia_potencial' => 'Margen potencial (S/)',
        'movimiento' => 'Movimiento', 'almacen' => 'Almacén', 'causa' => 'Tipo de movimiento',
        'antes' => 'Stock anterior', 'despues' => 'Stock posterior', 'referencia' => 'Referencia',
        'operaciones' => 'Operaciones', 'saldo_utilizado' => 'Saldo aplicado (S/)', 'cobro_base' => 'Cobro (S/)',
        'concepto' => 'Concepto', 'valor' => 'Importe (S/)', 'categoria' => 'Categoría', 'responsable' => 'Responsable',
        'comprobante' => 'Comprobante', 'proveedor' => 'Proveedor', 'registro' => 'Registro', 'saldo' => 'Saldo (S/)',
        'telefono' => 'Teléfono', 'email' => 'Correo electrónico', 'compras' => 'Compras', 'sellos' => 'Sellos',
        'ruc' => 'RUC', 'activo' => 'Estado', 'turno' => 'Turno', 'apertura' => 'Apertura', 'cierre' => 'Cierre',
        'inicial' => 'Monto inicial (S/)', 'esperado' => 'Monto esperado (S/)', 'declarado' => 'Monto declarado (S/)',
        'diferencia' => 'Diferencia (S/)', 'descripcion' => 'Descripción', 'cambio' => 'Cambio',
        'venta_original' => 'Venta original', 'venta_nueva' => 'Venta nueva', 'tipo' => 'Tipo',
        'observacion' => 'Observación', 'unidades_netas' => 'Unidades netas',
        'ganancia_base_documentada' => 'Ganancia documentada (S/)', 'total_compra' => 'Total de compra (S/)',
        'nombre_cliente' => 'Cliente', 'nombre_proveedor' => 'Proveedor', 'documento' => 'Documento',
    ];

    public static function logo(): string
    {
        $disk = Storage::disk('public');

        return $disk->exists('branding/logo.png') ? $disk->path('branding/logo.png') : public_path('img/logo.png');
    }

    public static function fieldLabel(string $field): string
    {
        if ($field === 'numero') return 'N.º';

        return self::FIELD_LABELS[$field] ?? mb_convert_case(str_replace('_', ' ', $field), MB_CASE_TITLE, 'UTF-8');
    }

    /** Replace database keys with a presentation-only consecutive row number. */
    public static function numberedRecord(array $record, int $number): array
    {
        $visible = [];
        foreach ($record as $field => $value) {
            if (preg_match('/^(?:id(?:_|$)|operacion|venta|compra|recepcion|movimiento|turno|referencia|cambio|venta_original|venta_nueva|registro)$/iu', (string) $field)) {
                continue;
            }
            $visible[$field] = $value;
        }

        return ['numero' => $number] + $visible;
    }

    public static function isMoneyField(string $field): bool
    {
        $field = mb_strtolower($field);

        return in_array($field, ['importe', 'valor', 'saldo', 'inicial', 'esperado', 'declarado', 'diferencia', 'precio_venta', 'costo_actual', 'valor_actual', 'ganancia_potencial', 'ganancia_base_documentada', 'saldo_utilizado', 'cobro_base', 'total_compra'], true)
            || str_contains($field, '_pen')
            || str_contains($field, 'costo_');
    }

    /** Count filtered rows by one documented dimension without summing different currencies. */
    public static function distribution(Builder $query, string $type): array
    {
        if ($type === 'gastos') {
            return DB::query()->fromSub(clone $query, 'gasto')->select('categoria')->selectRaw('SUM(importe_PEN) as total')->groupBy('categoria')->orderByDesc('total')->pluck('total', 'categoria')->all();
        }
        if ($type === 'resultados') {
            return (clone $query)->whereNotNull('valor')->whereIn('concepto', ['ingresos base', 'costo ventas', 'utilidad bruta', 'gastos externos', 'utilidad neta'])->pluck('valor', 'concepto')->all();
        }
        if ($type === 'recepciones') {
            return DB::query()->fromSub(clone $query, 'lote')->selectRaw("CASE WHEN defectuoso=1 THEN 'Defectuoso' ELSE 'Conforme' END as condicion, SUM(costo_total_PEN) as total")->groupBy('defectuoso')->pluck('total', 'condicion')->all();
        }
        if ($type === 'top-productos') {
            return (clone $query)->pluck('unidades_netas', 'producto')->all();
        }
        $field = match ($type) {
            'ventas' => 'pago',
            'compras', 'caja', 'saldos' => 'estado',
            'movimientos', 'movimientos-caja' => 'causa',
            'metodos-pago' => 'pago',
            'proveedores' => 'activo',
            'clientes' => 'sellos',
            'inventario', 'stock-bajo' => 'CASE WHEN stock <= 0 THEN \'Agotado\' WHEN stock <= minimo THEN \'En mínimo\' ELSE \'Sobre mínimo\' END',
            'rentabilidad' => 'moneda',
            'devoluciones' => 'tipo',
        };
        $counts = DB::query()->fromSub(clone $query, 'detalle')->selectRaw("$field AS etiqueta, COUNT(*) AS registros")
            ->groupByRaw($field)->orderByDesc('registros')->orderBy('etiqueta')->limit(6)->get();
        return $counts->mapWithKeys(fn ($row) => [($type === 'proveedores' ? ($row->etiqueta ? 'Activos' : 'Inactivos') : ($row->etiqueta ?? 'Sin documentar')) => (int) $row->registros])->all();
    }
}
