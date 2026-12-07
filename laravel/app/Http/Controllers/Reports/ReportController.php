<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Exports\PdfReport;
use App\Services\Exports\ReportPresentation;
use App\Services\Exports\TabularExport;
use App\Services\Reports\ReportQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ReportController extends Controller
{
    public function index(Request $request, ReportQuery $reports): mixed
    {
        abort_if(auth()->user()->isMultifunctional(), 403);
        $filters = $request->validate(['desde'=>'nullable|date_format:Y-m-d','hasta'=>'nullable|date_format:Y-m-d|after_or_equal:desde']);
        $dates = ['desde'=>$filters['desde'] ?? today()->startOfMonth()->toDateString(),'hasta'=>$filters['hasta'] ?? today()->toDateString()];
        $types = collect(ReportQuery::TYPES)
            ->filter(fn (array $definition) => $request->user()->can($definition[1]))
            ->all();

        return view('reports.index', ['types' => $types, 'typeCount' => count($types), 'reportDates' => $dates,
            'summary'=>$reports->operationalSummary()]);
    }

    public function show(Request $request, ReportQuery $reports, TabularExport $excel, PdfReport $pdf, string $type): mixed
    {
        abort_if(auth()->user()->isMultifunctional(), 403);
        abort_unless(isset(ReportQuery::TYPES[$type]), 404);
        [$title, $permission] = ReportQuery::TYPES[$type];
        Gate::authorize($permission);
        $data = $request->validate(['desde' => ['nullable', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'], 'formato' => ['nullable', 'in:csv,xlsx,pdf']]);
        $since = $data['desde'] ?? today()->startOfMonth()->toDateString();
        $until = $data['hasta'] ?? today()->toDateString();
        $query = $reports->build($type, $since, $until);
        if (in_array($data['formato'] ?? '', ['pdf', 'xlsx'], true)) {
            $distribution = ReportPresentation::distribution($query, $type);
            $caption = $type === 'top-productos' ? 'Unidades netas por producto' : 'Distribución de registros · principales grupos';
            if(in_array($type,['gastos','resultados','recepciones'])) $caption='Importes documentados en PEN';
            $period = in_array($type, ['inventario','stock-bajo','clientes','proveedores','saldos'], true)
                ? 'Estado actual al '.today()->format('d/m/Y') : $since.' — '.$until;
        }
        if (($data['formato'] ?? '') === 'xlsx') {
            return response()->download($excel->workbook($query->cursor(), $title, $period, $caption, $distribution), $type.'.xlsx')->deleteFileAfterSend();
        }
        if (($data['formato'] ?? '') === 'pdf') {
            return response($pdf->render($title, $query->cursor(), $period, $caption, $distribution), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$type.'.pdf"']);
        }
        if (($data['formato'] ?? '') === 'csv') {
            return response()->streamDownload(function () use ($query): void {
                $file = fopen('php://output', 'w');
                fwrite($file, "\xEF\xBB\xBF");
                $header = false;
                $number = 0;
                foreach ($query->cursor() as $record) {
                    $row = ReportPresentation::numberedRecord((array) $record, ++$number);
                    if (! $header) {
                        fputcsv($file, array_keys($row), ',', '"', '');
                        $header = true;
                    }
                    fputcsv($file, array_map(fn ($value) => preg_match('/^[=+@\-]/', (string) $value) ? "'".$value : $value, array_values($row)), ',', '"', '');
                }
                fclose($file);
            }, $type.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $distribution = ReportPresentation::distribution(clone $query, $type);
        $visualization = [
            'type' => match ($type) {
                'resultados', 'gastos', 'top-productos', 'movimientos', 'movimientos-caja', 'stock-bajo', 'clientes', 'rentabilidad' => 'bar',
                'recepciones', 'inventario', 'proveedores', 'compras', 'saldos', 'caja', 'devoluciones' => 'doughnut',
                default => 'polarArea',
            },
            'palette' => match (true) {
                in_array($type, ['inventario', 'stock-bajo', 'movimientos', 'recepciones'], true) => ['#0f9f85', '#f2a93b', '#e45462', '#4294e8', '#7356d8', '#37b7c7'],
                in_array($type, ['ventas', 'compras', 'top-productos'], true) => ['#496ef5', '#1ca98a', '#f39c38', '#8c63e6', '#ef5c80', '#29a9cb'],
                in_array($type, ['gastos', 'resultados', 'rentabilidad', 'caja', 'movimientos-caja'], true) => ['#ed9b2f', '#1aa989', '#ed5d66', '#4f77ed', '#8a5ad2', '#35a9c1'],
                default => ['#815de8', '#28a88f', '#ed9a34', '#df5a80', '#4e7eed', '#37adc4'],
            },
            'label' => match ($type) {
                'gastos' => 'Importe por categoría (PEN)',
                'resultados' => 'Importe documentado (PEN)',
                'top-productos' => 'Unidades vendidas',
                'ventas', 'compras', 'metodos-pago', 'movimientos', 'movimientos-caja', 'clientes', 'proveedores', 'saldos', 'caja', 'devoluciones' => 'Registros',
                'recepciones' => 'Costo de recepción (PEN)',
                default => 'Productos',
            },
            'title' => match ($type) {
                'gastos' => 'Gastos por categoría',
                'resultados' => 'Ingresos, costos y resultado',
                'recepciones' => 'Recepciones conformes y defectuosas',
                'ventas' => 'Ventas por medio de pago',
                'compras' => 'Órdenes por estado',
                'inventario', 'stock-bajo' => 'Productos según nivel de existencias',
                'movimientos' => 'Movimientos por tipo',
                'top-productos' => 'Unidades por producto',
                'rentabilidad' => 'Registros por moneda',
                'metodos-pago' => 'Operaciones por medio de pago',
                'clientes' => 'Clientes por sellos registrados',
                'proveedores' => 'Proveedores activos e inactivos',
                'caja', 'saldos' => 'Registros por estado',
                'movimientos-caja' => 'Movimientos por tipo',
                default => 'Cambios y devoluciones por tipo',
            },
            'data' => $distribution,
        ];

        return view('reports.show', [
            'title' => $title, 'type' => $type, 'since' => $since, 'until' => $until,
            'summary' => $reports->summary($type, $since, $until),
            'inventoryAlerts' => $type === 'stock-bajo'
                ? (clone $query)->reorder()->orderByRaw('COALESCE(i.stock, 0) ASC')->limit(5)->get()
                : collect(),
            'visualization' => $visualization,
            'rows' => $query->paginate(config('business.pagination'))->withQueryString(),
        ]);
    }
}
