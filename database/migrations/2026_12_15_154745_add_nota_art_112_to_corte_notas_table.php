<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('corte_notas', function (Blueprint $table) {
            if (! Schema::hasColumn('corte_notas', 'nota_art_112')) {
                $table->unsignedTinyInteger('nota_art_112')->nullable()->after('nota_corte');
            }
        });
    }

    public function down(): void
    {
        Schema::table('corte_notas', function (Blueprint $table) {
            if (Schema::hasColumn('corte_notas', 'nota_art_112')) {
                $table->dropColumn('nota_art_112');
            }
        });
    }
};
