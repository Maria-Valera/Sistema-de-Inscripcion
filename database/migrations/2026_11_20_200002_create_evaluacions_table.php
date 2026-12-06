<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluacions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carga_academica_id')->constrained('cargas_academicas')->restrictOnDelete();
            $table->foreignId('corte_id')->constrained('cortes')->restrictOnDelete();
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->date('fecha_evaluacion');
            $table->decimal('ponderacion', 5, 2);
            $table->boolean('activa')->default(true);
            $table->foreignId('creado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['carga_academica_id', 'corte_id'], 'idx_evaluacions_carga_corte');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE evaluacions ADD CONSTRAINT chk_evaluacions_ponderacion CHECK (ponderacion > 0 AND ponderacion <= 20)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluacions');
    }
};
