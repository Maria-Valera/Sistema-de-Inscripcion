<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nota_lapso_historials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nota_lapso_id')->constrained('nota_lapsos')->restrictOnDelete();
            $table->unsignedTinyInteger('nota_anterior')->nullable();
            $table->unsignedTinyInteger('nota_nueva');
            $table->enum('origen_nuevo', ['docente', 'ajustada']);
            $table->string('motivo', 500)->nullable();
            // Sin FK aún: solicitud_correccions la crea José en 2026_11_20_300000+
            $table->unsignedBigInteger('solicitud_correccion_id')->nullable()->index();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_lapso_historials');
    }
};
