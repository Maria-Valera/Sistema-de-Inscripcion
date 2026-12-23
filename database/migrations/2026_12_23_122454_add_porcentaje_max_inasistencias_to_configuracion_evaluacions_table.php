<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_evaluacions', function (Blueprint $table) {
            if (! Schema::hasColumn('configuracion_evaluacions', 'porcentaje_max_inasistencias')) {
                $table->decimal('porcentaje_max_inasistencias', 5, 2)
                    ->default(70.00)
                    ->after('porcentaje_alerta_reprobados');
            }
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_evaluacions', function (Blueprint $table) {
            if (Schema::hasColumn('configuracion_evaluacions', 'porcentaje_max_inasistencias')) {
                $table->dropColumn('porcentaje_max_inasistencias');
            }
        });
    }
};
