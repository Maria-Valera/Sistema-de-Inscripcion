<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reparacions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anio_escolars')->restrictOnDelete();
            $table->foreignId('inscripcion_id')->constrained('inscripcions')->restrictOnDelete();
            $table->foreignId('area_formacion_id')->constrained('area_formacions')->restrictOnDelete();
            $table->unsignedTinyInteger('nota_definitiva_previa')->nullable();
            $table->string('literal_previo', 5)->nullable();
            $table->boolean('es_cualitativa')->default(false);
            $table->unsignedTinyInteger('nota_reparacion')->nullable();
            $table->string('literal_reparacion', 5)->nullable();
            $table->string('estado', 20)->default('convocado'); // convocado, aprobada, reprobada, no_presento
            $table->date('fecha_evaluacion')->nullable();
            $table->string('observacion', 500)->nullable();
            $table->foreignId('registrado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('registrado_at')->nullable();
            $table->timestamps();

            $table->unique(['inscripcion_id', 'area_formacion_id'], 'uq_reparacion_inscripcion_area');
            $table->index(['anio_escolar_id', 'estado'], 'idx_reparacion_anio_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reparacions');
    }
};
