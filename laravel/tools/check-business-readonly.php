<?php

use App\Services\Dashboard\DashboardQuery;
use App\Services\Products\ProductIdentity;
use App\Services\Queries\PosQuery;
use App\Services\Reports\ReportQuery;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;


// Read-only integration verification against the configured installation.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
    DB::statement('SET TRANSACTION READ ONLY');
}
DB::beginTransaction();
try {
    $since = today()->startOfMonth()->toDateString();
    $until = today()->toDateString();
    $summary = app(DashboardQuery::class)->summary($since, $until);
    $report = app(ReportQuery::class);
    $rows = [];
    foreach (array_keys(ReportQuery::TYPES) as $type) {
        $rows[$type] = $report->build($type, $since, $until)->limit(12)->get()->count();
    }
    $names = [];
    foreach (DB::table('productos')->select('nombre')->cursor() as $product) {
        $name = ProductIdentity::normalize($product->nombre);
        $names[$name] = ($names[$name] ?? 0) + 1;
    }
    $data = [
        'migraciones_negocio' => DB::table('migrations')->where('migration', 'like', '2026_11_28_%')->pluck('migration')->all(),
        'periodo' => [$since, $until], 'dashboard_tarjetas' => count($summary['cards']),
        'reportes_consultados' => $rows, 'resultados' => $report->financialSummary($since, $until),
        'catalogo_pos' => app(PosQuery::class)->items([])['total'],
        'productos_sin_existencias' => DB::table('productos as p')->whereNotExists(fn ($q) => $q->selectRaw('1')->from('existencias as e')->whereColumn('e.id_producto', 'p.id_producto'))->count(),
        'cache_stock_distinto' => DB::table('productos as p')->whereRaw('p.stock <> (SELECT COALESCE(SUM(e.stock),0) FROM existencias e WHERE e.id_producto=p.id_producto)')->count(),
        'nombres_repetidos' => count(array_filter($names, fn ($n) => $n > 1)),
    ];
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
} finally {
    DB::rollBack();
}

