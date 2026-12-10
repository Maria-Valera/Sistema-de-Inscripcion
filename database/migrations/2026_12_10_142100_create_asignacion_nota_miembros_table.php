<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asignacion_nota_miembros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calendario_academico_id')
                ->constrained('calendario_academico')
                ->restrictOnDelete();
            $table->foreignId('carga_academica_id')
                ->constrained('cargas_academicas')
                ->restrictOnDelete();
            $table->foreignId('inscripcion_id')
                ->constrained('inscripcions')
                ->restrictOnDelete();
            $table->timestamps();

            $table->unique(['inscripcion_id', 'calendario_academico_id'], 'uq_asignacion_grupo_estudiante_anio');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asignacion_nota_miembros');
    }
};
