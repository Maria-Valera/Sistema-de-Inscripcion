<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promocion_anuals', function (Blueprint $table) {
            if (! Schema::hasColumn('promocion_anuals', 'anio_destino_id')) {
                $table->foreignId('anio_destino_id')
                    ->nullable()
                    ->after('grado_destino_id')
                    ->constrained('anio_escolars')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('promocion_anuals', 'seccion_destino_id')) {
                $table->foreignId('seccion_destino_id')
                    ->nullable()
                    ->after('anio_destino_id')
                    ->constrained('seccions')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('promocion_anuals', 'inscripcion_destino_id')) {
                $table->foreignId('inscripcion_destino_id')
                    ->nullable()
                    ->after('seccion_destino_id')
                    ->constrained('inscripcions')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('promocion_anuals', 'promovido_al_siguiente_anio_at')) {
                $table->timestamp('promovido_al_siguiente_anio_at')
                    ->nullable()
                    ->after('procesado_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('promocion_anuals', function (Blueprint $table) {
            foreach (['inscripcion_destino_id', 'seccion_destino_id', 'anio_destino_id'] as $fk) {
                if (Schema::hasColumn('promocion_anuals', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            if (Schema::hasColumn('promocion_anuals', 'promovido_al_siguiente_anio_at')) {
                $table->dropColumn('promovido_al_siguiente_anio_at');
            }
        });
    }
};
