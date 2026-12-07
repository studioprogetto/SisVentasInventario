<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['gastos_ver', 'gastos_crear', 'gastos_editar', 'gastos_anular'] as $permission) {
            if (! DB::table('permisos')->where('nombre_permiso', $permission)->exists()) {
                DB::table('permisos')->insert(['nombre_permiso' => $permission]);
            }
        }
        // Null means the historical condition was not documented; never infer it.
        Schema::table('detalles_cambio', fn (Blueprint $t) => $t->boolean('reintegrado')->nullable());
    }

    public function down(): void
    {
        Schema::table('detalles_cambio', fn (Blueprint $t) => $t->dropColumn('reintegrado'));
    }
};
