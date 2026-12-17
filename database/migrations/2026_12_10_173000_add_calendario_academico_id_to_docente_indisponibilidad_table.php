<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('docente_indisponibilidad', function (Blueprint $table) {
            if (! Schema::hasColumn('docente_indisponibilidad', 'calendario_academico_id')) {
                $table->foreignId('calendario_academico_id')
                    ->nullable()
                    ->after('anio_escolar_id')
                    ->constrained('calendario_academico')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('docente_indisponibilidad', function (Blueprint $table) {
            if (Schema::hasColumn('docente_indisponibilidad', 'calendario_academico_id')) {
                $table->dropForeign(['calendario_academico_id']);
                $table->dropColumn('calendario_academico_id');
            }
        });
    }
};
