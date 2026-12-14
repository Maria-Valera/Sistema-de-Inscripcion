<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nota_lapsos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscripcion_id')->constrained('inscripcions')->restrictOnDelete();
            $table->foreignId('area_formacion_id')->constrained('area_formacions')->restrictOnDelete();
            $table->foreignId('lapso_id')->constrained('lapsos')->restrictOnDelete();
            $table->foreignId('calificacion_id')->nullable()->constrained('calificacions')->restrictOnDelete();
            $table->unsignedTinyInteger('inasistencias')->default(0);
            $table->decimal('porcentaje_inasistencias', 5, 2)->nullable();
            $table->unsignedTinyInteger('nota_lapso');
            $table->unsignedTinyInteger('nota_definitiva');
            $table->boolean('aprobada')->default(false);
            $table->text('observacion_cualitativa')->nullable();
            $table->enum('origen', ['docente', 'ajustada'])->default('docente');
            $table->enum('estado', ['borrador', 'definitiva'])->default('borrador');
            $table->string('justificacion_ajuste', 500)->nullable();
            $table->foreignId('cargado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('registrada_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['inscripcion_id', 'area_formacion_id', 'lapso_id'],
                'uq_nota_lapsos_inscripcion_area_lapso'
            );
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE nota_lapsos ADD CONSTRAINT chk_nota_lapsos_rango CHECK (nota_lapso >= 1 AND nota_lapso <= 20 AND nota_definitiva >= 1 AND nota_definitiva <= 20)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_lapsos');
    }
};
