<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('persona_id')->constrained('personas')->restrictOnDelete();
            $table->enum('tipo', ['administrativo', 'obrero']);
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->unique(['persona_id', 'tipo'], 'uq_personal_persona_tipo');
            $table->index('tipo', 'idx_personal_tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal');
    }
};
