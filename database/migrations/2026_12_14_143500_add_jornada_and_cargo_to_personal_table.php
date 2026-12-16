<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personal', function (Blueprint $table) {
            $table->enum('tipo_jornada', ['completa', 'parcial', 'rotativa'])
                ->default('completa')
                ->after('tipo');
            $table->unsignedTinyInteger('bloques_por_dia')
                ->nullable()
                ->after('tipo_jornada');
            $table->string('cargo', 100)
                ->nullable()
                ->after('bloques_por_dia');
        });
    }

    public function down(): void
    {
        Schema::table('personal', function (Blueprint $table) {
            $table->dropColumn(['tipo_jornada', 'bloques_por_dia', 'cargo']);
        });
    }
};
