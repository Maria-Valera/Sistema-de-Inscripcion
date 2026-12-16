<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_horario', function (Blueprint $table) {
            $table->unsignedTinyInteger('bloque_fin_manana')->nullable()->after('numero_bloques');
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_horario', function (Blueprint $table) {
            $table->dropColumn('bloque_fin_manana');
        });
    }
};
