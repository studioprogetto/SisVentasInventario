<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gastos_externos', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_turno')->nullable()->after('responsable');
            $table->string('periodicidad', 16)->default('unica')->after('estado');
            $table->date('siguiente_fecha')->nullable()->after('periodicidad');
            $table->unsignedBigInteger('gasto_recurrente_id')->nullable()->after('siguiente_fecha');
            $table->date('fecha_programada')->nullable()->after('gasto_recurrente_id');
            $table->foreign('id_turno')->references('id_turno')->on('turnos_caja')->nullOnDelete();
            $table->foreign('gasto_recurrente_id')->references('id')->on('gastos_externos')->nullOnDelete();
            $table->unique(['gasto_recurrente_id', 'fecha_programada'], 'gastos_recurrentes_fecha_unique');
            $table->index(['periodicidad', 'siguiente_fecha']);
        });
    }

    public function down(): void
    {
        Schema::table('gastos_externos', function (Blueprint $table): void {
            $table->dropUnique('gastos_recurrentes_fecha_unique');
            $table->dropIndex(['periodicidad', 'siguiente_fecha']);
            $table->dropForeign(['id_turno']);
            $table->dropForeign(['gasto_recurrente_id']);
            $table->dropColumn(['id_turno', 'periodicidad', 'siguiente_fecha', 'gasto_recurrente_id', 'fecha_programada']);
        });
    }
};
