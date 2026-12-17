<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('horario_laborals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anio_escolars')->restrictOnDelete();
            $table->foreignId('personal_id')->constrained('personal')->restrictOnDelete();
            $table->unsignedTinyInteger('dia');
            $table->unsignedTinyInteger('bloque');
            $table->string('turno', 20)->nullable();
            $table->string('responsabilidad', 150)->nullable();
            $table->timestamps();

            $table->unique(['anio_escolar_id', 'personal_id', 'dia', 'bloque'], 'uq_horario_laboral_anio_personal_dia_bloque');
            $table->index(['anio_escolar_id', 'dia', 'bloque'], 'idx_horario_laboral_anio_dia_bloque');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horario_laborals');
    }
};
