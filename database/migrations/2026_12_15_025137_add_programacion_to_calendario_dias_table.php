<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendario_dias', function (Blueprint $table) {
            if (! Schema::hasColumn('calendario_dias', 'programacion')) {
                $table->string('programacion', 200)->nullable()->after('texto_extraido');
            }
        });

        // Las migraciones antiguas solo actualizaron el ENUM de `categoria` en MySQL;
        // en SQLite (tests) quedaba con el CHECK viejo ('no_laborable', 'dudoso').
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('calendario_dias', function (Blueprint $table) {
                $table->string('categoria', 30)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('calendario_dias', function (Blueprint $table) {
            if (Schema::hasColumn('calendario_dias', 'programacion')) {
                $table->dropColumn('programacion');
            }
        });
    }
};
