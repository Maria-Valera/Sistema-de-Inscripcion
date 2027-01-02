<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proceso_cierre_lapsos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapso_id')->constrained('lapsos')->cascadeOnDelete();
            $table->string('estado', 20)->default('pendiente'); // pendiente, en_proceso, completado, fallido
            $table->unsignedInteger('total_tandas')->default(0);
            $table->unsignedInteger('tandas_procesadas')->default(0);
            $table->unsignedInteger('total_cargas')->default(0);
            $table->unsignedInteger('cargas_procesadas')->default(0);
            $table->unsignedInteger('total_calificaciones')->default(0);
            $table->unsignedInteger('total_notas_oficiales')->default(0);
            $table->decimal('porcentaje', 5, 2)->default(0.00);
            $table->string('mensaje_actual', 255)->nullable();
            $table->json('docentes_pendientes_json')->nullable();
            $table->foreignId('iniciado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('iniciado_at')->nullable();
            $table->timestamp('finalizado_at')->nullable();
            $table->text('error_detalle')->nullable();
            $table->timestamps();

            $table->index(['lapso_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proceso_cierre_lapsos');
    }
};
