<?php
require __DIR__.'/../vendor/autoload.php'; $app=require __DIR__.'/../bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c=Illuminate\Support\Facades\DB::connection(); $c->statement('SET TRANSACTION READ ONLY');$c->beginTransaction();
try { $q=$c->table('ventas')->selectRaw('COUNT(*) total, SUM(moneda_codigo IS NULL) sin_codigo, SUM(id_moneda IS NULL) sin_id, SUM(total_base IS NULL) sin_base, SUM(tipo_cambio_aplicado IS NULL) sin_tipo_cambio')->first();echo json_encode($q).PHP_EOL;
foreach(['compras','tipo_cambio','ventas'] as $t) echo $t.' '.$c->table($t)->count().PHP_EOL;
echo 'compras_codigo_nulo '.$c->table('compras')->whereNull('moneda_codigo')->count().PHP_EOL;
echo 'compras_id_nulo '.$c->table('compras')->whereNull('id_moneda')->count().PHP_EOL;
} finally {$c->rollBack();}
