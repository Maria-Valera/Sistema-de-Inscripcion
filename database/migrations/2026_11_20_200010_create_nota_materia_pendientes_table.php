<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nota_materia_pendientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscripcion_id')->constrained('inscripcions')->restrictOnDelete();
            $table->foreignId('area_formacion_id')->constrained('area_formacions')->restrictOnDelete();
            $table->foreignId('grado_origen_id')->nullable()->constrained('grados')->restrictOnDelete();
            $table->foreignId('carga_academica_id')->nullable()->constrained('cargas_academicas')->restrictOnDelete();
            $table->unsignedTinyInteger('momento'); // 1, 2, 3 o 4
            $table->unsignedTinyInteger('nota');    // entero 1..20 (no se suma ni promedia)
            $table->enum('estado', ['en_curso', 'aprobada', 'reprobada'])->default('en_curso');
            $table->string('observacion', 500)->nullable();
            $table->foreignId('cargado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cargado_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['inscripcion_id', 'area_formacion_id', 'momento'],
                'uq_nota_mat_pend_insc_area_momento'
            );
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE nota_materia_pendientes ADD CONSTRAINT chk_nota_mat_pend_rango CHECK (momento >= 1 AND momento <= 4 AND nota >= 1 AND nota <= 20)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_materia_pendientes');
    }
};
