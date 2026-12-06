<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscripcions', function (Blueprint $table) {
            if (!Schema::hasColumn('inscripcions', 'pensum_id')) {
                $table->foreignId('pensum_id')
                    ->nullable()
                    ->after('grado_id')
                    ->constrained('pensums')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('inscripcions', function (Blueprint $table) {
            if (Schema::hasColumn('inscripcions', 'pensum_id')) {
                $table->dropForeign(['pensum_id']);
                $table->dropColumn('pensum_id');
            }
        });
    }
};
