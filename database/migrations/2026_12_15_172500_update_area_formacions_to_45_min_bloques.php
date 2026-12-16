<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Convierte area_formacions.bloques_semanales del modelo de 90 min al modelo de 45 min (x2).
     */
    public function up(): void
    {
        DB::table('area_formacions')
            ->whereNotNull('bloques_semanales')
            ->update(['bloques_semanales' => DB::raw('bloques_semanales * 2')]);
    }

    public function down(): void
    {
        DB::table('area_formacions')
            ->whereNotNull('bloques_semanales')
            ->where('bloques_semanales', '>=', 2)
            ->update(['bloques_semanales' => DB::raw('FLOOR(bloques_semanales / 2)')]);
    }
};
