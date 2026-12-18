<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificacions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carga_academica_id')->constrained('cargas_academicas')->restrictOnDelete();
            $table->foreignId('lapso_id')->constrained('lapsos')->restrictOnDelete();
            $table->foreignId('inscripcion_id')->constrained('inscripcions')->restrictOnDelete();
            $table->decimal('nota_calculada', 5, 2)->nullable();
            $table->unsignedTinyInteger('nota')->nullable();
            $table->char('literal', 1)->nullable();
            // Nota: la columna exoneracion_id la agrega José en sus migraciones (2026_11_20_300000+).
            $table->unsignedTinyInteger('inasistencias')->default(0);
            $table->decimal('porcentaje_inasistencias', 5, 2)->nullable();
            $table->string('observacion', 500)->nullable();
            $table->foreignId('cargado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cargado_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['carga_academica_id', 'lapso_id', 'inscripcion_id'],
                'uq_calificacions_carga_lapso_inscripcion'
            );
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE calificacions ADD CONSTRAINT chk_calificacions_nota CHECK (nota IS NULL OR (nota >= 1 AND nota <= 20))'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('calificacions');
    }
};
