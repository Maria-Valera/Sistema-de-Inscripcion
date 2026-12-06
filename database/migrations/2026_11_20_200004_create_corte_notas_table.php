<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corte_notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carga_academica_id')->constrained('cargas_academicas')->restrictOnDelete();
            $table->foreignId('corte_id')->constrained('cortes')->restrictOnDelete();
            $table->foreignId('lapso_id')->constrained('lapsos')->restrictOnDelete();
            $table->foreignId('inscripcion_id')->constrained('inscripcions')->restrictOnDelete();
            $table->decimal('nota_corte', 5, 2);
            $table->timestamp('calculado_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['carga_academica_id', 'corte_id', 'inscripcion_id'],
                'uq_corte_notas_carga_corte_inscripcion'
            );
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE corte_notas ADD CONSTRAINT chk_corte_notas_rango CHECK (nota_corte >= 0 AND nota_corte <= 20)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('corte_notas');
    }
};
