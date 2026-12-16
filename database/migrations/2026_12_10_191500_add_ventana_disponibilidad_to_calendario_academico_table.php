<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendario_academico', function (Blueprint $table) {
            if (! Schema::hasColumn('calendario_academico', 'fecha_apertura_disponibilidad')) {
                $table->date('fecha_apertura_disponibilidad')->nullable()->after('fecha_confirmacion');
            }
            if (! Schema::hasColumn('calendario_academico', 'fecha_cierre_disponibilidad')) {
                $table->date('fecha_cierre_disponibilidad')->nullable()->after('fecha_apertura_disponibilidad');
            }
        });
    }

    public function down(): void
    {
        Schema::table('calendario_academico', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('calendario_academico', 'fecha_apertura_disponibilidad')) {
                $cols[] = 'fecha_apertura_disponibilidad';
            }
            if (Schema::hasColumn('calendario_academico', 'fecha_cierre_disponibilidad')) {
                $cols[] = 'fecha_cierre_disponibilidad';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
