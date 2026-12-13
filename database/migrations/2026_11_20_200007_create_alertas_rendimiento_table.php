<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertas_rendimiento', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo', ['seccion_corte', 'estudiante_cortes'])->default('seccion_corte');
            $table->foreignId('carga_academica_id')->constrained('cargas_academicas')->restrictOnDelete();
            $table->foreignId('lapso_id')->constrained('lapsos')->restrictOnDelete();
            $table->foreignId('corte_id')->nullable()->constrained('cortes')->restrictOnDelete();
            $table->foreignId('inscripcion_id')->nullable()->constrained('inscripcions')->restrictOnDelete();
            $table->decimal('porcentaje_reprobados', 5, 2)->nullable();
            $table->unsignedTinyInteger('cortes_reprobados')->nullable();
            $table->string('detalle', 255)->nullable();
            $table->dateTime('fecha_alerta');
            $table->timestamps();

            $table->unique(
                ['tipo', 'carga_academica_id', 'corte_id'],
                'uq_alertas_seccion_corte'
            );
            $table->unique(
                ['tipo', 'carga_academica_id', 'lapso_id', 'inscripcion_id'],
                'uq_alertas_estudiante_cortes'
            );
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE alertas_rendimiento ADD CONSTRAINT chk_alertas_porcentaje CHECK (porcentaje_reprobados IS NULL OR (porcentaje_reprobados >= 0 AND porcentaje_reprobados <= 100))'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas_rendimiento');
    }
};
