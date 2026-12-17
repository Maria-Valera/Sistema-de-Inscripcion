<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendario_academico', function (Blueprint $table) {
            if (! Schema::hasColumn('calendario_academico', 'fecha_apertura_oferta_grupos')) {
                $table->date('fecha_apertura_oferta_grupos')->nullable()->after('fecha_cierre_disponibilidad');
            }
            if (! Schema::hasColumn('calendario_academico', 'fecha_cierre_oferta_grupos')) {
                $table->date('fecha_cierre_oferta_grupos')->nullable()->after('fecha_apertura_oferta_grupos');
            }
            if (! Schema::hasColumn('calendario_academico', 'fecha_apertura_inscripcion_grupos')) {
                $table->date('fecha_apertura_inscripcion_grupos')->nullable()->after('fecha_cierre_oferta_grupos');
            }
            if (! Schema::hasColumn('calendario_academico', 'fecha_cierre_inscripcion_grupos')) {
                $table->date('fecha_cierre_inscripcion_grupos')->nullable()->after('fecha_apertura_inscripcion_grupos');
            }
        });
    }

    public function down(): void
    {
        Schema::table('calendario_academico', function (Blueprint $table) {
            $cols = array_values(array_filter([
                'fecha_apertura_oferta_grupos',
                'fecha_cierre_oferta_grupos',
                'fecha_apertura_inscripcion_grupos',
                'fecha_cierre_inscripcion_grupos',
            ], fn (string $col) => Schema::hasColumn('calendario_academico', $col)));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
