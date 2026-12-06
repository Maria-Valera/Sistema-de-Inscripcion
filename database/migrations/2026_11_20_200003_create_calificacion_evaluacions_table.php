<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificacion_evaluacions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluacion_id')->constrained('evaluacions')->restrictOnDelete();
            $table->foreignId('inscripcion_id')->constrained('inscripcions')->restrictOnDelete();
            $table->decimal('nota', 4, 2);
            $table->string('observacion', 500)->nullable();
            $table->foreignId('cargado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cargado_at')->nullable();
            $table->timestamps();

            $table->unique(['evaluacion_id', 'inscripcion_id'], 'uq_calif_eval_evaluacion_inscripcion');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE calificacion_evaluacions ADD CONSTRAINT chk_calif_eval_nota CHECK (nota >= 0 AND nota <= 20)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('calificacion_evaluacions');
    }
};
