<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carga_lapsos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carga_academica_id')->constrained('cargas_academicas')->restrictOnDelete();
            $table->foreignId('lapso_id')->constrained('lapsos')->restrictOnDelete();
            $table->enum('estado', ['planificacion', 'en_carga', 'entregada', 'cerrada'])->default('planificacion');
            $table->unsignedSmallInteger('clases_impartidas')->nullable();
            $table->timestamp('entregada_at')->nullable();
            $table->foreignId('cerrada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cerrada_at')->nullable();
            $table->timestamps();

            $table->unique(['carga_academica_id', 'lapso_id'], 'uq_carga_lapsos_carga_lapso');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carga_lapsos');
    }
};
