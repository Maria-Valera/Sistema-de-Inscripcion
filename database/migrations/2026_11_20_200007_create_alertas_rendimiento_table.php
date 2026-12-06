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
            $table->foreignId('evaluacion_id')
                ->unique('uq_alertas_rendimiento_evaluacion')
                ->constrained('evaluacions')
                ->restrictOnDelete();
            $table->decimal('porcentaje_reprobados', 5, 2);
            $table->dateTime('fecha_alerta');
            $table->boolean('atendida')->default(false);
            $table->foreignId('atendida_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('atendida_at')->nullable();
            $table->timestamps();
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
