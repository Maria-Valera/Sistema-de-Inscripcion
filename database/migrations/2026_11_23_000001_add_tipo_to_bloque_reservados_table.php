<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('bloque_reservados', 'tipo')) {
            Schema::table('bloque_reservados', function (Blueprint $table) {
                $table->string('tipo', 30)->default('general')->after('bloque');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bloque_reservados', 'tipo')) {
            Schema::table('bloque_reservados', function (Blueprint $table) {
                $table->dropColumn('tipo');
            });
        }
    }
};
