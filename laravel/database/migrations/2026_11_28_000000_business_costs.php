<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $views = [];
        if (DB::getDriverName() === 'sqlite') {
            $views = DB::select("SELECT name, sql FROM sqlite_master WHERE type='view'");
            foreach ($views as $view) {
                DB::statement('DROP VIEW "'.str_replace('"', '""', $view->name).'"');
            }
        }
        Schema::table('productos', function (Blueprint $t) {
            $t->integer('producto_original_id')->nullable()->unique();
            $t->foreign('producto_original_id')->references('id_producto')->on('productos')->restrictOnDelete();
            $t->decimal('costo_promedio', 18, 6)->nullable();
            $t->decimal('margen_recuperacion', 7, 2)->default(0);
            $t->text('falla')->nullable();
        });
        Schema::create('identidades_producto', function (Blueprint $t) {
            $t->char('clave', 64)->primary();
            $t->integer('producto');
            $t->foreign('producto')->references('id_producto')->on('productos')->restrictOnDelete();
        });
        DB::table('productos')->orderBy('id_producto')->chunk(250, function ($rows) {
            foreach ($rows as $row) {
                foreach (['nombre', 'codigo_barra'] as $field) {
                    $normal = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $row->$field)));
                    if ($normal !== '') {
                        DB::table('identidades_producto')->insertOrIgnore(['clave' => hash('sha256', $field.':'.$normal), 'producto' => $row->id_producto]);
                    }
                }
            }
        });
        Schema::table('compras', function (Blueprint $t) {
            $t->string('estado', 32)->default('solicitada')->change();
            $t->date('fecha_estimada')->nullable();
            $t->text('observaciones')->nullable();
        });
        Schema::table('detalle_ventas', fn (Blueprint $t) => $t->decimal('costo_unitario_base', 18, 6)->nullable()->change());
        Schema::table('movimientos_inventario', fn (Blueprint $t) => $t->string('motivo', 255)->nullable());
        Schema::create('recepciones_compra', function (Blueprint $t) {
            $t->id();
            $t->integer('compra');
            $t->integer('usuario');
            $t->integer('almacen');
            $t->decimal('transporte', 14, 2);
            $t->decimal('transporte_base', 14, 2);
            $t->unsignedInteger('unidades');
            $t->text('observaciones')->nullable();
            $t->timestamp('fecha');
            $t->foreign('compra')->references('id_compra')->on('compras')->restrictOnDelete();
            $t->foreign('usuario')->references('id_usuario')->on('usuarios')->restrictOnDelete();
            $t->foreign('almacen')->references('id')->on('almacenes')->restrictOnDelete();
        });
        Schema::create('lotes_compra', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recepcion')->constrained('recepciones_compra')->restrictOnDelete();
            $t->integer('detalle_compra');
            $t->integer('producto');
            $t->unsignedInteger('cantidad');
            $t->boolean('defectuoso');
            $t->decimal('precio_original', 14, 2);
            $t->decimal('transporte_asignado', 14, 2);
            $t->decimal('transporte_unitario', 18, 6);
            $t->decimal('costo_total_base', 18, 2);
            $t->decimal('costo_unitario_base', 18, 6);
            $t->text('observaciones')->nullable();
            $t->foreign('detalle_compra')->references('id_detalle_compra')->on('detalle_compras')->restrictOnDelete();
            $t->foreign('producto')->references('id_producto')->on('productos')->restrictOnDelete();
        });
        Schema::create('categorias_gasto', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 100)->unique();
            $t->boolean('activo')->default(true);
        });
        Schema::create('gastos_externos', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 150);
            $t->foreignId('categoria')->constrained('categorias_gasto')->restrictOnDelete();
            $t->text('descripcion')->nullable();
            $t->decimal('importe', 14, 2);
            $t->date('fecha');
            $t->integer('responsable');
            $t->string('establecimiento', 150)->nullable();
            $t->string('metodo_pago', 30);
            $t->string('comprobante', 100)->nullable();
            $t->string('sustento')->nullable();
            $t->string('estado', 16)->default('activo');
            $t->integer('creado_por');
            $t->integer('modificado_por');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['estado', 'fecha']);
            foreach (['responsable', 'creado_por', 'modificado_por'] as $column) {
                $t->foreign($column)->references('id_usuario')->on('usuarios')->restrictOnDelete();
            }
        });
        foreach ($views as $view) {
            DB::statement($view->sql);
        }
    }

    public function down(): void
    {
        $views = [];
        if (DB::getDriverName() === 'sqlite') {
            $views = DB::select("SELECT name, sql FROM sqlite_master WHERE type='view'");
            foreach ($views as $view) {
                DB::statement('DROP VIEW "'.str_replace('"', '""', $view->name).'"');
            }
        }

        Schema::dropIfExists('gastos_externos');
        Schema::dropIfExists('categorias_gasto');
        Schema::dropIfExists('lotes_compra');
        Schema::dropIfExists('recepciones_compra');
        Schema::dropIfExists('identidades_producto');
        Schema::table('productos', function (Blueprint $t) {
            $t->dropForeign(['producto_original_id']);
            $t->dropUnique(['producto_original_id']);
            $t->dropColumn(['producto_original_id', 'costo_promedio', 'margen_recuperacion', 'falla']);
        });
        Schema::table('compras', fn (Blueprint $t) => $t->dropColumn(['fecha_estimada', 'observaciones']));
        Schema::table('movimientos_inventario', fn (Blueprint $t) => $t->dropColumn('motivo'));
        foreach ($views as $view) {
            DB::statement($view->sql);
        }
        // Keep the widened cost precision and status capacity to preserve recorded values.
    }
};
