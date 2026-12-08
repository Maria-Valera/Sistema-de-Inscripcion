<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('docente_guias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calendario_academico_id')
                ->constrained('calendario_academico')
                ->cascadeOnDelete();
            $table->foreignId('seccion_id')
                ->constrained('seccions')
                ->cascadeOnDelete();
            $table->foreignId('docente_id')
                ->constrained('docentes')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['calendario_academico_id', 'seccion_id'], 'docente_guias_calendario_seccion_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('docente_guias');
    }
};
