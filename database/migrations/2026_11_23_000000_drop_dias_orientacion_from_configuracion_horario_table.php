<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('configuracion_horario', 'dias_orientacion')) {
            Schema::table('configuracion_horario', function (Blueprint $table) {
                $table->dropColumn('dias_orientacion');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('configuracion_horario', 'dias_orientacion')) {
            Schema::table('configuracion_horario', function (Blueprint $table) {
                $table->json('dias_orientacion')->nullable()->after('minutos_entre_bloques');
            });
        }
    }
};
