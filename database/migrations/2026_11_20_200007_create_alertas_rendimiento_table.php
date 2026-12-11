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
            $table->foreignId('carga_academica_id')->constrained('cargas_academicas')->restrictOnDelete();
            $table->foreignId('corte_id')->constrained('cortes')->restrictOnDelete();
            $table->decimal('porcentaje_reprobados', 5, 2);
            $table->dateTime('fecha_alerta');
            $table->boolean('atendida')->default(false);
            $table->foreignId('atendida_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('atendida_at')->nullable();
            $table->timestamps();

            $table->unique(['carga_academica_id', 'corte_id'], 'uq_alertas_rendimiento_carga_corte');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE alertas_rendimiento ADD CONSTRAINT chk_alertas_porcentaje CHECK (porcentaje_reprobados >= 0 AND porcentaje_reprobados <= 100)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas_rendimiento');
    }
};
