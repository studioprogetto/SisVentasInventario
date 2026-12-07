<?php

declare(strict_types=1);

use App\Support\Database\SchemaOperationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }
        SchemaOperationGuard::assertAllowed();
        $pen = DB::table('tipo_moneda')->where(['codigo' => 'PEN', 'activo' => 1])->value('id');
        if (! $pen) {
            throw new RuntimeException('No se encontró la moneda principal PEN activa; no se modificaron operaciones.');
        }

        DB::transaction(function () use ($pen): void {
            DB::table('ventas')->whereNull('id_moneda')->whereNull('moneda_codigo')->whereNull('tipo_cambio_aplicado')->update([
                'id_moneda' => $pen,
                'moneda_codigo' => 'PEN',
                'tipo_cambio_aplicado' => '1.000000',
                'total_base' => DB::raw('COALESCE(total_base, total_venta)'),
                'saldo_utilizado' => DB::raw('COALESCE(saldo_utilizado, 0)'),
                'cobro_base' => DB::raw('COALESCE(cobro_base, total_venta - COALESCE(saldo_utilizado, 0))'),
            ]);

            DB::table('compras')->whereNull('id_moneda')->whereNull('moneda_codigo')->whereNull('tipo_cambio_aplicado')->update([
                'id_moneda' => $pen,
                'moneda_codigo' => 'PEN',
                'tipo_cambio_aplicado' => '1.000000',
            ]);

            if (Schema::hasTable('empresa_configuraciones')) {
                DB::table('empresa_configuraciones')->updateOrInsert(['clave' => 'operating_currency_id'], ['valor' => (string) $pen, 'updated_at' => now(), 'created_at' => now()]);
                DB::table('empresa_configuraciones')->updateOrInsert(['clave' => 'display_currency'], ['valor' => 'S/', 'updated_at' => now(), 'created_at' => now()]);
            }
        }, 3);
    }

    public function down(): void
    {
        // Historical currency assignments are intentionally irreversible: removing them
        // would make confirmed PEN sales and purchases ambiguous again.
    }
};
