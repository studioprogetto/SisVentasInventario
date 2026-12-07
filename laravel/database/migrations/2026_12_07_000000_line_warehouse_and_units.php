<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('detalle_compras', function (Blueprint $table): void {
            $table->integer('id_almacen')->nullable()->after('id_producto');
            $table->string('unidad_medida', 30)->default('unidad')->after('cantidad');
            $table->foreign('id_almacen')->references('id')->on('almacenes')->restrictOnDelete();
        });
        Schema::table('detalle_transferencias', function (Blueprint $table): void {
            $table->string('unidad_medida', 30)->default('unidad')->after('cantidad');
        });
        Schema::table('lotes_compra', function (Blueprint $table): void {
            $table->integer('almacen')->nullable()->after('producto');
            $table->foreign('almacen')->references('id')->on('almacenes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lotes_compra', function (Blueprint $table): void {
            $table->dropForeign(['almacen']);
            $table->dropColumn('almacen');
        });
        Schema::table('detalle_transferencias', fn (Blueprint $table) => $table->dropColumn('unidad_medida'));
        Schema::table('detalle_compras', function (Blueprint $table): void {
            $table->dropForeign(['id_almacen']);
            $table->dropColumn(['id_almacen', 'unidad_medida']);
        });
    }
};
