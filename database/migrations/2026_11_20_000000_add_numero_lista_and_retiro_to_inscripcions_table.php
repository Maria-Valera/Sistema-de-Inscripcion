<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscripcions', function (Blueprint $table) {
            $table->unsignedSmallInteger('numero_lista')->nullable()->after('seccion_id');
            $table->date('fecha_retiro')->nullable()->after('status');
            $table->string('motivo_retiro')->nullable()->after('fecha_retiro');

            $table->unique(['seccion_id', 'numero_lista'], 'inscripcions_seccion_numero_lista_unique');
        });
    }

    public function down(): void
    {
        Schema::table('inscripcions', function (Blueprint $table) {
            $table->dropUnique('inscripcions_seccion_numero_lista_unique');
            $table->dropColumn(['numero_lista', 'fecha_retiro', 'motivo_retiro']);
        });
    }
};
