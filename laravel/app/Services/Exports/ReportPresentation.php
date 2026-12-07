<?php

declare(strict_types=1);

namespace App\Services\Exports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ReportPresentation
{
    public static function logo(): string
    {
        $disk = Storage::disk('public');

        return $disk->exists('branding/logo.png') ? $disk->path('branding/logo.png') : public_path('img/logo.png');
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
        $field = match ($type) {
            'ventas' => 'pago',
            'compras', 'caja', 'saldos', 'devoluciones' => 'estado',
            'movimientos', 'movimientos-caja' => 'causa',
            'metodos-pago' => 'pago',
            'proveedores' => 'activo',
            'clientes' => 'sellos',
            'inventario', 'stock-bajo' => 'CASE WHEN stock <= 0 THEN \'Agotado\' WHEN stock <= minimo THEN \'En mínimo\' ELSE \'Sobre mínimo\' END',
            'top-productos' => 'nombre',
            'rentabilidad' => 'moneda',
        };
        $counts = DB::query()->fromSub(clone $query, 'detalle')->selectRaw("$field AS etiqueta, COUNT(*) AS registros")
            ->groupByRaw($field)->orderByDesc('registros')->orderBy('etiqueta')->limit(6)->get();
        if ($type === 'top-productos') {
            return (clone $query)->pluck('unidades_netas', 'nombre')->all();
        }

        return $counts->mapWithKeys(fn ($row) => [($type === 'proveedores' ? ($row->etiqueta ? 'Activos' : 'Inactivos') : ($row->etiqueta ?? 'Sin documentar')) => (int) $row->registros])->all();
    }
}
